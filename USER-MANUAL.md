# BPQ Dashboard

**Version 1.6.2**
**User Manual & Installation Guide**
*Amateur Radio Packet Node Operations Suite*

| | |
|---|---|
| Platform | Linux — Debian / Ubuntu / Raspberry Pi |
| Requirements | LinBPQ running · nginx or Apache · PHP 8.x |
| Target audience | Amateur radio operators — no prior Linux experience needed |
| Updated | December 2026 (v1.6.3) |
| Repository | https://github.com/bpq-dashboard/bpq-dashboard |

---

## Table of Contents

1. What Is BPQ Dashboard?
2. What's New
3. Before You Start
4. Installation — Step by Step
    - Part A: The guided installer (recommended) — steps 1–11
    - Updating to a newer version
    - Part B: Manual install (experienced users)
5. Testing Your Installation
6. Dashboard Pages Reference
7. The Shared Navigation & Day/Night Theme
8. YAPP File Transfer
9. VARA HF Terminal Setup
    - 9b. Supported Radios — flrig Profiles
10. Optional Features
    - 10.1 Connect Watchdog
    - 10.2 Propagation Scheduler
    - 10.3 Storm Monitor
    - 10.4 NWS Weather Alerts
    - 10.5 RF Power Monitor (FLRIG-based)
    - 10.6 Data Archival
    - 10.7 PTT Indicator and Remote Power Control
    - 10.8 RF Connections database optimization (recommended)
    - 10.9 VARA HF Callsign Validator
    - 10.10 Winlink White Pages cleanup tools
    - 10.11 VARA log collection
    - 10.12 NetROM RTT collection
    - 10.13 VHF/UHF packet with a sound modem (QtSoundModem)
    - 10.14 Winlink: an RF gateway as the outage route
    - 10.15 VARA HF under Wine (no Windows PC)
    - 10.16 Backing up the station (optional, recommended)
    - 10.17 Mercury HF modem beside VARA (optional)
    - 10.18 Data2G HF modem beside VARA and Mercury (optional)
    - 10.19 BBS mail in a mail app (IMAP, optional)
    - 10.20 Sound modem on AGW: RF APRS and a packet monitor (optional, v1.6.1)
    - 10.21 LinBPQ's AGW port as a packet monitor (optional, v1.6.1)
    - 10.22 Sharing the Modems page read-only (optional, v1.6.1)
    - 10.23 Live status on your own web site (optional, patch 1.6.1-p19)
    - 10.24 Phone alerts with ntfy (optional, patch 1.6.1-p21)
    - 10.25 APRS over VARA HF's KISS port (optional, patch 1.6.1-p24)
    - 10.26 Node commands for visitors: bpq-apps (optional)
    - 10.27 Comparing VARA HF and Data2G: modem-compare (optional, patch 1.6.1-p26)
    - 10.28 VarAC Gateway: N3MEL's BPQ ↔ VarAC VMail Gateway (optional, patch 1.6.1-p35)
    - 10.29 Stalled Mail: undelivered personal and NTS mail (patches 1.6.1-p36, p37)
    - 10.30 White Pages Check (patch 1.6.1-p38)
    - 10.31 Forwarding Check (patch 1.6.1-p42)
    - 10.32 Daily sysop report (patch 1.6.1-p45)
    - 10.33 Bulletin Rejects (patch 1.6.1-p47)
    - 10.34 HF Airtime (patch 1.6.1-p50)
    - 10.35 Partner Link Health (patch 1.6.1-p50)
    - 10.36 Weather page alerts via the server, and script time gaps (patch 1.6.1-p50)
    - 10.37 Network map: today's summary for a web site (patch 1.6.1-p51)
    - 10.38 Live status: messages by medium (patch 1.6.1-p53)
    - 10.39 Live status: uptime, bands, trend, airtime and weather (patch 1.6.1-p54)
    - 10.40 HF path test (patch 1.6.1-p55)
    - 10.41 Admin > Settings (patch 1.6.1-p57)
    - 10.42 Network map picture for a home page (patch 1.6.1-p60)
    - 10.43 Visitors: who visits your web sites (patch 1.6.1-p61)
    - 10.44 APRS mail-waiting notices (patch 1.6.1-p67)
    - 10.45 HF reach on the APRS map (patch 1.6.1-p68)
    - 10.46 More for HF APRS: beacon alerts, gate to HF, HF comment, reports (patch 1.6.1-p69)
11. Security Hardening
12. Troubleshooting
13. Quick Reference

---

## 1. What Is BPQ Dashboard?

BPQ Dashboard is a web-based monitoring and operations suite for amateur radio packet nodes running BPQ32 or LinBPQ. It runs on the same Linux computer as your packet node and gives you a rich browser interface to monitor connections, manage email-style BBS messages, view logs, track RF power, transfer files over packet via YAPP, run VARA HF keyboard sessions, and more — all from any device on your local network.

You access it by opening a web browser and going to your node's IP address. No software to install on the viewing device — it works on any phone, tablet or computer.

| Feature | Description |
|---|---|
| RF Connections | VARA HF sessions, forwarding partners and their queues, forwarded messages (how they travelled, delivered or rejected), propagation, best bands and a station map. The home page |
| Chat Client | Browser window onto your BPQ chat server, through the station's own chat connection |
| VARA HF Terminal | Keyboard-to-keyboard HF sessions over your BPQ VARA port, from the browser |
| Telnet Client | Terminal on your node with a NetROM nodes list, command reference and **YAPP file transfer** |
| Email Client | Webmail-style client for BBS mail: Personal, NTS, bulletins, folders, rules, 📌 keep, address book; everything saved in the database |
| Messages | Is mail moving: messages moved, forwarding queue, partners, bulletins and mail-server security, from the daily logs |
| System Logs | Statistics and a searchable viewer for BPQ's daily logs, plus MHeard and the routing table |
| Traffic Report | Per-station traffic from BPQ's traffic reports (7 days, 4 or 12 weeks) |
| Connect Log | Incoming connects by mode (NET/ROM, VARA, AX.25, Telnet), with a map |
| Rig Status | Frequency, mode, S-meter, PTT, TX power and the scan list, through flrig; on a Yaesu FTdx-3000, the radio's receive / transmit settings and live ALC meters (v1.5.60); optional network power switch |
| RF Power Monitor | Power and SWR history read from the radio through flrig (no separate wattmeter) |
| APRS Map | APRS-IS stations around you, messaging, your BBS's station info and an optional aprs.fi beacon |
| NWS Weather | National Weather Service alerts, nationwide severe weather, and posting alerts to your BBS |
| Maintenance | Copy-ready sysop commands, checks and the forwarding-partners editor |
| Firewall Status | What the internet can reach, IPv4 and IPv6, with fail2ban |
| Log Viewer | Recent lines of, and search through, the dashboard, parser, VARA, BPQ and web-server logs |
| System Audit | Automated check of security, resources, web server, database, services and timers |
| Day/Night Theme | Moon/sun button in the menu |

How to use each page is in the **User Guide** (`USER-GUIDE.md`, and the 📖 Guide PDF in the menu). This manual covers installing, configuring, the optional tools and troubleshooting.

---

## 2. What's New

### In v1.6.3

Everything from patches 1.6.2-p1 to p9. Stations on 1.6.2, patched or not, update with `sudo bash update.sh`; nothing extra to do. New features that change anything are off until switched on.

- **Installing** (§4): built on real installs. Disk and memory checked first; a database whose root has a password is set up through MariaDB's own system user; the tables are counted; a web server showing only its welcome page, or an older dashboard site, is offered to be switched off; the "127.0.0.1 only" question only where it applies, and confirmed; at the end the printed address, the firewall, the BPQ login and the services are checked. `tools/db-setup.sh` and `update.sh` use the same database route.
- **Admin > NET/ROM** (§10.47): every neighbour and destination, how steady each link is, what changed.
- **White Pages** (§10.30): R: line pollution flagged (QTH notes, region names as callsigns, addresses backwards); the White Pages guard (off by default) corrects the safe cases before the nightly WP update.
- **NWS digests** longer than the partners' bulletin limit go out in parts (`nws.auto_post.digest_max_bytes`).

### In v1.6.2

Everything from patches 1.6.1-p1 to p75. Stations on 1.6.1, patched or not, update with `sudo bash update.sh`; nothing extra to do. New features are off, or watch-only, until switched on. The main additions:

- **Station and modems:** APRS over VARA HF's KISS port (§10.25), ARDOP and open-hf-2800 panels on Station → Modems, phone alerts by ntfy (§10.24), live status for your own web site (§10.23, extended in §10.38–10.39), node commands for visitors (§10.26), VARA HF against Data2G report (§10.27).
- **Forwarding tools (Admin menu):** Forwarding Review, Stalled Mail (§10.29), White Pages Check (§10.30), Forwarding Check with segment and TIMES-gap checks (§10.31, §10.36), the daily sysop report (§10.32), Bulletin Rejects (§10.33), HF Airtime (§10.34), Partner Link Health (§10.35), NET/ROM neighbours and destinations (§10.47) and the HF path test to partners whose scripts use NET/ROM first (§10.40).
- **NWS weather posting** (§10.4): regions by call area, extra copies, urgent alerts at once and the rest in twice-daily digests grouped by state, an hourly changes bulletin, tornado bulletins withdrawn once over, and the Weather page fetched by the server.
- **Network map:** `network-api.php?action=today` for a web site's live TPRFN figures (§10.37).
- **Admin → Settings** (§10.41): change about 100 options from the browser; config.php is never written.
- **Add-ons:** N3MEL's VarAC Gateway (§10.28).
- **For your web site** (p60–p62, p65): a picture of the network map, made every 30 minutes (§10.42), and
  **Visitors**, a count of who visits your dashboard, network map and home page, by city and page, without
  keeping anyone's address (§10.43).
- **Connect Watchdog** (p64): a partner paused twice in a row stays paused until it calls you (§10.1).
- **Public Modems page** (p66): visitors can see the VARA HF, Data2G and Mercury modems as well (§10.20).
- **HF APRS** (p63, p67–p72): APRS messages to BBS users when mail is waiting (§10.44); HF reach on the APRS
  map: who you heard on HF and which iGates heard you, with a chart of the hours 30 m works (§10.45, §10.46);
  phone alerts when the HF beacon is not going out or not heard; messages from the internet passed on to
  stations heard only on HF; a beacon comment for HF only (§10.46). Transmit needs an APRS frequency (p63).
- **Fixes** (p70–p73): HF reach saves every station heard; the HF filter shows the HF callsign; the Messages
  page queue refreshes every minute; the installer says why saving the admin password failed.
- **Installing** (p75): the installer's safety checks (an earlier install, an existing database, LinBPQ's
  folder and port, busy ports; §4 Step 4) and `tools/db-setup.sh`.
- **Docs** (p74): plain help for every setting and the full list (§10.41.1); the User Guide's glossary.

Full list: CHANGELOG.md.

### In v1.6.1

Everything from the 1.6.0 patches (p1 to p19). Stations on 1.6.0, patched or not, update with `sudo bash update.sh`; nothing extra to do. The new radio features are off until you switch them on.

- **APRS messaging** (User Guide §8): the inbox keeps messages to your station until you delete them; numbered messages are acknowledged automatically; your sent messages show whether they were received; an optional auto-reply (Station Info); the 🔔 bell beside the clocks lights for new APRS messages and personal BBS mail (sysop browsers only). The map's range is a setting (`'aprs' => ['range_km' => 80]`).
- **APRS map:** Winlink gateways and other objects appear under their own names with their overlay symbol (the W), with a 📧 Winlink filter; Mic-E and compressed positions (Kenwood / Yaesu radios, many trackers) are read; the station is named by its callsign and roles (Node · BBS · Winlink) in **Station Info**, and the beacon has a symbol choice.
- **Sound modem on AGW** (§10.20): the dashboard connects to UZ7HO SoundModem, QtSoundModem or Dire Wolf on this computer or another one on your network. Stations heard on the radio go on the APRS map (green ring, 📻 RF filter), Station → Modems shows a live panel and packet monitor, set up with ⚙ Settings on that panel. Optional transmitting: messages, acks, auto-reply and the beacon on RF, only to stations heard there, at most 8 frames a minute; an optional 🔁 fill-in digipeater (patch 1.6.1-p3, off by default).
- **VARA HF Terminal:** works where rig control is inside the VARA port and where ports share a radio (INTERLOCK); a Modem menu (VARA HF, Data2G, Mercury); attach errors shown; ⟵ Exit and ✕ Cancel. A custom telnet greeting no longer stops the login. `'radio' => ['bpq_mode' => 'USB 2 D']` sets the mode for radios BPQ doesn't know.
- **Modems** moved to the **Station** menu (still behind the admin login, shown only in a sysop's browser); VARA modems on another computer get status panels.
- **Other:** System Logs counts each station's messages received and sent; menus open over the maps; backups include the BBS mail store and the dashboard's logs; `tools/support-report.sh` writes a masked report to email when asking for help (from patch 1.6.1-p28 it also lists file-system errors from the last 7 days, such as an SD card's "Structure needs cleaning", and says plainly when the disk may be failing); `tools/apply-patch.sh` applies small patches between releases.

### In v1.6.0 — general release

- **First general release.** v1.6.0 gathers everything from v1.5.96 to v1.5.102 (below): the system check before installing, BBS Mail selection and fonts, the new menu and logo, Admin → Modems, and the fixes for read messages turning unread. Stations on any 1.5.x update with `sudo bash update.sh` as usual; nothing extra to do.
- The README now opens with an introduction: why BPQ Dashboard was created and what it offers a LinBPQ sysop.

### In v1.5.102

- **System check before installing** (`tools/system-check.sh`): the installer first identifies the OS and release (Debian, Ubuntu, Raspberry Pi OS, Linux Mint / LMDE and other systems built on them) and checks that the PHP, Python and MariaDB it would install are new enough. It stops, having changed nothing, on Debian 11 / Ubuntu 20.04 and older, or with less than 500 MB of free disk. It notes ARM computers (VARA needs an x86 PC), low memory and interim releases. It offers to install waiting updates and to turn on automatic security updates. update.sh runs the same check (reports only), and Install Check shows the result under *This Computer*. See *Supported systems* in §3.

### In v1.5.101

- **BBS Mail:** tick boxes for selecting messages (and one to select all), a toolbar **Delete** for everything selected, and Delete / Mark read / Mark unread / Star buttons when several are selected — easy on a tablet. **≡ → Settings** gains a message font and size (also used in Write) and a page text size; each browser keeps its own.

### In v1.5.100

- **New menu and logo:** the meter logo (also the browser-tab icon) with your node callsign under it, and the pages grouped into Station, Mail, On air, Radio and Weather, plus Guide and an Admin panel. On a phone the groups open as a list.
- **TPRFN affiliation:** install.sh asks *Is this station affiliated with TPRFN?*; with yes the menu shows "K1AJD-4 · affiliated with TPRFN". It is config.php `station` → `'network' => 'TPRFN'` (`''` = node only). update.sh asks once on a station whose config.php doesn't have the setting yet, backs config.php up and adds it.

### In v1.5.99

- **Admin → Modems:** sound modems that run without a window (QtSoundModem with `nogui`, Dire Wolf) now get a status panel per LinBPQ KISS port: the program running, whether LinBPQ is connected, the last station heard and everyone heard today.

### In v1.5.98

- **Admin → Modems' relay only runs while it's needed:** systemd now listens on 127.0.0.1:8769 (`bpq-modem-relay.socket`) and starts `bpq-modem-relay` when the page first asks; the relay stops by itself after 10 minutes with nobody watching. On a station without Mercury or Data2G, or where nobody opens the page, it never runs. update.sh switches a 1.5.97 station over.

### In v1.5.97

- **Admin → Modems** (new): each modem's own display without opening the station's desktop, watch-only. VARA HF, flrig and other modem windows as a picture of the window every 1.5 seconds; Mercury's spectrum and waterfall with S/N, bitrate and direction; Data2G's waterfall, constellation, link, PTT / BUSY and the bursts heard. Nothing on the page can change a modem: the pictures come from a read-only helper (`/usr/local/sbin/bpq-dashboard-modem-view`, two new sudo rules, see §11), and Mercury and Data2G come through a new watch-only relay service, `bpq-modem-relay` (127.0.0.1:8769), that passes no command to them. update.sh installs both, and `x11-utils` / `x11-apps` where a desktop runs.

### In v1.5.96

- **BBS Mail and Email Client:** the To field also suggests stations from LinBPQ's White Pages (marked WP) with their home BBS, and says so when nothing matches instead of the list vanishing (BBS Mail's suggestions also no longer disappear after a click). **Drafts** (classic Email page): Compose saves what you type (a few seconds after you stop, and when you close it), with Save draft, Discard and a 📝 Drafts list; drafts are kept on the server, so any device sees them.
- **RF Connections → Bands:** **HF Channel Quality** has a row per modem: Data2G (its own rate, S/N, modes) and Mercury (Effective rate, connect modes) beside VARA, with smaller cards. The Forwarded messages tab count no longer drops to 0.
- **Node Debug:** restarts caused by a backup or other scheduled job say **Backup: name** / **Job: name**; a restart typed in a root shell says **Root login** with where the session came from. "RigControl Opening for RTS PTT" is explained as a harmless start-up note.
- **Connect Watchdog:** "Port Suspended" (our own port held) no longer counts against a partner.

### In v1.5.95

- **Admin → Node Debug**: LinBPQ's node debug log (`NodeDebuglog_YYMMDD.log`) read and explained, laid out like RF Connections: LinBPQ starts, neighbour links (drops while running told apart from LinBPQ's own restarts), internet and Winlink server outages, Winlink channel reports accepted, **why each restart happened** (Connect Watchdog, by a user, a reboot, a crash, or unknown with help to track it down), a list of problems with what each means and what to do, and a live view of today's log with VARA's routine chatter hidden.

### In v1.5.94

- **Admin → LinBPQ Status** (requested by Glenn, N3MEL): whether LinBPQ is running and how (systemd service or screen session), its starts, stops, crashes (segfaults from the kernel log, systemd and core dumps) and automatic restarts over 30 days, and a live console view refreshed every 5 seconds: the service's journal, or the screen window as `screen -r bpq` shows it. Read-only, behind the admin login; a new read-only helper with two sudo lines, installed by the update (§11).

### In v1.5.93

- **NTS report no longer calls old forwarded messages unsent.** It used to know a message was forwarded only from the BBS log, so anything forwarded before the oldest log kept showed "Not Yet Forwarded". The dashboard now records BPQ's own status letters (TF, TD, TY…) and the report uses them; a message older than the logs with no status shows "Older than logs".
- **System Audit spots a radio USB drop.** If the radio's USB sound card or serial port drops off and comes back, programs already running keep the dead device. New warnings: flrig still on the old serial port (scanning stops), Data2G running with its command port closed, and Data2G, Mercury, QtSoundModem or VARA HF started before the USB came back, each with its restart.

### In v1.5.92

- **Winlink calls reported accurately on VARA and VHF too.** As for Data2G in v1.5.91: a call is labelled **WL2K** only when LinBPQ's gateway log confirms it, and its frequency is the one the radio transmitted on (rig history), not one taken from another call. VHF rows show the port's frequency from its WL2KREPORT line. One-time fixes for stored rows: User Guide §25.

### In v1.5.91

- **Data2G Winlink calls:** Winlink users who call your gateway call on Data2G show as **WL2K** in Recent connections, with the frequency, instead of an unknown band. The frequency comes from the radio's dial frequency while transmitting (rig history). One command fixes the rows already stored (§10.18).

### In v1.5.90

- **Connect Watchdog settings** in **⚙ Dashboard Settings → Watchdog**: pause length, failed attempts before a pause, never-pause list and BBS messages, without editing `config.php` (§10.1). With hourly forwarding a 2–3 hour pause is enough.
- **Smaller BBS log:** the message-text job lists only the newest 25 messages each run, and more only when needed, instead of 100 every 5 minutes (§9, *Keeping the BBS log small*).

### In v1.5.89

- **BBS Mail → Write:** To suggestions put callsigns that start with what you type first, no longer match single letters in the routing part of addresses, and show your most used contacts when the box is empty.

### In v1.5.88

- **System Logs redesigned** to match RF Connections and the other pages: status strip, headline cards, the heard list as a table with watched stations first, an Errors card, tabs for the live log, NetRom nodes, most active and internet stations, and a panel for any callsign (*User Guide* §14).

### In v1.5.87

- **Messages loads quickly:** the server now sends only the log lines the page needs (new `mail-log-api.php`), and the forwarding queue fills in after the page appears.

### In v1.5.86

- **Messages, Traffic and Connects redesigned** to match RF Connections: status strip, four headline cards with clickable chips, a partner or station table with status dots and day blocks, tabs, and a detail panel for any call. Messages now counts only messages that really moved (duplicates apart), shows the forwarding queue and flags partners whose mail is stuck; Traffic counts NTS too; Connects finds first-time callers (*User Guide* §11, §13, §15).

### In v1.5.85

- **Station report for every modem:** RF Connections → Station report has a Modem choice (All modems, VARA HF, Mercury, Data2G, VHF packet). With All modems the PDF adds a By Modem table and a Modem column. It covered VARA only before (*User Guide*, RF Connections).

### In v1.5.84

- **BBS mail store on Dovecot 2.4** (Debian 13, Ubuntu 25.04 and later): `tools/bbs-mail-setup.sh` writes Dovecot 2.4's settings format there (2.4 refuses the older one with errors such as "passdb { } is missing section name"). Debian 12 (Dovecot 2.3) is unchanged. If the setup failed on 2.4 before, update and run it again: it replaces its old settings file. Don't edit that file by hand (§10.19).

### In v1.5.83

- The forwarding schedule check reads only linmail.cfg's forwarding partners (it listed the Housekeeping, UIPORT and BBSUsers sections too).

### In v1.5.82

- **Forwarding schedule gaps:** System Audit warns when an enabled partner's ConnectScript `TIMES` bands leave hours uncovered (as N3MEL's 1100-1259Z did), and `sudo php <web root>/scripts/fwd-times.php` lists every partner's bands and gaps. Maintenance → *Forwarding schedule gaps*. If the web server can't read `linmail.cfg`, System Audit says so; don't loosen its permissions.
- **Mercury and Data2G forwards labelled by modem:** RF Connections' Forwarded Messages show 📡 Mercury / 📡 Data2G instead of VARA, and the filter can pick each modem. A VARA-driver port whose `ADDR` port is Mercury's (`mercury.tnc_port` or `mercury.ini`) or Data2G's (`data2g.tnc_port` or the unit's `--command-port`) TNC port is that modem; incoming messages are matched to the modems' call logs. The VARA parser's next run re-tags a year of messages once (`cache/.media-modems-1.5.82`).

### In v1.5.81

- **Connect Watchdog: fewer LinBPQ restarts, never during a radio session.** Resumes wait up to `watchdog.batch_mins` (default 90) to share a restart, and pauses ending soon come along with one; any open BBS session (not only watched partners) or a Mercury or Data2G call in progress puts a restart off. Partner tiles show ⏸ *Resuming with the next restart* (§10.1).

### In v1.5.80

- **No phantom Mercury card.** On a station without Mercury, anything listening on port 8400 (Data2G's web monitor uses it by default) made RF Connections show a Mercury card stuck at *TNC not attached*, with matching System Audit findings. Auto-detect now needs Mercury's port to be known (config.php `mercury.tnc_port` or `mercury.ini`) or a `mercury` process running (§10.17).

### In v1.5.79

- **Pages are re-checked on each visit**, so a browser shows the new version straight after an update (scripts and styles keep their caching; they're loaded as `name.js?v=<version>`). New installs get it. **Existing nginx stations add two lines to their site file by hand** (update.sh never edits it; System Audit warns until it's done):
  1. Above the first `server {` block:
     ```nginx
     map $sent_http_content_type $bpq_page_cache {
         ~^text/html  "no-cache";
         default      "";
     }
     ```
  2. In each `server {` block, next to the other `add_header` lines (or under `root` if there are none):
     ```nginx
     add_header Cache-Control $bpq_page_cache always;
     ```
  3. `sudo nginx -t && sudo systemctl reload nginx`. Check: `curl -sI http://localhost/ | grep -i cache-control` shows `no-cache`.

  Until then, BBS Mail and the Email Client reload themselves once when they find the dashboard was updated since the browser stored them.
- **BBS Mail:** *Forwarded to* line in the message view (from LinBPQ's BBS log by BID); iPad and phone layout fixes (toolbar fits; NTS Report and Forms also in ≡); touch-and-hold for menus.
- **System Audit:** *Pages are re-checked on each visit* check.

### In v1.5.78

- **BBS Mail Drafts:** Write saves itself to the mail store's Drafts folder (made when first needed) every 20 seconds while it changes, when the page is hidden and when its tab is closed; open a draft to carry on; sent or discarded drafts are removed. New actions `msDraftSave` / `msDraftDelete` (IMAP APPEND).
- **Plain characters check** before sending in BBS Mail (curly quotes, dashes, accents, emoji and the like), with one-click replacement.
- **BBS Mail → ≡ → Tools:** Forwarding Activity, BBSes Seen, Statistics and Killed on the BBS, moved from the older Email Client and read from the server (new `message-storage.php` actions `bbsSeen`, `mailStats`, `killList`).
- Menus: a submenu with no room on the right opens to the left, and opens on a tap (touch screens).

### In v1.5.77

- **Winlink mail in the dashboard.** LinBPQ's BBS collects Winlink mail itself for every user with *Poll RMS* (and a *CMS Pass*) each time it forwards to RMS; the dashboard now handles that mail properly. Internet senders (`RMS:user@domain`) keep their address in BBS Mail and Thunderbird (shown as `user@domain (Winlink)`; new mail-store headers `X-BBS-From`, `X-BBS-To`, `X-BBS-Via`), are marked **Winlink** in both mail pages, and Reply goes back through Winlink: `bbs-messages.php` now accepts `rms:user@domain` (case kept). Mail copied before 1.5.77 keeps its old sender line.
- **Other accounts in BBS Mail** (≡ → Settings): other BBS users, such as a club or tactical call, whose mail is copied into its own folder (Inbox ▸ CALL). Kept in `bpq_mail_prefs` (`accounts`); also `config.php` `'bbs_mail' => ['accounts' => ['TPRFN']]`. Mail already skipped for them is copied on the next run.
- **Maintenance → Winlink mail:** what the dashboard has seen per account, how to set *Poll RMS* / *CMS Pass*, and a check command (new `message-storage.php?action=winlinkStatus`).
- **The Connect Watchdog never pauses RMS** (the Winlink CMS), whatever `watchdog.exclude` says.

### In v1.5.76

- **No more double posts after a dropped connection.** Every message from the Email Client and BBS Mail now carries a one-time id. If the connection drops before the server answers (an iPad that locks its screen or switches apps: Safari's *Load failed*, or a Wi-Fi drop), the page asks the server whether the message went instead of showing an error: *Sent*, *still sending*, or, if the first try never arrived, it sends it then. Pressing Send again for the same message can't post a second copy. `bbs-messages.php` keeps a small record per id in `data/sends/` (the outcome and a hash, not the text; 7 days). New shared script `bpq-send-once.js`.
- **The installer and `update.sh` offer to set up BBS Mail** (the mail store) where it isn't set up: default No, a No is remembered, never in an unattended run (§10.19, §4 Step 5, *Updating*).

### In v1.5.75

- **BBS Mail is the Email page** wherever the mail store is set up: `/bbs-messages.html` switches to `/admin/bbs-mail.html` every time (the *Classic view* button, the old `?classic=1` address and the remembered choice are gone), and the old page's mail-store folders (`bbs-mail-store.js`) are retired. Stations **without** the mail store keep the older Email Client, now with a note on how to set the mail store up (§10.19).
- **Quick Check-In in BBS Mail** (toolbar ✅ Check-In, or ≡): the same check-in form, opening a Write tab. Its saved details are kept on the station (`bpq_mail_prefs`, name `checkin`; new actions `msCheckInGet` / `msCheckInSave` in `message-storage.php`) for every browser, brought over once from the older client's copy.
- **RF Connections' Classic view is retired**; update.sh removes `bpq-rf-connections-classic.html`.

### In v1.5.74

- **BBS Mail → Write: NTS traffic (ST)** next to Personal (SP) and Bulletin (SB); `bbs-messages.php` now accepts type T and sends `ST <address>` (e.g. `30301@NTSGA`).
- **Retention policy for the mail store**, like Thunderbird's: a default for bulletin groups (≡ → Settings; starts at `bbs_mail.bulletin_days`, 90), per-folder overrides (right-click a folder → Properties…), *always keep starred*, run daily by `bbs-mail-sync.py` and on demand. update.sh adds `bpq_mail_prefs`. Mail-store copies only; nothing on the BBS (User Guide §9).

### In v1.5.73

- **BBS Mail → Message Filters** (≡ menu), like Thunderbird's: conditions on From, To, Subject, Body, Type or Bulletin group; actions move to a folder, mark read, star, stop. They run on new mail as `bbs-mail-sync.py` copies it into the mail store (so it lands straight in its folder, for Thunderbird too) and on demand (Run Now / Run All, right-click a folder → Run Filters on Folder, right-click a message → Create Filter From Message). update.sh adds the table `bpq_mail_filters`.
- **Mark read in bulk:** right-click Bulletins → Mark All Bulletins Read, Inbox → Mark Inbox and Its Folders Read, and ≡ → Mark All Read ▸ (Inbox, Inbox and its folders, All Bulletins, Inbox and all Bulletins) (User Guide §9).

### In v1.5.72

- **BBS Mail → 📇 Address Book**, laid out like Thunderbird's: Personal Address Book with mailing lists, Collected Addresses (filled as you write), Starred; contact cards with initials, details (BBS address, email, phone, grid, location, QRZ.com link, notes, lists, recent messages), editing, right-click menus, drag contacts onto lists, import (the older Email Client's address book, everyone who has written to you, vCard or CSV — Thunderbird's exports work) and export (vCard, CSV). Stored in the new `bpq_contacts` table (update.sh adds it), shared by every browser.
- **Write** suggests contacts and lists as you type and sends to several recipients (one BBS message each); names show next to callsigns in the list and message pane; click the sender to add or edit them.
- **Print** and **Save As Text** for messages, a **Settings** dialog (check interval, desktop notifications for new Inbox mail, message font, names, signature) and the unread count in the browser tab (User Guide §9, §25, §28).

### In v1.5.71

- **BBS Mail** (`/admin/bbs-mail.html`): the Email page laid out like Thunderbird (Classic layout) on top of the mail store — folder pane, sortable and resizable columns with stars and read dots, message pane, tabs for messages and for writing, Quick Filter, search across folders, right-click menus, drag and drop onto folders, Thunderbird's keyboard shortcuts. Write / Reply / Forward send over the BBS. Where the mail store is set up, **Email** in the menu opens it; *Classic view* goes back to the older Email Client (`/bbs-messages.html?classic=1`) for its rules, address book and check-in tools (User Guide §9, §28, §29). It lives under `/admin/`, so the web server's admin login covers it with no site-file change.

### In v1.5.70

- **Email Client → 📬 Mail store: Trash kills on the BBS.** Messages that leave the mail store's Trash — *Empty Trash* (right-click Trash, or ⋯), *Delete for good* in Trash, emptying Trash in Thunderbird, or the 30-day clean-up — are killed on the BBS within about 5 minutes. `message-bodies.timer` does it in its next BBS session, first reading the number (`R <n>`) and killing (`K <n>`) only if it still holds the same message. update.sh adds the table `bpq_bbs_kills` (what is waiting and what was done). Honours `features.bbs_write`.
- **Your own mail store folders:** right-click Inbox → *New folder in Inbox…*; right-click your folders to make folders inside, rename or delete them (their messages go to Trash). **Move to…** in the selection bar and the reader. The same folders show in Thunderbird.

### In v1.5.69

- **Email Client → 📬 Mail store: select several messages** (checkboxes, Select all, Ctrl- and Shift-click) and mark them read or unread or move them to Trash; in Trash, delete them for good. The BBS copies are not touched (User Guide §9). Nothing to do after updating.

### In v1.5.68

- **Email Client → 📬 Mail store** (where the BBS mail store of 1.5.67 is set up): the mail store's folders in the Email Client's folder pane — Inbox, Sent, Bulletins ▸ groups with unread counts, folders made in a mail app, Trash — read live, with Reply / Forward over the BBS, Unread and Trash. Your own folders, rules and 📌 keep are unchanged (User Guide §9).
- **Read marks shared both ways** between the Email Client and mail apps, every 2 minutes (`bbs-mail-sync.py`; update.sh adds three columns to `bpq_mail_sync`). Marking a message *Unread* in the Email Client now also reaches the database.
- **Setup script fixes** from the first install on a real station: Dovecot's POP3 kept off port 110 (LinBPQ's own POP3) when `dovecot-pop3d` is installed, an older `protocols =` line elsewhere in Dovecot's settings commented out, a false "Dovecot already has settings" stop (`20-pop3.conf`), and port 993 opened to the station's own network on iptables firewalls with a closed INPUT policy (as it already was with ufw).
- **After updating, run the setup once more** (`sudo bash <web root>/tools/bbs-mail-setup.sh`): it keeps your mail password and creates the Email Client's own login to the mail store (a Dovecot master login that works from the station itself only, kept in `/etc/bpq-dashboard/bbs-mail.php`, readable by the web server). Until then the Mail store section stays hidden.

### In v1.5.67

- **BBS mail in any mail app (optional):** `sudo bash tools/bbs-mail-setup.sh` sets up a small IMAP mail store (Dovecot) on the station with a copy of the BBS mail: **INBOX** (personal and NTS mail to your callsign or SYSOP), **Sent** (from your callsign) and **Bulletins/<group>** (every bulletin, kept 90 days). Read it in Thunderbird or a phone's mail app over encrypted IMAP (port 993), from your own network. New mail is copied every 2 minutes by `bbs-mail-sync.timer` from the text the dashboard already saves. It's a read-only copy: nothing goes back to the BBS, there's no outgoing mail and nothing on port 25. The mail login is the callsign in lower case with its own password, typed at the terminal; the computer's own accounts can't log in (§10.19).
- update.sh adds the `bpq_mail_sync` table (which BBS messages have been copied). Nothing else changes unless you run the setup script.

### In v1.5.66

- **Rig Status → Radio settings only appears where it works:** when flrig reports a Yaesu FTdx-3000. Other radios, or a station without flrig, no longer see the card at all. To hide it on an FTdx-3000 station too, set `'settings_panel' => false` in the `radio` section of `config.php`.

### In v1.5.65

- **Fixes found testing a clean install and updates from older releases:** on a station without Data2G, the Data2G card no longer appears (VARA's port 8300 was taken for Data2G's), and the installer's last check no longer warns that `api/config.php` answered 403 (that page is meant to be refused; the check now asks `station-info.php`). Install Check does the same.

### In v1.5.64

- **Bitrates you can compare.** The modems' own rate figures measure different things: VARA's "Max bps" is the fastest speed level it reached (the mode's rate, not data delivered), Data2G's is the data it delivered over its best minute, and Mercury logs none. RF Connections now shows that figure as **Modem rate**, with what it is on hover, plus an **Effective** column worked out the same way for every modem: bytes both ways × 8 over the seconds connected. VARA's own statistics (Bands and channel quality, path scores, the propagation report) no longer take in Data2G's figure.
- **Modem performance** adds the median effective throughput per modem (all good sessions, and message sessions of 500 bytes or more) and a **head-to-head** table: the same station on the same band with more than one modem.
- The database gains `rf_connections.link_sec`, the time the link was up for Mercury and Data2G calls, so Effective doesn't count the connect tries (update.sh adds it). For calls already stored, run once after updating (it only fills that column):
  ```
  sudo -u www-data python3 /var/www/bpq-dashboard/scripts/parse-data2g-log.py --backfill-link
  sudo -u www-data python3 /var/www/bpq-dashboard/scripts/parse-mercury-log.py --backfill-link
  ```
  (only for the modems you run; use your web root and the user the parsers run as). Calls older than the logs on disk keep the whole call time, so they read a little low.

### In v1.5.63

- **RF Connections → Modem performance:** a report on VARA HF, Mercury and Data2G over 7, 14 or 30 days: success rate, how calls ended, S/N, success by band, a timeline of every connection against the planetary K index, a day-by-day table with NOAA's A index (planetary and Fredericksburg) and the highest Kp, and findings worked out from the numbers. It uses the dashboard's own connection records and the NOAA data the Geomagnetic history tab already fetches; nothing to set up (User Guide §12).

### In v1.5.62

- **RF Connections → Packet Live NetRom/Node Map:** a new tab after VHF paths showing the UK Packet Radio Network's live node and NetRom map (nodes.ukpacketradio.network), loaded only when the tab is opened, with an *Open in a new tab* link.

### In v1.5.61

- **RF Connections:** a Data2G or Mercury call that passed traffic but lost the link before the sign-off now shows an amber **⚠ traffic passed, link lost before sign-off** instead of a green ✓ with "nothing heard from the other station". It still counts as a success. Check the BBS for a message to that station still waiting: LinBPQ may offer it again on the next connection.

### In v1.5.60

- **Rig Status → 🎛️ Radio settings** (Yaesu FTdx-3000 through flrig): live ALC / PO / SWR / COMP meters; width, narrow, IF shift, roofing filter, IPO / AMP, attenuator, AGC, noise blanker, noise reduction, auto and manual notch, read and changed from the page, with a ✓ / ⚠ hint for data use on each. Changes need the page's 🔒 unlock (BBS password), are refused while the radio is transmitting, has transmitted in the last 45 s, or Mercury / Data2G is in a session, and are logged (Log Viewer → *Radio settings changes*). The radio's data menu (EX 067–079, 103, 104) can't be read through flrig, so the card lists those items to check on the front panel. Other radios: the card says it's for the FTdx-3000 only. Nothing to set up (User Guide §16).

### In v1.5.59

- **Station Map with Mercury / Data2G in the headline numbers:** with `config.php` `mercury.in_headlines` / `data2g.in_headlines` set to true, their calls were drawn as VARA (green) lines. The green lines are now always VARA's, and Mercury (teal) and Data2G (orange) keep their own lines either way.
- Data2G and Mercury calls that failed because the other station was **busy** count under **Channel busy** in the Failed Connections card (they showed under *Other*).

### In v1.5.58

- **Audio Map fixes from the first run on K1AJD's station:** VARA under Wine now joins its LinBPQ port (its connection is held by `wineserver`, and VARA stops listening once LinBPQ has connected); firewall rules written as port ranges (`multiport dports 8400:8403`) are recognised; a program listening on `::` is checked against the IPv6 firewall too; notes are grouped per program; dmix/dsnoop shared memory found on `ipc_key` + 1 / + 2 (so "×3 programs" shows for both directions); the radio says it is keyed by LinBPQ when it is; mixer levels are read even though the web server runs with a private `/dev`; each user's `~/.asoundrc` is read as well. update.sh replaces the helper.

### In v1.5.57

- **Admin → Audio Map**: a picture of how each LinBPQ radio port reaches its radio, read from the running system: LinBPQ port → modem program (VARA, Mercury, Data2G, QtSoundModem, Direwolf …) → the ALSA device it uses (shared dmix/dsnoop, or the card directly) → sound card (with mixer levels) → radio (keyed by LinBPQ through flrig/Hamlib, or by the modem). Notes point out a modem port open to the network, a LinBPQ port with no modem, a card one program has to itself. Names for the radios: config.php `audio_map.cards` (User Guide §23, *Audio Map*).
  - It uses a new **read-only helper**, `/usr/local/sbin/bpq-dashboard-audio-map` (from `tools/audio-map-helper`), and one more line in `www-data-tools.sudoers`. update.sh adds both where the admin pages' sudo rules are installed; otherwise the page shows what it can and says what's missing (§11).
- **Data2G on RF Connections:** the mode column shows the data waveform a call used (`qpsk-r1/3`), not the robust mode of its control bursts; calls Data2G ends with **LINK_LOST** say "nothing heard from the other station".
- §10.18: the Data2G monitor's Settings tab may show the sound card empty although the service's shared device is in use; nothing needs choosing there. Transmit level and keying delay found on K1AJD's FTdx-3000: `--output-volume -16`, `--ptt-on-delay-ms 300`.

### In v1.5.56

- **Data2G HF modem on RF Connections**, the same way as Mercury (§10.18). For stations running Data2G as a LinBPQ port:
  - a **Data2G HF** card in Modems (on air / in session / LinBPQ not attached / no audio / not running, last session, calls in 24 h, last S/N heard, last transmit, listening, monitor page, recent activity) and a **Data2G** pill in the status strip;
  - every Data2G call as a row (orange **Data2G** chip) in Recent connections, the partners' *Last good* and 7-day blocks, the 7-day history, the hourly chart and the Station Map (orange dash-dot line). Unlike Mercury's, Data2G rows have an **S/N** and a **bitrate**. A caller turned away (we were scanning, or VARA/Mercury had the radio) shows as *turned away*, one row per run of tries. Not in the headline numbers unless `data2g.in_headlines` is true;
  - a new parser, `scripts/parse-data2g-log.py`, which the VARA parser runs every 5 minutes (no cron line). update.sh adds `data2g` to the database's modem list and widens the link-mode column;
  - **Data2G's own monitor page on the station desktop** (optional): `sudo bash tools/data2g-monitor.sh` builds Data2G's web front end, asks for a page password, switches the service to it (port 8520, this machine only) and puts a *Data2G Monitor* launcher on the desktop;
  - System Audit (running, LinBPQ attached, TNC and monitor page kept local, calls read), Maintenance → *Data2G HF modem*, Log Viewer → *Data2G HF* and the Firewall page's port labels.

### In v1.5.55

- **Mercury sessions that LinBPQ ends were recorded as failed.** When LinBPQ hangs up (DISCONNECT, then ABORT once nothing is left), Mercury writes "Disconnected" *before* the line with the byte counts. The reader closed the call too early and saved it as "nothing received". K7EK's first message to you over Mercury (2026-11-15 17:47Z, 558 bytes in) was one of these. Fixed; re-read with `parse-mercury-log.py --reset`.

### In v1.5.54

- **Exact frequencies on RF Connections.** Frequencies were stored to the whole kHz, so a call on 7.1013 MHz showed as 7.1010 and an incoming call heard on 7.1024 as 7.1020. They now keep tenths of a kHz. update.sh changes the database column. Older rows keep their rounded value until re-read; for Mercury: `sudo -u www-data python3 /var/www/<dashboard>/scripts/parse-mercury-log.py --reset`.

### In v1.5.53

- **Station Map shows Mercury and VHF too:** a teal dashed line for Mercury HF calls and an indigo dotted line for VHF packet calls, with their own popups (calls, connected, bands, last call). Stations reached only by those modems get a teal or indigo dot.

### In v1.5.52

- **RF Connections → Map is centred on your station.** Before, it centred on the middle of all mapped stations, which could put your own station near the edge or off the screen when partners are far away.

### In v1.5.51

- **VHF packet connections in Recent connections** (RF Connections), with an indigo **VHF** chip and a *VHF packet* choice in the Modem menu. They come from the BBS log (your BBS's connects out over VHF, such as the Winlink fallback, and calls into the BBS), from LinBPQ's connect log (calls into the node, counted only when the station was heard on the VHF port, so internet AXIP links are left out), and from the scheduled test connects. A new parser, `scripts/parse-vhf-connections.py`, runs with the System Logs parser every 5 minutes; update.sh adds the database value. Not in the headline numbers.

### In v1.5.50

- **VHF path history** on RF Connections (new **VHF paths** tab): for each watched station, an hour-by-hour grid of when it was heard (kept 90 days), a propagation record built from what you already hear.
- **Scheduled test connects** (optional, transmits): set **Test connect** every N hours for a watched station on Admin → Maintenance → Watched stations. `scripts/link-probe.py` connects, records whether it answered and how long it took, and hangs up. Results show as ✓ / ✗ in the same grid (§10.14). update.sh adds the two tables; no cron line to add.

### In v1.5.49

- **Mercury's own monitor on the station desktop** (optional): `tools/mercury-monitor.sh` switches on Mercury's built-in waterfall and status page on port 8403, kept off the network by the firewall, and puts a *Mercury Monitor* launcher on the desktop (§10.17). System Audit and the Firewall page know about the port.

### In v1.5.48

- **RF Connections:** the **Modems** card runs full width under the forwarding partners, with VARA HF, Mercury HF and VHF packet side by side. The partners table uses the full width above it.

### In v1.5.47

- **Forwarding partners count good Mercury sessions** in *Last good* (marked "· Mercury"). Before, a partner reached only over Mercury, such as K7EK at K1AJD, would turn amber after a day as "no contact".

### In v1.5.46

- **Mercury calls on RF Connections.** For stations running the Mercury HF modem (§10.17), every Mercury call (answered, not completed, no answer, cut off) is now a row beside the VARA sessions:
  - **Recent connections** has a **Modem** column and a Modem filter. Mercury rows show the frequency, bytes each way and, in plain words, how the call ended ("ended normally", "the other station hung up", "no answer").
  - The partners' **7-day blocks**, the **7-day history** panel and the **hourly activity chart** include them.
  - The **headline numbers** (success rate, failures, S/N, stations) stay VARA's; `mercury.in_headlines = true` in `config.php` adds Mercury.
  - A new parser, `scripts/parse-mercury-log.py`, runs with the VARA parser every 5 minutes; update.sh adds the database columns. Nothing to set up.
- **Recent connections lists the newest first** again on the database path (it listed the oldest first).
- System Audit checks that Mercury calls are being read; Maintenance → *Log parsers* has the Mercury commands.

### In v1.5.45

- **Connect Watchdog BBS notices are sent again.** It now logs in to the BBS the same way as the rest of the dashboard, so a node greeting that doesn't end in `}` no longer stops it. A new `--test-notice` option sends one test message (§12, *Forwarding to one partner stopped*).

### In v1.5.44

- **RF Connections has a new layout:**
  - a status strip at the top (VARA, Mercury, VHF, watchdog, Kp, last message);
  - four headline numbers, with failures as clickable chips;
  - forwarding partners as rows sorted by what needs attention, each with a 7-day strip;
  - modems and conditions in a side column;
  - one activity chart;
  - tabs for recent connections, forwarded messages, the propagation report, the map, bands and channel quality, and geomagnetic history;
  - the 7-day station history as a side panel, opened by clicking any callsign;
  - light and dark themes.

  Nothing to set up. The previous page stayed as **Classic view** (`bpq-rf-connections-classic.html`) until v1.5.75, when it was retired.

### In v1.5.43

- **Mercury HF Status card on RF Connections:** for stations running the open-source **Mercury** HF modem as a LinBPQ port beside VARA. It shows whether Mercury runs and LinBPQ is attached, the current or last session, the S/N of the last decoded frame, the last transmit, sound-card trouble and recent activity, all read from Mercury's log. It appears by itself when Mercury is installed. System Audit checks Mercury and that its TNC ports are kept local; Maintenance, Log Viewer and the Firewall page know it. New §10.17: setting Mercury up beside VARA on one radio.

### In v1.5.42

- **Nightly backups for any station (optional, recommended):** new `scripts/bpq-backup-setup.sh` sets up an encrypted nightly backup of LinBPQ, the databases, the dashboard and the system settings to a drive you choose, reported on Maintenance → Backups. The installer offers it as its last step; `update.sh` reminds you while no backup is set up. Never formats a drive. §10.16 rewritten (preparing a drive, restoring).

### In v1.5.41

- **System Logs loads much faster:** the cards come straight from the database first, and the Live Log Viewer gets only the newest lines from the server instead of downloading whole daily BBS logs.

### In v1.5.40

- **Smaller BBS logs:** the message-text job (`message-bodies.timer`) lists bulletins with `LL 100` instead of the full `LB` list on most runs, with a full list once a day. On K1AJD this cuts the BBS log from 40–50 MB a day to a few MB (§ *Message text*).

### In v1.5.39

- **RF Connections:** 7 / 30 / 90 Days open much faster. The page now asks the server for just the BBS-log lines it uses instead of downloading every day's whole log (on a busy hub, 1.3 GB for 30 days).

### In v1.5.38

- **Connect Watchdog:** a paused partner that connects to you is enabled again within 5 minutes instead of waiting out the 6 hours. Only attempts that really went on the air and got no answer count as failures; long good sessions are no longer lost; the BBS messages log in like the live MHeard poll (§10.1).

### In v1.5.37

- **Connect Watchdog:** a forwarding attempt that failed only because your own VARA port was busy (*Error - Port in use*) no longer counts as the partner not answering, and the partner's own calls to you (logged as `KK4DIV-1`) now count as good sessions (§10.1).

### In v1.5.36

- **Connect Watchdog** now appears in System Audit (running, paused partners, partners it can't match), the Log Viewer descriptions and Maintenance's *Key paths*, and in the User Guide (§24 forwarding tools, §25 settings, §26 its messages). New troubleshooting entry §12 *Forwarding to one partner stopped*.

### In v1.5.35

- **§10.1 Connect Watchdog rewritten:** it watches the RF Forwarding Partners, pauses a partner for 6 hours after 2 failed forwarding attempts in a row (settings in `config.php` `watchdog`), shows pauses on RF Connections' partner rows and on Maintenance, and shares a lock on `linmail.cfg` with the propagation scheduler and storm monitor.

### In v1.5.34

- **Admin → Maintenance → Backups** and a **System Audit** check show the station's last backup, as reported by your backup script in a small status file. New **§10.16** on backing up a packet station (what to include, restic, testing a restore) and the status file's format.

### In v1.5.33

- **Email Client:** marking messages read now always clears the folder's red unread number (database-only copies were left unread before); the Bulletins view also shows each group's database-only bulletins.

### In v1.5.32

- **Email Client → ⚙ Properties:** one menu at the top of the page with every Email Client option (mail, view, folders, contacts, settings, help). Messages now sort newest first by their date, so a new message no longer lands at the bottom of a 📌 folder.

### In v1.5.31

- **Email Client:** messages killed on the BBS (copies kept in 📌 folders) are hidden unless Preferences → *Show messages killed on the BBS* is ticked; the list says how many are hidden. Fixed "undefined" in place of the message type on some saved messages.

### In v1.5.30

- **RF Connections → Failures:** a call nobody answered (VARA's 15 tries with no "Connected to") now counts as **Timeout (no prop)** instead of **No Data**; No Data is left for a link that came up and carried nothing. Earlier sessions are moved by the update. VARA's "Disconnected (Timeout)" line is now read too (such sessions used to stay open until the next one).

### In v1.5.29

- **RF Connections → VHF Connections Status lists the stations heard** on each sound-modem port in the page's reporting period (Today = 00:00Z to now, or 7 / 30 / 90 days), with their UTC times. It follows the Today / 7 / 30 / 90 Days buttons. Each station appears once, at the last time BPQ heard it.

### In v1.5.28

- **RF Connections → VHF Connections Status:** the sound-modem status (on air / LinBPQ not connected / modem not running, last heard, watched stations) is now a card beside RF Connections Status instead of a badge in the status box.
- **§10.15 (VARA HF under Wine) after a real reboot test:** a corrected start-up script (it doesn't hand its lock to flrig and VARA, and stops with its desktop); one way to start the VNC desktop; clean-up on stop; LinBPQ waits for flrig at boot; older sound-driver settings that override the card numbers; flrig's garbled "separate PTT port" setting.

### In v1.5.27

- **New §10.15 *VARA HF under Wine (no Windows PC)*:** run VARA HF on the dashboard's server — interface and fixed device names, sound-card numbering, flrig as the only program on the CAT port (CAT-only PTT; the mixed-PTT setting that leaves a radio transmitting), the Wine prefix and the full VARA setup (MSCOMM32.OCX), LinBPQ and dashboard settings, starting at boot, testing, and the way back. Maintenance → Rig Status & RF Power Monitor has matching checks.

### In v1.5.26

- **Watched stations and live MHeard on the Maintenance page** (*Watched stations* section): add or remove stations, set the port and the hours, see when each was last heard, switch live MHeard on or off. Saved in `data/system-logs.json`; `config.php` is not written by the page (it holds passwords). A watch list already in `config.php` (v1.5.25) keeps working until the page saves one.

### In v1.5.25

- **Live MHeard:** System Logs' MHeard card is no longer as of LinBPQ's last restart. Every 5 minutes the dashboard reads the node's `MHU` list for each port (with `bbs.user` / `bbs.pass`) and merges it with `MHSave.txt`. Off switch: `'system_logs' => ['live_mheard' => false]`.
- **Watched stations:** a listen-only check for stations you depend on (e.g. a Winlink gateway used as a backup, §10.14): `'system_logs' => ['watch' => [['call' => 'GATEWAY-10', 'port' => 4, 'hours' => 6]]]` in `config.php`. System Logs shows each one heard / ⚠ quiet; a watched station on a sound-modem port also appears under its RF Connections' VHF Connections Status card. Nothing is transmitted.

### In v1.5.24

- **RF Connections → Forwarded Messages** shows your BBS's Winlink (CMS) forwards. They were never listed: BPQ logs them in Winlink's B2F form, which the parser didn't read. A new Via choice **📮 Winlink (CMS)** lists them, with the route in the *To* column (`WINLINK@CMS` = internet, `WINLINK@<gateway>` = through an RF gateway, §10.14). Earlier forwards appear after a re-scan: `sudo -u www-data python3 <web root>/scripts/parse-vara-log.py --bbs-log-dir <web root>/logs --my-callsign YOURCALL --rescan-messages-days 30`.

### In v1.5.23

- **Installation Manual:** new §10.13 (VHF/UHF packet with QtSoundModem and a Digirig) and §10.14 (a Winlink RF gateway as the outage route); Maintenance page section *Sound modem*.
- **RF Connections:** a status badge for each LinBPQ port that uses a sound modem over KISS TCP (QtSoundModem, Direwolf): on air / LinBPQ not connected / modem not running, and the last station heard on it. Nothing to set up: the ports come from `bpq32.cfg`.

### In v1.5.22

- **System Logs MHeard tabs** are your own LinBPQ ports, named from `bpq32.cfg` (`ID=`), instead of five fixed tabs; ports above 5 are shown too. Optional `config.php` → `'system_logs' => ['port_names' => […]]` when the web server can't read `bpq32.cfg`.
- **`update.sh`** runs the database files as MariaDB's root over the local socket (it runs under sudo). Stations whose dashboard database user can't create or alter tables no longer get "didn't apply cleanly" warnings.

### In v1.5.21

Requests and a report from N3MEL:

- **System Logs** no longer stops with "Maximum call stack size exceeded" on large logs (seen on iPad/Safari).
- **RF Connections:** click a Failures row (Timeout, Channel Busy, No Data, Port in Use, Incoming Failed) to list those sessions in Recent Connections.
- **Email Client:** Quick Check-In can send as a personal message (SP) to a net manager instead of the SB bulletin; message texts are read up to 10 per BBS login, so Get Mail with Eager body fetching is much quicker on a slow BBS.

### In v1.5.20

- **Maintenance page:** the *Check for a new release* and PKTNET *Check again* buttons work (they answered "Unknown action").
- **`update.sh`:** the dry run also lists the systemd units and sudo rules it would refresh; an update never adds the admin-password sudo rule by itself; a keep list (`/etc/bpq-dashboard/update-keep.txt`) or `--keep-local` keeps files you run in your own version.

### In v1.5.19

From the first Linux Mint and Ubuntu installs (N3MEL, KG9NI) and requests from sysops (K5DAT and others):

- **Choose your pages.** The installer asks which optional pages the station uses (Telnet Client, Chat, APRS map, VARA HF Terminal, VARA callsign check; Rig Status and RF Power Monitor follow the flrig question). Only their helper services are installed and started; the others are hidden from the menu (`config.php 'pages'`, `'radio' => 'enabled'`) and can be switched on later (Maintenance → *Optional pages*). The Rig pages are no longer deleted when you skip flrig.
- **Web server and port of your choice** (thanks K5DAT). nginx or Apache, on port 80 or its own port. On a machine that already serves other sites (for example nginx as a reverse proxy), existing sites, the default site and port 80 are left alone, `/etc/nginx` is backed up first, and a reverse-proxy example is written to `/root/bpq-dashboard-reverse-proxy.txt` (§4, *Step 5*).
- **LinBPQ in a home folder** (Ubuntu 21.04+, Mint 21+): the installer checks that the web server can reach the LinBPQ folder and its logs, and offers the narrow access fix (ACLs). Install Check prints the commands for your path.
- **The dashboard's own logs** (bpq-telnet, bpq-vara, Email Client, message-text job, NWS posting, forwarding tools) are written to `/var/log/bpq-dashboard/`, not LinBPQ's logs folder; on stations where the web user could only read that folder, bpq-telnet and bpq-vara used to stop at start. Weekly log rotation is installed.
- **VARA log from the TPRFN server:** TPRFN stations whose VARA HF sends its syslog to the TPRFN server can have the dashboard download it every 5 minutes (`vara-remote.timer`, §10.11) instead of running a receiver.
- **Firewall, optional:** `tools/setup-firewall.sh` sets up ufw with a question per port and never locks out your SSH session; the installer offers it at the end (default No). See §11.
- **Nightly backups, optional but recommended (v1.5.42):** `scripts/bpq-backup-setup.sh` sets up an encrypted nightly backup of LinBPQ, the databases, the dashboard and the system settings to a separate drive; the installer offers it as its last step (default No) and `update.sh` reminds you while none is set up. It never formats a drive. See §10.16.
- **In-place updates:** every release from now on has `update.sh`: `sudo bash update.sh` in the unzipped new release updates your install without a reinstall, keeps your settings and data, backs up what it replaces, and prints a one-line rollback (§4, *Updating*). Maintenance shows when a new release is out.
- **Maintenance page:** *Change admin password* (no SSH needed), *PKTNET forms* update with Undo, *Optional pages*, *Firewall setup* and *LinBPQ in a home folder* sections.
- **Email Client signature** (thanks N3MEL): Preferences → Signature, added to new messages (and optionally replies), kept on the server.
- **vara-validator** runs on any station: as the web user from the dashboard folder, settings in `config.php 'vara_validator'` (§10.9).
- **Clearer empty pages:** Traffic and Connect Log say why they're empty (no weekly report yet; `LogAllConnects=1` missing), and Install Check has rows for both. The installer loads the Traffic reports already on the machine. Install Check suggests PHP packages for the PHP version you run.

### In v1.5.18

From the first Linux Mint install (thanks to N3MEL for the testing):

- **Email Client, message text job and forwarding queue log in on every BBS.** They waited for a `}` in BPQ's greeting after the password and reported *"Login failed"* when it never came. One shared login (`includes/bbs-login.php`) now accepts a login that lands at the node or straight in the BBS, whatever the greeting, and a failure says which step went wrong and shows BPQ's last line.
- **Telnet Client uses your BPQ ports.** The Node, BBS and Chat buttons, the Custom port and file-transfer mode use `bbs.port` from `config.php` and `FBBPORT=` from `bpq32.cfg` (or the new optional `bbs.fbb_port`) instead of 8010 / 8011, and the `bpq-telnet` service allows those ports.
- **Traffic Report finds BPQ's reports.** BPQ writes `Traffic_YYMMDD.txt` in the LinBPQ folder; the parser now looks there (`paths.linbpq`) as well as in `logs/`, and says where it looked when it finds none.
- **System Audit is more accurate:** LinBPQ running as `linbpq64` or `pilinbpq` is recognised (Install Check too); a dashboard service you switched off is *Info*, not *Critical*; the local-only ports `ssh -X` opens (6010+) aren't reported as SSH; the Maintenance page's own login check isn't counted as nginx errors; open station ports are reported as *open to every network (check your router)*.

### In v1.5.17

- **Log Viewer opens every log.** Message text job, Email Client (BBS) and Dashboard log failed with *"JSON.parse: unexpected end of data"*: they hold raw BBS text, and one byte that wasn't valid UTF-8 made the server send an empty reply. Such bytes now show as **�** and the rest of the log reads normally. If a log still can't be read, the page shows what the server sent back instead of a bare JSON error.

### In v1.5.16

- **Fresh installs: admin pages and PHP work first time.** The v1.5.15 installer left the admin login file readable by root only, so every page behind the admin login answered **500**, and on some systems (seen on Ubuntu with PHP 8.5) it pointed nginx at a PHP socket that didn't exist, so PHP pages answered **502**. The installer now sets the login file to `root:www-data 640`, writes your PHP version's real socket, and tests both before it finishes. Install Check and System Audit flag either problem; §12 has the fixes by hand. Thanks to KG9NI for the report.

### In v1.5.15

- **VARA HF log for RF Connections, set up by the installer:** a new question sets this server up to receive VARA HF's session log as syslog (rsyslog on UDP 514, from the VARA computer only), installs rsyslog where it's missing (Debian 12), and starts `vara-logger`. §10.11 explains the VARA HF side (Settings → VARA Setup → Syslog) step by step.
- **Fresh installs on Debian 12 / Ubuntu 24.04:** RF Connections no longer stays empty — `vara-logger` converts the new rsyslog timestamps to the form the parsers read. Install Check shows whether the VARA log is arriving.

### In v1.5.14

- **The admin login guards everything that acts as your station** — Email Client, Chat, NWS posting, APRS sending, map saves, the admin pages, Install Check and Health Check — and the PHP refuses those actions itself unless the web server checked the login, so an old or hand-made web-server config fails closed. Kill and Forward are POST requests, other web sites can no longer call the dashboard from a browser unless you list them (`cors.allowed_origins`), and the Settings password is rate-limited. See `SECURITY.md`.
- **Email Client:** message text is saved on the server every 5 minutes, even with the page closed (BPQ can remove bulletins within days), messages open in a pop-up window, and columns can be resized.
- **RF Connections:** Forwarded Messages shows how each message travelled (VARA, NET/ROM, AXIP, Telnet, AX.25), whether the partner accepted, rejected or deferred it, and when it arrived, with one row per partner; counts are deliveries, not offers. The failure counts now add up and match System Logs.
- **APRS Map:** your BBS's station info, and an optional beacon that puts the BBS on aprs.fi.
- **Rig Status / RF Power Monitor:** radio model detection and meter readings for Icom, Kenwood, Elecraft and other radios through flrig, the scan list from `bpq32.cfg`, and TX power control.
- **APRS map key:** CARTO, which supplies the APRS map, now needs a free API key or it stamps "API KEY REQUIRED" across the map. Each station enters its own key in `config.php` (the installer asks for it). See **Section 4, Step 10** for how to get one.
- **NWS Alerts:** **Post to BBS** and **Post All** work again (they were rejected with "Missing required fields: subject, message"). Posts go to the address in the page's **Destination** box — as a bulletin (`SB`) for an address like `WX@GA`, as a private message (`SP`) when it starts with a callsign (2026-10-27; before, everything went as `SP`).
- **Your station on the pages (2026-10-27):** the Chat, VARA, NWS and Email Client pages show your callsign and node from `config.php` instead of placeholder text; access requests from the Chat and VARA pages are e-mailed by the server to `station.email`, whose address no longer appears on the pages. The NTS Report asks for the admin login, and `config.php.example` has the `smartplug` (power switch) section; with no switch set, nothing is probed.
- **Automatic NWS bulletins (optional, 2026-10-26):** the installer asks for your state; every 5 minutes the first issue of each new Warning or Watch for it is posted to the BBS as a bulletin (e.g. `WX@GA`). One bulletin per watch even when several NWS offices issue it; nothing expired, nothing twice (§10.4).
- **Credits:** `CREDITS.md` thanks the people and projects the dashboard is built on.
- **YAPP file transfer reworked (2026-10-24):** one click switches the Telnet Client to file-transfer mode, enters the BBS and lists its files; uploads by drag and drop with no command to type; long transfers no longer cut off after 2 minutes; Abort stops cleanly.
- **Chat:** the Online panel works, and the chat service rejoins by itself after BPQ's 2-hour idle disconnect.
- **Admin pages report this install accurately (2026-10-25):** System Audit, Firewall Status and Log Viewer were rewritten against the current code (no false alarms, IPv6, every daemon and timer), and `install.sh` offers to install their read-only sudo rules.
- **User Guide** checked page by page against the code, with new sysop reference chapters.

### Also since v1.5.12 (first released in v1.5.13)

- **Safer, complete installer.** It now sets up the database fully (all tables), schedules the log parsers and a daily bulletin clean-up, installs every Python module the dashboard uses, and downloads the APRS map symbols. It also locks private files away from the web server and puts **all** admin pages behind your admin password. Earlier installers left `/admin/` open and could expose `bpq32.cfg` through the logs link, so re-running the new installer is recommended.
- **Your settings, not the code's.** Callsign, grid square, VARA hub, paths and APRS login are all read from `config.php`. Public pages show only the **centre of your grid square**, never your exact position.
- **Passwords in one place.** Database credentials can live in `db-config.php`, or the `db` section of `config.php`, and are no longer written into any program file.
- **Email Client:** message text is saved in the database, and 📌 **pinned** folders keep their messages even after you kill them on the BBS.
- **Bulletins older than 14 days** are cleaned up automatically, except in 📌 pinned groups and your own folders.
- **Traffic Report** picks up BPQ's weekly traffic files automatically.
- **Publishing check** (`tools/prepublish-check.py`) for anyone sharing their copy of the dashboard.

### In v1.5.12

The biggest changes since v1.5.6:

### Major new features
- **Database-backed RF Connections (10-15× faster page load)** — the RF Connections page now reads pre-parsed VARA HF sessions from MySQL instead of parsing multi-megabyte log files in your browser. A new background parser (`parse-vara-log.py`) runs every 5 minutes via cron to keep the table fresh. See section 10.8 for setup; the status pill shows **(DB)** when active.
- **Lazy BBS log loading** — the RF Connections page only fetches log files for the currently-selected time range (1 day for Today, 7 for 7d, 30 for 30d). Clicking a longer range lazy-loads the missing files. Initial page load is dramatically lighter.
- **YAPP File Transfer over packet radio** — receive and send binary files via YAPP/YAPP-C protocol directly from your browser, fully integrated into the Telnet Client page. Verified working over real RF with another sysop. Includes a **Browse Files** button that lists files available on the BBS so you can click to receive.
- **Email Client** (formerly "BBS Messages") — fully redesigned message client with NTS first-class folder, custom folders, multi-select, forwarding visibility, address book, message threading.
- **Nationwide NWS severe weather** — convective panel now covers all WFOs and SPC's nationwide watches (was Norman OK only).
- **Day/night theme toggle** in the shared navigation — appears on every page, persists across visits, every page is theme-aware.

### Page additions and renames
- **Rig Status** — new page showing live frequency, mode, S-meter, power readings from flrig.
- **RF Power Monitor** — live RF telemetry read from flrig (existed in v1.5.6 but improved; migrated off WaveNode hardware — see RF-POWER-MONITOR-MIGRATION.md).
- **Telnet Client** — formerly "BPQ Telnet", now includes YAPP and FBB-mode support.
- **Email Client** rename — formerly "BBS Messages".
- **Message Monitor** — formerly "Email Monitor".
- **Hub Operations** — REMOVED (was vestigial).

### Operations & infrastructure
- **Daemons monitored** — Maintenance and System Audit cover nginx, PHP-FPM, LinBPQ, bpq-telnet, bpq-chat, bpq-aprs, bpq-vara, vara-logger, vara-validator, rig-history-poller and (v1.5.97) bpq-modem-relay, checked by its socket since v1.5.98 (and, since 2026-10-25, the message-bodies and bulletin-retention timers).
- **Firewall page rewrite** — accurate port categorization (Public / LAN Only / IP Restricted / Blocked / Localhost), proper source IP display, per-jail fail2ban cards.
- **Multi-domain SSL cert monitoring** — System Audit can check any number of certificates via the `ssl_domains` config setting.
- **Light-mode support** on every page (Maintenance, Firewall, System Audit, Rig Status, VARA, Telnet, RF Power Monitor, Log Viewer all now respond to the toggle).
- **Config-aware error messages** — Rig Status and others now show actual error details rather than hardcoded placeholder text.

### Removed
- **Hub Operations page** — vestigial admin tool, fully cleaned up from nav, install-check, nginx config.

---

## 3. Before You Start

**New to Linux or packet radio?** The *User Guide* ends with a glossary (§32) of the words used here:
node, BBS, forwarding partner, AXIP, KISS, iGate, sudo, timer and the rest. Every command in this manual
can be copied and pasted as it is; a command that starts with `sudo` asks for your Linux password (nothing
shows while you type it). If a step stops with an error, copy the whole screen, or run
`sudo bash tools/support-report.sh`, which hides passwords, and ask for help (User Guide §31).

### What you need

- A Linux computer running LinBPQ, on one of the systems below (a Raspberry Pi 3/4/5 or any x86 PC)
- An internet connection. The installer adds everything else, including the MariaDB database the Email Client needs
- LinBPQ already installed, configured and running. If you can telnet to your node it is ready.
- SSH access to your Linux computer, or a keyboard and monitor attached to it
- About 15 to 30 minutes with the guided installer

### Supported systems (v1.5.102)

The installer checks the computer first, before it asks anything or changes anything (`tools/system-check.sh`). It uses the programs your OS ships, which get security fixes for as long as the release is supported, rather than newer versions from other sources. It checks those are new enough (PHP 8.0, Python 3.8, MariaDB 10.3 or MySQL 8.0 at least).

| System | Built on | Status | PHP · MariaDB · Python · Dovecot |
|---|---|---|---|
| Debian 12, Raspberry Pi OS Bookworm, LMDE 6 | Debian 12 | Supported | 8.2 · 10.11 · 3.11 · 2.3 |
| Debian 13, Raspberry Pi OS Trixie, LMDE 7 | Debian 13 | Supported | 8.4 · 11.8 · 3.13 · 2.4 |
| Ubuntu 24.04 LTS, Linux Mint 22 (and other 24.04-based systems) | Ubuntu 24.04 | Supported | 8.3 · 10.11 · 3.12 · 2.3 |
| Ubuntu 22.04 LTS, Linux Mint 21 | Ubuntu 22.04 | Supported, older (updates until April 2027) | 8.1 · 10.6 · 3.10 · 2.3 |
| Newer Debian or Ubuntu releases | — | Allowed, "newer than tested" | checked when you install |
| Ubuntu interim releases (e.g. 25.10) | — | Allowed, with a note (9 months of updates) | checked when you install |
| Debian 11, Ubuntu 20.04 and older | — | **Stopped:** PHP 7.4 is too old | — |

- **Raspberry Pi / ARM:** the dashboard runs fine. VARA HF itself needs an x86 PC (it runs under Wine), so on a Pi run VARA on another computer and point LinBPQ's VARA port at it. Prefer the 64-bit Raspberry Pi OS.
- **Memory and disk:** about 1 GB of memory and 2 GB of free disk are recommended. The installer stops below 500 MB free.
- **Updates:** the installer offers to install updates already waiting (security ones are counted apart), and to turn on **automatic security updates** (unattended-upgrades). Both default to yes and can be declined.
- **Check a computer on its own,** before installing or at any time (reports only, changes nothing):
  ```bash
  sudo bash tools/system-check.sh
  ```
- update.sh runs the same check at each update, and warns if the OS has gone out of support, security updates are waiting, or a restart is needed. The result is shown on Install Check (*This Computer*).

> **Important:** BPQ Dashboard does NOT install or configure LinBPQ. LinBPQ must already be working before you start. The dashboard reads LinBPQ log files and connects to it via telnet — it does not replace it.

### Gather this information before you start

The installer asks about a dozen questions: your callsign, node, location, BPQ telnet port, sysop login, and the LinBPQ folder. **Section 4, Step 2** has the full list, with where to find each answer and an example. Fill it in before you start.

### Linux command line basics

Some steps require typing commands into a terminal. If you are new to Linux:

- **SSH** — connects you to your Linux computer from another computer. Windows: use PuTTY or Windows Terminal. Mac/Linux: open Terminal and type `ssh username@192.168.x.x`
- **sudo** — runs a command as administrator. You may be asked for your password.
- **nano** — a simple text editor built into Linux. Arrow keys move the cursor. Ctrl+O saves. Ctrl+X exits.
- **Tab key** — auto-completes filenames and commands as you type them
- **Commands are case-sensitive** — type them exactly as shown, including capital letters

---

## 4. Installation — Step by Step

This chapter takes you from nothing to a working dashboard. **Most people only need Part A**: a guided installer does the work and asks you simple questions along the way. Part B is the same thing done by hand, for experienced Linux users.

You don't need to know Linux. You will type (or copy and paste) a few commands; each one is explained. When a step shows a box like this:

```bash
sudo apt update
```

type that line into the terminal and press **Enter**.

---

### Part A — The guided installer (recommended)

#### Step 1 — Check you have what you need

- A computer running **Debian 11 or newer, Ubuntu 20.04 or newer, or Raspberry Pi OS (Bullseye or newer)**. A Raspberry Pi 3/4/5 is fine.
- **LinBPQ already installed and working** on that same computer.
- A way to type commands on it: a keyboard and screen, or an SSH connection. You must be able to use `sudo` (the installer needs administrator rights).
- An internet connection (the installer downloads software).

#### Step 2 — Write down your answers first

The installer asks these questions. Having the answers ready makes it quick.

| The installer asks for… | What to enter | Where to find it | Example |
|---|---|---|---|
| Your callsign | Your amateur callsign | — | `W1AW` |
| Your BPQ node callsign with SSID | Your node's call-SSID | `NODECALL=` line in `bpq32.cfg` | `W1AW-4` |
| Your sysop email | Any email you read | — | `you@example.com` |
| Latitude / longitude | Decimal degrees. **South and West are negative** | Google Maps: right-click your location, click the numbers to copy them | `41.7148` / `-72.7272` |
| CARTO map key *(optional, press Enter to skip)* | The free key for the APRS map | See **Step 10 — Get a CARTO map key**. You can add it later | `cb1_xxxx_x_xxxxxxxx…` |
| Automatic NWS bulletins *(optional, default No)* | If Yes: your **2-letter state code**, the bulletin address (default `WX@` + state) Warnings + Watches or Warnings only, and **when to post** (1 = urgent alerts at once, the rest in digests at 06:00 and 18:00, recommended; 2 = each alert as issued). Regions by call area and other options: Admin → Settings → NWS weather posting | The address should be a flood area your forwarding partners carry. See §10.4. You can turn it on later | `GA`, `WX@GA`, `1` |
| Phone alerts *(optional, default No)* | If Yes, the installer makes a private ntfy topic and shows it at the end; subscribe to it in the free ntfy app | §10.24. Later: `sudo bash tools/phone-alerts-setup.sh` | — |
| Daily sysop report *(default Yes)* | One private BBS message to your callsign at 06:40 with only what needs attention | §10.32. Admin → Settings → Daily sysop report | — |
| Live status for your own web site *(optional, default No)* | A public-safe summary for a station home page (`public-status.php`): counts and times only | §10.23. Answer No unless a web site will show it | — |
| HF path test *(optional, default No; transmits)* | Yes starts it **watch only**: it lists the HF test connects it would make to partners with no successful HF session for 24–36 hours. Switch it to live in Admin → Settings after checking `hf-path-test.py --list` | §10.40 | — |
| Where RF Connections gets your VARA HF log *(1, 2 or 3; default 1)* | **1** = VARA HF sends its syslog to this server: then the **IP address of the computer running VARA HF** (Enter = this server). **2** = it goes to the TPRFN server: then the web address of your file there, as the TPRFN server admin gives it (ends in `/<call>.vara`). **3** = no VARA HF | For 1, in VARA HF: Settings → VARA Setup → Syslog on, Host = this server, port 514, Station Name `H-<call-SSID>` (§10.11). For 2, ask the TPRFN server admin to set up your file first | `1`, `192.168.1.50` |
| BPQ telnet port | A number | In `bpq32.cfg`, the Telnet port section, `TCPPORT=` | `8010` |
| BPQ sysop username *(default `SYSOP`)* | First field of your `USER=` line | `bpq32.cfg`, e.g. `USER=John,secret,W1AW-4,NODE,SYSOP` | `John` |
| BPQ sysop password | Second field of that same line | as above | `secret` |
| Folder containing `bpq32.cfg` *(default `/opt/linbpq`)* | The LinBPQ folder. It should have a `logs` folder inside | Wherever you installed LinBPQ | `/home/pi/linbpq` |
| Web server *(1 = nginx, 2 = Apache)* and port *(default 80, or 8080 when the machine already serves other sites)* | The one you want the dashboard on. On a machine with your own sites or a reverse proxy, a free port such as `8080`, optionally on 127.0.0.1 only | `sudo ss -ltnp` lists ports in use | `2`, `8080` |
| Optional pages *(yes/no each)* | Telnet Client, Chat, APRS map, VARA HF Terminal, VARA callsign check | Answer N for a page you don't use (e.g. Chat if you use another chat hub, APRS if you run APRSIS32) | |
| Database password | **Invent a new one**, or just press Enter and one is made for you | — | |
| Admin username / password | **Invent them.** This is the *admin login*: it protects the admin pages and everything that acts as your station (Email Client, Chat, posting, sending) | — | `admin` / something strong |
| flrig *(if you use it)* | Whether flrig runs on this computer (then the radio's serial port) or another one (its address and port, default 12345) | flrig's Config → Setup → XML-RPC | `/dev/ttyUSB0` or `192.168.1.20` |

**Web server checks (patch 1.6.2-p8, from WA5GM's install).** Apache is suggested only when it serves something of yours (another site, or more than the welcome page in /var/www/html); otherwise nginx. At the end the installer fetches its own address from the network side (`http://<this machine's address>:<port>/station-info.php`) and says so when it doesn't answer, and when a firewall (ufw) that was already on doesn't list the dashboard's port it prints the `ufw allow from <your network> to any port <port> proto tcp` line for your network.

**More install checks (patch 1.6.2-p9, from KE4QCM's installs).** Before installing, the free disk (under 1 GB: stop unless you say so; under 3 GB: a warning) and free memory (under 300 MB: a warning naming the three programs using most). If the database server won't start, its last log lines and the usual causes (memory, disk). The database step logs in as root through the socket, then as the database's own system user `mysql` (MariaDB 10.4 and later, Debian, Raspberry Pi OS: no password), and only then asks for root's password; afterwards it logs in as the dashboard and counts the tables (20 or more expected), pointing to `tools/db-setup.sh` when not. `update.sh` uses the same system-user route and points to `tools/db-setup.sh` when it can't log in at all. nginx: another enabled site serving the same folder (an older dashboard site) is offered to be switched off (a link removed, a file renamed `.disabled-by-bpq-install`), and a failed config test shows nginx's own error. At the end: a live login to BPQ with config.php's sysop login (as the Telnet, Chat and NET/ROM pages use it), and any dashboard service that failed to start, with the command that shows why.

Your map position on public pages is shown as the **centre of your grid square** (about 5 × 2.5 km), never your exact coordinates.

#### Step 3 — Download the dashboard

Open a terminal on the LinBPQ computer and run these four lines:

```bash
sudo apt update
sudo apt install -y wget unzip
cd ~
wget -O bpq-dashboard.zip https://github.com/bpq-dashboard/bpq-dashboard/archive/refs/tags/v1.6.3.zip
```

Then unpack it and go into the new folder:

```bash
unzip bpq-dashboard.zip
cd bpq-dashboard-1.6.3
```

> If you downloaded the zip with a web browser instead, it is probably in your Downloads folder. Use `cd ~/Downloads` before the `unzip` line.

#### Step 4 — Run the installer

```bash
sudo bash install.sh
```

Type your Linux password if asked. The screen explains what will happen; press **Enter** to begin.

> **Normal:** when you type a password, nothing appears on screen — not even dots. Type it and press Enter.

**Safety checks the installer makes for you** (patch 1.6.1-p75). It looks before it changes anything,
and tells you in plain words when something already on the computer needs a decision:

| What it finds | What it does |
|---|---|
| BPQ Dashboard already installed | Asks first: **1 = Update** (recommended: runs `update.sh`, keeps every setting, password, database, mail and history, asks nothing again), **2 = Fresh install** (asks everything again), **3 = Stop** |
| A config.php from before | Keeps a copy in `/etc/bpq-dashboard/config.php.before-install-DATE` (readable by root only) before writing the new one, so its passwords are never lost |
| A web server (nginx or Apache) with other sites | Leaves them alone: the dashboard gets its own port; a busy port is named with the program using it; a configuration that fails its test is taken out again |
| MariaDB / MySQL already there | Uses it. Starts the server if it is stopped, installs the server if only the client is there. If its administrator (root) has a password, asks for it once (used for that step only, never saved); Enter skips the database, and `tools/db-setup.sh` adds it later |
| The database password you type | Refuses `'` and `\` (they would break the setup); Enter makes a random one |
| LinBPQ | Checks that `bpq32.cfg` is in the folder you name (and offers the one it finds if not), that its `TCPPORT` matches the port you typed, and that LinBPQ is answering on it. A problem is a warning, not a stop |
| The helper services' ports (8765 Telnet, 8767 VARA HF Terminal, 8769 Station → Modems) | Says which program holds one already, so a page that can't connect isn't a mystery |
| The computer itself | Before anything: the OS release, memory, free disk (stops under 500 MB), processor, and updates waiting |

**Database later, or repaired** (`tools/db-setup.sh`, patch 1.6.1-p75). If the database was skipped, or
its user went missing (an *ALTER USER* error 1396), or Install Check says tables are missing:

```bash
sudo bash /var/www/bpq-dashboard/tools/db-setup.sh
```

It reads the database name, user and password from config.php (a new random password if there is none,
saved to config.php after a copy is kept in `/etc/bpq-dashboard`), creates the database and user if they
are missing, loads every table file (safe to run again; data already there is kept), checks that the
dashboard can log in, and restarts the services that use it. If the database's root has a password, it
asks for it (used for that run only). `--web-root DIR` for a dashboard in another folder.

#### Step 5 — Answer the questions

Type the answers from your Step 2 table. A value in `[brackets]` is the default; press **Enter** to accept it.

Some questions are **yes/no**. The capital letter is the default:

| Question | Answer |
|---|---|
| Use it for the dashboard? *(MariaDB already installed)* / Install MariaDB now? | **Y** (the Email Client and the fast pages need it) |
| Choose 1, 2 or 3 *(only if the dashboard is already installed)* | **1** (Update) |
| Back it up and reinstall fresh? *(only after choosing 2, a fresh install)* | **Y** |
| Which web server should run the dashboard? / Port | See Step 2. If the machine already serves other sites, the installer says so and leaves them alone |
| Do you run a reverse proxy on this machine? *(1.6.2-p8: only when one of your own sites is there; before, on any machine where the other web server was running)* | **No** unless one of your existing sites forwards a host name to the dashboard. **Yes** makes it listen on 127.0.0.1, so other computers on your network can NOT open it directly; a second question confirms that. The end of the install says so and prints the one-line command that opens it to your network. |
| Switch Apache (or nginx) off and give the dashboard port 80? *(1.6.2-p8: only when the other web server is running but shows nothing but its own welcome page: no site files of yours, nothing but index.html in /var/www/html)* | **Yes** (the default) for a station machine: often it is left from an earlier install attempt. Nothing is removed; `sudo systemctl enable --now apache2` brings it back. **No** keeps it and gives the dashboard 8080. |
| Use the Telnet Client / Chat / APRS map / VARA HF Terminal / VARA callsign check page? | **Y** for the pages you use. **N** hides a page and skips its helper; add it later (Maintenance → *Optional pages*) |
| Set up flrig now (for Rig Status / RF Power Monitor)? | **Y** if you use flrig, then answer whether it runs on this server. **n** hides the Rig Status and RF Power Monitor pages (both need flrig); everything else, including BPQ's own CAT control of the radio, works without it |
| Apply that fix now (setfacl)? *(only if the web server can't reach your LinBPQ folder)* | **Y** — gives the web server read access to the LinBPQ folder and its logs only (§12, *LinBPQ in a home folder*) |
| Is this station affiliated with TPRFN? *(v1.5.100; default No)* | **y** for TPRFN stations: the menu shows your node with "affiliated with TPRFN" (config.php `station` → `network`) |
| Start the page helpers now (and at every boot)? | **Y**. Station → Modems' relay socket is turned on without asking (v1.5.98; the relay only runs while that page is open) |
| Install those sudo rules (/etc/sudoers.d/www-data-tools)? | **Y** — read-only rules the Firewall Status and System Audit pages need, plus the Maintenance page's *Change admin password* helper and the read-only helpers for Audio Map (v1.5.57) LinBPQ Status (v1.5.94; also used by Node Debug to explain restarts) and Modems (v1.5.97, window pictures) |
| Set up a basic firewall (ufw) now? *(default No)* | **N** to do it later; **y** runs `tools/setup-firewall.sh` (§11) |
| Set up BBS Mail now? *(optional, default No; v1.5.76)* | **y** to install the mail store now (§10.19): it installs Dovecot, opens port 993 to your home network only and asks you to type a mail password. Then Email opens BBS Mail, the Thunderbird-style page, and Thunderbird or a phone can read the BBS mail. **N** keeps the older Email Client; run `tools/bbs-mail-setup.sh` any time later. A No is remembered, so updates don't ask again |
| Set up nightly backups now? *(optional, recommended; default No)* | **y** only if a backup drive is already formatted and mounted; it runs `scripts/bpq-backup-setup.sh`. Otherwise **N**, prepare the drive, and run it later (§10.16) |

The whole run takes 5–15 minutes, mostly downloading. Everything the installer does is also written to a log file named on the first screen (`/tmp/bpq-dashboard-install-….log`).

#### Step 6 — Read the summary

At the end you'll see something like:

```
Results:
  ✓ 41 steps succeeded
  ⚠ 3 warnings
  ✗ 0 errors
```

- **✓** worked.
- **⚠** is something to know about, not a failure. For example, *"Skipping flrig setup"* just means you answered **n**.
- **✗** is an error. It is listed underneath with what went wrong. The log file has the details; include it if you ask for help.

Just before the summary, the installer asks the web server for three addresses the way a browser would: a PHP file (expects **200**; **502** means the web server can't reach PHP), an admin page with no login (expects **401**; **500** means the web server can't read the admin login file) and the same page with your admin login (expects **200**). A ✗ on any of them names the fix; Section 12 has the details.

#### Step 7 — Open your dashboard

On the LinBPQ computer, find its network address:

```bash
hostname -I
```

The first number (for example `192.168.1.50`) is its address. On any computer, phone or tablet on your network, open a web browser and go to:

```
http://192.168.1.50/
```

(use your own number; if you chose another port, add it: `http://192.168.1.50:8080/`). The **RF Connections** page should appear. Bookmark it.

#### Step 8 — Run the self-test

Go to:

```
http://192.168.1.50/install-check.php
```

Log in with the **admin username and password** you invented. The page checks everything the dashboard needs and shows each item in green, amber or red. **Every red item shows the exact command that fixes it.**

A *daemon heartbeat* line can stay red for a minute or two while the helpers connect to LinBPQ. Pages you switched off are passed as *not used*.

#### Step 9 — The helper services

Small background programs power the live pages. Since v1.5.19 the installer installs and starts the ones for the pages you chose; this table is for checking them, or for turning one on later (also Maintenance → *Optional pages*, which first installs the unit file):

| Service | What it's for | Turn it on |
|---|---|---|
| `bpq-telnet` | Telnet Client page and YAPP file transfers | `sudo systemctl enable --now bpq-telnet` |
| `bpq-chat` | Chat page | `sudo systemctl enable --now bpq-chat` |
| `bpq-aprs` | APRS map | `sudo systemctl enable --now bpq-aprs` |
| `bpq-vara` | VARA HF Terminal page | `sudo systemctl enable --now bpq-vara` |
| `bpq-modem-relay.socket` | Station → Modems: Mercury's and Data2G's monitors, watch-only (v1.5.97). Since v1.5.98 the socket is what's enabled; it starts `bpq-modem-relay` on request, so the service being stopped is normal | `sudo systemctl enable --now bpq-modem-relay.socket` |
| `vara-logger` | Records VARA HF activity for the RF Connections page when VARA HF sends its syslog to this server (see §10.11) | `sudo systemctl enable --now vara-logger` |
| `vara-remote.timer` | Downloads your VARA log from the TPRFN server instead (§10.11) | `sudo systemctl enable --now vara-remote.timer` |
| `rig-history-poller` *(flrig installs)* | Records power and SWR for the RF Power Monitor | `sudo systemctl enable --now rig-history-poller` |

To check one is running, for example `bpq-aprs`:

```bash
systemctl status bpq-aprs
```

Look for **active (running)** in green. Press **q** to get back to the prompt.

The installer already scheduled the **log parsers** (and loaded the weekly Traffic reports already on the machine), which fill the RF Connections, Traffic and System Logs pages every 5 minutes, the **message-text job** (`message-bodies.timer`, saves new BBS messages' text every 5 minutes) and a **daily clean-up** that deletes bulletins older than 14 days, except in groups you pin with 📌 in the Email Client. (All of these need the database.) Pages may look empty for the first few minutes. If you said Yes to automatic NWS bulletins, `nws-auto-post.timer` is running too (no database needed); see §10.4.

##### Telnet and VARA pages

The installer's site file (nginx or Apache) puts the **Telnet Client** and the **VARA HF Terminal**, their live connections (`/ws/telnet` to the `bpq-telnet` service on port 8765, `/ws/vara` to `bpq-vara` on 8767, both listening on the server only) and the NetROM list (`bpq-nodes-api.php`) behind the admin login. The VARA connection has no login of its own, so this is what stops anyone else from transmitting as your station. Both pages work over HTTP or HTTPS. On Apache the installer also turns on `proxy_wstunnel` for these connections and runs PHP through PHP-FPM (`a2enconf php*-fpm`).

Both read `config.php`; there is nothing to edit in the scripts:

- **Telnet NetROM Nodes list:** logs in with `bbs.user` / `bbs.pass` and leaves your own node (`station.node`) out of the list.
- **VARA HF Terminal:** the `bpq-vara` service logs in with `bbs.user` / `bbs.pass` and finds your VARA HF port in `bpq32.cfg` (the first `DRIVER=VARA` port that isn't VARA FM). Set it yourself if it picks the wrong one: `'vara' => ['bpq_port' => 3],`. After starting it, check what it chose:
  ```bash
  sudo systemctl enable --now bpq-vara
  sudo journalctl -u bpq-vara -n 5 | grep "VARA HF ="
  ```
  `www-data` must be able to read `bpq32.cfg` for this (it already must for the Rig page). If it can't, or there's no VARA port, the service stops and the journal says what to set.

#### Step 10 — Optional settings

Your settings live in one file. To open it:

```bash
sudo nano /var/www/bpq-dashboard/config.php
```

Use the arrow keys to move. To save, press **Ctrl+O** then **Enter**. To exit, press **Ctrl+X**. Things you might change:

- **CARTO map key (APRS map):** see *Get a CARTO map key* just below. If you skipped it in the installer, the APRS map shows "API KEY REQUIRED" across every tile until you add it.

- **Send on APRS-IS:** by default the APRS map only *receives*. To send messages, or to beacon your station to aprs.fi (APRS Map → 🏠 Station Info → Edit), set your passcode in the `'aprs'` section: `'passcode' => 'YOUR_PASSCODE',`. Get your passcode from https://apps.magicbug.co.uk/passcode/. Then run `sudo systemctl restart bpq-aprs`. You don't need LinBPQ's own APRS (`APRSDIGI`) for either; if you do run it, give it a different SSID from the dashboard's.
- **VARA HF hub:** if you run a VARA HF hub, put its call-SSID in `'hub' => 'W1AW-7',` (in the `'station'` section) to get band and frequency history on RF Connections.
- **flrig (rig control):** the `'radio'` section, if you skipped it in the installer.
- **QRZ.com locations on the maps:** with a QRZ XML data subscription, put your QRZ login in the `'qrz'` section (password in single quotes). Without it, US stations are still placed through callook.info. Check it with `sudo -u www-data php /var/www/bpq-dashboard/callsign-lookup.php --qrz-test` (never shows the password).

Web pages pick up changes immediately; only the helper services need a restart.

##### Get a CARTO map key

The APRS map is drawn with map tiles from CARTO. CARTO now asks for a free API key; without one the map still loads but is stamped **"API KEY REQUIRED"** all over. Each station needs its own key.

1. Go to **https://www.carto.com/basemaps/apikey/** and fill in the request form (or go straight to **https://dashboard.basemaps.carto.com**). You sign in with a link CARTO emails you; there is no password.
2. Create a key. Personal, club and other non-commercial use is free up to 5 million map tiles a month, far more than a station dashboard uses.
3. **Limit the key to your dashboard's web address** (for example `https://bpq.example.com`) in CARTO's dashboard. The key is sent to every visitor's browser along with the map, so anyone can see it; the address limit stops others from using it on their own sites.
4. Copy the key and put it in `config.php`:

   ```php
   'map' => [
       'carto_key' => 'cb1_xxxx_x_xxxxxxxxxxxxxxxxxxxxxxxx',
   ],
   ```

   Use single quotes. If your `config.php` has no `'map'` section (installed before 2026-10-20), add the lines above inside the main `return [ ... ];`, for example just before the `'qrz'` section.
5. Open the APRS map and press **Ctrl+Shift+R** so your browser drops the old stamped tiles. Install Check's **CARTO map key (APRS map)** row turns green once the key is set.

If the stamp is still there with a key set, check in CARTO's dashboard that the key is active and that its address limit matches the address you use to open the dashboard.

#### Step 11 — Stay safe

- Everything that acts as your station (Email Client, Chat, NWS posting, APRS sending, map saves, the admin pages, Install Check, Health Check) is protected by your admin login, and so are the Telnet and VARA pages. Keep that password private.
- **Never share `config.php`**. It contains your BBS and database passwords.
- Keep Install Check: it's behind the login, and it's the quickest way to check the install after every update.
- If you want the dashboard reachable **from the internet**, set up HTTPS and check the firewall first, **IPv6 included**: see Section 11 and `SECURITY.md`.

---

### Updating to a newer version

Since v1.5.19 every release has **`update.sh`**, which updates your dashboard in place: no reinstall, nothing to re-enter. Its one question (v1.5.76): where BBS Mail isn't set up, it asks once whether to set it up (default No, see §10.19). It also works on an install of an older version.

1. Download and unzip the new version as in Step 3 (use its version number):
   ```bash
   cd ~
   wget -O bpq-dashboard.zip https://github.com/bpq-dashboard/bpq-dashboard/archive/refs/tags/vX.Y.Z.zip
   unzip -o bpq-dashboard.zip
   cd bpq-dashboard-X.Y.Z
   ```
2. Look at what it will do (changes nothing):
   ```bash
   sudo bash update.sh --dry-run
   ```
   It finds your dashboard (`/var/www/bpq-dashboard`, or the folder your nginx/Apache site serves; add `--web-root /path` if it asks) and lists the files it will update, add and remove, plus any systemd unit or sudo-rules file it would refresh (compare one first with the `diff` command it prints). The admin-password sudo rule is only kept where you already set it up; it is never added by an update.
3. Update:
   ```bash
   sudo bash update.sh
   ```
4. Press **Ctrl+Shift+R** on each page once (the menu is cached), then open Install Check.

At the end it lists the optional features and whether this station uses them (phone alerts, daily sysop report, live status, HF path test, BBS Mail, backups). New optional features arrive switched off, or watch-only, and need nothing from you: switch them on in **Admin → Settings** when you want them. Settings changed there are kept by every update (`data/settings-overrides.json`).

**What it keeps:** `config.php` (and `db-config.php` etc.), `data/` (partners, settings, saved stations), `cache/`, the `logs` link to LinBPQ, `pktnet-forms/`, `img/`, `yapp-files/`, everything in the database, your nginx or Apache site file, your firewall, and everything outside the dashboard folder.

**What it does:** backs up every file it replaces or removes to `/root/bpq-dashboard-update-<date>/` (with a restore script and a log); copies the new and changed files, keeping owner and mode, and checks each one; removes files the release dropped (old PDFs, retired pages); applies the database updates in `sql/migrations.list` (each is safe to repeat); refreshes the systemd units and sudo rules the installer set up, only where they changed (a unit you wrote yourself is left alone); restarts only the helper services whose program or unit changed; records the version in `VERSION` and `MANIFEST.md5`; and, where BBS Mail (the mail store, §10.19) isn't set up, asks once whether to set it up now (v1.5.76: default No; a No is remembered in `/etc/bpq-dashboard/bbs-mail-declined` so later updates don't ask; never asked with `--yes` or without a terminal, which print the command instead). Maintenance → *Install check, updates & backups* shows the installed and latest versions.

**Files you edited on the server** (from v1.5.19 on it can tell, using the installed `MANIFEST.md5`) are listed before it starts; they are replaced with the new version and your copy stays in the backup. To keep them instead, run it with `--keep-local`. Files you always run in your own version go in a keep list, `/etc/bpq-dashboard/update-keep.txt` (one path per line relative to the dashboard folder, e.g. `callsign-lookup.php` or `scripts/wp_*.py`; `#` starts a comment): they are never replaced or removed, and every plan lists them so you can compare them with the CHANGELOG. The same list can name a hand-tuned unit or the sudo rules file to keep: `/etc/systemd/system/bpq-chat.service`, `/etc/sudoers.d/www-data-tools`.

**Undo:** the last lines it prints include the exact command, e.g. `sudo bash update.sh --rollback /root/bpq-dashboard-update-20261115-101500`. It puts back every file, unit and sudo rule as it was. Database updates stay (they only add tables and columns, which the older version ignores).

**Checks it prints at the end** include **Log parsers** (patch 1.6.1-p28): if `/etc/cron.d/bpq-dashboard` is missing on a station with a database, it adds it (the three log parsers every 5 minutes, as the web user, with the station callsign from config.php), so RF Connections, Traffic and System Logs keep updating; an existing file is never changed (`tools/ensure-log-parsers.sh`, which patches run too). They also include **Node debug log** (v1.5.95; the installer prints it too): whether LinBPQ's `NodeDebuglog_YYMMDD.log` is in its logs folder for Admin → Node Debug. *Found* (with how many days are kept); *not found* is only a note (nothing else depends on it): LinBPQ writes the file only from version 6.0.25.40 (September 2026), and when LinBPQ's messages are in the system log instead (older LinBPQ, `journalctl -t LINBPQ`) the check says so (patch 1.6.1-p28); a warning if the web server can't read it or nothing has been written for 48 hours.

**When the web-server template changed** (`nginx-bpq-dashboard.conf`, `bpq-dashboard.conf`), `update.sh` says so but doesn't touch your live site file; the CHANGELOG says what to add.

**A full reinstall** is still possible: run the new version's `sudo bash install.sh`, give the same answers, and answer **Y** to *"Back it up and reinstall fresh?"*. Your database is kept; `config.php` is written new, so re-apply optional settings (Step 10) from the old `config.php` in `/var/www/bpq-dashboard.backup-<date>`.

**Coming from an older version?** These one-time steps bring earlier history into features added since then. Each is safe to run again. Use your real backup folder name and callsign (`W` is the web folder):

```bash
W=/var/www/bpq-dashboard
```

- **Email Client folders kept in files** (`data/messages/*.json`, versions before July 2026): copy them from the backup and import them into the database. The JSON files are only read, never deleted.
  ```bash
  sudo cp -a /var/www/bpq-dashboard.backup-<date>/data/messages $W/data/
  sudo chown -R www-data:www-data $W/data/messages
  sudo -u www-data php $W/migrate-json-to-db.php
  ```
- **System Logs history** (the page reads the database since v1.5.13). Add `--dry-run` first to see what it would load; a year of logs can take several minutes:
  ```bash
  sudo -u www-data python3 $W/scripts/parse-system-logs.py --logs-dir $W/logs --backfill --verbose
  ```
- **RF Connections forwarded messages**: label older messages as RF (VARA) or not, for the Forwarding Partners tiles. Use the number of days your BBS logs go back:
  ```bash
  sudo -u www-data python3 $W/scripts/parse-vara-log.py --bbs-log-dir $W/logs --my-callsign W1AW --rescan-messages-days 365
  ```
- **Message text** for messages already in the database: `sudo -u www-data php $W/scripts/fetch-message-bodies.php --backfill`
- **Forwarded Messages delivery status** (Via, Status, Received; added 2026-10-06): installers before 2026-10-25 didn't load this migration. Load it once (safe to repeat), then re-scan with the `--rescan-messages-days` line above:
  ```bash
  sudo mysql bpqdash < sql/2026-10-06-rf-messages-delivery.sql
  ```
  (`bpqdash` is the database name from `config.php`; run it in the unzipped folder.) System Audit lists any update your database still lacks.
- **Telnet and VARA pages, NetROM list** (2026-10-25): the reinstall writes the new site file and the new scripts read `config.php`. If you had edited `scripts/bpq-vara-daemon.py` or `bpq-nodes-api.php` by hand, check `config.php`'s `bbs` login and `station.node` (and `vara.bpq_port` if your VARA port isn't found), then `sudo systemctl restart bpq-vara`. Both pages now ask for the admin login.
- **NTS Report login and power switch (2026-10-27):** the reinstall writes the new site file, which puts `nts-forwarding-report.php` behind the admin login; with a hand-made site file the report answers "needs the dashboard admin login" until you add it to the login locations (compare `nginx-bpq-dashboard.conf`). If Rig Status showed your power switch without a `smartplug` section in `config.php` (the old built-in `192.168.1.100`, `admin`/`admin`), add the section with those values.
- **VARA HF log on Debian 12 / Ubuntu 24.04 (2026-10-27):** rsyslog there writes timestamps the parsers didn't read, so RF Connections stayed empty; the new `vara-logger.sh` converts them — after updating, `sudo systemctl restart vara-logger`. If the installer never asked you about the VARA HF log receiver, set it up with §10.11 steps 1–3.
- **v1.5.19 (from 1.5.18 or earlier):**
  - The dashboard's own logs move to `/var/log/bpq-dashboard/`. A reinstall creates it; by hand: `sudo mkdir -p /var/log/bpq-dashboard /var/lib/bpq-dashboard && sudo chown www-data:www-data /var/log/bpq-dashboard /var/lib/bpq-dashboard && sudo chmod 750 /var/log/bpq-dashboard /var/lib/bpq-dashboard`, then restart `bpq-telnet` and `bpq-vara`. Older log files stay in `logs/`; the Log Viewer shows them until the new ones fill.
  - Optional pages: an existing `config.php` has no `'pages'` section, so every page stays on. Add one to hide pages you don't use (Maintenance → *Optional pages*). If an earlier install left Rig Status / RF Power Monitor out (no flrig), they come back as files but stay hidden while `'radio' => ['enabled' => false]`.
  - `vara-validator`: the new unit runs as `www-data` from the dashboard folder and reads `config.php 'vara_validator'` (§10.9). If you run the old copy in `/usr/local/bin`, keep it until you have copied your settings into `config.php`.
  - The Maintenance page's *Change admin password* needs the helper in `/usr/local/sbin` and its sudo rule (§11, *Configure sudoers*); a reinstall offers both.
- **Apache installs from before 2026-10-25:** the installer didn't hook PHP-FPM into Apache, so PHP pages were sent as text and nothing that reads data worked. Re-running the installer fixes it; by hand: `sudo a2enmod proxy_fcgi setenvif proxy proxy_http proxy_wstunnel && sudo a2enconf php*-fpm && sudo systemctl reload apache2`.

---

### Part B — Manual install (experienced users)

These are the same steps the guided installer performs. Paths assume the standard web folder `/var/www/bpq-dashboard`.

**1. Packages**

```bash
sudo apt update
sudo apt install -y nginx php-fpm php-cli php-curl php-mbstring php-xml php-mysql php-sqlite3 php-gd \
    mariadb-server python3 python3-pymysql python3-reportlab python3-websockets \
    python3-requests python3-serial python3-pexpect rsync curl unzip apache2-utils
```

**2. Database** (choose your own password)

```bash
sudo mysql <<'SQL'
CREATE DATABASE IF NOT EXISTS bpqdash CHARACTER SET utf8mb4;
CREATE USER IF NOT EXISTS 'bpqdash'@'localhost' IDENTIFIED BY 'CHOOSE_A_PASSWORD';
GRANT ALL PRIVILEGES ON bpqdash.* TO 'bpqdash'@'localhost';
SQL
for f in sql/2026-07-messages-schema.sql data/rf-connections-schema.sql data/prop-decisions-schema.sql \
         data/sessions-stations-schema.sql data/traffic-schema.sql data/system-logs-schema.sql \
         sql/2026-09-21-rf-messages-medium.sql sql/2026-09-26-message-keep-and-bodies.sql \
         sql/2026-10-06-rf-messages-delivery.sql; do
    sudo mysql bpqdash < "$f"
done
```

Run this from the unzipped folder. All files are safe to re-run. The last three are updates: on a new database they add the columns the base schema doesn't have yet (the delivery-status one is needed for Forwarded Messages' Via/Status columns).

**3. Files**

```bash
W=/var/www/bpq-dashboard
sudo mkdir -p $W
sudo rsync -a --exclude install.sh --exclude .git --exclude private ./ $W/
sudo mkdir -p $W/cache/aprs $W/cache/chat-sessions $W/cache/network $W/data/backups $W/img
echo '{"partners":[]}' | sudo tee $W/data/partners.json >/dev/null
sudo curl -fsSL -o $W/img/aprs-symbols-pri.png https://raw.githubusercontent.com/hessu/aprs-symbols/master/png/aprs-symbols-24-0.png
sudo curl -fsSL -o $W/img/aprs-symbols-alt.png https://raw.githubusercontent.com/hessu/aprs-symbols/master/png/aprs-symbols-24-1.png
sudo bash $W/scripts/fetch-forms.sh $W    # message forms for the Email Client (optional; re-run with --force to update)
sudo chown -R www-data:www-data $W
```

**4. Configuration**

```bash
sudo cp $W/config.php.example $W/config.php
sudo nano $W/config.php
sudo chown www-data:www-data $W/config.php && sudo chmod 640 $W/config.php
```

At minimum, set:

| Setting | Description | Example |
|---|---|---|
| `station.callsign` | Your callsign | `'W1AW'` |
| `station.node` | Your BPQ node (callsign-SSID) | `'W1AW-4'` |
| `station.grid` | Grid square. Public pages (RF Connections map) show the **centre of this square**, never your exact position | `'FN31PR'` |
| `station.hub` | Optional: your VARA HF hub SSID; enables band/frequency correlation from your own BBS log | `'W1AW-7'` |
| `station.lat` | Latitude (exact; used server-side only, never published) | `41.7148` |
| `station.lon` | Longitude (exact; used server-side only, never published) | `-72.7272` |
| `features.bbs_write` | `false` makes the Email Client read-only: Send, Forward and Kill are refused (NWS posting has its own `features.nws_post`) | `true` |
| `cors.allowed_origins` | Other web sites allowed to call the dashboard from a browser. Leave empty unless you need it; the dashboard's own pages don't | `['https://club.example.org']` |
| `map.carto_key` | Free CARTO key for the APRS map tiles (see Part A, Step 10 — *Get a CARTO map key*). Without it the map is stamped "API KEY REQUIRED" | `'cb1_xxxx_x_…'` |
| `paths.linbpq` | Your LinBPQ directory (`bpq32.cfg`, `WP.cfg`, `linmail.cfg`) | `'/home/linbpq'` |
| `logs.vara_file` | Your VARA log file name inside `paths.logs`, or a full path (the TPRFN download uses `/var/log/bpq-dashboard/<call>.vara`) | `'w1aw.vara'` |
| `bbs.host` | LinBPQ host | `'127.0.0.1'` |
| `bbs.port` | LinBPQ telnet port | `8010` |
| `bbs.user` | Your BPQ sysop user | `'W1AW'` |
| `bbs.pass` | Its password. Also the password for the VARA page, the Rig page controls and the partners editor | `'mypassword'` |
| `aprs.callsign` / `aprs.passcode` | APRS-IS login; passcode `-1` = receive only | `'W1AW-1'` / `'12345'` |
| `qrz.username` / `qrz.password` | Optional QRZ XML login for map locations | |
| `messages.bulletin_text` | Which bulletins' text the server saves: `all`, `pinned`, `none` | `'all'` |
| `nws.post_destination` | Default address for NWS page posts; empty = `WX@<nws.auto_post.area>`, else `WX@ALLUS`. A callsign address is sent as `SP`, anything else as a bulletin (`SB`) | `'WX@ALLUS'` |
| `nws.auto_post` | Automatic Warning/Watch bulletins (`nws-auto-post.timer`, §10.4) | `enabled => false` |
| `smartplug` | Optional network power switch for Rig Status: `host`, `user`, `pass`, `outlet` (§10.7). `host` empty = none; nothing is contacted | `'host' => ''` |
| `radio.flrig_host` | flrig host IP | `'192.168.1.100'` |
| `radio.flrig_port` | flrig XML-RPC port | `12345` |
| `radio.settings_panel` | v1.5.66: `false` hides Rig Status' **Radio settings** card. Not needed otherwise: the card only appears when flrig reports a Yaesu FTdx-3000 | not set (`'auto'`) |
| `radio.enabled` | `false` when flrig was skipped: Rig Status and RF Power Monitor hidden from the menu, no history poller | `true` |
| `pages` | Optional pages (v1.5.19): `telnet`, `chat`, `aprs`, `vara`, `vara_validator`; `false` hides the page from the menu (install its helper only for pages that are `true`). Missing = on | `['chat' => false, 'aprs' => false]` |
| `paths.app_logs` | Where the dashboard writes its own logs (v1.5.19; must exist and be writable by the web user) | `'/var/log/bpq-dashboard'` |
| `vara_remote` | VARA HF log downloaded from the TPRFN server (§10.11): `enabled`, `url` | `['enabled' => true, 'url' => 'https://<TPRFN server>/w1aw.vara']` |
| `vara_validator` | VARA callsign check settings (§10.9) | |
| `radio.bpq_radio` | bpq32.cfg RADIO number for the Rig page scan list; `0` = the block with an FLRIG line | `0` |
| `radio.max_power` | Highest TX power (W) the Rig page may set; `0` = the radio's maximum | `50` |
| `radio.min_power` / `radio.model` | Lowest TX power (default 1); force a radio profile instead of auto-detect | `5` / `'FTdx3000'` |
| `security_mode` | `'public'` for an internet-facing site with no login in front (Section 11) | `'local'` |
| `ssl_domains` | Domains to monitor for cert expiry (optional) | `['bpq.example.com']` |

Put the database name, user and password from step 2 in the `'db'` section. Alternatively, put them in `db-config.php` (copy `db-config.php.example`), which takes priority.

**5. Link the BPQ logs**

Link LinBPQ's **logs** folder. Never link the whole LinBPQ folder: `bpq32.cfg` holds your passwords.

```bash
sudo rm -rf $W/logs
sudo ln -s /path/to/linbpq/logs $W/logs
sudo mkdir -p /var/log/bpq-dashboard /var/lib/bpq-dashboard     # the dashboard's own logs; kept copies (v1.5.19)
sudo chown www-data:www-data /var/log/bpq-dashboard /var/lib/bpq-dashboard
sudo chmod 750 /var/log/bpq-dashboard /var/lib/bpq-dashboard
```

LinBPQ inside a home folder (Ubuntu 21.04+, Mint 21+)? Give the web server access as in §12, *LinBPQ in a home folder*, then check: `sudo -u www-data ls /path/to/linbpq/logs | head -3`.

**6. Web server**

For a LAN-only server, the simplest safe choice is to let `install.sh` write it. By hand, start from `bpq-dashboard.conf` (HTTPS, public-facing) and keep **all** of its `return 403` blocks. They stop `scripts/`, `data/`, `.sql`, backup files and anything in `logs/` other than log files from being downloaded. The template protects `/admin/` with the password file `/etc/nginx/.bpq-mgmt-auth`. Create it:

```bash
sudo htpasswd -cB /etc/nginx/.bpq-mgmt-auth admin
sudo chown root:www-data /etc/nginx/.bpq-mgmt-auth
sudo chmod 640 /etc/nginx/.bpq-mgmt-auth
```

The last two lines matter: `htpasswd -c` makes the file readable by root only, and nginx's workers (user `www-data`) then can't read it, so every admin page answers **500**.

Both templates name PHP 8.3's socket (`fastcgi_pass unix:/run/php/php8.3-fpm.sock;`). Use your own version's socket — `ls /run/php/` shows it, for example `php8.5-fpm.sock` — and always the versioned name, not `php-fpm.sock`:

```bash
ls /run/php/
SITE=/etc/nginx/sites-available/bpq-dashboard     # your site file
sudo sed -i 's|php8.3-fpm.sock|php8.5-fpm.sock|g' $SITE   # your version
```

**On a machine that already runs nginx for other sites** (a reverse proxy, K5DAT's case): don't replace its default site. Either add the dashboard as its own `server { }` block with its own `listen` port or `server_name` (from `nginx-bpq-dashboard.conf`, without `default_server`), or run it under Apache on another port and forward to it. Apache on port 8080, reachable only through your nginx:

```bash
sudo apt install -y apache2 libapache2-mod-fcgid      # if port 80 is nginx's, Apache's first start fails until the next lines
sudo sed -i 's/^Listen 80$/# Listen 80/' /etc/apache2/ports.conf
echo 'Listen 127.0.0.1:8080' | sudo tee -a /etc/apache2/ports.conf
sudo a2dissite 000-default
```

then write the site as `install.sh` does (its Apache block, with `<VirtualHost 127.0.0.1:8080>`), and in your nginx's server block for the dashboard's host name:

```nginx
location /     { proxy_pass http://127.0.0.1:8080; proxy_set_header Host $host;
                 proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for; proxy_read_timeout 120s; }
location /ws/  { proxy_pass http://127.0.0.1:8080; proxy_http_version 1.1;
                 proxy_set_header Upgrade $http_upgrade; proxy_set_header Connection "upgrade"; proxy_read_timeout 7200s; }
```

The guided installer (v1.5.19) does all of this when you choose Apache and port 8080 on such a machine, backs up `/etc/nginx` and writes the proxy block to `/root/bpq-dashboard-reverse-proxy.txt`. Give the dashboard its own host name or port: a sub-path such as `/dashboard/` doesn't work.

Both templates have the `/ws/telnet` and `/ws/vara` blocks: `nginx-bpq-dashboard.conf` puts them and the two pages behind the admin login, like the installer; `bpq-dashboard.conf` limits `/ws/telnet` to private addresses and puts `/ws/vara` behind the admin login as well.

**7. PHP time limit**

```bash
for d in /etc/php/*/fpm/conf.d; do printf 'max_execution_time = 90\n' | sudo tee $d/99-bpq-dashboard.ini; done
sudo systemctl restart 'php*-fpm'
```

**8. Schedule the log parsers and the bulletin clean-up**

Replace `W1AW` with your callsign:

```bash
sudo mkdir -p /var/log/bpq-dashboard && sudo chown www-data:www-data /var/log/bpq-dashboard
sudo tee /etc/cron.d/bpq-dashboard >/dev/null <<'CRON'
*/5 * * * * www-data /usr/bin/python3 /var/www/bpq-dashboard/scripts/parse-vara-log.py --bbs-log-dir /var/www/bpq-dashboard/logs --my-callsign W1AW >> /var/log/bpq-dashboard/parse-vara-log.log 2>&1
*/5 * * * * www-data /usr/bin/python3 /var/www/bpq-dashboard/scripts/parse-traffic-report.py --days 8 >> /var/log/bpq-dashboard/parse-traffic-report.log 2>&1
*/5 * * * * www-data /usr/bin/python3 /var/www/bpq-dashboard/scripts/parse-system-logs.py >> /var/log/bpq-dashboard/parse-system-logs.log 2>&1
CRON
for u in bulletin-retention.service bulletin-retention.timer message-bodies.service message-bodies.timer forwarding-review.service forwarding-review.timer; do
  sed "s|/var/www/bpq-dashboard|$W|g" $W/$u | sudo tee /etc/systemd/system/$u >/dev/null
done
sudo systemctl daemon-reload && sudo systemctl enable --now bulletin-retention.timer message-bodies.timer forwarding-review.timer
sudo -u www-data python3 $W/scripts/parse-traffic-report.py --backfill     # load the Traffic reports already there, once
```

Log rotation for the dashboard's own logs (v1.5.19):

```bash
printf '/var/log/bpq-dashboard/*.log {\n    weekly\n    rotate 8\n    compress\n    delaycompress\n    missingok\n    notifempty\n    copytruncate\n}\n' | sudo tee /etc/logrotate.d/bpq-dashboard
```

`message-bodies.timer` saves the text of new BBS messages to the database every 5 minutes, whether or not the Email Client is open (BPQ can remove bulletins within days). Bulletins: `'messages' => ['bulletin_text' => 'all']` in config.php; `'pinned'` saves only groups pinned 📌, `'none'` none. To fetch text for messages already in the database once: `sudo -u www-data php $W/scripts/fetch-message-bodies.php --backfill`.

**Keeping the BBS log small (v1.5.40).** BPQ writes every line it sends to the BBS log, and BPQ's `LB` command sends the whole bulletin list. On a busy hub that's well over a thousand lines a run, which made the log 40–50 MB a day. So most runs list only the newest messages with `LL 100` (keeping the bulletins), and a full `LB` happens once a day to catch anything older. To change the numbers: `'messages' => ['bulletin_list_recent' => 100, 'bulletin_full_list_hours' => 24]`. If more than about 100 messages of all types arrive between two runs (5 minutes), raise `bulletin_list_recent`. Each run's summary line shows which listing it used (`B:… (LL 100)` or `(LB)`).

**v1.5.90: only new messages.** Even `LL 100` put 100 lines in the BBS log every 5 minutes (about 29,000 a day), which buried the forwarding sessions. Now a normal run sends `LL 25` (`list_quick`), remembers the highest message number it has seen, and sends `LL <bulletin_list_recent>` only when all 25 are new (more may have arrived) or when the last run left messages unread. The daily full `LP` / `LT` / `LB` still catches anything missed. State: `cache/message-bodies-listing.json`. To change: `'messages' => ['list_quick' => 25]` (10–200).

`--days 8` matters: some BPQ versions write the traffic report weekly rather than daily.

**9. Helper services** (only for the pages you use; set the others to `false` in `config.php 'pages'`)

```bash
sudo cp $W/bpq-telnet.service $W/bpq-chat.service $W/bpq-aprs.service $W/bpq-vara.service $W/vara-logger.service /etc/systemd/system/
sudo cp $W/rig-history-poller.service /etc/systemd/system/     # only with flrig
sudo systemctl daemon-reload
sudo systemctl enable --now bpq-telnet bpq-chat bpq-aprs bpq-vara vara-logger   # leave out the ones you don't use
sudo systemctl enable --now rig-history-poller                  # only with flrig
```

Station → Modems (v1.5.97–99) also needs its relay socket (it starts the relay only while the page is open), and, for pictures of modem windows, the helper and its sudo rules from §11 plus `x11-utils` / `x11-apps` where a desktop runs:

```bash
sudo cp $W/bpq-modem-relay.service $W/bpq-modem-relay.socket /etc/systemd/system/
sudo systemctl daemon-reload && sudo systemctl enable --now bpq-modem-relay.socket
sudo apt install x11-utils x11-apps                              # only on a station with a desktop (VARA under Wine)
```

The service files run the daemons from `$W/scripts/` (`vara-logger` runs `$W/vara-logger.sh` as root, because it reads `/var/log/syslog`). Don't copy the scripts elsewhere. Edit `$W/vara-logger.sh` so `OUTPUT_FILE` names your `<callsign>.vara` file. The Telnet and VARA pages need the `/ws/telnet` and `/ws/vara` blocks from `nginx-bpq-dashboard.conf` (Part A, Step 9 explains what they do).

**10. Check** with `install-check.php`, as in Part A, Step 8.

---

## 5. Testing Your Installation

Visit `http://YOUR_SERVER_IP/install-check.php` and log in with your admin username and password. It checks:

- every dashboard page, API and script is present (the Rig pages only when flrig is set up)
- `config.php` values are filled in, including the APRS, CARTO, CORS and radio settings
- the logs folder is readable and the cache, data and YAPP folders writable
- PHP, its extensions and the database work; the tables exist; the Python modules are installed; the log parsers are scheduled
- the services are installed and running
- the web-server site file serves this folder, the admin folder and the station-acting pages are behind the login, and the login reaches PHP
- LinBPQ is reachable, with mail and chat enabled, and the FLRIG `RADIO` block can be read

Each failure shows the command that fixes it. `health-check.php` (same login) is a shorter diagnostic that also tries a BBS login; it runs from the command line too: `sudo -u www-data php /var/www/bpq-dashboard/health-check.php`. After the first day, run **System Audit** (Admin → Audit) as well.

---

## 6. Dashboard Pages Reference

> **Core vs. optional:** the pages below work once Section 4 is done. The forwarding tools, the callsign validator and the other extras in Section 10 are add-ons; skip the ones you don't need.

The **User Guide** describes every page in detail. In short, with what each needs on the server:

| Page | Address | Login | Needs |
|---|---|---|---|
| RF Connections (home) | `/` or `/bpq-rf-connections.html` | none (saving partners/locations: admin) | `vara-logger` or `vara-remote.timer` (§10.11), `parse-vara-log.py`, BBS logs |
| Traffic Report | `/bpq-traffic.html` | none | `Traffic_*.txt`, `parse-traffic-report.py` |
| System Logs | `/bpq-system-logs.html` | none | BBS/TCP/CMS logs, `parse-system-logs.py`; optional `nodes-rtt.sh` (§10.12) |
| Connect Log | `/bpq-connect-log.html` | none | `ConnectLog_*.log` (`LogAllConnects=1` in `bpq32.cfg`) |
| Messages | `/bpq-email-monitor.html` | none (reading bulletins: admin) | BBS and TCP logs |
| Forwarding Review | `/admin/forwarding-review.html` | admin | `forwarding-review.timer`, BBS logs, `linmail.cfg` (read as root) |
| Forwarding Check | `/admin/forwarding-check.php` | admin | `data/forwarding-review.json` (routes, radio, bbs: saved by the Forwarding Review) |
| Email Client | `/bbs-messages.html` | admin | database, `bbs` login in `config.php`, `message-bodies.timer`, `bulletin-retention.timer` |
| NWS Weather | `/nws-dashboard.html` | none (posting: admin) | api.weather.gov; `bbs` login for posting |
| Chat Client | `/bpq-chat.html` | admin | `bpq-chat` |
| APRS Map | `/bpq-aprs.html` | none (sending, BBS info: admin) | `bpq-aprs`, `aprs` and `map` in `config.php` |
| VARA HF Terminal | `/bpq-vara.html` | admin + BBS password | `bpq-vara` (`bbs` login, VARA port from `bpq32.cfg` or `vara.bpq_port`), flrig, `RADIO 2` FLRIG block in `bpq32.cfg` |
| Telnet Client | `/bpq-telnet.html` | admin + your BPQ login | `bpq-telnet`; `bpq-nodes-api.php` for the nodes list (`bbs` login, `station.node`) |
| Rig Status | `/rig-status.html` | none (controls: BBS password) | flrig; optional `smartplug` |
| RF Power Monitor | `/rf-power-monitor.html` | none | flrig, `rig-history-poller` |
| BBS Mail (the Email page where the mail store is set up) | `/admin/bbs-mail.html` | admin | the mail store (§10.19), `bbs-mail-sync.timer` |
| Maintenance, Firewall Status, Log Viewer, System Audit, Audio Map, LinBPQ Status, Node Debug, Modems | `/admin/…` | admin | sudo rules (§11) for Firewall/Audit, *Change admin password*, the Audio Map's program list, LinBPQ Status and the Modems page's window pictures; Modems also uses `bpq-modem-relay.socket` and, for pictures, `x11-utils` / `x11-apps` |
| Install Check, Health Check | `/install-check.php`, `/health-check.php` | admin | — |

Chat, APRS Map, VARA HF Terminal, Telnet Client, Rig Status and RF Power Monitor are **optional pages** (v1.5.19): switched off in `config.php 'pages'` (or `'radio' => 'enabled'`) they are hidden from the menu and their helper isn't needed.

All admin pages live in `/admin/`; one web-server login protects the folder, its APIs, Install Check and Health Check, and the PHP refuses the station-acting endpoints unless that login was checked.

---

## 7. The Shared Navigation & Day/Night Theme

Every page loads the same menu from `_nav.html` (through `bpq-nav-loader.js`): **📡 BPQ Dashboard** (home), 13 page links (RF, Traffic, System, Connects, Messages, Email, Weather, Chat, APRS, VARA, Telnet, Rig, RF Power), **📖 Guide** (the User Guide PDF), the **Admin** menu (Maintenance, Firewall, Logs, Audit), the UTC and local clocks and the 🌙/☀️ theme button; on the admin pages also **⚙** (Dashboard Settings, §10.2). On phones the links fold behind ☰. The installer removes the Rig and RF Power links when flrig is skipped.

The theme follows the device's light/dark setting until you choose; the choice is kept per browser (`bpq-dark-mode`). The Telnet and VARA terminal areas and the RF Power meter stay dark on purpose.

> **After changing the menu:** browsers cache it. Raise `NAV_VERSION` in `bpq-nav-loader.js` and the `?v=` on every page's `bpq-nav-loader.js` script tag to the same value (System Audit flags pages that differ); users then see the change after one Ctrl+Shift+R. The 📖 Guide link names the PDF file, so update it with each version.

---

## 8. YAPP File Transfer

YAPP (Yet Another Packet Protocol) is a file transfer protocol used by BBS networks to move binary files over packet radio. The dashboard now supports YAPP directly in the browser via the **Telnet Client** page.

### How to receive a file

1. Open the **Telnet Client** page, click **BPQ Node** in the sidebar and log in at BPQ's `user:` / `password:` prompts
2. Click the **📁 Files** button under the terminal, next to **Send ↵** (it's active once you're connected)
3. Click **⚡ Switch to file-transfer mode**. It reconnects on the FBB port (`FBBPORT=` in `bpq32.cfg`, 8011 by default) with the login you just typed, enters the BBS and lists its files. *(YAPP needs the FBB port because it's a binary protocol; the standard telnet port changes some bytes.)*
4. **Click any file** in the list. The dashboard arms the receiver and types `YAPP <filename>` for you
5. The progress bar shows speed and time left
6. When complete, click **⬇ Save** to save the file. Recent downloads stay listed in the panel

### How to send a file

1. Switch to file-transfer mode as above (you're at the BBS prompt)
2. **⬆ Upload to BBS** tab → drop a file on the box or click to choose one (10 MB cap)
3. Click **⬆ Send to BBS**. There's no command to type: a BPQ BBS recognises the upload by itself and saves it in its `Files` folder. The panel warns first if the BBS already has a file of that name (BPQ won't overwrite it) and shows BPQ's message if it refuses
4. After the data is handed to the node, the panel shows *waiting for the BBS to confirm* while it goes out on air

### Where files are stored

Received files land in `/var/www/bpq-dashboard/yapp-files/` on the server with the **real filename from the YAPP header**, prefixed by a timestamp (e.g. `20260524-191234-update-bpq`).

The System Audit page reports the folder's size and warns from 500 MB.

For cleanup:

```bash
# Delete YAPP files older than 30 days
find /var/www/bpq-dashboard/yapp-files/ -mtime +30 -type f -delete
```

### Troubleshooting YAPP

**The file list is empty or says you're at the node prompt** — enter the BBS first (the panel's *Enter BBS* link, or type `BBS`), then list the files again.

**File-transfer mode says the login was refused** — it uses the BPQ user name and password you typed in that tab (or the ones you enter in the panel), not `config.php`. Check them against your `USER=` line in `bpq32.cfg`.

**Transfer stops** — a transfer is stopped only when nothing at all arrives for 2 minutes (an upload also allows for the file's time on air while the BBS confirms). If that happens the link has dropped or is too poor.

**Upload refused** — BPQ won't overwrite an existing file, and has its own size limit; the panel shows BPQ's message.

Received files whose names could run on the web server (`.php`, `.html`, `.svg`, `.js` …) are stored as `name_ext.bin`; the Save link restores the original name. The folder is behind the admin login.

---

## 9. VARA HF Terminal Setup

The VARA HF Terminal lets you make keyboard-to-keyboard HF radio connections from your browser.

### Requirements

- VARA HF modem software running (Windows PC connected to your radio, or Wine on Linux: §10.15)
- flrig running and connected to the radio (on this server or another computer; `radio` in `config.php`)
- A VARA HF port in `bpq32.cfg` (`DRIVER=VARA`)
- An FLRIG **`RADIO 2`** block in `bpq32.cfg`: the page retunes by rewriting that block (frequency changes and the End Session restore currently handle `RADIO 2` only), and `www-data` must be able to write `bpq32.cfg`
- The `bpq-vara` service running (`sudo systemctl enable --now bpq-vara`); the installer's site file passes its `/ws/vara` connection through, behind the admin login

### Configure the service

The service reads `config.php` (through `scripts/print-bbs-config.php`, like the chat service):

| Setting in `config.php` | Used for | Default |
|---|---|---|
| `bbs` host, port, user, pass | BPQ telnet login. Use a BPQ user whose default application is the BBS: the service goes BBS → `NODE` → `ATT`, and a user that lands straight at the node may not be allowed to `ATT` | — |
| `vara.bpq_port` | BPQ port number of the VARA HF port | `0` = the first `DRIVER=VARA` port in `bpq32.cfg` that isn't VARA FM (its `PORTNUM=`, or its position) |
| `vara.user`, `vara.pass` | A different BPQ login just for the VARA terminal | unset = the `bbs` login |

```bash
sudo systemctl restart bpq-vara
sudo journalctl -u bpq-vara -n 5      # "BPQ telnet … as <user>; VARA HF = BPQ port N (from …)"
```

If the login isn't set or no VARA port is found, the service stops at start-up with a `FATAL:` line saying what to set.

The page's own login is `bbs.pass` from `config.php`. *Request access* on the login box (and on the Chat page) has the server e-mail `station.email`; the address isn't shown to visitors. That needs a working mail setup on the server (PHP `mail()`, e.g. a sendmail-compatible relay); with none, or with `station.email` empty or an `example.com` address, the page says the request couldn't be sent. One request per address every 10 minutes (`cache/access-requests.json`).

### Using the VARA HF Terminal

See the User Guide, Section 7: five quick-frequency buttons (fixed in this release), any other frequency typed in MHz (ITU Region 2 data bands only; set when you press Connect), bandwidth BW500/BW2300/BW2750, **D** to drop the link and keep the port, **End Session** to release the port and restore the scan schedule.

### 9b. Supported Radios — flrig Profiles

BPQ Dashboard communicates with your radio through flrig, which acts as a universal bridge. This means it works with Yaesu, Icom, Kenwood, Elecraft, and other radios without hardware-specific code.

When the VARA HF Terminal or Rig Status page starts, the server asks flrig for the radio's name (`rig.get_xcvr`) to automatically detect your radio model. You can also force a specific profile by setting `model` in the `radio` section of config.php.

Built-in profiles (each sets the right data mode for VARA): **Yaesu** FTdx3000, FTdx10, FTdx101, FT-991, FT-710, FT-891, FT-450, FT-897, FT-857 · **Icom** IC-7300, IC-7610, IC-705, IC-7100, IC-7600, IC-7700, IC-7800, IC-9700, IC-7200 · **Kenwood** TS-590, TS-890, TS-2000 · **Elecraft** K3, KX3, K4. Matching ignores case, dashes and spaces and takes the longest name that fits, so an FTdx101D uses the FTdx101 profile, a K3S the K3, an IC-7300MK2 the IC-7300 and an FT-991A the FT-991. A radio with no profile still shows frequency, power and SWR; the dashboard just never switches its mode. Power, SWR and S-meter readings work whichever reply format your radio's flrig driver uses.

> **Important:** flrig must be running and showing your radio model in its title bar AND actively reading frequency before the dashboard can use it. Without flrig, the Rig Status page shows offline and the VARA HF Terminal can't QSY.

> **Installer note:** `install.sh` (Step 9) installs and configures flrig for you — either locally with a systemd service (flrig has no native headless mode, so this runs it under Xvfb) if the radio is connected to the same machine, or just records the host/port if flrig runs elsewhere. Either way, one manual step remains: on a local install, you still need to pick your radio model and confirm it's reading frequency via flrig's own GUI once (over `ssh -X`) before the unattended service can use it — the installer prints the exact steps at the end of that step.

---

## 10. Optional Features

### 10.1 Connect Watchdog

`scripts/connect-watchdog.py` (rewritten in v1.5.35) stops LinBPQ calling a hub over and over when it isn't answering, and tries it again later.

- **Which partners:** the ones on RF Connections → **RF Forwarding Partners** (`data/stations/partners.json`). Each partner's call is matched to its forwarding block in `linmail.cfg` by name: `N3MEL-2` uses the block `N3MEL` (or `N3MEL-2` if that's what the block is called). A partner with no matching block isn't watched.
- **What counts as a failed attempt:** in BPQ's BBS log, an outgoing attempt starts at `Connecting to BBS N3MEL` and includes the `ELSE` steps of the same ConnectScript. It **succeeded** if the partner answered (its SID such as `[BPQ-6.0.24.1-B1FWIHJM$]`, the B2/FBB lines `FS` / `FF` / `FQ` / `FA` / `FC`, or `Connected to …`), even when there was no mail to pass. It **failed** only if it really went on the air and got no answer: a failure message from the modem or node (`VARA} Failure with N3MEL-2`, *Can't connect*, *Timeout*…), or the connect command went out and 20 seconds or more passed with no answer (v1.5.38).
- **Not counted (v1.5.38):** `Connecting to BBS N4SFL` followed by `N4SFL Disconnected` in the same second. The ConnectScript had nothing to do at that time (for example, outside its `TIMES` window) or LinBPQ had just started, so nothing went on the air.
- **Not counted (v1.5.37):** an attempt that only failed because your own port was busy (`Error - Port in use`, typically while another partner's session is ending; since v1.5.96 also `Error - Port Suspended`, e.g. just after LinBPQ starts) or the channel was busy. That isn't the partner's fault, so it counts neither for nor against it.
- **The partner calling you counts as good:** BPQ logs those sessions under the partner's full call (`KK4DIV-1`, `N4SD-11`). The watchdog matches them on the base call, so a hub that keeps calling you in isn't paused just because your calls to it missed.
- **What it does:** after **2 failed attempts in a row** it sets `Enabled = 0` for that partner (BPQ stops calling it; its mail waits in the queue) for **6 hours** (the default; set in ⚙ Dashboard Settings → Watchdog since v1.5.90), then `Enabled = 1` again, and counting starts over. A good session, whether you called the partner or it called you, resets the count. You get a BBS message on each pause and resume.
- **Back early (v1.5.38):** if a paused partner has a good session with you during the pause (usually it calls you), the pause ends at the next run, within 5 minutes, with a *"forwarding resumed early"* message.
- **Held until heard from (patch 1.6.1-p64):** a partner paused again with no contact since its last pause (by default the 2nd pause in a row) is not tried again after 6 hours: it stays paused until it contacts your BBS (any good session, RF or internet, usually the partner calling you), at most **7 days**, then it is tried again. The BBS message says *"paused until it calls in"*; RF Connections shows ⏸ *Paused until it calls in*. Any good session resets the count. Settings: `hold_after` (pauses in a row, 0 = off) and `hold_max_days` (1–30), in ⚙ Dashboard Settings → Watchdog or `config.php`. A partner that never calls you (it relies on you to call it) is tried again only after the longest hold, so keep that short for such partners or add them to *Never pause*.
- **LinBPQ restarts:** LinBPQ reads `linmail.cfg` only when it starts, and writes its own copy when it stops. So each change is: stop LinBPQ, edit, start LinBPQ (a few seconds; sessions in progress are dropped). All changes due in one run share one restart, and a run is put off while a forwarding session is in progress. The previous file is kept as `linmail.cfg.watchdog.bak`. `cache/linmail.lock` makes the watchdog, the propagation scheduler and the storm monitor take turns.
- **Left alone:** a partner you switched off yourself (`Enabled = 0` that the watchdog didn't set). If you turn a paused partner back on by hand, the watchdog notices and clears its pause.
- **Shown on:** RF Connections' forwarding partner rows (⏸ *Paused until HH:MMZ*, ⚠ *N failed attempts*), Maintenance → *Connect Watchdog*, System Audit (running, paused partners, unmatched partners) and the Log Viewer (*Forwarding tools*). Troubleshooting: §12 *Forwarding to one partner stopped*.

**Settings** (v1.5.90): easiest in **⚙ Dashboard Settings → Watchdog** on any admin page (BBS password needed to save). Saved there (`data/settings.json`), they override `config.php`; until then `config.php` and the defaults apply, and the tab shows what the watchdog last used. Changes apply on the next run; a pause already running keeps its end time.

**Choosing the pause length:** longer than the partner's forwarding interval, or the pause saves no calls. With hourly forwarding (`FwdInterval = 3600`), 2–3 hours stops calls to a station that is off the air while mail waits no longer than that; keep 6 or more for partners forwarded every few hours or that go off the air for days. A partner calling you ends a pause early anyway.

Or in `config.php` (`notify_to` only here):

```php
'watchdog' => [
    'fail_count'  => 2,      // failed attempts in a row before a pause
    'pause_hours' => 6,      // how long a pause lasts
    'notify'      => true,   // BBS message on pause / resume
    'notify_to'   => '',     // default: station.callsign
    'exclude'     => [],     // partners never to pause, e.g. ['K7EK'] (RMS is never paused, v1.5.77)
    'batch_mins'  => 90,     // v1.5.81: a resume waits / is brought forward up to this long to share a restart (0 = off)
    'hold_after'  => 2,      // p64: paused this many times in a row with no contact: stay paused until it calls in (0 = off)
    'hold_max_days' => 7,    // p64: ... at most this many days
],
```

**Fewer restarts** (v1.5.81): a pause that's over waits up to `batch_mins` for another change, so two changes share one LinBPQ restart; when a restart happens, pauses ending within `batch_mins` end with it. No restart is made while the radio is in use (any open BBS session, or a Mercury or Data2G call in progress): the change waits for a later run. Raising `fail_count` to 3 pauses partners less often, at the cost of one more failed call before a pause.

The BBS messages use the `bbs` login in `config.php` (`user` / `pass`), as the pages do.

**Set up:**

1. Make sure RF Connections' forwarding partners list your hubs. Then check what the watchdog sees, which changes nothing:
   ```bash
   sudo python3 /var/www/bpq-dashboard/scripts/connect-watchdog.py --status
   sudo python3 /var/www/bpq-dashboard/scripts/connect-watchdog.py --dry-run
   ```
2. Schedule it in **root's** crontab (`sudo crontab -e`), because it edits `linmail.cfg` and restarts LinBPQ:
   ```
   */5 * * * * /usr/bin/python3 /var/www/bpq-dashboard/scripts/connect-watchdog.py
   ```
   It counts only attempts made after its first run. Its log is `/var/log/bpq-dashboard/connect-watchdog.log`, and its state is `cache/watchdog-state.json`.
3. By hand: `--resume N3MEL` (or `--resume all`) enables a paused partner now, and `--pause N3MEL --hours 6` pauses one. Both restart LinBPQ.

### 10.2 Propagation Scheduler

`scripts/prop-scheduler.py` rewrites your HF forwarding partners' ConnectScripts in `linmail.cfg` from current conditions (NOAA K-index and solar flux), your connection history and time-of-day band models, restarts LinBPQ (`systemctl stop bpq` / `start bpq`) to load them, and sends you a report as a BBS message.

- **Partners:** `data/partners.json` — edit it on the Maintenance page (*Forwarding partners editor*; BBS password). The `PARTNERS` dict in the script is only the fallback when that file is empty.
- **Its own settings** (home position, the BBS login for the report, scoring weights, the LinBPQ service commands) are in the `CONFIG` dict at the top of the script, or in `data/settings.json`, which overrides it. Edit `settings.json` with **⚙ Dashboard Settings** on any admin page (BBS password; User Guide §19). **Save All** writes every tab, so fill in Station and BBS first. Partners listed there replace `data/partners.json`.
- **Database:** read like the log parsers — `db-config.php`, else `config.php` `db` (or `BPQ_DB_*` environment variables). Paths follow the install folder and `config.php` `paths`.
- Try it without changes first: `sudo python3 /var/www/bpq-dashboard/scripts/prop-scheduler.py` (a dry run). `--apply` writes `linmail.cfg`; the previous copy goes to `scripts/prop-backups/`. As with the watchdog, the LinBPQ service commands are in `CONFIG`.

Schedule it in root's crontab (it edits `linmail.cfg` and restarts LinBPQ):

```
0 6 */2 * * /usr/bin/python3 /var/www/bpq-dashboard/scripts/prop-scheduler.py --apply >> /var/log/bpq-dashboard/prop-scheduler-cron.log 2>&1
```

**Optional decision history:** the installer loads the `prop_decisions` table, where the scheduler records each decision (time, Kp/SFI, band). For a manual install: `sudo mysql bpqdash < /var/www/bpq-dashboard/data/prop-decisions-schema.sql`.

### 10.3 Storm Monitor

`scripts/storm-monitor.py` is the fast companion to the scheduler: every hour it checks the planetary K-index and, when a geomagnetic storm builds, moves all HF forwarding partners to 80 m (and suspends a partner entirely above its `suspend_kp`). When conditions recover it restores the scheduler's ConnectScripts. It reads the same `data/partners.json`; its own settings are in the script's `CONFIG` or ⚙ Dashboard Settings (*Storm Mon* tab, `data/settings.json`), as for the scheduler.

```bash
sudo python3 /var/www/bpq-dashboard/scripts/storm-monitor.py --status    # current Kp and state
sudo python3 /var/www/bpq-dashboard/scripts/storm-monitor.py --restore   # put normal schedules back
```

Root's crontab:

```
0 * * * * /usr/bin/python3 /var/www/bpq-dashboard/scripts/storm-monitor.py >> /var/log/bpq-dashboard/storm-monitor-cron.log 2>&1
```

It doesn't post weather bulletins; NWS posting is done from the NWS page (§10.4).

### 10.4 NWS Weather Alerts

The NWS page needs no setup to show alerts. Since patch 1.6.1-p50 the server fetches them from api.weather.gov at most once a minute (`nws-alerts-proxy.php`) and every browser reads that copy, so privacy or ad blockers in a browser can't stop the page (§10.36). Posting an alert to your BBS (**Post to BBS**, **Post All**) goes through `nws-bbs-post.php`, which uses:

- the `bbs` login and `station.callsign` from `config.php`;
- the page's **BBS Destination** box, which starts as `'nws' => ['post_destination' => …]` from `config.php` — if that's empty, `WX@<nws.auto_post.area>`, otherwise `WX@ALLUS`. An address starting with a callsign is sent as a private message (`SP`), anything else (e.g. `WX@GA`) as a bulletin (`SB`) that floods to the BBSs carrying it;
- `features.nws_post` (on by default; forced off in public mode);
- the admin login.

Posts are logged in `/var/log/bpq-dashboard/dashboard.log` (Log Viewer → *Dashboard log*; `logs/dashboard.log` before v1.5.19). `nws-config.php.example` is left over from an older version and isn't read.

**Automatic posting (optional).** `scripts/nws-auto-post.php`, run every 5 minutes by `nws-auto-post.timer`, posts new Warnings and Watches for one state as bulletins (`SB`, through the Email Client's send code and BBS lock). It posts the **first issue** of each alert only (no updates, extensions or cancellations), skips anything that has already ended, never posts the same alert twice (`cache/nws-auto-post-state.json`), and combines a watch that several NWS offices each issued into one bulletin (waiting `watch_hold_minutes` for their pieces). Settings are `'nws' => ['auto_post' => [...]]` in `config.php` (see `config.php.example`); nothing posts until `enabled` is `true` and `area` is a state code. It does not depend on `features.nws_post` or public mode.

The installer asks whether to turn it on, and for your state, the bulletin address and which alerts. It always installs the timer's unit files, and starts the timer only if you said Yes.

| Setting | Installer default | Meaning |
|---|---|---|
| `enabled` | your answer | Nothing posts until `true` (`--dry-run` and `--seed` still work). |
| `area` | your state | 2-letter state or territory code whose alerts are read. |
| `destination` | `WX@` + state | Bulletin address. Empty = `WX@<area>`. Use a flood area your forwarding partners carry, or the bulletins stay on your BBS. |
| `events` | `['Warning', 'Watch']` | Event names ending in these. `['Warning']` = warnings only. |
| `exclude` | `[]` | Exact event names never posted, e.g. `['Red Flag Warning', 'Freeze Warning']`. |
| `watch_hold_minutes` | `10` | Wait for the other NWS offices' pieces of a watch before posting it. `0` = no wait. |
| `max_per_run` | `10` | Upper limit per 5-minute run; the rest go out on the next run. |
| `timezone` | your state's main zone | Time zone of the times printed in the bulletins. |

To turn it on later (or after an upgrade), set `'enabled' => true` and `'area' => 'XX'` in `config.php`. Check what it would post now (`--dry-run` posts and records nothing):

```bash
sudo -u www-data php /var/www/bpq-dashboard/scripts/nws-auto-post.php --dry-run
```

Optionally, mark the alerts already in force as posted, so only new ones go out:

```bash
sudo -u www-data php /var/www/bpq-dashboard/scripts/nws-auto-post.php --seed
```

Start the timer. The first two lines copy its unit files only if the installer didn't (older installs):

```bash
cd /etc/systemd/system
[ -f nws-auto-post.timer ] || sudo cp /var/www/bpq-dashboard/nws-auto-post.{service,timer} .
sudo systemctl daemon-reload
sudo systemctl enable --now nws-auto-post.timer
journalctl -u nws-auto-post -n 20 --no-pager
```

The journal shows one summary line per run. (If your web root is not `/var/www/bpq-dashboard`, use yours in these commands and in the `ExecStart=` line of `/etc/systemd/system/nws-auto-post.service`.) To stop it: `'enabled' => false`, or `sudo systemctl disable --now nws-auto-post.timer`.

"Warning" includes the less urgent ones too (Flood, Freeze, Wind, Heat, Red Flag, Winter Storm …); add any that are too chatty to `exclude`. The NWS page doesn't know what the timer has posted, so don't post the same alerts by hand. System Audit shows a row for the timer when it is switched on.

Log: `logs/nws-auto-post.log` (Log Viewer → *NWS auto-post*).

**Several regions, extra copies, digests, size (p45, asked by N3MEL).** All in `nws.auto_post`, all optional:

| Setting | What it does |
| --- | --- |
| `call_areas` | FCC call districts to cover, e.g. `['1','2','3','4','6','7']`. Each posts to `route_destination` with `{n}` replaced (default `WX@RN{n}BBS`). Districts: 1 CT ME MA NH RI VT; 2 NJ NY; 3 DE DC MD PA; 4 AL FL GA KY NC SC TN VA; 5 AR LA MS NM OK TX; 6 CA; 7 AZ ID MT NV OR UT WA WY; 8 MI OH WV; 9 IL IN WI; 0 CO IA KS MN MO NE ND SD (AK, HI and PR via `routes`). |
| `routes` | More regions of your own: `[['name' => 'PA', 'states' => ['PA'], 'destination' => 'WX@PA']]`. |
| `also` | Extra copies of some events, posted once and listing every area: `[['events' => ['Tornado Watch'], 'destination' => 'WX@USA']]`. Tornado *warnings* are best kept regional (dozens an hour in an outbreak). |
| `immediate` | Event words that always post at once (default Tornado, Severe Thunderstorm, Flash Flood, Hurricane, Tropical Storm, Storm Surge, Extreme Wind, Tsunami, Blizzard, Ice Storm). |
| `digest_times` | e.g. `['06:00','18:00']` (local `timezone`): every other watch/warning goes into one digest bulletin per region listing what is in force, instead of one bulletin each. `[]` (default) = everything posts at once, as before. |
| `changes_every_minutes` | p48: digests list alerts under a heading per state (an alert spanning states appears under each, with that state's areas only; zone names take their state from the UGC codes, which NWS lists in the same order; states outside the region are left out); alerts with the same event and end in a state share a line, identical ones are counted ("2 alerts"); changes bulletins prefix areas with the state (`NC: Cherokee; Clay`). p46, with `digest_times`: between digests, a short bulletin per region listing what is NEW, has a CHANGED END TIME or ENDED/CANCELLED since the last bulletin, at most this often (e.g. `60`) and only when something changed. Nothing is re-sent while it stays the same. `0` (default) = off. |
| `withdraw_when_over` | p49. Default `['Tornado']` (event words; `[]` = off). When such a bulletin is posted, the BBS message number from BPQ's reply (`Message: 4907 Bid: …`) is kept in the state file; each run, once NWS no longer has that weather event in force (by VTEC number: cancelled, expired, past its end, or no longer listed 10 minutes after posting when every state was read), the script kills the message (`K n`), so BPQ never forwards a copy still queued for a partner. Extensions are followed (a watch extended stays). Copies already forwarded are not recalled. Log lines: `withdrawn (NWS says it is over): #n to …`; `--dry-run` shows `WOULD WITHDRAW`. |
| `max_bytes` | Default 2500. A longer bulletin keeps the event, office, times, headline and the description's WHAT, WHEN and IMPACTS paragraphs, replaces WHERE with the zone count, lists at most 25 areas, shortens the instructions to 400 characters and ends with the alert's api.weather.gov link. |
| `digest_max_bytes` | 1.6.2-p4. Default 4500. The longest digest message, counted as BPQ counts it (CR LF line ends). A longer digest is sent in parts, `NWS digest … (1/2)`, `(2/2)`, split between states (or between alerts when one state is too long), each with the header and `PART i OF n`, the footer on the last; nothing is left out (at most 6 parts). Before 1.6.2-p4 a digest could reach 2 × `max_bytes` (5000): with BPQ's own lines that is just over a partner's `MSGTYPES … B5000` limit, so BPQ never offered it but kept it counted in the partner's forward queue ("1 to forward" that never goes). Keep this about 300 below your smallest bulletin limit. |

Since p46 the fetch includes NWS updates (not only first issues): individual bulletins are still first issues only, but digests and changes follow each weather event through its updates (by its VTEC number), so an extended warning shows its new end and a cancelled one shows as ended. Each state is fetched once a run. An alert goes to every region whose states it covers (from its UGC zone codes), listing only that region's areas; state keys are per destination, and a single-`area` setup keeps its old keys, so nothing is reposted after updating. `php scripts/nws-auto-post.php --dry-run` shows what each region would get.

### 10.5 RF Power Monitor (FLRIG-based)

Reads power and SWR from your radio through flrig — the same connection Rig Status uses. No separate wattmeter, no file copying from another machine.

The history is written by the `rig-history-poller` service to `rig-history.jsonl` in `paths.datalog` (default the logs folder), kept 30 days: about one sample a minute when idle and every 3 seconds while transmitting. flrig reports SWR but not reflected power, so reflected watts are calculated from SWR and forward power. Watt-hours always read 0 (flrig has no energy reading). See `RF-POWER-MONITOR-MIGRATION.md` for the move from the old WaveNode-based version.

### 10.6 Data Archival

`scripts/archive-bpq-data.sh` copies BPQ's logs and the dashboard's `data/` folder into `archives/`: a 7-day archive each week (12 kept) and, in the first week of each month, a full archive of the previous month (12 kept). It only makes copies. Its default folder is an old path, so pass yours:

```
0 2 * * 0 DASHBOARD_DIR=/var/www/bpq-dashboard /var/www/bpq-dashboard/scripts/archive-bpq-data.sh >> /var/log/bpq-archive.log 2>&1
```

### 10.7 PTT Indicator and Remote Power Control

Rig Status always shows PTT (receive, transmit). It can also switch a network power switch for the radio (written for a Synaccess NP-05B-style switch). Fill in the `smartplug` section of `config.php` (it's in `config.php.example`; on an older `config.php`, add it inside `return [ … ];`):

```php
'smartplug' => [
    'host'   => '192.168.1.60',
    'user'   => 'admin',
    'pass'   => 'secret',
    'outlet' => 1,
],
```

With `host` empty, or no section at all, the outlet card shows **Not set up** and nothing is contacted (versions before 2026-10-27 tried `192.168.1.100` with `admin`/`admin`; if your switch really is there with those settings, write them into the section). **Power OFF** and **Reboot** are refused while the radio is transmitting.

The same 🔒 unlock (the BBS password) also enables the **TX Power** card: a slider, a number box and presets set the radio's power through flrig (`rig.set_power`). The range is the radio's own, limited by `radio.max_power` / `radio.min_power` when set. Each change is written to the PHP error log with the requesting address.

### 10.8 RF Connections database optimization (recommended)

> **Already done if you used `install.sh`:** it loads the schema and schedules the parser (`/etc/cron.d/bpq-dashboard`). The steps below are for manual installs and for background.
>
> **Strongly recommended** — makes the RF Connections page load in under a second instead of several seconds. Required if you want to use the Phase 1 fast path.

The RF Connections page can either parse your VARA log file on every page load (the legacy fallback) or read pre-digested session records from a MySQL/MariaDB table (the fast path). The fast path requires:

1. MariaDB/MySQL installed and the `bpqdash` database (section 4, Part B step 2)
2. The `rf_connections` schema applied (one-time)
3. A cron job that runs `parse-vara-log.py` every few minutes to keep the table fresh

**One-time setup:**

```bash
# 1. Apply the schema and its updates (rf_connections, rf_parser_state, rf_messages)
sudo mysql bpqdash < /var/www/bpq-dashboard/data/rf-connections-schema.sql
for f in 2026-09-21-rf-messages-medium 2026-10-06-rf-messages-delivery; do sudo mysql bpqdash < sql/$f.sql; done   # from the unzipped folder

# 2. Install pymysql for the parser
sudo apt install -y python3-pymysql

# 3. Initial backfill — walks the entire VARA log once
sudo -u www-data python3 /var/www/bpq-dashboard/scripts/parse-vara-log.py --bbs-log-dir /var/www/bpq-dashboard/logs --my-callsign W1AW --reset --verbose

# 4. Verify the table populated
sudo mysql bpqdash -e "SELECT COUNT(*) AS sessions FROM rf_connections"
```

**Schedule incremental updates:** the parser line in `/etc/cron.d/bpq-dashboard` (Section 4, Part B, step 8). Its log is `/var/log/bpq-dashboard/parse-vara-log.log`. `--bbs-log-dir` and `--my-callsign` matter: without them forwarded messages and frequencies aren't picked up.

**Verify the fast path is active:**

After hard-refreshing the RF Connections page, the status pill in the upper right should read:

> ✓ **N connections (DB)**

The **(DB)** suffix confirms the page is using the database. If you see only "N connections" without it, the page fell back to reading the log files in the browser — check the parser log and the browser console for `[RF API]` messages.

For more detail, troubleshooting, and rollback procedures, see `docs/PHASE-1-DEPLOYMENT.md`.

> **Note:** The parser user needs `SELECT/INSERT/UPDATE/DELETE` privileges on the `bpqdash` database — standard CRUD, no need for DROP or ALTER. The `bpqdash` user created by the installer (or in section 4, Part B step 2) has all required grants.

### 10.9 VARA HF Callsign Validator

A transparent TCP proxy that sits between BPQ32 and your VARA HF modem to **reject malformed or unauthorized callsigns before BPQ32 ever sees the session**. Useful if you operate a public-facing gateway and want to protect your BBS from connection attempts from invalid or unlicensed callsigns.

**Architecture:**

```
   VARA HF (Windows or Wine)  e.g. 127.0.0.1:8300/8301
            ↑  validator forwards here after callsign check
   [validator] listening on 127.0.0.1:9025/9026  (config.php)
            ↑  BPQ32 connects to validator instead of VARA directly
   BPQ32 (Linux)
```

**Validation rules:**

- ITU Radio Regulations Appendix 42 callsign format (prefix, digit, suffix; SSID and /portable removed first)
- an allow list (always accepted) and a deny list (always refused, default `NOCALL TEST N0CALL INVALID`)

**Install** (v1.5.19: the installer's page question *VARA callsign check* does steps 1–2; it runs as the web user from the dashboard folder and logs to `/var/log/bpq-dashboard/vara-validator.log`):

```bash
# 1. Settings: config.php
sudo nano /var/www/bpq-dashboard/config.php
#   'vara_validator' => [
#       'vara_host'       => '127.0.0.1',  // where VARA HF listens (its command port; data = +1)
#       'vara_cmd_port'   => 8300,
#       'listen_host'     => '127.0.0.1',  // where BPQ connects ('0.0.0.0' only if BPQ is on another machine)
#       'listen_cmd_port' => 9025,         // data = 9026
#       'allow' => [], 'deny' => ['NOCALL', 'TEST', 'N0CALL', 'INVALID'],
#   ],
#   and 'pages' => ['vara_validator' => true, ...]

# 2. The service
sed 's|/var/www/bpq-dashboard|/var/www/bpq-dashboard|g' /var/www/bpq-dashboard/vara-validator.service \
  | sudo tee /etc/systemd/system/vara-validator.service >/dev/null
sudo systemctl daemon-reload
sudo systemctl enable --now vara-validator

# 3. Point BPQ32 at the validator instead of VARA directly:
#    In bpq32.cfg, the VARA port's ADDR line becomes 127.0.0.1 9025
#    (listen_host / listen_cmd_port) instead of VARA HF's own address.

# 4. Restart LinBPQ (your service name, e.g. bpq or linbpq) to pick up the new target.
sudo systemctl restart bpq
```

Before v1.5.19 the unit said `User=pi` and `/usr/local/bin/vara-callsign-validator.py`, and the settings were inside the script; copy any you changed into `config.php`, install the new unit, and delete the old copy in `/usr/local/bin`.

**Verify:**

```bash
ss -tlnp | grep -E ':902[56]\b'                                  # listening
sudo tail -f /var/log/bpq-dashboard/vara-validator.log           # verdicts (Log Viewer → VARA Validator)
```

Each incoming connection logs `ACCEPTED` or `REJECTED` with the callsign and the reason; a rejected one is dropped before BPQ32 receives a CONNECT event.

### 10.10 Winlink White Pages cleanup tools

Two scripts for maintaining a clean Winlink White Pages database (`WP.cfg`):

- **`wp_scanner.py`** — read-only scan that reports bogus, invalid, or stale entries
- **`wp_manager.py`** — interactive workflow to safely remove flagged entries while preserving R-numbers (so Winlink/BPQ32 internal references stay intact)

**Manual workflow:**

```bash
# 1. Scan and produce a review file
python3 /var/www/bpq-dashboard/scripts/wp_manager.py --scan

# 2. Edit wp_review.txt — change "?" to REMOVE or KEEP for each entry

# 3. Apply your decisions
python3 /var/www/bpq-dashboard/scripts/wp_manager.py --apply

# 4. Check for changes after the next WP sync
python3 /var/www/bpq-dashboard/scripts/wp_manager.py --diff
```

**Automated cleanup via cron** (only removes entries with obvious format errors, never stale-but-valid ones):

```bash
# Edit www-data's crontab
sudo crontab -u www-data -e

# Add: daily auto-clean at 03:00 UTC
0 3 * * * cd /opt/linbpq && python3 /var/www/bpq-dashboard/scripts/wp_manager.py --auto-clean >> /var/log/wp-auto-clean.log 2>&1
```

> Use your LinBPQ folder in the `cd` (the script works on `WP.cfg` there, or pass `--wp /path/WP.cfg`). **Caution:** run `--auto-clean --dry-run` first to preview what would be removed. Bogus auto-cleanup of valid entries could break Winlink message routing.

### 10.11 VARA log collection

RF Connections is built from VARA HF's session log (`… VARAHF <CALL> connected VARA HF`, bitrate and S/N lines). It travels like this:

**VARA HF** (Syslog on) → UDP 514 → **rsyslog** on this server → `/var/log/syslog` → **`vara-logger`** → `logs/<callsign>.vara` → `parse-vara-log.py` (every 5 minutes) → the database → RF Connections.

**If you answered Yes to the installer's VARA HF log question**, the server side is done: rsyslog is installed and accepts UDP 514 from the VARA computer only (`/etc/rsyslog.d/10-bpq-dashboard-vara.conf`), ufw (if active) lets that address in, and `vara-logger` is running. Do step 1 below in VARA HF, then the test in step 5.

**1. VARA HF — send the log.** Syslog is in the **registered (paid) version** of VARA HF. In VARA HF: **Settings → VARA Setup**:

| Setting | Value |
|---|---|
| **Syslog** | ticked |
| **Syslog Host** | this server's IP address (e.g. `192.168.1.10`); `localhost` only if VARA runs on this server |
| **UDP Port** | `514` |
| **Station Name** | `H-` + your VARA call-SSID, e.g. `H-W1AW-7`. RF Connections looks for lines from `H-…`, so keep the `H-` |

Give the VARA computer a fixed address (a DHCP reservation in your router): the receiver only accepts that address.

**2. rsyslog — receive it** (by hand; the installer does this). Debian 12 doesn't install rsyslog, so:

```bash
sudo apt install -y rsyslog
grep -rn imudp /etc/rsyslog.conf /etc/rsyslog.d/ | grep -v ':#'
```

If the `grep` prints nothing (only commented-out `#` lines exist), create the receiver (replace `192.168.1.50` with the VARA computer's address):

```bash
sudo tee /etc/rsyslog.d/10-bpq-dashboard-vara.conf >/dev/null <<'EOF'
# BPQ Dashboard: receive VARA HF's syslog on UDP 514, from these senders only
$AllowedSender UDP, 127.0.0.1, 192.168.1.50
module(load="imudp")
input(type="imudp" port="514")
EOF
sudo rsyslogd -N1 && sudo systemctl restart rsyslog
ss -uln | grep ':514 '
```

`rsyslogd -N1` must end with "End of config validation run"; `ss` shows `0.0.0.0:514`. If the `grep` printed a line, UDP reception is already on: don't add a second receiver: add the VARA computer to that receiver's allowed senders instead.

**3. Firewall — let only the VARA computer in:**

```bash
sudo ufw allow from 192.168.1.50 to any port 514 proto udp comment 'VARA HF syslog'
```

(Other firewalls: allow UDP 514 from that address only. Never open 514 to the internet.)

**4. vara-logger — keep the lines.** `vara-logger.sh` copies every new `VARAHF` line from `/var/log/syslog` into `logs/<callsign>.vara` (`logs.vara_file` in `config.php`), a file that survives log rotation. rsyslog on Debian 12 and Ubuntu 24.04 writes timestamps like `2026-10-27T13:15:48-04:00`; vara-logger rewrites them to the `Oct 27 13:15:48` form the parsers read. The installer sets the file name and installs the service; by hand:

```bash
sudo nano /var/www/bpq-dashboard/vara-logger.sh        # set OUTPUT_FILE to …/logs/<yourcall>.vara
sudo cp /var/www/bpq-dashboard/vara-logger.service /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl enable --now vara-logger
```

**5. Test.**

```bash
logger -n 127.0.0.1 -P 514 -d -t VARATEST "receiver test"; sleep 1; grep VARATEST /var/log/syslog | tail -1
```

shows the test line (rsyslog works; the `VARATEST` tag keeps it out of the VARA log). Then make or receive a VARA HF connection:

```bash
grep VARAHF /var/log/syslog | tail -3                   # arrived from VARA
tail -3 /var/www/bpq-dashboard/logs/<yourcall>.vara     # kept by vara-logger
```

The lines start with the time and `H-<your call-SSID> VARAHF`. Within 5 minutes the session is on RF Connections. Install Check's *VARA HF log* rows show the receiver and when the last line arrived.

**If nothing arrives:** VARA's Syslog box ticked and the Host/port right; the VARA computer's address is the one allowed (rsyslog and firewall); a Windows firewall on the VARA computer isn't blocking outgoing UDP 514; `sudo systemctl status rsyslog vara-logger`.

**TPRFN stations: the log from the TPRFN server (v1.5.19).** If your VARA HF sends its syslog to the TPRFN server instead of this machine, the server keeps a copy for your station (`https://<TPRFN server>/<call>.vara`; the TPRFN server admin sets it up and gives you the address) and the dashboard downloads it. No receiver, rsyslog rule or vara-logger here. The installer does this when you choose **2** at the VARA log question; by hand:

```bash
sudo nano /var/www/bpq-dashboard/config.php
#   'vara_remote' => ['enabled' => true, 'url' => 'https://<TPRFN server>/w1aw.vara'],
#   'logs'        => ['vara_file' => '/var/log/bpq-dashboard/w1aw.vara'],
W=/var/www/bpq-dashboard
sed "s|/var/www/bpq-dashboard|$W|g" $W/vara-remote.service | sudo tee /etc/systemd/system/vara-remote.service >/dev/null
sudo cp $W/vara-remote.timer /etc/systemd/system/
sudo systemctl daemon-reload && sudo systemctl enable --now vara-remote.timer
sudo -u www-data python3 $W/scripts/fetch-vara-remote.py -v      # test now
```

Every 5 minutes (at :03, :08 …, two minutes after the server rebuilds the file) it fetches only the new part, writes through a temporary file and keeps the last good copy if the server can't be reached; if the server's file got shorter it fetches it all again. It sends a `BPQ-Dashboard/<version> (<CALL>)` user agent (the server's bot filter refuses plain curl). Log: `/var/log/bpq-dashboard/vara-remote.log` (Log Viewer → VARA download); Install Check and System Audit show the last good download. *HTTP 404* = no file for your call on the server yet.

### 10.12 NetROM RTT collection

`nodes-rtt.sh` (in the dashboard folder) logs in to the node, runs `n t` and writes the NetROM nodes with their round-trip times to `logs/nodesrtt.txt`. `parse-system-logs.py` loads it; System Logs shows the RTT on the *Internet Connected Stations* tiles.

```bash
sudo apt install -y expect
sudo nano /var/www/bpq-dashboard/nodes-rtt.sh
# Set TELNET_HOST, TELNET_PORT, TELNET_USER, TELNET_PASS and OUTPUT_FILE
sudo chmod 700 /var/www/bpq-dashboard/nodes-rtt.sh      # it holds a password
```

It writes into the LinBPQ logs folder (through the `logs` link), so run it as a user that may write there, e.g. root's crontab:

```
*/10 * * * * /var/www/bpq-dashboard/nodes-rtt.sh
```

### 10.13 VHF/UHF packet with a sound modem (QtSoundModem)

QtSoundModem (G8BPQ's version of the UZ7HO sound modem) turns a USB sound interface into a 1200-baud packet TNC that LinBPQ uses over KISS TCP. RF Connections then shows that port in its *VHF Connections Status* card, and System Logs an MHeard tab named from the port's `ID=`. Written from a Debian 12 install with a Digirig; other interfaces differ only in the PTT setting.

1. **Find the interface.** With it plugged in: `lsusb` (a Digirig is a C-Media audio codec plus a CP2102 serial chip), `arecord -l` (its card number and name, e.g. card 1 "Device") and `ls -l /dev/serial/by-id/` (its serial port).
2. **Install** (64-bit Intel; `piQtSoundModem64` for a Pi):
   ```bash
   sudo mkdir -p /opt/qtsoundmodem && cd /opt/qtsoundmodem
   sudo wget -O QtSoundModem64 https://www.cantab.net/users/john.wiseman/Downloads/Beta/QtSoundModem64
   sudo chmod 755 QtSoundModem64 && sudo chown -R YOURUSER:YOURUSER /opt/qtsoundmodem
   sudo apt install -y libqt5serialport5 libqt5multimedia5 libqt5multimedia5-plugins libfftw3-single3 alsa-utils
   sudo usermod -aG audio,dialout YOURUSER
   ldd QtSoundModem64 | grep "not found"      # should print nothing
   ```
3. **Keep the desktop's sound system off the interface**, so system sounds can never go out over the radio. PulseAudio (replace the IDs with yours from `lsusb`):
   ```
   # /etc/udev/rules.d/89-digirig-no-pulse.rules
   SUBSYSTEM=="sound", ATTRS{idVendor}=="0d8c", ATTRS{idProduct}=="0012", ENV{PULSE_IGNORE}="1"
   ```
   and give the PTT port a fixed short name (`serial` from `udevadm info -a -n /dev/ttyUSB0`):
   ```
   # /etc/udev/rules.d/89-digirig-ptt.rules
   SUBSYSTEM=="tty", ATTRS{idVendor}=="10c4", ATTRS{idProduct}=="ea60", ATTRS{serial}=="YOURSERIAL", SYMLINK+="digirig-ptt"
   ```
   then `sudo udevadm control --reload && sudo udevadm trigger`. Use the short name: QtSoundModem can't take the long `/dev/serial/by-id/...` path.
4. **Set it up once in its window**, from a desktop terminal: `cd /opt/qtsoundmodem && ./QtSoundModem64`. Without a desktop, it can show its window over VNC: `QT_QPA_PLATFORM=vnc:size=1280x900:port=5905 ./QtSoundModem64`, then a VNC viewer on port 5905 (open that port to your own address only while you use it).
   - *Settings → Devices*: sound in and out = the **plughw** entry of the interface (the card runs at 44.1/48 kHz, plughw converts to the modem's 12000); PTT port `digirig-ptt`, **RTS**; **Dual PTT off** (with it on, QtSoundModem keys DTR, and a Digirig doesn't key); KISS server on, port 8100; AGW off unless something uses it.
   - *Settings → Modems*: channel A = AFSK AX.25 1200bd.
   - Levels: `alsamixer -c 1` (F4 capture: Mic about 40 % with capture on; F3 playback: Speaker about 50 %), then `sudo alsactl store 1`. Received packets should decode in the monitor pane; the Calibration buttons key the radio with tones.
5. **Run it as a service** without its window:
   ```ini
   # /etc/systemd/system/qtsoundmodem.service
   [Unit]
   Description=QtSoundModem - KISS on port 8100
   After=sound.target network.target
   Before=bpq.service
   [Service]
   User=YOURUSER
   Group=YOURUSER
   SupplementaryGroups=audio dialout
   WorkingDirectory=/opt/qtsoundmodem
   ExecStart=/opt/qtsoundmodem/QtSoundModem64 nogui
   Restart=on-failure
   RestartSec=10
   [Install]
   WantedBy=multi-user.target
   ```
   `sudo systemctl daemon-reload && sudo systemctl enable --now qtsoundmodem`, then `ss -ltnp | grep 8100` shows it listening.
6. **Add the LinBPQ port** (back up `bpq32.cfg` first; use a free port number) and restart LinBPQ:
   ```
   PORT
    PORTNUM=4
    ID=VHF Packet 1200 (QtSoundModem)
    TYPE=ASYNC
    PROTOCOL=KISS
    IPADDR=127.0.0.1
    TCPPORT=8100
    CHANNEL=A
    QUALITY=192
    MAXFRAME=2
    FRACK=7000
    RESPTIME=1000
    RETRIES=10
    PACLEN=128
    TXDELAY=300
    SLOTTIME=100
    PERSIST=64
   ENDPORT
   ```
   `ss -tnp | grep 8100` then shows an ESTAB connection from linbpq, and RF Connections' *VHF Connections Status* card shows the port **On air**. `MH 4` lists stations heard; a `C 4 CALL` connect proves both directions.

### 10.14 Winlink: an RF gateway as the outage route

A BPQ RMS gateway reaches the Winlink CMS over the internet (`APPLICATION n,RMS,C 1 CMS,...`). With `FALLBACKTORELAY=1` and `RELAYAPPL=BBS` in the telnet port, users' sessions go to your BBS when the CMS can't be reached, and the BBS keeps their mail. To let the BBS send mail on through a nearby Winlink RF gateway while the internet is down, give the BBS's RMS forwarding partner an `ELSE` step (stop LinBPQ first: BPQ Mail rewrites `linmail.cfg` when it stops):

```
ConnectScript = "attach 1|nofallback|c cms|ELSE|C 4 GATEWAY-10";
```

Internet first, as before; only if `c cms` fails does it connect over port 4. Agree it with the gateway's sysop first. Test by blocking the CMS port for a few minutes (`sudo iptables -I OUTPUT -p tcp --dport 8772 -j REJECT`, remove with `-D` instead of `-I`) and forwarding a message: the BBS log shows `c cms` failing, then the gateway connect and `FS Y`. Through another gateway the BBS signs in as an ordinary user (`;FW:` lists only its own call), so your own mail goes; mail from other users may be refused there and then waits for the internet route. Nothing is lost either way. Since v1.5.24 these forwards show on RF Connections → Forwarded Messages, Via *📮 Winlink (CMS)*, with `WINLINK@GATEWAY-10` as the route. Don't schedule test connects to the gateway without its sysop's agreement (each opens a CMS session; with it, see *Test connects* below); to know it's still there, watch it instead: add it on **Admin → Maintenance → Watched stations** (v1.5.26; in v1.5.25 `'system_logs' => ['watch' => [['call' => 'GATEWAY-10', 'port' => 4, 'hours' => 6]]]` in `config.php`), which flags it on System Logs and in RF Connections' *VHF Connections Status* card when it hasn't been heard for 6 hours.

**Path history and test connects (v1.5.50).** Every time a watched station is heard is now kept for 90 days. RF Connections → **VHF paths** shows it as an hour-by-hour grid per station, a propagation record with nothing transmitted. To measure the path actively as well, set **Test connect** for the station on Admin → Maintenance → Watched stations (every 1, 2, 3, 4, 6, 8, 12 or 24 hours; it needs the port):

- **How it works:** `scripts/link-probe.py` logs in to your node with `bbs.user` / `bbs.pass`, sends `C <port> <call>`, and records *connected* (with the seconds it took), *failed*, *busy* or *error*. Then it hangs up at once. When the far end answers and hangs up straight away (its gateway or BBS program is down while the node is up), the test is still *connected*, with the detail *dropped by the far end at once*, and the grid shows an amber ✓! instead of ✓ (p38).
- **When:** the slots start 7 minutes past the hour from 00:00 UTC, so every 4 hours means 00:07, 04:07, 08:07 … UTC. One try per slot. The 5-minute `parse-system-logs.py` run starts it, so there's no cron line to add.
- **Results:** they show as ✓ / ✗ in the VHF paths grid and under the station on the Maintenance page.
- **Check it:** `sudo -u www-data python3 /var/www/<dashboard>/scripts/link-probe.py --list` shows the schedule and last results. `--now CALL` makes one test connect now and prints the node's dialogue. Log: `/var/log/bpq-dashboard/link-probe.log` (Log Viewer → *Link Probe*).
- **Settings** (optional, `config.php`): `'link_probe' => ['enabled' => true, 'offset_minutes' => 7, 'timeout' => 150]`; `'system_logs' => ['history_days' => 90]`.
- **This transmits.** Agree it with the other station's sysop. A Winlink gateway opens a CMS session for every connect, so keep the interval long (4 hours or more).

**VHF connections in Recent connections (v1.5.51).** `scripts/parse-vhf-connections.py` puts the station's VHF packet connects into RF Connections → Recent connections (modem *VHF*). It runs from the 5-minute System Logs parser.

- **Which ports:** the VHF ports are the LinBPQ ports with a packet-TNC driver in bpq32.cfg (KISS/ASYNC, UZ7HO, AGW, SCS). Set them yourself with `'vhf' => ['ports' => [4]]` in config.php if the web server can't read bpq32.cfg.
- **Calls into the node:** these need `LogAllConnects=1` in bpq32.cfg, which writes `ConnectLog_YYMMDD.log`. That log doesn't say which port a call came in on, and internet AXIP links are logged as "AX.25" too. So a call counts as VHF only when the station was heard on the VHF port within a few minutes of it.
- **Check it:** `sudo -u www-data python3 /var/www/<dashboard>/scripts/parse-vhf-connections.py --dry-run --days 7` lists what it finds.


### 10.15 VARA HF under Wine (no Windows PC)

VARA HF is a Windows program, but it runs on the dashboard's Linux server under **Wine**. Wine runs VARA's own x86 code and translates its Windows calls, so on a 64-bit Intel/AMD server there's no speed penalty and on-air throughput is the same; it is not an option on ARM (Raspberry Pi). What you trade: VARA needs a desktop session to run in, the Wine setup is fussier than Windows (re-test after Wine or VARA updates), and serial-port tricks are best kept out of Wine. The dashboard sees no difference: it is the same VARA writing the same log. Written from K1AJD's move (Debian 12, Wine 11, VARA HF 4.9.1, Yaesu FTdx-3000 with an SCU-17); other radios and interfaces differ only in the device IDs and the flrig rig.

How the pieces connect:

```
radio -- USB interface (sound card + CAT serial port) -- this server
  sound card ← VARA HF (Wine)  TCP 8300/8301 ← LinBPQ VARA port (DRIVER=VARA, PTT CAT)
  CAT port   ← flrig           TCP 12345     ← LinBPQ rig control (FLRIG) + dashboard Rig pages
  VARA syslog → 127.0.0.1:514 → rsyslog → vara-logger → logs/<call>.vara → RF Connections (§10.11)
```

**Keying:** VARA's own PTT is set to *None*. When VARA wants to transmit it tells LinBPQ, LinBPQ asks flrig, and flrig sends the radio's CAT transmit command. Only flrig ever opens the CAT port. (On Windows the same was true in practice: two programs can't open one COM port.)

**Before you start:** set the radio's **TX time-out timer** (e.g. TX TOT 3 min) so a stuck transmit can't run on, and keep the old Windows setup untouched as the way back until the server has run cleanly for a while.

1. **Plug the interface into the server and give its devices fixed names.** `lsusb` shows the parts (SCU-17: a TI PCM2903B codec `08bb:29b3` and a CP2105 dual serial bridge `10c4:ea70`; radios with built-in USB look similar). A udev rule keeps the desktop sound system off the sound card and gives the serial ports names that survive reboots:
   ```
   # /etc/udev/rules.d/89-scu17.rules
   SUBSYSTEM=="sound", ATTRS{idVendor}=="08bb", ENV{PULSE_IGNORE}="1"
   SUBSYSTEM=="tty", ATTRS{idVendor}=="10c4", ATTRS{idProduct}=="ea70", \
     ENV{ID_USB_INTERFACE_NUM}=="00", SYMLINK+="scu17-cat"
   ```
   `sudo udevadm control --reload`, re-plug, `ls -l /dev/scu17-cat`. On the SCU-17 the first port (*Enhanced*) is CAT.
2. **More than one USB sound card? Fix their numbers.** QtSoundModem (§10.13) picks its card by number; a second card can swap the numbers at the next boot and send packet audio into the wrong radio. Pin them by USB ID, e.g. HF interface = card 0, Digirig = card 1:
   ```
   # /etc/modprobe.d/bpq-usb-audio.conf
   options snd-usb-audio index=0,1 vid=0x08bb,0x0d8c pid=0x29b3,0x0012
   ```
   Check after plugging in with `arecord -l`.
3. **flrig on the server** (`sudo apt install flrig`, or a newer build). Run it once in the desktop as the station user: *Config → Setup → Transceiver*: your rig, port `/dev/scu17-cat` (a short name: flrig cuts long `/dev/serial/by-id/…` paths), the radio's CAT baud, and **RTS/CTS** only if the radio's *CAT RTS* menu is on (both sides must agree); *PTT*: **CAT** only, no RTS/DTR, *separate PTT port* = NONE; *Server*: 127.0.0.1, 12345. Mixed PTT settings (CAT plus RTS plus a missing separate port) keyed K1AJD's radio and left it transmitting. Check the settings file (`~/.flrig/<RIG>.prefs`: `ptt_via_cat` set, `ptt_via_rts:0`, `sep_serial_port:NONE`), then test into a dummy load at low power — this always sends "transmit off", even after an error:
   ```bash
   python3 - <<'EOF'
   import xmlrpc.client, time
   r = xmlrpc.client.ServerProxy("http://127.0.0.1:12345")
   print("freq:", r.rig.get_vfo())
   try:
       r.rig.set_ptt(1); time.sleep(2)
   finally:
       r.rig.set_ptt(0)
   time.sleep(1); print("PTT now:", r.rig.get_ptt())   # 0 = receive
   EOF
   ```
4. **VARA HF in its own 32-bit Wine prefix**, in a terminal inside the desktop (not over SSH), as the station user:
   ```bash
   export WINEPREFIX=$HOME/.wine-vara WINEARCH=win32 WINEDEBUG=-all
   wineboot -i
   winetricks -q vb6run pdh_nt4 comctl32ocx comdlg32ocx sound=alsa
   ```
   Download the **full** VARA HF setup zip (downloads.winlink.org → VARA Products), unzip it into a folder of its own and run the setup from there: it installs `MSCOMM32.OCX` from the `OCX` folder beside it (run on its own, it stops with *MSCOMM32.OCX not found*). Wine's `wineusb` / `winebth` "Failed to create device" lines are harmless. Start it with `wine "$WINEPREFIX/drive_c/VARA/VARA.exe" &`, then: register it; *VARA Setup*: TCP command port 8300 (data 8301), **Syslog** to `127.0.0.1` port 514 with Station Name `H-<CALL-SSID>` (the name vara-logger filters on, §10.11); *SoundCard*: the HF interface for input and output (not the packet radio's); **PTT: None**; drive level as before.
5. **Point LinBPQ and the dashboard at it** (back up both files first):
   ```
   bpq32.cfg, the VARA port:    ADDR 127.0.0.1 8300 PTT CAT
   bpq32.cfg, rig control:      FLRIG 127.0.0.1:12345
   config.php:                  'radio' => ['flrig_host' => '127.0.0.1', ...]
   ```
   Restart LinBPQ; `ss -tnp | grep -E ':8300|:8301|:12345'` shows linbpq connected to all three. (Using the callsign validator, §10.9: LinBPQ to 9025, the validator's upstream 127.0.0.1:8300.)
6. **Start it at boot.** Run the desktop as a service: a TigerVNC session (`/etc/tigervnc/vncserver.users` `:3=YOURUSER`, `sudo systemctl enable --now tigervncserver@:3`, and a drop-in with `Restart=always` so a Log Out brings it back). In it, an autostart script starts flrig, then VARA, and starts either again if it closes:
   ```bash
   #!/bin/bash
   # ~/bin/hf-station.sh, run by ~/.config/autostart/hf-station.desktop
   [ "${DISPLAY%%.*}" = ":3" ] || exit 0       # only in the VNC desktop
   exec 9>/tmp/hf-station-$USER.lock; flock -n 9 || exit 0
   exec >>"$HOME/.cache/hf-station.log" 2>&1
   export WINEPREFIX=$HOME/.wine-vara WINEDEBUG=-all
   # stop when this desktop's X server goes (else an old copy keeps the
   # lock and the next desktop's copy quits)
   XPID=$(pgrep -u "$USER" -f "Xtigervnc :3" | head -1)
   alive() { [ -n "$XPID" ] && kill -0 "$XPID" 2>/dev/null; }
   # 9>&- : don't hand the lock to flrig / VARA
   ( while alive; do
       pgrep -u "$USER" -x flrig >/dev/null || flrig 9>&-
       sleep 10
     done ) &
   sleep 10
   while alive; do
       pgrep -u "$USER" -f 'VARA\.exe' >/dev/null ||
           wine "$WINEPREFIX/drive_c/VARA/VARA.exe" 9>&-
       sleep 10
   done
   ```
   Under Wine VARA's process is named `C:\VARA\VARA.exe`, so look for it with `pgrep -af 'VARA\.exe'` (a pattern with `/` never matches), and note that the `wine` command returns while VARA keeps running. Start only **one** way: the TigerVNC service, not also an old `@reboot vncserver` crontab line (both racing for :3 makes the service restart in a loop). Add to the service's drop-in `ExecStopPost=-/usr/bin/pkill -u YOURUSER -f hf-station.sh` (and the same for `-x flrig` and `-f VARA.exe`) so a desktop restart leaves nothing behind, and make LinBPQ wait for flrig at boot — it doesn't reconnect to flrig later:
   ```
   # /etc/systemd/system/bpq.service.d/wait-flrig.conf
   [Unit]
   After=tigervncserver@:3.service
   [Service]
   ExecStartPre=/bin/sh -c 'for i in $(seq 60); do ss -ltn | grep -q ":12345 " && exit 0; sleep 2; done; exit 0'
   TimeoutStartSec=180
   ```
   If another sound driver setting exists (`grep -rn snd-usb-audio /etc/modprobe.d/`), comment it out: a later file overrides the card numbers. And after changing flrig's setup, check `~/.flrig/<RIG>.prefs` for a garbled `sep_serial_port` (flrig 2.0.10 can leave part of an old long path after "NONE"; it then fails with *Cannot access NONE…*): it must read exactly `sep_serial_port:NONE`.
7. **Test on the air.** Start a forward to a partner on the current band: flrig follows the script's `RADIO` command, the radio keys and releases in bursts, the session completes, and `tail -4 logs/<call>.vara` shows the session (S/N, bytes, speed) — RF Connections lists it at the next parse. Then restart the desktop (`sudo systemctl restart tigervncserver@:3`) and check flrig and VARA come back and LinBPQ reconnects. To watch VARA HF and flrig without a VNC viewer, open **Station → Modems** (v1.5.97): it shows both windows, refreshed every 1.5 seconds, watch-only.

**Way back:** put the two backed-up files back, restart LinBPQ, close VARA and flrig on the server, move the USB cable to the Windows PC and start them there.

---

### 10.16 Backing up the station (optional, recommended)

**This is optional — the dashboard runs fine without it — but strongly recommended.** A packet station is more than the dashboard, and a dead disk loses all of it: LinBPQ's `bpq32.cfg`, `linmail.cfg` and BBS mail, the dashboard's `config.php`, `data/` and database, and the system settings that took an afternoon to get right (udev names for the radio interfaces, sound-card numbers, systemd units, the firewall), plus flrig, QtSoundModem and VARA under Wine. The installer offers this as its last step (default **No**); you can set it up any time.

#### The easy way: `bpq-backup-setup.sh` (v1.5.42)

With a backup drive mounted (next section), run:

```bash
sudo bash /var/www/bpq-dashboard/scripts/bpq-backup-setup.sh
```

It asks a few questions and then:

- installs **restic** if needed (encrypted, deduplicated backups);
- asks for the **backup folder** (the mounted drive, e.g. `/mnt/backup`) and warns if it is on the system disk;
- reads the LinBPQ folder from `config.php` and finds LinBPQ's service (`bpq` or `linbpq`);
- makes a **password** and shows it once — **write it down and keep it away from the computer**; without it nobody can restore, you included;
- creates the backup store (`<drive>/restic-<hostname>`), writes `/etc/bpq-dashboard/backup.conf`, and switches on `bpq-backup.timer` (nightly about 03:15; a missed night runs at the next start);
- offers to run the first backup.

**Each night** `scripts/bpq-backup.sh` saves: LinBPQ's folder (copied with LinBPQ stopped for a few seconds, so the BBS files are consistent), every MariaDB database, the dashboard folder, `/etc`, `/root`, `/home`, `/opt`, `/usr/local/bin`, `/usr/local/sbin`, the crontabs, and lists of installed packages, enabled services and firewall rules. Left out: Downloads folders, caches, Trash. It keeps 30 daily, 12 weekly and 6 monthly copies, reads back 5% of the stored data every Sunday, and reports to **Admin → Maintenance → Backups** and **System Audit**. Log: `/var/log/bpq-dashboard/backup.log`. Settings: `/etc/bpq-dashboard/backup.conf` (run the setup again, or edit it). Off: `sudo systemctl disable --now bpq-backup.timer`.

#### Preparing a backup drive

Use an external USB hard drive or SSD (128 GB is plenty; avoid thumb drives, which wear out). **Formatting erases the drive — check the name twice.**

```bash
lsblk -o NAME,SIZE,MODEL,LABEL,MOUNTPOINT      # before plugging in …
lsblk -o NAME,SIZE,MODEL,LABEL,MOUNTPOINT      # … and after: the NEW line is the drive, e.g. sdb with sdb1
sudo mkfs.ext4 -L BPQBACKUP /dev/sdX1          # sdX1 = the drive's partition (ERASES IT)
sudo mkdir -p /mnt/backup
echo 'LABEL=BPQBACKUP /mnt/backup ext4 defaults,nofail,x-systemd.device-timeout=10 0 2' | sudo tee -a /etc/fstab
sudo systemctl daemon-reload && sudo mount /mnt/backup && df -h /mnt/backup
```

`nofail` lets the computer start normally without the drive; that night's backup then reports *backup drive not mounted*. If the drive has no partition (only `sdb`), make one first: `sudo parted -s /dev/sdX mklabel gpt mkpart BPQBACKUP ext4 1MiB 100%`.

#### Checking and restoring

```bash
sudo -i
export RESTIC_REPOSITORY=/mnt/backup/restic-$(hostname -s) RESTIC_PASSWORD_FILE=/etc/bpq-dashboard/backup-password
restic snapshots                                        # the copies kept
restic restore latest --target /root/restore --include /var/backups/bpq-dashboard/linbpq/bpq32.cfg
```

- **One file:** restore it to `/root/restore` as above, compare, copy back (stop LinBPQ first for LinBPQ's files: `systemctl stop bpq`).
- **Browse a copy:** `mkdir -p /root/mnt && restic mount /root/mnt` (second terminal; Ctrl+C to unmount).
- **Test a restore once** (and every few months): restore `/var/backups/bpq-dashboard` to a scratch folder, check `zcat …/mariadb-all.sql.gz | head` and `cmp …/linbpq/bpq32.cfg <your LinBPQ folder>/bpq32.cfg`.
- **Whole server** (new disk): install the same Linux release (`system/os-release.txt` in the backup), `apt install restic rsync mariadb-server`, mount the drive, write the password to a file and `restic restore latest --target /root/restore`. Then reinstall packages (`xargs -a /root/restore/var/backups/bpq-dashboard/system/apt-manual.txt apt install -y`), copy back `/home`, `/opt`, `/usr/local`, LinBPQ's folder (from `var/backups/bpq-dashboard/linbpq`) and the dashboard folder, copy back from `etc/` only what you need (systemd units, udev rules, modprobe, nginx, sudoers, iptables — not the whole of `/etc`), load the databases (`zcat …/mariadb-all.sql.gz | mysql`), restore the crontabs, `systemctl daemon-reload`, enable the services and reboot. Then run Install Check.
- **A second copy away from the station** (lightning, fire, theft take the USB drive too): `restic copy` can send the same snapshots to another drive or to cloud storage.

#### Your own backup script instead

If you already have a backup, it can report to the dashboard too. At the end of each run, have the script write one line of JSON to `/var/lib/bpq-backup/status.json`, readable by everyone (no passwords in it):

```json
{"result":"ok","finished_at":"2026-11-09T08:21:40Z","last_ok_at":"2026-11-09T08:21:40Z",
 "message":"7.9G used, 1.7T free","snapshot":"11d6ec94","tool":"restic",
 "drive":"/mnt/backup","keep":"30 daily + 12 weekly"}
```

On a failed run write `"result":"failed"`, the reason in `"message"`, and keep the previous `"last_ok_at"`. In bash, for example:

```bash
STATUS=/var/lib/bpq-backup/status.json
write_status() {   # write_status ok|failed "message" [snapshot]
    local now=$(date -u +%FT%TZ) lastok
    if [ "$1" = ok ]; then lastok=$now; else lastok=$(sed -n 's/.*"last_ok_at":"\([^"]*\)".*/\1/p' "$STATUS" 2>/dev/null); fi
    mkdir -p "${STATUS%/*}" && chmod 755 "${STATUS%/*}"
    printf '{"result":"%s","finished_at":"%s","last_ok_at":"%s","message":"%s","snapshot":"%s","tool":"restic","drive":"/mnt/backup"}\n' \
        "$1" "$now" "$lastok" "${2//\"/\'}" "${3:-}" > "$STATUS.tmp" && chmod 644 "$STATUS.tmp" && mv -f "$STATUS.tmp" "$STATUS"
}
```

**Admin → Maintenance → Backups** then shows the last good backup, the last run's result and the drive's free space, and **System Audit** has the same check: Warn when the last good backup is more than 36 hours old or the drive is 90% full, Critical when the last run failed. Other path or limit: in `config.php`, `'backup' => ['status_file' => '/path/status.json', 'max_age_hours' => 36]`.

### 10.17 Mercury HF modem beside VARA (optional)

**Mercury** (Rhizomatica, part of the HERMES project, open source) is an HF data modem with a **VARA-style TNC**: LinBPQ attaches it as a VARA-type port. It talks only to other Mercury stations, so it's useful with partners who run it too. This section adds it as a second HF modem on the radio VARA already uses, with LinBPQ's `INTERLOCK` making sure only one of the two uses the radio at a time. Written from K1AJD's setup (Debian 12, Mercury 1.9.24, VARA HF under Wine as in §10.15, Yaesu SCU-17). Mercury's own documentation (`docs/TNC.md` in its source) has a section on BPQ32/LinBPQ hosts.

```
VARA HF (Wine)  TCP 8300/8301  <-  LinBPQ port 3 (DRIVER=VARA, INTERLOCK=2)
Mercury         TCP 8400/8401  <-  LinBPQ port 5 (DRIVER=VARA, INTERLOCK=2)
sound:   both modems -> ALSA shared device "scu17" (dsnoop + dmix) -> radio's card
keying:  LinBPQ -> flrig -> radio CAT   (PTT = none in both modems)
status:  Mercury's log -> RF Connections "Mercury HF Status" card
```

**1. Build and install Mercury.** Use a release tag, the same one as your partners. Debian packages exist only for Debian 13; on Debian 12 build it (a minute or two):

```bash
sudo apt-get install -y build-essential pkg-config libasound2-dev libpulse-dev git
mkdir -p ~/src && cd ~/src
git clone --branch v1.9.24 --depth 1 https://github.com/Rhizomatica/mercury.git && cd mercury
make HAVE_HAMLIB=0 -j"$(nproc)"
sudo make install prefix=/usr/local HAVE_HAMLIB=0
mercury -V; mercury -z          # version; the sound cards it sees
```

`HAVE_HAMLIB=0`: Mercury doesn't key the radio here; LinBPQ does, through flrig, as for VARA.

**2. Share the radio's sound card.** A program that opens the card directly (`hw:`) holds it alone, and VARA under Wine does. Test with VARA running: `arecord -D default:CARD=<card> -d 3 /tmp/t.wav` (`<card>` is the word in brackets after `card N:` in `aplay -l`, e.g. `CODEC` for the SCU-17). *Device or resource busy* means VARA holds it. Then add a shared device to `/etc/asound.conf` (back it up first), in the card's own format (`cat /proc/asound/card0/pcm0c/sub0/hw_params` while VARA runs; VARA uses 48000 Hz, 2 channels, S16_LE):

```
pcm.scu17_in {
    type dsnoop
    ipc_key 27017
    ipc_key_add_uid false
    ipc_perm 0666
    slave { pcm "hw:CODEC,0" format S16_LE rate 48000 channels 2 period_size 1024 buffer_size 4096 }
}
pcm.scu17_out {
    type dmix
    ipc_key 37017
    ipc_key_add_uid false
    ipc_perm 0666
    slave { pcm "hw:CODEC,0" format S16_LE rate 48000 channels 2 period_size 1024 buffer_size 4096 }
}
pcm.scu17 {
    type plug
    slave.pcm { type asym playback.pcm "scu17_out" capture.pcm "scu17_in" }
    hint { show on description "Radio sound card shared (VARA + Mercury)" }
}
```

Keep the two `ipc_key` numbers **thousands apart**: dmix also uses key+1 and dsnoop key+2, so keys a few apart collide. The symptom is VARA keying the radio with **no power out**, and *unable to initialize sum ring buffer* in its output (`~/.cache/hf-station.log` with §10.15's start script). `aplay -L | grep -A1 '^scu17$'` must list the new device.

**3. Point VARA at it.** Wine shows Windows programs only the physical cards. Add the shared device to Wine's ALSA lists for VARA's Wine prefix, restart VARA, then pick **scu17** for Input and Output in VARA → Settings → SoundCard:

```bash
# USER = the desktop user VARA runs as
P=/home/USER; W="sudo -u USER env HOME=$P WINEPREFIX=$P/.wine-vara WINEDEBUG=-all wine"
K='HKCU\Software\Wine\Drivers\winealsa.drv'
$W reg add "$K" /v ALSAInputDevices  /t REG_MULTI_SZ /d scu17 /f
$W reg add "$K" /v ALSAOutputDevices /t REG_MULTI_SZ /d scu17 /f
```

Check: `sudo fuser -v /dev/snd/pcmC0D0*` shows VARA with `F...m` (shared); `arecord -D scu17 -d 3 /tmp/t.wav` works beside it; and **a VARA Tune or connect still gives power out** with the same ALC. Way back: set VARA's SoundCard to the card itself again, and restore the backed-up `/etc/asound.conf`.

**4. Mercury's settings and service.** Mercury's broadcast port defaults to 8100, which QtSoundModem uses (§10.13), and its UI to 10000 (Webmin), so move the one and leave the other off. `/etc/mercury/mercury.ini`:

```
[main]
ui_enabled = false
sound_system = alsa
input_device = scu17
output_device = scu17
capture_channel = left
arq_tcp_base_port = 8400
broadcast_tcp_port = 8402
log_utc = true
log_max_mb = 20
[ptt]
method = none
[store]
enabled = false
```

`/etc/systemd/system/mercury.service` (USER: the desktop user, member of `audio`):

```
[Unit]
Description=Mercury HF modem (VARA-style TNC 8400/8401) for LinBPQ
After=sound.target
Before=bpq.service

[Service]
User=USER
SupplementaryGroups=audio
ExecStart=/usr/local/bin/mercury -C /etc/mercury/mercury.ini -L /var/log/mercury/mercury.log
LogsDirectory=mercury
Restart=on-failure
RestartSec=10

[Install]
WantedBy=multi-user.target
```

Then `sudo systemctl daemon-reload && sudo systemctl enable --now mercury`, and `ss -tlnp | grep -E ':(8400|8401|8402)\b'` shows it listening. `log_utc = true` lines its log up with LinBPQ's; the RF Connections card reads it (systemd creates `/var/log/mercury/` readable by the web server).

**5. Keep its ports local.** Mercury listens on **every** network interface and has no password: anyone who reaches 8400 can key your transmitter.

```bash
sudo iptables -I INPUT -p tcp -m multiport --dports 8400:8402 ! -i lo -j DROP
sudo netfilter-persistent save
```

**6. The LinBPQ port.** Stop LinBPQ, back up `bpq32.cfg`, add a port after the last one, start LinBPQ. `INTERLOCK` is the same number as your VARA port's, so the two share that radio and its `RADIO` rig-control block. `PTT CAT` keys through flrig like the VARA port. `BW500` or `BW2300` must match your partner's.

```
PORT
PORTNUM=5
ID=Mercury HF
DRIVER=VARA
INTERLOCK=2
CONFIG
ADDR 127.0.0.1 8400 PTT CAT RTS DTR
BW500
SESSIONTIMELIMIT 15
ENDPORT
```

After the start, Mercury's log shows `My callsign: …` and `LISTEN OFF` / `LISTEN ON` pairs every few seconds: that's LinBPQ's scan and interlock, and is normal. Don't point two LinBPQ ports (or another program) at one Mercury: it takes one client and refuses the rest. To call a partner, use `C 5 N3MEL-7` at the node prompt, with both ends on the same frequency and bandwidth.

**Scanning.** If LinBPQ scans frequencies for this radio (a `RADIO` block with a scan list), every hop sends Mercury `LISTEN OFF` / `LISTEN ON`. That drops whatever Mercury was part-way through decoding, and Mercury logs it as *LISTEN OFF … frame not yet decoded: LISTEN OFF drops it*. When a call is heard, LinBPQ holds the channel for only **six scan intervals** after Mercury's `PENDING`, then hops, which cancels a link still being set up (*Incoming connection cancelled*). With a 7 s dwell that is about 40 s. On a weak path, the caller often needs longer than that to hear Mercury's answer.

Mercury's call frames are 3.7 s (fast DATAC16) and 13.5–27 s (MFSK), so a short dwell only ever catches the fast ones. K1AJD's first night: 17 incoming calls from K7EK heard, 1 connected, and 469 frames cut by hops. Mercury's `docs/TNC.md`, "Scanning hosts (BPQ32)", has the details. What helps:

- a longer dwell on the Mercury channel;
- a scan schedule that holds one frequency for set periods, like a sked;
- for tests, no scanning at all.

The card's **Calls (24 h)** row and the dropped-frame count in its *Listening* tooltip show how often this happens.

**On the dashboard.** RF Connections shows a **Mercury HF Status** card once Mercury is installed. It shows:

- the state: *On air*, *In session*, *LinBPQ not attached*, *No audio* or *Modem not running*;
- Mercury's version, its LinBPQ port and callsign;
- the current or last session: peer, times, mode, bytes sent and received, how it ended (⚠ when nothing came back or it timed out);
- **Calls (24 h)**: connected / attempts, in and out;
- the S/N of the last decoded frame, the last transmit, and the listening state;
- errors in the last 24 h;
- recent activity: calls, calls not completed (grouped per caller), connects, disconnects, LinBPQ attaching and detaching, audio trouble, starts.

The card refreshes every minute. The dashboard never connects to Mercury, because LinBPQ holds its one TNC connection. Instead it reads the process, the TNC sockets and Mercury's log, keeping its place in `cache/mercury-state.json`.

**Mercury's own monitor (optional, v1.5.49).** Mercury can serve a small monitor of itself as web pages, like VARA's own window: a waterfall with S/N, bitrate, direction, sync, the callsigns and TX/RX. On a LinBPQ station it is off by default. `tools/mercury-monitor.sh` switches it on safely:

```bash
sudo bash /var/www/<dashboard>/tools/mercury-monitor.sh     # port 8403; --port N, --no-waterfall, --off
```

- **Firewall first.** Mercury serves these pages on every network interface with no password, so the script blocks the port from the network (`iptables … ! -i lo --dport 8403 -j DROP`, saved) before anything else.
- **Port.** It sets `ui_enabled = true`, `ui_port = 8403` and `waterfall_enabled` in `[main]` of `/etc/mercury/mercury.ini`. Mercury's default port, 10000, is often Webmin's. A backup of the file goes in `/root`.
- **Restart.** It restarts Mercury, after waiting for a session in progress to end. LinBPQ reconnects by itself, and the script checks that it has.
- **Desktop launcher.** It puts a **Mercury Monitor** launcher on the desktop of the user Mercury runs as. Open it on the station's own desktop (for example over VNC), where the address is `http://127.0.0.1:8403/waterfall.html`. Since v1.5.97 the same waterfall is also on **Station → Modems** in the dashboard, watch-only, with no VNC and no Connect click.
- **Watch only, not the full page.** `waterfall.html` only shows; it sends nothing to Mercury. The full page, `mercury.html`, can change Mercury's audio devices, PTT and TX level, which would undo a shared sound-card setup or the TX level your partners set with you. Leave it alone while LinBPQ drives Mercury.
- **CPU.** The waterfall costs some CPU; `--no-waterfall` keeps the S/N and TX/RX line only.
- System Audit warns if the monitor port is reachable from the network, and the Firewall page labels it.

**Mercury calls in RF Connections (v1.5.46).** Every Mercury call also becomes a row in the RF Connections table, next to the VARA sessions:

- `scripts/parse-mercury-log.py` reads Mercury's log. The VARA log parser starts it every 5 minutes when the log is there, so there's no extra cron line. Its summary line ("Mercury: N call(s) read, N new row(s)") goes into `parse-vara-log.log`.
- It needs the database upgrade that comes with v1.5.55 (`sql/2026-11-14-rf-connections-modem.sql`; update.sh runs it).
- The frequency comes from LinBPQ's BBS log (the "Incoming Connect … Freq" line, or the RADIO line before an outgoing call). Mercury's log has the bytes each way, the link mode and how the call ended.
- On the page the calls show in Recent connections (Modem column and filter), the partners' 7-day blocks, the 7-day history and the hourly chart. The headline numbers stay VARA's; `'in_headlines' => true` in the `mercury` section counts Mercury there too (User Guide §12).
- Check it: `sudo -u www-data python3 /var/www/<dashboard>/scripts/parse-mercury-log.py --dry-run` lists the calls it finds and writes nothing.
- The first run reads `mercury.log.1` and `mercury.log`, so it fills in Mercury's history as far back as those two files go. `--reset` deletes the Mercury rows and reads them again.
- Mercury's log and LinBPQ's BBS log must be on the same clock: keep `log_utc = true` with a server on UTC (as at K1AJD), or both local.

Settings (all optional) go in `config.php`: `'mercury' => ['enabled' => 'auto' | true | false, 'log' => '/var/log/mercury/mercury.log', 'ini' => '/etc/mercury/mercury.ini', 'tnc_port' => 8400, 'in_headlines' => false]`. `'enabled' => false` hides the card and stops its calls being read. With `'enabled' => 'auto'`, a program listening on Mercury's TNC port counts as Mercury only when that port is known (`tnc_port` here, or `arq_tcp_base_port` in a readable `mercury.ini`) or a `mercury` process is running (v1.5.80): the bare default 8400 is also where Data2G's web monitor listens by default, which used to show a Mercury card on stations without Mercury.

Elsewhere:

- **System Audit** checks the service, that LinBPQ is attached, the audio, and that the TNC is firewalled.
- **Maintenance → Mercury HF modem** has the commands.
- **Log Viewer → Mercury HF** shows its log.

**Not yet (planned):** a live signal meter (Mercury's broadcast port); see `docs/MERCURY-ROADMAP.md`. Mercury doesn't log an S/N or bitrate per session, so its rows on RF Connections have neither.

### 10.18 Data2G HF modem beside VARA and Mercury (optional)

**Data2G** (github.com/arodland/Data2G, open source) is another HF data modem with a **VARA-style TNC**, so LinBPQ attaches it as a VARA-type port, exactly like Mercury (§10.17). It only talks to Data2G stations of the **same version**. This section adds it as a third modem on the radio and sound card VARA and Mercury already share; LinBPQ's `INTERLOCK` keeps it to one at a time. Written from K1AJD's setup (Debian 12, Data2G 0.5.1, SCU-17 shared as in §10.17).

```
VARA HF (Wine)  TCP 8300/8301  <-  LinBPQ port 3 (DRIVER=VARA, INTERLOCK=2)
Mercury         TCP 8400/8401  <-  LinBPQ port 5 (DRIVER=VARA, INTERLOCK=2)
Data2G          TCP 8500/8501  <-  LinBPQ port 6 (DRIVER=VARA, INTERLOCK=2)
                (Data2G KISS 8510, monitor page 8520: 127.0.0.1 only)
sound:   all three -> ALSA shared device "scu17" (dsnoop + dmix) -> radio
keying:  Data2G "PTT ON/OFF" -> LinBPQ -> flrig -> radio CAT  (--no-rig)
status:  Data2G's log -> RF Connections "Data2G HF" card and rows
```

**1. Build it from source.** Data2G's ready-made downloads need a newer C library than Debian 12 has (glibc 2.39), so build the headless program, `data2g-host` (a few minutes):

```bash
sudo apt-get install -y build-essential cmake ninja-build git pkg-config \
     qt6-base-dev libasound2-dev zlib1g-dev
sudo git clone https://github.com/arodland/Data2G.git /usr/local/src/data2g
cd /usr/local/src/data2g
sudo git checkout v0.5.1               # the same version as your partners
sudo cmake -S native -B native/build-bpq -G Ninja \
     -DCMAKE_BUILD_TYPE=Release -DDATA2G_AUDIO_BACKEND=miniaudio \
     -DDATA2G_BUILD_RIG=OFF -DDATA2G_BUILD_GUI=OFF \
     -DDATA2G_BUILD_PYMODULE=OFF -DDATA2G_BUILD_TESTS=OFF
sudo cmake --build native/build-bpq --target data2g-host
sudo install -m 755 native/build-bpq/data2g-host /usr/local/bin/
sudo mkdir -p /usr/local/share/data2g
git describe --tags | sudo tee /usr/local/share/data2g/VERSION
```

**Upgrading Data2G** (done on K1AJD's station, 0.5.1 → 0.6.0, 2026-11-30): keep the old programs (`cp -p /usr/local/bin/data2g-host /usr/local/bin/data2g-host.0.5.1`, the same for `data2g-web`), then in `/usr/local/src/data2g` run `git fetch --tags`, `git reset --hard` (drops the Qt 6.4 one-line fix, which the monitor script puts back) and `git checkout vX.Y.Z`. Before building, check the new version still has every option in your service line: `git grep -c -E -- '"(--)?command-port"' vX.Y.Z -- native` (and so on for each option) must not be 0 where the old version wasn't. Rebuild `data2g-host` as above, update `/usr/local/share/data2g/VERSION`, and, with the monitor page, run `sudo bash tools/data2g-monitor.sh` again: it rebuilds `data2g-web` for the new version, keeps the page password, restarts Data2G when idle and checks LinBPQ attaches. Data2G logs to `/var/log/data2g/data2g.log`, not the journal. Partners must move to the same version.

`DATA2G_BUILD_RIG=OFF`: Data2G doesn't key the radio; LinBPQ does, through flrig, as for VARA and Mercury. The VERSION file is what the RF Connections card shows.

**2. Check it sees the shared sound card.** `sudo -u <user> env DATA2G_AUDIO_BACKEND=ALSA data2g-host --list-audio-devices` lists devices by their *description*, so the §10.17 device shows as **SCU-17 shared (VARA + Mercury)**, not `scu17`. Data2G picks a device by any part of that description, so `"SCU-17 shared"` names it. Don't use the raw *USB Audio CODEC* entry: it would take the card from VARA and Mercury.

**3. Run it as a service** (`/etc/systemd/system/data2g.service`), as the desktop user, with every port named: Data2G's defaults (8300 command, 8100 KISS) collide with VARA and QtSoundModem.

```ini
[Unit]
Description=Data2G HF modem (LinBPQ port 6, VARA-style TNC on 127.0.0.1:8500)
After=sound.target network.target

[Service]
User=<user>
Group=audio
Environment=DATA2G_AUDIO_BACKEND=ALSA
Environment=TZ=UTC
ExecStart=/usr/local/bin/data2g-host --no-rig --mycall <CALL> \
    --listen 127.0.0.1 --command-port 8500 --kiss-port 8510 \
    --input-device "SCU-17 shared" --output-device "SCU-17 shared" \
    --sample-rate 48000 --output-volume -6 --ptt-on-delay-ms 300 \
    --no-record --cw-id off --stats-interval 60
StandardOutput=append:/var/log/data2g/data2g.log
StandardError=append:/var/log/data2g/data2g.log
Restart=on-failure
RestartSec=10
LimitRTPRIO=50

[Install]
WantedBy=multi-user.target
```

- `--listen 127.0.0.1`: the TNC has no password; only this machine may reach it. Leave it so.
- `TZ=UTC`: Data2G writes local time in its log; the dashboard reads it as UTC, like LinBPQ's logs.
- `--output-volume -6`: dB below full scale, where a burst's peak lands. Set it by the radio's **ALC, which should barely move**: the connect calls (constant-level FSK) drive hardest, and an overdriven radio spoils Data2G's 16-QAM data bursts while its control bursts still get through. K1AJD's FTdx-3000 needed `-16`.
- `--ptt-on-delay-ms 300`: Data2G starts sending this long after asking LinBPQ to key the radio (default 100). Through flrig and CAT that wasn't enough at K1AJD: callers never heard Data2G's answer. Add it to the ExecStart line.
- `--no-record`: recording every burst fills the disk. `--stats-interval 60`: a throughput line every minute, which the dashboard uses when LinBPQ ends a call with ABORT.
- Make the log folder (`sudo install -d -o <user> -g users /var/log/data2g`), add a weekly logrotate rule with `copytruncate`, then `sudo systemctl enable --now data2g`. The log should show `audio: in SCU-17 shared …` and `commands on 127.0.0.1:8500`; `fuser -v /dev/snd/pcmC0D0c` should show VARA, Mercury and Data2G.

**4. Add the LinBPQ port** (back up `bpq32.cfg` first), after the Mercury port, with the same INTERLOCK:

```
PORT
PORTNUM=6
ID=Data2G HF
DRIVER=VARA
INTERLOCK=2
CONFIG
ADDR 127.0.0.1 8500 PTT CAT RTS DTR
BW2300
ENDPORT
```

Restart LinBPQ. Data2G's log then shows `command: MYCALL …` (your node and BBS calls), `BW2300` and `LISTEN ON`. Calls out go through the port like Mercury's: `ATTACH 6` in a forward script, or `C 6 <call>` from the node. The first transmission is where to check the ALC and that LinBPQ keys the radio.

**5. On the dashboard.** Nothing to configure: RF Connections finds Data2G (its log, service file or TNC port) and shows the **Data2G HF** card; its calls become rows from the next 5-minute parser run (User Guide §12, *Data2G calls on this page*). Check with `sudo -u www-data python3 /var/www/<dashboard>/scripts/parse-data2g-log.py --dry-run`. Settings, all optional: `'data2g' => ['enabled' => 'auto' | true | false, 'log' => '/var/log/data2g/data2g.log', 'unit' => '/etc/systemd/system/data2g.service', 'tnc_port' => 8500, 'in_headlines' => false, 'rig_history' => true]`. v1.5.91: Winlink users calling your gateway call never reach the BBS, so LinBPQ logs no frequency for them; the parser labels them **WL2K** (matched in `CMSAccess_YYYYMMDD.log`) and takes the frequency from the rig history (`rig-history.jsonl`, the radio's dial frequency while transmitting, read through flrig). If Data2G uses a radio that flrig doesn't read, set `'rig_history' => false`. For rows stored before 1.5.91: `sudo -u www-data python3 /var/www/<dashboard>/scripts/parse-data2g-log.py --backfill-freq` (add `--dry-run` to see them first).

**6. Its monitor page on the desktop (optional).** Data2G also comes as `data2g-web`: the same modem with a web page (Monitor tab: waterfall, constellation, link, every burst with its S/N, decoded packets; Settings tab). `sudo bash /var/www/<dashboard>/tools/data2g-monitor.sh`:

- blocks port 8520 from the network first (the page listens on 127.0.0.1 anyway);
- builds `data2g-web` from `/usr/local/src/data2g` (adds `qt6-websockets-dev`; on Debian 12's Qt 6.4 it applies a one-line fix Data2G needs before Qt 6.5);
- asks for the page's **password** at the terminal, typed twice (stored as a salted hash in the service user's `~/.config/Data2G/data2g.conf`, made private). Change it later with `--password`;
- waits for a session to end, switches the service to `data2g-web` with the same options plus `--web-listen 127.0.0.1 --web-port 8520` (and `TZ=UTC` if missing; backup in /root), restarts it, and checks LinBPQ attaches again;
- puts a **Data2G Monitor** launcher on that user's desktop; open it over VNC and log in. Since v1.5.97 **Station → Modems** shows its monitor in the dashboard too (watch-only; log in once with the same password).

The **Monitor tab only watches**; its *Abort* button ends a session. The **Settings tab changes Data2G** (callsign, levels, audio): some at once, the rest at the next start, though the service's own options win at every start. Leave it alone while LinBPQ drives Data2G. `--off` puts the service back to `data2g-host`.

The Settings tab may show the sound card as empty even though Data2G is using the shared device: the service's own options win at every start, so nothing needs choosing there.

Elsewhere: **System Audit** (running, LinBPQ attached, TNC and monitor page kept local, calls read), **Maintenance → Data2G HF modem**, **Log Viewer → Data2G HF**, and the Firewall page's port labels.

**Scanning.** With LinBPQ scanning frequencies, Data2G's listening is switched off while the radio is elsewhere or another modem has it. A Data2G station calling then is *turned away* (`refusing CONNECT from X: NOT_LISTENING`); its tries are one *turned away* row on RF Connections. Agree a frequency and time with Data2G partners as with Mercury.

### 10.19 BBS mail in a mail app (IMAP, optional)

v1.5.67. The Email Client reads the BBS through the dashboard. This adds a second way in: a small mail store on the station, kept filled with a copy of the BBS mail, which any IMAP mail program can read (Thunderbird, a phone's mail app), with its own folders, read marks and search.

| Folder | What's copied into it |
|---|---|
| `INBOX` | Personal (P) and NTS (T) mail to your callsign or SYSOP |
| `Sent` | Personal and NTS mail from your callsign |
| `Bulletins/<group>` | Every bulletin, one folder per group (`Bulletins/WX`, `Bulletins/SITREP` …), for 90 days |

Mail passing through your BBS for other stations isn't copied.

**How it works.** The dashboard already saves the text of every message it lists (`message-bodies.timer`, every 5 minutes, into the `bpq_messages` table). `bbs-mail-sync.timer` runs `scripts/bbs-mail-sync.py` every 2 minutes, which hands each new message to Dovecot's delivery program (`dovecot-lda`) for the right folder and notes it in the `bpq_mail_sync` table so it's copied once. The BBS header (From, To, Type/Status, Date/Time, Bid, Title) becomes the mail's headers: the BID is its Message-ID, the BBS's date its Date, and senders are `CALL@bbs.invalid` (an address that can't reach the internet). A message whose text the dashboard couldn't save within 2 days is copied with a note to read it on the BBS. Once a day bulletins older than 90 days are removed from the mail store (the BBS and the Email Client keep theirs by their own rules). Nothing is ever written to the BBS.

**Security.**

- IMAP over TLS on port **993** only; plain IMAP (143) answers this computer only, for the dashboard's later use. No SMTP: nothing listens on port 25 and nothing can be sent.
- One login: the callsign in lower case, with a password used for nothing else, typed at the terminal and kept hashed (SHA512-CRYPT) in `/etc/dovecot/bpq-dashboard.passwd`. The computer's own accounts **can't** log in to Dovecot (the setup turns `auth-system.conf.ext` off).
- Logins are accepted from your own network only (127/8, 10/8, 172.16/12, 192.168/16 and the IPv6 equivalents), even if port 993 is reachable from outside; and wrong passwords are slowed down.
- The mail is owned by its own system user, `bpqmail`, in `/var/mail/bpq-dashboard` (not readable by the web server).
- Your Let's Encrypt certificate is used when there is one (you choose which when you have several; renewals reload Dovecot); otherwise Dovecot's own, which the mail app asks you to accept once.

**Winlink mail and other accounts** (v1.5.77). Mail the BBS collects from Winlink (*Poll RMS*) goes into the Inbox like any personal mail, marked Winlink. To copy another BBS user's mail too (a club or tactical call), list it in BBS Mail → ≡ → Settings → *Other accounts*: it gets its own folder, `INBOX/<CALL>`. Maintenance → *Winlink mail* has the BBS-side settings.

**Setting it up.** From v1.5.76 the installer (*Set up BBS Mail now?*) and `update.sh` (once, where it isn't set up) offer to run this for you; the answer defaults to No, and a No is remembered (delete `/etc/bpq-dashboard/bbs-mail-declined` to be asked again). By hand:

```bash
sudo bash /var/www/bpq-dashboard/tools/bbs-mail-setup.sh --dry-run   # what it would do
sudo bash /var/www/bpq-dashboard/tools/bbs-mail-setup.sh
```

It installs Dovecot (`dovecot-imapd`), creates `bpqmail`, writes `/etc/dovecot/conf.d/99-bpq-dashboard.conf`, asks for the mail password (twice, not shown), installs and starts `bbs-mail-sync.timer`, copies the mail saved so far (the first time can take a few minutes with many bulletins), and prints the mail-app settings. It won't take over a Dovecot that already has other settings (`--force` if that one isn't used). Safe to run again. Works with Dovecot 2.3 (Debian 12, Ubuntu 24.04) and 2.4 (Debian 13, Ubuntu 25.04+; v1.5.84): it writes the settings in the installed version's format, so the file is not portable between them and shouldn't be edited by hand; after a Dovecot upgrade from 2.3 to 2.4 (for example Debian 12 → 13), run the setup again. If the `bpq_mail_sync` table is missing, run update.sh once.

**Mail app settings.** Incoming: IMAP, server = the certificate's name (for example `bpq.example.net`; the name must match the certificate, so on your own network it has to reach the station: if it doesn't, add it to your router's local DNS or the computer's hosts file), port 993, SSL/TLS, normal password; user name = the callsign in lower case. No outgoing server. With Dovecot's own certificate use the station's address and accept the certificate once.

**Afterwards.**

```bash
sudo bash /var/www/bpq-dashboard/tools/bbs-mail-setup.sh --status     # running, folders, counts, waiting
sudo bash /var/www/bpq-dashboard/tools/bbs-mail-setup.sh --password   # new mail password
sudo python3 /var/www/bpq-dashboard/scripts/bbs-mail-sync.py --dry-run   # what the next run would copy
journalctl -u bbs-mail-sync -n 20                                     # the copier's runs
sudo bash /var/www/bpq-dashboard/tools/bbs-mail-setup.sh --remove     # stop; keeps the copied mail
sudo bash /var/www/bpq-dashboard/tools/bbs-mail-setup.sh --remove --purge   # ... and deletes it
```

Settings (all optional) in `config.php`:

```php
'bbs_mail' => [
    'user'                => 'n0call', // mail login (default: station callsign, lower case)
    'bulletin_days'       => 90,       // keep bulletins this long in the mail store
    'wait_for_text_hours' => 48,       // then copy a message without its text, with a note
    'bulletins'           => true,     // false = personal and NTS mail only
],
```

**The Email Client's view of it (v1.5.68).** The setup also creates a login for the dashboard itself: `<callsign>*bpqdash`, a Dovecot master login (`/etc/dovecot/bpq-dashboard-master.passwd`, hashed) accepted from 127.0.0.1 only, whose random password is in `/etc/bpq-dashboard/bbs-mail.php` (root:<web group>, 640). The Email Client uses it, through `message-storage.php`, to show the 📬 Mail store folders over plain IMAP on 127.0.0.1:143. Read marks are shared both ways by `bbs-mail-sync.py`: `bpq_messages.is_read` ↔ the `\Seen` flag, with `bpq_mail_sync.seen_synced` remembering what both sides last agreed on (whichever side changed wins; read wins if both did).

**Firewall.** With ufw on, the setup lets your network reach 993. With plain iptables and a closed INPUT policy it adds `-s <your network> --dport 993 -j ACCEPT` (comment *BPQ Dashboard BBS mail (LAN)*) and saves it with netfilter-persistent; `--remove` takes it out again.

**Reaching it from home.** The certificate's name usually points to your public address, and many routers don't answer that from inside (*connection refused* or a hang). Put `<station's LAN address> <name>` in each computer's hosts file or your router's local DNS. In Thunderbird, if *Re-test* or *Done* hangs, use **Advanced config** in the manual setup. To test without a mail app, from the station: `openssl s_client -connect 127.0.0.1:993 -servername <name> -verify_hostname <name> -brief </dev/null` (should show the certificate and *BBS mail ready.*). Don't test a login with `curl -v -u`: its log shows the password, only lightly encoded.

**Trash and the BBS (v1.5.70).** A message leaving the mail store's Trash is queued in `bpq_bbs_kills`: straight away when Trash is emptied (or a message deleted for good) in the Email Client, and by `bbs-mail-sync.py` when it sees one gone from Trash (emptied in a mail app, or the 30-day clean-up; an empty answer from Dovecot is never taken as "all gone"). `scripts/fetch-message-bodies.php` works through the queue on its next run (every 5 minutes, up to 30 a run): `R <n>`, compare From and Title with the saved copy, then `K <n>`; results `killed`, `gone` (not on the BBS any more), `other` (the number now holds another message: left alone) or `error` (3 tries). `bbs-mail-sync.py --status` shows how many are waiting. To see the last ones: `sudo mysql <database> -e "SELECT bbs_number, from_call, subject, source, result, done_at FROM bpq_bbs_kills ORDER BY id DESC LIMIT 20"`.

**Not yet** (later releases): reading from outside your network (needs port 993 forwarded and fail2ban watching Dovecot), sending and replying from the mail app through the BBS (LinBPQ's own SMTP on 127.0.0.1:25 is the likely route), and the BBS's own read marks (BPQ has no command for them).

### 10.20 Sound modem on AGW: RF APRS and a packet monitor (optional, v1.6.1)

Sound modems offer the **AGWPE** protocol on a TCP port (normally 8000) besides KISS. AGW is made for several programs at once, so LinBPQ, an APRS program such as PinPoint and the dashboard can all use the same modem. With it, the APRS map also shows stations heard on the radio (and keeps working without the internet), and Station → Modems gets a live panel with a packet monitor. **The dashboard only listens:** it never transmits or connects through the modem. LinBPQ keeps its own KISS (or UZ7HO) connection; nothing changes for it.

1. **Turn on the modem's AGW server.**
   - *UZ7HO SoundModem (Windows):* Settings → Devices → **AGWPE Server Port** 8000, **Enabled** ticked; OK, then restart SoundModem.
   - *QtSoundModem:* Settings → Devices → **AGW Port** 8000, **Enabled** ticked, then restart it (with `nogui`, set it once with the window open, or in its .ini file).
   - *Dire Wolf:* `AGWPORT 8000` in `direwolf.conf` (on by default).
2. **If the modem runs on another computer, let the station reach it, from your own network only.** On Windows (PowerShell as Administrator):
   ```powershell
   New-NetFirewallRule -DisplayName "AGW (sound modem) from the LAN" -Direction Inbound -Protocol TCP -LocalPort 8000 -RemoteAddress LocalSubnet -Action Allow
   ```
   On Linux with ufw: `sudo ufw allow from 192.168.1.0/24 to any port 8000 proto tcp` (your network's range). Never forward port 8000 on the router: anyone who reaches an AGW port can make the radio transmit. Test from the station: `nc -zv <modem computer> 8000`.
3. **Tell the dashboard.** Easiest: Station → Modems → *Sound modem on AGW* → **⚙ Settings**: tick *Listen to this sound modem*, the computer's address and the AGW port, **Test connection**, choose the modem ports to listen to, **Save** (picked up within seconds, no restart; skip step 4). Or in `config.php`:
   ```php
   'agw' => [
       'enabled' => true,
       'host'    => '192.168.1.50',      // the modem's computer (127.0.0.1 if it's this one)
       'port'    => 8000,
       'name'    => 'UZ7HO SoundModem',
       'ports'   => [],                  // modem ports to listen to (1 = first); empty = all
   ],
   ```
   The address must be on the station's own network (a private, loopback or link-local address); a public address is refused. Only if the modem asks for an AGW login, add `'user'` and `'pass'`.
4. **After a config.php change, restart the APRS service** (it runs the AGW link): `sudo systemctl restart bpq-aprs`, then `sudo journalctl -u bpq-aprs -n 20` should show `AGW: connected to …`.
5. **Check:** Station → Modems shows the modem's panel as *connected*, with its ports and frames arriving in the packet monitor. On the APRS page, the line under the toolbar says *📻 RF: <name>* and stations heard on the radio get a green ring (📻 **RF** shows only them).

6. **Transmitting (optional).** In the same ⚙ Settings, tick *Also transmit through this modem*, choose the modem port and path (default `WIDE1-1,WIDE2-1`), tick what may go out on RF (messages you send, acks to messages heard on the radio, auto-reply, station beacon), tick the control-operator box and **Save**. It transmits under config.php's `'aprs'` callsign; the modem keys the radio with its own PTT setting, so check that first. Watch the panel's *Transmit* line (frames sent, last one, anything dropped by the 8-a-minute limit) and the packet monitor, where the dashboard's frames show as sent (↑).

If the panel says *nothing answers*: the modem isn't running, its AGW server is off, or the port differs. *No answer*: usually the firewall on the modem's computer. *N waiting to send* that never clears: the modem can't transmit (PTT, or the channel stays busy).

To switch it off: `'enabled' => false` and restart bpq-aprs.

### 10.21 LinBPQ's AGW port as a packet monitor (optional, v1.6.1)

LinBPQ can act as an AGW server itself and pass on what every LinBPQ port hears and sends. The dashboard can read that as a second, monitor-only source:

1. Stop LinBPQ, add to the **main section** of bpq32.cfg (near NODECALL) a port that nothing else uses, for example:
   ```
   AGWPORT=8001
   ```
   (8000 is usually a sound modem's AGW port.) Start LinBPQ again. LinBPQ's documentation describes `AGWMASK`, which limits which ports it passes on.
2. Station → Modems → *LinBPQ packet monitor* → **⚙ Settings**: tick *Watch LinBPQ's own AGW port*, computer `127.0.0.1`, port `8001`, **Test connection** (it lists LinBPQ's ports), choose the ports, **Save**. Picked up within seconds.
3. Keep the port on this computer: LinBPQ's AGW port accepts connections that can transmit, so don't open it in the firewall or forward it. The dashboard itself only reads it.

### 10.22 Sharing the Modems page read-only (optional, v1.6.1)

On Station → Modems, the 🌐 *Public view* bar's **Turn on** gives visitors a read-only copy at Station → Modems (`/bpq-modems.html`): the AGW panels' status and packet monitors (untick *show the packet monitors* to share the status only). Since patch 1.6.1-p66 it also shows the **HF modems** (VARA HF, Data2G, Mercury, whichever LinBPQ has): each one's state (*ready*, *in a session with CALL*, *not linked*), the stations LinBPQ heard on its port today (green = connected), the radio's frequency and band (and *TRANSMITTING*), and the scan list in force; untick *show the HF modems* to leave them out. No modem addresses or ports, settings, error texts, window pictures or waterfalls. **Turn off** hides it again; the visitors' menu link follows within about 5 minutes (the station information is cached).

### 10.23 Live status on your own web site (optional, patch 1.6.1-p19)

`public-status.php` gives your station's own web site a short live summary to show visitors: node on the air, which modems are ready, the radio's frequency and transmit state, the scan list now and next, and the last few RF sessions; since patches 1.6.1-p53 and p54 also messages by medium, bands worked, the 7-day message trend, HF airtime, LinBPQ's uptime and NWS alerts in force (§10.38, §10.39). It is off by default and never includes addresses, ports, passwords, file paths, error texts, message contents, S/N or byte counts (SECURITY.md item 11).

1. **Turn it on** in `config.php` (back it up first; it holds passwords):
   ```php
   'public_status' => ['enabled' => true, 'sessions' => 6],
   ```
   Check from any machine: `curl -s https://YOUR_SERVER/public-status.php | head -c 300` shows `"ok":true`.
2. **Let your web site read it**, one of two ways:
   - *Server-side copy (recommended):* a small PHP file on your web site fetches `https://YOUR_SERVER/public-status.php`, keeps a 60-second copy and serves it to the page. Visitors never contact the station, and nothing more is needed here.
   - *Straight from visitors' browsers:* add the site to `config.php`: `'cors' => ['allow_all' => false, 'allowed_origins' => ['https://www.example.net', 'https://example.net']]`.
3. **What feeds it:** node and modem states come from the ports listening on this machine (LinBPQ's telnet port; each VARA-type port's TNC port, with Mercury's and Data2G's ports told apart by `mercury.tnc_port` / `mercury.ini` and `data2g.tnc_port` / the unit's `--command-port`; KISS ports for VHF). The frequency comes from the rig-history poller (left out when it is more than 10 minutes old, e.g. flrig down). The scan list is the FLRIG `RADIO` block of `bpq32.cfg` (`radio.bpq_radio` picks another). Sessions come from the RF Connections table. Any part that can't be read is `null`; the page hides it.

### 10.24 Phone alerts with ntfy (optional, patch 1.6.1-p21)

The station can send a message to your phone when something goes wrong and another when it is fixed, through **ntfy**, a free push-notification app for iPhone and Android. `station-watch.timer` runs `scripts/station-watch.php` every 2 minutes as the web user. It is installed by `install.sh`, `update.sh` and patch p21, and does nothing until you switch it on.

**What it checks** (each can be switched off in `watch`):

| Check | Problem when | Sent |
|---|---|---|
| `node` | LinBPQ's service (`bpq` or `linbpq`, or `bpq_service`) isn't active, or its telnet port isn't listening | after `grace_minutes`, urgent |
| `modems` | LinBPQ isn't connected to a modem it uses (VARA HF, Data2G, Mercury, VHF packet); skipped while LinBPQ is down | after `grace_minutes` |
| `radio` | no flrig reading in the rig history for 10 minutes (stations with flrig) | after `grace_minutes` |
| `partners` | the Connect Watchdog paused calls to a forwarding partner | at once |
| `disk` | less than `disk_min_gb` (default 2 GB) or 5 % free on the dashboard's or LinBPQ's disk | at once |
| `database` | the dashboard's database doesn't answer | after `grace_minutes` |
| `devices` (p23) | a USB sound card or USB serial port (rig control, PTT) the station had in the last 7 days is gone — unplugged, moved to another computer, or a USB fault. Learned automatically; the first run after the patch only learns, and a device unseen for 7 days is forgotten | after `grace_minutes` |
| `vhf_heard` (p23) | a VHF/UHF packet port (a KISS port in bpq32.cfg) has heard no station for `vhf_silent_hours` (default 12; `0` = off). Set it to suit your local activity: a quiet frequency or a weak daytime path needs a long time | at once |

One message when a problem has lasted long enough, one when it clears; nothing repeats in between. Messages carry the callsign, what is wrong and since when (UTC), never addresses, ports, passwords or paths.

**Quickest way** (patch 1.6.1-p22): new installs ask *Send problem alerts to your phone?*; on a station already installed run

```bash
sudo bash <web folder>/tools/phone-alerts-setup.sh
```

It makes a private topic name (`BPQ-Dashboard-<CALL>-<10 random characters>`), writes `config.php 'notify'` (backup in `/root` first, checked, put back if anything is wrong), starts `station-watch.timer`, sends a test message and prints the topic and a link to open on the phone. `--topic NAME` uses a name of your own, `--server URL` your own ntfy server, `--show` prints the topic again (for a second phone), `--off` switches alerts off. Then on the phone: install ntfy, tap **+** and subscribe to the printed topic, exactly as written. The steps below do the same by hand.

1. **On the phone:** install **ntfy** (App Store / Google Play), tap **+** and subscribe to a topic name **nobody could guess**, e.g. `BPQ-Dashboard-YOURCALL-x7f3q9`. On the public server (ntfy.sh) the topic name is the only protection: anyone who knows it can read your alerts or send fake ones. Letters, digits, `-` and `_` only.
2. **On the station,** in `config.php` (back it up first):
   ```php
   'notify' => ['enabled' => true, 'ntfy_topic' => 'BPQ-Dashboard-YOURCALL-x7f3q9'],
   ```
   Optional keys: `ntfy_server` (your own ntfy server; default `https://ntfy.sh`), `ntfy_token` (an access token for a protected topic), `watch` (e.g. `['radio' => false]`), `grace_minutes` (default 10), `disk_min_gb` (default 2), `vhf_silent_hours` (default 12, p23), `bpq_service`.
3. **Test it:** Maintenance → **Phone alerts** → **📱 Send a test message**, or `sudo -u www-data php <web folder>/scripts/station-watch.php --test`. `--dry-run` shows every check and what would be sent, without sending.
4. **Check it runs:** `systemctl list-timers station-watch.timer`. Messages that couldn't be sent are in `journalctl -u station-watch`. System Audit flags a timer that isn't running while alerts are on.

**Limits:** if the whole station loses power or its internet connection, it can't send anything; a check from outside (for example ntfy's own uptime features or a monitoring service watching your public page) covers that. ntfy.sh limits how many messages one topic may receive in a short time; with one message per problem that is not reached in normal use.

### 10.25 APRS over VARA HF's KISS port (optional, patch 1.6.1-p24)

VARA HF can carry APRS through its KISS interface while LinBPQ uses it for forwarding, the way PinPoint and APRSIS32 do. The dashboard's APRS service can listen there, pass messages heard on HF (email via EMAIL-2, SMS via SMSGTE) to APRS-IS, and, if you allow it, ack messages to the station and send an hourly beacon, holding everything while LinBPQ is in a session.

1. **In VARA HF:** Settings → VARA Setup → tick **KISS Interface** and set its port. The default is 8100; if a sound modem (QtSoundModem, UZ7HO) already uses 8100 on that computer, pick another, e.g. 8160. Check the port is free first (`ss -ltnp | grep 8160` on Linux: no output = free).
2. **Firewall:** if VARA runs on another computer (a Windows PC), allow that TCP port from the dashboard computer's LAN address only. Never forward it to the internet: anyone who reaches a KISS port can transmit.
3. **On the dashboard:** Station → Modems → *VARA HF APRS* → **⚙ Settings**: tick *Listen to VARA HF's KISS port*, type the computer and port, optionally the **HF callsign** (e.g. `N3MEL-6`; empty = `config.php 'aprs' callsign`), **Test connection**, **Save**. Close PinPoint / APRSIS32 first: VARA's KISS port takes one program at a time.
4. **iGate (optional):** *Receive-only iGate from HF* → *Messages* passes messages heard on HF to APRS-IS (needs a verified passcode in `config.php 'aprs'`); *Everything* passes all APRS heard on HF.
5. **Transmit (optional):** tick *Also transmit through VARA HF*, choose acks / beacon (and its interval) / messages / auto-reply, tick the control-operator box, Save. Frames are held while LinBPQ's BBS log shows a session open, at most 4 a minute. **If LinBPQ scans or moves this radio** (patch 1.6.1-p61), also fill in *Only when the radio is on (MHz)*, e.g. `10.1482`, and the flrig address (default `127.0.0.1:12345`, as in LinBPQ's `RADIO` section): frames then wait until flrig reports that frequency and go out in the first 8 seconds after the radio is seen arriving there, before the scan moves on; a radio on it for 45 seconds or more counts as parked there. The panel shows *⏸ holding* with the reason while a frame waits. Transmit can't be saved without either that frequency or the tick *this radio stays on the APRS frequency* (patch 1.6.1-p63); with neither, nothing is sent and the panel shows *no APRS frequency set*. The HF callsign set on this panel is the one transmitted (before p63 the APRS callsign was used).
6. **Check:** the panel turns *connected*; frames heard climb as stations are heard on the frequency VARA is on; `sudo journalctl -u bpq-aprs -n 30 | grep "VARA HF"` shows the connection and anything sent.

Or set it in `config.php`:

```php
'kiss_hf' => ['enabled' => true, 'host' => '192.168.1.60', 'port' => 8160, 'name' => 'VARA HF', 'call' => 'N3MEL-6',
              'tx' => ['enabled' => false, 'acks' => true, 'beacon' => true, 'beacon_min' => 60, 'igate' => 'messages']],
```

What you save on the Modems page (`data/kiss-hf-settings.json`) takes precedence. APRS users find you only on the frequency VARA is on at the time, so publish your schedule (or agree one APRS frequency with your network).

### 10.26 Node commands for visitors: bpq-apps (optional)

`tools/bpq-apps` gives people who connect to your node by Telnet or RF five extra commands: **PROP** (band conditions now), **HUBS** (the hubs listed in `hubs.txt`), **WX** (weather for your station's location), **HEARD** (stations heard recently) and **TODAY** (today's connections and messages). It is a small read-only service; LinBPQ passes each command to it.

1. **Install:** `sudo bash /var/www/bpq-dashboard/tools/bpq-apps/install.sh --web-root /var/www/bpq-dashboard`. It takes your callsign and location (rounded to about 1 km, for WX) from `config.php` `'station'`, and installs the `bpq-apps` service on ports 63001–63005 (localhost only) and makes a database login that can only read the RF tables (its password stays in `/etc/bpq-apps/db.conf`, root only). Edit `/etc/bpq-apps/hubs.txt` for your network (a reinstall keeps it).
2. **bpq32.cfg** (LinBPQ stopped, as for any bpq32.cfg change): add the five ports to the Telnet port's `CMDPORT` line, then one line per command, for example `APPLICATION 5,PROP,C 1 HOST 1 S`. `C 1` is your Telnet port's number; `HOST 1` is the command's place in the CMDPORT list, counting from 0 (if 63001 is the second entry, it is HOST 1). Use APPLICATION numbers that are free.
3. **Tell visitors:** list the commands in the node's CTEXT or a START bulletin.
4. **Check:** connect to your node and type `PROP`; the answer comes back and the session returns to the node. `Q` (or `B`) ends a command that waits for input. `systemctl status bpq-apps` and `journalctl -u bpq-apps -n 20` show problems.

### 10.27 Comparing VARA HF and Data2G: modem-compare (optional, patch 1.6.1-p26)

`sudo python3 tools/modem-compare.py --days 30` (default 90 days) compares the two HF modems from the dashboard database: sessions, success rate, speed over the time the link was up (VARA's Session Time, Data2G's link time), messages moved, by band and hour. It reads only; it writes a text report and a CSV of sessions to `/tmp` and prints where. Passwords and IP addresses are never printed. It needs `python3-pymysql`.

### 10.28 VarAC Gateway: N3MEL's BPQ ↔ VarAC VMail Gateway (optional, patch 1.6.1-p35)

`tools/varac-gateway` holds Glenn N3MEL's gateway (version 1.0.4, MIT licence, `gateway/LICENSE.md`; home: code.frostlabs.me/n3mel/BPQ_VarAC-Gateway). It moves personal mail between LinBPQ's BBS and VarAC VMail: BBS mail to the gateway's account with `VARAC:CALL` in the subject goes into VarAC's Outbox for that station; a VMail to the gateway station with `PACKET:CALL@BBS` in the subject is posted to the BBS with `SP`. Optional VARNET bulletins (`SB VARNET@TPRFN`, off by default) reach every TPRFN gateway station.

**BBS side (this computer):**
1. BPQ Mail's POP3 server on (linmail.cfg `POP3Port`, usually 110), reachable from the gateway PC only. The dashboard's Dovecot stays off port 110 for this reason. **Tick *Allow Remote Access*** in BPQ's web Mail Mgmt → Configuration (linmail.cfg `RemoteEmail = 1`), or POP3 listens on 127.0.0.1 only and the gateway PC times out. Check from the station: `ss -ltn | grep ':110 '` should show `0.0.0.0:110`.
2. A BBS account for the gateway, with a password, **without Sysop**; *Retrieve Bulls* only for VARNET. The same account in a USER= line for the Telnet login.
3. Allow the gateway PC's LAN address to the POP3 port and the BBS Telnet port in the firewall; never forward either to the internet. With plain iptables and a DROP policy (replace the address and the Telnet port with yours):
   ```
   sudo iptables -I INPUT -s 192.168.1.50 -p tcp -m multiport --dports 110,8010 -j ACCEPT -m comment --comment "VarAC gateway PC"
   sudo netfilter-persistent save
   ```
   With ufw: `sudo ufw allow from 192.168.1.50 to any port 110,8010 proto tcp`. Test from the Windows PC: `Test-NetConnection <station address> -Port 110` (PowerShell) should say `TcpTestSucceeded : True`.
4. config.php: `'pages' => ['varac_gateway' => true]` (new installs get it as `false`; set it to `true`) and, optionally, `'varac_gateway' => ['gateway_call' => 'CALL']` (see config.php.example).

Run **one** gateway per VarAC station: on the Windows PC next to VarAC (below) **or** as the Linux service, not both, or each message is handled twice.

**Gateway on the Windows PC next to VarAC (usual):** Python 3 from python.org (with "Add python.exe to PATH"); Admin → VarAC Gateway → *Download the Windows package*; unpack; `setup-gateway.bat` (callsign, VarAC.db path, BBS address, Telnet and POP3 ports and logins; *Test Connections*; *Save*); `start-gateway.bat`, or Task Scheduler at logon with `pythonw.exe bpqvmail.py`.

**Gateway on this computer** (VarAC's folder mounted here): `sudo bash /var/www/bpq-dashboard/tools/varac-gateway/install-linux.sh` installs it to `/opt/varac-gateway` as the `varac-gateway` service (user `varacgw`, group `www-data` so the page can show its log). Edit `/opt/varac-gateway/gwconfig.ini`, then `sudo systemctl enable --now varac-gateway`. Re-running the script updates the program and keeps the settings.

**Checks:** the page's POP3 line must say *yes*; a test `SP <gateway call>` with subject `VARAC:<a VarAC station> test` appears under *BBS → VarAC*, then in VarAC's Outbox at the gateway within 5 minutes. On the gateway: `gateway.log` next to `bpqvmail.py` (or `journalctl -u varac-gateway`).

### 10.29 Stalled Mail: undelivered personal and NTS mail (patches 1.6.1-p36, p37)

Admin → Stalled Mail lists the personal (P) and NTS (T) messages BPQ still shows as **N** (not yet read or forwarded) or **H** (held) after `min_days` (default 15) and up to `max_days` (default 30), sorted into *waiting to forward* (@ another BBS, or NTS), *waiting for pickup* (a user on this BBS) and *held*. Forwarding Review shows the counts.

**Where the data comes from:** the message-text job (`message-bodies.timer`, `scripts/fetch-message-bodies.php`) keeps BPQ's status letters in `bpq_messages.bbs_status`, stamps `bbs_status_at` each time it lists a message, and (from p36) keeps the @BBS in `bpq_messages.bbs_at` (`sql/2026-12-15-messages-bbs-at.sql`; the dashboard also adds the column by itself). Its full pass (LP, LT, LB) runs every `messages.bulletin_full_list_hours` (default 24) and now keeps up to 1,000 personal and NTS messages. A message counts as still on the BBS when that pass listed it. Until the first full pass after p36, the page says so and the @BBS of older messages shows *route?*.

**Why it's stuck (p37):** for each listed message the page reads the BID from the saved text (`Bid:` line) and looks it up in the BBS logs (`log_YYMMDD_BBS.txt` in config.php `paths.logs`, as far back as the oldest listed message): every `FA`/`FB`/`FC` offer this BBS made to a partner (or MBL `SP … $BID`) with the partner's `FS` answer, the partner's last `Connecting to BBS` and whether its BBS answered, and each call's last `Incoming Connect` (the user's last login). Each day's log is boiled down once and cached in `cache/stalled-logs/` (only the day still being written is read again). The **route** is a best guess from the partners' TOCalls, ATCalls and HRoutesP in linmail.cfg (read directly when the web user can, else from the copy the Forwarding Review saves in `data/forwarding-review.json`, which runs as root), with switched-off partners and Connect Watchdog pauses marked. BPQ's White Pages can still send a message elsewhere.

**After you kill or move a message on the BBS** it stays on the page until the next full listing by the message-text job (up to `messages.bulletin_full_list_hours`, default 24 hours), because the page lists what that pass last saw. **Read the BBS now** (p42, admin login, POST with the dashboard's request header, at most once per 15 minutes) writes `cache/message-bodies-full-now.flag`; the job's next run (within 5 minutes) does the full LP/LT/LB pass and removes the flag.

**Daily summary:** `stalled-mail.timer` runs `scripts/stalled-mail-report.php` at 12:05 (this computer's time) as the web user. When anything is stalled it sends a BBS message (`SP` to `notify_to`, default the station callsign, logging in with config.php `bbs.user`/`bbs.pass`, under the same BBS lock as the Email Client) and, when config.php `notify` (ntfy, §10.24) is set up, a short phone message. No line of the BBS message starts with `/`. Last run: `cache/stalled-mail.json`; BBS session log: `/var/log/bpq-dashboard/stalled-mail.log`.

```
sudo -u www-data php /var/www/bpq-dashboard/scripts/stalled-mail-report.php --dry-run   # show, send nothing
sudo -u www-data php /var/www/bpq-dashboard/scripts/stalled-mail-report.php --force     # send even if nothing is stalled
systemctl list-timers stalled-mail.timer
```

**Settings** (config.php, all optional):
```php
'stalled_mail' => [
    'min_days' => 15, 'max_days' => 30,
    'bbs_call' => '',           // this BBS's call, default station callsign
    'notify_bbs' => true, 'notify_to' => '',
    'notify_ntfy' => true, 'send_when_empty' => false,
    'ignore_to' => ['WP'],      // default: White Pages updates; [] lists them too
],
```

### 10.30 White Pages Check (patch 1.6.1-p38)

Admin → White Pages Check (`admin/wp-check.php`, rules in `includes/wp-check.php`) reads LinBPQ's `WP.cfg` (config.php `paths.linbpq`) and lists records that look wrong. Fields used: `c` callsign, `n` name, `T` how it was learned (85 U, 73 I, 71 G), `ch` changed (1 = goes out in the next WP update), `h` / `sh` first and second home BBS, `m` last changed, `ls` last seen.

| Level | Check |
| --- | --- |
| error | home BBS contains `@` (a whole mail address); a space; an empty part; a part that isn't `#?[A-Z0-9]{1,6}`; no callsign |
| warn | home BBS not in capitals, not starting with a BBS call, or (when hierarchical) not ending in a continent code (four-letter such as NOAM, or two-letter such as OC from p39); a callsign that doesn't look like one; `m` or `ls` more than 2 days in the future |

A home BBS that is just a call (no hierarchy) is not flagged. Records with `ch = 1` are listed first: they go out to every partner in tonight's update. System Audit's *White Pages* finding is a warning when any of those look wrong, information when only unchanged records do. `?format=json` gives the counts. Read-only: fixes are made in BPQ's web Mail Mgmt → White Pages.

**Fix button (p44).** `wp_fix()` asks BPQ's web server on 127.0.0.1 (HTTP port as above) for a Mail Mgmt session (`GET /Mail/Status`; asked from the same computer, LinBPQ 6.0.24 hands one out without a login), loads the record (`POST /Mail/WPDetails?<session>`, body: the call), checks that the call matches and that Home1/Home2 still holds what WP.cfg showed, and saves with `POST /Mail/WPSave?<session>`, body `Name|Home1|Home2|QTH1|QTH2|ZIP1|ZIP2|` with only that home BBS changed, then reads it back. Only the value `wpc_suggest()` gives for a listed record is accepted (admin login, POST with the dashboard's request header, same-origin). If BPQ asks for a login, nothing is changed and the page says to use BPQ's web pages. Log: `/var/log/bpq-dashboard/wp-fix.log`.

**Suggested fix (p43):** `wpc_suggest()` mends plain slips only (keeps what follows the last `@`, removes spaces, capitals, collapses empty parts) and, for a hierarchy with no continent, takes the full address that other error-free records give the same BBS call (the most common one). It suggests nothing unless the result passes the error checks. The page links to BPQ's web pages on the HTTP port (config.php `bbs.http_port`, else `HTTPPORT` in bpq32.cfg, else 8008) at the dashboard's own host name. WP.cfg is never written: LinBPQ holds the White Pages in memory and would overwrite it.

**R: line checks (patch 1.6.2-p5, from K5DAT's report).** BPQ makes a /I record for every BBS on every R: line it receives: the text up to the first dot after `@:` becomes the callsign, the text in `[ ]` the QTH, with no check of either, and its nightly WP update sends guessed (/G, /I) records along with user-entered (/U) ones. So one malformed R: line spreads. Added:

| Level | Check |
| --- | --- |
| error | a "callsign" starting with `#` (a region, e.g. `#NNJ`): made from an R: line whose address is in the wrong order (`@:#NNJ.N0CALL.NJ.USA.NOAM` instead of `@:N0CALL.#NNJ.NJ.USA.NOAM`). Fix column: *Delete it in BPQ's White Pages* (no automatic fix) |
| warn | a QTH (`q`, `sq`) that is a note, not a place (`wpc_qth_problem()`): a web or mail address; the words MESH, AREDN, HAMNET, 44NET, AMPRNET, INTERNET, INET, TELNET, AXIP, AXUDP, TCP, UDP, VARA, ARDOP, PACTOR, PACKET, BPQ, LINBPQ, BPQ32, JNOS, XFBB, FBB, WINLINK, GATEWAY, NODE, BBS, TEST, TESTING, VERSION (whole words, so *Testville* passes; *via* is not one, Italian addresses start with it); a bare version number; a bare callsign. *Clear* (which 3/4) empties it through BPQ's editor, both copies when they are the same, so BPQ doesn't copy the second back after 30 days |

`wpc_reorder()`: a home BBS that doesn't start with a call but has exactly one callsign part further along is suggested with that call moved to the front (`#NNJ.N2MH.NJ.USA.NOAM` → `N2MH.#NNJ.NJ.USA.NOAM`), then the usual known-address lookup applies. The Name column also shows the QTH.

**White Pages guard (patch 1.6.2-p6).** Bad records can't be stopped on the way in: LinBPQ makes /I and /G records from the R: lines of every message as it arrives, before any filter, and applies an incoming WP update only while the message is still new (a held WP update is never applied, even when released). So the guard works on the way out instead. `scripts/wp-guard.php` (`wp-guard.timer`, at :05, :20, :35 and :50, as the web user; `includes/wp-guard.php`) reads WP.cfg (LinBPQ rewrites it on every change) and makes the safe corrections through BPQ's own editor, before the nightly WP update:

| Change | When | How |
| --- | --- | --- |
| delete | a "callsign" starting with `#` | `wp_delete()`: `POST /Mail/WPDetails` CALL selects the record (a call BPQ doesn't know selects nothing), the call BPQ returns is checked, then `POST /Mail/WPSave` `Delete`; read back |
| home | the suggested home BBS is of kind *mailaddr* (CALL@BBS), *reorder* (written backwards) or *slip* (spaces, small letters, empty parts) (`wpc_suggest_kind()`); *lookup* (completed from other records) only with `wp_guard.lookup_fixes` | `wp_fix()` which 1/2; when both copies hold the same bad address both are corrected |
| qth | a QTH that is not a place | `wp_fix()` which 3/4; both copies when the same |

Anything else stays on the page for the sysop. BPQ's editor saves a record as Type U with *changed* set, so each correction goes out in tonight's update as user-entered and replaces the bad copy on partners' BBSes; that is also why only certain fixes are made automatically. Settings (Admin → Settings → White Pages guard, config.php `wp_guard`): `enabled` (default false: the run only stores a preview), `lookup_fixes` (false), `max_per_run` (25). `cache/wp-guard.json` keeps the preview, the last 300 changes and records corrected more than once (*Keep coming back*: the source still sends them; forgotten after 30 days). Every change is also in `wp-fix.log` (actor `wp-guard`, or `wp-guard(user)` for **Run now**). CLI: `sudo -u www-data php …/scripts/wp-guard.php --preview` lists what it would do; `--apply` makes the changes once while the guard is off. The **Delete** button on `#` records uses `wp_delete()` too. System Audit checks the timer when the guard is on. For a BBS whose WP updates keep bringing bad records, BPQ's Reject filters (From = that BBS, To = WP) refuse them.

### 10.31 Forwarding Check (patch 1.6.1-p42)

Admin → Forwarding Check (`admin/forwarding-check.php`, rules in `includes/forwarding-check.php`) reads `data/forwarding-review.json`, which `scripts/forwarding-review.py` (root, daily 04:20) writes from linmail.cfg: each partner's TOCalls, ATCalls, HRoutes, HRoutesP and Enabled (`routes`), the TIMES windows and RADIO frequencies of its ConnectScript (`radio`, p41), and from the main section the BBS name, HRoute and Aliases (`bbs`, p42). Never BBSUsers, passwords or the rest of a script.

| Level | Check |
| --- | --- |
| error | a routing-list part with spaces around it, or an empty part; `@` in TOCalls/ATCalls; a ConnectScript RADIO frequency whose signal (dial + 1.5 kHz, 500 Hz wide) is outside the §97.221(b) segments (80 m 3.585–3.600, 40 m 7.100–7.105, 30 m 10.140–10.150, 20 m 14.0950–14.0995 / 14.1005–14.112, 17/15/12/10 m sub-bands; 50 MHz and up not checked) |
| warn | the same HRoutesP route on two enabled partners; Enabled = 0 with routes; RequestReverse = 0 and no incoming connect in 30 days (Forwarding Review) while you connect to or offer mail to it |
| info | catch-all HRoutesP (USA.NOAM, CAN.NOAM, NOAM, USA, WW, EURO, SOAM …); RequestReverse with RevFWDInterval under 3600 s |

System Audit's *Forwarding set-up* finding is a warning when there is an error. `?format=json` gives the counts. The tracer runs in the browser on the same lists: aliases (both outcomes, since messages arriving from partners were seen keeping the original @), TOCalls (with `*` wildcards), ATCalls or the partner name against the @BBS, then HRoutesP longest suffix match (personal, NTS) or every HRoutes match (bulletins). After changing linmail.cfg: `sudo python3 /var/www/bpq-dashboard/scripts/forwarding-review.py`.

**RF Connections frequencies (p42).** BPQ's BBS log gives an incoming HF VARA connect's `Freq` as the signal's centre (dial + 1.5 kHz, the Winlink-report convention); outgoing `RADIO` lines are dial. `parse-vara-log.py` now stores dial for both (`VARA_CENTRE_OFFSET_KHZ`), and `--fix-centre-freq --days N` changes stored incoming rows that are exactly 1.5 kHz above the BBS log's dial value (the patch runs it once for 400 days; a second run changes nothing).

### 10.32 Daily sysop report (patch 1.6.1-p45)

`scripts/daily-report.php`, run by `daily-report.timer` at 06:40 (this computer's time, as the web user), sends **one private BBS message** to the sysop: System Audit's critical and warning findings with their fixes (it runs `admin/system-audit-api.php` in a child process), LinBPQ starts and Node Debug's Needs attention for the last day, phone-alert checks failing now (`cache/station-watch.json`), RF connects with forwarding partners in 24 h and partners that never got through (`rf_connections`), messages in/out and duplicate offers (`rf_messages`), Stalled Mail, Forwarding Check and White Pages records going out tonight. Each area that is fine is one OK line; areas that need attention are marked `!!` and counted in the title (*Daily report: all clear* / *Daily report: 2 area(s) need attention*).

`config.php` `'daily_report' => ['enabled' => true, 'to' => '', 'ntfy' => false, 'fold_stalled' => true]`: `to` defaults to `stalled_mail.notify_to`, else `station.callsign`; `ntfy` also sends a two-line phone summary; with `fold_stalled` Stalled Mail's own daily message is not sent (the report carries it). It logs in with `bbs.user`/`bbs.pass` like the Email Client. `php scripts/daily-report.php --dry-run` prints it. State: `cache/daily-report.json`; log: `/var/log/bpq-dashboard/daily-report.log`.

### 10.33 Bulletin Rejects (patch 1.6.1-p47)

Admin → Bulletin Rejects (`admin/bulletin-rejects.php`, logic in `includes/bulletin-rejects.php`) reads LinBPQ's BBS logs (`log_YYMMDD_BBS.txt` in `paths.logs`, as the Log Viewer does) and the partners' routing lists from `data/forwarding-review.json` (the daily Forwarding Review; never linmail.cfg itself). For the chosen partner (or all) and period (24 h, 7, 14, 30 days) it pairs each offer this BBS made (`>CALL FC EM bid size csize from at to type`, or B1 `>CALL FA|FB type from at to bid size`) with the partner's answer (`<CALL FS …`: `-`, `N`, `R` = rejected, already held; digits after `!`/`A` skipped), and shows offered, rejected, rate and a verdict: **trim candidate** at 90 % or more of 50+ offers, **review** at 60 % or more of 20+. For a partner it lists the addresses rejected most and which box sends each (TO, AT, else the Flood HR box), and what to remove; emergency/net traffic (SITREP, TPRFN, TTP, ARES, RACES, EMCOMM, ICS, NTS, SHARES, SKYWARN) is left out of the advice, since rejects are expected on a backup RF path while the internet works. *I reject from them* turns the pairing round. A warning appears when every enabled partner with WW in its Flood HR box is flagged (keep one outlet for bulletins written here). `?format=json` gives the same data. Log lines ending in CR are handled.

Command-line twin: `sudo python3 scripts/bulletin-rejects.py [--days N] [--partner CALL] [--list] [--incoming] [--logs DIR] [--linmail FILE]` (reads linmail.cfg's BBSForwarding section only, so it needs root). p47 also makes `forwarding-review.py` stop at the end of BBSForwarding (`_fwd_section()`), so blocks after it are never read.

### 10.34 HF Airtime (patch 1.6.1-p50)

Admin → HF Airtime (`admin/hf-airtime.php`, queries in `includes/hf-airtime.php`) reads `rf_connections`: every session except VHF packet (`modem <> 'vhf'`, and no `2m`/`1.25m`/`70cm`/`23cm` band). Weekly buckets are 7-day blocks counted back from today (UTC), 6, 12 or 26 of them: sessions, hours, hours from this station's own calls (`direction = 'outgoing'`), idle minutes (sessions with `tx_bytes + rx_bytes = 0`), KB moved and bytes per second on air. Tiles compare the last 7 days with the week 4 weeks back. *Who used the airtime* groups the last 7, 14 or 30 days by `base_call` and direction, with each one's share and three flags: **mostly idle** (half or more of 10+ minutes moved nothing), **not a forwarding partner** (an incoming station not in the Forwarding Review's routing lists that used 30+ minutes: a removed partner still calling, or a busy user), **called often** (outgoing 3+ times a day: a short Request Reverse interval?). `?format=json` gives the same data.

### 10.35 Partner Link Health (patch 1.6.1-p50)

Admin → Partner Link Health (`admin/link-health.php`, `includes/link-health.php`) reads the BBS logs (`paths.logs`) for 7, 14 or 30 days. For each partner in the Forwarding Review's routing lists it counts sessions by kind: **RF in** (`|CALL Incoming Connect from CALL on Port n Freq f`), **internet in** (`Incoming Connect` with no port) and **you called** (`Connecting to BBS CALL`), each ending at `CALL Disconnected` or the next session start. A session **got through** when the partner's BBS sent its SID (`<CALL [BPQ-…]`). Flags: **RF link one-way** (fewer than half of 2+ RF calls got through, or none of 2+ in the last two days; the centre frequency with most failures is named), **your calls failing** (the same for outgoing, 3+), **internet link failing**, **no sessions** (an enabled partner with none in the period), **off**. A square per day: all through, some, none, no sessions.

### 10.36 Weather page alerts via the server, and script time gaps (patch 1.6.1-p50)

The Weather page (`nws-dashboard.html`) no longer asks api.weather.gov from the browser, which Firefox (its preflight for the page's extra header) or a privacy/ad blocker could stop. `nws-alerts-proxy.php` fetches `alerts/active?status=actual&message_type=alert` with a User-Agent naming the station, at most once a minute (`cache/nws-alerts-all.json` + `.meta.json`, one fetch at a time under `nws-alerts-all.lock`), drops `geometry`, `affectedZones` and `references` (the page uses none; about 95 % of the size), and returns the list plus `bpq: {fetched_at, age_s, stale, error}`. If NWS fails, the last good copy comes back with `stale: true` (no new try for 30 s), and the page says how old it is.

Forwarding Check: `forwarding-review.py` now also saves each partner's ConnectScript TIMES windows (`times` in `data/forwarding-review.json`, only when the script starts with a TIMES line; only the times, never other script lines). `fc_time_cover()` lays them on the day (end minute included, windows may cross midnight): an uncovered stretch is a warning (a forward due then starts and ends at once), overlapping blocks a note (BPQ uses the first that matches). The page draws a 24-hour bar per partner with gaps hatched red.

### 10.37 Network map: today's summary for a web site (patch 1.6.1-p51)

`network-api.php?action=today` returns `{ok, date, since, sessions, hubs_active, hubs_total, active_hubs[], est_messages, last_hub_session {a, b, at, duration}, generated_at}` from the same syslog parse as the map (cached 120 s): sessions = every session the hubs logged since 0000 UTC (as the map's connection total), a hub is active when it logged a session or an active hub had a session with it, the last hub-to-hub session is the latest completed one (its start time), and `est_messages` (p52) is the map's own estimate: sessions moving 446 bytes or more, the two mirrored halves of a hub-to-hub forward counted once. Sent with `Cache-Control: max-age=60` and, for origins in `cors.allowed_origins`, the CORS header, so a station's own web site can show it live.

### 10.38 Live status: messages by medium (patch 1.6.1-p53)

`public-status.php` (enabled by `public_status.enabled`) now includes `activity.messages = {hours: 24, sent, received, by_medium: [{medium, rf, sent, received}]}` from `rf_messages` rows of the last 24 hours with `accept_status = 'A'` (offers turned down as duplicates, deferred or unanswered are not counted). Media are named for the public: VARA HF, Data2G, Mercury, VARA FM, VHF packet (AX.25), NET/ROM, Internet (AXIP), Internet (telnet), Other (no medium recorded); `rf` marks radio media, which are listed first. Counts only. It is `null` when `rf_messages` lacks the `medium` or `accept_status` column.

### 10.39 Live status: uptime, bands, trend, airtime and weather (patch 1.6.1-p54)

`public-status.php` adds five items a station home page can show:

| Field | What it is |
|---|---|
| `on_air.since` | When the LinBPQ process started (UTC), read from /proc. Null if LinBPQ isn't running or /proc is hidden from the web server. |
| `activity.bands` | `[{band, sessions, ok}]`: RF sessions in the last 24 hours on each band, lowest band first. Sessions with no known band (Winlink, no frequency) are left out. |
| `activity.trend` | `[{date, rf, internet, other}]`: messages moved per UTC day for the last 7 days (today last), accepted offers only. `internet` includes NET/ROM; `other` is no medium recorded. |
| `activity.airtime` | `{weeks: [{from, to, hours, sessions}], this_week, four_weeks_ago}`: HF hours per 7-day week for 5 weeks, the same count as Admin > HF Airtime. |
| `weather` | `{states, call_areas, alerts, warnings, watches, events: [{event, count}], checked_at, last_bulletin_at, last_digest_at}`: NWS alerts in force in the states set in `nws.auto_post` (`call_areas`, `routes`, or `area`), and when this station last posted a weather bulletin and a digest. Null when no weather area is set. `alerts` is null when NWS could not be reached and no copy under an hour old is kept. |

NWS is asked at most every 10 minutes (`cache/public-status-nws.json`; the Weather page's `cache/nws-alerts-all.json` is used instead when it is under 10 minutes old), and after a failed request not again for 5 minutes, so a slow NWS never holds up the status for long. Counts and times only: no bulletin subjects, calls or areas beyond the state codes.

### 10.40 HF path test (patch 1.6.1-p55)

Connect scripts that try NET/ROM or AXIP first and fall back to HF (`C MELBBS|ELSE|ATTACH 6|RADIO …|C N3MEL-2`) can forward for days without keying the radio, so a broken HF path goes unnoticed until the internet fails. `scripts/hf-path-test.py` proves the HF path to each partner about once every 24–36 hours.

**What it does.** Every 15 minutes (`hf-path-test.timer`) it reads the BBSForwarding section of linmail.cfg (it stops at the end of that section) and, for each partner with an HF line (an `ATTACH` port and a `RADIO` frequency under 30 MHz), looks up the last successful HF session with that station in RF Connections, either direction. A partner with none for 24–36 hours (a fixed point in that range per partner, so tests spread out) is due. In the partner's TIMES window in force, it logs in to the node with `bbs.user`/`bbs.pass` and sends that slot's lines one at a time, waiting for each answer:

```
ATTACH 3                 → AGNODE:K1AJD-4} Ok
RADIO 7.103200 PKT-U     → Set OK
C KD4WLE-3               → *** Connected to KD4WLE-3   (pass: it sends B and hangs up)
```

No forwarding happens and no mail moves: about 30–60 seconds on the air.

| Answer | Counted as | Next |
|---|---|---|
| `Connected to …` | ok | the next test 24–36 h later, unless real HF traffic proves the path first |
| `Channel is busy`, `Port in use` | busy | tried again after `busy_wait_minutes` (5), up to `busy_retries` (3), then 3 h later |
| `Failure with …`, no connect within `timeout` | failed | tried again at least 3 h later, on another band where the script has one |

**Limits.** Only frequencies in the partner's own script, only in the TIMES window in force, and only dial frequencies whose VARA signal (dial + 1.5 kHz) is inside the automatic-control segments of 97.221(b), the same rule as Forwarding Check; other slots are struck through on the page and never tried. NET/ROM, AXIP, telnet and HF lines with no RADIO frequency are never tried. One test per run, at most one every `min_gap_minutes` (60) and `max_tests_per_day` (8) a day. If the database can't be reached it does nothing (it can't tell who is due). A NET/ROM session does not count as proof of the HF path.

**Results.** Admin > Partner Link Health, "HF path tests": status, last HF proof (a forwarding session or a test), the last test's answer, when the next is due and the slots used. Log: `/var/log/bpq-dashboard/hf-path-test.log`. After `notify_after` (2) failures in a row a phone alert is sent (config.php `notify`), and another when the path works again.

**Turning it on.** It is off until `config.php` has `'hf_path_test' => ['enabled' => true]`, and **watch only** until `'live' => true`: it then logs what it would test and transmits nothing. Check the plan first:

```
sudo python3 /var/www/bpq-dashboard/scripts/hf-path-test.py --list
sudo python3 /var/www/bpq-dashboard/scripts/hf-path-test.py --now KD4WLE     # one test now, showing the dialogue (transmits)
```

`partners` limits it to the linmail.cfg partner names listed; `exclude` leaves some out. The test connects appear in RF Connections like any outgoing session.

### 10.41 Admin > Settings (patch 1.6.1-p57)

Admin > Settings changes the dashboard's options without editing config.php over SSH. Settings are grouped (Station, Pages and features, Live status for your web site, Phone alerts, Daily sysop report, NWS weather posting, HF path test, Network map picture, APRS mail-waiting notices, Visitors, VHF test connects, Stalled Mail, APRS and packet ports, Modems, BBS mail and messages); every setting has a line of help under it, and each one is listed in §10.41.1 below; groups with changes open by themselves, and the search box finds a setting by name, words in its help or its value. Each row shows where its value comes from:

| Badge | Meaning |
|---|---|
| **changed here** | saved on this page; it overrides config.php (config.php's own value is shown beside it) |
| **config.php** | set in config.php |
| **default** | set nowhere; the dashboard's built-in default |

Change what you need and press **Save changes**. Every value is checked before anything is saved (a number outside its range, a callsign in the wrong form, a bad time); if one fails, nothing is saved and the setting is marked in red. **Use config.php** removes a change made here. Each group says when a change takes effect: most at once or at the next run of their timer; the APRS settings after `sudo systemctl restart bpq-aprs`.

**Where changes go.** `data/settings-overrides.json`, which every part of the dashboard (PHP pages, timers and Python scripts) lays over config.php. config.php is never written: the web server keeps read-only access to it and its passwords. Only the settings on the page (listed in `includes/settings-schema.php`) are ever taken from that file, and only values that pass their checks.

**Not on the page, on purpose:** passwords, passcodes, tokens and API keys; the ntfy topic and server; the database and BBS login; host names, ports and file paths; `security_mode`, `require_web_login` and `cors`; and settings that are lists of records (`nws.auto_post.routes` and `also`, watched stations). Those stay in config.php.

**Set on another page.** Settings that already have their own editor, whose saved file wins over config.php, are not repeated here; a card lists them with where to change them: the Connect Watchdog and propagation scheduler (⚙ Dashboard Settings, `data/settings.json`), the sound modem (`data/agw-settings.json`) and VARA HF's KISS port (`data/kiss-hf-settings.json`) on Station → Modems, watched stations and live MHeard (Maintenance, `data/system-logs.json`), and RF Connections partners.

**History and undo.** Each save is logged to `/var/log/bpq-dashboard/settings.log` (Admin > Logs) with the admin user name and the old and new values; the file before the last save is kept as `data/settings-overrides.json.prev`. To go back to config.php alone: `sudo rm /var/www/bpq-dashboard/data/settings-overrides.json`.

If the page says it can't save, the web server can't write to `data/`: `sudo chown www-data /var/www/bpq-dashboard/data` (your web user and path).

#### 10.41.1 Every setting on the page

What each setting does, its default (what you get if you never change it) and what it accepts. The page
shows the same help under each setting. *Takes effect* says when a change starts to work.

**Station** — takes effect: At once, on every page.

| Setting | What it does | Default | Allowed |
|---|---|---|---|
| **Callsign** · `station.callsign` | Your callsign, upper case. Used by the BBS tools and shown on pages. | YOURCALL | text, up to 7 characters |
| **Node** · `station.node` | Your BPQ node call with SSID, e.g. K1AJD-4. | (empty) | text, up to 10 characters |
| **VARA HF hub** · `station.hub` | Your VARA HF hub SSID (e.g. K1AJD-7), if you run one. | (empty) | text, up to 10 characters |
| **Network name** · `station.network` | Shown under the menu logo, e.g. TPRFN. | (empty) | text, up to 24 characters |
| **Grid square** · `station.grid` | Maidenhead locator, 4 or 6 characters. Public pages show only the first 4. | (empty) | text, up to 6 characters |
| **Latitude** · `station.lat` | Decimal degrees, north positive. | 0 | -90–90 |
| **Longitude** · `station.lon` | Decimal degrees, east positive (USA is negative). | 0 | -180–180 |
| **Email shown on About** · `station.email` | Shown on the About page and map popup. Leave empty to show none. | (empty) | text, up to 120 characters |

**Pages and features** — takes effect: At once (reload the page).

| Setting | What it does | Default | Allowed |
|---|---|---|---|
| **Telnet Client** · `pages.telnet` | Station > Telnet (bpq-telnet service). | on | on / off |
| **Chat** · `pages.chat` | Needs BPQ Chat in this LinBPQ. | on | on / off |
| **APRS map** · `pages.aprs` | Shows the APRS Map page in the menu. Turn off if you do not use APRS. | on | on / off |
| **VARA HF Terminal** · `pages.vara` | Shows the VARA HF Terminal page (keyboard chat over VARA HF) in the menu. | on | on / off |
| **VARA callsign check page** · `pages.vara_validator` | Shows the VARA callsign check page, which lists which stations may connect over VARA. Most stations leave it off. | off | on / off |
| **Admin > VarAC Gateway** · `pages.varac_gateway` | For the BPQ-VarAC gateway add-on. | off | on / off |
| **Read BBS mail** · `features.bbs_read` | Email Client and message lists. | on | on / off |
| **Send BBS mail** · `features.bbs_write` | Email Client sending. | on | on / off |
| **NWS page Post buttons** · `features.nws_post` | Posting by hand from the Weather page (not the automatic posting). | on | on / off |
| **Radio (flrig) pages** · `radio.enabled` | Off = Rig pages hidden and no frequency history. | on | on / off |
| **bpq32.cfg RADIO number for the scan list** · `radio.bpq_radio` | 0 = the first flrig RADIO block. | 0 | 0–32 |
| **Highest power the Rig page may set (W)** · `radio.max_power` | 0 = the Rig page does not set power. | 0 | 0–1500 |
| **Dashboard debug logging** · `logging.enabled` | Writes extra detail about what the pages do to the dashboard log. Only turn on while chasing a problem; it makes the log grow quickly. | off | on / off |
| **Rate limit the APIs** · `rate_limit.enabled` | Useful when the dashboard is on the open internet. | off | on / off |

**Live status for your web site** — takes effect: Within a minute.

| Setting | What it does | Default | Allowed |
|---|---|---|---|
| **Share live status (public-status.php)** · `public_status.enabled` | Counts, states and times only: no addresses, ports, passwords or message contents. | off | on / off |
| **Recent RF sessions listed** · `public_status.sessions` | How many recent radio sessions (who, when, how long) the live status shows on your web site. | 6 | 1–12 |

**Phone alerts (ntfy)** — takes effect: At the next check (every 2 minutes). The topic, server and token stay in config.php.

| Setting | What it does | Default | Allowed |
|---|---|---|---|
| **Phone alerts on** · `notify.enabled` | Needs notify.ntfy_topic in config.php. | off | on / off |
| **Watch: LinBPQ node** · `notify.watch.node` | Alert when LinBPQ stops running or stops answering on its telnet port. | on | on / off |
| **Watch: modems** · `notify.watch.modems` | Alert when a radio modem LinBPQ uses (VARA HF, Data2G, Mercury, VHF packet) is not connected. | on | on / off |
| **Watch: radio (flrig)** · `notify.watch.radio` | Alert when flrig (the program that talks to the radio) stops answering. | on | on / off |
| **Watch: paused partners** · `notify.watch.partners` | Alert when the Connect Watchdog pauses a forwarding partner because its connects keep failing. | on | on / off |
| **Watch: disk space** · `notify.watch.disk` | Alert when free space on the computer's disk falls below the amount set under "Alert below free disk". | on | on / off |
| **Watch: database** · `notify.watch.database` | Alert when the dashboard's database stops answering. | on | on / off |
| **Watch: USB sound card / serial port** · `notify.watch.devices` | Alert when a USB sound card or USB serial cable the station used in the last week is missing, for example a Digirig that came unplugged. | on | on / off |
| **Watch: VHF port silent** · `notify.watch.vhf_heard` | Alert when a VHF/UHF packet port has heard no station for the hours set under "VHF port silent after". | on | on / off |
| **Watch: HF APRS beacon** · `notify.watch.hf_aprs` | Not going out (held), or not heard by any iGate. Only while HF beacons are on. | on | on / off |
| **Grace period (minutes)** · `notify.grace_minutes` | A problem must last this long before an alert. | 10 | 0–240 |
| **VHF port silent after (hours)** · `notify.vhf_silent_hours` | 0 = off. | 12 | 0–720 |
| **HF APRS beacon not heard after (hours)** · `notify.hf_unheard_hours` | Beacons sent this long and no iGate passed one on. 0 = off. | 12 | 0–168 |
| **Correct bad White Pages records automatically** · `wp_guard.enabled` | Before your BBS sends its nightly WP update: deletes records named after a region (#NNJ), clears QTHs that are notes (via AREDN Mesh), mends home BBS addresses that are whole mail addresses, written backwards or have spaces. Through BPQ's own White Pages editor; the corrections go out to your partners as user-entered. Off: only a preview. | off | on/off |
| **Also complete home BBS addresses from other records** · `wp_guard.lookup_fixes` | A home BBS with no continent completed with the full address other records give that BBS. Usually right, but a guess: off by default. | off | on/off |
| **Most changes a run** · `wp_guard.max_per_run` | The guard runs every 15 minutes; the rest wait for the next run. | 25 | 1–200 |
| **NET/ROM neighbours to watch** · `notify.netrom_watch` | Neighbour node calls, with SSID as in ROUTES, separated by spaces. An alert when one has not been linked for the minutes below. Empty = off. Admin > NET/ROM shows how steady each link is. | (empty) | up to 200 characters |
| **NET/ROM neighbour not linked after (minutes)** · `notify.netrom_down_minutes` | Checked every 10 minutes (netrom-history.timer), so use 20 or more. | 30 | 10–1440 |
| **Alert below free disk (GB)** · `notify.disk_min_gb` | Free disk space, in gigabytes, below which the disk alert is sent. | 2 | 0.1–10000 |

**Daily sysop report** — takes effect: Next report (06:40).

| Setting | What it does | Default | Allowed |
|---|---|---|---|
| **Send the daily report** · `daily_report.enabled` | One private BBS message a day with what needs attention. | on | on / off |
| **Send to (BBS call)** · `daily_report.to` | Empty = Stalled Mail notify_to, else your callsign. | (empty) | text, up to 10 characters |
| **Also a phone summary** · `daily_report.ntfy` | Also sends a short version of the daily report to your phone. | off | on / off |
| **Include Stalled Mail (no separate message)** · `daily_report.fold_stalled` | Puts the Stalled Mail summary inside the daily report instead of sending it as its own message. | on | on / off |

**NWS weather posting** — takes effect: Next run (every 5 minutes). Routes and extra copies (routes, also) stay in config.php.

| Setting | What it does | Default | Allowed |
|---|---|---|---|
| **Weather page Post address** · `nws.post_destination` | Default address for the Post buttons. | WX@ALLUS | text, up to 40 characters |
| **Post alerts automatically** · `nws.auto_post.enabled` | Posts National Weather Service alerts for your area to the BBS as bulletins, without you doing anything. Off until you turn it on. | off | on / off |
| **Call areas** · `nws.auto_post.call_areas` | FCC call districts, e.g. 4. Each goes to the route address below. | (empty) | one per line |
| **Address per call area** · `nws.auto_post.route_destination` | {n} = the district number. | WX@RN{n}BBS | text, up to 40 characters |
| **Single state (old style)** · `nws.auto_post.area` | Only when no call areas are set. | (empty) | text, up to 2 characters |
| **Single-state address** · `nws.auto_post.destination` | Empty = WX@<state>. | (empty) | text, up to 40 characters |
| **Events (names ending in)** · `nws.auto_post.events` | e.g. Warning, Watch. | Warning, Watch | one per line |
| **Never post these** · `nws.auto_post.exclude` | Exact event names, e.g. Red Flag Warning. | (empty) | one per line |
| **Post at once (event words)** · `nws.auto_post.immediate` | Everything else waits for the digest. | Tornado, Severe Thunderstorm, Flash Flood, Hurricane, Tropical Storm, Storm Surge, Extreme Wind, Tsunami, Blizzard, Ice Storm | one per line |
| **Digest times** · `nws.auto_post.digest_times` | HH:MM in the bulletin time zone, e.g. 06:00, 18:00. Empty = everything posts as it is issued. | (empty) | one per line |
| **Changes bulletin at most every (minutes)** · `nws.auto_post.changes_every_minutes` | Only with digest times. 0 = no changes bulletins between digests. | 0 | 0–1440 |
| **Withdraw when over** · `nws.auto_post.withdraw_when_over` | Bulletins of these kinds are killed once NWS says the alert is over. | Tornado | one per line |
| **Hold a watch for other offices (minutes)** · `nws.auto_post.watch_hold_minutes` | When several weather offices each issue part of the same watch, waits this long after the first part so they can be posted as one bulletin. 0 posts at once. | 10 | 0–120 |
| **Most bulletins per run** · `nws.auto_post.max_per_run` | The most weather bulletins posted in one run (every 5 minutes), so a big outbreak cannot flood the BBS. | 10 | 1–100 |
| **Longest bulletin (bytes)** · `nws.auto_post.max_bytes` | Longest weather bulletin, in bytes. Longer alerts are shortened, with a note saying where to read the rest. | 2500 | 500–20000 |
| **Longest digest message (bytes)** · `nws.auto_post.digest_max_bytes` | A longer digest is sent in parts (1/2, 2/2), nothing left out. Keep it about 300 below the smallest bulletin limit in your partners' connect scripts (MSGTYPES ... B5000 = 5000 bytes): BPQ never forwards a bulletin over that limit but keeps it counted in the queue. | 4500 | 1000–20000 |
| **Bulletin time zone** · `nws.auto_post.timezone` | The time zone used for the times written inside weather bulletins. | America/New_York | Eastern / Central / Mountain / Arizona / Pacific / Alaska … |

**HF path test** — takes effect: Next run (every 15 minutes).

| Setting | What it does | Default | Allowed |
|---|---|---|---|
| **HF path test on** · `hf_path_test.enabled` | Turns the HF path test on. It checks now and then that each partner can still be reached by radio. Off until you turn it on; then it only watches until "live" is also on. | off | on / off |
| **Live (transmit)** · `hf_path_test.live` | Off = watch only: says what it would test. | off | on / off |
| **Partners to test** · `hf_path_test.partners` | linmail.cfg partner names. Empty = every partner with an HF line. | (empty) | one per line |
| **Never test** · `hf_path_test.exclude` | Partners never tested, one callsign per line. | (empty) | one per line |
| **Test after (hours, from)** · `hf_path_test.min_hours` | With no successful HF session for between this… | 24 | 6–168 |
| **Test after (hours, to)** · `hf_path_test.max_hours` | …and this many hours. | 36 | 6–240 |
| **Most test calls a day** · `hf_path_test.max_tests_per_day` | The most test calls in one day, all partners together. | 8 | 1–48 |
| **Least time between tests (minutes)** · `hf_path_test.min_gap_minutes` | The least time between two tests, so the radio is never kept busy with tests. | 60 | 5–720 |
| **Retries when the channel is busy** · `hf_path_test.busy_retries` | If the frequency is in use, how many times to try again before giving up for now. | 3 | 1–10 |
| **Wait after busy (minutes)** · `hf_path_test.busy_wait_minutes` | How long to wait after "channel busy" before trying again. | 5 | 1–60 |
| **Phone alert after failures in a row** · `hf_path_test.notify_after` | How many failed tests in a row to the same partner before your phone is told. | 2 | 1–10 |
| **Connect timeout (seconds)** · `hf_path_test.timeout` | How long a test waits for the partner to answer before calling it a failure. | 150 | 30–600 |

**Network map picture** — takes effect: Next run (every 30 minutes).

| Setting | What it does | Default | Allowed |
|---|---|---|---|
| **Draw the network map picture** · `network_snapshot.enabled` | img/network-snapshot.webp for a home page, redrawn every 30 minutes (only where the network map runs). | on | on / off |
| **Picture width (pixels)** · `network_snapshot.width` | Width of the network map picture made for your web site, in pixels. | 1000 | 600–2000 |

**APRS mail-waiting notices** — takes effect: Within 5 minutes.

| Setting | What it does | Default | Allowed |
|---|---|---|---|
| **Tell listed stations on APRS when personal mail waits for them** · `aprs_mail_notify.enabled` | Sent on APRS-IS as the station's APRS call; iGates near them pass it on. Needs a verified APRS-IS login. | off | on / off |
| **Calls to tell** · `aprs_mail_notify.calls` | Only these get notices. N0CALL = the SSID last heard from it (else no SSID); N0CALL-9 = always that one. | (empty) | one per line |
| **Remind every (hours, 0 = never)** · `aprs_mail_notify.remind_hours` | While the mail is still unread. A new message is always told at once. | 24 | 0–168 |
| **How to connect (added to the notice)** · `aprs_mail_notify.hint` | e.g. C K1AJD-4 3.596/7.1032. Whole words that fit in APRS's 67 characters. | (empty) | text, up to 30 characters |

**Visitors** — takes effect: Next run (every 10 minutes).

| Setting | What it does | Default | Allowed |
|---|---|---|---|
| **Count visits to the web sites** · `visitor_stats.enabled` | Admin > Visitors, from nginx's logs. No IP addresses are kept. | on | on / off |
| **Keep page views for (days)** · `visitor_stats.keep_days` | Daily totals are kept for good. | 90 | 7–400 |
| **Count visits from your own LAN** · `visitor_stats.include_lan` | Counts visits from computers on your own home network too. Normally off, so your own visits do not count. | off | on / off |
| **Never count these addresses** · `visitor_stats.exclude_ips` | e.g. your phone's or your IPv6 network (2001:db8:1:2::/64). Not shown on any page. | (empty) | one per line |

**VHF test connects (link probe)** — takes effect: Next run (every 5 minutes).

| Setting | What it does | Default | Allowed |
|---|---|---|---|
| **Test connects on** · `link_probe.enabled` | For watched stations with "Test connect" set. | on | on / off |
| **Minutes into each slot** · `link_probe.offset_minutes` | How many minutes after the start of each time slot the VHF test connect is made (7 = 00:07, 04:07 ... UTC), to stay clear of other scheduled jobs. | 7 | 0–59 |
| **Connect timeout (seconds)** · `link_probe.timeout` | How long a VHF test connect waits for an answer before calling it a failure. | 150 | 30–600 |

**Stalled Mail** — takes effect: Next page load / daily summary.

| Setting | What it does | Default | Allowed |
|---|---|---|---|
| **Count messages older than (days)** · `stalled_mail.min_days` | A message waiting to be forwarded or picked up for longer than this is listed as stalled. | 15 | 1–365 |
| **List apart after (days)** · `stalled_mail.max_days` | Messages waiting longer than this are counted in a separate "older" group, so very old mail does not crowd the list. | 30 | 2–730 |
| **Daily summary as a BBS message** · `stalled_mail.notify_bbs` | Sends the daily Stalled Mail summary to you as a BBS message. | on | on / off |
| **Summary to (BBS call)** · `stalled_mail.notify_to` | Empty = your callsign. | (empty) | text, up to 10 characters |
| **Summary to the phone** · `stalled_mail.notify_ntfy` | Sends the daily Stalled Mail summary to your phone. | on | on / off |
| **Send even when nothing is stalled** · `stalled_mail.send_when_empty` | Sends the daily summary even on days when nothing is stalled, so you know it ran. | off | on / off |
| **Never list mail to** · `stalled_mail.ignore_to` | Mail to these addresses is never listed as stalled, one per line. WP (White Pages updates) is ignored by default. | WP | one per line |

**APRS and packet ports** — takes effect: After the APRS service restarts (sudo systemctl restart bpq-aprs).

| Setting | What it does | Default | Allowed |
|---|---|---|---|
| **Map range (km)** · `aprs.range_km` | How far around your station, in kilometres, the APRS map shows stations from the internet (APRS-IS). 80 km is about 50 miles. | 80 | 5–2000 |
| **APRS-IS server filter** · `aprs.filter` | Empty = a circle of the map range around you. | (empty) | text, up to 120 characters |
| **VHF packet ports (BPQ port numbers)** · `vhf.ports` | LinBPQ port numbers of your VHF/UHF packet ports, one per line. Empty = the dashboard works them out itself; set them only if it gets them wrong. | (empty) | one per line |
| **VARA FM ports (BPQ port numbers)** · `vhf.varafm_ports` | LinBPQ port numbers of your VARA FM ports, one per line. Empty = worked out by the dashboard. | (empty) | one per line |

**Modems** — takes effect: Next page load.

| Setting | What it does | Default | Allowed |
|---|---|---|---|
| **Mercury** · `mercury.enabled` | Shows the Mercury modem on the pages: auto = only when Mercury is found on this computer (its log, its TNC port or a LinBPQ port), on = always, off = never. | auto | Auto (on when installed) / On / Off |
| **Mercury in the headline figures** · `mercury.in_headlines` | Counts Mercury sessions in the main HF figures (sessions, hours) on RF Connections. Off = shown separately. | off | on / off |
| **Data2G** · `data2g.enabled` | Shows the Data2G modem on the pages: auto = only when Data2G is found on this computer (its log, service or TNC port), on = always, off = never. | auto | Auto (on when installed) / On / Off |
| **Data2G in the headline figures** · `data2g.in_headlines` | Counts Data2G sessions in the main HF figures on RF Connections. Off = shown separately. | off | on / off |
| **open-hf-2800** · `openhf.enabled` | Shows the open-hf-2800 modem on the pages: auto = only when its service or a LinBPQ port named open-hf is found, on = always, off = never. | auto | Auto (on when installed) / On / Off |
| **VARA callsign check: always accept** · `vara_validator.allow` | Callsigns the VARA callsign check always accepts, one per line. | (empty) | one per line |
| **VARA callsign check: always refuse** · `vara_validator.deny` | Callsigns the VARA callsign check always refuses, one per line (test and placeholder calls by default). | NOCALL, TEST, N0CALL, INVALID | one per line |
| **Send the VARA log to the TPRFN server** · `vara_remote.enabled` | Its address stays in config.php. | off | on / off |

**BBS mail and messages** — takes effect: Next run / page load.

| Setting | What it does | Default | Allowed |
|---|---|---|---|
| **BBS connection timeout (seconds)** · `bbs.timeout` | The BBS login itself stays in config.php. | 30 | 5–300 |
| **Bulletins in the quick list** · `messages.bulletin_list_recent` | How many of the newest messages the background job asks the BBS for when it needs more than the quick list. | 100 | 10–2000 |
| **Full bulletin list every (hours)** · `messages.bulletin_full_list_hours` | How often the background job asks the BBS for the complete bulletin list (it is long, so not every run). | 24 | 1–168 |
| **Messages in a quick listing** · `messages.list_quick` | How many of the newest messages the background job asks the BBS for on a normal run (every 5 minutes). | 25 | 5–500 |
| **Keep bulletins in the mail store (days)** · `bbs_mail.bulletin_days` | How many days bulletins are kept in the Email Client's mail store. Personal mail and starred bulletins are not removed. | 90 | 1–3650 |
| **Wait for message text (hours)** · `bbs_mail.wait_for_text_hours` | Then a message is copied without its text. | 48 | 1–720 |
| **Copy bulletins to the mail store** · `bbs_mail.bulletins` | Off = personal and NTS mail only. | on | on / off |
| **Keep system-log history (days)** · `system_logs.history_days` | How many days of System Logs history the dashboard keeps. | 90 | 7–3650 |
| **Warn when the last backup is older than (hours)** · `backup.max_age_hours` | System Audit warns when the last backup is older than this many hours. | 36 | 1–720 |
| **VarAC gateway bulletin name** · `varac_gateway.bulletin_name` | The bulletin name your VarAC gateway uses, so the VarAC Gateway page can find its messages. | VARNET | text, up to 6 characters |
| **VarAC gateway page: days shown** · `varac_gateway.days` | How many days the VarAC Gateway page shows. | 14 | 1–365 |

### 10.42 Network map picture for a home page (patch 1.6.1-p60)

Where the TPRFN network map runs, `scripts/network-snapshot.php` draws a picture of it every 30 minutes (`network-snapshot.timer`, at :07 and :37, as the web user) for a station's own web site: `https://YOUR_MAP_SITE/img/network-snapshot.webp`, about 1000 × 530 pixels and 30–60 KB, with the time it was drawn in the corner.

It reads exactly what the live map reads (`network-api.php?action=overview` for the hubs and hub-to-hub sessions, `?action=all_stations` for the stations, `callsign-lookup.php` for station positions) and draws it the same way: hubs blue, stations yellow, lines coloured by average S/N (green ≥ 10 dB, blue 0–10, amber −10–0, orange −15 to −10, red below −15, grey none) and thicker for more sessions. The background is OpenStreetMap, fetched once (about 35 tiles) into `cache/osm-tiles/` and reused for 30 days as the OSM tile policy asks; the © OpenStreetMap credit is drawn on the picture.

A web page shows it with `<img src="https://YOUR_MAP_SITE/img/network-snapshot.webp">`; to keep it current while the page is open, reload the image every 30 minutes with `?t=` and the time (K1AJD's home page does this, only while the page is visible). Settings (Admin → Settings → Network map picture, or config.php `network_snapshot`): `enabled` (default on), `width` (600–2000), `bbox` ([west, south, east, north], default the lower 48 and southern Canada). Needs PHP GD with WebP (`php-gd`, installed by install.sh). If the default `php` has no GD but another installed PHP has (e.g. `php8.4` beside a `php8.3` default), the script uses that one by itself (patch 1.6.1-p61); don't install `php8.3-gd` if `apt-get install -s` shows it would remove `php8.3-fpm`. Run by hand: `sudo -u www-data php /var/www/bpq-dashboard/scripts/network-snapshot.php`. Log: `network-snapshot.log`.

### 10.43 Visitors: who visits your web sites (patch 1.6.1-p61)

**Admin → Visitors** shows page views on your web sites: per day and per site, which pages, where visitors are (city, region and country, with a map), which site sent them, and phone or computer, for today, 7, 30 or 90 days, plus the latest 100 visits.

`scripts/visitor-stats.py` runs every 10 minutes (`visitor-stats.timer`, as root because nginx's logs are readable by root only). It reads what nginx logged since the last run (it finds the logs with `nginx -T` and follows logrotate) and counts a page view when a browser fetched a page (`/`, `.php`, `.html`, `.htm`) successfully. Since patch 1.6.1-p62 only real pages count: an `.html` / `.htm` file that exists, a `.php` that answers with a web page (not data, so feeds such as `geomag-proxy.php` are left out), or a folder's index page; requests for files that are not there (robots probing for `wp-login.php` and the like) never count. `sudo python3 /var/www/bpq-dashboard/scripts/visitor-stats.py --rebuild` recounts the days still in nginx's logs this way. Each site keeps its own colour on the page and map (patch 1.6.1-p65): dashboard green, map blue, home page (www) orange, others after them. Robots and scripts, API calls, pictures and styles, errors and your own LAN are left out.

**Privacy.** IP addresses and browser strings are not stored anywhere. The place is looked up on the station in the free DB-IP *IP to City Lite* database (about 125 MB, downloaded once a month to `/var/lib/bpq-dashboard/geo/`; credit "IP Geolocation by DB-IP" is shown on the page, as its licence asks), so no lookups go out. Each visitor gets an id made from address and browser with a salt that is thrown away each day: a visitor counts once a day and can't be traced back. Page views are kept 90 days (`visitor_stats.keep_days`), daily totals for good, in `/var/lib/bpq-dashboard/visitors/`; the page reads `data/visitors.json` (closed to the web). A line in your web site's footer such as "Visits are counted by town; no IP addresses are kept" tells visitors.

**Sites.** Where nginx's log has no host name (the usual `combined` format), the site is `map` for `/` and `/index.php` and `dashboard` for everything else. To name sites by host, add `$host` first in the log format; `visitor_stats.sites` gives them short names (`'sites' => ['tprfn.example.net' => 'map']`).

**A web site hosted elsewhere** (on a hosting company) is counted by adding this before `</body>` on each of its pages:

```html
<script>(function(){try{var i=new Image();i.src="https://YOUR-DASHBOARD/sv.php?s=www&p="+encodeURIComponent(location.pathname)+"&r="+encodeURIComponent(document.referrer)+"&_="+Date.now();}catch(e){}})();</script>
```

`sv.php` answers "204 No Content" and stores nothing; nginx's log records the request and the counter counts it as a view of site `www` (another `s=` gives another name). Your own visits from the LAN don't reach it on most routers and aren't counted either way.

**Settings** (Admin → Settings → Visitors, or `config.php 'visitor_stats'`): `enabled`, `keep_days` (7–400), `include_lan`, `exclude_ips` (addresses or networks never counted, e.g. your phone or your IPv6 network). Advanced, config.php only: `logs` (which log files), `sites`, `map_pages`, `exclude_paths` (regular expressions).

**Check:** `sudo python3 /var/www/bpq-dashboard/scripts/visitor-stats.py --status` lists the logs found, the location database and the last days' totals; `--geo-update` downloads the database now; `--rebuild` rebuilds the page from what is kept. Log: `visitor-stats.log`.

### 10.44 APRS mail-waiting notices (patch 1.6.1-p67)

When personal mail is waiting on your BBS for a station on your list, the APRS service sends that station an APRS message, for example `K1AJD BBS: 2 msgs waiting for N0CALL. C K1AJD-4 3.596/7.1032`, as your APRS call on APRS-IS; an iGate near the station passes it to them on the air. It tells them once for each new message and again every 24 hours (`remind_hours`) while mail is still unread, and stops when they have read it.

- **Only listed calls** get notices (Admin → Settings → APRS mail-waiting notices, or `config.php 'aprs_mail_notify' => ['enabled' => true, 'calls' => ['N0CALL', 'W1XYZ-7'], 'remind_hours' => 24, 'hint' => 'C K1AJD-4 3.596/7.1032']`). A call without SSID is sent to the SSID last heard from it on APRS in the past week (else the plain call); with an SSID, always to that one.
- **Waiting mail** is what Admin → Stalled Mail calls *waiting for pickup*: personal messages BPQ still shows unread (N), addressed to someone on this BBS, as listed by the message-text job every 5 minutes. A message read long after it arrived may be counted until BPQ's next full listing (up to a day), so one extra reminder can follow.
- **Sending:** APRS-IS only (it needs a verified APRS-IS login and is skipped while *RF only* is on), up to 3 tries 2½ minutes apart until the station acks; notices appear on the APRS page with your other sent messages. The *hint* is added as whole words that fit in APRS's 67 characters.
- Log: the APRS service journal (`journalctl -u bpq-aprs | grep "Mail notice"`).

## 11. Security Hardening

> **Important:** Do not skip this section if your server is accessible from the internet.


### 10.45 HF reach on the APRS map (patch 1.6.1-p68)

Turn on the **📡 HF** filter on the APRS map (it shows when VARA HF APRS is set up on Station > Modems).
Lines are drawn from your station, and a button at the top right (*📡 HF reach · N heard · N iGates*) opens
the panel; ✕ closes it and leaves the lines (patch 1.6.2-p1). The map zooms to the lines once, when the filter
is turned on:

| Line | What it is |
|------|------------|
| Green, solid | Stations **you heard** on VARA HF APRS. A station that sent only a status or a message (no position) is still listed, and placed from QRZ / callook.info |
| Orange, dashed | HF **iGates that heard you**: your HF call's packets came back from APRS-IS with `qAR,<iGate>` in the path |

Each list gives the distance in miles, how many times and when last; pick 24 h, 7 d or 30 d. Hover a
dot for the call. The panel refreshes every 2 minutes.

Things to know:
- APRS-IS keeps only the **first** copy of a packet, so when several iGates hear the same beacon only
  one is credited. aprs.fi's raw packets for your HF call show the same. Over a few days the list fills out.
- Heard-by needs your daemon connected to APRS-IS and your own HF call inside its filter area (it always is,
  the filter is centred on your station).
- Places that come from QRZ / callook.info are home addresses, not where the station was.
- Data: `cache/aprs/hf-reach.json`, kept 30 days (at most 4000 entries each); API
  `bpq-aprs.php?action=hf_reach&days=1|7|30`.

### 10.46 More for HF APRS (patch 1.6.1-p69)

**When it works.** The HF reach panel (§10.45) also draws a chart by UTC hour: green bars = frames heard
on HF, orange bars = your beacons that reached an iGate, small ticks = beacons sent. Hover a bar for the
numbers and your local hour. Over 30 days it shows when 30 m opens from your station, which helps place
the APRS stop in the scan blocks. Under the iGate list: beacons sent, the share that reached an iGate,
messages gated to HF, and the US states of the iGates.

**Beacon alerts** (phone, Station Watch §10.24), only while the HF beacon is ticked:

| Alert | When |
|-------|------|
| The HF APRS beacon is not going out | no HF beacon was sent for 3 beacon periods. The alert says why it is held (radio not on the APRS frequency, flrig not answering, BBS sessions) |
| The HF APRS beacon is not heard | beacons went out for `notify.hf_unheard_hours` (default 12) and no iGate passed one to APRS-IS. Check transmit audio, antenna and tuner, frequency; aprs.fi shows raw packets for the HF call |

A message also comes when each clears. Admin > Settings > Phone alerts: *Watch: HF APRS beacon*, *HF APRS
beacon not heard after (hours)* (0 = off).

**Gate messages to HF-only stations** (Station > Modems > VARA HF APRS, transmit section; off by default).
The transmit half of an iGate:
- an APRS-IS message or ack addressed to a station heard **directly** on VARA HF in the last hour, and not
  seen on APRS-IS itself, is sent on to it over HF, from your HF call, in third-party form
  (`}W5ABC>APRS,TCPIP,K1AJD-6*::N0CALL-7 :text{12`), so the receiver sees who it is from;
- never a message from a station already on HF, never NOGATE / RFONLY / TCPXX paths, each message once in
  30 minutes; HF's own limits apply (held during BBS sessions and off the APRS frequency, 4 frames a minute);
- the reply goes back the normal way: heard on HF, iGated to APRS-IS (keep the HF iGate on *messages* or
  *all*: APRS-IS sends messages for a station to the iGate that last passed on its packets);
- mail-waiting notices (§10.44) also go out on HF to a station heard there, and still do when RF only is on.

This is automatic operation on HF: keep the APRS frequency inside the 30 m automatic-control segment
(10.140–10.150 MHz, §97.221(b)).

**HF beacon comment.** Modems page, transmit section: a comment (43 characters) used only by the HF
beacon, for example `BBS K1AJD-4 msgs ok 10.1482 USB`. Empty = the comment from APRS > Station Info.

**Reports.** The daily sysop report has an *HF APRS (24 h)* section. `public-status.php` (live status for
your web site) has `hf_aprs` for 7 days: stations heard, iGates that heard you (call, miles, US state) and
the farthest of each. All of it is public on APRS-IS already.

### 10.47 NET/ROM neighbours and destinations (patch 1.6.2-p3)

**Admin > NET/ROM** (`admin/netrom.php`, admin login) shows what the node's own `ROUTES` and `NODES`
commands say, with a week of history:

- **Tiles:** neighbours linked now out of all known, destinations, the last neighbour change, and when
  the node was read.
- **Neighbours** (every line of `ROUTES`, not only the linked ones): port, *Linked* (the `>` in
  ROUTES) or *Known*, quality 0–255 with the lowest–highest of the week, `!` locked (quality set by
  hand), destinations through it, the share of 10-minute checks that found it linked over 24 hours
  and 7 days, an hour-by-hour strip of the last 24 hours (green linked all hour, amber part of it, grey
  not linked), and when it was last linked. Click a heading to sort. A neighbour that is not linked
  is not a fault in itself: many NET/ROM links come up only when traffic or a NODES broadcast needs them.
- **Destinations over 7 days:** a chart of the number of destinations and of linked neighbours.
- **Destinations:** every `ALIAS:CALL` in NODES, searchable, with filters *New this week* and *This
  station* (your own applications, same base call). Click one to see the node's `N CALL` answer: the
  routes it would use to reach it (cached 5 minutes, at most one lookup a minute). Destinations no
  longer listed are kept for 30 days with when they were last seen.
- **What changed:** neighbours linked, unlinked, new or gone from ROUTES, quality changes of 10 or
  more, destinations new, gone and back, and the node not answering; 7 days.

**How it reads the node.** `includes/netrom.php` logs in to LinBPQ's telnet port once with `bbs.user` /
`bbs.pass` from config.php (as the Telnet page's NetROM list always has), goes to the node prompt,
sends `PAGE 0`, `NODES`, `ROUTES` and `BYE`. Nothing is changed in LinBPQ. The answer is kept in
`cache/netrom/latest.json` for two minutes and shared, so the Telnet page's list (every 30 seconds) and
this page log in at most once every two minutes between them (before, the Telnet page logged in every
30 seconds while it was open). **⟳ Read the node now** skips the cache.

**History.** `scripts/netrom-history.php` runs every 10 minutes (`netrom-history.timer`, as the web
user) and writes `cache/netrom/history.json` (samples and events 7 days, destinations seen 30 days).
`sudo -u www-data php /var/www/bpq-dashboard/scripts/netrom-history.php --show` prints the latest
sample and changes. System Audit checks the timer.

**Card.** Admin > LinBPQ Status has a *NET/ROM* tile (neighbours linked / known, destinations, last
change) that links to the page; it reads the cache only. The Telnet page's NetROM list has a link
*All neighbours and history →* in a browser that has opened an admin page.

**Phone alert** (Station Watch, §10.24; off until neighbours are listed). Admin > Settings > Phone
alerts: *NET/ROM neighbours to watch* (`notify.netrom_watch`, calls with SSID as in ROUTES, separated by
spaces, e.g. `N0CALL-7 W1AW-7`) and *NET/ROM neighbour not linked after (minutes)*
(`notify.netrom_down_minutes`, default 30). One message when a listed neighbour has not been linked
that long (*NET/ROM neighbour N0CALL-7 is not connected*), one when it is linked again. List only
neighbours whose link should stay up (an AXIP partner your node keeps linked), not on-demand ones.

### Admin login (required) and LAN-only (optional)

Everything in `/admin/`, `install-check.php` and `health-check.php` must ask for the admin login. Check it from any machine (each line should print `401`):

```bash
for u in /admin/bpq-maintenance.html "/admin/partners-api.php?action=validate" /install-check.php /health-check.php; do
  curl -s -o /dev/null -w "%{http_code}  $u\n" -A 'Mozilla/5.0' "https://YOUR_HOST$u"
done
```

`install.sh` and `bpq-dashboard.conf` set this up with one `location ^~ /admin/` block. If several site names (server blocks) share the same web root, each one needs it, or a redirect to the protected one. Before v1.5.13 the templates protected only the old top-level page names, which no longer exist, so re-check older installs. The Maintenance page also shows the result at the top every time it opens.

To **also** allow the admin pages only from your home network, add `allow`/`deny` lines inside that same `/admin/` block. `nginx-maintenance-block.conf` shows where. Don't add a second `/admin/` block.

```nginx
location ^~ /admin/ {
    auth_basic           "YOURCALL Admin";
    auth_basic_user_file /etc/nginx/.bpq-mgmt-auth;
    allow 10.0.0.0/8;
    allow 192.168.0.0/16;
    allow 127.0.0.1;
    deny all;
    # ... the existing nested PHP block and try_files stay as they are
}
```

Then: `sudo nginx -t && sudo systemctl reload nginx && echo RELOADED`. Check that `RELOADED` prints: until nginx reloads, it keeps using the old rules even though the file has changed.

### HTTPS and the firewall (IPv6 too)

If the dashboard can be reached from outside your home network:

1. **Use HTTPS**, so the login and your mail aren't sent in clear text: `sudo certbot --nginx -d your.domain`.
2. **Check the firewall for IPv4 and IPv6.** Many home connections now give the server a public IPv6 address that bypasses the router's port forwarding, and LinBPQ listens on every address by default. Only 80/443, and anything you mean to share such as forwarding ports, should be open:
   ```bash
   sudo iptables -S INPUT | head -3
   sudo ip6tables -S INPUT | head -3      # policy should be DROP, not ACCEPT
   sudo ss -tlnp | grep -E 'linbpq|:80 |:443 '
   ```
3. Read `SECURITY.md` (in the dashboard folder). It lists everything that matters for running the dashboard safely and how to report a security problem.

**No firewall yet? (v1.5.19)** `tools/setup-firewall.sh` sets up ufw for a packet station. It asks: your home network (detected, you confirm it), SSH from home only or anywhere, the dashboard from home only or anywhere, BPQ telnet/FBB from home only or anywhere (for forwarding partners who connect in). BPQ's web-management port stays home-only; VARA HF's syslog (UDP 514, from the VARA computer) and BPQ AXIP/AXUDP ports from `bpq32.cfg` are added by themselves. The address of the SSH session you run it from is always allowed, so you can't lock yourself out. It shows every rule and asks again before switching ufw on, and offers fail2ban. On a server where ufw is already on, it only adds the rules that are missing.

```bash
sudo bash /var/www/bpq-dashboard/tools/setup-firewall.sh --dry-run   # questions + the rules, nothing changed
sudo bash /var/www/bpq-dashboard/tools/setup-firewall.sh             # the real run
sudo ufw status numbered                                             # check;  undo: sudo ufw disable  (or ufw reset)
```

The installer offers it as its last step (default No).

### Protect the data directory (Apache only)

The nginx configuration from the installer already refuses `/data/`. On Apache:

```bash
echo "deny from all" | sudo tee /var/www/bpq-dashboard/data/.htaccess
```

### Change default passwords

- Linux user password: `passwd`
- BPQ BBS password — change in bpq32.cfg AND update config.php to match
- Dashboard admin login (Email Client, Chat, admin pages, Install Check, Health Check) — Maintenance → *Admin login* → **Change admin password** (v1.5.19), or over SSH `sudo htpasswd -B /etc/nginx/.bpq-mgmt-auth admin` (use your admin user name; it asks for the new password)

### Configure sudoers for www-data

The Firewall Status and System Audit pages need read-only access to a few system commands. The package has the rules ready in `www-data-tools.sudoers`:

```bash
sudo cp /var/www/bpq-dashboard/www-data-tools.sudoers /etc/sudoers.d/www-data-tools
sudo chmod 440 /etc/sudoers.d/www-data-tools
sudo visudo -c
```

It allows exactly these commands, with exactly these arguments, and nothing else:

```
www-data ALL=(root) NOPASSWD: /usr/sbin/iptables -L -n --line-numbers -v
www-data ALL=(root) NOPASSWD: /usr/sbin/ip6tables -L -n --line-numbers -v
www-data ALL=(root) NOPASSWD: /usr/bin/fail2ban-client status
www-data ALL=(root) NOPASSWD: /usr/bin/fail2ban-client status *
www-data ALL=(root) NOPASSWD: /usr/bin/ss -tlnp
www-data ALL=(root) NOPASSWD: /usr/sbin/nginx -t
```

v1.5.19 adds one rule that changes something: the Maintenance page's *Change admin password*. It may only run a small root-owned helper, which changes the password of an admin login already in `/etc/nginx/.bpq-mgmt-auth` (password on stdin, never logged):

```
www-data ALL=(root) NOPASSWD: /usr/local/sbin/bpq-dashboard-set-admin-password *
```

The helper must be a root-owned copy outside the web folder (the web user can write in the web folder, so a sudo rule pointing there would hand it root):

```bash
sudo install -o root -g root -m 755 /var/www/bpq-dashboard/tools/set-admin-password /usr/local/sbin/bpq-dashboard-set-admin-password
```

Without the helper or the rule, the page says so and shows the `htpasswd` command instead.

**Admin → Audio Map (v1.5.57)** shows which programs have the sound cards open, through which shared ALSA device, and the cards' mixer levels. Seeing other users' programs and the mixers needs root, so it uses a second small, root-owned, **read-only** helper (it reads `/proc` and runs `amixer`, prints no command lines or secrets, takes no arguments). The rule is in `www-data-tools.sudoers` (`/usr/local/sbin/bpq-dashboard-audio-map ""`, where `""` allows no arguments); install.sh and update.sh install the helper with the rules. By hand:

```bash
sudo install -o root -g root -m 755 /var/www/bpq-dashboard/tools/audio-map-helper /usr/local/sbin/bpq-dashboard-audio-map
```

Without it the Audio Map still shows the cards, `/etc/asound.conf` and LinBPQ's ports, and says what's missing.

**Admin → LinBPQ Status (v1.5.94) and Node Debug's restart reasons (v1.5.95–96)** use a third root-owned, **read-only** helper, `/usr/local/sbin/bpq-dashboard-linbpq-status` (from `tools/linbpq-status-helper`). It finds how LinBPQ runs (systemd, screen, tmux), copies its console, and reads the system's records about it: the service's starts and stops, kernel crash and out-of-memory lines, core dumps, the list of boots, sudo / su / cron / shutdown lines that concern LinBPQ or a reboot, root's logins (`last`), and scheduled jobs that were running when LinBPQ was stopped. It sends nothing to LinBPQ, masks password and `USER=` lines, and drops working folders from sudo lines. Two rules, with the only arguments allowed:

```
www-data ALL=(root) NOPASSWD: /usr/local/sbin/bpq-dashboard-linbpq-status ""
www-data ALL=(root) NOPASSWD: /usr/local/sbin/bpq-dashboard-linbpq-status console
```

install.sh installs it; update.sh installs or refreshes it when those rules are in `/etc/sudoers.d/www-data-tools` (answer yes to the admin pages' sudo rules). By hand:

```bash
sudo install -o root -g root -m 755 /var/www/bpq-dashboard/tools/linbpq-status-helper /usr/local/sbin/bpq-dashboard-linbpq-status
```

Without it LinBPQ Status says so, and Node Debug still explains restarts from its own log and the Connect Watchdog's (*Probably Watchdog* / *Unknown*, with troubleshooting steps).

**Station → Modems (v1.5.97)** uses a fourth root-owned helper, `/usr/local/sbin/bpq-dashboard-modem-view` (from `tools/modem-view-helper`). It lists the modem windows (VARA HF / FM, flrig, QtSoundModem, ARDOP, Mercury, Data2G, fldigi, matched by the start of their title) on the X desktops running on the station, and takes a picture of one with `xwininfo` and `xwd`, using the X server's own login file. It only reads pixels: no click, key, window move or program start. Two rules; the helper accepts only a window it lists:

```
www-data ALL=(root) NOPASSWD: /usr/local/sbin/bpq-dashboard-modem-view list
www-data ALL=(root) NOPASSWD: /usr/local/sbin/bpq-dashboard-modem-view snap *
```

It needs `x11-utils` and `x11-apps` (`sudo apt install x11-utils x11-apps`; install.sh and update.sh add them where a desktop runs). install.sh installs the helper; update.sh installs or refreshes it when those rules are in `/etc/sudoers.d/www-data-tools`. By hand:

```bash
sudo install -o root -g root -m 755 /var/www/bpq-dashboard/tools/modem-view-helper /usr/local/sbin/bpq-dashboard-modem-view
```

Mercury and Data2G on the same page don't use sudo: the `bpq-modem-relay` service reads their own monitors on 127.0.0.1 (Mercury's `ui_port`, §10.17; Data2G's `--web-port`, §10.18) and sends them no command.

**open-hf-2800 on the same page (patch 1.6.1-p29)** doesn't use sudo either. The page's PHP (not the browser) opens the modem's local API (`127.0.0.1:7350` by default, read from the `open-hf-2800` service's `--host`/`--api-port`), takes the `LINK_STATUS` snapshot the modem sends on connect, asks `GET_HEARD`, and hangs up. Those are the only two requests ever sent: no transmit, tune or setting command. The answer is cached for 4 seconds in `cache/openhf-status.json`, so several open pages make one connection between them. An API address that isn't this computer is refused. Settings: `config.php` → `'openhf'`.

**Winlink by RF on RF Connections (patch 1.6.1-p30)** is read-only too. `rf-connections-api.php?action=cms&days=N` reads `rms_connections` (filled from `CMSAccess_*.log` by `scripts/parse-system-logs.py`) and, for each CMS session, looks for an `rf_connections` row of the same base call starting within 5 minutes of it. If one is found the session is listed with that row's modem and frequency; if not, it is only counted (Telnet clients and the station's own polls). Bytes are the CMS log's *Bytes Sent* (to Winlink) and *Bytes Received* (from Winlink). If `rms_connections` doesn't exist yet the card says so; nothing else on the page depends on it.

> Both `status` and `status *` lines are needed: in sudoers `*` needs at least one argument, so it doesn't cover bare `status` (the jail list).
>
> Paths are Debian / Ubuntu's; `command -v iptables ip6tables fail2ban-client ss nginx` shows yours. A sudo rule must match the command exactly, so after an upgrade copy the file again (the 2026-10-25 version replaced rules that no longer matched what the pages run).

The pages run these with `sudo -n`, so a missing rule never hangs a page: the row says what it couldn't check and shows the command above. Everything else on both pages works without sudo.

### Public-mode

If the dashboard will be internet-facing, set in config.php:

```php
'security_mode' => 'public',
```

This turns off everything that writes to the BBS (Send, Forward, Kill in the Email Client, and NWS posting), turns on the dashboard's own rate limiting and keeps CORS same-origin. It doesn't replace the admin login; keep that on everything that acts as your station.

---

### Telnet access for a guest (patch 1.6.1-p11)

To let a ham use the Telnet Client from outside without your admin login (which opens Maintenance, Settings and Modems): give them **a Telnet-only web login** and **their own BPQ account without SYSOP**. In the nginx site, put the Telnet page's live connection (`location ^~ /ws/telnet`) and YAPP downloads (`location ^~ /yapp-files/`) under their own login file, keeping your network allowed without a login:

```nginx
    satisfy any;
    auth_basic           "BPQ Telnet Access";
    auth_basic_user_file /etc/nginx/.bpq-telnet-auth;
    allow 10.0.0.0/8; allow 192.168.0.0/16; allow 172.16.0.0/12; allow 127.0.0.1;
    deny all;
```

(`bpq-telnet.html` itself may then be public: without the connection it can do nothing; `bpq-vara.html` and `/ws/vara` stay under the admin login, they transmit.) Then per guest:

```bash
sudo htpasswd -B /etc/nginx/.bpq-telnet-auth W1XYZ      # web login (-c only for the very first one)
# bpq32.cfg, Telnet port CONFIG (stop LinBPQ, edit, start):  USER=w1xyz,TheirPassword,W1XYZ,,
```

The guest opens `https://<sysop site>/bpq-telnet.html`, presses **🔑 Log in** for the web login, connects, and logs in to the node with the BPQ account. At BPQ's `password:` prompt the input box becomes a password field (dots; since patch 1.6.1-p12), so a phone keyboard can't capitalise or autocorrect it.

If the guest gets through the web login but the node keeps turning them away: BPQ passwords are **case-sensitive** (the user name isn't). Check that LinBPQ was restarted after the `USER=` line was added (`stat -c %y bpq32.cfg` earlier than `ps -o lstart= -C linbpq`), that the line is between the Telnet port's `CONFIG` and `ENDPORT`, and that the password has no `;` (starts a comment), `,`, space, `#` or `=`. Logging in as the guest yourself shows whether it's the account or their device; letters and digits only, no capitals, is the easiest password to give someone on a phone. To remove: `sudo htpasswd -D /etc/nginx/.bpq-telnet-auth W1XYZ` and delete the `USER=` line.

## 12. Troubleshooting

When something stops working, always start with the **System Audit** page (`/admin/system-audit.html`). It diagnoses most problems automatically.

### Page won't load — "This site can't be reached"

nginx is not running or has a configuration error.

```bash
sudo systemctl status nginx
sudo systemctl start nginx
sudo nginx -t
sudo journalctl -u nginx -n 30
```

### 502 Bad Gateway

nginx can't reach PHP: either PHP-FPM is not running, or the site file points at a socket that doesn't exist.

```bash
systemctl list-units 'php*-fpm*'          # shows your version, e.g. php8.5-fpm
sudo systemctl restart php8.5-fpm         # use the name shown above
ls -l /run/php/                           # the socket PHP really listens on
sudo grep -n fastcgi_pass /etc/nginx/sites-enabled/*
```

Every `fastcgi_pass` line must name a socket that `ls` shows, with its version number (`php8.5-fpm.sock`). Installers before 2026-10-30 could write the generic `/run/php/php-fpm.sock`, which doesn't exist on some systems (seen on Ubuntu with PHP 8.5). Fix it with your version:

```bash
SITE=/etc/nginx/sites-enabled/bpq-dashboard
sudo sed -i --follow-symlinks \
  's|php-fpm.sock|php8.5-fpm.sock|g' $SITE
sudo nginx -t && sudo systemctl reload nginx
```

The nginx error log shows this as `connect() to unix:/run/php/php-fpm.sock failed (2: No such file or directory)`. Install Check (*PHP-FPM socket in site config*) and System Audit flag it.

### 500 Internal Server Error on the admin pages (and Email Client, Chat, Install Check)

Usually the web server can't read the admin login file. The error log shows:

```
[crit] open() "/etc/nginx/.bpq-mgmt-auth" failed (13: Permission denied)
```

```bash
sudo tail -20 /var/log/nginx/bpq-dashboard.error.log
ls -l /etc/nginx/.bpq-mgmt-auth            # should be: -rw-r----- root www-data
sudo chown root:www-data /etc/nginx/.bpq-mgmt-auth
sudo chmod 640 /etc/nginx/.bpq-mgmt-auth
```

No reload is needed; the next request reads the file. Installers before 2026-10-30 left it `root:root` (fixed: the installer and `fix-permissions.sh` now set `root:www-data 640`). If the file is missing altogether, nginx also answers 500; create it with `sudo htpasswd -cB /etc/nginx/.bpq-mgmt-auth admin` and run the two lines above.

### 503 Service Temporarily Unavailable / 429 Too Many Requests

nginx's rate limiter turned the request away — PHP is fine (a PHP failure shows as 502 or 504). The sample nginx configs allow each visitor about 5 PHP requests per second plus a short burst. Older configs answer with **503**, current ones with **429**.

Confirm it and see which page and zone caused it:

```bash
sudo grep "limiting requests" /var/log/nginx/error.log | tail -10
```

Each line names the zone (`... by zone "dashboard_api"`), the client IP and the request. Common causes:
- **A bulk action in the Email Client** (Mark Read on a big selection, Empty folder, bulk Kill) on an older `bbs-messages.html`. Since 2026-10-19 the page paces these itself — update the page and hard-refresh (Ctrl+Shift+R).
- **Both sites sharing one rate-limit bucket** in an older two-site config, so a busy page on one site gives 503s on the other. Merge the 2026-10-19 `limit_req` changes from `bpq-dashboard.conf` (separate zone for the BPQ site, home pages on the page bucket), then `sudo nginx -t && sudo systemctl reload nginx`.
- **Several devices behind one router** count as one visitor; that is normal and rarely enough on its own.

To see who is sending the most requests:

```bash
sudo tail -n 20000 /var/log/nginx/access.log | awk '{print $1}' | sort | uniq -c | sort -rn | head -5
```

### "JSON.parse: unexpected character" on dashboard page

PHP-FPM crashed during the request. Common causes:
- A network call inside the PHP timed out (defensive timeouts added in v1.5.12 prevent this)
- PHP-FPM hit a memory limit
- Bad sudoers configuration

```bash
# the installer's site logs to /var/log/nginx/bpq-dashboard.error.log
sudo tail -50 /var/log/nginx/error.log
sudo tail -50 /var/log/php*-fpm.log
sudo systemctl restart 'php*-fpm'
```

### Log Viewer: "JSON.parse: unexpected end of data" on some logs

Up to v1.5.16 the Log Viewer's PHP sent an empty reply for any log holding bytes that aren't valid UTF-8 — usually the BBS-session logs (Message text job, Email Client (BBS), Dashboard log). Fixed in v1.5.17 (`admin/log-viewer-api.php` 1.3.1): those bytes show as **�**. Update `admin/log-viewer-api.php` and `admin/log-viewer.html`, then reload with Ctrl+Shift+R. To see which lines of a log have such bytes:

```bash
LANG=C.UTF-8 grep -naxv '.*' /var/log/bpq-dashboard/bbs-messages.log | head
```

If the page now says *"Empty reply from the server"* or *"Server reply was not JSON"*, the PHP error is in the web-server error log (above).

### YAPP transfer fails

- Are you in FBB mode? YAPP requires BPQ's FBB port (8011 by default), not the standard telnet port. If yours is different and the dashboard can't read `bpq32.cfg`, set `'fbb_port' => N` in the `bbs` section of `config.php` and restart bpq-telnet.
- Is bpq-telnet daemon running? `sudo systemctl status bpq-telnet`
- Check `/var/log/bpq-dashboard/bpq-telnet-daemon.log` for protocol errors (Admin → Logs → bpq-telnet).

### Telnet or VARA page can't connect

- Is the service running? `sudo systemctl status bpq-telnet bpq-vara`
- Telnet: a port is refused, or the buttons show the wrong port — the page uses `bbs.port` from `config.php` and the FBB port from `bpq32.cfg` (or `bbs.fbb_port`). After changing `config.php`, `sudo systemctl restart bpq-telnet`; its log (Log Viewer → *bpq-telnet*) lists the allowed ports when it starts.
- Does the web server pass `/ws/telnet` and `/ws/vara` through? The installer's site file does from 2026-10-25; an older one doesn't — re-run the installer or copy the blocks from `nginx-bpq-dashboard.conf`.
- VARA: `sudo journalctl -u bpq-vara -n 30` shows the login, the VARA port it chose and the `ATT` reply (Section 9). NetROM list empty: the error under the list says whether the `bbs` login or `station.node` is the problem.

### Chat or VARA terminal shows "daemon not connected"

```bash
sudo systemctl status bpq-chat bpq-vara
sudo journalctl -u bpq-chat -n 30
sudo systemctl restart bpq-chat
```

### Email Client or message text job: "Login refused" / "Login failed"

The dashboard logs in with `bbs.user` / `bbs.pass` from `config.php`. The message names the step and the last line BPQ sent.

- *Login refused* — BPQ rejected the user name or password: make them match the `USER=` line in `bpq32.cfg`.
- *nothing came back after the password* — LinBPQ stopped answering; check it's running and the port (`bbs.port`) is its telnet port.
- *No BBS prompt after 'bbs'* — the BBS application has another name: set `bbs.alias` to it (`APPLICATION` line in `bpq32.cfg`).
- Plain *"Login failed"* on v1.5.17 or earlier: BPQ's greeting had no `}`; update to v1.5.18.

Test by hand: `sudo -u www-data php /var/www/bpq-dashboard/scripts/fetch-message-bodies.php --dry-run --limit=1`, or `telnet localhost <bbs.port>` and log in as the dashboard does.

### "BBS password not configured" error

Open config.php and set `'pass'` under `'bbs'` (still `'CHANGE_THIS_PASSWORD'` in a copied example) to your BPQ sysop password.

### Forwarding to one partner stopped (Connect Watchdog)

If the RF Connections tile is red with ⏸ *Paused until HH:MMZ*, the Connect Watchdog (§10.1) paused that partner after 2 failed attempts in a row. It resumes by itself at that time.

```bash
sudo python3 /var/www/bpq-dashboard/scripts/connect-watchdog.py --status          # who is paused, until when
sudo tail -30 /var/log/bpq-dashboard/connect-watchdog.log                         # why
sudo python3 /var/www/bpq-dashboard/scripts/connect-watchdog.py --resume N3MEL    # enable it now (restarts LinBPQ)
sudo python3 /var/www/bpq-dashboard/scripts/connect-watchdog.py --test-notice     # v1.5.45: send a test BBS notice
```

- **It keeps pausing the same partner:** check the partner is on the air and the ConnectScript is right (`linmail.cfg`; RF Connections → Failures). A partner that's only on the air at set times can go in `'watchdog' => ['exclude' => ['N3MEL']]`.
- **A partner isn't watched** (*not in linmail*): the tile's call must match its forwarding entry's name (N3MEL-2 → `N3MEL`).
- **Forwarding is off but no tile is red:** `Enabled = 0` was set by hand or by another tool, so the watchdog leaves it alone. Set `Enabled = 1` with LinBPQ stopped.
- **Nothing in the log:** it isn't scheduled. Check `sudo crontab -l | grep connect-watchdog`.
- **No BBS messages about pauses** (*BBS message not sent: no BBS prompt after login* in the log): before v1.5.45 the watchdog went on to the BBS only when the node's greeting ended in `}`. A greeting (CTEXT) that ends with other text, such as a list of node aliases, left it at the node. It now logs in the same way as the rest of the dashboard. Check with `--test-notice`.
- **Every pause and resume restarts LinBPQ** (about 12 s). LinBPQ reads `linmail.cfg` only when it starts, so a pause and its resume are two restarts, and any session in progress (VARA, Mercury, telnet) is dropped. Several partners paused in one day means several restarts. If that's too many, raise `watchdog.fail_count` or exclude a partner that is only on the air at set times.

### Firewall page says the rules could not be read

The sudo rules are missing or out of date (see Security Hardening → Configure sudoers for www-data). Copy `www-data-tools.sudoers` again; sudo picks the change up at once, nothing needs restarting.

### Rig Status shows "flrig offline"

The page now shows the actual error from the API. Common causes:
- flrig not running on the configured `flrig_host`
- flrig not connected to the radio (its title bar must show the radio model)
- Firewall blocking 12345/tcp between the server and the flrig computer
- Wrong host in config.php `radio.flrig_host`

```bash
# Test connectivity
nc -zv YOUR_FLRIG_HOST 12345

# Test flrig RPC
curl -s -X POST http://YOUR_FLRIG_HOST:12345/RPC2 \
  -H "Content-Type: text/xml" \
  -d '<?xml version="1.0"?><methodCall><methodName>rig.get_vfo</methodName><params></params></methodCall>'
```

### Dashboard shows "No data" or blank charts

The web server cannot read your BPQ log files.

```bash
sudo -u www-data ls /var/www/bpq-dashboard/logs/
sudo -u www-data cat /var/www/bpq-dashboard/logs/log_$(date +%y%m%d)_BBS.txt | head -3
```

`Permission denied` with LinBPQ inside a home folder: see the next section.

### LinBPQ in a home folder (Ubuntu 21.04+, Linux Mint 21+)

These systems make `/home/<user>` private, so the web server can't see a LinBPQ folder inside it: every log page stays empty, Traffic finds no reports. The installer (v1.5.19) checks this and offers the fix; Install Check's *LinBPQ folder* row prints these commands for your path. Example for `/home/n3mel/linbpq`:

```bash
sudo apt install -y acl
sudo setfacl -m u:www-data:x /home/n3mel                     # pass through only
sudo setfacl -m u:www-data:rx /home/n3mel/linbpq             # list the LinBPQ folder (Traffic_*.txt live here)
sudo setfacl -R -m u:www-data:rX /home/n3mel/linbpq/logs     # read the logs
sudo setfacl -d -m u:www-data:rX /home/n3mel/linbpq/logs     # ... and the ones LinBPQ writes later
sudo -u www-data ls /home/n3mel/linbpq/logs | tail -3        # test
```

The web server can't read anything else in the home folder, and `bpq32.cfg` (your BPQ passwords) stays closed; give it read on that one file only if you need the Rig page scan list or the VARA HF Terminal without `vara.bpq_port`. Don't `chmod 755` the home folder or add `www-data` to your group: both open the whole home folder. Undo with `sudo setfacl -b <folder>`. Since v1.5.19 the dashboard writes its own logs to `/var/log/bpq-dashboard`, so it no longer needs write access to LinBPQ's logs folder.

### Connect Log page is empty

BPQ writes `ConnectLog_YYMMDD.log` only with `LogAllConnects=1` in the main section of `bpq32.cfg` (before the first `PORT`). Add it, restart LinBPQ, and new connections appear. (`LOGGING=1` on the telnet port writes `Telnet_*.log`, which this page doesn't read.)

### Permission denied on cache or data directories

```bash
sudo chown -R www-data:www-data /var/www/bpq-dashboard/cache /var/www/bpq-dashboard/data /var/www/bpq-dashboard/yapp-files
sudo chmod 750 /var/www/bpq-dashboard/cache /var/www/bpq-dashboard/data
```

`sudo bash /var/www/bpq-dashboard/fix-permissions.sh` (try `--dry-run` first) resets the whole folder to the installer's scheme.

### APRS map shows no stations

Check daemon status and APRS-IS connection.

```bash
sudo systemctl status bpq-aprs
cat /var/www/bpq-dashboard/cache/aprs/aprs-daemon.json | python3 -m json.tool | head -10
```

### Email Client says "BBS busy"

Only one session with the BBS runs at a time (Get Mail, the message-text job, the forwarding-queue check). It waits up to 40 seconds; try again. If it happens all the time, check `sudo journalctl -u message-bodies.service -n 20`.

### BBS mail setup: Dovecot errors such as "passdb { } is missing section name"

That is Dovecot 2.4 (Debian 13, Ubuntu 25.04 and later) refusing settings written for 2.3 by a dashboard before 1.5.84. Update the dashboard, then run `sudo bash <web root>/tools/bbs-mail-setup.sh` again: it sees 2.4 and rewrites `/etc/dovecot/conf.d/99-bpq-dashboard.conf` in the 2.4 format, keeping your mail password if it was set. Hand edits to that file needn't be undone (it is replaced), but don't keep `auth_allow_cleartext = yes` anywhere else in Dovecot's settings: it allows passwords without encryption. Check with `sudo doveconf -n >/dev/null && echo OK` and `sudo bash <web root>/tools/bbs-mail-setup.sh --status`.

### A page is empty and its status has no "(DB)"

The database path failed. Check the parser logs in `/var/log/bpq-dashboard/`, `cat /etc/cron.d/bpq-dashboard`, and System Audit's *Database* and *Logs* rows.

### Theme toggle doesn't work on a page

Hard-refresh the page (Ctrl+Shift+R). If still no response, clear the `bpq-dark-mode` localStorage key in browser DevTools.

---

### Old or deleted mail came back, some twice (the BBS renumbered its messages)

BPQ's BBS housekeeping can renumber the messages when the numbers get high (they then start again from 1). Before patch 1.6.1-p7 the dashboard knew messages only by number, so every renumbered message was archived again as new and copied into the mail store a second time: mail you had deleted (and whose kill on the BBS then found nothing at the old number) reappeared, and kept mail showed twice. The archive's rows all show the same *first seen* minute. Since p7 the archive moves a renumbered message to its new number instead (the fetch log says *renumbered by the BBS … N*). To undo one that already happened:

```bash
sudo python3 /var/www/<dashboard>/tools/fix-renumbered-mail.py            # dry run: what it would do
sudo python3 /var/www/<dashboard>/tools/fix-renumbered-mail.py --apply
```

It pairs each re-archived message with its original (same type, from, to, subject, date and size), removes the second copy from the mail store, keeps the original (folder, read mark) under the new number, and queues again the kill on the BBS of any you had deleted. Groups it can't pair one-to-one are listed and left alone.

**Since patch 1.6.1-p13 the dashboard also matches by BID.** Every BPQ message has a BID (its message ID, the `Bid:` line when you read it), which BPQ keeps when it renumbers and never gives two messages. When a message's text is read and its BID, sender, recipient, type and subject match a message already here, the new number is moved onto the original (the fetch log says *same BID as a message already here … N*), and the mail-store copier never delivers a message whose BID it has already delivered. This catches partial renumberings and single messages that the p7 check can't. When it happens, **System Audit** shows *BBS renumbered its messages (date)* for two weeks, and the Log Viewer's Dashboard log has a warning. Duplicates from before p13: `fix-renumbered-mail.py --by-bid` (also used by itself when no burst is found) pairs by BID.

**Old bulletins coming back every evening (fixed in patch 1.6.1-p14).** The daily bulletin purge (03:30, bulletins first seen more than 14 days ago) used to delete them while the BBS still listed them, so the next full listing archived them again as new and the mail store got them a second time. Since p14 the purge keeps a small *tombstone* of each one (180 days), and such a message isn't archived or delivered again, nor is an old bulletin the BBS takes in a second time. To remove second copies already in the mail store: `sudo python3 /var/www/<dashboard>/tools/fix-renumbered-mail.py --store-dups` (dry run), then with `--apply`. It keeps the copy saved first.

**Make renumbering rare:** BPQ renumbers when numbers reach `MaxMsgno` in linmail.cfg's Housekeeping section (9900 on some stations). Raise it (stop LinBPQ, edit, start), e.g. `MaxMsgno = 60000;`, and check it with `grep MaxMsgno linmail.cfg` afterwards.

## 13. Quick Reference

### File locations (default install to /var/www/bpq-dashboard)

| File / Directory | Purpose |
|---|---|
| `/var/www/bpq-dashboard/` | Dashboard web root |
| `/var/www/bpq-dashboard/config.php` | Main configuration (mode 640); `db-config.php` optionally holds the database login |
| `/var/www/bpq-dashboard/logs` | Link to LinBPQ's `logs` folder (BPQ logs, the VARA log, `nodesrtt.txt`) |
| `/var/log/bpq-dashboard/` | The dashboard's own logs: daemons, Email Client, message-text job, NWS posting, parsers, forwarding tools, VARA download (v1.5.19) |
| `/var/lib/bpq-dashboard/` | Copies the dashboard keeps (the PKTNET forms replaced by an update, for Undo) |
| `/var/www/bpq-dashboard/cache/` | Runtime state — managed automatically |
| `/var/www/bpq-dashboard/data/` | Partners lists, APRS Station Info, the sound modem's AGW settings (`agw-settings.json`), saved locations, backups; Admin → Settings changes (`settings-overrides.json`, over config.php, p57); HF path test results (`hf-path-test.json`, p55) |
| `/var/www/bpq-dashboard/yapp-files/` | Files received by YAPP (behind the admin login) |
| `/var/www/bpq-dashboard/scripts/` | Daemons, parsers and tools — the services run them from here |
| `/etc/systemd/system/` | `bpq-telnet`, `bpq-chat`, `bpq-aprs`, `bpq-vara`, `vara-logger`, `rig-history-poller` services; `message-bodies`, `bulletin-retention`, `nws-auto-post`, `station-watch`, `forwarding-review`, `stalled-mail`, `daily-report` and `hf-path-test` timers |
| `/etc/cron.d/bpq-dashboard` | The three log parsers |
| `/var/log/bpq-dashboard/` | Parser logs |
| `/etc/nginx/sites-available/bpq-dashboard` | The installer's web-server site |
| `/etc/nginx/.bpq-mgmt-auth` | Admin login password file |
| `/etc/sudoers.d/www-data-tools` | The admin pages' sudo rules: read-only commands for Firewall Status and System Audit, and the root-owned helpers in `/usr/local/sbin` (*Change admin password*, Audio Map, LinBPQ Status / Node Debug, Modems) (§11) |

### Service management

```bash
# Status of the dashboard's services and timers
systemctl status bpq-telnet bpq-chat bpq-aprs bpq-vara vara-logger rig-history-poller --no-pager
systemctl list-timers message-bodies.timer bulletin-retention.timer nws-auto-post.timer station-watch.timer forwarding-review.timer stalled-mail.timer daily-report.timer hf-path-test.timer

# Restart one
sudo systemctl restart bpq-telnet

# Logs
sudo journalctl -u bpq-telnet -n 50 --no-pager
tail -50 /var/log/bpq-dashboard/bpq-telnet-daemon.log
```

### Services and timers

| Service | What it does | Required for |
|---|---|---|
| nginx (or Apache) | Web server | Everything |
| php*-fpm | PHP | Everything |
| LinBPQ (`bpq` or `linbpq`) | The node, BBS and chat | Everything |
| MariaDB | Database | Email Client; fast RF Connections, Traffic, System Logs |
| bpq-telnet | Telnet WebSocket + YAPP bridge | Telnet Client, YAPP |
| bpq-chat | The station's chat connection | Chat |
| bpq-aprs | APRS-IS connection and BBS beacon | APRS Map |
| bpq-vara | VARA HF session bridge | VARA HF Terminal |
| vara-logger | Copies VARA log lines from syslog | RF Connections |
| rig-history-poller | Power/SWR history | RF Power Monitor |
| vara-validator *(optional)* | Callsign check in front of VARA | §10.9 |
| message-bodies.timer | Saves message text every 5 minutes | Email Client |
| bulletin-retention.timer | Daily 14-day bulletin clean-up | Email Client |
| forwarding-review.timer *(patch 1.6.1-p15)* | Daily per-partner forwarding review (04:20, root, read-only) | Admin > Forwarding Review |
| nws-auto-post.timer *(optional)* | Posts new NWS Warnings/Watches for your state every 5 minutes | Automatic NWS bulletins (§10.4) |
| vara-remote.timer *(optional, v1.5.19)* | Downloads the VARA log from the TPRFN server every 5 minutes | RF Connections on TPRFN stations (§10.11) |
| bbs-mail-sync.timer *(optional, v1.5.67)* | Copies new BBS mail into the mail store every 2 minutes | BBS Mail, mail apps (§10.19) |
| bpq-backup.timer *(optional)* | Nightly backup to a separate drive; stops LinBPQ for a few seconds | Backups (§10.16) |

### Complete crontab reference

```cron
# /etc/cron.d/bpq-dashboard — written by install.sh (runs as www-data)
*/5 * * * * www-data /usr/bin/python3 /var/www/bpq-dashboard/scripts/parse-vara-log.py --bbs-log-dir /var/www/bpq-dashboard/logs --my-callsign W1AW >> /var/log/bpq-dashboard/parse-vara-log.log 2>&1
*/5 * * * * www-data /usr/bin/python3 /var/www/bpq-dashboard/scripts/parse-traffic-report.py --days 8 >> /var/log/bpq-dashboard/parse-traffic-report.log 2>&1
*/5 * * * * www-data /usr/bin/python3 /var/www/bpq-dashboard/scripts/parse-system-logs.py >> /var/log/bpq-dashboard/parse-system-logs.log 2>&1

# Optional — root's crontab (sudo crontab -e)
*/5 * * * * /usr/bin/python3 /var/www/bpq-dashboard/scripts/connect-watchdog.py
0 * * * * /usr/bin/python3 /var/www/bpq-dashboard/scripts/storm-monitor.py >> /var/log/bpq-dashboard/storm-monitor-cron.log 2>&1
0 6 */2 * * /usr/bin/python3 /var/www/bpq-dashboard/scripts/prop-scheduler.py --apply >> /var/log/bpq-dashboard/prop-scheduler-cron.log 2>&1
*/10 * * * * /var/www/bpq-dashboard/nodes-rtt.sh
0 2 * * 0 DASHBOARD_DIR=/var/www/bpq-dashboard /var/www/bpq-dashboard/scripts/archive-bpq-data.sh >> /var/log/bpq-archive.log 2>&1
0 3 * * 0 find /var/www/bpq-dashboard/yapp-files/ -mtime +30 -type f -delete

# Optional — www-data's crontab (sudo crontab -u www-data -e), run from the LinBPQ folder
0 3 * * * cd /opt/linbpq && python3 /var/www/bpq-dashboard/scripts/wp_manager.py --auto-clean >> /var/log/wp-auto-clean.log 2>&1
```

The message-text job and the bulletin clean-up are systemd timers, not cron lines.

### Dashboard URLs at a glance

Replace `YOUR_SERVER_IP` with your server's actual IP or hostname.

| Page | URL |
|---|---|
| RF Connections (home) | `http://YOUR_SERVER_IP/` |
| Chat Client | `http://YOUR_SERVER_IP/bpq-chat.html` |
| VARA HF Terminal | `http://YOUR_SERVER_IP/bpq-vara.html` |
| Telnet Client | `http://YOUR_SERVER_IP/bpq-telnet.html` |
| System Logs | `http://YOUR_SERVER_IP/bpq-system-logs.html` |
| Traffic Report | `http://YOUR_SERVER_IP/bpq-traffic.html` |
| Email Client | `http://YOUR_SERVER_IP/bbs-messages.html` |
| Messages | `http://YOUR_SERVER_IP/bpq-email-monitor.html` |
| Connect Log | `http://YOUR_SERVER_IP/bpq-connect-log.html` |
| RF Power Monitor | `http://YOUR_SERVER_IP/rf-power-monitor.html` |
| Rig Status | `http://YOUR_SERVER_IP/rig-status.html` |
| APRS Map | `http://YOUR_SERVER_IP/bpq-aprs.html` |
| NWS Weather | `http://YOUR_SERVER_IP/nws-dashboard.html` |
| Maintenance | `http://YOUR_SERVER_IP/admin/bpq-maintenance.html` |
| Firewall Status | `http://YOUR_SERVER_IP/admin/firewall-status.html` |
| Log Viewer | `http://YOUR_SERVER_IP/admin/log-viewer.html` |
| System Audit | `http://YOUR_SERVER_IP/admin/system-audit.html` |
| LinBPQ Status | `http://YOUR_SERVER_IP/admin/linbpq-status.html` |
| Node Debug | `http://YOUR_SERVER_IP/admin/node-debug.html` |
| Modems | `http://YOUR_SERVER_IP/admin/modems.html` |
| Audio Map | `http://YOUR_SERVER_IP/admin/audio-map.html` |
| BBS Mail | `http://YOUR_SERVER_IP/admin/bbs-mail.html` (with the mail store) |
| Install Check | `http://YOUR_SERVER_IP/install-check.php` (admin login) |
| Health Check | `http://YOUR_SERVER_IP/health-check.php` (admin login) |
| NTS Report | `http://YOUR_SERVER_IP/nts-forwarding-report.php` (admin login) |
| User Guide (PDF) | `http://YOUR_SERVER_IP/BPQ-Dashboard-v1.6.3-User-Guide.pdf` |

---

**73 — BPQ Dashboard v1.6.3 — Amateur Radio Packet Node Operations Suite**

*Open source · https://github.com/bpq-dashboard/bpq-dashboard*
