#!/usr/bin/env python3
"""
bpq-vara-daemon.py — WebSocket to BPQ Telnet proxy for VARA HF terminal
BPQ Dashboard v1.6.3

Bridges browser WebSocket connections to BPQ telnet (config.php 'bbs'),
logging in and attaching to the VARA HF port for keyboard-to-keyboard
HF sessions via the VARA modem. Login and port come from config.php
(see "BPQ login + VARA port" below); restart the service after changing them.

BPQ session sequence:
  Login → NODE → ATT <VARA port> → [VARA HF session] → D → BYE

Run as: python3 /var/www/bpq-dashboard/scripts/bpq-vara-daemon.py
Service: bpq-vara.service
"""

import asyncio
import json
import logging
import os
import re
import sys
import time
from datetime import datetime, timezone
from pathlib import Path

# ── Configuration ──────────────────────────────────────────────────
WS_HOST     = '127.0.0.1'
WS_PORT     = 8767

# ── BPQ login + VARA port, from config.php (2026-10-25) ────────────
# Were placeholders here (YOURCALL / YOUR_BPQ_PASSWORD / port 3), so the
# VARA terminal couldn't log in on any install. Now read from config.php
# through scripts/print-bbs-config.php, like the chat daemon:
#   login     'bbs' user/pass/host/port  — or 'vara' user/pass to override
#   VARA port 'vara' => ['bpq_port' => N]; 0 or unset = the first VARA port
#             (DRIVER=VARA, not VARA FM) found in <paths.linbpq>/bpq32.cfg
# Use a BPQ user whose default application is the BBS: on this station
# (2026-05-01) a user that landed straight at the node could not ATT the
# VARA port; one that came in via the BBS (then NODE) could.
import json as _json, subprocess as _subprocess

_SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))
WEB_ROOT    = os.path.dirname(_SCRIPT_DIR)      # scripts/ -> dashboard root
STATE_DIR   = WEB_ROOT + '/cache/vara-sessions'
DAEMON_FILE = STATE_DIR + '/vara-daemon.json'
LOG_FILE    = None   # set below (_app_log_file), v1.5.19


def _fatal(msg: str):
    sys.stderr.write(f"FATAL: {msg}\n")
    sys.exit(1)


def load_config() -> dict:
    helper = os.path.join(_SCRIPT_DIR, 'print-bbs-config.php')
    try:
        r = _subprocess.run(['php', helper], capture_output=True, text=True, timeout=10)
        if r.returncode != 0:
            raise RuntimeError(r.stderr.strip() or f"php exited {r.returncode}")
        return _json.loads(r.stdout)
    except Exception as e:
        _fatal(f"could not read config.php via {helper}: {e}\n"
               f"Check config.php's 'bbs' section and that 'php' is on PATH for this service's user.")


def find_vara_port(bpq32_cfg: str):
    """BPQ port number of the first VARA HF port in bpq32.cfg, or None.

    A port is a PORT ... ENDPORT block; its number is PORTNUM= if given,
    otherwise its position (1, 2, ...). VARA ports have DRIVER=VARA (or
    DLLNAME=VARA...); ports whose ID or CONFIG mention VARA FM are skipped.
    """
    try:
        text = Path(bpq32_cfg).read_text(errors='replace')
    except OSError:
        return None
    text = re.sub(r'/\*.*?\*/', '', text, flags=re.S)          # /* block comments */
    pos = 0
    for m in re.finditer(r'^\s*PORT\b(.*?)^\s*ENDPORT\b', text, flags=re.S | re.M | re.I):
        pos += 1
        block = '\n'.join(l.split(';', 1)[0] for l in m.group(1).splitlines())
        num = re.search(r'^\s*PORTNUM\s*=\s*(\d+)', block, flags=re.M | re.I)
        number = int(num.group(1)) if num else pos
        if not re.search(r'^\s*(DRIVER\s*=\s*VARA|DLLNAME\s*=\s*VARA)', block, flags=re.M | re.I):
            continue
        if re.search(r'VARA\s*-?\s*FM', block, flags=re.I):
            continue
        return number
    return None



def modem_ports(bpq32_cfg: str):
    """v1.6.1: every HF modem port that uses LinBPQ's VARA driver (VARA HF,
    Data2G, Mercury), and which port's radio tunes it.

    radio_owner: the port to name in "RADIO <p> ..." for this port's radio:
      - the port itself if its block has RIGCONTROL, or a top-level
        "RADIO <n>" block matches its INTERLOCK group (ARSSYSTEM: RADIO 2 /
        INTERLOCK=2), so "RADIO f mode" after ATTACH works;
      - else another port in the same INTERLOCK group that has RIGCONTROL
        (N3MEL: Data2G port 6 borrows VARA port 5's IC-7300);
      - else None (the page can't tune; the operator sets the radio).
    """
    try:
        text = Path(bpq32_cfg).read_text(errors='replace')
    except OSError:
        return []
    text = re.sub(r'/\*.*?\*/', '', text, flags=re.S)
    nocomment = '\n'.join(l.split(';', 1)[0] for l in text.splitlines())
    outside = re.sub(r'^\s*PORT\b.*?^\s*ENDPORT\b', '', nocomment, flags=re.S | re.M | re.I)
    global_radios = {int(n) for n in re.findall(r'^\s*RADIO\s+(\d+)\s*$', outside, flags=re.M | re.I)}
    ports, pos = [], 0
    for m in re.finditer(r'^\s*PORT\b(.*?)^\s*ENDPORT\b', nocomment, flags=re.S | re.M | re.I):
        pos += 1
        block = m.group(1)
        num = re.search(r'^\s*PORTNUM\s*=\s*(\d+)', block, flags=re.M | re.I)
        number = int(num.group(1)) if num else pos
        drv = re.search(r'^\s*(?:DRIVER|DLLNAME)\s*=\s*(\S+)', block, flags=re.M | re.I)
        driver = (drv.group(1) if drv else '').upper()
        if not driver.startswith('VARA') or re.search(r'VARA\s*-?\s*FM', block, flags=re.I):
            continue
        ident = re.search(r'^\s*ID\s*[= ]\s*(.+)$', block, flags=re.M | re.I)
        ident = ident.group(1).strip() if ident else f'Port {number}'
        il = re.search(r'^\s*INTERLOCK\s*=\s*(\d+)', block, flags=re.M | re.I)
        kind = 'data2g' if re.search(r'DATA\s*2\s*G', ident, re.I) else \
               'mercury' if re.search(r'MERCURY', ident, re.I) else 'vara'
        ports.append({'port': number, 'id': ident[:40], 'kind': kind,
                      'interlock': int(il.group(1)) if il else 0,
                      'own_rig': bool(re.search(r'^\s*RIGCONTROL\b', block, flags=re.M | re.I))})
    for p in ports:
        if p['own_rig'] or (p['interlock'] and p['interlock'] in global_radios):
            p['radio_owner'] = p['port']
        else:
            partner = next((q['port'] for q in ports if q is not p and q['own_rig']
                            and p['interlock'] and q['interlock'] == p['interlock']), None)
            p['radio_owner'] = partner
    return ports


_FREQ_RE = re.compile(r'^\d{1,3}\.\d{1,6}$')
_MODE_RE = re.compile(r'^[A-Za-z0-9-]{1,8}( [A-Za-z0-9-]{1,4}){0,2}$')


_cfg = load_config()
BPQ_HOST = _cfg.get('host') or '127.0.0.1'
if BPQ_HOST == 'localhost':
    BPQ_HOST = '127.0.0.1'
BPQ_PORT = int(_cfg.get('port') or 8010)
BPQ_USER = _cfg.get('vara_user') or _cfg.get('user') or ''
BPQ_PASS = _cfg.get('vara_pass') or _cfg.get('pass') or ''
if not BPQ_USER or not BPQ_PASS or BPQ_USER in ('SYSOPUSER', 'YOURCALL') \
        or BPQ_PASS == 'CHANGE_THIS_PASSWORD':
    _fatal("config.php 'bbs' user/pass are not set (or 'vara' user/pass).")

BPQ32_CFG = os.path.join(_cfg.get('linbpq') or '/home/linbpq', 'bpq32.cfg')
BPQ_VARA_PORT = int(_cfg.get('vara_port') or 0)          # BPQ port number for VARA HF
VARA_PORT_SOURCE = 'config.php vara.bpq_port'
if BPQ_VARA_PORT <= 0:
    BPQ_VARA_PORT = find_vara_port(BPQ32_CFG) or 0
    VARA_PORT_SOURCE = BPQ32_CFG
if BPQ_VARA_PORT <= 0:
    # v1.6.1-p25: a station without VARA HF (VARA FM only, KE4QCM) restarted this
    # daemon every 10 s for weeks, filling the journal. Say it once and wait for
    # bpq32.cfg to gain a VARA HF port instead of exiting.
    sys.stderr.write(f"bpq-vara: no VARA HF port found in {BPQ32_CFG} (unreadable, or no PORT block "
                     f"with DRIVER=VARA). The VARA HF Terminal is only for VARA HF. Waiting; bpq32.cfg is "
                     f"checked every 10 minutes. If this station has no VARA HF: sudo systemctl disable --now bpq-vara. "
                     f"Or set config.php 'vara' => ['bpq_port' => N],\n")
    sys.stderr.flush()
    import time as _t
    while True:
        _t.sleep(600)
        if find_vara_port(BPQ32_CFG):
            os.execv(sys.executable, [sys.executable] + sys.argv)

MAX_SESSIONS = 3
SESSION_TIMEOUT = 7200       # 2 hour idle timeout

# ── Logging ────────────────────────────────────────────────────────
def _app_log_file(name):
    """v1.5.19: the daemon's own log goes to /var/log/bpq-dashboard (made by
    the installer, owned by the web user), not <web root>/logs, which is
    LinBPQ's logs folder and may be read-only to the web user (N3MEL:
    PermissionError at start). Old folder only if the new one isn't there."""
    for d in ('/var/log/bpq-dashboard', WEB_ROOT + '/logs'):
        if os.path.isdir(d) and os.access(d, os.W_OK):
            return os.path.join(d, name)
    return None


def _log_handlers(path):
    hs = [logging.StreamHandler(sys.stdout)]   # the journal always gets it
    if path:
        try:
            hs.insert(0, logging.FileHandler(path))
        except OSError as e:
            sys.stderr.write(f"Log file {path} not writable ({e}); logging to the journal only\n")
    return hs


Path(STATE_DIR).mkdir(parents=True, exist_ok=True)
LOG_FILE = _app_log_file('bpq-vara-daemon.log')

logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s %(levelname)s %(message)s',
    datefmt='%Y-%m-%d %H:%M:%S',
    handlers=_log_handlers(LOG_FILE)
)
log = logging.getLogger('bpq-vara')

# ── VARA status line patterns ──────────────────────────────────────
# BPQ outputs these during VARA HF sessions — we parse and forward as events
VARA_PATTERNS = [
    (re.compile(r'CONNECTED\s+TO\s+(\S+)', re.I),        'connected',    lambda m: {'remote': m.group(1).upper()}),
    (re.compile(r'DISCONNECTED',           re.I),         'disconnected', lambda m: {}),
    (re.compile(r'LINK\s+ESTABLISHED',     re.I),         'link_up',      lambda m: {}),
    (re.compile(r'LINK\s+DISCONNECTED',    re.I),         'link_down',    lambda m: {}),
    (re.compile(r'BUSY\s+CHANNEL',         re.I),         'busy',         lambda m: {}),
    (re.compile(r'Failure\s+with\s+(\S+)', re.I),        'failure',      lambda m: {'remote': m.group(1).upper()}),
    (re.compile(r'CANCELPENDING',           re.I),         'cancelled',    lambda m: {}),
    (re.compile(r'TIMEOUT',                 re.I),         'timeout',      lambda m: {}),
    (re.compile(r'^PENDING\s+(\S+)',        re.I|re.M),    'pending',      lambda m: {'remote': m.group(1).upper()}),
    (re.compile(r'BUFFER\s+(\d+)',          re.I),         'buffer',       lambda m: {'bytes': int(m.group(1))}),
    (re.compile(r'IAMALIVE',               re.I),         'keepalive',    lambda m: {}),
    (re.compile(r'S/N\s*([-\d]+)\s*dB',   re.I),         'snr',          lambda m: {'snr': int(m.group(1))}),
    (re.compile(r'BW(\d+)',                re.I),         'bandwidth',    lambda m: {'bw': f'BW{m.group(1)}'}),
    (re.compile(r'ATTACHED\s+TO\s+PORT',   re.I),         'attached',     lambda m: {}),
    (re.compile(r'PORT\s+IN\s+USE',        re.I),         'port_in_use',  lambda m: {}),
    (re.compile(r'INVALID\s+PORT',         re.I),         'invalid_port', lambda m: {}),
]

# ── Active sessions ────────────────────────────────────────────────
sessions = {}

def write_heartbeat():
    try:
        data = {
            'running': True,
            'pid': os.getpid(),
            'ws_port': WS_PORT,
            'active_sessions': len(sessions),
            'updated': datetime.now(timezone.utc).isoformat(),
            'updated_ts': int(time.time()),
        }
        with open(DAEMON_FILE, 'w') as f:
            json.dump(data, f)
    except Exception as e:
        log.warning(f"Heartbeat write failed: {e}")


class VARASession:
    """Manages one VARA HF session through BPQ telnet."""

    def __init__(self, session_id, ws):
        self.session_id    = session_id
        self.ws            = ws
        self.reader        = None
        self.writer        = None
        self.connected     = False
        self.vara_attached = False
        self.vara_connected = False
        self.port          = BPQ_VARA_PORT   # v1.6.1: chosen modem port
        self.pre_cmds      = []              # node commands before ATT (borrowed radio)
        self.post_cmds     = []              # node commands after D (resume its scan)
        self.remote_call   = None
        self.started       = time.time()
        self.last_activity = time.time()
        self.bytes_rx      = 0
        self.bytes_tx      = 0

    async def send_event(self, evt_type: str, data: dict = {}):
        """Send a JSON status event to the browser."""
        try:
            await self.ws.send(json.dumps({'type': 'event', 'event': evt_type, **data}))
        except Exception:
            pass

    async def send_data(self, text: str):
        """Send raw terminal data to browser."""
        try:
            await self.ws.send(json.dumps({'type': 'data', 'data': text}))
        except Exception:
            pass

    async def read_until(self, pattern: str, timeout: float = 8.0) -> bytes:
        """Read from BPQ until pattern appears in clean (IAC-stripped) buffer."""
        buf = b''
        deadline = asyncio.get_event_loop().time() + timeout
        while asyncio.get_event_loop().time() < deadline:
            try:
                chunk = await asyncio.wait_for(self.reader.read(512), timeout=1.0)
                if not chunk:
                    break
                buf += chunk
                clean = re.sub(b'\xff[\xfb\xfc\xfd\xfe].', b'', buf)
                if pattern.encode() in clean or pattern.lower().encode() in clean.lower():
                    return buf
            except asyncio.TimeoutError:
                continue
        return buf

    def strip_iac(self, data: bytes) -> bytes:
        return re.sub(b'\xff[\xfb\xfc\xfd\xfe].', b'', data)

    def respond_iac(self, data: bytes) -> bytes:
        """Build IAC DO response for any IAC WILL offers."""
        resp = bytearray()
        i = 0
        while i < len(data):
            if data[i] == 0xff and i + 2 < len(data):
                cmd, opt = data[i+1], data[i+2]
                if cmd == 0xfb:   # WILL → DO
                    resp += bytes([0xff, 0xfd, opt])
                elif cmd == 0xfd: # DO → WILL
                    resp += bytes([0xff, 0xfb, opt])
                i += 3
            else:
                i += 1
        return bytes(resp)

    async def connect_bpq(self) -> bool:
        """Open TCP connection to BPQ telnet."""
        try:
            self.reader, self.writer = await asyncio.wait_for(
                asyncio.open_connection(BPQ_HOST, BPQ_PORT), timeout=10.0
            )
            self.connected = True
            log.info(f"Session {self.session_id}: connected to BPQ {BPQ_HOST}:{BPQ_PORT}")
            return True
        except Exception as e:
            log.warning(f"Session {self.session_id}: BPQ connect failed: {e}")
            return False

    async def bpq_login(self) -> bool:
        """Login to BPQ telnet and attach to VARA HF port.
        
        Handles BPQ users with two different default-app configurations:
          - User configured with default app BBS: lands at BBS prompt
            (e.g. 'de USER>'); we send 'NODE' to escape into Node.
          - User configured with default app NODE: lands directly at
            Node (typically prefaced by a node table dump); we proceed
            straight to ATT.
        """
        try:
            # Step 1 — IAC + username
            buf = await self.read_until('user:', 5.0)
            iac = self.respond_iac(buf)
            if iac:
                self.writer.write(iac)
                await self.writer.drain()
            # Drain extra IAC bursts
            drain_end = asyncio.get_event_loop().time() + 0.4
            while asyncio.get_event_loop().time() < drain_end:
                try:
                    extra = await asyncio.wait_for(self.reader.read(64), timeout=0.1)
                    if extra:
                        r = self.respond_iac(extra)
                        if r:
                            self.writer.write(r)
                            await self.writer.drain()
                except asyncio.TimeoutError:
                    break

            self.writer.write((BPQ_USER + '\r\n').encode())
            await self.writer.drain()
            log.info(f"Session {self.session_id}: sent username")

            # Step 2 — password
            await self.read_until('password:', 5.0)
            self.writer.write((BPQ_PASS + '\r\n').encode())
            await self.writer.drain()
            log.info(f"Session {self.session_id}: sent password")

            # Step 3 — detect whether user landed in BBS or NODE
            # BPQ users with default app=BBS land at BBS prompt 'de USER>'.
            # Users with default app=NODE land directly at Node prompt,
            # typically prefaced by a node-table dump that may be quite long
            # (taking several seconds to fully arrive).
            login_buf = b''
            collect_end = asyncio.get_event_loop().time() + 5.0
            last_data_at = asyncio.get_event_loop().time()
            while asyncio.get_event_loop().time() < collect_end:
                try:
                    chunk = await asyncio.wait_for(self.reader.read(2048), timeout=0.5)
                    if chunk:
                        login_buf += chunk
                        last_data_at = asyncio.get_event_loop().time()
                except asyncio.TimeoutError:
                    # No data in 0.5s — if we already have data and idle for >0.8s, done
                    if login_buf and (asyncio.get_event_loop().time() - last_data_at) >= 0.8:
                        break
                    continue
            
            clean = self.strip_iac(login_buf).decode('utf-8', errors='replace')
            
            # 2026-10-27: a BBS prompt is not always "de <user>>" — BPQ Mail's
            # prompt is configurable (this station's: "K1AJD: hello de KA1JD>"),
            # and the greeting may come after "Connected to BBS" and the SID
            # with a pause. Any of these means the user landed in the BBS.
            # Checked before the node test: "Connected to BBS" follows the node
            # prompt "ALIAS:CALL-N}", which the node test would match.
            in_bbs = (f'de {BPQ_USER}>' in clean
                      or 'connected to bbs' in clean.lower()
                      or bool(re.search(r'\[[A-Za-z0-9.\-]+\$\]', clean))
                      or bool(re.search(r'\bde [A-Za-z0-9/\-]+>\s*$', clean)))
            if in_bbs and not re.search(r'>\s*$', clean):
                # Greeting not finished: wait for the BBS prompt (ends in ">")
                wait_end = asyncio.get_event_loop().time() + 10.0
                while asyncio.get_event_loop().time() < wait_end:
                    try:
                        chunk = await asyncio.wait_for(self.reader.read(2048), timeout=0.5)
                        if not chunk:
                            break
                        login_buf += chunk
                        clean = self.strip_iac(login_buf).decode('utf-8', errors='replace')
                        if re.search(r'>\s*$', clean):
                            break
                    except asyncio.TimeoutError:
                        continue
                if not re.search(r'>\s*$', clean):
                    log.warning(f"Session {self.session_id}: no BBS prompt after login. Got: {repr(clean[-120:])}")
            # Node detection — any of these patterns indicate we're in Node:
            #   1. ">" within the last 30 chars (clean prompt)
            #   2. "Returned to Node" string
            #   3. Node table content like "BBS:CALL-N" or "NDE:CALL-N" patterns
            #      that BPQ sends when the user lands directly in Node
            import re as _re_node
            has_node_table = bool(_re_node.search(r'(BBS|CHT|NDE|NODE):[A-Z0-9]+-\d+', clean))
            in_node = (not in_bbs) and (
                '>' in clean[-30:] or
                'Returned to Node' in clean or
                has_node_table
            )
            
            # v1.6.1: BPQ's node has no prompt, and a station's telnet
            # greeting (CTEXT) can be anything, e.g. N3MEL's "Welcome to ...
            # Enter ? for list of commands". If the login wasn't refused and
            # we're not in the BBS, we're at the Node.
            if not in_bbs and not in_node:
                refused = re.search(r'user:|callsign:|password|incorrect|invalid|sorry|denied|not allowed', clean, re.I)
                if refused or not clean.strip():
                    log.warning(f"Session {self.session_id}: login refused or no reply. Got: {repr(clean[-120:])}")
                    return False
                log.info(f"Session {self.session_id}: custom telnet greeting, no prompt: taking it as the Node")
                in_node = True
            
            if in_bbs:
                log.info(f"Session {self.session_id}: BBS login OK (user landed in BBS; prompt {clean.strip()[-40:]!r})")
                # Step 4a — switch to node from BBS
                self.writer.write(b'NODE\r\n')
                await self.writer.drain()
                buf = await self.read_until('Returned to Node', 5.0)
                clean = self.strip_iac(buf).decode('utf-8', errors='replace')
                if 'Returned to Node' not in clean:
                    log.warning(f"Session {self.session_id}: NODE escape failed. Got: {repr(clean[-60:])}")
                    return False
                # Drain node prompt
                try:
                    await asyncio.wait_for(self.reader.read(64), timeout=1.0)
                except asyncio.TimeoutError:
                    pass
            else:
                log.info(f"Session {self.session_id}: NODE login OK (user landed directly in Node)")
                # Already at node prompt — drain any residual node-table output
                try:
                    extra_drain_end = asyncio.get_event_loop().time() + 1.5
                    while asyncio.get_event_loop().time() < extra_drain_end:
                        try:
                            await asyncio.wait_for(self.reader.read(1024), timeout=0.3)
                        except asyncio.TimeoutError:
                            break
                except Exception:
                    pass
            
            log.info(f"Session {self.session_id}: at node prompt")
            await asyncio.sleep(1.0)  # let BPQ fully settle at node prompt

            # v1.6.1: a modem port that borrows another port's radio (N3MEL's
            # Data2G): stop that radio's scan and tune it before attaching
            for cmd in self.pre_cmds:
                self.writer.write((cmd + '\r\n').encode())
                await self.writer.drain()
                reply = await self.read_until('Ok', 4.0)
                log.info(f"Session {self.session_id}: {cmd} -> {self.strip_iac(reply).decode('utf-8','replace').strip()[-60:]!r}")
                await self.send_event('radio', {'command': cmd,
                    'reply': self.strip_iac(reply).decode('utf-8', 'replace').strip()[-80:]})

            # Step 5 — attach to the modem port
            self.writer.write(f'ATT {self.port}\r\n'.encode())
            await self.writer.drain()
            # Wait up to 15s for "Ok" — generous margin for the extra TCP hop
            # through the vara-callsign-validator proxy (BPQ → 9025 → validator → 8300).
            # Was 6.0s when BPQ talked direct to VARA, now needs more headroom.
            buf = await self.read_until('Ok', 15.0)
            # DIAGNOSTIC: log raw bytes received so we can see what BPQ actually sent
            log.info(f"Session {self.session_id}: ATT raw response ({len(buf)} bytes): {repr(buf)}")
            clean = self.strip_iac(buf).decode('utf-8', errors='replace').lower()
            if 'port in use' in clean:
                await self.send_event('error', {'message': 'VARA HF port is in use — try again shortly'})
                return False
            if 'interlock' in clean:
                # BPQ INTERLOCK: another port sharing this radio is in use
                # (N3MEL: "Sorry, interlocked port is in use")
                await self.send_event('error', {'message':
                    f'BPQ Port {self.port} shares its radio with another port that is in use '
                    '(BPQ interlock). Wait for that session to finish, or check PORTS / USERS on the node.'})
                return False
            if 'invalid port' in clean:
                await self.send_event('error', {'message': f'BPQ Port {self.port} is not a VARA port'})
                return False
            if 'ok' not in clean:
                log.warning(f"Session {self.session_id}: ATT failed. Got: {repr(clean[-60:])}")
                return False

            await asyncio.sleep(0.5)  # let VARA port fully initialise
            self.vara_attached = True
            log.info(f"Session {self.session_id}: attached to modem port {self.port}")
            await self.send_event('attached', {'port': self.port})
            return True

        except Exception as e:
            log.warning(f"Session {self.session_id}: login error: {e}")
            return False

    def parse_vara_status(self, text: str):
        """Check text for VARA status lines, return list of events."""
        events = []
        for pattern, evt_type, extractor in VARA_PATTERNS:
            m = pattern.search(text)
            if m:
                events.append((evt_type, extractor(m)))
        return events

    async def bpq_to_ws(self):
        """Read from BPQ telnet, forward to WebSocket, parse VARA status."""
        try:
            while self.connected:
                try:
                    data = await asyncio.wait_for(self.reader.read(4096), timeout=1.0)
                    if not data:
                        break
                    self.bytes_rx += len(data)
                    self.last_activity = time.time()
                    clean = self.strip_iac(data)
                    if clean:
                        text = clean.decode('utf-8', errors='replace')
                        # Forward raw data to browser
                        await self.send_data(text)
                        # Parse for VARA status events
                        for evt_type, evt_data in self.parse_vara_status(text):
                            await self.send_event(evt_type, evt_data)
                            if evt_type == 'connected':
                                self.vara_connected = True
                                self.remote_call = evt_data.get('remote', '')
                                log.info(f"Session {self.session_id}: VARA connected to {self.remote_call}")
                            elif evt_type in ('disconnected', 'link_down'):
                                self.vara_connected = False
                                self.remote_call = None
                                log.info(f"Session {self.session_id}: VARA disconnected")
                except asyncio.TimeoutError:
                    if time.time() - self.last_activity > SESSION_TIMEOUT:
                        log.info(f"Session {self.session_id}: idle timeout")
                        break
                    continue
        except Exception as e:
            log.info(f"Session {self.session_id}: bpq_to_ws ended: {e}")
        finally:
            await self.disconnect()

    async def send_to_bpq(self, text: str):
        """Send text from browser to BPQ telnet."""
        if not self.connected or not self.writer:
            return
        try:
            self.writer.write((text + '\r\n').encode('utf-8', errors='replace'))
            await self.writer.drain()
            self.bytes_tx += len(text)
            self.last_activity = time.time()
        except Exception as e:
            log.warning(f"Session {self.session_id}: send failed: {e}")
            await self.disconnect()

    async def disconnect(self):
        """Release VARA port and close BPQ connection cleanly."""
        if not self.connected:
            return
        self.connected = False
        try:
            if self.writer and self.vara_attached:
                # D releases VARA port, BYE closes telnet
                post = ''.join(c + '\r\n' for c in self.post_cmds)   # v1.6.1: resume a borrowed radio's scan
                self.writer.write(('D\r\n' + post + 'BYE\r\n').encode())
                await self.writer.drain()
                await asyncio.sleep(0.8)  # let BPQ fully release VARA port
        except Exception:
            pass
        try:
            if self.writer:
                self.writer.close()
                await self.writer.wait_closed()
        except Exception:
            pass
        self.vara_attached  = False
        self.vara_connected = False
        log.info(f"Session {self.session_id}: disconnected (rx={self.bytes_rx} tx={self.bytes_tx})")
        try:
            await self.ws.send(json.dumps({'type': 'disconnected'}))
        except Exception:
            pass
        sessions.pop(self.session_id, None)
        write_heartbeat()


async def handle_websocket(websocket, path=None):
    """Handle incoming WebSocket connection from browser."""
    session_id = f"v{int(time.time()*1000) % 100000}"
    log.info(f"WebSocket connected: {session_id}")

    if len(sessions) >= MAX_SESSIONS:
        await websocket.send(json.dumps({
            'type': 'error',
            'message': f'Max sessions ({MAX_SESSIONS}) reached'
        }))
        return

    session = None
    try:
        async for raw_msg in websocket:
            try:
                msg = json.loads(raw_msg)
            except json.JSONDecodeError:
                continue

            action = msg.get('action', '')

            if action == 'modems':
                # v1.6.1: the modem ports the page can offer
                await websocket.send(json.dumps({'type': 'modems', 'default': BPQ_VARA_PORT,
                                                 'ports': modem_ports(BPQ32_CFG)}))
                continue

            if action == 'connect':
                # Connect to BPQ and attach the chosen modem port (default: VARA HF)
                if session and session.connected:
                    await session.disconnect()

                session = VARASession(session_id, websocket)
                sessions[session_id] = session
                try:
                    want = int(msg.get('port') or BPQ_VARA_PORT)
                except (TypeError, ValueError):
                    want = BPQ_VARA_PORT
                if want != BPQ_VARA_PORT:
                    mp = {p['port']: p for p in modem_ports(BPQ32_CFG)}
                    if want not in mp:
                        await websocket.send(json.dumps({'type': 'error',
                            'message': f'BPQ Port {want} is not a modem port in bpq32.cfg'}))
                        sessions.pop(session_id, None)
                        continue
                session.port = want
                owner = next((p.get('radio_owner') for p in modem_ports(BPQ32_CFG) if p['port'] == want), None)
                freq, mode = str(msg.get('freq') or ''), str(msg.get('mode') or '').strip()
                if owner and owner != want and _FREQ_RE.match(freq) and _MODE_RE.match(mode):
                    session.pre_cmds  = [f'RADIO {owner} SCANSTOP', f'RADIO {owner} {freq} {mode}']
                    session.post_cmds = [f'RADIO {owner} SCANSTART 15']

                await websocket.send(json.dumps({'type': 'connecting'}))

                if not await session.connect_bpq():
                    await websocket.send(json.dumps({
                        'type': 'error',
                        'message': 'Could not connect to BPQ telnet'
                    }))
                    sessions.pop(session_id, None)
                    continue

                if not await session.bpq_login():
                    await websocket.send(json.dumps({
                        'type': 'error',
                        'message': 'BPQ login or VARA attach failed — check daemon log'
                    }))
                    await session.disconnect()
                    sessions.pop(session_id, None)
                    continue

                await websocket.send(json.dumps({
                    'type': 'connected',
                    'session_id': session_id,
                    'vara_port': session.port
                }))
                write_heartbeat()
                asyncio.ensure_future(session.bpq_to_ws())

            elif action == 'send':
                if session and session.connected:
                    await session.send_to_bpq(msg.get('data', ''))
                else:
                    await websocket.send(json.dumps({'type': 'error', 'message': 'Not connected'}))

            elif action == 'disconnect':
                if session:
                    await session.disconnect()
                break

            elif action == 'ping':
                await websocket.send(json.dumps({'type': 'pong'}))

    except Exception as e:
        log.info(f"Session {session_id}: WebSocket closed: {e}")
    finally:
        if session:
            await session.disconnect()
        sessions.pop(session_id, None)
        write_heartbeat()
        log.info(f"Session {session_id}: cleaned up")


async def heartbeat_loop():
    while True:
        write_heartbeat()
        await asyncio.sleep(30)


async def main():
    try:
        import websockets
    except ImportError:
        log.error("websockets not installed. Run: pip3 install websockets --break-system-packages")
        sys.exit(1)

    log.info(f"BPQ VARA Daemon starting on {WS_HOST}:{WS_PORT}")
    log.info(f"BPQ telnet {BPQ_HOST}:{BPQ_PORT} as {BPQ_USER}; VARA HF = BPQ port {BPQ_VARA_PORT} (from {VARA_PORT_SOURCE})")
    write_heartbeat()
    log.info(f"websockets version: {websockets.__version__}")

    async with websockets.serve(
        handle_websocket,
        WS_HOST,
        WS_PORT,
        ping_interval=None,
        ping_timeout=None,
    ):
        log.info(f"VARA daemon ready — ws://{WS_HOST}:{WS_PORT}")
        await asyncio.gather(asyncio.Future(), heartbeat_loop())


if __name__ == '__main__':
    try:
        asyncio.run(main())
    except KeyboardInterrupt:
        log.info("VARA daemon stopped")
