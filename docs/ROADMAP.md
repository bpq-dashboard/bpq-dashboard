# BPQ Dashboard roadmap

What's agreed for coming releases, with the reasoning, so the next build starts
from a plan. The APRS page has its own: [APRS-ROADMAP.md](APRS-ROADMAP.md).

## Large-message watch on the Winlink failover (agreed 2026-11-28, K1AJD)

**Why:** ARSSYSTEM's RMS forwarding entry fails over from the CMS (internet) to
KP2L-10 on VHF 1200 baud (`attach 1|nofallback|c cms|ELSE|C 4 KP2L-10`, tested
2026-11-28). BPQ's size limits (Max Size to Send / Receive) are station-wide,
so they can't be tighter for the VHF fallback than for the HF partners. A
100 KB message takes ~17 minutes at 1200 baud.

**What it does:**
- Knows when the CMS is unreachable: the BBS log's "Error - All CMS Servers are
  inaccessible" / "No CMS connection available" within the last N minutes, or
  a TCP check to the CMS (port 8772) from the parser run.
- Finds messages waiting for the RMS entry above a size the sysop chooses
  (default 15 KB): the BBS message list shows size and route
  (`9819 28-Nov PN 155 RMS:N3MEL@WINLINK.ORG`).
- While both are true, warns: a banner on the dashboard (Station → RF
  Connections and Admin), and optionally an APRS message to the sysop's own
  callsign (through bpq-aprs, so needs the APRS page's passcode) and/or a BBS
  message to SYSOP. Once per message, not on every run.
- Shows each one with Hold / Kill links (the BBS's own commands), so the
  sysop decides before it goes out over VHF.
- Settings on the Maintenance page: on/off, size, the forwarding entry name
  (RMS), which alerts.

**Where it fits:** a small parser alongside parse-system-logs.py (cron, every
2 min); a status file the RF Connections page and the menu's Admin badge read.
No change to LinBPQ's config.

**Effort:** M.

## Bulletproof setup for other stations (raised by N3MEL, 2026-11-28)

N3MEL is the first station besides ARSSYSTEM with a different radio and
layout (LinBPQ on Linux; VARA and an IC-7300 on Windows, rig control
`Remote …:8500` inside the VARA port, INTERLOCK=1, SESSIONTIMELIMIT 10).

Done in 1.6.1: tuning with BPQ's RADIO command after ATTACH when the RADIO 2
rewrite can't apply (p6, `radio.bpq_mode`), attach errors shown, a Modem menu
from bpq32.cfg with INTERLOCK partners tuned through the port that owns the
radio (p8). Still to do:

- **Read the VARA port's own rig control from bpq32.cfg** instead of needing
  config: find the port (DRIVER=VARAHF), its RIGCONTROL / RADIO n block and
  scan lines, and derive the RADIO command's mode from them
  (`7,3.596,USB,F2,D` → `USB 2 D`). radio.bpq_mode stays as an override.
- **Install Check rows for the VARA terminal:** port found, how it will tune
  (RADIO 2 rewrite / RADIO command / none), the mode it will use,
  INTERLOCK partners, SESSIONTIMELIMIT, flrig reachable or not.
- **Explicit SCANSTOP** before ATTACH if remote rig control keeps scanning
  while attached (waiting on N3MEL's report).
- Installer: ask "Is the radio/VARA on another computer?" and set the above.

## Modems page for modems on another computer (N3MEL, 2026-11-28)

The page only pictures windows on the dashboard's own machine; N3MEL's
VARA and Data2G run on a Windows PC on his LAN. 1.6.1 (p9) gives them status panels (LinBPQ link, heard today).
- **Data2G across the LAN:** let the relay read a Data2G web monitor at a
  configured LAN address (still watch-only, private addresses only).
  Needs his monitor port.
- **VARA window from Windows:** a small helper on the Windows PC that serves
  a picture of the VARA window to the dashboard. Belongs with the Windows
  work below.

## Windows (asked by N3MEL, 2026-11-28): options, not decided

The dashboard is Linux-built: nginx, PHP-FPM, MariaDB, Python services
under systemd, Dovecot, LinBPQ's log files on the same disk.
1. **Companion box:** the dashboard on a Raspberry Pi / small Linux PC next to
   a Windows BPQ32 node, reading its logs over a network share and using its
   telnet port. Least new code; most of it is paths and a log fetcher.
2. **WSL2 on the Windows PC itself:** the Linux dashboard inside Windows'
   built-in Linux. Needs testing of services and networking under WSL2.
3. **Native Windows port:** installer, services and paths rewritten (IIS or
   nginx for Windows, PHP, MariaDB, Python as Windows services). Large.
Suggested order: 1, then 2; 3 only if there's real demand.

## Other map layer (N3MEL)

- Winlink gateways now show on the APRS map from the Winlink system's own
  APRS objects (1.6.1, p14/p17). Still an idea for packet nodes and gateways
  that aren't on APRS: A packet-node / Winlink-gateway layer from
  what LinBPQ already knows (NODES, locators) needs no Winlink API key.
  See APRS-ROADMAP.md.

## Elsewhere

- APRS page (net check-ins, info commands, conversations, watch list,
  bulletins, partners on the map, new-mail notices, local RF feed):
  [APRS-ROADMAP.md](APRS-ROADMAP.md)
- Mercury: [MERCURY-ROADMAP.md](MERCURY-ROADMAP.md)
