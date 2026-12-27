#!/usr/bin/env python3
"""
agw_listener.py — listen-only AGWPE client for BPQ Dashboard (v1.6.1)

Sound modems (UZ7HO SoundModem, QtSoundModem, Dire Wolf, AGWPE itself)
offer the AGWPE protocol on TCP, normally port 8000. Unlike a KISS port it
is made for several programs at once, so LinBPQ, PinPoint and the dashboard
can all use one modem without taking it from each other.

The APRS service (bpq-aprs-daemon.py) runs AGWManager, which runs the
listener while the settings say so. Settings: config.php 'agw', with the
choices made on Station > Modems (data/agw-settings.json, v1.6.1) on top;
a change there is picked up within a few seconds, no restart needed. It:
  - feeds APRS packets heard on RF to the APRS map (marked as heard on RF);
  - keeps the modem's status for Station > Modems: version, ports, frames
    heard and sent, each port's transmit queue;
  - keeps the last frames heard, for the Modems page's packet monitor.

LISTEN ONLY UNLESS TRANSMIT IS SWITCHED ON. The AGWPE requests sent to
read are R (version), G (ports), k (raw frames on), m (monitoring on), y
(frames waiting on a port) and P (login, only when the modem asks for one).
v1.6.1: with 'tx' => ['enabled' => true, ...] (Modems page, admin login),
the APRS service may also send APRS UI frames with V (unproto via), built
by the dashboard itself (messages, acks, the station beacon, auto-replies;
never anything heard), on one modem port, under the station's APRS
callsign, through TxGate's rate limit. Never C, D or X: nothing here can
connect. _send() refuses any other kind.

v1.6.1-p3 DIGIPEATER (off unless tx 'digi' is 'fillin' or 'wide', with
transmit on and the sysop's second confirmation). Only from raw frames (the
exact AX.25 path is needed), only APRS UI frames heard on the transmit port,
and only when the next unused hop is the station's own call, WIDE1-1 as the
first hop (fill-in), or (wide) WIDE2-N with N <= 2. The station's call is
inserted as used (traced), so every repeat carries its ID. Never: a frame
already through this station, its own frames, third-party packets, paths
with TRACE / RELAY / WIDE3+ / bogus WIDEn-N / 8 digipeaters, the same packet
twice in 30 s, more than DIGI_PER_MIN a minute. Sent with K (raw frame),
which _send() allows only for these.

The modem must be on the station's own network (loopback, private or
link-local address) unless config sets 'allow_public' => true.

Standard library only. Files (written atomically, read by modems-api.php):
  <web root>/cache/agw/status.json    the modem and the link
  <web root>/cache/agw/monitor.json   the last frames heard
"""

import collections
import ipaddress
import json
import os
import re
import socket
import struct
import threading
import time

SETTINGS_KEYS = ('enabled', 'host', 'port', 'name', 'ports', 'tx')   # what the Modems page may set
TX_WHY = ('messages', 'acks', 'beacon', 'autoreply')
CHECK_EVERY = 5           # s: look at the settings file this often

HDR = struct.Struct('<B3xB1xB1x10s10sII')      # AGWPE header, 36 bytes
assert HDR.size == 36
READ_ONLY_KINDS = {b'R', b'G', b'k', b'm', b'y', b'P'}
TX_KIND = b'V'                # unproto via: only from _tx_pump, only with transmit on
DIGI_KIND = b'K'              # raw frame: only from _digi_pump, only with the digipeater on
DIGI_MODES = ('off', 'fillin', 'wide')
DIGI_PER_MIN = 20             # repeats a minute at most; more are dropped (and counted)
DIGI_QUEUE = 10
TX_PER_MIN = 8                # at most this many frames a minute
TX_GAP = 3                    # seconds between frames
TX_QUEUE = 20                 # frames waiting; more are dropped (and counted)
_HOP = r'(?:WIDE[12]-[12]|(?!WIDE|TRACE|RELAY)[A-Z0-9]{1,6}(?:-(?:[0-9]|1[0-5]))?)'
PATH_RE = re.compile(r'^' + _HOP + r'(?:,' + _HOP + r')?$')   # at most 2 hops, no WIDE3+ / TRACE / RELAY
MONITOR_MAX = 150
DEDUPE_SECS = 30
QUEUE_EVERY = 30          # ask each port's transmit queue every N s (also a keepalive)
PORTS_EVERY = 600         # ask the port list again every N s
WRITE_GAP = 2             # write the status files at most every N s

CALL_RE = re.compile(r'^[A-Z0-9]{1,6}(-([0-9]|1[0-5]))?$')


def _call_from(b7):
    """One AX.25 address field (7 bytes) -> ('CALL-SSID', h-bit, last)."""
    call = ''.join(chr(c >> 1) for c in b7[:6]).strip()
    ssid = (b7[6] >> 1) & 0x0F
    return (call + ('-%d' % ssid if ssid else '')), bool(b7[6] & 0x80), bool(b7[6] & 0x01)


def decode_ax25(frame):
    """AX.25 frame without flags/FCS -> dict, or None if it isn't one.
    keys: src, dst, digis [(call, repeated)], kind ('UI','I','S','U'), name, pid, info (bytes)"""
    addrs = []
    i = 0
    while True:
        if len(frame) < i + 7 or len(addrs) >= 10:
            return None
        call, h, last = _call_from(frame[i:i + 7])
        if not CALL_RE.match(call):
            return None
        addrs.append((call, h))
        i += 7
        if last:
            break
    if len(addrs) < 2 or len(frame) <= i:
        return None
    ctrl = frame[i]
    i += 1
    pid = None
    if ctrl & 0x01 == 0:
        kind, name = 'I', 'I'
        pid = frame[i] if len(frame) > i else None
        i += 1
    elif ctrl & 0x03 == 0x01:
        kind = 'S'
        name = {0x01: 'RR', 0x05: 'RNR', 0x09: 'REJ', 0x0D: 'SREJ'}.get(ctrl & 0x0F, 'S')
    else:
        u = ctrl & 0xEF
        kind = 'UI' if u == 0x03 else 'U'
        name = {0x03: 'UI', 0x2F: 'SABM', 0x6F: 'SABME', 0x43: 'DISC', 0x0F: 'DM', 0x63: 'UA',
                0x87: 'FRMR', 0xAF: 'XID', 0xE3: 'TEST'}.get(u, 'U')
        if kind == 'UI':
            pid = frame[i] if len(frame) > i else None
            i += 1
    return {'dst': addrs[0][0], 'src': addrs[1][0], 'digis': addrs[2:], 'kind': kind,
            'name': name, 'pid': pid, 'info': bytes(frame[i:])}


_MON_RE = re.compile(r'Fm\s+(\S+)\s+To\s+(\S+)(?:\s+Via\s+(\S+))?\s+<(\w+)([^>]*)>(?:\s*\[[^\]]*\])?\s*\r?\n?(.*)',
                     re.S)


def decode_monitor_text(text):
    """An AGWPE monitor line (kinds U/I/S/T):
    ' 1:Fm N0CALL-1 To APRS Via WIDE1-1,WIDE2-1* <UI pid=F0 Len=45 >[12:00:00]\\r<info>\\r'
    -> same dict as decode_ax25 (info as bytes), or None."""
    m = _MON_RE.search(text)
    if not m:
        return None
    src, dst = m.group(1).upper(), m.group(2).upper()
    if not CALL_RE.match(src) or not CALL_RE.match(dst):
        return None
    digis = []
    for d in (m.group(3) or '').split(','):
        d = d.strip().upper()
        if not d:
            continue
        rep = d.endswith('*')
        d = d.rstrip('*')
        if CALL_RE.match(d):
            digis.append((d, rep))
    # AGWPE marks only the last digi that repeated; mark the ones before it too
    last = max([n for n, (_, r) in enumerate(digis) if r], default=-1)
    digis = [(c, n <= last) for n, (c, _) in enumerate(digis)]
    name = m.group(4).upper()
    pm = re.search(r'pid=([0-9A-F]{1,2})', m.group(5), re.I)
    kind = 'UI' if name == 'UI' else ('I' if name == 'I' else ('S' if name in ('RR', 'RNR', 'REJ', 'SREJ') else 'U'))
    info = m.group(6).rstrip('\x00').rstrip('\r\n') if kind in ('UI', 'I') else ''
    return {'dst': dst, 'src': src, 'digis': digis, 'kind': kind, 'name': name,
            'pid': int(pm.group(1), 16) if pm else None, 'info': info.encode('utf-8', 'replace')}


def _addr_bytes(call, ssid_byte):
    c, _, s = call.partition('-')
    return bytes((ord(ch) << 1) for ch in c.ljust(6)[:6]) + bytes([ssid_byte | ((int(s or 0) & 0x0F) << 1)])


def encode_ax25(f):
    """decoded UI frame (src, dst, digis [(call, repeated)], info) -> AX.25 bytes
    (no flags / FCS), as a command frame (v1.6.1-p3, for the digipeater)."""
    out = _addr_bytes(f['dst'], 0xE0) + _addr_bytes(f['src'], 0x60 | (0 if f['digis'] else 0x01))
    for n, (c, h) in enumerate(f['digis']):
        out += _addr_bytes(c, 0x60 | (0x80 if h else 0) | (0x01 if n == len(f['digis']) - 1 else 0))
    return out + b'\x03\xf0' + f['info']


def _call7(b):
    """7-byte AX.25 address field -> CALL-SSID ('' if not a callsign)."""
    if len(b) < 7:
        return ''
    c = ''.join(chr(x >> 1) for x in b[:6]).strip()
    ssid = (b[6] >> 1) & 0x0F
    if not re.match(r'^[A-Z0-9]{1,6}$', c):
        return ''
    return c + ('-%d' % ssid if ssid else '')


def _text(b):
    """bytes -> monitor text: printable kept, line ends as spaces, other bytes as a dot."""
    t = b.decode('utf-8', 'replace')
    return ''.join(ch if ch.isprintable() else (' ' if ch in '\r\n\t' else '·') for ch in t).strip()


NETROM_OPS = {0: 'PROT-EXT', 1: 'CONN REQ', 2: 'CONN ACK', 3: 'DISC REQ', 4: 'DISC ACK', 5: 'INFO', 6: 'INFO ACK'}


def describe_info(f):
    """v1.6.1-p4: (type, text) for the packet monitor. NET/ROM (PID CF: NODES
    broadcasts, L3/L4 headers, INP3) and other binary is decoded or shown as
    dots instead of replacement characters."""
    info, pid, name = f['info'], f.get('pid'), f['name']
    if pid == 0xCF and info:
        if info[0] == 0xFF and f['kind'] == 'UI':
            # NODES broadcast: FF, sending node's alias (6), then 21-byte entries
            alias = _text(info[1:7])
            nodes = []
            for k in range(7, len(info) - 20, 21):
                e = info[k:k + 21]
                call, mn, via, q = _call7(e[0:7]), _text(e[7:13]), _call7(e[13:20]), e[20]
                if call:
                    nodes.append('%s%s%s q%d' % (mn + ':' if mn else '', call, ' via ' + via if via and via != f['src'] else '', q))
            return 'UI NODES', ('NODES from %s%s' % (alias or f['src'], ': ' + ', '.join(nodes) if nodes else ' (no routes)'))
        if info[0] == 0xFF:
            return name + ' INP3', 'INP3 routing information (%d bytes)' % len(info)
        if len(info) >= 20:
            org, dst, ttl = _call7(info[0:7]), _call7(info[7:14]), info[14]
            ci, cid, txs, rxs, op = info[15:20]
            opn = NETROM_OPS.get(op & 0x0F, 'op %d' % (op & 0x0F))
            flags = ''.join(t for b, t in ((0x80, ' CHOKE'), (0x40, ' NAK'), (0x20, ' MORE')) if op & b)
            body = info[20:]
            head = 'NET/ROM %s>%s ttl %d %s%s' % (org or '?', dst or '?', ttl, opn, flags)
            if op & 0x0F == 1 and len(body) >= 15:
                head += ' window %d, user %s at %s' % (body[0], _call7(body[1:8]) or '?', _call7(body[8:15]) or '?')
            elif op & 0x0F == 2 and body:
                head += ' window %d' % body[0]
            elif op & 0x0F in (5, 0) and body:
                head += ' s%d r%d: %s' % (txs, rxs, _text(body))
            elif op & 0x0F == 6:
                head += ' r%d' % rxs
            return name + ' NET/ROM', head
        return name + ' NET/ROM', _text(info)
    t = _text(info)
    if info and sum(1 for ch in t if ch == '·') > len(t) * 0.3:
        return name, '(binary, %d bytes) %s' % (len(info), t)
    return name, t


def to_tnc2(f):
    """decoded frame -> 'SRC>DST,DIGI*,DIGI:info' (APRS-IS text form)."""
    path = ''.join(',' + c + ('*' if r else '') for c, r in f['digis'])
    info = f['info'].decode('utf-8', 'replace').replace('\r', ' ').replace('\n', ' ')
    return f"{f['src']}>{f['dst']}{path}:{info}"


def host_allowed(host, allow_public=False):
    """True if every address the name gives is loopback / private / link-local."""
    if allow_public:
        return True
    try:
        infos = socket.getaddrinfo(host, None)
    except OSError:
        return False
    for fam, *_rest, sa in infos:
        try:
            ip = ipaddress.ip_address(sa[0].split('%')[0])
        except ValueError:
            return False
        if not (ip.is_loopback or ip.is_private or ip.is_link_local):
            return False
    return bool(infos)


def _write_json(path, data):
    tmp = path + '.tmp'
    with open(tmp, 'w') as fh:
        json.dump(data, fh)
    os.replace(tmp, path)


class AGWListener(threading.Thread):
    """Connects to the modem's AGWPE port and stays connected.
    on_aprs(tnc2_line, meta) is called for each APRS (UI, PID F0) frame heard on RF;
    meta = {'port': 1-based AGW port, 'direct': bool, 'via': 'CALL' or ''}."""

    def __init__(self, cfg, cache_dir, on_aprs=None, log=None, tag='AGW'):
        super().__init__(daemon=True, name='agw')
        self.tag = tag
        self.host = str(cfg.get('host') or '127.0.0.1')
        try:
            self.port = int(cfg.get('port') or 8000)
        except (TypeError, ValueError):
            self.port = 8000
        self.label = str(cfg.get('name') or 'Sound modem')[:40]
        want = cfg.get('ports') or []
        self.listen = {int(p) for p in (want if isinstance(want, list) else [want]) if str(p).isdigit() and int(p) > 0}
        self.user = str(cfg.get('user') or '')[:255]
        self.passwd = str(cfg.get('pass') or '')[:255]
        self.allow_public = bool(cfg.get('allow_public'))
        # v1.6.1 transmit: off unless the Modems page (admin) switched it on
        tx = cfg.get('tx') if isinstance(cfg.get('tx'), dict) else {}
        self.tx_call = str(cfg.get('tx_call') or '').upper() if CALL_RE.match(str(cfg.get('tx_call') or '').upper()) else ''
        try:
            self.tx_port = max(1, min(16, int(tx.get('port') or 1)))
        except (TypeError, ValueError):
            self.tx_port = 1
        path = str(tx.get('path') if tx.get('path') is not None else 'WIDE1-1,WIDE2-1').upper().replace(' ', '')
        self.tx_path = [p for p in path.split(',') if p] if (path == '' or PATH_RE.match(path)) else ['WIDE1-1', 'WIDE2-1']
        self.tx = {'enabled': bool(tx.get('enabled')) and bool(self.tx_call),
                   **{w: bool(tx.get(w)) for w in TX_WHY},
                   # v1.6.1-p2: messages on RF to anyone ('always') or only to stations heard on RF,
                   # and RF only: the station sends nothing on APRS-IS while transmit is on
                   'msg_rf': 'always' if tx.get('msg_rf') == 'always' else 'heard',
                   'rf_only': bool(tx.get('rf_only')),
                   # v1.6.1-p16: the station beacon on RF first; APRS-IS only when no RF beacon went out
                   'beacon_route': 'rf' if tx.get('beacon_route') == 'rf' else 'both',
                   # v1.6.1-p17: receive-only iGate: packets heard on RF passed to APRS-IS (qAR)
                   'igate': bool(tx.get('igate')),
                   'digi': tx.get('digi') if tx.get('digi') in DIGI_MODES else 'off'}
        self.digiq = collections.deque()
        self.digi_times = collections.deque()
        self.txq = collections.deque()
        self.tx_times = collections.deque()
        self.on_aprs = on_aprs
        self.log = log
        os.makedirs(cache_dir, exist_ok=True)
        self.status_path = os.path.join(cache_dir, 'status.json')
        self.monitor_path = os.path.join(cache_dir, 'monitor.json')
        self.sock = None
        self.stopping = threading.Event()
        self.mon = collections.deque(maxlen=MONITOR_MAX)
        self.seen = {}                 # (src, info) -> ts, for dedupe
        self.raw_ts = 0                # last raw (K) frame: monitor text frames are then ignored
        self.dirty = True
        self.last_write = 0
        self.st = {'enabled': True, 'state': 'starting', 'host': self.host, 'port': self.port,
                   'label': self.label, 'listen': sorted(self.listen), 'version': '', 'ports': [],
                   'frames': 0, 'aprs': 0, 'tx_frames': 0, 'mode': '', 'since': None, 'last_ts': None,
                   'last_call': '', 'error': '', 'ts': int(time.time()), 'login': bool(self.user),
                   'tx': dict(self.tx, port=self.tx_port, path=','.join(self.tx_path), call=self.tx_call),
                   'tx_sent': 0, 'tx_dropped': 0, 'tx_last': None, 'tx_last_why': '',
                   'digi_sent': 0, 'digi_dropped': 0, 'digi_last': None, 'digi_state': ''}

    # ── sending: read-only requests only ──
    def _send(self, kind, port=0, data=b'', cfrom=b'', cto=b'', pid=0):
        if kind not in READ_ONLY_KINDS and not (kind == TX_KIND and self._tx_ok()) \
                and not (kind == DIGI_KIND and self._digi_ok()):
            raise ValueError('agw_listener never sends %r frames' % kind)
        self.sock.sendall(HDR.pack(port, kind[0], pid, cfrom, cto, len(data), 0) + data)

    # ── transmit (v1.6.1, off unless 'tx' enabled) ──
    def _tx_ok(self):
        return bool(self.tx.get('enabled')) and bool(self.tx_call) and self.st.get('state') == 'connected'

    # ── digipeater (v1.6.1-p3, off unless tx 'digi' set) ──
    def _digi_ok(self):
        return self._tx_ok() and self.tx.get('digi') in ('fillin', 'wide')

    def digi_path(self, f, port):
        """The new digipeater list if this station should repeat frame f, else None."""
        me = self.tx_call
        if not self._digi_ok() or port != self.tx_port:
            return None
        if f['kind'] != 'UI' or f['pid'] != 0xF0 or not f['info'] or f['info'][:1] == b'}':
            return None                       # APRS only; no third-party packets
        if f['src'] == me or len(f['digis']) >= 8:
            return None
        calls = [c for c, _ in f['digis']]
        if not all(CALL_RE.match(c) for c in calls + [f['src'], f['dst']]):
            return None
        for c in calls:                       # nothing exotic anywhere in the path
            m = re.match(r'^WIDE(\d)(?:-(\d+))?$', c)
            if re.match(r'^(TRACE|RELAY|TEMP|WIDE\d+-\d{2,})', c) or (m and (int(m.group(1)) > 2 or
                    (m.group(2) is not None and not 0 < int(m.group(2)) <= int(m.group(1))))):
                return None
        idx = next((i for i, (_, h) in enumerate(f['digis']) if not h), None)
        if idx is None:
            return None
        nxt = calls[idx]
        if nxt == me:                         # addressed to this station by call
            if calls.count(me) > 1:
                return None
            return f['digis'][:idx] + [(me, True)] + f['digis'][idx + 1:]
        if me in calls:
            return None                       # already through this station: no loops
        m = re.match(r'^WIDE([12])-([12])$', nxt)
        if not m:
            return None
        n, left = int(m.group(1)), int(m.group(2)) - 1
        if n == 1 and idx != 0:
            return None                       # WIDE1-1 only as the first hop (fill-in rule)
        if n == 2 and self.tx.get('digi') != 'wide':
            return None
        used = ('WIDE%d-%d' % (n, left), False) if left else ('WIDE%d' % n, True)
        return f['digis'][:idx] + [(me, True), used] + f['digis'][idx + 1:]

    def _digi_offer(self, f, port):
        digis = self.digi_path(f, port)
        if digis is None:
            return
        if len(self.digiq) >= DIGI_QUEUE:
            self.st['digi_dropped'] += 1
            self.dirty = True
            return
        self.digiq.append(dict(f, digis=digis))

    def _digi_pump(self):
        now = time.time()
        while self.digi_times and now - self.digi_times[0] > 60:
            self.digi_times.popleft()
        while self.digiq:
            f = self.digiq.popleft()
            if not self._digi_ok():
                self.digiq.clear()
                return
            if len(self.digi_times) >= DIGI_PER_MIN:
                self.st['digi_dropped'] += 1
                self.dirty = True
                continue
            self._send(DIGI_KIND, self.tx_port - 1, b'\x00' + encode_ax25(f))
            self.digi_times.append(now)
            self.st['digi_sent'] += 1
            self._set(digi_last=int(now))
            self._monitor(self.tx_port, dict(f, name='UI digi'), 'tx')
            if self.log:
                self.log.info('AGW: digipeated: %s' % to_tnc2(f))

    def send_aprs(self, info, why, dest='APRS'):
        """Queue one APRS UI frame built by the dashboard. Returns True if queued."""
        # 'manual' (v1.6.1-p2): the sysop's "Beacon on RF now" button; needs transmit on
        if why not in TX_WHY + ('manual',) or not self.tx.get('enabled') or (why != 'manual' and not self.tx.get(why)):
            return False
        info = str(info).replace('\r', ' ').replace('\n', ' ')
        if not info or len(info) > 256 or not all(32 <= ord(c) < 127 for c in info):
            return False
        if len(self.txq) >= TX_QUEUE:
            self.st['tx_dropped'] += 1
            self.dirty = True
            return False
        self.txq.append((info, why, dest))
        return True

    def _tx_pump(self):
        now = time.time()
        while self.tx_times and now - self.tx_times[0] > 60:
            self.tx_times.popleft()
        if not self.txq or not self._tx_ok() or len(self.tx_times) >= TX_PER_MIN or \
                (self.tx_times and now - self.tx_times[-1] < TX_GAP):
            return
        info, why, dest = self.txq.popleft()
        vias = self.tx_path
        data = bytes([len(vias)]) + b''.join(v.encode().ljust(10, b'\0') for v in vias) + info.encode('ascii')
        self._send(TX_KIND, self.tx_port - 1, data, self.tx_call.encode(), dest.encode(), 0xF0)
        self.tx_times.append(now)
        self.st['tx_sent'] += 1
        self._set(tx_last=int(now), tx_last_why=why)
        if self.log:
            self.log.info('AGW: sent on RF (%s): %s>%s,%s:%s' % (why, self.tx_call, dest, ','.join(vias), info))

    def _note(self, msg, level='info'):
        if self.log:
            getattr(self.log, level)(self.tag + ': ' + msg)

    def _set(self, **kw):
        self.st.update(kw)
        self.dirty = True

    def _flush(self, force=False):
        now = time.time()
        if not force and (not self.dirty or now - self.last_write < WRITE_GAP):
            return
        self.st['ts'] = int(now)
        try:
            _write_json(self.status_path, self.st)
            _write_json(self.monitor_path, {'ts': int(now), 'frames': list(self.mon)})
            self.dirty = False
            self.last_write = now
        except OSError as e:
            self._note('cannot write %s: %s' % (self.status_path, e), 'warning')

    def stop(self):
        self.stopping.set()
        try:
            self.sock and self.sock.shutdown(socket.SHUT_RDWR)
        except OSError:
            pass

    def run(self):
        wait = 10
        while not self.stopping.is_set():
            if not host_allowed(self.host, self.allow_public):
                self._set(state='error', error='%s is not an address on this station\'s own network; the AGW '
                          'listener only connects to the modem over the LAN (config agw.allow_public to override)' % self.host)
                self._flush(True)
                self.stopping.wait(300)
                continue
            try:
                self._set(state='connecting', error='')
                self._flush(True)
                s = socket.create_connection((self.host, self.port), timeout=10)
                s.setsockopt(socket.SOL_SOCKET, socket.SO_KEEPALIVE, 1)
                self.sock = s
                self._session()
                wait = 10
            except Exception as e:  # noqa: BLE001 — any failure: report it, wait, try again
                if self.stopping.is_set():
                    break
                msg = str(e) or e.__class__.__name__
                if isinstance(e, ConnectionRefusedError):
                    msg = 'nothing answers on %s:%d: is the modem running with its AGW server on (port %d)?' % (self.host, self.port, self.port)
                elif isinstance(e, (socket.timeout, TimeoutError)):
                    msg = 'no answer from %s:%d (firewall on the modem\'s computer?)' % (self.host, self.port)
                if self.st.get('state') != 'error' or self.st.get('error') != msg:
                    self._note(msg, 'warning')
                self._set(state='error', error=msg, since=None)
                self._flush(True)
            finally:
                try:
                    self.sock and self.sock.close()
                except OSError:
                    pass
                self.sock = None
            self.stopping.wait(wait)
            wait = min(wait * 2, 60)

    def _session(self):
        s = self.sock
        if self.user:
            self._send(b'P', 0, self.user.encode().ljust(255, b'\0') + self.passwd.encode().ljust(255, b'\0'))
        self._send(b'R')
        self._send(b'G')
        self._send(b'k')     # raw AX.25 frames on
        self._send(b'm')     # monitoring on (older modems without raw frames)
        self._set(state='connected', since=int(time.time()), error='', mode='')
        self._note('connected to %s:%d' % (self.host, self.port))
        s.settimeout(1.0)
        buf = b''
        last_q = time.time()
        last_g = time.time()
        last_rx = time.time()
        while not self.stopping.is_set():
            try:
                chunk = s.recv(65536)
                if not chunk:
                    raise ConnectionError('the modem closed the AGW connection')
                buf += chunk
                last_rx = time.time()
            except socket.timeout:
                pass
            while len(buf) >= HDR.size:
                port, kind, pid, cfrom, cto, dlen, _u = HDR.unpack_from(buf)
                if dlen > 65536:
                    raise ConnectionError('bad AGW frame (length %d)' % dlen)
                if len(buf) < HDR.size + dlen:
                    break
                data = buf[HDR.size:HDR.size + dlen]
                buf = buf[HDR.size + dlen:]
                self._frame(port, chr(kind), cfrom, cto, data)
            now = time.time()
            if now - last_q >= QUEUE_EVERY:
                for p in self.st['ports']:
                    self._send(b'y', p['num'] - 1)
                if not self.st['ports']:
                    self._send(b'R')
                last_q = now
            self._digi_pump()
            self._tx_pump()
            if now - last_g >= PORTS_EVERY:
                self._send(b'G')
                last_g = now
            if now - last_rx > QUEUE_EVERY * 3:
                raise ConnectionError('the modem stopped answering')
            self._flush()

    def _frame(self, port, kind, cfrom, cto, data):
        if kind == 'R' and len(data) >= 8:
            major, minor = struct.unpack('<II', data[:8])
            self._set(version='%d.%d' % (major, minor))
        elif kind == 'G':
            txt = data.decode('latin-1', 'replace').rstrip('\0')
            parts = [x for x in txt.split(';')]
            ports = []
            for n, desc in enumerate(parts[1:], start=1):
                desc = desc.strip()
                if not desc:
                    continue
                old = next((p for p in self.st['ports'] if p['num'] == n), {})
                ports.append({'num': n, 'name': desc[:80], 'queue': old.get('queue')})
            first = not self.st['ports']
            self._set(ports=ports)
            if first:
                for p in ports:          # transmit queue straight away, then every QUEUE_EVERY s
                    self._send(b'y', p['num'] - 1)
        elif kind == 'y' and len(data) >= 4:
            q = struct.unpack('<I', data[:4])[0]
            for p in self.st['ports']:
                if p['num'] == port + 1:
                    p['queue'] = q
            self.dirty = True
        elif kind == 'K':
            if len(data) < 2:
                return
            self.raw_ts = time.time()
            self._set(mode='raw frames')
            f = decode_ax25(data[1:])
            if f:
                self._heard(port + 1, f, 'rx', raw=True)
        elif kind in ('U', 'I', 'S', 'T'):
            if kind != 'T' and time.time() - self.raw_ts < 600:
                return          # raw frames already give us this one
            f = decode_monitor_text(data.decode('latin-1', 'replace'))
            if not f:
                return
            if kind == 'T':
                self.st['tx_frames'] += 1
                self._monitor(port + 1, f, 'tx')
                return
            if not self.raw_ts:
                self._set(mode='monitor text')
            self._heard(port + 1, f, 'rx')

    def _monitor(self, port, f, direction):
        typ, info = describe_info(f)
        self.mon.append({'ts': int(time.time()), 'port': port, 'dir': direction, 'src': f['src'], 'dst': f['dst'],
                         'path': ','.join(c + ('*' if r else '') for c, r in f['digis']),
                         'type': typ, 'aprs': f['kind'] == 'UI' and f['pid'] == 0xF0,
                         'info': info[:300]})
        self.dirty = True

    def _heard(self, port, f, direction, raw=False):
        if self.listen and port not in self.listen:
            return
        now = time.time()
        key = (f['src'], f['dst'], f['info'])
        if now - self.seen.get(key, 0) < DEDUPE_SECS:
            return
        self.seen[key] = now
        if self.tx.get('digi') in ('fillin', 'wide'):
            # v1.6.1-p3: only the first copy heard, and only with the exact path (raw frames)
            if raw:
                self._digi_offer(f, port)
            elif self.st.get('digi_state') != 'needs raw frames':
                self._set(digi_state='needs raw frames')
        if len(self.seen) > 2000:
            self.seen = {k: t for k, t in self.seen.items() if now - t < DEDUPE_SECS}
        self.st['frames'] += 1
        self._set(last_ts=int(now), last_call=f['src'])
        self._monitor(port, f, direction)
        if f['kind'] == 'UI' and f['pid'] == 0xF0 and f['info']:
            if f['info'][:1] == b'}':
                return          # third-party: an internet packet gated to RF, not a station heard here
            self.st['aprs'] += 1
            via = next((c for c, r in reversed(f['digis']) if r and not re.match(r'^(WIDE|TRACE|RELAY)', c)), '')
            meta = {'port': port, 'direct': not any(r for _, r in f['digis']), 'via': via, 'frame': f}
            if self.on_aprs:
                try:
                    self.on_aprs(to_tnc2(f), meta)
                except Exception as e:  # noqa: BLE001
                    self._note('APRS packet not used: %s' % e, 'warning')


def effective_settings(cfg, settings_path):
    """config.php 'agw' with the Modems page's choices (settings_path) on top."""
    out = dict(cfg or {})
    try:
        with open(settings_path) as fh:
            page = json.load(fh)
        if isinstance(page, dict):
            out.update({k: page[k] for k in SETTINGS_KEYS if k in page})
    except (OSError, ValueError):
        pass
    return out


class AGWManager(threading.Thread):
    """Runs an AGWListener while the settings say 'enabled', and starts a new
    one when they change (address, port, which modem ports), so the Modems
    page can change them without restarting the APRS service."""

    def __init__(self, cfg, settings_path, cache_dir, on_aprs=None, log=None, tx_call='', tag='AGW'):
        super().__init__(daemon=True, name='agw-manager')
        self.cfg, self.settings_path, self.cache_dir = cfg or {}, settings_path, cache_dir
        self.tx_call = tx_call     # '' = never transmit (LinBPQ's AGW source)
        self.tag = tag
        self.on_aprs, self.log = on_aprs, log
        self.current = None
        self.listener = None

    def run(self):
        while True:
            want = effective_settings(self.cfg, self.settings_path)
            want['tx_call'] = self.tx_call
            key = json.dumps({k: want.get(k) for k in SETTINGS_KEYS + ('user', 'pass', 'allow_public')}, sort_keys=True)
            if key != self.current:
                self.current = key
                if self.listener:
                    self.listener.stop()
                    self.listener.join(5)
                    self.listener = None
                if want.get('enabled'):
                    if self.log:
                        tx = want.get('tx') if isinstance(want.get('tx'), dict) else {}
                        mode = ('transmit ON for ' + ', '.join(w for w in TX_WHY if tx.get(w))) if tx.get('enabled') and self.tx_call else 'listen only'
                        if tx.get('enabled') and self.tx_call and tx.get('digi') in ('fillin', 'wide'):
                            mode += '; DIGIPEATER ' + ('fill-in (WIDE1-1)' if tx.get('digi') == 'fillin' else 'WIDE1-1 + WIDE2-N')
                        if tx.get('enabled') and self.tx_call and (tx.get('msg_rf') == 'always' or tx.get('rf_only')):
                            mode += (', to every station' if tx.get('msg_rf') == 'always' else '') + ('; RF ONLY, nothing on APRS-IS' if tx.get('rf_only') else '')
                        self.log.info('%s listener on %s:%s (%s)' % (self.tag, want.get('host') or '127.0.0.1', want.get('port') or 8000, mode))
                    self.listener = AGWListener(want, self.cache_dir, on_aprs=self.on_aprs, log=self.log, tag=self.tag)
                    self.listener.start()
                else:
                    os.makedirs(self.cache_dir, exist_ok=True)
                    try:
                        _write_json(os.path.join(self.cache_dir, 'status.json'),
                                    {'enabled': False, 'ts': int(time.time())})
                    except OSError:
                        pass
            time.sleep(CHECK_EVERY)

    @property
    def on(self):
        return bool(self.listener)

    def tx_allows(self, why):
        l = self.listener
        return bool(l and l.tx.get('enabled') and l.tx.get(why))

    def send_aprs(self, info, why, dest='APRS'):
        l = self.listener
        return bool(l and l.send_aprs(info, why, dest))

    def stat(self, **kw):
        """v1.6.1-p17: counters kept by the daemon (the iGate) shown with the modem's status."""
        l = self.listener
        if l:
            l._set(**kw)

    def tx_opt(self, key):
        """v1.6.1-p2: msg_rf / rf_only (p16: beacon_route), only while transmit is on."""
        l = self.listener
        return l.tx.get(key) if (l and l.tx.get('enabled')) else None
