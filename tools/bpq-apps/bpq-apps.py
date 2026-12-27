#!/usr/bin/env python3
"""
bpq-apps.py - small node applications for LinBPQ (PROP, HUBS, WX, HEARD, TODAY)

LinBPQ hands a user to these through a Telnet-port CMDPORT, e.g. in bpq32.cfg:
    CMDPORT=7373 63001 63002 63003 63004 63005   (HOST 0 .. HOST 5)
    APPLICATION 5,PROP,C 1 HOST 1 S
    APPLICATION 6,HUBS,C 1 HOST 2 S
    APPLICATION 7,WX,C 1 HOST 3 S
    APPLICATION 8,HEARD,C 1 HOST 4 S
    APPLICATION 9,TODAY,C 1 HOST 5 S

Listens on 127.0.0.1 only. Never transmits, never writes anything but its cache.
  PROP  solar figures and band conditions (N0NBH/hamqsl, NOAA SWPC fallback),
        fetched at most every 30 minutes and cached.
  HUBS  the TPRFN hub list and links, read from hubs.txt on each use.
  WX    National Weather Service forecast and alerts for the station, and
        alerts for any state on request (api.weather.gov, cached).
  HEARD stations worked over RF in the last 24 hours (dashboard database).
  TODAY the last 24 hours of mail and RF sessions (dashboard database).
The database is read with its own SELECT-only login, from the systemd
credential 'db' (host/port/user/password/database lines).
"""
import json, os, re, socket, socketserver, sys, threading, time, urllib.request
import xml.etree.ElementTree as ET
from datetime import datetime, timezone

BIND = '127.0.0.1'
PORT_BASE = int(os.environ.get('BPQAPPS_PORT_BASE', 63001))
APP_ORDER = ('PROP', 'HUBS', 'WX', 'HEARD', 'TODAY')       # ports PORT_BASE, +1, +2 ...
LATLON = os.environ.get('BPQAPPS_LATLON', '')     # 'lat,lon' from config.php, set by install.sh
HERE = os.path.dirname(os.path.abspath(__file__))
HUBS_FILE = os.environ.get('BPQAPPS_HUBS', '/etc/bpq-apps/hubs.txt')
CACHE_DIR = os.environ.get('CACHE_DIRECTORY', os.environ.get('BPQAPPS_CACHE', '/var/cache/bpq-apps'))
CACHE = os.path.join(CACHE_DIR, 'prop.json')
STATION = os.environ.get('BPQAPPS_STATION', 'NODE')
REFRESH = 30 * 60
LINGER = float(os.environ.get('BPQAPPS_LINGER', 3))   # seconds to wait after the last text
IDLE = 120                       # seconds a user may sit at a HUBS prompt
UA = f'bpq-apps/1.1 ({STATION} amateur radio packet node)'
HAMQSL = 'https://www.hamqsl.com/solarxml.php'
SWPC_K = 'https://services.swpc.noaa.gov/json/planetary_k_index_1m.json'
CALL_RE = re.compile(r'^[A-Z0-9]{3,7}(-\d{1,2})?$')
QUIT = {'Q', 'QUIT', 'B', 'BYE', 'X', 'EXIT', 'END', '/EX'}
EOL = '\r'                       # packet convention; LinBPQ adds LF for Telnet users
_lock = threading.Lock()


def log(*a):
    print(*a, flush=True)


# ── PROP ─────────────────────────────────────────────────────────────
def _get(url):
    req = urllib.request.Request(url, headers={'User-Agent': UA})
    with urllib.request.urlopen(req, timeout=10) as r:
        return r.read()


def _fetch():
    """Return a dict of current figures, or raise."""
    try:
        root = ET.fromstring(_get(HAMQSL))
        sd = root.find('solardata')
        t = lambda k: (sd.findtext(k) or '').strip()
        bands = {}
        for b in sd.iter('band'):
            if b.get('name') and b.get('time') in ('day', 'night'):
                bands.setdefault(b.get('name'), {})[b.get('time')] = (b.text or '').strip()
        return {'src': 'N0NBH/hamqsl', 'sfi': t('solarflux'), 'ssn': t('sunspots'), 'a': t('aindex'),
                'k': t('kindex'), 'xray': t('xray'), 'geomag': t('geomagfield'), 'noise': t('signalnoise'),
                'bands': bands, 'fetched': time.time()}
    except Exception as e:
        log('hamqsl failed:', e)
    data = json.loads(_get(SWPC_K))           # fallback: planetary K only
    last = data[-1]
    return {'src': 'NOAA SWPC (K index only)', 'k': str(last.get('kp_index', '?')), 'bands': {},
            'fetched': time.time()}


def prop_data():
    with _lock:
        cached = None
        try:
            with open(CACHE) as f:
                cached = json.load(f)
        except Exception:
            pass
        if cached and time.time() - cached.get('fetched', 0) < REFRESH:
            return cached, None
        try:
            fresh = _fetch()
            os.makedirs(CACHE_DIR, exist_ok=True)
            tmp = CACHE + '.tmp'
            with open(tmp, 'w') as f:
                json.dump(fresh, f)
            os.replace(tmp, CACHE)
            return fresh, None
        except Exception as e:
            log('fetch failed:', e)
            return cached, 'Internet sources unreachable'


def tip(hour):
    if 12 <= hour < 22:
        return 'TPRFN tip: 40m by day; 30m into the early evening.'
    if 22 <= hour or hour < 1:
        return 'TPRFN tip: 30m early evening, then 80m.'
    return 'TPRFN tip: 80m at night; 40m from about sunrise.'


def prop_text():
    d, err = prop_data()
    now = datetime.now(timezone.utc)
    out = [f'{STATION} PROP - {now:%d %b %Y %H:%M}Z']
    if not d:
        return out + ['No propagation data available right now. Try later.', tip(now.hour)]
    age = int((time.time() - d.get('fetched', 0)) / 60)
    src = f"Source: {d.get('src', '?')}" + (f', {age} min old' if age >= 1 else '')
    if err:
        src += f' ({err}; showing last copy)'
    figs = [f"{k} {d[key]}" for k, key in (('SFI', 'sfi'), ('SSN', 'ssn'), ('A', 'a'), ('K', 'k'), ('X-ray', 'xray'))
            if d.get(key)]
    out.append('  '.join(figs))
    extra = [f"Geomag: {d['geomag']}" if d.get('geomag') else '', f"Noise: {d['noise']}" if d.get('noise') else '']
    if any(extra):
        out.append('  '.join(x for x in extra if x))
    if d.get('bands'):
        out.append(f"{'Band':<9} {'Day':<6} Night")
        for name in ('80m-40m', '30m-20m', '17m-15m', '12m-10m'):
            b = d['bands'].get(name)
            if b:
                out.append(f"{name:<9} {b.get('day', '-'):<6} {b.get('night', '-')}")
    out += [tip(now.hour), src]
    return out


# ── HUBS ─────────────────────────────────────────────────────────────
def load_hubs():
    path = HUBS_FILE if os.path.exists(HUBS_FILE) else os.path.join(HERE, 'hubs.txt')
    title, hubs, links = 'TPRFN hubs', [], []
    with open(path) as f:
        for line in f:
            line = line.strip()
            if not line or line.startswith('#'):
                continue
            p = [x.strip() for x in line.split('|')]
            if p[0] == 'title' and len(p) > 1:
                title = p[1]
            elif p[0] == 'hub' and len(p) >= 5:
                hubs.append({'region': p[1], 'call': p[2], 'place': p[3], 'gw': p[4].upper() == 'G'})
            elif p[0] == 'link' and len(p) >= 6:
                links.append({'a': p[1], 'b': p[2], 'mi': p[3], 'bands': p[4], 'kind': p[5]})
    return title, hubs, links


def base(c):
    return c.split('-')[0].upper()


def hubs_summary():
    title, hubs, links = load_hubs()
    out = [title, 'Gateways marked *']
    order = []
    for h in hubs:
        if h['region'] not in order:
            order.append(h['region'])
    for r in order:
        calls = [('*' if h['gw'] else '') + h['call'] for h in hubs if h['region'] == r]
        out.append(f'{r:<13}' + ' '.join(calls))
    bb = [l for l in links if l['kind'] == 'backbone']
    if bb:
        chain = [bb[0]['a']] + [l['b'] for l in bb]
        out.append('Backbone: ' + '-'.join(chain))
    return out


def hubs_query(q):
    if not CALL_RE.match(q):
        return ['Type a hub callsign such as N5MDT, or Q to quit.']
    return hub_detail(q)


def hub_detail(q):
    title, hubs, links = load_hubs()
    q = base(q)
    h = next((h for h in hubs if base(h['call']) == q), None)
    if not h:
        return [f'{q} is not a TPRFN hub in this list.']
    out = [f"{h['call']}  {h['place']}  ({h['region']}{', gateway' if h['gw'] else ''})"]
    for l in links:
        if q in (base(l['a']), base(l['b'])):
            other = l['b'] if base(l['a']) == q else l['a']
            out.append(f"  {l['kind']:<8} {other:<7} {l['mi']:>5} mi  {l['bands']}")
    return out


# ── shared fetch cache ───────────────────────────────────────────────
def cached_json(key, url, ttl):
    """JSON from url, cached for ttl seconds; on failure the last copy (with a flag)."""
    path = os.path.join(CACHE_DIR, key + '.json')
    with _lock:
        old = None
        try:
            with open(path) as f:
                old = json.load(f)
        except Exception:
            pass
        if old and time.time() - old.get('_at', 0) < ttl:
            return old['data'], False
        try:
            data = json.loads(_get(url))
            os.makedirs(CACHE_DIR, exist_ok=True)
            with open(path + '.tmp', 'w') as f:
                json.dump({'_at': time.time(), 'data': data}, f)
            os.replace(path + '.tmp', path)
            return data, False
        except Exception as e:
            log('fetch failed:', url, e)
            return (old['data'], True) if old else (None, True)


def cut(t, n=78):
    t = ' '.join(str(t).split())
    return t if len(t) <= n else t[:n - 3] + '...'


# ── WX ───────────────────────────────────────────────────────────────
NWS = 'https://api.weather.gov'


def wx_text():
    now = datetime.now(timezone.utc)
    try:
        lat, lon = [round(float(x), 4) for x in LATLON.split(',')]
    except ValueError:
        return [f'{STATION} WX - {now:%d %b %H:%M}Z', "The station's location isn't set, so there is no weather here."]
    pt, _ = cached_json('wx-point', f'{NWS}/points/{lat},{lon}', 7 * 86400)
    if not pt:
        return [f'{STATION} WX - {now:%d %b %H:%M}Z', 'Weather service unreachable right now. Try later.']
    pr = pt.get('properties', {})
    rl = pr.get('relativeLocation', {}).get('properties', {})
    place = ', '.join(x for x in (rl.get('city'), rl.get('state')) if x) or 'station area'
    out = [f'{STATION} WX - near {place} - {now:%d %b %H:%M}Z']
    al, stale_a = cached_json('wx-alerts-local', f'{NWS}/alerts/active?point={lat},{lon}', 600)
    feats = (al or {}).get('features', [])
    if al is None:
        out.append('Alerts: unavailable right now')
    elif not feats:
        out.append('Alerts: none in effect')
    else:
        out.append(f'Alerts in effect ({len(feats)}):')
        for f in feats[:4]:
            p = f.get('properties', {})
            out.append('  ' + cut(p.get('headline') or p.get('event', '?'), 76))
    fc, stale_f = cached_json('wx-forecast', pr.get('forecast', ''), 1800) if pr.get('forecast') else (None, True)
    periods = (fc or {}).get('properties', {}).get('periods', [])
    for per in periods[:4]:
        hl = 'high' if per.get('isDaytime') else 'low'
        out.append(cut(f"{per.get('name')}: {per.get('shortForecast')}, {hl} {per.get('temperature')}"
                       f"{per.get('temperatureUnit', '')}"))
    if not periods:
        out.append('Forecast unavailable right now.')
    out.append('Source: National Weather Service' + (' (last saved copy)' if stale_a or stale_f else ''))
    return out


def wx_query(q):
    st = q.strip().upper()
    if not re.match(r'^[A-Z]{2}$', st):
        return ['Type a two-letter state such as GA, or Q to quit.']
    al, stale = cached_json(f'wx-alerts-{st}', f'{NWS}/alerts/active?area={st}', 600)
    if al is None:
        return ['Alerts unavailable right now.']
    feats = al.get('features', [])
    if not feats:
        return [f'{st}: no alerts in effect.']
    seen, out = {}, [f'{st}: {len(feats)} alert(s) in effect' + (' (last saved copy)' if stale else '')]
    for f in feats:
        p = f.get('properties', {})
        seen.setdefault(p.get('event', '?'), []).append(p.get('areaDesc', ''))
    for ev, areas in list(seen.items())[:10]:
        out.append(cut(f'  {ev}: ' + '; '.join(areas), 78))
    return out


# ── database (HEARD, TODAY) ──────────────────────────────────────────
def db():
    cdir = os.environ.get('CREDENTIALS_DIRECTORY', '')
    path = os.path.join(cdir, 'db') if cdir else os.environ.get('BPQAPPS_DB', '/etc/bpq-apps/db.conf')
    cfg = {}
    with open(path) as f:
        for line in f:
            if '=' in line and not line.lstrip().startswith('#'):
                k, v = line.split('=', 1)
                cfg[k.strip()] = v.strip()
    import pymysql
    return pymysql.connect(host=cfg.get('host', 'localhost'), port=int(cfg.get('port', 3306)),
                           user=cfg['user'], password=cfg['password'], database=cfg['database'],
                           connect_timeout=5, read_timeout=10, charset='utf8mb4')


def query(sql, args=()):
    con = db()
    try:
        with con.cursor() as c:
            c.execute(sql, args)
            return c.fetchall()
    finally:
        con.close()


MODEM = {'vara': 'VARA', 'data2g': 'Data2G', 'mercury': 'Mercury', 'vhf': 'VHF'}


def heard_text():
    now = datetime.now(timezone.utc)
    out = [f'{STATION} HEARD - RF contacts, last 24 hours, to {now:%H:%M}Z']
    try:
        rows = query("""
          SELECT base_call, MAX(session_start), COUNT(*),
                 SUBSTRING_INDEX(GROUP_CONCAT(COALESCE(band,'') ORDER BY session_start DESC),',',1),
                 SUBSTRING_INDEX(GROUP_CONCAT(modem ORDER BY session_start DESC),',',1),
                 ROUND(AVG(avg_snr_db))
          FROM rf_connections
          WHERE session_start >= UTC_TIMESTAMP() - INTERVAL 24 HOUR AND status = 'success'
          GROUP BY base_call ORDER BY MAX(session_start) DESC LIMIT 20""")
    except Exception as e:
        log('HEARD db:', e)
        return out + ['Not available right now.']
    if not rows:
        return out + ['No RF contacts in the last 24 hours.']
    out.append(f"{'Call':<9} {'Last':>5}  {'Band':<7} {'Modem':<8} {'S/N':>4}  Sessions")
    for call, last, n, band, modem, snr in rows:
        band = {'WL2K': 'Winlink', '': '-'}.get(band, band)
        if modem == 'vhf' and band == '-':
            band = 'VHF'
        sn = '' if snr is None else f'{int(snr):+d}'
        out.append(f"{call:<9} {last:%H:%M}  {band:<7} {MODEM.get(modem, modem):<8} {sn:>4}  {n}")
    out.append('Times UTC. S/N in dB, averaged over the sessions.')
    return out


RF_MEDIA = {'VARA', 'DATA2G', 'MERCURY', 'AX.25'}
NET_MEDIA = {'AXIP', 'NETROM', 'TELNET'}


def today_text():
    now = datetime.now(timezone.utc)
    out = [f'{STATION} TODAY - last 24 hours to {now:%H:%M}Z']
    try:
        msgs = query("""SELECT direction, msg_type, UPPER(COALESCE(medium,'')), COUNT(*), COALESCE(SUM(size_bytes),0)
                        FROM rf_messages WHERE msg_time >= UTC_TIMESTAMP() - INTERVAL 24 HOUR
                        GROUP BY direction, msg_type, UPPER(COALESCE(medium,''))""")
        sess = query("""SELECT modem, COUNT(*), SUM(status='success') FROM rf_connections
                        WHERE session_start >= UTC_TIMESTAMP() - INTERVAL 24 HOUR GROUP BY modem""")
        top = query("""SELECT partner, COUNT(*) FROM rf_messages
                       WHERE msg_time >= UTC_TIMESTAMP() - INTERVAL 24 HOUR
                         AND UPPER(COALESCE(medium,'')) IN ('VARA','DATA2G','MERCURY','AX.25')
                       GROUP BY partner ORDER BY COUNT(*) DESC LIMIT 3""")
    except Exception as e:
        log('TODAY db:', e)
        return out + ['Not available right now.']
    for d, word in (('in', 'Received'), ('out', 'Sent')):
        rows = [r for r in msgs if r[0] == d]
        n = sum(r[3] for r in rows)
        kb = sum(int(r[4]) for r in rows) / 1024
        by = {t: sum(r[3] for r in rows if r[1] == t) for t in 'BPT'}
        rf = sum(r[3] for r in rows if r[2] in RF_MEDIA)
        net = sum(r[3] for r in rows if r[2] in NET_MEDIA)
        out.append(f'{word:<9} {n:>5} msgs {kb:>7.0f} KB  (bulletins {by["B"]}, personal {by["P"]}, traffic {by["T"]})')
        out.append(f'{"":<9} by radio {rf}, by internet/network {net}' + (f', path not logged {n - rf - net}' if n - rf - net else ''))
    if sess:
        parts = [f'{MODEM.get(m, m)} {int(ok or 0)}/{n}' for m, n, ok in sess]
        out.append('RF sessions (connected/tried): ' + ', '.join(parts))
    else:
        out.append('RF sessions: none')
    if top:
        out.append('Busiest RF partners: ' + ', '.join(f'{p} ({n})' for p, n in top))
    return out


# ── server ───────────────────────────────────────────────────────────
class Handler(socketserver.StreamRequestHandler):
    app = None

    def send(self, lines):
        self.wfile.write((EOL.join(lines) + EOL).encode('ascii', 'replace'))
        self.wfile.flush()

    def readline(self, timeout):
        """One line ended by CR or LF (LinBPQ sends CR). None on timeout or hang-up."""
        buf = getattr(self, '_buf', b'')
        deadline = time.time() + timeout
        while True:
            m = re.search(rb'[\r\n]', buf)
            if m:
                line, sep, buf = buf[:m.start()], buf[m.start():m.end()], buf[m.end():]
                if not line and sep == b'\n' and getattr(self, '_last', b'') == b'\r':
                    self._last = b''           # the LF of a CR LF pair: not a line
                    continue
                self._last, self._buf = sep, buf
                return line.decode('ascii', 'replace').strip().upper()[:40]
            left = deadline - time.time()
            if left <= 0 or len(buf) > 200:
                self._buf = b''
                return None
            self.connection.settimeout(left)
            try:
                d = self.connection.recv(256)
            except (socket.timeout, OSError):
                self._buf = buf
                return None
            if not d:
                return None
            buf += d

    def handle(self):
        # LinBPQ sends the user's callsign as the first line; don't depend on it
        first = self.readline(1.5)
        user = first if first and CALL_RE.match(first) else '?'
        log(f'{self.app} {user}')
        intro, ask, answer = APPS[self.app]
        try:
            self.send(intro())
            if not answer:
                return
            pending = first if first and not CALL_RE.match(first) else None
            for _ in range(10):
                self.send([ask])
                q = pending if pending is not None else self.readline(IDLE)
                pending = None
                if not q or q in QUIT:
                    self.send(['73'])
                    return
                self.send(answer(q))
        except (BrokenPipeError, ConnectionResetError) as e:
            log(f'{self.app} {user} hung up: {e}')

    def finish(self):
        # give LinBPQ time to pass the text on before the link closes
        try:
            self.wfile.flush()
            time.sleep(LINGER)
            self.connection.shutdown(socket.SHUT_WR)
            time.sleep(0.5)
        except OSError:
            pass
        super().finish()


class Server(socketserver.ThreadingTCPServer):
    allow_reuse_address = True
    daemon_threads = True


def serve(app, port):
    h = type(app, (Handler,), {'app': app})
    s = Server((BIND, port), h)
    log(f'{app} on {BIND}:{port}')
    s.serve_forever()


APPS = {
    'PROP':  (prop_text, None, None),
    'HUBS':  (hubs_summary, 'Hub callsign for its links, or Q to quit:', hubs_query),
    'WX':    (wx_text, 'State for its alerts (e.g. GA), or Q to quit:', wx_query),
    'HEARD': (heard_text, None, None),
    'TODAY': (today_text, None, None),
}

if __name__ == '__main__':
    if len(sys.argv) > 1:          # quick test: bpq-apps.py prop|hubs|wx|heard|today [argument]
        app = sys.argv[1].upper()
        intro, ask, answer = APPS[app]
        print('\n'.join(answer(sys.argv[2].upper()) if len(sys.argv) > 2 and answer else intro()))
        sys.exit()
    for i, app in enumerate(APP_ORDER[1:], 1):
        threading.Thread(target=serve, args=(app, PORT_BASE + i), daemon=True).start()
    serve(APP_ORDER[0], PORT_BASE)
