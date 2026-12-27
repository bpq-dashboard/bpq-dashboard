#!/usr/bin/env python3
"""
hf-path-test.py — checks the HF path to each forwarding partner about once
every 24-36 hours (v1.6.1-p55, asked by K1AJD)

Many partners' connect scripts try NET/ROM or AXIP first and fall back to HF,
so ordinary forwarding can go for days without ever proving the radio path.
This finds partners with no successful HF session (either direction) for
24-36 hours and, inside the partner's own connect-script schedule, runs just
the HF part of the script by hand at the node:

    ATTACH <port>          (each line waits for the node's answer)
    RADIO <dial> <mode>
    C <call>

"Connected to ..." is a pass: it sends B (bye) and hangs up at once, so no
forwarding happens and no mail moves (about 30-60 s on the air). "Channel is
busy" is not a failure: it tries again a few minutes later (busy_retries),
then waits for the partner's next slot. A connect that never comes up is a
failure; the next try uses a different band where the script has one.

Only lines from the partner's own script are used, only in the TIMES window
in force, and only on dial frequencies whose VARA signal sits inside the
automatic-control segments (47 CFR 97.221(b)); other slots are skipped.
One test per run, at most max_tests_per_day calls a day. NET/ROM, AXIP and
telnet lines are never tried. Sessions over NET/ROM don't count as proof.

THIS TRANSMITS when live is true. Settings (config.php):
  'hf_path_test' => [
      'enabled' => true,          // false: the timer does nothing
      'live'    => false,         // false: watch only (says what it would test)
      'partners' => [],           // linmail.cfg partner names; empty = every HF partner
      'exclude'  => [],
      'min_hours' => 24, 'max_hours' => 36,
      'max_tests_per_day' => 8, 'min_gap_minutes' => 60, 'timeout' => 150,
      'busy_retries' => 3, 'busy_wait_minutes' => 5,
      'notify_after' => 2,        // phone alert (config.php notify) after this many failures in a row
  ]

Usage:
  hf-path-test.py --due            # what hf-path-test.timer runs every 15 min
  hf-path-test.py --list           # each partner's HF slots, last proof, next test
  hf-path-test.py --now KD4WLE     # test one partner now (current window), shows the dialogue
  hf-path-test.py --due --dry-run  # say what is due, transmit nothing
Results: data/hf-path-test.json (Admin > Partner Link Health) and
/var/log/bpq-dashboard/hf-path-test.log. Runs as root (linmail.cfg). It reads
only the BBSForwarding section of linmail.cfg and stops at its end.
"""
import argparse
import fcntl
import importlib.util
import json
import os
import re
import subprocess
import sys
import time
import zlib
from datetime import datetime, timedelta, timezone

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import bpq_db_config  # noqa: E402

try:
    import pymysql
except ImportError:
    pymysql = None

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)
OUT_FILE = os.path.join(ROOT, 'data', 'hf-path-test.json')
LOCK_FILE = os.path.join(ROOT, 'cache', 'hf-path-test.lock')

# the node login and reader from link-probe.py (same login as poll-mheard.php)
_spec = importlib.util.spec_from_file_location('link_probe', os.path.join(HERE, 'link-probe.py'))
link_probe = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(link_probe)

_C = bpq_db_config.load_config_section('hf_path_test') or {}


def _flag(k, d):
    v = _C.get(k, d)
    return v if isinstance(v, bool) else str(v).lower() not in ('false', '0', 'no', 'off', '')


def _int(k, d, lo, hi):
    try:
        return max(lo, min(int(_C.get(k, d)), hi))
    except (TypeError, ValueError):
        return d


ENABLED = _flag('enabled', False)
LIVE = _flag('live', False)
ONLY = {str(x).strip().upper() for x in (_C.get('partners') or []) if str(x).strip()}
EXCLUDE = {str(x).strip().upper() for x in (_C.get('exclude') or []) if str(x).strip()}
MIN_H = _int('min_hours', 24, 6, 168)
MAX_H = max(MIN_H, _int('max_hours', 36, 6, 240))
MAX_DAY = _int('max_tests_per_day', 8, 1, 48)
GAP_MIN = _int('min_gap_minutes', 60, 5, 720)
TIMEOUT = _int('timeout', 150, 30, 600)
BUSY_TRIES = _int('busy_retries', 3, 1, 10)
BUSY_WAIT = _int('busy_wait_minutes', 5, 1, 60)
NOTIFY_AFTER = _int('notify_after', 2, 1, 10)
QUIET = False

SEGMENTS = [(3.585, 3.600), (7.100, 7.105), (10.140, 10.150), (14.0950, 14.0995), (14.1005, 14.112),
            (18.105, 18.110), (21.090, 21.100), (24.925, 24.930), (28.120, 28.189)]
BANDS = [(1.8, 2.0, '160m'), (3.5, 4.0, '80m'), (5.3, 5.41, '60m'), (7.0, 7.3, '40m'), (10.1, 10.15, '30m'),
         (14.0, 14.35, '20m'), (18.068, 18.168, '17m'), (21.0, 21.45, '15m'), (24.89, 24.99, '12m'), (28.0, 29.7, '10m')]


def log(msg):
    line = f"{datetime.now(timezone.utc):%Y-%m-%d %H:%M:%S}Z {msg}"
    try:
        with open(bpq_db_config.app_log_path('hf-path-test.log'), 'a') as f:
            f.write(line + '\n')
    except OSError:
        pass
    if not QUIET:
        print(line)


def band_of(mhz):
    return next((n for lo, hi, n in BANDS if lo <= mhz <= hi), None)


def in_segment(dial):
    """Same rule as Forwarding Check: VARA centre = dial + 1.5 kHz, 250 Hz margin."""
    c = dial + 0.0015
    return any(c - 0.00025 >= a - 1e-9 and c + 0.00025 <= b + 1e-9 for a, b in SEGMENTS)


# ── linmail.cfg: the HF parts of each connect script ────────────────────────
def _fwd_section(cfg, m):
    depth, i = 1, m.end()
    while i < len(cfg) and depth:
        depth += {'{': 1, '}': -1}.get(cfg[i], 0)
        i += 1
    return cfg[m.end():i - 1]


def _mins(hhmm):
    return int(hhmm[:2]) * 60 + int(hhmm[2:])


def parse_script(script):
    """[{from, to, alts: [{kind, port, freq, mode, call}]}]; from/to in minutes, to inclusive."""
    items = [i.strip() for i in script.split('|') if i.strip()]
    wins, cur, alt = [], None, None

    def new_window(a, b):
        w = {'from': a, 'to': b, 'alts': []}
        wins.append(w)
        return w

    def end_alt():
        nonlocal alt
        if alt and alt.get('call'):
            alt['kind'] = 'hf' if alt.get('freq') and alt.get('port') and 1.8 <= alt['freq'] < 30 else \
                          ('net' if not alt.get('freq') else 'other')
            cur['alts'].append(alt)
        alt = {}

    for it in items:
        tm = re.match(r'(?i)TIMES\s+(\d{4})\s*-\s*(\d{4})$', it)
        if tm:
            if cur is not None:
                end_alt()
            cur = new_window(_mins(tm.group(1)), _mins(tm.group(2)) + 0)
            alt = {}
            continue
        if cur is None:
            cur = new_window(0, 23 * 60 + 59)
            alt = {}
        if re.match(r'(?i)ELSE$', it):
            end_alt()
            continue
        m = re.match(r'(?i)ATTACH\s+(\d{1,2})$', it)
        if m:
            alt['port'] = int(m.group(1))
            continue
        m = re.match(r'(?i)RADIO\s+(\d{1,3}\.\d{1,6})(?:\s+([A-Z0-9-]{1,10}))?$', it)
        if m:
            alt['freq'] = round(float(m.group(1)), 6)
            alt['mode'] = (m.group(2) or '').upper()
            continue
        m = re.match(r'(?i)C\s+(?:(\d{1,2})\s+)?([A-Z0-9]{1,6}(?:-\d{1,2})?)$', it)
        if m:
            if alt.get('call'):          # a second C with no ELSE: a new try
                end_alt()
            if m.group(1) and not alt.get('port'):
                alt['cport'] = int(m.group(1))
            alt['call'] = m.group(2).upper()
            continue
    if cur is not None:
        end_alt()
    return wins


def read_partners(path):
    with open(path, errors='replace') as f:
        cfg = f.read()
    m = re.search(r'BBSForwarding\s*:\s*\{', cfg)
    if not m:
        return {}
    out = {}
    for bm in re.finditer(r'(?m)^\s*([A-Za-z0-9\-]{1,12})\s*:\s*\{([^{}]*)\}', _fwd_section(cfg, m)):
        name, body = bm.group(1).upper(), bm.group(2)
        en = re.search(r'\bEnabled\s*=\s*(-?\d+)', body)
        sm = re.search(r'\bConnectScript\s*=\s*"([^"]*)"', body)
        wins = parse_script(sm.group(1)) if sm else []
        slots = []
        for w in wins:
            for a in w['alts']:
                if a['kind'] != 'hf':
                    continue
                slots.append({'from': w['from'], 'to': w['to'], 'port': a['port'], 'freq': a['freq'],
                              'mode': a.get('mode') or 'PKT-U', 'call': a['call'], 'band': band_of(a['freq']),
                              'in_segment': in_segment(a['freq'])})
        out[name] = {'enabled': (int(en.group(1)) if en else 1) != 0, 'slots': slots}
    return out


def hhmm(m):
    return f'{m // 60:02d}{m % 60:02d}'


def in_window(s, minute):
    return s['from'] <= minute <= s['to'] if s['from'] <= s['to'] else (minute >= s['from'] or minute <= s['to'])


# ── what proves a path: real HF sessions in rf_connections ─────────────────
def db():
    if pymysql is None:
        raise RuntimeError('python3-pymysql is not installed')
    return pymysql.connect(**bpq_db_config.load_db_config({'connect_timeout': 10, 'charset': 'utf8mb4', 'autocommit': True}))


def last_good_hf(conn, base):
    with conn.cursor() as cur:
        cur.execute("SELECT MAX(session_start) FROM rf_connections WHERE base_call = %s AND status = 'success' "
                    "AND modem <> 'vhf' AND (band IS NULL OR band NOT IN ('2m','1.25m','70cm','23cm','VHF','UHF'))", (base,))
        r = cur.fetchone()
    return r[0] if r and r[0] else None


# ── state ───────────────────────────────────────────────────────────────────
def load_state():
    try:
        with open(OUT_FILE) as f:
            j = json.load(f)
        return j if isinstance(j, dict) else {}
    except (OSError, ValueError):
        return {}


def save_state(st):
    os.makedirs(os.path.dirname(OUT_FILE), exist_ok=True)
    tmp = OUT_FILE + '.tmp'
    with open(tmp, 'w') as f:
        json.dump(st, f, indent=1, default=str)
    os.chmod(tmp, 0o644)
    os.replace(tmp, OUT_FILE)


def iso(dt):
    return dt.strftime('%Y-%m-%dT%H:%M:%SZ') if dt else None


def from_iso(s):
    try:
        return datetime.strptime(s, '%Y-%m-%dT%H:%M:%SZ')
    except (TypeError, ValueError):
        return None


def target_hours(name, proof):
    """24-36 h, a different point in that range for each partner and each proof, so tests spread out."""
    k = zlib.crc32(f"{name}|{iso(proof) or 'never'}".encode()) % (MAX_H - MIN_H + 1)
    return MIN_H + k


# ── the test itself ─────────────────────────────────────────────────────────
STEP_OK = {'attach': r'\}\s*Ok\b|\bOk\s*$', 'radio': r'Set OK|\bOK\b'}
STEP_BAD = r'WRONG|Error[^\r\n]*|Invalid[^\r\n]*|in use|busy[^\r\n]*|Sorry[^\r\n]*'
ANSWER = re.compile(r'(Connected to\s+\S+|Failure with\s+\S+|Busy from\s+\S+|Port in use|Channel is busy|'
                    r"Can'?t Connect[^\r\n]*|Sorry[^\r\n]*|Error\s*-\s*[^\r\n]+|Disconnected[^\r\n]*|Timeout[^\r\n]*|"
                    r'Not connected[^\r\n]*|Retried out[^\r\n]*)', re.I)


def test(slot, show=False):
    """Run the slot's HF lines at the node. Returns (result, seconds or None, detail):
    ok / busy / failed / error."""
    node = link_probe.Node(show)
    try:
        node.login()
        for step, cmd in (('attach', f"ATTACH {slot['port']}"), ('radio', f"RADIO {slot['freq']:.6f} {slot['mode']}")):
            node.send(cmd)
            txt = node.read(STEP_OK[step] + '|' + STEP_BAD, 12)
            if re.search(STEP_OK[step], txt, re.I) and not re.search(r'WRONG|Error|Invalid', txt, re.I):
                continue
            bad = re.search(STEP_BAD, txt, re.I)
            why = re.sub(r'\s+', ' ', bad.group(0) if bad else (txt.strip()[-80:] or 'no answer')).strip()
            if re.search(r'busy|in use', why, re.I):
                return 'busy', None, f'{cmd}: {why}'
            return 'error', None, f'{cmd}: {why}'
        node.send(f"C {slot['call']}")
        t0 = time.time()
        try:
            txt = node.read(ANSWER.pattern, TIMEOUT)
        except OSError:
            m = re.search(r'Connected to\s+\S+', node.seen, re.I)
            if m:
                return 'ok', time.time() - t0, m.group(0) + ' · dropped by the far end at once'
            raise
        secs = time.time() - t0
        m = ANSWER.search(txt)
        if not m:
            return 'failed', None, f'no connect in {TIMEOUT} s'
        ans = re.sub(r'\s+', ' ', m.group(1)).strip()
        if ans.lower().startswith('connected to'):
            first = ''
            try:
                # wait for the far end's greeting and prompt (it comes over the air: several
                # seconds), so the bye reaches its BBS or node prompt, not the middle of its banner
                banner = txt[m.end():]
                if not re.search(r'[>}:]\s*$', banner.rstrip(' ')):
                    banner += node.read(r'[>}]\s*$|de \S+>\s*$', 30)
                lines = [ln.strip() for ln in banner.splitlines() if ln.strip() and not ln.strip().startswith('VARA}')]
                first = next((ln for ln in lines if ln.startswith('[')), lines[0] if lines else '')
                node.send('B')                   # bye to the far end; then hang up
                node.read(r'Disconnected|Returned to Node|\}\s*$', 15)
            except OSError:
                pass
            return 'ok', secs, (ans + (' · ' + first[:60] if first else ''))
        if re.search(r'busy|in use', ans, re.I):
            return 'busy', secs, ans
        return 'failed', secs, ans
    except (OSError, RuntimeError) as e:
        return 'error', None, str(e)[:120]
    finally:
        node.close()                             # closing the session ends the link and the ATTACH


def notify(title, msg):
    php = ("require $argv[1] . '/includes/notify.php'; "
           "if (!bpq_notify_settings()['enabled']) exit(0); "
           "$r = bpq_notify_send($argv[2], $argv[3], 4, ['satellite_antenna']); "
           "echo $r['ok'] ? 'sent' : $r['error'];")
    try:
        r = subprocess.run(['php', '-r', php, ROOT, title, msg], capture_output=True, text=True, timeout=30)
        if r.stdout.strip():
            log(f'phone alert: {r.stdout.strip()}')
    except (OSError, subprocess.SubprocessError) as e:
        log(f'phone alert not sent: {e}')


# ── planning ────────────────────────────────────────────────────────────────
def plan(partners, conn, st, now):
    """Fill st['partners'] with each partner's status; return the partners due now, most overdue first."""
    minute = now.hour * 60 + now.minute
    P = st.setdefault('partners', {})
    due = []
    for name, p in sorted(partners.items()):
        if not p['slots']:
            P.pop(name, None)
            continue
        e = P.setdefault(name, {})
        usable = [s for s in p['slots'] if s['in_segment']]
        e['call'] = p['slots'][0]['call']
        e['slots'] = [{'times': f"{hhmm(s['from'])}-{hhmm(s['to'])}", 'port': s['port'], 'freq': s['freq'],
                       'band': s['band'], 'in_segment': s['in_segment']} for s in p['slots']]
        if not p['enabled']:
            e['status'] = 'off'
            continue
        if (ONLY and name not in ONLY) or name in EXCLUDE:
            e['status'] = 'not included'
            continue
        if not usable:
            e['status'] = 'no slot in segment'
            continue
        base = e['call'].split('-')[0]
        rf = last_good_hf(conn, base) if conn else None
        test_ok = from_iso((e.get('last_ok') or {}).get('at'))
        proof = max([d for d in (rf, test_ok) if d], default=None)
        e['last_good_hf'] = iso(proof)
        lt0 = from_iso((e.get('last_test') or {}).get('at'))
        if rf and lt0 and rf > lt0 and (e.get('fails_in_row') or e.get('busy_tries')):
            if e.get('alerted'):                 # a real HF session got through since the failed tests
                notify(f'HF path OK again: {name}', f"{e['call']}: a forwarding session over HF got through.")
            e['fails_in_row'], e['busy_tries'], e['alerted'] = 0, 0, False
        e['proof'] = 'test' if proof and proof == test_ok and (not rf or test_ok >= rf) else ('session' if proof else None)
        tgt = target_hours(name, proof)
        due_at = (proof + timedelta(hours=tgt)) if proof else now
        e['due_at'] = iso(due_at)
        last = e.get('last_test') or {}
        lt = from_iso(last.get('at'))
        # after a try that didn't pass: busy -> a few minutes; failed/error -> at least 3 h and another window
        hold = None
        if lt and (not proof or lt > proof):
            if last.get('result') == 'busy' and e.get('busy_tries', 0) < BUSY_TRIES:
                hold = lt + timedelta(minutes=BUSY_WAIT)
            elif last.get('result') in ('busy', 'failed', 'error'):
                hold = lt + timedelta(hours=3)
        e['hold_until'] = iso(hold) if hold and hold > now else None
        if now < due_at:
            e['status'] = 'ok'
            continue
        if e['hold_until']:
            e['status'] = 'waiting to retry'
            continue
        here = [s for s in usable if in_window(s, minute)]
        if not here:
            e['status'] = 'due: waiting for its HF window'
            continue
        if last.get('result') in ('failed', 'error') and lt and (not proof or lt > proof):
            other = [s for s in here if s['band'] != last.get('band')]
            here = other or here
        e['status'] = 'due'
        due.append((due_at, name, here[0]))
    due.sort()
    return due


def record(st, name, slot, result, secs, detail, now):
    e = st['partners'][name]
    t = {'at': iso(now), 'result': result, 'band': slot['band'], 'freq': slot['freq'], 'port': slot['port'],
         'secs': None if secs is None else round(secs), 'detail': (detail or '')[:160]}
    e['last_test'] = t
    if result == 'ok':
        e['last_ok'] = t
        if e.get('fails_in_row', 0) >= NOTIFY_AFTER and e.get('alerted'):
            notify(f'HF path OK again: {name}', f"{e['call']} answered on {slot['band']} ({slot['freq']:.4f} dial).")
        e['fails_in_row'] = 0
        e['busy_tries'] = 0
        e['alerted'] = False
    elif result == 'busy':
        e['busy_tries'] = e.get('busy_tries', 0) + 1
    else:
        e['busy_tries'] = 0
        e['fails_in_row'] = e.get('fails_in_row', 0) + 1
        if e['fails_in_row'] >= NOTIFY_AFTER and not e.get('alerted'):
            bands = sorted({h.get('band') for h in st.get('history', [])[-20:]
                            if h.get('partner') == name and h.get('result') in ('failed', 'error')} | {slot['band']})
            notify(f'HF path failing: {name}',
                   f"{e['call']}: {e['fails_in_row']} HF tests in a row failed ({', '.join(b for b in bands if b)}). "
                   f"Last: {detail}. Internet forwarding is not affected.")
            e['alerted'] = True
    hist = st.setdefault('history', [])
    hist.append(dict(t, partner=name))
    del hist[:-300]
    day = now.strftime('%Y-%m-%d')
    if st.get('day') != day:
        st['day'], st['calls_today'] = day, 0
    if result != 'error' or 'ATTACH' not in (detail or ''):
        st['calls_today'] = st.get('calls_today', 0) + 1


def lock():
    try:
        os.makedirs(os.path.dirname(LOCK_FILE), exist_ok=True)
        fh = open(LOCK_FILE, 'a+')
    except OSError:
        return open(os.devnull)
    try:
        fcntl.flock(fh, fcntl.LOCK_EX | fcntl.LOCK_NB)
    except OSError:
        return None
    return fh


def main():
    global QUIET
    ap = argparse.ArgumentParser(description='HF path test to each forwarding partner every 24-36 h',
                                 formatter_class=argparse.RawDescriptionHelpFormatter, epilog=__doc__)
    g = ap.add_mutually_exclusive_group(required=True)
    g.add_argument('--due', action='store_true', help='test the partner most overdue, if any (the timer)')
    g.add_argument('--list', action='store_true', help="show each partner's HF slots and when it is next tested")
    g.add_argument('--now', metavar='PARTNER', help='test this partner now, in its current window')
    ap.add_argument('--dry-run', action='store_true', help='say what would be tested; transmit nothing')
    ap.add_argument('--quiet', action='store_true', help='log file only')
    ap.add_argument('--linmail', help='linmail.cfg (default: <paths.linbpq>/linmail.cfg)')
    a = ap.parse_args()
    QUIET = a.quiet
    if a.due and not ENABLED:
        return 0

    path = a.linmail or bpq_db_config.default_linbpq_path('linmail.cfg')
    try:
        partners = read_partners(path)
    except OSError as e:
        log(f'linmail.cfg: {e}')
        return 1
    fh = lock()
    if fh is None:
        if not QUIET:
            print('Another hf-path-test run is busy; try again in a few minutes.')
        return 3
    try:
        conn = db()
    except Exception as e:  # noqa: BLE001
        log(f'database: {e}')
        conn = None
    now = datetime.now(timezone.utc).replace(tzinfo=None, microsecond=0)
    st = load_state()
    due = plan(partners, conn, st, now)
    st.update({'generated_at': iso(now), 'enabled': ENABLED, 'live': LIVE, 'min_hours': MIN_H, 'max_hours': MAX_H,
               'max_tests_per_day': MAX_DAY})
    if st.get('day') != now.strftime('%Y-%m-%d'):
        st['day'], st['calls_today'] = now.strftime('%Y-%m-%d'), 0

    if a.list:
        save_state(st)
        print(f"{'Partner':<9} {'Status':<30} {'Last HF proof':<20} {'Next test due':<20} HF slots")
        for name, e in sorted(st['partners'].items()):
            sl = ', '.join(f"{s['times']} {s['band']} {s['freq']:.4f}" + ('' if s['in_segment'] else ' (out of segment)')
                           for s in e.get('slots', []))
            print(f"{name:<9} {e.get('status', ''):<30} {(e.get('last_good_hf') or 'none seen'):<20} "
                  f"{(e.get('due_at') or '—'):<20} {sl}")
        print(f"\n{'LIVE: tests transmit.' if LIVE else 'Watch only (live is false): nothing is transmitted.'} "
              f"{'' if ENABLED else 'hf_path_test.enabled is false: the timer does nothing.'} "
              f"Calls today: {st.get('calls_today', 0)} of {MAX_DAY}.")
        return 0

    try:
        if a.now:
            name = a.now.strip().upper()
            p = partners.get(name)
            if not p or not p['slots']:
                print(f'{name}: no HF line in its connect script.')
                return 1
            minute = now.hour * 60 + now.minute
            here = [s for s in p['slots'] if s['in_segment'] and in_window(s, minute)]
            if not here:
                print(f'{name}: no in-segment HF slot at {hhmm(minute)}Z. Slots: '
                      + ', '.join(f"{hhmm(s['from'])}-{hhmm(s['to'])} {s['freq']:.4f}" for s in p['slots']))
                return 1
            due = [(now, name, here[0])]
        elif not due:
            save_state(st)
            return 0
        _, name, slot = due[0]
        what = f"{name}: ATTACH {slot['port']} | RADIO {slot['freq']:.6f} {slot['mode']} | C {slot['call']} ({slot['band']})"
        if a.dry_run or (a.due and not LIVE):
            for _, nm, sl in due:                # watch only: say each due partner once every 3 h
                w = from_iso((st['partners'][nm].get('would_test') or {}).get('at'))
                if a.dry_run or not w or now - w >= timedelta(hours=3):
                    log(('watch only, would test ' if not a.dry_run else 'would test ')
                        + f"{nm}: ATTACH {sl['port']} | RADIO {sl['freq']:.6f} {sl['mode']} | C {sl['call']} ({sl['band']})")
                    if not a.dry_run:
                        st['partners'][nm]['would_test'] = {'at': iso(now), 'band': sl['band'], 'freq': sl['freq']}
            save_state(st)
            return 0
        if a.due and conn is None:
            log(f'database unreachable: no test (it decides who is due); {name} waits')
            save_state(st)
            return 0
        lastrun = max((from_iso(h.get('at')) for h in st.get('history', [])[-1:]), default=None)
        if a.due and lastrun and now - lastrun < timedelta(minutes=GAP_MIN) and (st['partners'][name].get('last_test') or {}).get('result') != 'busy':
            save_state(st)                       # spread the tests out: at most one every min_gap_minutes
            return 0
        if a.due and st.get('calls_today', 0) >= MAX_DAY:
            log(f'daily limit reached ({MAX_DAY}); {name} waits for tomorrow')
            save_state(st)
            return 0
        log(f'testing {what}')
        result, secs, detail = test(slot, show=bool(a.now) and not QUIET)
        record(st, name, slot, result, secs, detail, now)
        st['partners'][name]['status'] = {'ok': 'ok', 'busy': 'waiting to retry'}.get(result, 'failing' if st['partners'][name].get('fails_in_row', 0) >= NOTIFY_AFTER else 'waiting to retry')
        st['partners'][name].pop('would_test', None)
        log(f"{name} {slot['band']} {slot['freq']:.4f}: {result}" + (f' in {secs:.0f} s' if secs is not None else '')
            + f' — {detail}')
        save_state(st)
        return 0
    finally:
        if conn:
            conn.close()


if __name__ == '__main__':
    sys.exit(main())
