#!/usr/bin/env python3
"""
kiss_listener.py — VARA HF APRS over KISS-over-TCP for BPQ Dashboard (v1.6.1-p24)

VARA HF (and VARA FM) offer a KISS interface on TCP once "KISS Interface" is
ticked in VARA Setup (default port 8100). APRS clients such as PinPoint and
APRSIS32 send and receive unconnected APRS frames through it, alongside
LinBPQ's own use of VARA's command/data ports.

The APRS service (bpq-aprs-daemon.py) runs KISSManager, which runs the
listener while the settings say so. Settings: config.php 'kiss_hf', with the
choices made on Station > Modems (data/kiss-hf-settings.json) on top; a change
there is picked up within a few seconds, no restart needed. It:
  - feeds APRS packets heard on HF to the APRS map and inbox (marked as
    heard on RF, port "HF");
  - keeps the link's status for Station > Modems: frames heard and sent,
    frames held while LinBPQ was busy, the last frames heard;
  - transmits only what the sysop switched on (Modems page, admin login):
    acks for messages to the station, the station beacon (hourly by
    default), messages and auto-replies. Every frame is built by the
    dashboard itself: never anything heard, never a digipeat.

HOLD WHILE LINBPQ IS BUSY. VARA has one modem and one radio. A frame due
while LinBPQ has a BBS session open (seen in LinBPQ's BBS log) waits in the
queue until the session ends; acks that would arrive too late (HOLD_MAX_SECS)
are dropped and counted.

The modem must be on the station's own network (loopback, private or
link-local address) unless config sets 'allow_public' => true.

Standard library only. Files (written atomically, read by modems-api.php,
the same shape as the AGW listener's):
  <web root>/cache/kiss-hf/status.json    the link
  <web root>/cache/kiss-hf/monitor.json   the last frames heard
"""

import collections
import json
import os
import re
import socket
import threading
import time
import urllib.request

from agw_listener import (CALL_RE, decode_ax25, describe_info, host_allowed, to_tnc2,
                          _addr_bytes, _write_json)

SETTINGS_KEYS = ('enabled', 'host', 'port', 'name', 'call', 'tx')   # p63: 'call' (the page's HF callsign) was missing
TX_WHY = ('acks', 'beacon', 'messages', 'autoreply', 'gate')   # p69: 'gate' = APRS-IS messages on to HF-only stations
CHECK_EVERY = 5
FEND, FESC, TFEND, TFESC = 0xC0, 0xDB, 0xDC, 0xDD
TX_PER_MIN = 4             # HF: far fewer frames than VHF
TX_GAP = 15                # seconds between frames (VARA HF takes several seconds per frame)
TX_QUEUE = 20
# v1.6.1-p61: transmit only when the radio is on the APRS frequency (tx.freq), read from flrig.
# A scanning radio stays on each channel for a while (LinBPQ's scan list): send in the first
# FREQ_SEND_WINDOW seconds after it is SEEN arriving, so the frame is out before the scan moves
# on; a radio on the frequency for FREQ_PARKED seconds or more is parked there, send any time.
FREQ_TOL_HZ = 300
FREQ_SEND_WINDOW = 8
FREQ_PARKED = 45
FREQ_POLL = 1.0
HOLD_MAX_SECS = {'acks': 300, 'messages': 600, 'autoreply': 600, 'beacon': 1800, 'manual': 300}
MONITOR_MAX = 150
DEDUPE_SECS = 60
WRITE_GAP = 2
HEARTBEAT = 30             # p25: rewrite the status this often even when nothing happens (quiet HF band)
IDLE_RECONNECT = 0         # KISS is quiet when nobody transmits: never time out on silence


def kiss_unescape(b):
    out = bytearray()
    esc = False
    for x in b:
        if esc:
            out.append(FEND if x == TFEND else FESC if x == TFESC else x)
            esc = False
        elif x == FESC:
            esc = True
        else:
            out.append(x)
    return bytes(out)


def kiss_escape(b):
    return bytes(b).replace(bytes([FESC]), bytes([FESC, TFESC])).replace(bytes([FEND]), bytes([FESC, TFEND]))


def ui_frame(src, dst, info):
    """APRS UI frame, no digipeaters (HF): AX.25 bytes without flags / FCS."""
    return _addr_bytes(dst, 0xE0) + _addr_bytes(src, 0x61) + b'\x03\xf0' + info.encode('ascii')


class KISSListener(threading.Thread):
    """Connects to VARA HF's KISS port and stays connected.
    on_aprs(tnc2_line, meta) is called for each APRS frame heard;
    meta = {'port': 'HF', 'direct': True, 'via': '', 'frame': f, 'hf': True}.
    busy() -> '' or the reason LinBPQ is using the radio now."""

    def __init__(self, cfg, cache_dir, on_aprs=None, log=None, busy=None, tag='VARA HF KISS', on_sent=None):
        super().__init__(daemon=True, name='kiss-hf')
        self.tag = tag
        self.host = str(cfg.get('host') or '127.0.0.1')
        try:
            self.port = int(cfg.get('port') or 8100)
        except (TypeError, ValueError):
            self.port = 8100
        self.label = str(cfg.get('name') or 'VARA HF')[:40]
        self.allow_public = bool(cfg.get('allow_public'))
        tx = cfg.get('tx') if isinstance(cfg.get('tx'), dict) else {}
        call = str(cfg.get('tx_call') or '').upper()
        self.tx_call = call if CALL_RE.match(call) else ''
        try:
            bmin = int(tx.get('beacon_min') or 60)
        except (TypeError, ValueError):
            bmin = 60
        self.tx = {'enabled': bool(tx.get('enabled')) and bool(self.tx_call),
                   'acks': bool(tx.get('acks', True)), 'beacon': bool(tx.get('beacon')),
                   'messages': bool(tx.get('messages')), 'autoreply': bool(tx.get('autoreply')),
                   'gate': bool(tx.get('gate')),                                       # p69
                   # p69: beacon comment on HF only ('' = the one in APRS > Station Info)
                   'comment': re.sub(r'[^\x20-\x7e]', '', str(tx.get('comment') or '')).strip()[:43],
                   'beacon_min': max(30, min(240, bmin)),
                   # receive-only iGate from HF: 'off', 'messages' (not those to the station) or 'all'
                   'igate': tx.get('igate') if tx.get('igate') in ('messages', 'all') else 'off'}
        # v1.6.1-p61: only when the radio is on this frequency (MHz; '' = no check)
        try:
            f = float(tx.get('freq') or 0)
        except (TypeError, ValueError):
            f = 0.0
        self.tx_freq_hz = int(round(f * 1e6)) if 1.8 <= f <= 54 else 0
        rig = str(tx.get('rig') or '127.0.0.1:12345')
        self.rig_url = 'http://' + (rig if re.match(r'^[A-Za-z0-9.\-]+:\d{2,5}$', rig) else '127.0.0.1:12345') + '/RPC2'
        self.tx['freq'] = (self.tx_freq_hz / 1e6) if self.tx_freq_hz else ''
        self.tx['parked'] = bool(tx.get('parked')) and not self.tx_freq_hz   # p63
        self._rig = {'hz': None, 'polled': 0.0, 'on_since': None, 'was_off': False, 'err': ''}
        self.busy = busy or (lambda: '')
        self.on_aprs, self.log = on_aprs, log
        self.on_sent = on_sent                         # p69: on_sent(why, dest, info) after a frame went out
        self.txq = collections.deque()
        self.tx_times = collections.deque()
        os.makedirs(cache_dir, exist_ok=True)
        self.status_path = os.path.join(cache_dir, 'status.json')
        self.monitor_path = os.path.join(cache_dir, 'monitor.json')
        self.sock = None
        self.stopping = threading.Event()
        self.mon = collections.deque(maxlen=MONITOR_MAX)
        self.seen = {}
        self.dirty = True
        self.last_write = 0
        self.st = {'enabled': True, 'kind': 'kiss', 'state': 'starting', 'host': self.host, 'port': self.port,
                   'label': self.label, 'version': 'KISS', 'ports': [], 'frames': 0, 'aprs': 0, 'tx_frames': 0,
                   'mode': 'KISS', 'since': None, 'last_ts': None, 'last_call': '', 'error': '',
                   'ts': int(time.time()), 'tx': dict(self.tx, call=self.tx_call),
                   'tx_sent': 0, 'tx_dropped': 0, 'tx_last': None, 'tx_last_why': '',
                   'held': 0, 'held_now': '', 'held_dropped': 0}

    # ── transmit ──
    def send_aprs(self, info, why, dest='APRS'):
        if why not in TX_WHY + ('manual',) or not self.tx.get('enabled') or (why != 'manual' and not self.tx.get(why)):
            return False
        info = str(info).replace('\r', ' ').replace('\n', ' ')
        if not info or len(info) > 256 or not all(32 <= ord(c) < 127 for c in info):
            return False
        if len(self.txq) >= TX_QUEUE:
            self.st['tx_dropped'] += 1
            self.dirty = True
            return False
        self.txq.append((info, why, dest, time.time()))
        return True

    def _tx_pump(self):
        if not self.txq or not (self.tx.get('enabled') and self.tx_call and self.sock):
            return
        now = time.time()
        # drop what has waited too long to be useful (an ack after the sender gave up)
        while self.txq and now - self.txq[0][3] > HOLD_MAX_SECS.get(self.txq[0][1], 600):
            self.txq.popleft()
            self.st['held_dropped'] += 1
            self.dirty = True
        if not self.txq:
            return
        why_busy = ''
        try:
            why_busy = self.busy() or ''
        except Exception:  # noqa: BLE001 — a busy check that fails must not stop the link
            why_busy = ''
        if why_busy:
            if self.st.get('held_now') != why_busy:
                self.st['held'] += 1
                self._set(held_now=why_busy)
            return
        why_freq = self._freq_hold(now)
        if why_freq:
            if self.st.get('held_now') != why_freq:
                self.st['held'] += 1
                self._set(held_now=why_freq)
            return
        if self.st.get('held_now'):
            self._set(held_now='')
        while self.tx_times and now - self.tx_times[0] > 60:
            self.tx_times.popleft()
        if len(self.tx_times) >= TX_PER_MIN or (self.tx_times and now - self.tx_times[-1] < TX_GAP):
            return
        info, why, dest, _t = self.txq.popleft()
        frame = ui_frame(self.tx_call, dest, info)
        self.sock.sendall(bytes([FEND, 0x00]) + kiss_escape(frame) + bytes([FEND]))
        self.tx_times.append(now)
        self.st['tx_sent'] += 1
        self.st['tx_frames'] += 1
        self._set(tx_last=int(now), tx_last_why=why)
        self.mon.append({'ts': int(now), 'port': 'HF', 'dir': 'tx', 'src': self.tx_call, 'dst': dest, 'path': '',
                         'type': 'UI', 'aprs': True, 'info': info[:300]})
        self._note('sent on HF (%s): %s>%s:%s' % (why, self.tx_call, dest, info))
        if self.on_sent:
            try:
                self.on_sent(why, dest, info)
            except Exception:  # noqa: BLE001 — bookkeeping must not stop the link
                pass

    def _rig_hz(self):
        """The radio's frequency in Hz from flrig (rig.get_vfo), or None."""
        body = b"<?xml version='1.0'?><methodCall><methodName>rig.get_vfo</methodName><params></params></methodCall>"
        try:
            req = urllib.request.Request(self.rig_url, data=body, headers={'Content-Type': 'text/xml'})
            with urllib.request.urlopen(req, timeout=2) as r:
                txt = r.read(4096).decode('utf-8', 'replace')
            m = re.search(r'<value>\s*(?:<(?:string|i4|int|double)>)?\s*([0-9.]+)', txt)
            if not m:
                return None
            v = float(m.group(1))
            return int(v * 1e6) if v < 1000 else int(v)        # MHz or Hz
        except (OSError, ValueError):
            return None

    def _freq_hold(self, now):
        """'' when the radio may transmit now, else why not (v1.6.1-p61)."""
        if not self.tx_freq_hz:
            # p63: no frequency check only when the sysop said the radio never moves
            return '' if self.tx.get('parked') else 'no APRS frequency set (Station > Modems > VARA HF APRS > Settings)'
        r = self._rig
        if now - r['polled'] >= FREQ_POLL:
            r['polled'] = now
            hz = self._rig_hz()
            r['hz'] = hz
            on = hz is not None and abs(hz - self.tx_freq_hz) <= FREQ_TOL_HZ
            if not on:
                r['on_since'], r['was_off'] = None, True
            elif r['on_since'] is None:
                # seen arriving (it was elsewhere a moment ago), or already here when we looked
                r['on_since'] = now
                r['seen_arrive'] = r['was_off']
                r['was_off'] = False
        want = '%.4f MHz' % (self.tx_freq_hz / 1e6)
        if r['hz'] is None:
            return "waiting: can't read the radio's frequency from flrig (" + self.rig_url.split('/')[2] + ')'
        if r['on_since'] is None:
            return 'waiting for the radio to be on %s (now %.4f MHz)' % (want, r['hz'] / 1e6)
        t_on = now - r['on_since']
        if t_on >= FREQ_PARKED or (r.get('seen_arrive') and t_on <= FREQ_SEND_WINDOW):
            return ''
        return 'waiting for the radio to come back to %s (scan)' % want

    # ── plumbing ──
    def _note(self, msg, level='info'):
        if self.log:
            getattr(self.log, level)(self.tag + ': ' + msg)

    def _set(self, **kw):
        self.st.update(kw)
        self.dirty = True

    def _flush(self, force=False):
        now = time.time()
        if not force and (now - self.last_write < WRITE_GAP or (not self.dirty and now - self.last_write < HEARTBEAT)):
            return
        self.st['ts'] = int(now)
        self.st['queue'] = len(self.txq)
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
                self._set(state='error', error='%s is not an address on this station\'s own network; the dashboard '
                          'only connects to VARA\'s KISS port over the LAN (config kiss_hf.allow_public to override)' % self.host)
                self._flush(True)
                self.stopping.wait(60)      # p25: under the page's 90 s "no news" limit
                continue
            try:
                self._set(state='connecting', error='')
                self._flush(True)
                s = socket.create_connection((self.host, self.port), timeout=10)
                s.setsockopt(socket.SOL_SOCKET, socket.SO_KEEPALIVE, 1)
                self.sock = s
                self._session()
                wait = 10
            except Exception as e:  # noqa: BLE001
                if self.stopping.is_set():
                    break
                msg = str(e) or e.__class__.__name__
                if isinstance(e, ConnectionRefusedError):
                    msg = ('nothing answers on %s:%d: is VARA HF running, with "KISS Interface" ticked in '
                           'VARA Setup and its KISS port set to %d?' % (self.host, self.port, self.port))
                elif isinstance(e, (socket.timeout, TimeoutError)):
                    msg = 'no answer from %s:%d (firewall on the VARA computer? allow TCP %d from this station only)' % (
                        self.host, self.port, self.port)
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
        self._set(state='connected', since=int(time.time()), error='')
        self._note('connected to %s:%d' % (self.host, self.port))
        s.settimeout(1.0)
        buf = bytearray()
        while not self.stopping.is_set():
            try:
                chunk = s.recv(65536)
                if not chunk:
                    raise ConnectionError('VARA closed the KISS connection')
                buf += chunk
            except socket.timeout:
                pass
            while True:
                try:
                    a = buf.index(FEND)
                except ValueError:
                    buf.clear()
                    break
                try:
                    b = buf.index(FEND, a + 1)
                except ValueError:
                    if a:
                        del buf[:a]
                    if len(buf) > 65536:
                        raise ConnectionError('bad KISS data (no frame end)')
                    break
                raw = bytes(buf[a + 1:b])
                del buf[:b]          # keep the closing FEND: it may open the next frame
                if len(raw) >= 2 and (raw[0] & 0x0F) == 0x00:
                    f = decode_ax25(kiss_unescape(raw[1:]))
                    if f:
                        self._heard(f)
            self._tx_pump()
            self._flush()

    def _heard(self, f):
        now = time.time()
        key = (f['src'], f['dst'], f['info'])
        if now - self.seen.get(key, 0) < DEDUPE_SECS:
            return
        self.seen[key] = now
        if len(self.seen) > 2000:
            self.seen = {k: t for k, t in self.seen.items() if now - t < DEDUPE_SECS}
        self.st['frames'] += 1
        self._set(last_ts=int(now), last_call=f['src'])
        typ, info = describe_info(f)
        self.mon.append({'ts': int(now), 'port': 'HF', 'dir': 'rx', 'src': f['src'], 'dst': f['dst'],
                         'path': ','.join(c + ('*' if r else '') for c, r in f['digis']),
                         'type': typ, 'aprs': f['kind'] == 'UI' and f['pid'] == 0xF0, 'info': info[:300]})
        if f['kind'] == 'UI' and f['pid'] == 0xF0 and f['info'] and f['info'][:1] != b'}':
            self.st['aprs'] += 1
            meta = {'port': 'HF', 'direct': not any(r for _, r in f['digis']), 'via': '', 'frame': f, 'hf': True}
            if self.on_aprs:
                try:
                    self.on_aprs(to_tnc2(f), meta)
                except Exception as e:  # noqa: BLE001
                    self._note('APRS packet not used: %s' % e, 'warning')


def effective_settings(cfg, settings_path):
    out = dict(cfg or {})
    try:
        with open(settings_path) as fh:
            page = json.load(fh)
        if isinstance(page, dict):
            out.update({k: page[k] for k in SETTINGS_KEYS if k in page})
    except (OSError, ValueError):
        pass
    return out


class KISSManager(threading.Thread):
    """Runs a KISSListener while the settings say 'enabled' and restarts it when
    they change. Same interface the daemon uses for the AGW manager."""

    def __init__(self, cfg, settings_path, cache_dir, on_aprs=None, log=None, tx_call='', busy=None, on_sent=None):
        super().__init__(daemon=True, name='kiss-manager')
        self.cfg, self.settings_path, self.cache_dir = cfg or {}, settings_path, cache_dir
        self.tx_call, self.on_aprs, self.log, self.busy = tx_call, on_aprs, log, busy
        self.on_sent = on_sent
        self.current = None
        self.listener = None

    def run(self):
        while True:
            want = effective_settings(self.cfg, self.settings_path)
            want['tx_call'] = str(want.get('call') or self.tx_call or '').upper()
            key = json.dumps({k: want.get(k) for k in SETTINGS_KEYS + ('tx_call', 'allow_public')}, sort_keys=True)
            if key != self.current:
                self.current = key
                if self.listener:
                    self.listener.stop()
                    self.listener.join(5)
                    self.listener = None
                if want.get('enabled'):
                    tx = want.get('tx') if isinstance(want.get('tx'), dict) else {}
                    if self.log:
                        mode = ('transmit ON for ' + ', '.join(w for w in TX_WHY if tx.get(w, w == 'acks'))) \
                            if tx.get('enabled') and want['tx_call'] else 'listen only'
                        self.log.info('VARA HF KISS on %s:%s (%s)' % (want.get('host') or '127.0.0.1', want.get('port') or 8100, mode))
                    self.listener = KISSListener(want, self.cache_dir, on_aprs=self.on_aprs, log=self.log, busy=self.busy,
                                                 on_sent=self.on_sent)
                    self.listener.start()
                else:
                    os.makedirs(self.cache_dir, exist_ok=True)
                    try:
                        _write_json(os.path.join(self.cache_dir, 'status.json'), {'enabled': False, 'ts': int(time.time())})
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
        l = self.listener
        if l:
            l._set(**kw)

    def tx_opt(self, key):
        l = self.listener
        return l.tx.get(key) if (l and l.tx.get('enabled')) else None

    def igate_mode(self):
        """'off' / 'messages' / 'all': the HF receive-only iGate (works with transmit off too)."""
        l = self.listener
        return l.tx.get('igate', 'off') if l else 'off'


# ── LinBPQ busy check (BBS log) ──
_RE_LINE = re.compile(r'^(\d{6})\s+(\d{2}):(\d{2}):(\d{2})\s+([|<>?])(\S*)\s*(.*?)\s*$')


def bbs_busy(log_dir, recent_secs=180):
    """'' or 'BBS session with CALL': a session with a line in LinBPQ's BBS log
    within recent_secs and no "Disconnected" since. Reads today's log tail."""
    import calendar
    now = time.time()
    t = time.gmtime(now)
    p = os.path.join(log_dir, 'log_%02d%02d%02d_BBS.txt' % (t.tm_year % 100, t.tm_mon, t.tm_mday))
    try:
        st = os.stat(p)
        if now - st.st_mtime > recent_secs:
            return ''
        with open(p, 'rb') as fh:
            fh.seek(max(0, st.st_size - 65536))
            lines = fh.read().decode('latin-1', 'replace').splitlines()[1:]
    except OSError:
        return ''
    last, gone = {}, {}
    for raw in lines:
        m = _RE_LINE.match(raw)
        if not m or not m.group(6):
            continue
        ymd, hh, mi, ss, kind, call, text = m.groups()
        try:
            ts = calendar.timegm((2000 + int(ymd[:2]), int(ymd[2:4]), int(ymd[4:6]), int(hh), int(mi), int(ss)))
        except ValueError:
            continue
        c = call.upper()
        last[c] = ts
        gone[c] = kind == '|' and text.upper().endswith('DISCONNECTED')
    open_ = sorted(c for c, ts in last.items() if not gone.get(c) and now - ts <= recent_secs)
    return ('BBS session with ' + ', '.join(open_[:3])) if open_ else ''
