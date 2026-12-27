#!/usr/bin/env python3
"""
bulletin-rejects.py — which forwarding partners reject (already have) what
this BBS offers them, and which routing box sends it.   (v1.6.1-p47)

Read-only. Reads the LinBPQ BBS logs (log_YYMMDD_BBS.txt) for the last N days
and, from linmail.cfg, only the BBSForwarding routing lists (TOCalls,
ATCalls, HRoutes, HRoutesP): no passwords, scripts, addresses or users.
Paths come from config.php (paths.logs, paths.linbpq), as for the other
dashboard scripts. Run as root, since the logs and linmail.cfg are often
readable only by root:

    sudo python3 /var/www/bpq-dashboard/scripts/bulletin-rejects.py
    sudo python3 .../bulletin-rejects.py --days 14
    sudo python3 .../bulletin-rejects.py --partner KE0GB --list
    sudo python3 .../bulletin-rejects.py --incoming       # what YOU reject from them

A rejected offer means the partner already had that message (normally from
another partner, sooner). Over the internet that costs one short line per
offer; over RF it costs airtime. Partners near 100% rejected on a large
number of offers gain nothing from those routes, unless they are a deliberate
backup path (e.g. SITREP over RF for when the internet is down).
"""
import argparse, collections, datetime, os, re, sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
try:
    import bpq_db_config as cfgmod
except Exception:
    cfgmod = None

EMERGENCY = {'SITREP', 'TPRFN', 'TTP', 'ARES', 'RACES', 'EMCOMM', 'ICS', 'NTS', 'SHARES', 'SKYWARN'}
LINE = re.compile(r'^(\d{6})\s+(\d{2}:\d{2}:\d{2})\s+([<>|?])(\S+)\s+(.*?)\s*$')
FC = re.compile(r'^FC\s+[EC]M\s+(\S+)\s+\d+\s+\d+\s+(\S+)\s+(\S+)\s+(\S+)\s+([BPT])\b', re.I)
FAB = re.compile(r'^F[AB]\s+([BPT])\s+(\S+)\s+(\S+)\s+(\S+)\s+(\S+)\s+\d+', re.I)
FS = re.compile(r'^FS\s+(\S+)', re.I)
REJ, ACC = set('-NR'), set('+YA!')


def read_routes(path):
    try:
        cfg = open(path, errors='replace').read()
    except OSError as e:
        sys.exit(f'cannot read {path}: {e} (run with sudo, or give --linmail)')
    m = re.search(r'BBSForwarding\s*:\s*\{', cfg)
    if not m:
        sys.exit(f'no BBSForwarding section in {path}')
    # only inside BBSForwarding { ... }: stop at its closing brace, never read BBSUsers
    depth, i = 1, m.end()
    while i < len(cfg) and depth:
        depth += {'{': 1, '}': -1}.get(cfg[i], 0); i += 1
    section = cfg[m.end():i - 1]
    out = {}
    for bm in re.finditer(r'(?m)^\s*([A-Za-z0-9\-]{1,12})\s*:\s*\{([^{}]*)\}', section):
        name, body = bm.group(1).upper(), bm.group(2)
        r = {}
        for k in ('TOCalls', 'ATCalls', 'HRoutes', 'HRoutesP'):
            km = re.search(r'\b' + k + r'\s*=\s*"([^"]*)"', body)
            r[k] = [x.strip().upper() for x in re.split(r'[|,\s]+', km.group(1)) if x.strip()] if km else []
        em = re.search(r'\bEnabled\s*=\s*(-?\d+)', body)
        r['Enabled'] = int(em.group(1)) if em else 1
        out[name] = r
    return out


def why(dest, r):
    """Which box sends a bulletin TO@AT to this partner."""
    to, _, at = dest.partition('@')
    at0 = at.split('.')[0]
    if to in r['TOCalls']:
        return f'TO box: {to}'
    if at0 in r['ATCalls'] or at in r['ATCalls']:
        return f'AT box: {at0}'
    if r['HRoutes']:
        hit = [h for h in r['HRoutes'] if h in at.split('.') or h == 'WW']
        return 'Flood HR box: ' + ('/'.join(hit) if hit else '/'.join(r['HRoutes']))
    return 'personal HR or alias'


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument('--days', type=int, default=7)
    ap.add_argument('--partner', help='only this partner (e.g. KE0GB)')
    ap.add_argument('--list', action='store_true', help='also list each rejected message')
    ap.add_argument('--incoming', action='store_true', help='what this BBS rejects from partners instead')
    ap.add_argument('--logs', help='LinBPQ log folder (default: config.php paths.logs)')
    ap.add_argument('--linmail', help='linmail.cfg (default: config.php paths.linbpq/linmail.cfg)')
    a = ap.parse_args()

    logs = a.logs or (cfgmod.default_logs_dir() if cfgmod else '.')
    linmail = a.linmail or (cfgmod.default_linbpq_path('linmail.cfg') if cfgmod else 'linmail.cfg')
    routes = read_routes(linmail)
    want = a.partner.upper().split('-')[0] if a.partner else None

    today = datetime.datetime.now(datetime.timezone.utc).date()
    files = [os.path.join(logs, f'log_{(today - datetime.timedelta(days=i)).strftime("%y%m%d")}_BBS.txt')
             for i in range(a.days - 1, -1, -1)]
    found = [f for f in files if os.path.isfile(f)]
    if not found:
        sys.exit(f'no BBS logs for the last {a.days} days in {logs} (give --logs)')

    offer_dir, answer_dir = ('<', '>') if a.incoming else ('>', '<')
    pending = collections.defaultdict(list)
    stats = collections.defaultdict(lambda: {'off': 0, 'rej': 0, 'by': collections.Counter(), 'rows': []})
    for fn in found:
        for raw in open(fn, errors='replace'):
            m = LINE.match(raw.rstrip('\r\n'))
            if not m:
                continue
            day, tm, d, who, rest = m.groups()
            p = who.upper().split('-')[0]
            if p not in routes or (want and p != want):
                continue
            if d == offer_dir:
                f = FC.match(rest)
                if f:
                    bid, frm, at, to, _t = f.groups(); pending[p].append((bid, frm, f'{to}@{at}'.upper())); continue
                f = FAB.match(rest)
                if f:
                    _t, frm, at, to, bid = f.groups(); pending[p].append((bid, frm, f'{to}@{at}'.upper())); continue
            if d == answer_dir:
                f = FS.match(rest)
                if f and pending[p]:
                    codes = [c for c in f.group(1) if not c.isdigit()]
                    for (bid, frm, dest), c in zip(pending[p], codes):
                        s = stats[p]; s['off'] += 1
                        if c.upper() in REJ:
                            s['rej'] += 1; s['by'][(dest, frm)] += 1; s['rows'].append((day, tm, bid, dest, frm))
                    pending[p] = []

    side = 'you reject from them' if a.incoming else 'they reject from you'
    print(f'Bulletin offers over the last {a.days} days ({len(found)} log files), {side}.\n')
    print(f'{"Partner":<9}{"Offered":>8}{"Rejected":>9}{"Rate":>6}   Verdict')
    flagged = []
    for p in sorted(routes, key=lambda x: (-stats[x]['off'], x)):
        if want and p != want:
            continue
        s = stats[p]
        rate = 100 * s['rej'] / s['off'] if s['off'] else 0
        if not s['off']:
            v = '-'
        elif s['off'] >= 50 and rate >= 90:
            v = 'TRIM candidate'; flagged.append(p)
        elif s['off'] >= 20 and rate >= 60:
            v = 'review'; flagged.append(p)
        else:
            v = 'keep'
        print(f'{p:<9}{s["off"]:>8}{s["rej"]:>9}{rate:>5.0f}%   {v}')

    for p in flagged:
        s, r = stats[p], routes[p]
        print(f'\n== {p}: top rejected, and the box that sends them')
        boxes = collections.Counter()
        for (dest, frm), n in s['by'].most_common():
            boxes[why(dest, r)] += n
        for (dest, frm), n in s['by'].most_common(8):
            print(f'  {n:5d}  {dest:<22} from {frm:<9} <- {why(dest, r)}')
        print('  by box: ' + ', '.join(f'{b} ({n})' for b, n in boxes.most_common()))
        emerg = sorted({d.split('@')[0] for (d, _f) in s['by'] if d.split('@')[0] in EMERGENCY})
        if emerg:
            print(f'  note: {", ".join(emerg)} is emergency/net traffic; if {p} is your backup path for it'
                  ' (e.g. over RF), keep it even when rejected in normal times.')

    if not a.incoming and not want:
        ww = [p for p, r in routes.items() if 'WW' in r['HRoutes'] and r['Enabled']]
        keep = [p for p in ww if p not in flagged]
        if ww and not keep:
            print('\nNote: every partner with WW in its Flood HR box is flagged. Keep WW on at least one'
                  ' dependable hub, so bulletins written on this BBS still reach the network.')

    if a.list:
        for p in flagged if not want else [want]:
            print(f'\n== {p}: every rejected message')
            for row in stats[p]['rows']:
                print('  {} {}  {:<16} {:<22} from {}'.format(*row))
    print('\nRead-only: nothing was changed. Edit routes in BPQ web > Mail Mgmt > Forwarding > partner, then Update.')


if __name__ == '__main__':
    main()
