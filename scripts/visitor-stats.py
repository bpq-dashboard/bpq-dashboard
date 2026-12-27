#!/usr/bin/env python3
"""
visitor-stats.py - who visits the station's web sites, v1.6.1-p61 (asked by K1AJD).

Runs as root from visitor-stats.timer (every 10 minutes), because nginx's
access logs are readable by root only. It reads what nginx logged since the
last run and keeps one row per page view:

    time, site, page, referring site, city / region / country, rough map
    position, phone or computer, and a visitor id that changes every day.

IP addresses and browser strings are NOT kept: the location comes from the
free DB-IP "IP to City Lite" database on the station (no lookups go out), and
the visitor id is a hash of address + browser with a salt that is thrown away
each day, so it can't be turned back into an address. Page views are kept for
visitor_stats.keep_days (default 90) days; daily totals are kept for good.

What counts as a page view: a GET answered 200/304 for a page (/, .php, .html,
.htm) that isn't an API call, from something that isn't a robot, and (by
default) not from your own LAN. A web site hosted elsewhere (e.g. on a hosting
company) can be counted too: each of its pages loads
    https://YOUR-DASHBOARD/sv.php?s=www&p=/page.html&r=referrer
and those requests are counted as views of site "www" (sv.php just answers 204).

Output: <web root>/data/visitors.json (read by Admin > Visitors; /data/ is
closed to the web) and /var/lib/bpq-dashboard/visitors/ (page views, daily
totals, state). Log: visitor-stats.log.

    sudo python3 visitor-stats.py            # what the timer runs
    sudo python3 visitor-stats.py --status   # logs found, geo database, totals
    sudo python3 visitor-stats.py --rebuild  # rebuild visitors.json from what is kept
"""
import argparse
import fcntl
import glob
import gzip
import hashlib
import ipaddress
import json
import os
import re
import secrets
import shutil
import subprocess
import sys
import time
import urllib.parse
import urllib.request
from datetime import datetime, timedelta, timezone

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import bpq_db_config  # noqa: E402
import mmdb_lite  # noqa: E402

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
_C = bpq_db_config.load_config_section('visitor_stats') or {}
ENABLED = _C.get('enabled', True) not in (False, 0, '0', 'false')
KEEP_DAYS = max(7, min(400, int(_C.get('keep_days', 90) or 90)))
INCLUDE_LAN = bool(_C.get('include_lan', False))
SITES = {str(k).lower(): str(v)[:32] for k, v in (_C.get('sites') or {}).items()} if isinstance(_C.get('sites'), dict) else {}
MAP_PAGES = [str(p) for p in (_C.get('map_pages') or ['/', '/index.php'])]
EXTRA_EXCLUDE = [str(p) for p in (_C.get('exclude_paths') or [])]
EXCLUDE_NETS = []
for _n in (_C.get('exclude_ips') or []):
    try:
        EXCLUDE_NETS.append(ipaddress.ip_network(str(_n), strict=False))
    except ValueError:
        pass
LOGS_CFG = [str(p) for p in (_C.get('logs') or [])]
GEO_URL = str(_C.get('geo_url') or 'https://download.db-ip.com/free/dbip-city-lite-{ym}.mmdb.gz')

VAR = str(_C.get('data_dir') or '/var/lib/bpq-dashboard/visitors')
GEO_DIR = os.path.join(os.path.dirname(VAR), 'geo')
GEO_FILE = os.path.join(GEO_DIR, 'dbip-city-lite.mmdb')
STATE = os.path.join(VAR, 'state.json')
TOTALS = os.path.join(VAR, 'totals.json')
OUT = os.path.join(ROOT, 'data', 'visitors.json')
LOCK = '/run/visitor-stats.lock'
QUIET = False

COMBINED = re.compile(r'^(?P<ip>\S+) \S+ \S+ \[(?P<t>[^\]]+)\] "(?P<req>[^"]*)" (?P<st>\d{3}) \S+ "(?P<ref>[^"]*)" "(?P<ua>[^"]*)"')
WITH_HOST = re.compile(r'^(?P<host>[A-Za-z0-9.\-_:\[\]]+) (?P<ip>\S+) \S+ \S+ \[(?P<t>[^\]]+)\] "(?P<req>[^"]*)" (?P<st>\d{3}) \S+ "(?P<ref>[^"]*)" "(?P<ua>[^"]*)"')
BOT = re.compile(r'bot|crawl|spider|slurp|curl|wget|python|go-http|httpclient|java/|libwww|okhttp|axios|node-fetch|'
                 r'scan|zgrab|masscan|nmap|nikto|sqlmap|semrush|ahrefs|mj12|dotbot|petal|yandex|baidu|bing|gpt|claude|'
                 r'anthropic|perplexity|bytespider|headless|phantom|monitor|uptime|preview|facebookexternalhit|whatsapp|'
                 r'telegram|discord|slack|feed|rss|validator|lighthouse|pingdom|statuscake|^-$|^$', re.I)
MOBILE = re.compile(r'mobile|android|iphone|ipad|ipod', re.I)
PAGE_EXT = re.compile(r'(/|\.php|\.html?)$', re.I)
EXCLUDE = [re.compile(p, re.I) for p in (
    r'api\.php$', r'^/_nav\.html$', r'^/sv\.php$',
    r'^/(public-status|callsign-lookup|health-check|install-check|bpq-nodes-api|station-status|hamqsl)\.php$',
    r'^/(cache|data|logs|includes|scripts)/',
)] + [re.compile(p, re.I) for p in EXTRA_EXCLUDE]
API_QUERY = re.compile(r'(^|&)(action|format|ajax|since|after|json|callback|calls)=', re.I)
SITE_RE = re.compile(r'^[a-z0-9][a-z0-9.\-]{0,31}$')
PAGE_RE = re.compile(r'^/[A-Za-z0-9._~\-/]{0,120}$')
MONTHS = {m: i for i, m in enumerate(('Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'), 1)}


def log(msg):
    line = f"{datetime.now(timezone.utc):%Y-%m-%d %H:%M:%S}Z {msg}"
    try:
        with open(bpq_db_config.app_log_path('visitor-stats.log'), 'a') as f:
            f.write(line + '\n')
    except OSError:
        pass
    if not QUIET:
        print(line)


def jload(path, default):
    try:
        with open(path) as f:
            return json.load(f)
    except (OSError, ValueError):
        return default


def jsave(path, obj, mode=0o600):
    tmp = path + '.tmp'
    with open(tmp, 'w') as f:
        json.dump(obj, f, separators=(',', ':'))
    os.chmod(tmp, mode)
    os.replace(tmp, path)


# ── where nginx logs ─────────────────────────────────────────────────────────
def find_logs():
    if LOGS_CFG:
        return [p for p in LOGS_CFG if os.path.isfile(p)]
    found = []
    try:
        out = subprocess.run(['nginx', '-T'], capture_output=True, text=True, timeout=20).stdout
        for m in re.finditer(r'^\s*access_log\s+([^\s;]+)', out, re.M):
            p = m.group(1)
            if p != 'off' and not p.startswith(('syslog:', 'memory:')) and p not in found:
                found.append(p)
    except (OSError, subprocess.SubprocessError):
        pass
    if '/var/log/nginx/access.log' not in found:
        found.append('/var/log/nginx/access.log')
    return [p for p in found if os.path.isfile(p)]


def new_lines(path, st):
    """Lines nginx added to path since the last run; follows a logrotate rename to path.1."""
    s = st.get(path) or {}
    try:
        info = os.stat(path)
    except OSError:
        return []
    chunks = []
    if s and s.get('ino') != info.st_ino:
        old = path + '.1'
        try:
            if os.stat(old).st_ino == s.get('ino'):
                with open(old, 'rb') as f:
                    f.seek(s.get('pos', 0))
                    chunks.append(f.read())
        except OSError:
            pass
        s = {}
    pos = s.get('pos', 0) if s else 0
    if pos > info.st_size:
        pos = 0
    with open(path, 'rb') as f:
        f.seek(pos)
        data = f.read()
    cut = data.rfind(b'\n') + 1                 # leave a half-written last line for next time
    chunks.append(data[:cut])
    st[path] = {'ino': info.st_ino, 'pos': pos + cut if cut else pos}
    return b''.join(chunks).decode('utf-8', 'replace').splitlines()


def parse_time(t):
    # 26/Dec/2026:03:15:02 -0500
    try:
        d, mon, y = t[0:2], t[3:6], t[7:11]
        hh, mm, ss = int(t[12:14]), int(t[15:17]), int(t[18:20])
        sign = -1 if t[21] == '-' else 1
        off = sign * (int(t[22:24]) * 60 + int(t[24:26]))
        tz = timezone(timedelta(minutes=off))
        return datetime(int(y), MONTHS[mon], int(d), hh, mm, ss, tzinfo=tz)
    except (ValueError, KeyError, IndexError):
        return None


def private(ip):
    try:
        a = ipaddress.ip_address(ip)
    except ValueError:
        return True
    if a.version == 6 and a.ipv4_mapped:
        a = a.ipv4_mapped
    if any(a in n for n in EXCLUDE_NETS):
        return True
    return (a.is_private or a.is_loopback or a.is_link_local) and not INCLUDE_LAN


def host_of(url):
    try:
        h = urllib.parse.urlsplit(url).hostname or ''
    except ValueError:
        h = ''
    return h.lower()[:80]


_PAGE_CACHE = {}
_MARKUP = re.compile(rb'<!doctype html|<html', re.I)


def is_page(path):
    """True when path is a real page in the web root (v1.6.1-p61): an .html/.htm file, a .php file
    that outputs a web page (has <!doctype html> / <html>), or a folder with an index. Scanners
    asking for /webui/ or /mcp/ (answered by a catch-all) and API endpoints (.php that return data)
    are not pages."""
    if path in _PAGE_CACHE:
        return _PAGE_CACHE[path]
    root = os.path.realpath(ROOT)
    fs = os.path.realpath(os.path.join(root, path.lstrip('/')))
    ok = False
    if fs == root or fs.startswith(root + os.sep):
        if path.endswith('/'):
            cands = [os.path.join(fs, i) for i in ('index.php', 'index.html', 'index.htm')]
        else:
            cands = [fs]
        for c in cands:
            if not os.path.isfile(c):
                continue
            if c.lower().endswith(('.html', '.htm')):
                ok = True
            elif c.lower().endswith('.php'):
                try:
                    with open(c, 'rb') as f:
                        ok = bool(_MARKUP.search(f.read(262144)))
                except OSError:
                    ok = False
            if ok:
                break
    if len(_PAGE_CACHE) < 5000:
        _PAGE_CACHE[path] = ok
    return ok


def classify(m):
    """(site, page, referrer host) for a page view, or None."""
    req = m.group('req').split(' ')
    if len(req) < 2 or req[0] != 'GET':
        return None
    st = int(m.group('st'))
    path, _, query = req[1].partition('?')
    if path == '/sv.php':                       # beacon from a site hosted elsewhere
        if st not in (200, 204):
            return None
        q = urllib.parse.parse_qs(query)
        site = (q.get('s', ['www'])[0] or 'www').lower()
        page = q.get('p', ['/'])[0] or '/'
        if not SITE_RE.match(site) or not PAGE_RE.match(page):
            return None
        return site, page, host_of(q.get('r', [''])[0]), True
    if st not in (200, 304) or not PAGE_EXT.search(path) or not PAGE_RE.match(path):
        return None
    if any(r.search(path) for r in EXCLUDE) or (query and API_QUERY.search(query)):
        return None
    if not is_page(path):
        return None
    host = (m.groupdict().get('host') or '').lower().split(':')[0]
    if host:
        site = SITES.get(host, host)
    else:
        site = 'map' if path in MAP_PAGES else 'dashboard'
    ref = host_of(m.group('ref'))
    if host and ref == host:
        ref = ''
    return site, path, ref, False


# ── geo database ─────────────────────────────────────────────────────────────
def geo_update(force=False):
    try:
        age = time.time() - os.path.getmtime(GEO_FILE)
    except OSError:
        age = None
    if not force and age is not None and age < 32 * 86400:
        return
    stamp = os.path.join(GEO_DIR, 'download.failed')
    try:
        if not force and time.time() - os.path.getmtime(stamp) < 86400:
            return                                  # failed in the last day: try again tomorrow
    except OSError:
        pass
    os.makedirs(GEO_DIR, mode=0o755, exist_ok=True)
    now = datetime.now(timezone.utc)
    prev = (now.replace(day=1) - timedelta(days=1))
    for ym in (f'{now:%Y-%m}', f'{prev:%Y-%m}'):
        url = GEO_URL.format(ym=ym)
        tmp_gz = GEO_FILE + '.gz.tmp'
        tmp = GEO_FILE + '.tmp'
        try:
            req = urllib.request.Request(url, headers={'User-Agent': 'bpq-dashboard visitor-stats (monthly)'})
            with urllib.request.urlopen(req, timeout=180) as r, open(tmp_gz, 'wb') as f:
                shutil.copyfileobj(r, f)
            with gzip.open(tmp_gz, 'rb') as g, open(tmp, 'wb') as f:
                shutil.copyfileobj(g, f)
            rd = mmdb_lite.Reader(tmp)
            ok = (mmdb_lite.place(rd.get('8.8.8.8')) or {}).get('country') == 'US'
            rd.close()
            if not ok:
                raise ValueError('test lookup failed')
            os.chmod(tmp, 0o644)
            os.replace(tmp, GEO_FILE)
            log(f'geo database updated: DB-IP City Lite {ym} ({os.path.getsize(GEO_FILE) // 1048576} MB)')
            try:
                os.remove(stamp)
            except OSError:
                pass
            return
        except Exception as e:  # noqa: BLE001 - try the previous month, keep the old file
            log(f'geo database {ym}: {type(e).__name__}: {e}')
        finally:
            for p in (tmp_gz, tmp):
                try:
                    os.remove(p)
                except OSError:
                    pass
    try:
        open(stamp, 'w').close()
    except OSError:
        pass


def geo_reader():
    try:
        return mmdb_lite.Reader(GEO_FILE)
    except (OSError, ValueError):
        return None


# ── collect ──────────────────────────────────────────────────────────────────
def collect(state):
    logs = find_logs()
    if not logs:
        log('no nginx access log found (set visitor_stats.logs in config.php)')
        return {}
    geo = geo_reader()
    gcache = {}
    salts = state.setdefault('salts', {})
    first_run = not state.get('files')
    files = state.setdefault('files', {})
    by_day = {}
    seen = 0
    for path in logs:
        for line in new_lines(path, files):
            m = COMBINED.match(line) or WITH_HOST.match(line)
            if not m:
                continue
            ip, ua = m.group('ip'), m.group('ua')
            if BOT.search(ua) or private(ip):
                continue
            c = classify(m)
            if not c:
                continue
            t = parse_time(m.group('t'))
            if not t:
                continue
            day = t.strftime('%Y-%m-%d')
            salt = salts.get(day)
            if not salt:
                salt = salts[day] = secrets.token_hex(16)
            vid = hashlib.sha256((salt + '|' + ip + '|' + ua).encode()).hexdigest()[:12]
            if ip not in gcache:
                pl = None
                if geo:
                    try:
                        pl = mmdb_lite.place(geo.get(ip))
                    except (ValueError, IndexError):
                        pl = None
                gcache[ip] = pl or {'city': '', 'region': '', 'country': '', 'lat': None, 'lon': None}
            g = gcache[ip]
            by_day.setdefault(day, []).append({
                't': int(t.timestamp()), 'site': c[0], 'page': c[1], 'ref': c[2],
                'cc': g['country'], 'region': g['region'], 'city': g['city'], 'lat': g['lat'], 'lon': g['lon'],
                'dev': 'mobile' if MOBILE.search(ua) else 'computer', 'vid': vid, **({'b': 1} if c[3] else {})})
            seen += 1
    if geo:
        geo.close()
    # keep salts only for today and yesterday (late log lines): older ones are thrown away
    keep = {(datetime.now() - timedelta(days=i)).strftime('%Y-%m-%d') for i in (0, 1)}
    for d in list(salts):
        if d not in keep and d not in by_day:
            del salts[d]
    for day, rows in by_day.items():
        hp = os.path.join(VAR, f'hits-{day}.jsonl')
        with open(os.open(hp, os.O_WRONLY | os.O_CREAT | os.O_APPEND, 0o600), 'a') as f:
            for r in rows:
                f.write(json.dumps(r, separators=(',', ':')) + '\n')
    if seen or first_run:
        log(f'{seen} page view(s) from {len(logs)} log(s)' + (' (first run: today\'s log so far)' if first_run else ''))
    return by_day


def day_rows(day):
    rows = []
    try:
        with open(os.path.join(VAR, f'hits-{day}.jsonl')) as f:
            for line in f:
                try:
                    rows.append(json.loads(line))
                except ValueError:
                    pass
    except OSError:
        pass
    return rows


def update_totals(days):
    tot = jload(TOTALS, {})
    for day in days:
        rows = day_rows(day)
        per = {}
        for r in rows:
            p = per.setdefault(r['site'], {'v': 0, 'u': set()})
            p['v'] += 1
            p['u'].add(r['vid'])
        tot[day] = {s: {'v': p['v'], 'u': len(p['u'])} for s, p in per.items()}
    jsave(TOTALS, tot)
    return tot


def prune():
    cut = (datetime.now() - timedelta(days=KEEP_DAYS)).strftime('%Y-%m-%d')
    for p in glob.glob(os.path.join(VAR, 'hits-*.jsonl')):
        d = os.path.basename(p)[5:15]
        if d < cut:
            os.remove(p)


def summary(tot):
    today = datetime.now().date()
    out = {'generated': datetime.now(timezone.utc).strftime('%Y-%m-%dT%H:%M:%SZ'), 'keep_days': KEEP_DAYS,
           'geo': {'file': os.path.exists(GEO_FILE),
                   'updated': datetime.fromtimestamp(os.path.getmtime(GEO_FILE), timezone.utc).strftime('%Y-%m-%d') if os.path.exists(GEO_FILE) else ''},
           'daily': {}, 'periods': {}, 'recent': []}
    for i in range(365, -1, -1):
        d = (today - timedelta(days=i)).isoformat()
        if d in tot:
            out['daily'][d] = tot[d]
    for n in (1, 7, 30, 90):
        if n > KEEP_DAYS:
            continue
        pages, places, refs, countries, devs, sites = {}, {}, {}, {}, {}, {}
        views = 0
        uniq = 0
        for i in range(n):
            day = (today - timedelta(days=i)).isoformat()
            rows = day_rows(day)
            u = set()
            for r in rows:
                views += 1
                u.add(r['vid'])
                k = r['site'] + '\t' + r['page']
                pages[k] = pages.get(k, 0) + 1
                sites.setdefault(r['site'], {'v': 0, 'u': 0})['v'] += 1
                if r.get('ref'):
                    refs[r['ref']] = refs.get(r['ref'], 0) + 1
                cc = r.get('cc') or '??'
                countries[cc] = countries.get(cc, 0) + 1
                devs[r.get('dev', 'computer')] = devs.get(r.get('dev', 'computer'), 0) + 1
                pk = '|'.join((r.get('city') or '', r.get('region') or '', cc))
                pl = places.setdefault(pk, {'city': r.get('city') or '', 'region': r.get('region') or '', 'cc': cc,
                                            'lat': r.get('lat'), 'lon': r.get('lon'), 'v': 0, '_u': set()})
                pl['v'] += 1
                pl['_u'].add(r['vid'])
            uniq += len(u)
            for s, t in (tot.get(day) or {}).items():
                if s in sites:
                    sites[s]['u'] += t.get('u', 0)
        pl_list = sorted(places.values(), key=lambda x: -x['v'])[:200]
        for p in pl_list:
            p['u'] = len(p.pop('_u'))
        out['periods'][str(n)] = {
            'views': views, 'visitors': uniq, 'sites': sites,
            'pages': [{'site': k.split('\t')[0], 'page': k.split('\t')[1], 'v': v} for k, v in sorted(pages.items(), key=lambda x: -x[1])[:40]],
            'places': pl_list,
            'refs': [{'host': k, 'v': v} for k, v in sorted(refs.items(), key=lambda x: -x[1])[:25]],
            'countries': [{'cc': k, 'v': v} for k, v in sorted(countries.items(), key=lambda x: -x[1])[:40]],
            'devices': devs}
    recent = day_rows(today.isoformat()) + day_rows((today - timedelta(days=1)).isoformat())
    recent.sort(key=lambda r: -r['t'])
    out['recent'] = [{k: r.get(k) for k in ('t', 'site', 'page', 'ref', 'city', 'region', 'cc', 'dev')} for r in recent[:100]]
    os.makedirs(os.path.dirname(OUT), exist_ok=True)
    jsave(OUT, out, 0o644)
    return out


def main():
    global QUIET
    ap = argparse.ArgumentParser(description='Count visits to the station web sites (no IP addresses kept).')
    ap.add_argument('--quiet', action='store_true')
    ap.add_argument('--status', action='store_true')
    ap.add_argument('--rebuild', action='store_true')
    ap.add_argument('--geo-update', action='store_true', help='download the DB-IP City Lite database now')
    a = ap.parse_args()
    QUIET = a.quiet
    if not ENABLED and not a.status:
        return 0
    os.makedirs(VAR, mode=0o700, exist_ok=True)
    if a.status:
        print('enabled:', ENABLED, ' keep_days:', KEEP_DAYS, ' include_lan:', INCLUDE_LAN)
        print('nginx logs:', ', '.join(find_logs()) or 'none found')
        print('geo database:', GEO_FILE if os.path.exists(GEO_FILE) else 'not downloaded yet')
        tot = jload(TOTALS, {})
        for d in sorted(tot)[-7:]:
            print(' ', d, ', '.join(f"{s}: {t['v']} views / {t['u']} visitors" for s, t in tot[d].items()))
        return 0
    lk = open(LOCK, 'w')
    try:
        fcntl.flock(lk, fcntl.LOCK_EX | fcntl.LOCK_NB)
    except OSError:
        return 0
    geo_update(force=a.geo_update)
    state = jload(STATE, {})
    days = set()
    if not a.rebuild:
        days = set(collect(state))
        jsave(STATE, state)
    if a.rebuild:
        days = {os.path.basename(p)[5:15] for p in glob.glob(os.path.join(VAR, 'hits-*.jsonl'))}
        dropped = 0
        for day in sorted(days):                # apply today's page rules to what is kept
            rows = day_rows(day)
            keep = [r for r in rows if r.get('b') or r.get('site') == 'www'
                    or (is_page(r.get('page', '')) and not any(x.search(r.get('page', '')) for x in EXCLUDE))]
            if len(keep) != len(rows):
                dropped += len(rows) - len(keep)
                hp = os.path.join(VAR, f'hits-{day}.jsonl')
                with open(hp + '.tmp', 'w') as f:
                    for r in keep:
                        f.write(json.dumps(r, separators=(',', ':')) + '\n')
                os.chmod(hp + '.tmp', 0o600)
                os.replace(hp + '.tmp', hp)
        log(f'rebuilt from {len(days)} day(s) kept; {dropped} view(s) that are not pages removed')
    days.add(datetime.now().strftime('%Y-%m-%d'))
    tot = update_totals(sorted(days))
    prune()
    summary(tot)
    return 0


if __name__ == '__main__':
    sys.exit(main())
