import poplib
import email
from email.header import decode_header
from email.utils import parseaddr
import os
import re
import json
import hashlib
import sqlite3
import uuid
import logging
from logging.handlers import RotatingFileHandler
import time
import socket
import configparser
from datetime import datetime, timezone

# ==================== CONFIGURATION & FIRST-RUN SETUP ====================
BASE_DIR = os.path.dirname(os.path.abspath(__file__))
CONFIG_FILE = os.path.join(BASE_DIR, "gwconfig.ini")
SEEN_IDS_FILE = os.path.join(BASE_DIR, "seen_bulletins.json")
SENDER_COUNTS_FILE = os.path.join(BASE_DIR, "bulletin_counts.json")   # 1.0.4

# Matches standard callsigns (e.g., W1AW, N3MEL-7) and full hierarchical packet addresses (e.g., K1ABC@K1ABC.#EMA.MA.USA.NOAM)
BASE_CALL_PATTERN = r"[A-Z0-9]{1,2}\d[A-Z]{1,4}(?:-[0-9]{1,2})?"
HIER_ADDR_PATTERN = rf"{BASE_CALL_PATTERN}(?:@[A-Z0-9-]+(?:\.#[A-Z0-9]+|\.[A-Z0-9]+)*)?"

DEFAULT_INI_TEMPLATE = """# BPQ <-> VarAC Bidirectional VMail Gateway Configuration
# Edit these values manually or run setup_gui.py to configure visually.

[STATION]
# Your station callsign (must match the callsign configured in BPQ USER=)
callsign = N0CALL

[GATEWAY]
# How often (in seconds) to poll BPQ POP3 and VarAC SQLite databases
sync_interval_seconds = 300
# Log file path (relative to this script or full path)
log_file_path = gateway.log
# Maximum message body size in bytes before truncation (protects RF/BBS buffers)
max_message_bytes = 5000

[VARAC]
# Full path(s) to VarAC.db. Separate multiple databases with a comma.
# Windows example: C:\\VarAC\\VarAC.db
# Linux/UNC mount example: /mnt/varac/VarAC.db
db_paths = C:\\VarAC\\VarAC.db

[TELNET_NODE]
# IP address and Telnet TCPPORT of your LinBPQ / BPQ32 node
host = 127.0.0.1
port = 8015
# Password matching your BPQ USER= line (leave blank if not required)
password = your_telnet_password
# Command sent at the BPQ node prompt to connect to your BBS
connect_bbs_cmd = C 2 MYBBS

[POP3_SERVER]
# IP address and POP3PORT of your BPQ Mail server
host = 127.0.0.1
port = 110
# BPQ BBS user callsign and password for POP3 retrieval
user = N0CALL
pass = your_pop3_password
timeout = 10

[TPRFN_NETWORK]
# Network-wide VarAC range extension (VARNET:<CALLSIGN> VMails become an SB
# bulletin that every TPRFN VarAC gateway picks up). Off until your hub
# forwards the bulletin name (VARNET) and area to the other gateways.
enable_network_broadcast = false
# Outbound bulletin command: SB <NAME>@<AREA>. BPQ keeps 6 characters of the
# name. Use the area agreed for TPRFN gateways, not a wide one such as USA.
outbound_bulletin_cmd = SB VARNET@TPRFN
# Most network bulletins one VarAC station may start per UTC day
daily_limit_per_sender = 5
"""


def enforce_owner_only_permissions(filepath):
    """Restricts file permissions to owner read/write (0600) on POSIX systems."""
    if os.name != "nt" and os.path.exists(filepath):
        try:
            os.chmod(filepath, 0o600)
        except Exception:
            pass


if not os.path.exists(CONFIG_FILE):
    with open(CONFIG_FILE, "w", encoding="utf-8") as f:
        f.write(DEFAULT_INI_TEMPLATE)
    enforce_owner_only_permissions(CONFIG_FILE)
    print(f"[FIRST RUN] Created default configuration file at:\n  {CONFIG_FILE}")
    print("Please edit gwconfig.ini (or run setup_gui.py) with your callsign and paths, then restart.")
    raise SystemExit(0)

enforce_owner_only_permissions(CONFIG_FILE)

config = configparser.ConfigParser()
config.read(CONFIG_FILE, encoding="utf-8")

# Station Settings
MY_CALLSIGN = config.get("STATION", "callsign", fallback="N0CALL").strip().upper()

# Gateway Settings
SYNC_INTERVAL = config.getint("GATEWAY", "sync_interval_seconds", fallback=300)
MAX_MESSAGE_BYTES = config.getint("GATEWAY", "max_message_bytes", fallback=5000)
raw_log_path = config.get("GATEWAY", "log_file_path", fallback="gateway.log").strip()
LOG_FILE_PATH = raw_log_path if os.path.isabs(raw_log_path) else os.path.join(BASE_DIR, raw_log_path)

# VarAC Settings (Parses comma-separated paths)
db_paths_raw = config.get("VARAC", "db_paths", fallback="")
VARAC_DB_PATHS = [p.strip() for p in db_paths_raw.split(",") if p.strip()]

# Telnet Node Parameters
BBS_HOST = config.get("TELNET_NODE", "host", fallback="127.0.0.1").strip()
BBS_PORT = config.getint("TELNET_NODE", "port", fallback=8015)
DEFAULT_PASSWORD = config.get("TELNET_NODE", "password", fallback="").strip()
CONNECT_BBS_CMD = config.get("TELNET_NODE", "connect_bbs_cmd", fallback="C 2 MYBBS").strip() + "\r\n"

# POP3 Server Parameters
POP3_HOST = config.get("POP3_SERVER", "host", fallback="127.0.0.1").strip()
POP3_PORT = config.getint("POP3_SERVER", "port", fallback=110)
POP3_USER = config.get("POP3_SERVER", "user", fallback="").strip()
POP3_PASS = config.get("POP3_SERVER", "pass", fallback="").strip()
POP3_TIMEOUT = config.getint("POP3_SERVER", "timeout", fallback=10)

# TPRFN Network Broadcast Settings
# 1.0.4: off by default; VARNET (BPQ keeps 6 characters of TO); a dedicated area
ENABLE_TPRFN_BCAST = config.getboolean("TPRFN_NETWORK", "enable_network_broadcast", fallback=False)
OUTBOUND_BCAST_CMD = config.get("TPRFN_NETWORK", "outbound_bulletin_cmd", fallback="SB VARNET@TPRFN").strip().upper()
BCAST_DAILY_LIMIT = config.getint("TPRFN_NETWORK", "daily_limit_per_sender", fallback=5)
_bc = re.fullmatch(r"SB\s+([A-Z0-9]{1,6})@([A-Z0-9#.]{1,40})", OUTBOUND_BCAST_CMD)
BCAST_NAME = _bc.group(1) if _bc else "VARNET"
# VarAC subject trigger: VARNET:<CALL>; the 1.0.2/1.0.3 spelling VARACNET:<CALL> is still accepted
BCAST_TRIGGERS = sorted({BCAST_NAME, "VARACNET"}, key=len, reverse=True)
BCAST_TRIGGER_RE = "(?:" + "|".join(BCAST_TRIGGERS) + ")"

# ==================== LOGGING SETUP (WITH LOG ROTATION) ====================
log_formatter = logging.Formatter('%(asctime)s [%(levelname)s] %(message)s', datefmt='%Y-%m-%d %H:%M:%S')

# Rotate at 2 MB per file, keeping 3 backup archives
file_handler = RotatingFileHandler(
    LOG_FILE_PATH,
    maxBytes=2 * 1024 * 1024,
    backupCount=3,
    encoding='utf-8',
)
file_handler.setFormatter(log_formatter)

console_handler = logging.StreamHandler()
console_handler.setFormatter(log_formatter)

logger = logging.getLogger()
logger.setLevel(logging.INFO)
logger.addHandler(file_handler)
logger.addHandler(console_handler)

# ==================== SAFETY GUARD ====================
if not MY_CALLSIGN or MY_CALLSIGN == "N0CALL":
    logging.error("Gateway halted: 'callsign' in gwconfig.ini is still set to N0CALL.")
    logging.error("Run setup_gui.py or edit gwconfig.ini with your station callsign before running.")
    raise SystemExit(1)


# 1.0.4: the bulletin command is typed at the BBS as it stands; only "SB NAME@AREA" (NAME up to 6 characters)
if ENABLE_TPRFN_BCAST and not _bc:
    logging.error(f"outbound_bulletin_cmd '{OUTBOUND_BCAST_CMD}' is not SB NAME@AREA with a name of up to 6 characters; "
                  "network bulletins are off.")
    ENABLE_TPRFN_BCAST = False


# ==================== TEXT, ADDRESS & DEDUPLICATION HELPERS ====================

def enforce_byte_limit(text, max_bytes=MAX_MESSAGE_BYTES):
    """Truncates text cleanly to max_bytes UTF-8 bytes so RF links and BBS buffers are never flooded."""
    encoded = text.encode("utf-8", errors="ignore")
    if len(encoded) <= max_bytes:
        return text
    notice = f"\n\n[Message truncated at {max_bytes} bytes by {MY_CALLSIGN} gateway]"
    notice_bytes = len(notice.encode("utf-8"))
    allowed = max(0, max_bytes - notice_bytes)
    truncated = encoded[:allowed].decode("utf-8", errors="ignore").rstrip()
    return truncated + notice


def extract_base_callsign(address):
    """Extracts the base callsign (without SSID or @BBS.#REGION) for VarAC SQLite fields."""
    if not address:
        return MY_CALLSIGN
    local_part = address.split("@")[0].strip().upper()
    base_part = local_part.split("-")[0].strip()
    match = re.match(r"^[A-Z0-9]{1,2}\d[A-Z]{1,4}$", base_part)
    return base_part if match else MY_CALLSIGN


def extract_packet_sender(msg):
    """
    Extracts the sender's full packet address (e.g., K1ABC@K1ABC.#EMA.MA.USA.NOAM or K1ABC)
    from the POP3 message's From / Return-Path headers.
    """
    raw_from = msg.get("From", "") or msg.get("Return-Path", "")
    _, addr = parseaddr(raw_from)
    candidate = (addr if addr else raw_from).strip().upper()
    # Strip any trailing SMTP-style domain if BPQ appended local hostname without #region
    match = re.search(HIER_ADDR_PATTERN, candidate)
    if match:
        return match.group(0).upper()
    return ""


def strip_routing_prefix(subject):
    """Removes gateway routing tags (VARAC:, [VARAC], VARNET:, PACKET:, TO:) to preserve the human subject."""
    cleaned = re.sub(
        rf"^(?:\[?{BCAST_TRIGGER_RE}\]?|\[?VARAC\]?|PACKET|TO)\s*[:\-]?\s*{HIER_ADDR_PATTERN}\s*[:\-]?\s*",   # 1.0.4: + PACKET, VARNET
        "",
        subject.strip(),
        flags=re.IGNORECASE,
    ).strip()
    cleaned = re.sub(rf"^\[{HIER_ADDR_PATTERN}\]\s*", "", cleaned, flags=re.IGNORECASE).strip()
    return cleaned if cleaned else "Packet Radio Traffic"


def _load_json(path, default):
    try:
        with open(path, "r", encoding="utf-8") as f:
            return json.load(f)
    except Exception:
        return default


def _save_json(path, data):
    tmp = path + ".tmp"
    try:
        with open(tmp, "w", encoding="utf-8") as f:
            json.dump(data, f, indent=1)
        os.replace(tmp, path)
    except Exception as e:
        logging.error(f"Failed to update {path}: {e}")


def load_seen_bulletins():
    """Loads previously processed TPRFN network broadcast fingerprints.
    1.0.4: kept in order, oldest first, so trimming drops the oldest (a set trimmed at random)."""
    seen = _load_json(SEEN_IDS_FILE, [])
    return [x for x in seen if isinstance(x, str)] if isinstance(seen, list) else []


def save_seen_bulletin(msg_fingerprint):
    """Stores a processed broadcast fingerprint to prevent duplicate VarAC DB injections."""
    seen = load_seen_bulletins()
    if msg_fingerprint not in seen:
        seen.append(msg_fingerprint)
    _save_json(SEEN_IDS_FILE, seen[-2000:])


def _today_counts():
    today = datetime.now(timezone.utc).strftime("%Y-%m-%d")
    counts = _load_json(SENDER_COUNTS_FILE, {})
    if not isinstance(counts, dict) or counts.get("day") != today:
        counts = {"day": today, "senders": {}}
    return counts


def bulletin_allowed(sender):
    """1.0.4: at most BCAST_DAILY_LIMIT network bulletins per VarAC station per UTC day."""
    return _today_counts()["senders"].get(sender, 0) < BCAST_DAILY_LIMIT


def count_bulletin(sender):
    """1.0.4: count a network bulletin once the BBS has accepted it."""
    counts = _today_counts()
    counts["senders"][sender] = counts["senders"].get(sender, 0) + 1
    _save_json(SENDER_COUNTS_FILE, counts)


def defuse_triggers(text):
    """1.0.4: a subject written into VarAC's Outbox must not itself carry PACKET: or
    VARNET:, or the gateway would read it back and post it to the BBS."""
    return re.sub(rf"\b(PACKET|{BCAST_TRIGGER_RE}|VARAC)\s*:", r"\1 -", text, flags=re.IGNORECASE)


def sanitize_bbs_body(body_text):
    """
    Prevents command injection during BBS message entry by escaping lines matching '/EX'
    into '> /EX' and stripping Ctrl+Z (0x1A) end-of-message control characters.
    """
    # 1.0.4: also other control characters, and any line that *starts* with /EX
    # (BPQ ends the message on "/EXIT" or "/ex now" too, not only on a bare /EX)
    cleaned_text = "".join(ch for ch in body_text if ch in "\r\n\t" or ord(ch) >= 32)
    sanitized_lines = []
    for line in cleaned_text.splitlines():
        if line.lstrip().upper().startswith(("/EX", "/AB")):
            sanitized_lines.append("> " + line.strip())
        else:
            sanitized_lines.append(line)
    return "\r\n".join(sanitized_lines)


def sanitize_header_line(text, max_len=80):
    """Strips CR/LF control characters from subjects and addresses before Telnet submission."""
    single_line = text.replace("\r", " ").replace("\n", " ").strip()
    return single_line[:max_len]


def extract_varacnet_recipient(subject, body):
    """
    Extracts target VarAC callsign from a network bulletin (SB VARNET@<area>).
    Checks Subject patterns first, then scans the top 5 non-empty lines of the body for 'TO: <CALL>'.
    Returns (recipient_callsign, cleaned_body).
    """
    subj_upper = subject.strip().upper()

    subject_patterns = [
        rf"(?:{BCAST_TRIGGER_RE}|VARAC|TO)\s*[:\-]\s*({BASE_CALL_PATTERN})\b",
        rf"\[({BASE_CALL_PATTERN})\]",
        rf"^({BASE_CALL_PATTERN})\b",
    ]
    for pat in subject_patterns:
        match = re.search(pat, subj_upper)
        if match:
            call = match.group(1).upper()
            # 1.0.4: also drop the matching "TO: CALL" routing line at the top of the body
            body_lines = body.strip().splitlines()
            if body_lines and re.match(rf"^(?:TO|CALL|FOR)\s*[:\-]?\s*{re.escape(call)}\b", body_lines[0].strip(), re.IGNORECASE):
                body_lines = body_lines[1:]
            return call, "\n".join(body_lines).strip()

    lines = body.splitlines()
    non_empty_seen = 0
    for idx, line in enumerate(lines):
        stripped = line.strip()
        if not stripped:
            continue
        non_empty_seen += 1
        body_match = re.match(rf"^(?:TO|CALL|FOR)\s*[:\-]?\s*({BASE_CALL_PATTERN})\b", stripped, re.IGNORECASE)
        if body_match:
            target = body_match.group(1).upper()
            remaining_lines = lines[:idx] + lines[idx + 1:]
            cleaned_body = "\n".join(remaining_lines).strip()
            return target, cleaned_body
        if non_empty_seen >= 5:
            break

    return None, body.strip()


def recv_until_pattern(sock, pattern, timeout=15):
    """Reads from a TCP socket until a regex pattern matches or timeout expires."""
    sock.settimeout(2.0)
    deadline = time.time() + timeout
    buffer = ""
    while time.time() < deadline:
        try:
            chunk = sock.recv(4096).decode("utf-8", errors="ignore")
            if not chunk:
                break
            buffer += chunk
            match = re.search(pattern, buffer, re.IGNORECASE)
            if match:
                return match, buffer
        except socket.timeout:
            continue
    return None, buffer


# ==================== DIRECTION A: BBS -> VARAC ====================

def inject_varac_db_vmail(recipient, sender_call, subject, body):
    """Inserts a parsed packet message directly into configured VarAC SQLite DB outboxes simultaneously."""
    msg_guid = str(uuid.uuid4())
    now_str = datetime.now(timezone.utc).strftime('%Y-%m-%d %H:%M:%S')
    success_count = 0

    vmail_to_clean = extract_base_callsign(recipient)
    vmail_from_clean = extract_base_callsign(sender_call)
    safe_subject = sanitize_header_line(subject, max_len=100)
    safe_body = enforce_byte_limit(body)

    for db_path in VARAC_DB_PATHS:
        if not os.path.exists(db_path):
            logging.error(f"Database file missing: {db_path}")
            continue
        try:
            conn = sqlite3.connect(db_path)
            cursor = conn.cursor()

            cursor.execute("SELECT folder_id FROM vmail_folder WHERE folder = 'Outbox';")
            row = cursor.fetchone()
            folder_id = row[0] if row else 3

            cursor.execute('''
                INSERT INTO vmail (guid, creation_time, sent_time, received_time, folder_id, vmail_to, vmail_from, vmail_via, delivery_band, delivery_snr, subject, msg, read_status, is_deleted)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ''', (msg_guid, now_str, None, None, folder_id, vmail_to_clean, vmail_from_clean, None, None, None, safe_subject, safe_body, 0, 0))

            conn.commit()
            conn.close()
            logging.info(f"[SUCCESS] Staged inbound Packet mail inside VarAC DB: {db_path} for target: {vmail_to_clean} (from {vmail_from_clean}).")
            success_count += 1
        except Exception as e:
            logging.error(f"SQLite insertion failed for {db_path}: {e}")

    return success_count > 0


def check_bpq_pop():
    """Logs into BPQ via POP3, processes direct VARAC and network (VARNET) bulletin traffic, and flushes it."""
    logging.info(f"Connecting to BPQ POP3 server at {POP3_HOST}:{POP3_PORT}...")
    mailbox = None
    try:
        mailbox = poplib.POP3(POP3_HOST, POP3_PORT, timeout=POP3_TIMEOUT)
        mailbox.user(POP3_USER)
        mailbox.pass_(POP3_PASS)

        num_messages, total_size = mailbox.stat()
        logging.info(f"Mailbox authenticated. Found {num_messages} total message(s) in BBS inbox.")

        if num_messages == 0:
            mailbox.quit()
            return

        seen_bulletins = set(load_seen_bulletins())
        top_ok = True

        for i in range(1, num_messages + 1):
            try:
                # 1.0.4: headers first (TOP), so the many ordinary bulletins that
                # "Retrieve Bulls" brings in are not downloaded on every pass
                if top_ok:
                    try:
                        _, hlines, _ = mailbox.top(i, 0)
                        head = email.message_from_bytes(b"\n".join(hlines))
                        h_subj = str(head.get("Subject", "")).upper()
                        h_to = str(head.get("To", "")).upper()
                        if "VARAC" not in h_subj and not (ENABLE_TPRFN_BCAST and (BCAST_NAME in h_to or any(t in h_subj for t in BCAST_TRIGGERS))):
                            continue
                    except poplib.error_proto:
                        top_ok = False

                _, lines, _ = mailbox.retr(i)
                raw_email = b"\n".join(lines)
                msg = email.message_from_bytes(raw_email)

                raw_subject = msg.get("Subject", "")
                decoded_subject = ""
                if raw_subject:
                    for part, encoding in decode_header(raw_subject):
                        if isinstance(part, bytes):
                            decoded_subject += part.decode(encoding or "utf-8", errors="ignore")
                        else:
                            decoded_subject += part

                raw_to = msg.get("To", "").upper()
                sender_addr = extract_packet_sender(msg)
                logging.info(f"Evaluating POP3 Message index {i} -> From: {sender_addr or 'UNKNOWN'} | To: {raw_to} | Subject: {decoded_subject}")

                # Extract plain-text body
                body = ""
                for part in (msg.walk() if msg.is_multipart() else [msg]):
                    if part.get_content_type() == "text/plain" and not part.is_multipart():
                        payload = part.get_payload(decode=True)   # 1.0.4: None for an empty part
                        if payload is not None:
                            body = payload.decode('utf-8', errors='ignore')
                            break
                body = body.strip()

                recipient_call = None
                is_network_broadcast = False

                # 1. Check if this is a network (VARNET) range-extension bulletin
                is_varacnet_bulletin = (
                    ENABLE_TPRFN_BCAST and (
                        raw_to.split("@")[0].strip() in (BCAST_NAME, "VARACN")   # 1.0.4: what BPQ stores
                        or any(f"{t}:" in decoded_subject.upper() for t in BCAST_TRIGGERS)
                    )
                )

                if is_varacnet_bulletin:
                    recipient_call, body = extract_varacnet_recipient(decoded_subject, body)
                    if recipient_call:
                        is_network_broadcast = True
                    else:
                        logging.warning(
                            f"{BCAST_NAME} bulletin received (Subject: '{decoded_subject}'), "
                            "but no target callsign found in Subject or top of Body."
                        )

                # 2. Otherwise check direct single-gateway triggers: VARAC:<CALLSIGN> or [VARAC] <CALLSIGN>
                elif "VARAC:" in decoded_subject.upper():
                    call_match = re.search(rf"VARAC:\s*({BASE_CALL_PATTERN})", decoded_subject, re.IGNORECASE)
                    if call_match:
                        recipient_call = call_match.group(1).strip().upper()
                elif "[VARAC]" in decoded_subject.upper():
                    call_match = re.search(rf"\[VARAC\]\s*({BASE_CALL_PATTERN})", decoded_subject, re.IGNORECASE)
                    if call_match:
                        recipient_call = call_match.group(1).strip().upper()

                if recipient_call:
                    # Deduplicate recurring SB bulletins across POP3 polls
                    msg_id = msg.get("Message-ID", "").strip()
                    raw_fp = msg_id if msg_id else f"{decoded_subject}|{body[:150]}"
                    fingerprint = hashlib.sha256(raw_fp.encode("utf-8", errors="ignore")).hexdigest()

                    if is_network_broadcast and fingerprint in seen_bulletins:
                        logging.info(f"Skipping already-processed TPRFN VarAC broadcast ({fingerprint[:10]}...).")
                        continue

                    route_label = "[TPRFN NETWORK BROADCAST]" if is_network_broadcast else "[DIRECT]"
                    logging.info(f"Target locked! {route_label} Message bound for VarAC Call: {recipient_call}")

                    if not body:
                        # 1.0.4: nothing to deliver; leave it on the BBS for the sysop
                        logging.warning(f"POP3 message {i} for {recipient_call} has no text; left on the BBS.")
                        continue

                    clean_subj = defuse_triggers(strip_routing_prefix(decoded_subject))   # 1.0.4: defuse
                    vmail_subject = f"From {sender_addr}: {clean_subj}" if sender_addr else clean_subj

                    if sender_addr:
                        reply_footer = (
                            f"\n\n---\n"
                            f"From: {sender_addr} (via {MY_CALLSIGN} Gateway)\n"
                            f"To reply via Packet BBS, send a VMail to {MY_CALLSIGN} with Subject: PACKET:{sender_addr}"
                        )
                    else:
                        reply_footer = f"\n\n---\n[Received via {MY_CALLSIGN} Packet-to-VarAC Gateway]"

                    full_vmail_body = f"{body}{reply_footer}"

                    if inject_varac_db_vmail(recipient_call, sender_addr or MY_CALLSIGN, vmail_subject, full_vmail_body):
                        if is_network_broadcast:
                            # 1.0.4: never delete a network bulletin: it belongs to the whole
                            # network and may still be waiting to forward to other hubs
                            save_seen_bulletin(fingerprint)
                            seen_bulletins.add(fingerprint)
                        else:
                            mailbox.dele(i)

            except Exception as msg_err:
                logging.error(f"Error processing POP3 message index {i} (skipping to next message): {msg_err}")
                continue

        mailbox.quit()
        logging.info("POP3 session closed cleanly.")
    except Exception as e:
        logging.error(f"POP3 Bridge Engine Failure: {e}")
        if mailbox:
            try:
                mailbox.quit()
            except Exception:
                pass


# ==================== DIRECTION B: VARAC -> BBS (TELNET STREAM) ====================

def send_packet_via_telnet(packet_recipient, body_text, custom_send_cmd=None, custom_subject=None):
    """
    Logs into the LinBPQ node via raw Telnet sockets, routes to the BBS, writes an SP or SB message,
    and waits for the BBS 'Message: nnn' confirmation before returning True.
    """
    safe_recipient = sanitize_header_line(packet_recipient, max_len=60)
    send_cmd = sanitize_header_line(custom_send_cmd if custom_send_cmd else f"SP {safe_recipient}", max_len=80)
    subject_line = sanitize_header_line(
        custom_subject if custom_subject else f"VarAC Gateway Traffic de {MY_CALLSIGN}",
        max_len=70,
    )
    safe_body = sanitize_bbs_body(enforce_byte_limit(body_text.strip()))

    logging.info(f"Initializing low-level background Telnet session ({send_cmd}) for target: {safe_recipient}...")
    s = None
    try:
        s = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
        s.settimeout(10)
        logging.info(f"Connecting to node socket interface at {BBS_HOST}:{BBS_PORT}...")
        s.connect((BBS_HOST, BBS_PORT))
        time.sleep(1.0)

        s.recv(4096)

        logging.info(f"Sending station authentication callsign: {MY_CALLSIGN}")
        s.sendall(f"{MY_CALLSIGN}\r\n".encode('utf-8'))
        time.sleep(1.5)

        login_prompt = s.recv(4096).decode('utf-8', errors='ignore')

        if "password" in login_prompt.lower() or "pin" in login_prompt.lower():
            logging.info("Password prompt captured. Dispatching terminal node verification token...")
            s.sendall(f"{DEFAULT_PASSWORD}\r\n".encode('utf-8'))
            time.sleep(1.5)
            s.recv(4096)

        logging.info(f"Executing node bridge command: {CONNECT_BBS_CMD.strip()}")
        s.sendall(CONNECT_BBS_CMD.encode('utf-8'))
        time.sleep(2.0)
        s.recv(4096)

        logging.info(f"Initializing BBS message allocation -> {send_cmd}")
        s.sendall(f"{send_cmd}\r\n".encode('utf-8'))
        time.sleep(1.5)
        bbs_prompt = s.recv(4096).decode('utf-8', errors='ignore')

        if "invalid" in bbs_prompt.lower() or "bad" in bbs_prompt.lower() or "error" in bbs_prompt.lower():
            logging.error(f"BBS rejected recipient command '{send_cmd}': {bbs_prompt.strip()!r}")
            s.sendall("B\r\n".encode('utf-8'))
            s.close()
            return False

        logging.info(f"Writing message subject parameter: {subject_line}")
        s.sendall(f"{subject_line}\r\n".encode('utf-8'))
        time.sleep(1.0)
        s.recv(4096)

        logging.info("Streaming sanitized text block message components into terminal session...")
        s.sendall(f"{safe_body}\r\n".encode('utf-8'))
        time.sleep(1.0)

        logging.info("Sealing radiogram envelope via control marker token (/EX)...")
        s.sendall("/EX\r\n".encode('utf-8'))

        # Wait for BBS confirmation "Message: nnn" before considering the VMail sent
        msg_match, bbs_reply = recv_until_pattern(s, r"Message:\s*(\d+)", timeout=15)

        logging.info("Disconnecting clean console frame session...")
        try:
            s.sendall("B\r\n".encode('utf-8'))
            time.sleep(0.5)
            s.close()
        except Exception:
            pass

        if not msg_match:
            logging.error(f"BBS did not confirm 'Message: nnn' after /EX. Reply was: {bbs_reply.strip()!r}")
            return False

        bbs_msg_num = msg_match.group(1)
        logging.info(f"[SUCCESS] Telnet transaction confirmed (BBS Message #{bbs_msg_num}) for {safe_recipient}.")
        return True
    except Exception as e:
        logging.error(f"Telnet automation stack connection failed: {e}")
        if s:
            try:
                s.close()
            except Exception:
                pass
        return False


def check_varac_db_for_packet_traffic():
    """Loops through and scans configured VarAC databases for unsent PACKET: or VARNET: traffic."""
    for current_db in VARAC_DB_PATHS:
        if not os.path.exists(current_db):
            logging.error(f"Database missing or inaccessible at: {current_db}")
            continue

        logging.info(f"Opening VarAC database to scan for outbound Packet/TPRFN traffic: {current_db}")
        try:
            conn = sqlite3.connect(current_db)
            cursor = conn.cursor()

            cursor.execute("SELECT folder, folder_id FROM vmail_folder;")
            folder_map = {row[1]: row[0] for row in cursor.fetchall()}

            inbox_id = 1
            outbox_id = 3
            for fid, fname in folder_map.items():
                if fname == 'Inbox':
                    inbox_id = fid
                if fname == 'Outbox':
                    outbox_id = fid

            cursor.execute("""
                SELECT guid, subject, msg, vmail_from, folder_id 
                FROM vmail 
                WHERE (UPPER(subject) LIKE '%PACKET:%' OR UPPER(subject) LIKE '%VARACNET:%' OR UPPER(subject) LIKE ?)
                  AND (
                    (folder_id = ? AND read_status = 0) OR 
                    (folder_id = ? AND sent_time IS NULL)
                  )
            """, (f"%{BCAST_NAME}:%", inbox_id, outbox_id))

            target_vmails = cursor.fetchall()
            if target_vmails:
                logging.info(f"Database [{current_db}] Scan: Found {len(target_vmails)} message(s) matching gateway criteria.")

            for guid, subject, msg_body, sender_call, folder_id in target_vmails:
                f_label = folder_map.get(folder_id, f"Folder-{folder_id}")
                logging.info(f"Processing target message found in [{f_label}] -> Subject: '{subject}'")

                sender_clean = (sender_call or MY_CALLSIGN).strip().upper()
                orig_subject = strip_routing_prefix(subject)

                net_match = re.search(rf"{BCAST_TRIGGER_RE}:\s*({BASE_CALL_PATTERN})", subject, re.IGNORECASE)   # 1.0.4: VARNET:
                # Preserves full hierarchical packet addresses (e.g., CALL@BBS.#REG.STATE.COUNTRY.CONT)
                pkt_match = re.search(rf"PACKET:\s*({HIER_ADDR_PATTERN})", subject, re.IGNORECASE)

                telnet_success = False

                if net_match and ENABLE_TPRFN_BCAST:
                    target_call = net_match.group(1).strip().upper()
                    if not bulletin_allowed(sender_clean):   # 1.0.4: daily limit per VarAC station
                        logging.warning(f"{sender_clean} has reached today's limit of {BCAST_DAILY_LIMIT} network bulletins; "
                                        f"GUID {guid} waits until tomorrow (UTC).")
                        continue
                    reply_footer = (
                        f"\n\n---\n"
                        f"From: {sender_clean} (via {MY_CALLSIGN} TPRFN VarAC Gateway)\n"
                        f"To reply via VarAC, send a message to {MY_CALLSIGN} with Subject: VARAC:{sender_clean}\n"
                        f"Or reach any TPRFN VarAC gateway via {OUTBOUND_BCAST_CMD} with Subject: TO: {sender_clean}"
                    )
                    clean_body = f"TO: {target_call}\n{msg_body.strip()}{reply_footer}"
                    bcast_subject = f"TO: {target_call} - From {sender_clean}: {orig_subject}"
                    telnet_success = send_packet_via_telnet(
                        target_call,
                        clean_body,
                        custom_send_cmd=OUTBOUND_BCAST_CMD,
                        custom_subject=bcast_subject,
                    )
                    if telnet_success:
                        count_bulletin(sender_clean)
                elif pkt_match:
                    target_packet_addr = pkt_match.group(1).strip().upper()
                    reply_footer = (
                        f"\n\n---\n"
                        f"From: {sender_clean} (via {MY_CALLSIGN} VarAC-to-Packet Gateway)\n"
                        f"To reply via VarAC, send a Packet message to {MY_CALLSIGN} with Subject: VARAC:{sender_clean}"
                    )
                    clean_body = f"{msg_body.strip()}{reply_footer}"
                    bbs_subject = f"From {sender_clean}: {orig_subject}"
                    telnet_success = send_packet_via_telnet(
                        target_packet_addr,
                        clean_body,
                        custom_subject=bbs_subject,
                    )
                else:
                    logging.warning(f"Message GUID {guid} matched gateway filter, but target address could not be parsed or broadcast is disabled.")
                    continue

                if telnet_success:
                    now_str = datetime.now(timezone.utc).strftime('%Y-%m-%d %H:%M:%S')

                    # Sync status flags across all databases
                    for db_path in VARAC_DB_PATHS:
                        if os.path.exists(db_path):
                            try:
                                u_conn = sqlite3.connect(db_path)
                                u_cursor = u_conn.cursor()
                                u_cursor.execute("UPDATE vmail SET read_status = 1, sent_time = ? WHERE guid = ?;", (now_str, guid))
                                u_conn.commit()
                                u_conn.close()
                                logging.info(f"Successfully synchronized message flags in DB: {db_path}")
                            except Exception as ue:
                                logging.error(f"Failed to synchronize message flags in DB ({db_path}): {ue}")

                time.sleep(3)

            conn.close()

        except Exception as e:
            logging.error(f"VarAC database processing failure for [{current_db}]: {e}")


# ==================== MAIN AUTOMATION WHEEL ====================

if __name__ == "__main__":
    logging.info("======================================================")
    logging.info("  BPQ <-> VarAC Bidirectional VMail Gateway           ")
    logging.info(f"  Station Control: {MY_CALLSIGN:<35} ")
    logging.info(f"  Max Payload Size: {str(MAX_MESSAGE_BYTES) + ' bytes':<34} ")
    logging.info(f"  TPRFN Broadcast Cmd: {(OUTBOUND_BCAST_CMD if ENABLE_TPRFN_BCAST else 'off'):<31} ")
    logging.info(f"  Configuration Loaded: {os.path.basename(CONFIG_FILE):<30} ")
    logging.info("======================================================")
    try:
        while True:
            check_bpq_pop()
            check_varac_db_for_packet_traffic()

            logging.info(f"Synchronization loop finished. Standing by {SYNC_INTERVAL} seconds...")
            time.sleep(SYNC_INTERVAL)
    except KeyboardInterrupt:
        logging.warning("Bidirectional Gateway Monitor suspended manually.")