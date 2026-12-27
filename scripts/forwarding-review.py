#!/usr/bin/env python3
"""
BPQ Dashboard — Forwarding Review (v1.6.1-p15)
=============================================
How much each BBS forwarding partner is worth to this station, from LinBPQ's
own BBS logs (log_YYMMDD_BBS.txt) and linmail.cfg's BBSForwarding section,
over the last 7, 30 and 60 days (7 since p28). Read-only: it changes nothing in
LinBPQ; the Admin > Forwarding Review page shows the result with suggested
linmail.cfg changes for the sysop to make.

Per partner, both ways:
  * offers (FA/FB/FC lines, or plain-text SB/SP/ST with $BID) and the answer
    to each: + / Y / !n / An = accepted (new), - = already had it, = = later;
    plain text: OK / NO;
  * messages that only this partner offered (no other partner did);
  * personal (P) and NTS (T) messages accepted;
  * outgoing connects ("Connecting to BBS X") and whether the partner's BBS
    answered (its SID or forwarding lines), with the failure reason;
  * incoming connects.
From linmail.cfg it reads only harmless settings (Enabled, FwdInterval,
FWDNewImmediately, RevFWDInterval, RequestReverse, B1/B2): never the connect
scripts or passwords. From the connect watchdog it reads which partners it
has paused.

Runs as root (linmail.cfg and the logs may be readable only by root), daily
from forwarding-review.timer, and by hand:
    sudo python3 /var/www/bpq-dashboard/scripts/forwarding-review.py           # write the page's data
    sudo python3 /var/www/bpq-dashboard/scripts/forwarding-review.py --print   # also print a table
    sudo python3 /var/www/bpq-dashboard/scripts/forwarding-review.py --days 30 --print --no-write

Output: data/forwarding-review.json (root:<web group> 640; data/ is closed to
the web, admin/forwarding-review-api.php serves it behind the admin login).

Thresholds (config.php, all optional):
    'forwarding_review' => [
        'never_attempts' => 50,  // attempts with no answer at all before "disable"
        'busy_per_day'   => 24,  // connects a day that count as churn
        'little_new_pct' => 2,   // under this % new (and nothing only from them) = "brings nothing"
        'min_offers'     => 50,  // offers needed before judging what a partner brings
        'poor_link_pct'  => 30,  // connect success under this % = a poor link
    ],
"""
import argparse
import json
import os
import re
import subprocess
import sys
from collections import defaultdict
from datetime import datetime, timedelta, timezone

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import bpq_db_config  # noqa: E402

VERSION = '1.6.1-p15'
WEB_ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT_FILE = os.path.join(WEB_ROOT, 'data', 'forwarding-review.json')
WATCHDOG_STATE = os.path.join(WEB_ROOT, 'cache', 'watchdog-state.json')
WINDOWS = (7, 30, 60)   # v1.6.1-p28: 7 days, to see a linmail.cfg change take effect

_T = bpq_db_config.load_config_section('forwarding_review') or {}


def _num(k, d):
    try:
        return max(0, float(_T.get(k, d)))
    except (TypeError, ValueError):
        return d


TH = {
    'never_attempts': int(_num('never_attempts', 50)),
    'busy_per_day': _num('busy_per_day', 24),
    'little_new_pct': _num('little_new_pct', 2),
    'min_offers': int(_num('min_offers', 50)),
    'poor_link_pct': _num('poor_link_pct', 30),
}

LINE = re.compile(r'^(\d{6}) (\d{2}:\d{2}:\d{2}) ([<>|?!])(\S*)\s+(.*?)\s*$')
OFFER = re.compile(r'^F([ABC])\s+(.*)$', re.I)
FS = re.compile(r'^FS\s+(\S+)', re.I)
MBL = re.compile(r'^S([BPT])\s.*\$(\S+)', re.I)
FAILS = (('Busy', 'busy'), ('Failure with', 'failure'), ('has disappeared', 'node route gone'),
         ("Can't Connect", 'channel busy'), ('Port in use', 'port in use'), ('TNC Not Ready', 'TNC not ready'),
         ('Error', 'error'))
SAFE_KEYS = ('Enabled', 'FwdInterval', 'FWDNewImmediately', 'RevFWDInterval', 'RequestReverse',
             'UseB1Protocol', 'UseB2Protocol', 'FWDPersonalsOnly', 'AllowCompressed')


def base(call):
    return call.split('-')[0].upper()


def fs_codes(s):
    """'+-=!120A3' -> ['acc', 'rej', 'def', 'acc', 'acc']"""
    out, i, s = [], 0, s.upper()
    while i < len(s):
        c = s[i]
        i += 1
        if c in '!A':
            while i < len(s) and s[i].isdigit():
                i += 1
            out.append('acc')
        elif c in '+Y':
            out.append('acc')
        elif c in '-NR':
            out.append('rej')
        elif c in '=LH':
            out.append('def')
        elif c == 'E':
            out.append('err')
    return out


def parse_offer(kind, rest):
    f = rest.split()
    try:
        if kind == 'C':          # FC EM BID usize csize from to at type
            return {'bid': f[1].upper(), 'size': int(f[2]), 'type': (f[-1] if len(f) >= 7 else '?')[:1].upper()}
        return {'bid': f[4].upper(), 'size': int(f[5]), 'type': f[0][:1].upper()}   # FA/FB type from at to BID size
    except (IndexError, ValueError):
        return None


# ── linmail.cfg ─────────────────────────────────────────────────────────────
def _fwd_section(cfg, m):
    """p47: the text inside BBSForwarding { ... } only, to its closing brace,
    so blocks after it (BBSUsers) are never read."""
    depth, i = 1, m.end()
    while i < len(cfg) and depth:
        depth += {'{': 1, '}': -1}.get(cfg[i], 0)
        i += 1
    return cfg[m.end():i - 1]


def read_partners_cfg(path):
    """{BLOCK: {safe settings}} from linmail.cfg's BBSForwarding section."""
    try:
        with open(path, errors='replace') as f:
            cfg = f.read()
    except OSError as e:
        return None, str(e)
    m = re.search(r'BBSForwarding\s*:\s*\{', cfg)
    if not m:
        return {}, 'no BBSForwarding section in linmail.cfg'
    out = {}
    for bm in re.finditer(r'(?m)^\s*([A-Za-z0-9\-]{1,12})\s*:\s*\{([^{}]*)\}', _fwd_section(cfg, m)):
        name, body = bm.group(1).upper(), bm.group(2)
        s = {}
        for k in SAFE_KEYS:
            km = re.search(r'\b' + k + r'\s*=\s*(-?\d+)', body)
            if km:
                s[k] = int(km.group(1))
        hp = re.search(r'\bHRoutesP\s*=\s*"([^"]*)"', body)
        if hp and hp.group(1).strip():
            s['HRoutesP'] = hp.group(1).strip()[:200]   # where personal mail is routed through it (not secret)
        out[name] = s
    return out, None


def read_partner_routes(path):
    """v1.6.1-p36/p37: each partner's routing lists (TOCalls, ATCalls, HRoutes,
    HRoutesP) and Enabled, for Admin > Stalled Mail's "would go to" guess.
    Routing names only (no passwords, scripts or addresses)."""
    try:
        with open(path, errors='replace') as f:
            cfg = f.read()
    except OSError:
        return {}
    m = re.search(r'BBSForwarding\s*:\s*\{', cfg)
    if not m:
        return {}
    out = {}
    for bm in re.finditer(r'(?m)^\s*([A-Za-z0-9\-]{1,12})\s*:\s*\{([^{}]*)\}', _fwd_section(cfg, m)):
        name, body = bm.group(1).upper(), bm.group(2)
        r = {}
        for k in ('TOCalls', 'ATCalls', 'HRoutes', 'HRoutesP'):
            km = re.search(r'\b' + k + r'\s*=\s*"([^"]*)"', body)
            r[k] = (km.group(1).strip()[:2000] if km else '')
        em = re.search(r'\bEnabled\s*=\s*(-?\d+)', body)
        r['Enabled'] = int(em.group(1)) if em else 1
        out[name] = r
    return out


def read_bbs_main(path):
    """v1.6.1-p42: from linmail.cfg's main section, what Admin > Forwarding Check's
    route tracer needs: this BBS's name, its own hierarchical route and the
    aliases ("ARL:USA.NOAM" style). Nothing else: no users, passwords or ports."""
    try:
        with open(path, errors='replace') as f:
            cfg = f.read()
    except OSError:
        return {}
    m = re.search(r'(?ms)^\s*main\s*:\s*\{(.*?)^\s*\};', cfg)
    body = m.group(1) if m else cfg[:cfg.find('BBSForwarding')] if 'BBSForwarding' in cfg else ''
    out = {'aliases': [], 'aliases_found': False}
    for k, key in (('BBSName', 'bbs_name'), ('HRoute', 'hroute')):
        km = re.search(r'\b' + k + r'\s*=\s*"([^"]*)"', body)
        if km:
            out[key] = km.group(1).strip()[:120]
    am = re.search(r'\bAliases\s*=\s*"([^"]*)"', body)
    if am:
        out['aliases_found'] = True
        for item in re.split(r'[|,;\r\n]+', am.group(1)):
            if ':' in item:
                a, b = item.split(':', 1)
                a, b = a.strip().upper(), b.strip().upper()
                if re.fullmatch(r'[A-Z0-9#.\-]{1,40}', a or '-') and re.fullmatch(r'[A-Z0-9#.\-]{1,60}', b or '-'):
                    out['aliases'].append([a, b])
        out['aliases'] = out['aliases'][:100]
    return out


def read_partner_radio(path):
    """v1.6.1-p41: each partner's RF plan from its ConnectScript, for RF
    Connections' report (does the script try the band that works?). Only the
    TIMES windows and the RADIO frequencies (MHz) in the order they are tried:
    never the C/ATTACH lines, logins or anything else in the script."""
    try:
        with open(path, errors='replace') as f:
            cfg = f.read()
    except OSError:
        return {}
    m = re.search(r'BBSForwarding\s*:\s*\{', cfg)
    if not m:
        return {}
    out = {}
    for bm in re.finditer(r'(?m)^\s*([A-Za-z0-9\-]{1,12})\s*:\s*\{([^{}]*)\}', _fwd_section(cfg, m)):
        name, body = bm.group(1).upper(), bm.group(2)
        sm = re.search(r'\bConnectScript\s*=\s*"([^"]*)"', body)
        if not sm:
            continue
        wins, cur = [], {'times': '', 'freqs': []}
        for item in sm.group(1).split('|'):
            item = item.strip()
            tm = re.match(r'(?i)TIMES\s+(\d{4})\s*-\s*(\d{4})$', item)
            if tm:
                if cur['freqs'] or cur['times']:
                    wins.append(cur)
                cur = {'times': tm.group(1) + '-' + tm.group(2), 'freqs': []}
                continue
            rm = re.match(r'(?i)RADIO\s+(\d{1,3}\.\d{1,6})\b', item)
            if rm:
                f = round(float(rm.group(1)), 6)
                if 1.8 <= f <= 450 and f not in cur['freqs']:
                    cur['freqs'].append(f)
        if cur['freqs'] or cur['times']:
            wins.append(cur)
        wins = [w for w in wins if w['freqs']][:24]
        if wins:
            out[name] = wins
    return out


def read_partner_times(path):
    """v1.6.1-p50: each partner's ConnectScript TIMES windows ("0000-1219"),
    for Forwarding Check's time-gap check, when the script starts with a
    TIMES line (BPQ then does nothing outside the windows listed). Only the
    TIMES values: never C/ATTACH/RADIO lines, logins or anything else."""
    try:
        with open(path, errors='replace') as f:
            cfg = f.read()
    except OSError:
        return {}
    m = re.search(r'BBSForwarding\s*:\s*\{', cfg)
    if not m:
        return {}
    out = {}
    for bm in re.finditer(r'(?m)^\s*([A-Za-z0-9\-]{1,12})\s*:\s*\{([^{}]*)\}', _fwd_section(cfg, m)):
        name, body = bm.group(1).upper(), bm.group(2)
        sm = re.search(r'\bConnectScript\s*=\s*"([^"]*)"', body)
        if not sm:
            continue
        items = [i.strip() for i in sm.group(1).split('|') if i.strip()]
        if not items or not re.match(r'(?i)TIMES\s', items[0]):
            continue
        wins = []
        for item in items:
            tm = re.match(r'(?i)TIMES\s+(\d{4})\s*-\s*(\d{4})$', item)
            if tm:
                wins.append(tm.group(1) + '-' + tm.group(2))
        if wins:
            out[name] = wins[:24]
    return out


def watchdog_paused():
    try:
        with open(WATCHDOG_STATE) as f:
            st = json.load(f)
        return {k.upper(): v.get('resume_at') or v.get('resume_due_at')
                for k, v in (st.get('partners') or {}).items()
                if isinstance(v, dict) and v.get('status') in ('paused', 'resume_waiting')}
    except (OSError, ValueError, AttributeError):
        return {}


def linbpq_unit():
    for u in ('bpq', 'linbpq'):
        try:
            r = subprocess.run(['systemctl', 'is-active', u + '.service'], capture_output=True, text=True, timeout=5)
            if r.stdout.strip() == 'active':
                return u
        except (OSError, subprocess.SubprocessError):
            pass
    return ''


# ── the logs ────────────────────────────────────────────────────────────────
def log_files(log_dir, days, today):
    out = []
    for i in range(days, -1, -1):
        d = today - timedelta(days=i)
        p = os.path.join(log_dir, f"log_{d.strftime('%y%m%d')}_BBS.txt")
        if os.path.isfile(p):
            out.append(p)
    return out


def new_partner():
    return {'in_offers': 0, 'in_acc': 0, 'in_rej': 0, 'in_def': 0,
            'out_offers': 0, 'out_acc': 0, 'out_rej': 0, 'out_def': 0,
            'in_acc_type': defaultdict(int), 'out_acc_type': defaultdict(int),
            'sess_out': 0, 'sess_out_ok': 0, 'sess_in': 0, 'fail_reasons': defaultdict(int),
            'only_from_them': 0, 'last_ok': None, 'last_try': None}


def analyse(files, local):
    P = defaultdict(new_partner)
    pend_in, pend_out = defaultdict(list), defaultdict(list)
    mbl_in, mbl_out, sess = {}, {}, {}
    offerers, acc_from = defaultdict(set), {}
    first = last = None

    def close(p):
        s = sess.pop(p, None)
        if s and s['dir'] == 'out':
            if s['ok']:
                P[p]['sess_out_ok'] += 1
            else:
                P[p]['fail_reasons'][s.get('why') or 'no reply'] += 1

    for fn in files:
        with open(fn, encoding='latin-1', errors='replace') as fh:
            for raw in fh:
                # fast skip: this station's own logins (the dashboard lists the BBS often)
                if base(raw[17:28].split(' ', 1)[0]) in local:
                    continue
                m = LINE.match(raw)
                if not m:
                    continue
                d, t, ch, call, text = m.groups()
                p = base(call)
                if not p or p in local or p == 'RMS':
                    continue
                ts = f'20{d[:2]}-{d[2:4]}-{d[4:6]} {t}'
                first = first or ts
                last = ts
                st = P[p]
                if ch == '|':
                    if text.startswith('Connecting to BBS'):
                        close(p)
                        sess[p] = {'dir': 'out', 'ok': False}
                        st['sess_out'] += 1
                        st['last_try'] = ts
                    elif text.startswith('Incoming Connect'):
                        close(p)
                        sess[p] = {'dir': 'in', 'ok': True}
                        st['sess_in'] += 1
                        st['last_ok'] = ts
                    elif text.endswith('Disconnected'):
                        close(p)
                        pend_in.pop(p, None)
                        pend_out.pop(p, None)
                    continue
                if ch in '?!':
                    continue
                s = sess.get(p)
                if ch == '<' and s and s['dir'] == 'out' and not s['ok']:
                    if (text.startswith('[') and text.endswith(']')) or OFFER.match(text) or FS.match(text) \
                            or text in ('FF', 'FQ') or text.endswith('BBS>'):
                        s['ok'] = True
                        st['last_ok'] = ts
                    else:
                        for key, why in FAILS:
                            if key in text:
                                s.setdefault('why', why)
                                break
                om = OFFER.match(text)
                if om:
                    o = parse_offer(om.group(1).upper(), om.group(2))
                    if o:
                        (pend_in if ch == '<' else pend_out)[p].append(o)
                    continue
                fm = FS.match(text)
                if fm:
                    codes = fs_codes(fm.group(1))
                    if ch == '>':
                        offers, pend_in[p] = pend_in[p], []
                        for o, c in zip(offers, codes):
                            st['in_offers'] += 1
                            offerers[o['bid']].add(p)
                            if c == 'acc':
                                st['in_acc'] += 1
                                st['in_acc_type'][o['type']] += 1
                                acc_from.setdefault(o['bid'], p)
                            elif c == 'rej':
                                st['in_rej'] += 1
                            elif c == 'def':
                                st['in_def'] += 1
                    else:
                        offers, pend_out[p] = pend_out[p], []
                        for o, c in zip(offers, codes):
                            st['out_offers'] += 1
                            if c == 'acc':
                                st['out_acc'] += 1
                                st['out_acc_type'][o['type']] += 1
                            elif c == 'rej':
                                st['out_rej'] += 1
                            elif c == 'def':
                                st['out_def'] += 1
                    continue
                mm = MBL.match(text)
                if mm:
                    (mbl_in if ch == '<' else mbl_out)[p] = {'bid': mm.group(2).upper(), 'type': mm.group(1).upper()}
                    continue
                up = text.upper()
                if ch == '>' and p in mbl_in and (up.startswith('OK') or up.startswith('NO')):
                    o = mbl_in.pop(p)
                    st['in_offers'] += 1
                    offerers[o['bid']].add(p)
                    if up.startswith('OK'):
                        st['in_acc'] += 1
                        st['in_acc_type'][o['type']] += 1
                        acc_from.setdefault(o['bid'], p)
                    else:
                        st['in_rej'] += 1
                elif ch == '<' and p in mbl_out and (up.startswith('OK') or up.startswith('NO') or up.startswith('N -') or up == 'N'):
                    o = mbl_out.pop(p)
                    st['out_offers'] += 1
                    if up.startswith('OK'):
                        st['out_acc'] += 1
                        st['out_acc_type'][o['type']] += 1
                    else:
                        st['out_rej'] += 1
    for p in list(sess):
        close(p)
    for b, p in acc_from.items():
        if len(offerers[b]) == 1:
            P[p]['only_from_them'] += 1
    return P, first, last


# ── verdicts ────────────────────────────────────────────────────────────────
def pct(a, b):
    return round(100.0 * a / b, 1) if b else None


def verdict(r, days, cfg, paused):
    """(code, label, why, [linmail.cfg lines], [alternative lines])"""
    so, ok = r['sess_out'], r['sess_out_ok']
    per_day = so / max(days, 1)
    succ = pct(ok, so)
    new_pct = pct(r['in_acc'], r['in_offers'])
    took = pct(r['out_acc'], r['out_offers'])
    pt = r['in_acc_type'].get('P', 0) + r['in_acc_type'].get('T', 0)
    valuable = r['only_from_them'] > 0 or pt > 0
    route = (cfg or {}).get('HRoutesP', '')
    route_note = (f" Personal mail for {route.replace('|', ', ')} is routed through it (HRoutesP):"
                  " make sure another partner carries that before dropping it.") if route else ''
    fast = (cfg or {}).get('FWDNewImmediately') == 1 or ((cfg or {}).get('FwdInterval') or 3600) < 3600
    slow = ['FWDNewImmediately = 0;', 'FwdInterval = 3600;'] if fast else []
    if cfg is not None and cfg.get('Enabled') == 0:
        if r['name'] in paused:
            return 'paused', 'Paused by the watchdog', 'The connect watchdog has paused it after failed attempts; it resumes it by itself.', [], []
        if so == 0:
            return 'off', 'Switched off', 'Enabled = 0 in linmail.cfg.', [], []
    if so >= TH['never_attempts'] and ok == 0 and r['sess_in'] == 0:
        return ('disable', 'Disable until reachable',
                f"No answer to any of {so:,} connects ({per_day:.0f} a day). Turn it back on when its sysop says the BBS is reachable.",
                ['Enabled = 0;'], [])
    if r['in_offers'] >= TH['min_offers'] and (new_pct or 0) < TH['little_new_pct'] and not valuable:
        if took is not None and took >= 20 and r['out_offers'] >= TH['min_offers']:
            return ('drop_or_slow', 'Drop, or keep as a slow outlet',
                    f"Brought {r['in_acc']:,} new of {r['in_offers']:,} offered ({new_pct}%), nothing that only it had; "
                    f"it does take {took}% of what you offer." + route_note, ['Enabled = 0;'], slow)
        return ('drop', 'Drop',
                f"Brought {r['in_acc']:,} new of {r['in_offers']:,} offered ({new_pct}%) and nothing that only it had." + route_note,
                ['Enabled = 0;'], slow)
    if so >= TH['never_attempts'] and succ is not None and succ < TH['poor_link_pct']:
        if valuable or r['out_acc_type'].get('P', 0) + r['out_acc_type'].get('T', 0):
            return ('keep_link', 'Keep; check the link',
                    f"Only {succ}% of {so:,} connects got through, but it carries personal/NTS traffic or messages only it had.", [], [])
        return ('check_link', 'Check the link',
                f"Only {succ}% of {so:,} connects got through ({', '.join(k for k, _ in sorted(r['fail_reasons'].items(), key=lambda x: -x[1])[:2]) or 'no answer'}).",
                [], [])
    personal = pt + r['out_acc_type'].get('P', 0) + r['out_acc_type'].get('T', 0)
    if per_day >= TH['busy_per_day'] and slow and personal < 10:
        return ('slow', 'Slow down',
                f"{per_day:.0f} connects a day for bulletins ("
                + (f"{new_pct}% of its offers new to you" if new_pct is not None else 'it sends nothing back')
                + (f", takes {took}% of yours" if took is not None else '')
                + "); hourly batches carry the same traffic with far fewer connects.",
                slow, [])
    if not (r['in_offers'] or r['out_offers']):
        if so:
            return ('check_link', 'Check the link', f"{so} connects, none got as far as forwarding.", [], [])
        if r['sess_in']:
            return 'idle', 'Connects in, nothing exchanged', f"{r['sess_in']} incoming connects, no messages offered either way.", [], []
        return 'idle', 'No forwarding', 'Enabled, but no connects or messages either way in this period: check its connect script or ask its sysop.', [], []
    if r['in_offers'] == 0 and took is not None and took >= 50:
        return 'outlet', 'Keep: an outlet', f"Sends nothing back but takes {took}% of what you offer.", [], []
    return 'keep', 'Keep', '', [], []


def build(days, files, local, cfg_blocks, paused):
    P, first, last = analyse(files, local)
    rows = []
    names = set(cfg_blocks or {}) | {p for p, r in P.items() if r['in_offers'] or r['out_offers']}
    for name in sorted(names):
        r = P.get(name) or new_partner()
        if cfg_blocks is not None and name not in cfg_blocks and not (r['in_offers'] or r['out_offers']):
            continue
        r = dict(r)
        r['name'] = name
        cfg = (cfg_blocks or {}).get(name)
        if name == 'RMS':
            continue   # Winlink's CMS: not a BBS partner to judge
        if cfg is not None and cfg.get('Enabled') == 0 and not (r['sess_out'] or r['sess_in'] or r['in_offers']):
            r['quiet'] = True
        code, label, why, change, alt = verdict(r, days, cfg, paused)
        rows.append({
            'name': name, 'in_cfg': cfg is not None, 'settings': cfg or {},
            'paused_until': paused.get(name),
            'in_offers': r['in_offers'], 'in_new': r['in_acc'], 'in_dup': r['in_rej'], 'in_later': r['in_def'],
            'in_new_pct': pct(r['in_acc'], r['in_offers']),
            'only_from_them': r['only_from_them'],
            'in_personal': r['in_acc_type'].get('P', 0), 'in_nts': r['in_acc_type'].get('T', 0),
            'out_offers': r['out_offers'], 'out_taken': r['out_acc'], 'out_taken_pct': pct(r['out_acc'], r['out_offers']),
            'out_personal': r['out_acc_type'].get('P', 0), 'out_nts': r['out_acc_type'].get('T', 0),
            'connects_out': r['sess_out'], 'connects_ok': r['sess_out_ok'], 'connect_pct': pct(r['sess_out_ok'], r['sess_out']),
            'connects_per_day': round(r['sess_out'] / max(days, 1), 1), 'connects_in': r['sess_in'],
            'fail_reasons': dict(sorted(r['fail_reasons'].items(), key=lambda x: -x[1])),
            'last_ok': r['last_ok'], 'last_try': r['last_try'],
            'verdict': code, 'verdict_label': label, 'why': why, 'change': change, 'alt': alt,
            'quiet': bool(r.get('quiet')),
        })
    order = {'disable': 0, 'drop': 1, 'drop_or_slow': 2, 'slow': 3, 'check_link': 4, 'keep_link': 5,
             'paused': 6, 'idle': 7, 'outlet': 8, 'keep': 9, 'off': 10}
    rows.sort(key=lambda x: (order.get(x['verdict'], 9), -(x['in_new'] + x['out_taken'])))
    tot = lambda k: sum(x[k] for x in rows)
    return {
        'days': days, 'from': first, 'to': last, 'files': len(files),
        'totals': {'in_offers': tot('in_offers'), 'in_new': tot('in_new'), 'in_dup': tot('in_dup'),
                   'out_offers': tot('out_offers'), 'out_taken': tot('out_taken'),
                   'connects_out': tot('connects_out'), 'connects_ok': tot('connects_ok'), 'connects_in': tot('connects_in')},
        'partners': rows,
    }


def print_table(w):
    print(f"\nForwarding review, last {w['days']} days ({w['from']} .. {w['to']}, {w['files']} log files)")
    print(f"{'Partner':8} {'new/offered':>14} {'only':>5} {'P':>3} {'takes':>12} {'connects':>15}  verdict")
    for r in w['partners']:
        if r['quiet']:
            continue
        nn = f"{r['in_new']}/{r['in_offers']}"
        tk = f"{r['out_taken']}/{r['out_offers']}"
        cn = f"{r['connects_ok']}/{r['connects_out']}" + (f" {r['connect_pct']:.0f}%" if r['connect_pct'] is not None else '')
        print(f"{r['name']:8} {nn:>14} {r['only_from_them']:>5} {r['in_personal']:>3} {tk:>12} {cn:>15}  {r['verdict_label']}")
        if r['change']:
            print(f"{'':8} -> {'  '.join(r['change'])}" + (f"   (or, to keep it: {'  '.join(r['alt'])})" if r['alt'] else ''))


def main():
    ap = argparse.ArgumentParser(description='Per-partner BBS forwarding review (read-only).')
    ap.add_argument('--days', type=int, choices=WINDOWS, help='only this period (default: 7, 30 and 60)')
    ap.add_argument('--print', action='store_true', help='print a table')
    ap.add_argument('--no-write', action='store_true', help="don't write data/forwarding-review.json")
    ap.add_argument('--logs', help='folder with log_YYMMDD_BBS.txt (default: config.php paths.logs)')
    ap.add_argument('--linmail', help='linmail.cfg (default: <paths.linbpq>/linmail.cfg)')
    ap.add_argument('--today', help='YYYY-MM-DD to count back from (tests)')
    a = ap.parse_args()

    log_dir = a.logs or bpq_db_config.default_logs_dir()
    linmail = a.linmail or bpq_db_config.default_linbpq_path('linmail.cfg')
    station = (bpq_db_config.load_config_section('station') or {})
    local = {base(str(station.get(k) or '')) for k in ('callsign', 'node')} - {''}
    today = (datetime.strptime(a.today, '%Y-%m-%d').date() if a.today else datetime.now(timezone.utc).date())
    cfg_blocks, cfg_err = read_partners_cfg(linmail)
    paused = watchdog_paused()

    out = {'version': VERSION, 'generated_at': datetime.now(timezone.utc).strftime('%Y-%m-%d %H:%M:%SZ'),
           'station': sorted(local), 'web_root': WEB_ROOT, 'logs': log_dir, 'linmail': linmail, 'linmail_error': cfg_err,
           'linbpq_unit': linbpq_unit(), 'thresholds': TH, 'windows': {},
           'routes': read_partner_routes(linmail),   # p37: for Admin > Stalled Mail
           'radio': read_partner_radio(linmail),     # p41: RF plan per partner (TIMES + RADIO only), RF Connections report
           'times': read_partner_times(linmail),     # p50: every TIMES window, for Forwarding Check's gap check
           'bbs': read_bbs_main(linmail)}            # p42: name, own route, aliases (Forwarding Check)
    # v1.6.1-p28: when linmail.cfg last changed, so the page can say that the
    # longer periods still count days from before a change (K1AJD)
    try:
        out['linmail_changed'] = datetime.fromtimestamp(os.stat(linmail).st_mtime, timezone.utc).strftime('%Y-%m-%d %H:%M:%SZ')
    except OSError:
        out['linmail_changed'] = None
    for days in ((a.days,) if a.days else WINDOWS):
        files = log_files(log_dir, days, today)
        w = build(days, files, local, cfg_blocks, paused)
        out['windows'][str(days)] = w
        if a.print:
            print_table(w)
    if not any(w['files'] for w in out['windows'].values()):
        out['error'] = f"No BBS logs (log_YYMMDD_BBS.txt) found in {log_dir} for the last {max(WINDOWS)} days."
    if cfg_err and a.print:
        print(f"\nlinmail.cfg: {cfg_err}")
    if not a.no_write:
        os.makedirs(os.path.dirname(OUT_FILE), exist_ok=True)
        tmp = OUT_FILE + '.tmp'
        with open(tmp, 'w') as f:
            json.dump(out, f, indent=1)
        try:
            gid = os.stat(os.path.join(WEB_ROOT, 'config.php')).st_gid
            if os.geteuid() == 0:
                os.chown(tmp, 0, gid)
            os.chmod(tmp, 0o640)
        except OSError:
            pass
        os.replace(tmp, OUT_FILE)
        if not a.print:
            n = {k: len(v['partners']) for k, v in out['windows'].items()}
            print(f"forwarding-review: wrote {OUT_FILE} ({', '.join(f'{k} days: {v} partners' for k, v in n.items())})")
    return 0


if __name__ == '__main__':
    sys.exit(main())
