# BPQ ↔ VarAC Bidirectional VMail Gateway

A lightweight, zero-dependency Python gateway that bridges **LinBPQ / BPQ32 Packet BBS** mail with **VarAC VMail**. It supports both **point-to-point gateway routing** (including full hierarchical packet addresses like `CALL@BBS.#REG.STATE.COUNTRY.CONT`) and **TPRFN network-wide VarAC range extension** (`SB VARNET@TPRFN`), allowing amateur radio operators to exchange store-and-forward messages seamlessly between AX.25 / VARA Packet BBS networks and VarAC HF/VHF stations.


## What changed in 1.0.4

1.0.4 builds on 1.0.3 after testing against a simulated LinBPQ node, BBS and
POP3 server and a VarAC database (K1AJD, 13 Dec 2026).

* **Network bulletins are now VARNET** (BPQ keeps 6 characters of the TO
  field, so VARACNET was stored as VARACN). VarAC users type `VARNET:W1AW`;
  `VARACNET:W1AW` is still accepted.
* **A dedicated area, not USA:** the default command is `SB VARNET@TPRFN`.
  Hubs forward the TPRFN area only to TPRFN hubs and gateway stations, so the
  bulletins reach the gateways and nothing else.
* **Off by default** until your hub forwards VARNET; `daily_limit_per_sender`
  (default 5) caps the bulletins one VarAC station can start per UTC day.
* **Lines starting with `/EX`** (`/EXIT`, `/ex now`) and other control
  characters are made harmless too, not only a bare `/EX`.
* **Network bulletins stay on the BBS** after staging (they may still be
  waiting to forward); `seen_bulletins.json` stops a second copy, now kept in
  order so the oldest entries are dropped first.
* **Headers first** (POP3 `TOP`): only VARAC and VARNET messages are downloaded.
* **A message with no text** is left on the BBS instead of being staged empty.
* **A subject such as `VARAC:K1ABC PACKET:W9XX`** is staged as `PACKET -W9XX`,
  so the gateway doesn't read it back and post it to the BBS; BBS titles no
  longer repeat the `PACKET:` address.

## How It Works

The gateway runs as a background service (`bpqvmail.py`) that polls on a configurable timer:

1. **Packet BBS → VarAC (via POP3):**
   * Connects to your BPQ Mail server via POP3 and evaluates each message independently (so a single malformed email never interrupts the rest of the inbox):
     * `VARAC:<CALLSIGN>` or `[VARAC] <CALLSIGN>` — Direct private (`SP`) messages addressed to this specific gateway.
     * `SB VARNET@TPRFN` bulletins — Network-wide TPRFN VarAC range-extension bulletins flooded across participating TPRFN hubs. The gateway extracts the recipient's amateur radio callsign from the Subject (`TO: W1AW`, `VARACNET:W1AW`, `[W1AW]`, or leading callsign) or the top lines of the message body (`TO: W1AW`), strips the routing header, and stages the message into `VarAC.db` `Outbox`.
   * Preserves the sender's callsign/hierarchical packet address and original subject line, and appends a reply instruction footer so the VarAC operator knows exactly how to reply.
   * Deduplicates recurring bulletins (`seen_bulletins.json`) so they are never queued twice.
2. **VarAC → Packet BBS / TPRFN Network (via Telnet):**
   * Scans configured `VarAC.db` databases (`Inbox` and `Outbox`) for unread/unsent VMails containing:
     * `PACKET:<CALLSIGN>` or `PACKET:<CALLSIGN@BBS.#REG.STATE.COUNTRY.CONT>` — Sends a private `SP` packet message preserving the full hierarchical address.
     * `VARNET:<CALLSIGN>` — Sends a network flood bulletin (`SB VARNET@TPRFN`) with `TO: <CALLSIGN>` embedded in both the Subject and Line 1 of the body so any online TPRFN VarAC gateway station can extract the recipient and deliver the message over HF/VHF.
   * Preserves the VarAC sender's callsign and original subject line, appends a reply hint, enforces a configurable `5,000`-byte payload limit, escapes standalone `/EX` lines to `> /EX`, and **waits for the BBS to confirm `Message: nnn`** before marking the VMail as sent in `VarAC.db`.

---

## Repository Contents

* `bpqvmail.py` — Main background gateway daemon.
* `setup_gui.py` — Two-tab `tkinter` GUI configurator for `gwconfig.ini` with live Telnet/POP3/SQLite diagnostics and a color-coded real-time `gateway.log` viewer.
* `gwconfig.ini` — Station configuration file (auto-generated on first run with owner-only `0600` permissions on Linux).
* `seen_bulletins.json` — Auto-maintained SHA-256 fingerprint cache preventing duplicate `VARNET` bulletin injections.
* `LICENSE.md` — MIT License file.

---

## Prerequisites

* **Python 3.8 or newer** (uses only Python standard libraries—no `pip install` packages required).
* **BPQ32 or LinBPQ** with **BPQ Mail** enabled (Telnet port and POP3 server active).
* **VarAC** (version supporting `VarAC.db` SQLite VMail storage).
* *Cross-OS Note:* If BPQ runs on Linux and VarAC runs on a separate Windows PC on your LAN, share the `C:\VarAC` folder over SMB/Samba (or run `bpqvmail.py` on the Windows machine pointing to BPQ's LAN IP address).

---

## Step 1: Configure BPQ32 / LinBPQ

### 1. Telnet Port (`bpq32.cfg`)
Ensure your BPQ Telnet port has a `USER=` entry for your gateway callsign. **Do not** grant `SYSOP` privileges on this login—standard user privileges are all that is needed to send `SP` and `SB` messages:

```text
PORT
 PORTNUM=2
 ID=Telnet Server
 DRIVER=TELNET
 CONFIG
  LOGGING=1
  TCPPORT=8015
  FBBPORT=8011
  LOGINPROMPT=user:
  PASSWORDPROMPT=password:
  MAXSESSIONS=10
  CTEXT=Welcome to N0CALL BPQ Node\nEnter ? for list of commands\n\n
  USER=N0CALL,your_telnet_password,N0CALL
ENDPORT
```

### 2. BPQ Mail POP3 Server & TPRFN Bulletin Forwarding
1. Open the **BPQ Mail** web management interface (`Mail Mgmt` → `Configuration`).
2. Set **POP3 Port** (default `110`) and save.
3. Under `Mail Mgmt` → `Users`, select your gateway callsign (`N0CALL`), set a password, and check **Retrieve Bulls** (required so BPQ exposes `SB VARNET@TPRFN` bulletins to your gateway's POP3 inbox).
4. **For TPRFN Hub / Gateway Operators:** Under `Mail Mgmt` → `Forwarding`, add `VARNET` to the **TO** flood list and `TPRFN` to the **AT** list, for your partner TPRFN hubs and gateway stations only for your partner TPRFN hubs. Whenever a new VarAC gateway station comes online and links to its regional TPRFN hub, it automatically receives `SB VARNET@TPRFN` traffic.

---

## Step 2: Configure the Gateway

### Option A: Visual Setup GUI & Live Log Monitor (Recommended)
Run the included setup utility:

```bash
python setup_gui.py
```

1. **Tab 1 (`Gateway Configuration`):**
   * Enter your **Station Callsign**, **Sync Interval**, and **Max Message Bytes** (default `5000`).
   * Click **Browse...** to select your `VarAC.db` file (comma-separate multiple `VarAC.db` paths for multi-rig stations).
   * Enter your BPQ **Telnet**, **POP3**, and **TPRFN Network** settings.
   * Click **Test Connections & DB** to verify SQLite schema access, Telnet banner reachability, and POP3 authentication.
   * Click **Save gwconfig.ini**.
2. **Tab 2 (`Live Gateway Log`):**
   * Monitors `gateway.log` in real time with color-coded `[SUCCESS]`, `[ERROR]`, `[WARNING]`, and traffic-routing highlights, plus a **Traffic Events Only** filter. Logs automatically rotate at 2 MB (keeping 3 archives).

### Option B: Manual `gwconfig.ini` Setup
Run `python bpqvmail.py` once to auto-generate a template `gwconfig.ini` in the same folder, then edit it:

```ini
[STATION]
callsign = N0CALL

[GATEWAY]
sync_interval_seconds = 300
log_file_path = gateway.log
max_message_bytes = 5000

[VARAC]
db_paths = C:\VarAC\VarAC.db

[TELNET_NODE]
host = 127.0.0.1
port = 8015
password = your_telnet_password
connect_bbs_cmd = C 2 MYBBS

[POP3_SERVER]
host = 127.0.0.1
port = 110
user = N0CALL
pass = your_pop3_password
timeout = 10

[TPRFN_NETWORK]
enable_network_broadcast = false
outbound_bulletin_cmd = SB VARNET@TPRFN
```

---

## Step 3: Operator Addressing Syntax

Once running, operators route messages using these formats:

| Direction | How Operator Sends It | Subject / Body Format | Result |
| :--- | :--- | :--- | :--- |
| **Packet BBS → Specific VarAC Gateway** | Packet `SP <GATEWAY_CALL>` | Subject: `VARAC:W1AW Check-in report` | Delivered to that gateway's `VarAC.db` Outbox for `W1AW` with sender address and reply hint. |
| **VarAC → Packet BBS User** | VarAC VMail to `<GATEWAY_CALL>` | Subject: `PACKET:K1ABC@K1ABC.#EMA.MA.USA.NOAM Traffic` | Injected into Packet BBS via `SP` keeping the full hierarchical address. |
| **VarAC → Any Online TPRFN VarAC Gateway** | VarAC VMail to `<GATEWAY_CALL>` | Subject: `VARNET:W1AW QSL via TPRFN` | Flooded via `SB VARNET@TPRFN` with `TO: W1AW` to all participating TPRFN VarAC gateways. |
| **Packet BBS → Any Online TPRFN VarAC Gateway** | Packet `SB VARNET@TPRFN` | Subject: `TO: W1AW` *(or `[W1AW]`, or `TO: W1AW` on line 1 of body)* | Flooded across TPRFN and staged in every online VarAC gateway's Outbox for `W1AW`. |

---

## Step 4: Running Automatically in the Background

### Linux (`systemd` Service)
Create `/etc/systemd/system/bpqvmail.service` (adjust paths and username to match your system):

```ini
[Unit]
Description=BPQ to VarAC Bidirectional VMail Gateway
After=network.target linbpq.service

[Service]
Type=simple
User=pi
WorkingDirectory=/home/pi/bpq-varac-gateway
ExecStart=/usr/bin/python3 /home/pi/bpq-varac-gateway/bpqvmail.py
Restart=always
RestartSec=15

[Install]
WantedBy=multi-user.target
```

Enable and start the service:
```bash
sudo systemctl daemon-reload
sudo systemctl enable --now bpqvmail.service
```

### Windows (Task Scheduler)
1. Open **Task Scheduler** → **Create Basic Task**.
2. Set the trigger to **When the computer starts** (or **When I log on**).
3. Action: **Start a program** → Program/script: `pythonw.exe` (runs silently with no console window) → Arguments: `"C:\path\to\bpqvmail.py"`.

---

## Troubleshooting

* **`Gateway halted: 'callsign' in gwconfig.ini is still set to N0CALL`**: Open `gwconfig.ini` or run `setup_gui.py` and replace `N0CALL` with your licensed callsign.
* **`BBS did not confirm 'Message: nnn' after /EX`**: Check `gateway.log` to see the exact BBS response. Confirm `connect_bbs_cmd` enters your BBS prompt cleanly and that the destination callsign/hierarchical route is valid in BPQ Mail.
* **`SB VARNET@TPRFN` messages aren't arriving from BPQ Mail**: Confirm **Retrieve Bulls** is checked on your gateway user account in **BPQ Mail → Users**, and that `VARNET` is included in your hub's forwarding flood list.
* **SQLite `database is locked` errors**: VarAC briefly locks `VarAC.db` while actively transmitting or receiving a VMail. The gateway catches the exception and retries automatically on the next sync cycle.

---

## License

This project is open-source software licensed under the [MIT License](LICENSE.md). You are free to use, modify, and distribute it for personal or amateur radio use, provided the original copyright and license notice remain included.