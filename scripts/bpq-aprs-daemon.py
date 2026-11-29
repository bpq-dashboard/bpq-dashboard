#!/usr/bin/env python3
"""
bpq-aprs-daemon.py — Persistent APRS-IS connection daemon for BPQ Dashboard
Stays connected to APRS-IS 24/7, parses packets, writes cache files.
Managed by systemd as bpq-aprs.service

Beacon (2026-10-16): when the sysop switches it on in the APRS Map's
BBS Info editor (data/stations/bbs-info.json), the daemon also sends the
BBS's position to APRS-IS every N minutes — as an object ("TPRFN BBS") or
as the login callsign's own position — so it shows on aprs.fi. Off by
default; needs a verified login (real passcode, not -1) and a marker
position. Status goes into cache/aprs/aprs-daemon.json ('beacon').
"""

import socket
import json
import time
import re
import os
import sys
import fcntl
import threading
import logging
import math
from datetime import datetime

# ── Config ─────────────────────────────────────────────────────────
APRS_HOST    = 'rotate.aprs2.net'
APRS_PORT    = 14580
# Test hook only: BPQ_APRS_SERVER=host:port points the daemon elsewhere.
if os.environ.get('BPQ_APRS_SERVER', '').count(':') == 1:
    APRS_HOST, _p = os.environ['BPQ_APRS_SERVER'].split(':')
    APRS_PORT = int(_p)
# Login + filter come from config.php 'aprs' (and 'station') — nothing
# station-specific is hard-coded here any more (2026-09-26).
#   'aprs' => ['callsign' => 'YOURCALL-1', 'passcode' => 'YOUR_PASSCODE', 'filter' => '']
# passcode -1 = receive-only. Empty filter = r/<station lat>/<lon>/80
# (80 km ~ the page's 50-mile circle; exact position stays server-side).
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import bpq_db_config  # noqa: E402
_APRS = bpq_db_config.load_config_section('aprs')
_STN  = bpq_db_config.load_config_section('station')
APRS_CALL    = str(_APRS.get('callsign') or 'YOURCALL-1').upper()
APRS_PASS    = str(_APRS.get('passcode') or '-1')
try:   # v1.6.1: map range in km (config aprs.range_km), 10–500, default 80
    APRS_RANGE_KM = max(10, min(500, int(float(_APRS.get('range_km') or 80))))
except (TypeError, ValueError):
    APRS_RANGE_KM = 80
APRS_FILTER  = str(_APRS.get('filter') or '').strip() or (
    f"r/{float(_STN.get('lat') or 0):.4f}/{float(_STN.get('lon') or 0):.4f}/{APRS_RANGE_KM}")
APRS_VERSION = 'BPQ-Dashboard 1.0'   # Must be: name SPACE version
# v1.6.1: a sound modem's AGWPE port (config.php 'agw'), listen-only:
# APRS heard on RF goes onto the map, marked as heard on RF; the modem's
# status and the last frames go to cache/agw for Admin > Modems.
_AGW = bpq_db_config.load_config_section('agw')
# (1.6.0-p2 added "g/<call>" to the filter here. On N3MEL's station the
# server then sent only those messages and no positions, so the map
# emptied. Taken out in p5: APRS-IS already delivers messages for the
# login callsign while it beacons, which the BBS beacon does.)

# Same folder bpq-aprs.php reads: <web root>/cache/aprs
CACHE_DIR    = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'cache', 'aprs')
STATIONS_FILE= os.path.join(CACHE_DIR, 'stations.json')
HISTORY_FILE = os.path.join(CACHE_DIR, 'history.json')
MESSAGES_FILE= os.path.join(CACHE_DIR, 'messages.json')
DAEMON_FILE  = os.path.join(CACHE_DIR, 'aprs-daemon.json')
LOCK_FILE    = os.environ.get('BPQ_APRS_LOCK') or '/tmp/bpq-aprs-daemon.lock'
# Beacon settings, written by station-storage.php (saveBbsInfo)
BBS_INFO_FILE = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))),
                             'data', 'stations', 'bbs-info.json')
BEACON_STATE  = os.path.join(CACHE_DIR, 'beacon-state.json')
AGW_CACHE     = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'cache', 'agw')
# choices made on Admin > Modems (on top of config.php 'agw'); picked up without a restart
AGW_SETTINGS  = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'data', 'agw-settings.json')
agw_manager   = None
# v1.6.1: LinBPQ's own AGW port (AGWPORT in bpq32.cfg), a packet monitor for
# every LinBPQ port. Monitor only: never transmits, not put on the APRS map.
AGW_BPQ_CACHE    = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'cache', 'agw-bpq')
AGW_BPQ_SETTINGS = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'data', 'agw-bpq-settings.json')
rf_heard      = {}     # v1.6.1: call -> when last heard on the radio (any APRS frame)
RF_HEARD_SECS = 3600   # "heard on RF recently": within the hour
RF_BEACON_MIN = 30     # minutes: the station beacon goes out on RF at most this often
RF_MSG_TRIES  = 3      # a message we send goes out on RF up to 3 times, a minute apart, until acked

def heard_on_rf(call):
    return time.time() - rf_heard.get(str(call).upper(), 0) < RF_HEARD_SECS

def rf_send(info, why, to=None):
    """v1.6.1: also send this APRS packet on the radio, if transmit is on for
    this kind and (for messages) the station was heard on RF lately."""
    if not agw_manager or not agw_manager.tx_allows(why):
        return False
    if to is not None and not heard_on_rf(to):
        return False
    return agw_manager.send_aprs(info, why)
# v1.6.1 inbox: messages to APRS_CALL kept until the sysop deletes them
# (bpq-aprs.php inbox / inbox_delete); sent.json = what the page sent
# (marked acked here); autoreply.json = when each sender last got one.
INBOX_FILE    = os.path.join(CACHE_DIR, 'inbox.json')
SENT_FILE     = os.path.join(CACHE_DIR, 'sent.json')
INBOX_LOCK    = os.path.join(CACHE_DIR, 'inbox.lock')
AUTOREPLY_STATE = os.path.join(CACHE_DIR, 'autoreply.json')
INBOX_MAX     = 500
AUTOREPLY_GAP = 6 * 3600     # one auto-reply per sender per 6 hours
AUTOREPLY_SKIP_IF_WE_WROTE = 2 * 3600   # not to someone we messaged lately

MAX_STATIONS  = 1000
MAX_MESSAGES  = 200
MAX_AGE_HRS   = 12          # keep stations heard within 12 hours
TRACK_MAX_PTS = 500         # max track points per station
SAVE_INTERVAL = 15          # write cache every N seconds
KEEPALIVE_INT = 180         # send keepalive every 3 minutes
RECONNECT_WAIT= 30          # seconds before reconnect attempt
BEACON_CHECK  = 30          # look at bbs-info.json every N seconds
BEACON_MIN_INT= 10          # minutes; never beacon more often than this
BEACON_CHANGE_GAP = 120     # seconds; an edited beacon goes out after this gap

logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s %(levelname)s %(message)s',
    datefmt='%Y-%m-%d %H:%M:%S'
)
log = logging.getLogger('bpq-aprs')

# ── State ───────────────────────────────────────────────────────────
stations  = {}   # call -> station dict
history   = {}   # call -> [position points]
messages  = []   # list of message dicts
lock      = threading.Lock()
connected = False
verified  = False   # APRS-IS said "verified" (a real passcode) — beacons need it
sock      = None
send_lock = threading.Lock()   # keepalive + beacon share the socket
beacon_status = {'enabled': False}
stats     = {'packets': 0, 'positions': 0, 'messages': 0, 'rf': 0, 'start': time.time()}
RF_KEYS   = ('rfTs', 'rfPort', 'rfDirect', 'rfVia')

# ── Ensure cache dir ────────────────────────────────────────────────
os.makedirs(CACHE_DIR, exist_ok=True)

# ── Single instance lock ────────────────────────────────────────────
lock_fd = open(LOCK_FILE, 'w')
try:
    fcntl.flock(lock_fd, fcntl.LOCK_EX | fcntl.LOCK_NB)
except IOError:
    log.error('Another instance is running. Exiting.')
    exit(1)

# ── APRS Packet Parser ──────────────────────────────────────────────
def parse_packet(line):
    line = line.strip()
    if not line or line.startswith('#'):
        return None

    m = re.match(r'^([A-Z0-9\-\/]+)>([^:,]+)([^:]*):(.*)$', line, re.I)
    if not m:
        return None

    frm     = m.group(1).upper()
    dest    = m.group(2).upper()
    path    = m.group(3).strip(',')
    payload = m.group(4)

    if not frm or len(frm) > 12:
        return None

    # Message packet
    if payload and payload[0] == ':':
        mm = re.match(r'^:([A-Z0-9\-\/\s]{1,9})\s*:(.+)$', payload)
        if mm:
            msg_dest = mm.group(1).strip()
            body = mm.group(2)
            # v1.6.1: keep the message number ({12} or reply-ack {12}AB) for acks
            nm = re.search(r'\{([A-Za-z0-9]{1,5})(\}[A-Za-z0-9]{0,5})?\s*$', body)
            msg_no = nm.group(1) if nm else ''
            msg_text = (body[:nm.start()] if nm else body).strip()
            ar = re.match(r'^(ack|rej)([A-Za-z0-9]{1,5})\s*$', msg_text, re.I)
            return {
                'call': frm, 'type': 'msg', 'isMsg': True,
                'msgDest': msg_dest, 'msgText': msg_text, 'msgNo': msg_no,
                'ackType': ar.group(1).lower() if ar else '', 'ackNo': ar.group(2) if ar else '',
                'path': path, 'ts': int(time.time())
            }
        return None

    # v1.6.1: objects (;NAME_____*DDHHMMz...) and items ()NAME!...) are named
    # by their own name, not the station that sends them. One sender often
    # posts many (Winlink's server posts every RMS gateway as an object), so
    # keying them by the sender made them one marker that jumped around.
    # '_' instead of '*' / '!' = killed: the object is taken off the map.
    obj_name = sender = None
    killed = False
    if payload[:1] == ';' and len(payload) >= 18 and payload[10] in '*_':
        obj_name, killed = payload[1:10].strip(), payload[10] == '_'
        payload = payload[18:]                      # after the 7-character timestamp
    elif payload[:1] == ')':
        im = re.match(r'^\)([^!_]{3,9})([!_])', payload)
        if im:
            obj_name, killed = im.group(1).strip(), im.group(2) == '_'
            payload = payload[im.end():]
    if obj_name is not None:
        if not obj_name or not re.match(r'^[\x20-\x7e]+$', obj_name):
            return None
        sender, frm = frm, obj_name.upper()
        if killed:
            return {'call': frm, 'isMsg': False, 'killed': True, 'sender': sender, 'ts': int(time.time())}

    # v1.6.1: Mic-E (Kenwood / Yaesu radios: position in the destination
    # call) and compressed positions (base-91), common on RF, then the
    # plain DDmm.mmN/DDDmm.mmW form.
    alt = None if obj_name is not None else _mic_e(dest, payload)
    if alt is None:
        start = 0 if obj_name is not None else (1 if payload[:1] in '!=' else 8 if payload[:1] in '/@' else -1)
        if start >= 0:
            alt = _compressed(payload[start:])
    speed = course = None
    if alt:
        lat, lon, symtbl, symbol, comment, speed, course = alt
        comment = comment.strip()[:200]
    else:
        # Position — find DDmm.mmN/DDDmm.mmW pattern anywhere in payload.
        # v1.6.1: position ambiguity (spaces for the last digits, as Winlink's
        # gateway objects use) is read as the middle of the area it covers.
        pos = re.search(r'(\d{2})([0-9 ]{2}\.[0-9 ]{1,2})([NS])(.)(\d{3})([0-9 ]{2}\.[0-9 ]{1,2})([EW])(.?)', payload)
        if not pos or pos.group(2).startswith(' ') and pos.group(2)[1] != ' ':
            return None
        amb = lambda m: float(m.replace(' ', '5') if m.strip(' .') else '30')
        lat = int(pos.group(1)) + amb(pos.group(2)) / 60.0
        lon = int(pos.group(5)) + amb(pos.group(6)) / 60.0
        if pos.group(3) == 'S': lat = -lat
        if pos.group(7) == 'W': lon = -lon
        symtbl  = pos.group(4)
        symbol  = pos.group(8) or '>'
        comment = payload[pos.end():].strip()[:200]

    if not (-90 <= lat <= 90) or not (-180 <= lon <= 180) or (lat == 0 and lon == 0):
        return None

    wx      = symbol == '_' or bool(re.search(r'_\d{3}/', payload))
    mobile  = symbol in ['>', 'k', 'j', 'v', 'u', '<']
    stype   = 'wx' if wx else ('mobile' if mobile else 'fixed')

    altitude = None
    wx_data = {}

    # Speed/course for mobile stations
    cse = re.match(r'^(\d{3})\/(\d{3})', comment)
    if cse and not wx and speed is None:
        course  = int(cse.group(1))
        speed   = round(int(cse.group(2)) * 1.15078, 1)  # knots to mph
        comment = comment[7:]

    # Altitude
    alt = re.search(r'\/A=(\d{6})', comment)
    if alt:
        altitude = int(alt.group(1))  # feet (keep imperial)
        comment  = comment.replace(alt.group(0), '')

    # WX fields — all kept in imperial units
    if wx:
        def _int(m): 
            try: return int(m)
            except: return None

        m = re.search(r'_(\d{3})\/(\d{3})', payload)
        if m:
            wx_data['wind_dir']   = _int(m.group(1))
            wx_data['wind_speed'] = _int(m.group(2))  # mph

        m = re.search(r'g(\d{3})', payload)
        if m: wx_data['gust'] = _int(m.group(1))  # mph

        m = re.search(r't([\-0-9]{3})', payload)
        if m:
            try: wx_data['temp_f'] = int(m.group(1))
            except: pass

        m = re.search(r'r(\d{3})', payload)
        if m: wx_data['rain_1h'] = round(_int(m.group(1)) / 100, 2)  # inches

        m = re.search(r'p(\d{3})', payload)
        if m: wx_data['rain_24h'] = round(_int(m.group(1)) / 100, 2)  # inches

        m = re.search(r'P(\d{3})', payload)
        if m: wx_data['rain_midnight'] = round(_int(m.group(1)) / 100, 2)  # inches

        m = re.search(r'h(\d{2})', payload)
        if m: wx_data['humidity'] = _int(m.group(1))  # %

        m = re.search(r'b(\d{5})', payload)
        if m: wx_data['pressure'] = round(_int(m.group(1)) / 10, 1)  # mbar

        m = re.search(r'[Ll](\d{3,4})', payload)
        if m: wx_data['luminosity'] = _int(m.group(1))  # W/m2

        m = re.search(r's(\d{3})', payload)
        if m: wx_data['snow'] = round(_int(m.group(1)) / 10, 1)  # inches

    # Winlink RMS gateways: the 'a' symbol with a W overlay, or Winlink / RMS in the comment
    winlink = (symtbl == 'W' and symbol == 'a') or bool(re.search(r'\bwinlink\b|\bRMS\b|\bWL2K\b', comment, re.I)) \
        or (obj_name or '').upper().startswith('WL-')

    return {
        'call':     frm,
        'isObject': obj_name is not None,
        'sender':   sender,
        'winlink':  winlink,
        'path':     path,
        'lat':      round(lat, 6),
        'lon':      round(lon, 6),
        'symbol':   symbol,
        'symtbl':   symtbl,
        'comment':  comment.strip(),
        'type':     stype,
        'wx':       wx,
        'wx_data':  wx_data,
        'speed':    speed,
        'course':   course,
        'altitude': altitude,
        'isMsg':    False,
        'ts':       int(time.time()),
    }

def _mic_e(dest, info):
    """v1.6.1: Mic-E position: latitude in the destination call, longitude,
    speed and course in the first bytes of the text. -> tuple or None."""
    if info[:1] not in ('`', "'", '\x1c', '\x1d') or len(info) < 9:
        return None
    d = dest.split('-')[0]
    if len(d) != 6:
        return None
    digs = []
    for c in d:
        if c.isdigit(): digs.append(int(c))
        elif 'A' <= c <= 'J': digs.append(ord(c) - 65)
        elif 'P' <= c <= 'Y': digs.append(ord(c) - 80)
        elif c in 'KLZ': digs.append(0)
        else: return None
    lat = digs[0] * 10 + digs[1] + (digs[2] * 10 + digs[3] + (digs[4] * 10 + digs[5]) / 100.0) / 60.0
    north, lon_off, west = 'P' <= d[3] <= 'Z', 'P' <= d[4] <= 'Z', 'P' <= d[5] <= 'Z'
    b = [ord(x) - 28 for x in info[1:7]]
    deg = b[0] + (100 if lon_off else 0)
    if 180 <= deg <= 189: deg -= 80
    elif 190 <= deg <= 199: deg -= 190
    mins = b[1] - 60 if b[1] >= 60 else b[1]
    if not (0 <= deg <= 179 and 0 <= mins < 60 and 0 <= b[2] < 100):
        return None
    lon = deg + (mins + b[2] / 100.0) / 60.0
    speed = b[3] * 10 + b[4] // 10
    if speed >= 800: speed -= 800
    course = (b[4] % 10) * 100 + b[5]
    if course >= 400: course -= 400
    cm = info[9:]
    cm = re.sub(r'^[`\'\]>]', '', cm)          # radio-type byte at the start of the comment
    cm = re.sub(r'^[!-{]{3}\}', '', cm)          # base-91 altitude (xxx})
    return ((lat if north else -lat), (-lon if west else lon), info[8], info[7], cm,
            round(speed * 1.15078, 1) if speed else None, course if speed else None)

def _compressed(s):
    """v1.6.1: compressed position: table, 4 lat + 4 lon base-91 bytes,
    symbol, 3 bytes course/speed. -> tuple or None."""
    if len(s) < 13 or not re.match(r'^[/\\A-Za-j]', s) or not all('!' <= c <= '{' for c in s[1:9]):
        return None
    if re.match(r'^.\d{4}\.\d', s):
        return None                              # that's a plain position
    b91 = lambda t: sum((ord(c) - 33) * 91 ** (3 - i) for i, c in enumerate(t))
    lat = 90 - b91(s[1:5]) / 380926.0
    lon = -180 + b91(s[5:9]) / 190463.0
    tbl = s[0] if not ('a' <= s[0] <= 'j') else str(ord(s[0]) - 97)   # a-j = overlay 0-9
    speed = course = None
    if s[10] != ' ' and len(s) >= 13 and '!' <= s[10] <= 'z' and (ord(s[12]) - 33) & 0x18 != 0x10:
        c, sp = ord(s[10]) - 33, ord(s[11]) - 33
        if 0 <= c <= 89:
            course, speed = c * 4, round((1.08 ** sp - 1) * 1.15078, 1)
    return lat, lon, tbl, s[9], s[13:], speed, course

# ── State update ────────────────────────────────────────────────────
def update_state(pkt):
    global messages
    rf = pkt.pop('rf', None)          # v1.6.1: {'port','direct','via'} when heard on RF (AGW)
    if rf:
        pkt['heardRf'] = True
    with lock:
        if rf:
            stats['rf'] += 1
        if pkt['isMsg']:
            # the same message heard on RF and from APRS-IS: keep one copy (marked RF)
            twin = next((m for m in messages[:30] if m.get('call') == pkt['call'] and
                         m.get('msgText') == pkt.get('msgText') and m.get('msgNo') == pkt.get('msgNo') and
                         abs(m.get('ts', 0) - pkt['ts']) < 120), None)
            if pkt.get('msgDest', '').upper() == APRS_CALL:
                # handle_own_message keeps one copy in the inbox (retries / twins only re-acked)
                threading.Thread(target=handle_own_message, args=(dict(pkt),), daemon=True).start()
            if twin:
                if rf:
                    twin['rf'] = True
            else:
                if rf:
                    pkt['rf'] = True
                messages.insert(0, pkt)
                messages = messages[:MAX_MESSAGES]
                stats['messages'] += 1
        elif pkt.get('killed'):
            # v1.6.1: an object / item its sender took off the air
            if stations.get(pkt['call'], {}).get('isObject'):
                stations.pop(pkt['call'], None)
                history.pop(pkt['call'], None)
        else:
            call = pkt['call']
            prev = stations.get(call) or {}
            if rf:
                pkt.update({'rfTs': pkt['ts'], 'rfPort': rf.get('port'),
                            'rfDirect': bool(rf.get('direct')), 'rfVia': rf.get('via') or ''})
            else:
                for k in RF_KEYS:       # heard on RF earlier: keep that
                    if k in prev:
                        pkt[k] = prev[k]
            # Update station
            stations[call] = pkt

            # Update track history
            if call not in history:
                history[call] = []
            hist = history[call]
            # Only add if position changed
            if not hist or hist[-1]['lat'] != pkt['lat'] or hist[-1]['lon'] != pkt['lon']:
                hist.append({
                    'lat':   pkt['lat'],
                    'lon':   pkt['lon'],
                    'ts':    pkt['ts'],
                    'speed': pkt['speed'],
                    'path':  pkt['path'],
                })
                history[call] = hist[-TRACK_MAX_PTS:]

            stats['positions'] += 1

        stats['packets'] += 1

def prune_old():
    """Remove stations older than MAX_AGE_HRS"""
    cutoff = time.time() - (MAX_AGE_HRS * 3600)
    with lock:
        old = [c for c,s in stations.items() if s.get('ts',0) < cutoff]
        for c in old:
            del stations[c]
            history.pop(c, None)
        if old:
            log.info(f'Pruned {len(old)} old stations')

# ── Cache writer ────────────────────────────────────────────────────
def save_cache():
    while True:
        try:
            time.sleep(SAVE_INTERVAL)
            prune_old()
            with lock:
                st_copy  = dict(stations)
                hi_copy  = dict(history)
                ms_copy  = list(messages)

            # Write atomically
            for path, data in [
                (STATIONS_FILE, st_copy),
                (HISTORY_FILE,  hi_copy),
                (MESSAGES_FILE, ms_copy),
            ]:
                tmp = path + '.tmp'
                with open(tmp, 'w') as f:
                    json.dump(data, f)
                os.replace(tmp, path)

            # Write daemon heartbeat
            daemon_state = {
                'connected': connected,
                'ts':        int(time.time()),
                'stations':  len(st_copy),
                'packets':   stats['packets'],
                'positions': stats['positions'],
                'messages':  stats['messages'],
                'uptime':    int(time.time() - stats['start']),
                'call':      APRS_CALL,
                'verified':  verified,
                'beacon':    dict(beacon_status),
                'rf':        stats['rf'],
                'agw':       bool(agw_manager and agw_manager.on),
            }
            tmp = DAEMON_FILE + '.tmp'
            with open(tmp, 'w') as f:
                json.dump(daemon_state, f)
            os.replace(tmp, DAEMON_FILE)
            # v1.6.1: stations heard on the radio in the last hour (bpq-aprs.php: send on RF?)
            cut = time.time() - RF_HEARD_SECS
            for c in [c for c, t in rf_heard.items() if t < cut]:
                rf_heard.pop(c, None)
            _write_json(os.path.join(CACHE_DIR, 'rf-heard.json'), {c: int(t) for c, t in rf_heard.items()})

        except Exception as e:
            log.error(f'Cache save error: {e}')

# ── Load existing cache on startup ──────────────────────────────────
def load_cache():
    global messages
    for fpath, target, name in [
        (STATIONS_FILE, stations,  'stations'),
        (HISTORY_FILE,  history,   'history'),
    ]:
        if os.path.exists(fpath):
            try:
                with open(fpath) as f:
                    data = json.load(f)
                target.update(data)
                log.info(f'Loaded {len(data)} {name} from cache')
            except Exception as e:
                log.warning(f'Could not load {name}: {e}')

    if os.path.exists(MESSAGES_FILE):
        try:
            with open(MESSAGES_FILE) as f:
                messages = json.load(f)
            log.info(f'Loaded {len(messages)} messages from cache')
        except Exception as e:
            log.warning(f'Could not load messages: {e}')

# ── APRS-IS connection ──────────────────────────────────────────────
def connect_aprs():
    global sock, connected, verified
    while True:
        try:
            log.info(f'Connecting to {APRS_HOST}:{APRS_PORT}')
            s = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
            s.settimeout(30)
            s.connect((APRS_HOST, APRS_PORT))

            # Read banner
            banner = s.recv(512).decode('utf-8', errors='replace').strip()
            log.info(f'Banner: {banner}')

            # Login
            login = f'user {APRS_CALL} pass {APRS_PASS} vers {APRS_VERSION} filter {APRS_FILTER}\r\n'
            s.sendall(login.encode())

            # Read login response
            resp = s.recv(512).decode('utf-8', errors='replace').strip()
            log.info(f'Login: {resp}')

            verified = bool(re.search(r'\bverified\b', resp, re.I)) and 'unverified' not in resp.lower()
            if not verified:
                log.warning('Login unverified — check passcode (receive-only; no beacons)')

            s.settimeout(60)
            sock = s
            connected = True
            log.info(f'Connected and authenticated as {APRS_CALL}')
            return True

        except Exception as e:
            log.error(f'Connect failed: {e}. Retrying in {RECONNECT_WAIT}s')
            connected = False
            try: s.close()
            except: pass
            time.sleep(RECONNECT_WAIT)

def keepalive_thread():
    """Send periodic keepalive to prevent APRS-IS timeout"""
    while True:
        time.sleep(KEEPALIVE_INT)
        if connected and sock:
            try:
                with send_lock:
                    sock.sendall(b'#keepalive\r\n')
                log.debug('Keepalive sent')
            except:
                pass

def reader_thread():
    """Main packet reading loop"""
    global connected, sock
    buf = ''
    while True:
        if not connected or not sock:
            time.sleep(1)
            continue
        try:
            data = sock.recv(4096)
            if not data:
                raise ConnectionError('Server closed connection')
            
            buf += data.decode('utf-8', errors='replace')
            while '\n' in buf:
                line, buf = buf.split('\n', 1)
                line = line.strip()
                if not line:
                    continue
                if line.startswith('#'):
                    log.debug(f'Server: {line}')
                    continue
                pkt = parse_packet(line)
                if pkt:
                    update_state(pkt)

        except socket.timeout:
            # Normal — just no data, send keepalive
            if connected and sock:
                try:
                    with send_lock:
                        sock.sendall(b'#keepalive\r\n')
                except:
                    connected = False
        except Exception as e:
            log.error(f'Reader error: {e}')
            connected = False
            try: sock.close()
            except: pass
            sock = None
            time.sleep(2)
            connect_aprs()
            buf = ''

# ── Inbox, acks and auto-reply (v1.6.1) ────────────────────────────
class _InboxLock:
    """flock shared with bpq-aprs.php, which deletes from the same files."""
    def __enter__(self):
        self.f = open(INBOX_LOCK, 'a')
        fcntl.flock(self.f, fcntl.LOCK_EX)
        return self
    def __exit__(self, *a):
        fcntl.flock(self.f, fcntl.LOCK_UN)
        self.f.close()

def _read_list(path):
    try:
        with open(path) as f:
            d = json.load(f)
        return d if isinstance(d, list) else []
    except Exception:
        return []

def _write_json(path, data):
    tmp = path + '.tmp'
    with open(tmp, 'w') as f:
        json.dump(data, f)
    os.replace(tmp, path)

def _base(call):
    return str(call or '').upper().split('-')[0]

_AUTO_TEXT_RE = re.compile(r'^\s*(\[AA\]|AA:)|auto.?(reply|answer|respon)|away from', re.I)

def read_autoreply_config():
    try:
        with open(BBS_INFO_FILE) as f:
            info = json.load(f)
    except Exception:
        return None
    if not isinstance(info, dict) or not info.get('autoreply_enabled'):
        return None
    text = ''.join(ch for ch in str(info.get('autoreply_text') or '')
                   if 32 <= ord(ch) < 127 and ch not in '|~{')
    text = ' '.join(text.split())
    return ('[AA] ' + text)[:67] if text else None

def send_message(to, text, msg_no=''):
    """One APRS message as APRS_CALL (needs a verified login)."""
    if not verified:
        raise ConnectionError('login not verified (passcode -1 or wrong): cannot send')
    line = f'{APRS_CALL}>{BEACON_TOCALL},TCPIP*::{to.upper():<9}:{text}' + (f'{{{msg_no}' if msg_no else '')
    _send_line(line)
    return line

def handle_own_message(pkt):
    """A message addressed to APRS_CALL: ack it, keep it, maybe auto-reply."""
    frm, text, no = pkt['call'], pkt.get('msgText', ''), pkt.get('msgNo', '')
    now = int(time.time())
    try:
        if pkt.get('ackType'):
            # an ack/rej for something the page sent: mark it in sent.json
            with _InboxLock():
                sent = _read_list(SENT_FILE)
                hit = False
                for m in sent:   # newest first: the latest one still waiting
                    if m.get('to', '').upper() == frm and m.get('status') == 'sent' and \
                            str(m.get('msgno', '')).lstrip('0') == pkt['ackNo'].lstrip('0'):
                        m['status'] = 'acked' if pkt['ackType'] == 'ack' else 'rejected'
                        m['ack_ts'] = now
                        hit = True
                        break
                if hit:
                    _write_json(SENT_FILE, sent)
            return
        if no:
            try:
                send_message(frm, 'ack' + no)
            except Exception as e:
                log.warning(f'No ack sent to {frm} on APRS-IS: {e}')
            # v1.6.1: and on the radio, when the message came that way (or the sender is heard on RF)
            if pkt.get('heardRf') or heard_on_rf(frm):
                rf_send(f':{frm:<9}:ack{no}', 'acks')
        with _InboxLock():
            inbox = _read_list(INBOX_FILE)
            dup = any(m.get('from') == frm and (
                        (no and m.get('msgno') == no and now - m.get('ts', 0) < 3600) or
                        (m.get('text') == text and now - m.get('ts', 0) < 600))
                      for m in inbox[:50])
            if dup:
                return                       # a retry: acked again above, not stored twice
            inbox.insert(0, {'id': f'{now}-{frm}-{no or len(inbox)}', 'from': frm, 'to': APRS_CALL,
                             'text': text, 'msgno': no, 'ts': now, 'rf': bool(pkt.get('heardRf'))})
            _write_json(INBOX_FILE, inbox[:INBOX_MAX])
            sent = _read_list(SENT_FILE)
        log.info(f'Message from {frm}: {text}')

        reply = read_autoreply_config()
        if not reply or _base(frm) == _base(APRS_CALL) or _AUTO_TEXT_RE.search(text):
            return
        if any(m.get('to', '').upper() == frm and now - m.get('ts', 0) < AUTOREPLY_SKIP_IF_WE_WROTE for m in sent):
            return                           # a conversation the sysop started (or a service answering)
        try:
            with open(AUTOREPLY_STATE) as f:
                st = json.load(f)
            if not isinstance(st, dict):
                st = {}
        except Exception:
            st = {}
        if now - int(st.get(frm, 0)) < AUTOREPLY_GAP:
            return
        sent_any = False
        try:
            send_message(frm, reply)
            sent_any = True
        except Exception as e:
            log.warning(f'Auto-reply not sent on APRS-IS: {e}')
        if (pkt.get('heardRf') or heard_on_rf(frm)) and rf_send(f':{frm:<9}:{reply}', 'autoreply'):
            sent_any = True
        if not sent_any:
            return
        st[frm] = now
        st = {k: v for k, v in st.items() if now - int(v) < AUTOREPLY_GAP}
        _write_json(AUTOREPLY_STATE, st)
        with _InboxLock():
            sent = _read_list(SENT_FILE)
            sent.insert(0, {'to': frm, 'text': reply, 'msgno': '', 'ts': now, 'status': 'auto',
                            'rf': bool(agw_manager and agw_manager.tx_allows('autoreply') and (pkt.get('heardRf') or heard_on_rf(frm)))})
            _write_json(SENT_FILE, sent[:INBOX_MAX])
        log.info(f'Auto-reply sent to {frm}')
    except Exception as e:
        log.error(f'Own-message handling failed: {e}')

# ── Beacon (2026-10-16) ─────────────────────────────────────────────
BEACON_TOCALL = 'APRS'
_OBJ_NAME_RE  = re.compile(r'^[A-Za-z0-9 .\-/]{1,9}$')

def aprs_lat(lat):
    """41.729167 -> '4143.75N' (APRS ddmm.mm, 0.01' ~ 18 m)."""
    h = 'N' if lat >= 0 else 'S'
    lat = abs(lat)
    d = int(lat)
    m = round((lat - d) * 60, 2)
    if m >= 60:
        d, m = d + 1, 0.0
    return f'{d:02d}{m:05.2f}{h}'

def aprs_lon(lon):
    """-72.708333 -> '07242.50W'."""
    h = 'E' if lon >= 0 else 'W'
    lon = abs(lon)
    d = int(lon)
    m = round((lon - d) * 60, 2)
    if m >= 60:
        d, m = d + 1, 0.0
    return f'{d:03d}{m:05.2f}{h}'

def clean_comment(text):
    """Printable ASCII only, none of | ~ (APRS-IS reserved), 43 chars max."""
    t = ''.join(ch for ch in str(text or '') if 32 <= ord(ch) < 127 and ch not in '|~')
    return ' '.join(t.split())[:43]

def read_beacon_config():
    """Beacon settings from bbs-info.json -> dict, or (None, reason)."""
    try:
        with open(BBS_INFO_FILE) as f:
            info = json.load(f)
    except FileNotFoundError:
        return None, 'off'
    except Exception as e:
        return None, f'bbs-info.json unreadable: {e}'
    if not isinstance(info, dict) or not info.get('beacon_enabled'):
        return None, 'off'
    try:
        lat = float(info.get('lat')); lon = float(info.get('lon'))
    except (TypeError, ValueError):
        return None, 'no marker position set (BBS Info → Marker position)'
    if not (-90 <= lat <= 90 and -180 <= lon <= 180) or (lat == 0 and lon == 0):
        return None, 'marker position out of range'
    btype = 'position' if info.get('beacon_type') == 'position' else 'object'
    name  = str(info.get('beacon_name') or '').rstrip()
    if btype == 'object' and not _OBJ_NAME_RE.match(name or ''):
        return None, 'object name must be 1-9 letters, digits, space . - /'
    try:
        interval = int(info.get('beacon_interval') or 30)
    except (TypeError, ValueError):
        interval = 30
    interval = max(BEACON_MIN_INT, min(120, interval))
    sym = info.get('beacon_symbol') if info.get('beacon_symbol') in BEACON_SYMBOLS else 'bbs'
    return {
        'type': btype, 'name': name, 'lat': lat, 'lon': lon, 'symbol': sym,
        'comment': clean_comment(info.get('beacon_comment')),
        'interval': interval,
    }, None

# v1.6.1: (table, symbol): /B = BBS or PBBS, /n = node, W overlay on \\a = Winlink gateway
BEACON_SYMBOLS = {'bbs': ('/', 'B'), 'node': ('/', 'n'), 'winlink': ('W', 'a')}

def build_beacon(cfg, kill=False):
    """APRS-IS line for the beacon (without CRLF)."""
    tbl, sym = BEACON_SYMBOLS.get(cfg.get('symbol') or 'bbs', BEACON_SYMBOLS['bbs'])
    pos = aprs_lat(cfg['lat']) + tbl + aprs_lon(cfg['lon']) + sym
    if cfg['type'] == 'object':
        ts = time.strftime('%d%H%Mz', time.gmtime())
        body = ';' + cfg['name'].ljust(9)[:9] + ('_' if kill else '*') + ts + pos + cfg['comment']
    else:
        body = '=' + pos + cfg['comment']        # '=' = position, messaging capable
    return f'{APRS_CALL}>{BEACON_TOCALL},TCPIP*:{body}'

def _load_beacon_state():
    try:
        with open(BEACON_STATE) as f:
            d = json.load(f)
            return d if isinstance(d, dict) else {}
    except Exception:
        return {}

def _save_beacon_state(st):
    try:
        tmp = BEACON_STATE + '.tmp'
        with open(tmp, 'w') as f:
            json.dump(st, f)
        os.replace(tmp, BEACON_STATE)
    except Exception as e:
        log.warning(f'Beacon state not saved: {e}')

def _send_line(line):
    if not (connected and sock):
        raise ConnectionError('not connected to APRS-IS')
    with send_lock:
        sock.sendall((line + '\r\n').encode('ascii'))

def beacon_tick(state, now=None):
    """One beacon check. Returns the (possibly updated) state."""
    now = now or time.time()
    cfg, why = read_beacon_config()
    last = state.get('last') or {}          # what we last sent: {type,name,lat,lon,comment,ts,packet}

    # An object that is no longer beaconed (switched off, renamed, or
    # changed to position mode): kill it once so aprs.fi drops it.
    if last.get('type') == 'object' and not last.get('killed'):
        gone = cfg is None or cfg['type'] != 'object' or cfg['name'] != last.get('name')
        if gone and connected and verified:
            try:
                line = build_beacon(dict(last), kill=True)
                _send_line(line)
                log.info(f'Beacon: object killed: {line}')
                last['killed'] = True
                state['last'] = last
                _save_beacon_state(state)
            except Exception as e:
                log.warning(f'Beacon: kill not sent: {e}')

    if cfg is None:
        beacon_status.clear()
        beacon_status.update({'enabled': False, 'state': why if why != 'off' else 'off',
                              'last_sent': last.get('ts'), 'last_packet': last.get('packet')})
        return state

    # v1.6.1: the beacon on the radio too (transmit on, 'beacon' ticked), at most every 30 minutes
    if agw_manager and agw_manager.tx_allows('beacon'):
        rf_last = float(state.get('rf_last') or 0)
        if now - rf_last >= max(RF_BEACON_MIN, cfg['interval']) * 60:
            body = build_beacon(cfg).split(':', 1)[1]
            if agw_manager.send_aprs(body, 'beacon'):
                state['rf_last'] = int(now)
                _save_beacon_state(state)
    beacon_status.clear()
    beacon_status.update({'enabled': True, 'type': cfg['type'], 'name': cfg['name'],
                          'interval': cfg['interval'], 'last_sent': last.get('ts'),
                          'last_packet': last.get('packet')})
    if APRS_PASS in ('', '-1'):
        beacon_status['state'] = "receive-only login (config.php 'aprs' passcode is -1)"
        return state
    if not connected:
        beacon_status['state'] = 'waiting for APRS-IS connection'
        return state
    if not verified:
        beacon_status['state'] = 'APRS-IS login not verified (check the passcode)'
        return state

    same = (last.get('type') == cfg['type'] and last.get('name') == cfg['name']
            and last.get('lat') == cfg['lat'] and last.get('lon') == cfg['lon']
            and last.get('comment') == cfg['comment'] and not last.get('killed'))
    since = now - float(last.get('ts') or 0)
    due = since >= cfg['interval'] * 60 if same else since >= BEACON_CHANGE_GAP
    if not due:
        nxt = (cfg['interval'] * 60 if same else BEACON_CHANGE_GAP) - since
        beacon_status['state'] = 'ok'
        beacon_status['next_in'] = int(max(0, nxt))
        return state
    try:
        line = build_beacon(cfg)
        _send_line(line)
        log.info(f'Beacon sent: {line}')
        state['last'] = dict(cfg, ts=int(now), packet=line, killed=False)
        _save_beacon_state(state)
        beacon_status.update({'state': 'ok', 'last_sent': int(now), 'last_packet': line,
                              'next_in': cfg['interval'] * 60})
    except Exception as e:
        beacon_status['state'] = f'send failed: {e}'
        log.warning(f'Beacon not sent: {e}')
    return state

def rf_message_thread():
    """v1.6.1: messages the APRS page sent (sent.json) also go out on the radio
    when the addressee was heard on RF lately: up to RF_MSG_TRIES times, a
    minute apart, until the ack comes."""
    while True:
        time.sleep(5)
        if not agw_manager or not agw_manager.tx_allows('messages'):
            continue
        try:
            now = int(time.time())
            with _InboxLock():
                sent = _read_list(SENT_FILE)
                changed = False
                for m in sent[:30]:
                    to = str(m.get('to', '')).upper()
                    if m.get('status') != 'sent' or now - int(m.get('ts', 0)) > 600 or not to:
                        continue
                    tries = int(m.get('rf_tries', 0))
                    if tries >= RF_MSG_TRIES or now - int(m.get('rf_last', 0)) < 60 or not heard_on_rf(to):
                        continue
                    no = str(m.get('msgno', ''))
                    if rf_send(f":{to:<9}:{m.get('text', '')}" + (f'{{{no}' if no else ''), 'messages'):
                        m['rf_tries'], m['rf_last'], m['rf'] = tries + 1, now, True
                        changed = True
                if changed:
                    _write_json(SENT_FILE, sent)
        except Exception as e:
            log.warning(f'RF message send: {e}')

def beacon_thread():
    state = _load_beacon_state()
    time.sleep(10)   # let the login settle
    while True:
        try:
            state = beacon_tick(state)
        except Exception as e:
            log.error(f'Beacon error: {e}')
        time.sleep(BEACON_CHECK)

# ── Main ────────────────────────────────────────────────────────────
if __name__ == '__main__':
    log.info('BPQ APRS Daemon starting')
    load_cache()

    # Start cache writer thread
    t_cache = threading.Thread(target=save_cache, daemon=True)
    t_cache.start()

    # v1.6.1: listen to a sound modem's AGW port (off unless config agw.enabled).
    # Started before APRS-IS, so RF keeps the map going when the internet is down.
    import agw_listener  # noqa: E402
    def _rf_aprs(line, meta):
        rf_heard[line.split('>', 1)[0].upper()] = time.time()
        pkt = parse_packet(line)
        if pkt:
            pkt['rf'] = meta
            update_state(pkt)
    agw_manager = agw_listener.AGWManager(_AGW, AGW_SETTINGS, AGW_CACHE, on_aprs=_rf_aprs, log=log,
                                          tx_call=APRS_CALL if APRS_CALL != 'YOURCALL-1' else '')
    agw_manager.start()
    threading.Thread(target=rf_message_thread, daemon=True).start()
    agw_listener.AGWManager(bpq_db_config.load_config_section('agw_bpq'), AGW_BPQ_SETTINGS, AGW_BPQ_CACHE,
                            on_aprs=None, log=log, tx_call='', tag='LinBPQ AGW').start()

    # Beacon (off unless switched on in Station Info). v1.6.1: started before
    # APRS-IS, so the RF beacon also goes out while the internet is down.
    t_bc = threading.Thread(target=beacon_thread, daemon=True)
    t_bc.start()

    # Connect
    connect_aprs()

    # Start keepalive thread
    t_ka = threading.Thread(target=keepalive_thread, daemon=True)
    t_ka.start()


    # Start reader (blocks forever)
    log.info('Reader starting')
    reader_thread()
