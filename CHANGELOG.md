# Changelog

All notable changes to BPQ Dashboard will be documented in this file.

## [Unreleased]

## [1.6.3] - 2026-12-30

Everything from patches 1.6.2-p1 to p9 (listed below, newest first).
Stations on 1.6.2, with or without patches, update with `sudo bash update.sh`
as usual. New features that change anything are off until switched on.

Highlights:
- **Installing:** lessons from real installs (WA5GM, KE4QCM). The installer
  checks disk and memory first; gets into a database whose root has a
  password (through MariaDB's own system user); counts the tables; offers to
  switch off a web server that only shows its welcome page, or an older
  dashboard site; only asks the "127.0.0.1 only" question where it applies,
  and confirms it; and at the end checks the address it prints, the firewall,
  the BPQ login and the services (p7, p8, p9).
- **Admin > NET/ROM:** every neighbour and destination, how steady each link
  is, what changed; a tile on LinBPQ Status (p3).
- **White Pages:** the check catches R: line pollution (QTHs that are notes,
  region names as callsigns, addresses written backwards), and a guard
  (off by default) corrects the safe cases before the nightly WP update (p5, p6).
- **NWS digests** longer than the partners' 5000-byte bulletin limit go out in
  parts instead of sticking in the forward queue (p4).
- **APRS:** the HF reach panel opens from a button; menus no longer hide
  behind the Visitors map (p1, p2).

### Fixed (patch 1.6.2-p9, 2026-12-30, from KE4QCM's installs)
- **install.sh:** checks free disk and memory before starting; says why when the database server
  won't start; logs in to the database as its own system user (`mysql`) when root has a password,
  before asking for it; counts the dashboard's tables after loading them and points to
  `tools/db-setup.sh` when they are missing; offers to switch off an older nginx site serving the same
  folder, and shows nginx's own error when its config test fails; at the end tests the BPQ login in
  config.php and lists dashboard services that failed to start.
- **update.sh:** the same `mysql` system-user route for the database updates; when it can't log in
  at all, points to `tools/db-setup.sh`.

### Fixed (patch 1.6.2-p8, 2026-12-30, from WA5GM's install)
- **install.sh, web server:** an Apache (or nginx) that runs but serves nothing but its welcome page
  (often left from an earlier attempt) no longer makes the machine "shared": the installer offers to
  switch it off and give the dashboard port 80, and doesn't suggest Apache because of it. The
  "reverse proxy, 127.0.0.1 only" question is asked only when the machine has other sites, in plain
  words, and a Yes is confirmed. The end of the install checks its printed address from the network
  side, warns when the dashboard is local-only (with the one-line command to open it) or when a
  firewall that was already on doesn't list the port (with the `ufw allow` line for your network), and
  says when it switched the other web server off.

### Fixed (patch 1.6.2-p7, 2026-12-30, found on KE4QCM's Raspberry Pi)
- `tools/db-setup.sh` stopped at "root without a password" on systems where the database's root
  has a password. It now also tries the database's own system user (`mysql`, which MariaDB 10.4 and
  later let in through the socket without a password, as on Debian and Raspberry Pi OS) before asking
  for the root password.

### Added (patch 1.6.2-p6, 2026-12-28, asked by K1AJD)
- **White Pages guard:** every 15 minutes (`wp-guard.timer`), safe corrections to bad White Pages
  records through BPQ's own editor before the nightly WP update sends them: delete records named
  after a region (#NNJ), clear QTHs that are notes, mend home BBS addresses that are whole mail
  addresses, written backwards or have spaces. Corrections go out as user-entered and replace the bad
  copies downstream. Off by default (`wp_guard.enabled`); a preview, **Run now**, the last changes and
  *Keep coming back* on Admin > White Pages Check. System Audit checks the timer when it is on.
- White Pages Check: **Delete** button for region-name records; a home BBS correction now fixes
  both copies when they hold the same bad address.

### Added (patch 1.6.2-p5, 2026-12-28, reported by K5DAT)
- **White Pages Check: R: line pollution.** A QTH that is a note, not a place (`[via AREDN Mesh]`
  on an R: line becomes the BBS's QTH in BPQ), a web address or version number: flagged, with
  **Clear** (both copies). A "callsign" that is a region name (`#NNJ`, from an R: line address written
  in the wrong order): an error, *delete it in BPQ*. A home BBS written backwards
  (`#NNJ.N0CALL.NJ.USA.NOAM`): the fix puts the call first. The Name column shows the QTH.

### Fixed (patch 1.6.2-p4, 2026-12-28, found by K1AJD)
- **NWS digests over 5000 bytes never forwarded.** A digest could reach 5000 bytes of text; with
  BPQ's own lines it was just over the partners' bulletin limit (`MSGTYPES ... B5000` in their connect
  scripts), so BPQ never offered it but kept it counted ("1 to forward" for days). Digests now go in
  parts of at most `nws.auto_post.digest_max_bytes` (default 4500, Admin > Settings), split between
  states, each marked PART i OF n; nothing is left out.

### Added (patch 1.6.2-p3, 2026-12-27, asked by K1AJD)
- **Admin > NET/ROM:** the node's NET/ROM neighbours (every line of ROUTES, linked or not: port,
  quality, locked, destinations through each, linked 24 h / 7 d and an hour-by-hour strip), every
  destination from NODES (search, new this week, this station; click for the node's `N CALL` routes),
  a 7-day chart and what changed (linked, unlinked, new, gone, quality). Read-only.
- `netrom-history.timer` (every 10 minutes) keeps the history; System Audit checks it.
- A *NET/ROM* tile on Admin > LinBPQ Status; a link under the Telnet page's NetROM list.
- Phone alert when a listed NET/ROM neighbour has not been linked for 30 minutes
  (`notify.netrom_watch`, `notify.netrom_down_minutes`; off while the list is empty).

### Changed (patch 1.6.2-p3)
- The Telnet page's NetROM list uses a copy of the node's answer up to two minutes old
  (`includes/netrom.php`, shared with Admin > NET/ROM) instead of logging in to the node every
  30 seconds. Its output is unchanged.

### Fixed (patch 1.6.2-p2, 2026-12-27, reported by N3MEL)
- Admin > Visitors: the menu's dropdowns opened behind the map. The map now keeps its layers inside itself,
  as the APRS, RF Connections and Connect Log maps already did.

### Changed (patch 1.6.2-p1, 2026-12-27, asked by K1AJD)
- APRS map, HF filter: the HF reach panel no longer stays open over the map. A button at the top right
  (*📡 HF reach · 2 heard · 1 iGate (7 d)*) opens it; ✕ closes it; the lines stay on the map.
- The map zooms to the HF reach lines once when the HF filter is turned on, instead of on every 2-minute
  refresh (which pulled the view back after you had moved it).

## [1.6.2] - 2026-12-27

Everything from patches 1.6.1-p1 to p75 (listed below, newest first).
Stations on 1.6.1, with or without patches, update with `sudo bash update.sh`
as usual; nothing extra to do. New features that transmit or post are off, or
watch-only, until switched on (most from Admin > Settings).

Highlights:
- **Installing and updating:** the installer checks what is already on the
  computer (an earlier dashboard, a database with a root password, LinBPQ's
  folder and port, busy ports) and keeps a copy of config.php;
  `tools/db-setup.sh` sets up or repairs the database (p59, p73, p75).
- **Admin > Settings:** 113 settings from the browser, each with plain help;
  config.php and its passwords are never written (p57, p74).
- **Forwarding tools:** Forwarding Review, Stalled Mail, White Pages Check
  (with Fix), Forwarding Check, Bulletin Rejects, HF Airtime, Partner Link
  Health, HF path tests, the daily sysop report; the Connect Watchdog keeps a
  partner paused until it calls in after two pauses in a row (p15–p64).
- **Phone alerts** (ntfy) for the node, modems, radio, paused partners, disk,
  database, unplugged USB devices, a silent VHF port and the HF APRS beacon
  (p21–p23, p69).
- **APRS over VARA HF** (KISS): HF stations on the map, HF iGate, transmit only
  on the APRS frequency, HF reach (who you heard, which iGates heard you, and
  when 30 m works), messages passed on to HF-only stations, APRS notices to BBS
  users with mail waiting, an HF beacon comment (p24–p72).
- **NWS weather posting:** regions by call district, digests by state, an
  hourly changes bulletin, tornado bulletins withdrawn once over (p45–p49).
- **For your web site:** live status (`public-status.php`), the network map
  picture and today's summary, Visitors (no IP addresses kept) (p19–p65).
- **Modems:** ARDOP and open-hf-2800 panels; the public view shows the HF
  modems (p27, p29, p66).
- **Docs:** User Guide and Manual brought up to date, a glossary, a settings
  reference; both PDFs rebuilt.


### Added (patch 1.6.1-p75, 2026-12-27, asked by K1AJD: painless installs)
- install.sh safety checks:
  - **An earlier install** is found before any question (as update.sh finds it) and the choice is offered:
    1 = Update (runs update.sh, keeps everything), 2 = Fresh install, 3 = Stop.
  - **config.php** is never written over without a copy (`/etc/bpq-dashboard/config.php.before-install-*`,
    root only), including when the old folder was moved aside.
  - **Database:** a stopped server is started, a missing server (client only) installed; when root has a
    password (a server set up for something else) it is asked for once, used for that step only and never
    saved; the dashboard's password can't contain `'` or `\`; table files load without the password on the
    command line.
  - **LinBPQ:** bpq32.cfg must be in the folder given (others found are offered), its TCPPORT is compared
    with the port typed, and LinBPQ answering on it is checked (warnings, never a stop).
  - **Helper ports** 8765, 8767 and 8769: a program already holding one is named.
- `tools/db-setup.sh`: the database step on its own, to add a skipped database or repair one (missing user,
  missing tables); keeps data, keeps a copy of config.php before saving a new password. User Manual §4.

### Docs (patch 1.6.1-p74, 2026-12-27, asked by K1AJD)
- Admin > Settings: every setting now has a line of plain help under it (57 had none). User Manual §10.41.1
  lists all 113 settings with what they do, their default and what they accept (generated from the same list,
  so the page and the manual agree); §10.41's group list now includes Network map picture, APRS mail-waiting
  notices and Visitors.
- User Guide: *HF APRS* and *Mail-waiting notices* in §8; VARA HF APRS frequency, gate and HF comment in §23;
  Visitors and Network map picture pages; phone alerts, live status, Messages queue, daily report, file and
  address tables brought up to p73; a *New to packet radio or Linux?* starting point and a glossary (§32).
- User Manual: patches summary through p73; Visitors (p62 what counts, p65 colours); a newcomer's note in §3.
- Maintenance page: *HF APRS* and *Visitors & map picture* sections with their commands. README: HF APRS.
- Both PDFs rebuilt.

### Fixed (patch 1.6.1-p73, 2026-12-26, reported by K1AJD and WA5GM)
- Messages page: *Waiting to forward* and the Queue pill now refresh every minute on their own (they came
  only with the 5-minute log reload, so a queue that had gone out kept showing). The BBS is still asked at
  most once a minute, whoever is looking; a failed check keeps the last good answer and its time.
- install.sh: when saving the admin-pages password fails, it now prints htpasswd's own reason and the free
  disk space instead of only "check permissions"; a username with ':' is asked again, an over-long password
  is refused up front.

### Fixed (patch 1.6.1-p72, 2026-12-26, reported by K1AJD)
- APRS map, HF filter: your station's popup and details panel titles (Station Info's name, K1AJD-1) now
  show the HF call (K1AJD-6) too, and an open popup or panel changes when you switch filters. A name that
  is not a callsign is kept, with the HF call after it.

### Fixed (patch 1.6.1-p71, 2026-12-26, reported by K1AJD)
- APRS map, HF filter: the station button and your station's popup (aprs.fi link) showed the APRS-IS / VHF
  call (K1AJD-1); with the HF filter on they now show the HF call (K1AJD-6) and its details.

### Fixed (patch 1.6.1-p70, 2026-12-26, reported by K1AJD)
- HF reach: a station heard on HF within 30 seconds of the last save (for example WA8LMF-15 just after
  your beacon) stayed in memory and was not written to `cache/aprs/hf-reach.json` until something else
  happened, so *Heard here on HF* showed nobody. Now written at once, and on daemon stop.

### Added (patch 1.6.1-p69, 2026-12-26, asked by K1AJD)
- **HF APRS beacon alerts** (Station Watch, phone): *The HF APRS beacon is not going out* when no HF beacon
  went out for 3 beacon periods (held: radio off the APRS frequency, flrig not answering ...), and *The HF
  APRS beacon is not heard* when beacons went out for `notify.hf_unheard_hours` (12) and no iGate passed
  one to APRS-IS. Switch `notify.watch.hf_aprs`; both in Admin > Settings > Phone alerts.
- **Gate messages to HF-only stations** (Station > Modems > VARA HF APRS > transmit): an APRS-IS message or
  ack for a station heard directly on VARA HF within the hour, and not on APRS-IS itself, is sent on to it
  over HF in third-party form (`}FROM>APRS,TCPIP,K1AJD-6*:...`); never from a station already on HF, never
  NOGATE / RFONLY / TCPXX, once per message in 30 minutes. Mail-waiting notices (p67) also go out on HF to
  such a station (and still do with RF only on). Off by default.
- **HF beacon comment** (Modems page): a comment used only by the HF beacon; APRS-IS and VHF keep Station
  Info's.
- HF reach panel: *When it works* chart (frames heard and iGate reports by UTC hour, beacon ticks), beacons
  sent, share that reached an iGate, messages gated to HF, iGate states. `includes/hf-reach.php` shared
  summary (`bpq-aprs.php?action=hf_reach` now uses it; positions also from the callsign cache).
- Daily sysop report: an *HF APRS (24 h)* section (heard, heard by, farthest of each, beacons, gated).
- Live status (`public-status.php`): `hf_aprs` (7 days: counts, farthest, iGates with miles and US state),
  for a station web site.

### Added (patch 1.6.1-p68, 2026-12-26, asked by K1AJD)
- **HF reach** on the APRS map: with the 📡 HF filter on, a panel and lines from the station show
  (green) the stations heard here on VARA HF APRS, including those that sent only a status or message
  (placed by QRZ / callook.info), and (orange, dashed) the HF iGates that heard this station's HF call,
  taken from its own packets coming back from APRS-IS with `qAR,<iGate>` in the path. Distance, count
  and last heard; 24 h / 7 d / 30 d. Kept 30 days in `cache/aprs/hf-reach.json` (bpq-aprs-daemon.py);
  `bpq-aprs.php?action=hf_reach&days=7`. Manual §10.45.

### Added (patch 1.6.1-p67, 2026-12-26, asked by K1AJD)
- **APRS mail-waiting notices**: stations on a list (`aprs_mail_notify.calls`) get an APRS message on
  APRS-IS when personal mail waits for them on the BBS ("K1AJD BBS: 2 msgs waiting for N0CALL. C K1AJD-4
  …"), once per new message and every `remind_hours` (24) while unread; SSID last heard on APRS when the
  list has none; 3 tries until acked; shown on the APRS page with sent messages. New
  `scripts/aprs-mail-waiting.php` (Stalled Mail's pickup list as JSON); thread in bpq-aprs-daemon.py;
  Admin > Settings > APRS mail-waiting notices. Manual §10.44.

### Added (patch 1.6.1-p66, 2026-12-26, asked by K1AJD)
- Public Modems view (Station > Modems for visitors, `bpq-modems.html`): an **HF modems** panel for VARA
  HF, Data2G and Mercury: state (ready / in a session with CALL / not linked), stations heard on each
  modem's LinBPQ port today (green = connected), the radio's frequency, band and TRANSMITTING, and the scan
  list in force. New switch *show the HF modems* on the admin Modems page's Public view bar (on by default
  while the public view is on). Built at most every 15 s. Still no addresses, ports, settings, pictures or
  waterfalls. `includes/station-status.php`: `ps_special_ports()` / `ps_hf_ports()`.

### Fixed (patch 1.6.1-p65, 2026-12-26, reported by K1AJD)
- Admin > Visitors: a site's colour depended on which sites had visits in the period (with no dashboard
  views, "map" took dashboard's green). Now fixed: dashboard green, map blue, www orange.

### Added (patch 1.6.1-p64, 2026-12-26, asked by K1AJD)
- Connect Watchdog: **hold until heard from.** A partner paused again with no contact since its last pause
  (`hold_after`, default 2 pauses in a row) stays paused until it contacts the BBS (any good session, RF or
  internet), at most `hold_max_days` (default 7), instead of being tried again every `pause_hours`. Saves
  airtime on a partner that is off the air. ⚙ Dashboard Settings → Watchdog has both settings; RF
  Connections, System Audit and phone alerts show "until it calls in"; the BBS message says so.

### Fixed (patch 1.6.1-p63, 2026-12-26, reported by K1AJD)
- VARA HF APRS transmitted under the APRS callsign (e.g. K1AJD-1) instead of the HF callsign set on the
  Modems page: the APRS service never read that field (since p24). It now does.
- VARA HF APRS transmit needs either the APRS frequency (*Only when the radio is on*) or the new tick "this
  radio stays on the APRS frequency"; with neither, nothing is sent and the panel says why. The box's grey
  example text ("e.g. 10.1482") could be mistaken for a value, so a beacon went out with no frequency check.

### Fixed (patch 1.6.1-p62, 2026-12-26, reported by K1AJD)
- Admin > Visitors counted data endpoints (geomag-proxy.php, solar-proxy.php, station-storage.php…) and
  scanners' probes answered by a catch-all (/mcp/, /webui/, /geoserver/web/, random .html) as page views.
  Now a view counts only for a real page in the web root: an .html/.htm file, a .php file that outputs a
  web page, or a folder with an index. `visitor-stats.py --rebuild` removes such views already kept (the
  patch runs it once).

### Added (patch 1.6.1-p61, 2026-12-26, asked by K1AJD)
- **Admin > Visitors**: page views on the station's web sites per day and site, which pages, where visitors
  are (city / region / country, on a map), where they came from (referring site) and phone vs computer;
  Today / 7 / 30 / 90 days, latest 100 visits. `scripts/visitor-stats.py` (`visitor-stats.timer`, every
  10 minutes, root) reads nginx's access logs (found with `nginx -T`; follows logrotate) and leaves out
  robots, API calls, assets, errors and the LAN. **No IP addresses or browser strings are kept**: the place
  comes from the free DB-IP City Lite database on the station (CC BY 4.0, downloaded monthly to
  /var/lib/bpq-dashboard/geo/, read by the new `scripts/mmdb_lite.py`, no extra package), and visitors
  get an id hashed with a salt thrown away each day. Page views kept `visitor_stats.keep_days` (90),
  daily totals for good. Admin > Settings > Visitors (on/off, days, LAN, addresses never counted).
- **`sv.php`**: counts a web site hosted elsewhere: its pages load `/sv.php?s=www&p=/page.html&r=…`
  (answers 204, stores nothing; nginx's log records it).
- **VARA HF APRS: transmit only on the APRS frequency.** Station > Modems > VARA HF APRS > "Only when the
  radio is on (MHz)" + flrig address: frames wait until flrig reports that frequency and are sent in the
  first 8 s after the radio is seen arriving there (a radio there 45 s or more is parked: any time), so a
  radio LinBPQ scans never sends APRS on a forwarding channel.

### Changed (patch 1.6.1-p61)
- `network-snapshot.php`: where the default PHP has no GD (e.g. php8.3 default, php8.3-gd would replace
  php8.3-fpm), it re-runs itself with another installed `/usr/bin/phpX.Y` that has GD, WebP and pdo_mysql.
- Nav 2026-12-26-1 (Visitors in the Admin menu). System Audit: visitor-stats.timer, data/visitors.json closed.
- install.sh asks about visitor counting (default yes); update.sh installs the timer.

### Added (patch 1.6.1-p60, 2026-12-25, asked by K1AJD)
- Network map picture for a home page: `scripts/network-snapshot.php` (`network-snapshot.timer`, every 30 min
  at :07 and :37, as the web user) reads what the live TPRFN map reads (network-api overview and
  all_stations, callsign-lookup positions) and draws it the same way (hubs blue, stations yellow, lines by
  average S/N and thicker for more sessions) over an OpenStreetMap background fetched once and kept 30 days,
  with the OSM credit and the time drawn on it. Output `img/network-snapshot.webp` (about 30-60 KB) and
  `img/network-snapshot.json`. Off with `network_snapshot.enabled = false` (Admin > Settings > Network map
  picture); does nothing where the network map's syslog isn't present. Log: network-snapshot.log.

### Changed (patch 1.6.1-p59, 2026-12-24, asked by K1AJD): install.sh and update.sh brought up to date
- install.sh: the opening overview lists the optional features it will ask about. New questions, each
  explained before the answer and changeable later on Admin > Settings: **daily sysop report** (default
  Yes), **live status for your own web site** (default No), **HF path test** (default No; Yes starts it
  watch-only). The NWS question describes withdrawal and call-area posting and asks **when to post**
  (urgent at once + digests at 06:00 and 18:00, recommended; or each alert as issued); config.php gets
  `digest_times`, `daily_report`, `public_status` and `hf_path_test`. Installs and enables
  `hf-path-test.timer`. The summary lists every optional feature as on/off/watch-only (NWS, phone alerts,
  daily report, live status, HF path test, VarAC page, BBS Mail, backups, firewall), adds Settings and
  Partner Link Health to the page list, and says most options are easier to change on Admin > Settings.
- update.sh: installs `hf-path-test.timer` on stations that lack it; makes sure the web user can write
  `data/` and `cache/` (Admin > Settings saves to data/); reads config.php with Admin > Settings changes
  laid over it, as the dashboard does; ends with the optional features and their state, pointing to
  Admin > Settings.
- System Audit: warns when the HF path test is on but its timer is missing or stopped, and when Admin >
  Settings can't save (data/ not writable). Install Check lists the Settings and Link Health files.
- Admin > Settings: the NWS digest times and changes-bulletin defaults now show the real defaults
  (none: every alert posts as issued), not 06:00/18:00 and 60 minutes.
- User Manual: installer question table (phone alerts, daily report, live status, HF path test, NWS
  timing) and what update.sh now reports.

### Changed (patch 1.6.1-p58, 2026-12-24, asked by K1AJD): documentation brought up to date (p51-p57)
- User Guide: §23 retitled "LinBPQ, forwarding, partner and settings pages" (HF path tests, Settings);
  live status additions (p53, p54) and `network-api.php?action=today`; `hf-path-test.timer`; where
  settings are kept (settings-overrides.json, hf-path-test.json); URL table. User Manual: contents list
  completed to §10.41 (10.31/10.32 order fixed), "Patches since v1.6.1" in What's New, §10.4 Weather page
  fetched by the server, §10.23 pointers, Quick Reference timers and data files. README feature list
  (Forwarding Check, daily report, Bulletin Rejects, HF Airtime, Partner Link Health, HF path test,
  Settings, NWS and live-status additions). SECURITY.md items 11, 13 (Settings), 14 (HF path test).
  Maintenance page: Admin Settings, HF path test and Live status sections; NWS section brought up to
  date. Log Viewer lists hf-path-test.log and settings.log. config.php.example header. Both PDFs rebuilt.
- Admin > Settings: settings that already have their own editor whose saved file wins over config.php
  (Connect Watchdog, sound modem, VARA HF KISS, live MHeard) are no longer on the page, so a change there
  can't be silently overruled; a "Set on another page" card points to each editor. The search box also
  matches current values ("tornado" finds the NWS lists) and now hides rows that don't match.

### Added (patch 1.6.1-p57, 2026-12-24, asked by K1AJD)
- Admin > Settings (`admin/settings.php`): change about 100 config.php options from the browser, in
  groups (Station, Pages and features, Live status, Phone alerts, Daily report, NWS posting, HF path
  test, link probe, Stalled Mail, APRS and packet ports, Modems, BBS mail), with a search box,
  on/off switches, checked numbers and lists, where each value comes from (changed here / config.php /
  default), when a change takes effect, and "Use config.php" to undo a change.
- Changes are saved to `data/settings-overrides.json` and laid over config.php by every config reader
  (`includes/station-config.php`, `includes/bootstrap.php`, `scripts/bpq_db_config.py`). config.php is
  never written and the web server needs no write access to it. Only the settings listed in
  `includes/settings-schema.php` are applied, and only values that pass their checks, so the file can
  never set passwords, tokens, the ntfy topic, the database or BBS login, hosts, ports, paths or the
  login/security/CORS settings (those are not on the page either). Each save is logged to
  `/var/log/bpq-dashboard/settings.log` with the admin user name; the previous file is kept as `.prev`.
- System Audit checks that `data/settings-overrides.json` is not reachable from the web.
- Menu version 2026-12-24-2.

### Fixed (patch 1.6.1-p56, 2026-12-24)
- HF path test: after "Connected to" it now waits (up to 30 s) for the far end's greeting and prompt
  before sending B, so the bye reaches the partner's BBS prompt instead of arriving mid-banner; the
  partner's SID is kept in the result. First live test on ARSSYSTEM: K7EK on 30 m answered in 8 s.

### Added (patch 1.6.1-p55, 2026-12-24, asked by K1AJD)
- HF path test (`scripts/hf-path-test.py`, `hf-path-test.timer` every 15 min, runs as root): each forwarding
  partner whose connect script has an HF line gets a short test connect when it has had no successful HF
  session for 24-36 hours. Only the HF part of the partner's own script is run at the node (ATTACH, RADIO,
  C, one line at a time), in the TIMES window in force and only on dial frequencies inside the 97.221(b)
  segments; NET/ROM, AXIP and telnet lines are skipped. "Connected to" passes and it says B and hangs up
  (no mail moves); "Channel is busy" is retried after a few minutes, not counted as a failure; a failed
  connect is retried at least 3 h later on another band where the script has one. One test per run, at
  most one an hour and 8 a day. Phone alert (config.php notify) after 2 failures in a row and when the
  path comes back. Off until `hf_path_test.enabled`; watch-only until `hf_path_test.live`.
- Admin > Partner Link Health: HF path tests table (status, last HF proof, last test and its answer, next
  test due, the HF slots used; out-of-segment slots struck through).

### Added (patch 1.6.1-p54, 2026-12-24, asked by K1AJD)
- `public-status.php` adds, for the station's own web site: `on_air.since` (when LinBPQ last started,
  from /proc), `activity.bands` (RF sessions and successes per band, 24 h), `activity.trend` (messages
  moved per UTC day for 7 days: radio / internet and NET/ROM / not recorded), `activity.airtime` (HF hours
  per week for 5 weeks, from includes/hf-airtime.php) and `weather` (NWS alerts in force in the states of
  `nws.auto_post` call_areas / routes / area, counted by kind, plus when the last weather bulletin and
  digest were posted). NWS is asked at most every 10 minutes (the Weather page's copy is used when fresh;
  after a failure it waits 5 minutes). Counts and times only.

### Added (patch 1.6.1-p53, 2026-12-24, asked by K1AJD)
- `public-status.php` (live status for the station's own web site) adds `activity.messages`: messages sent
  and received in the last 24 hours by medium (VARA HF, Data2G, Mercury, VARA FM, VHF packet, NET/ROM,
  internet), counting only offers that were accepted. Counts only: no calls, subjects or sizes.

### Added (patch 1.6.1-p52, 2026-12-24, asked by K1AJD)
- `network-api.php?action=today` also gives `est_messages`, the map's estimated messages since 0000 UTC.

### Added (patch 1.6.1-p51, 2026-12-24, asked by K1AJD)
- TPRFN network map API: `network-api.php?action=today`, a short public summary since 0000 UTC (sessions
  logged, hubs active of those configured, most recent completed hub-to-hub session) for a station web
  site's TPRFN section. Callsigns, counts and times only; readable from another site listed in
  config.php `cors` → `allowed_origins`.

### Added (patch 1.6.1-p50, 2026-12-24, asked by K1AJD and N3MEL)
- Admin → HF Airtime: weekly HF hours, idle time (sessions that moved nothing), own calls, data per second
  on air, and who used the airtime, with flags (mostly idle, not a forwarding partner, called often).
- Admin → Partner Link Health: per partner and day, RF / internet / outgoing sessions and how many got
  through; flags one-way RF links (also when they have just started failing), failing calls, silent partners.
- Forwarding Check: connect-script TIMES gaps and overlaps, with a 24-hour bar per partner
  (`forwarding-review.py` saves the TIMES windows only).
- Menu cache-bust: NAV_VERSION and every page's `bpq-nav-loader.js?v=` raised to 2026-12-24-1.

### Fixed (patch 1.6.1-p50)
- Weather page "Failed to fetch alerts" in some browsers (N3MEL): the alerts now come from this server
  (`nws-alerts-proxy.php`, fetched at most once a minute, cached, last good copy shown with its age when
  NWS does not answer, about 95 % smaller); the browser no longer contacts api.weather.gov.

### Added (patch 1.6.1-p49, 2026-12-23, asked by K1AJD)
- NWS auto-post `withdraw_when_over` (default `['Tornado']`): a posted tornado bulletin is killed on this BBS
  once NWS says the alert is over (cancelled, expired, ended; extensions followed), so a copy still queued
  for a slow or RF partner is never forwarded late. `sendMessage()` now returns BPQ's message number and BID.

### Changed (patch 1.6.1-p48, 2026-12-23, asked by K1AJD)
- NWS digests grouped by state with a heading each; zone-based watches now say which state each zone is in
  (from the UGC codes), alerts spanning states listed under each with that state's areas, areas outside the
  region left out; same event and end in a state on one line, identical alerts counted ("2 alerts").
  Changes bulletins prefix areas with the state and count identical lines.

### Added (patch 1.6.1-p47, 2026-12-23, asked by K1AJD)
- Admin → Bulletin Rejects: per partner (or all) and period, how many offers this BBS made were rejected as
  already held, the addresses rejected most, which routing box (TO, AT, Flood HR) sends each, and what to
  remove; emergency/net traffic left out of the advice; the other direction too. Read-only, from the BBS logs
  and the Forwarding Review's routing lists. Command-line twin `scripts/bulletin-rejects.py`.
- Menu cache-bust: NAV_VERSION and every page's `bpq-nav-loader.js?v=` raised to 2026-12-23-1.

### Fixed (patch 1.6.1-p47)
- `forwarding-review.py` reads linmail.cfg only up to the end of the BBSForwarding section.

### Added (patch 1.6.1-p46, 2026-12-22, asked by N3MEL)
- NWS auto-post `changes_every_minutes` (with digests): between the full digests, a short bulletin
  per region of what is NEW, has a CHANGED END TIME or ENDED/CANCELLED, at most that often and only
  when something changed, instead of re-sending every active alert (each re-send would be a new
  bulletin with a new BID, flooding every BBS).
- Digests and changes follow NWS updates: the fetch now includes update messages; single bulletins
  are still first issues only. An extended warning shows its new end; a cancelled one shows as ended.

### Added (patch 1.6.1-p45, 2026-12-22, asked by N3MEL)
- **Daily sysop report** (`scripts/daily-report.php`, `daily-report.timer` 06:40): one private BBS
  message with what needs attention: System Audit warnings, LinBPQ starts and Node Debug items,
  failing phone-alert checks, RF partners that never got through, forwarding and duplicates,
  Stalled Mail, Forwarding Check, White Pages records going out tonight; fine areas get one OK line.
  On by default (`daily_report`); Stalled Mail's own daily message is folded into it.
- **NWS auto-post**: several regions (`call_areas` by FCC call district to `WX@RN{n}BBS`, and
  `routes` of your own), extra copies of chosen events (`also`, e.g. Tornado Watch to `WX@USA`),
  urgent kinds posted at once with a per-region digest for the rest (`immediate`, `digest_times`),
  and long alerts shortened to `max_bytes` keeping WHAT/WHEN/IMPACTS with a link to the full text.
  Each state is fetched once; a state that fails no longer stops the others. A single-state set-up
  works as before.
- White Pages Check: a region name longer than 6 characters (#CENTRAL) is a warning, not an error.

### Added (patch 1.6.1-p44, 2026-12-21, asked by N3MEL)
- White Pages Check: a **Fix** button beside each suggested fix. It saves the suggestion through
  BPQ's own web White Pages editor on 127.0.0.1 (the requests BPQ's Mail Mgmt page makes), keeps
  every other field as BPQ has it, refuses anything but the page's own suggestion or a record that
  changed since, reads the record back to confirm, and logs each fix in wp-fix.log. WP.cfg itself
  is still never written.

### Added (patch 1.6.1-p43, 2026-12-21, asked by N3MEL)
- White Pages Check: a **Suggested fix** for each record where the mistake is a plain slip
  (whole mail address, spaces, small letters, empty parts, a hierarchy missing its continent
  that other records complete), with **Copy** and **Copy call** buttons, a how-to box and a
  link to BPQ's own web pages, where the fix is saved. The dashboard still never writes WP.cfg.

### Added (patch 1.6.1-p42, 2026-12-21, asked by K1AJD and N3MEL)
- **Admin → Forwarding Check** (`admin/forwarding-check.php`, `includes/forwarding-check.php`):
  errors for stray spaces or empty parts in routing lists, `@` in TO/AT calls and connect-script
  frequencies outside the §97.221(b) automatic-control segments; warnings for duplicate personal
  routes, switched-off partners holding routes and partners that never call in with Request
  Reverse off; notes for catch-all routes and fast Request Reverse polling. **Where would this
  message go?** traces an address through aliases, TO calls, AT calls and routes. System Audit
  finding *forwarding-config*; menu entry under Admin.
- `scripts/forwarding-review.py` also saves the BBS name, HRoute and Aliases (`bbs`).
- **Stalled Mail → Read the BBS now** (asked by N3MEL): shows the last full read and asks the
  message-text job for a full read on its next run (flag file, at most every 15 minutes).

### Fixed (patch 1.6.1-p42)
- RF Connections: incoming HF VARA connects were stored at the centre frequency BPQ's BBS log
  gives (dial + 1.5 kHz) while outgoing ones were dial, so one channel showed as two (7.1032 and
  7.1047) and the report's segment check flagged the centre values. Stored and shown as dial now;
  the patch fixes up to 400 days of rows once (`parse-vara-log.py --fix-centre-freq`).
- Hub RF forwarding report: rows split into *you called* and *they called*, and the connect-script
  notes judge only your own calls; "best" picks ranked by the Wilson lower bound, so 3 of 3 no
  longer beats 128 of 145.
- Shared menu: the loader's NAV_VERSION and every page's `?v=` are the same again (2026-12-21-1),
  so browsers fetch the new menu and System Audit's check passes.

### Changed (patch 1.6.1-p41, 2026-12-21, asked by K1AJD)
- RF Connections → Propagation report, now the *Hub RF forwarding report*, reworked for
  stations whose forwarding goes over the internet first:
  - **From / To** dates (and 7 / 30 day shortcuts) instead of a fixed 7 days; the trend
    compares with the period of the same length before. Message counts fall back to the
    byte estimate (and say so) when the period is older than the message records the page holds.
  - New **Partner RF check**: per partner, band and frequency, connected/tried in each
    4-hour UTC block with S/N and last connected; cells under 3 tries greyed. Notes compare
    with the partner's connect script (TIMES and RADIO only) and flag frequencies outside
    the §97.221(b) automatic-control segments.
  - Recommendations need 5 tries (3 per time block) and show the counts; a note when the
    period has under 20 RF tries.
  - Removed the Station × Band matrix, Time of Day table and Summary Metrics box (the new
    check, the heatmap and the cards show the same).
  - Fixed: the location line always said °N/°W; the footer had v1.6.1 fixed in; the report
    turned unreadable pieces in dark mode (it now stays light, as printed).
- `scripts/forwarding-review.py` also saves each partner's RF plan (`radio`: TIMES windows
  and RADIO frequencies only, never logins or the rest of the script);
  `rf-connections-api.php?action=radio_plan` serves it.
- Install docs: VarAC Gateway POP3 *Allow Remote Access*, firewall examples, one gateway per
  station; Stalled Mail note on killed messages; install.sh writes `pages.varac_gateway => false`.

### Added (patch 1.6.1-p40, 2026-12-20, asked by K1AJD)
- RF Connections map: each station's popup (dot and line) lists the
  frequencies used with that station, most-used first, with connected ✓
  and failed ✗ counts for each, in place of the single "Primary Freq".
  Mercury, Data2G and VHF popups list them too, and "Last" says which
  frequency the last connection was on.

### Fixed (patch 1.6.1-p39, 2026-12-16, found by K1AJD)
- White Pages Check: two-letter continent codes (NA, SA, EU, AS, AF, OC,
  AN) are accepted; `ZL2BAU.#79.NZL.OC` was wrongly flagged.

### Added (patch 1.6.1-p38, 2026-12-16)
- **Admin → White Pages Check**: the records in LinBPQ's White Pages
  (WP.cfg) that look wrong (a home BBS that is a whole mail address such as
  `VA2CAT@VA2RIZ.#LAN.QC.CAN.NOAM`, spaces or empty parts, no BBS call at
  the start or continent at the end, odd callsigns, future dates), with
  those going out in the next nightly WP update listed first. Read-only;
  the fix is in BPQ's Mail Mgmt → White Pages. System Audit warns when a
  bad record is about to go out.

### Changed (patch 1.6.1-p38)
- Stalled Mail ignores White Pages updates (TO `WP`) by default; they are
  BBS housekeeping, not mail anyone waits for (`'ignore_to' => []` lists
  them again).

### Fixed (patch 1.6.1-p38, 2026-12-16, found by K1AJD)
- VHF path history: a test connect the far end hangs up straight away
  (KP2L-10's gateway program down) was a red "error" (Connection reset by
  peer). It is now recorded as connected and shown as an amber ✓! ("far end
  hung up at once"), with a count beside the test-connect totals.
- Telnet Client: when the web login is fine and the Telnet helper answers
  but the live connection is blocked on the way (Firefox's built-in VPN, a
  work or hotel proxy), the page now says so instead of "is the telnet
  daemon running?".

### Added (patch 1.6.1-p37, 2026-12-15, asked for by K1AJD)
- **Stalled Mail: Why it's stuck.** For each message, from the BBS logs:
  how many times it was offered to a partner and the last answer (took
  it, refused, later, no answer) or *never offered*; the partner that
  should take it (the @BBS, ATCalls, TOCalls or longest HRoutesP match in
  linmail.cfg), whether it is switched off or paused, and its last
  connect; *No partner takes …* when no route matches. For mail waiting
  for pickup: the user's last connect. Counts of *never offered* and *no
  route* above the list and in the daily summary (BBS and phone).
- Forwarding Review saves the partners' routing lists (TOCalls, ATCalls,
  HRoutes, HRoutesP, Enabled) in its JSON, so the route check works where
  the web user can't read linmail.cfg.

### Added (patch 1.6.1-p36, 2026-12-15, suggested by N3MEL)
- **Admin → Stalled Mail**: personal and NTS messages still undelivered
  after 15–30 days (BPQ status N, or H held), sorted into *waiting to
  forward*, *waiting for pickup* and *held*, with message numbers, ages and
  the @BBS; ages adjustable on the page. Settings: config.php
  `'stalled_mail'`.
- **Daily summary** (`stalled-mail.timer`, `scripts/stalled-mail-report.php`):
  when anything is stalled, a BBS message to the sysop and, with phone
  alerts set up, a short ntfy message.
- **Forwarding Review** shows the stalled-mail counts with a link.
- User Guide (Admin pages), User Manual §10.29, Maintenance → Station tools.

### Changed (patch 1.6.1-p36)
- The message-text job stamps `bbs_status_at` on every message it lists
  (it said "last seen in a listing" but changed only with the status),
  keeps the @BBS in the new `bpq_messages.bbs_at`, records when its full
  LP/LT pass finished, and keeps up to 1,000 personal and NTS messages from
  that pass (was 200).
- Patches travel mail-safe: Windows batch files as `NAME.bat.txt` (renamed
  back on install, like `NAME.js.txt`), and the VarAC Gateway Windows
  package is built on the station instead of shipping a zip inside the
  zip. p35 bounced off a partner's mail server for both.

### Fixed (patch 1.6.1-p36, 2026-12-13, found by K1AJD)
- Admin → VarAC Gateway: *VarAC → BBS* (and *Last seen working*) no longer
  count replies that quote the gateway's footer (subjects starting "Re:").

### Added (patch 1.6.1-p35, 2026-12-13)
- **VarAC Gateway** (optional add-on): Glenn N3MEL's BPQ <-> VarAC VMail
  Gateway 1.0.4 (MIT licence, used with his agreement) in
  `tools/varac-gateway`, with:
  - **Admin → VarAC Gateway**: BPQ POP3 check, the gateway's service and log
    when it runs here, its traffic from the BBS messages (VARAC: mail, mail it
    posted, VARNET bulletins), setup steps, and a Windows package download.
    Off until config.php `'pages' => ['varac_gateway' => true]`; settings in
    `'varac_gateway'` (config.php.example).
  - `install-linux.sh` + `varac-gateway.service` for running it on the BBS
    computer (/opt/varac-gateway, user varacgw).
  - User Guide (Admin pages), User Manual §10.28, Maintenance → Station tools.

### Fixed (patch 1.6.1-p34, 2026-12-13, found by K1AJD)
- Winlink sessions read while still open got 0 bytes for good: the CMS log
  parser saved the session at its *Connected* line and skipped it on later
  runs (INSERT IGNORE), so the *Disconnected … Bytes Sent* line never reached
  the database. It now fills in the bytes, end time and duration on the next
  run. The patch re-reads the CMS logs once to repair earlier sessions.
  Affects RF Connections → Winlink by RF and System Logs' Winlink figures.
- Winlink by RF shows — (not 0 B) and *open* for a session whose end isn't in
  the log yet, with a note under the tables.

### Changed (patch 1.6.1-p33, 2026-12-13, documentation check asked by K1AJD)
- Admin → Maintenance: the Modems section covers the VARA HF APRS, ARDOP and
  open-hf-2800 panels (p24–p29) with a check for open-hf; Log parsers starts
  with tools/ensure-log-parsers.sh; new section **Station tools** with
  support-report.sh, modem-compare.py, rebuilding the Forwarding Review now,
  and the bpq-apps node commands.
- "Admin → Modems" corrected to **Station → Modems** wherever it is still
  shown: install.sh and update.sh messages, System Audit's relay findings,
  the firewall page's port label, the User Manual's current sections (the
  release notes keep the old name), and comments.
- User Guide §22: the *running but not enabled* warning (p29). User Manual
  §10.26 *Node commands for visitors: bpq-apps* and §10.27 *modem-compare*.
  README: Forwarding Review, Winlink by RF, the newer Modems panels and the
  station tools.
- tools/bpq-apps 1.2: now part of the dashboard's tools. install.sh takes
  the callsign and the location (rounded to about 1 km) from config.php
  instead of K1AJD's built-in values; WX says so when no location is set.
  An installed bpq-apps keeps its settings until install.sh is run again.

### Changed (patch 1.6.1-p32, 2026-12-13)
- RF Connections: **Winlink by RF** is now a tab in the details box, next to
  Forwarded messages, with its session count on the tab (asked by K1AJD).
- Winlink by RF follows the page's periods exactly: *Today* starts at
  00:00 UTC (it showed the last 24 hours), 7 days = today and the 6 UTC days
  before, and so on. The API answer now includes `since`.

### Added (patch 1.6.1-p31, 2026-12-12)
- Admin menu: **TPRFN Plan Feedback**, the admin page of the
  tools/tprfn-feedback add-on (sysops' answers to the TPRFN Forwarding Plan).
  Shown only where the add-on is installed (station-info.php lists it in
  pages_off when admin/tprfn-feedback.php is missing).
- tools/tprfn-feedback 1.0.1 (separate download, not in the patch): the
  admin page has the dashboard menu bar.

### Added (patch 1.6.1-p30, 2026-12-12)
- RF Connections: a **Winlink by RF** card below the forwarding partners.
  Winlink (CMS) sessions that came in over the air in the chosen period:
  sessions, stations, bytes to and from Winlink, a per-station table (how
  it came in, bytes each way, last session) and the latest sessions with
  their band. Other CMS sessions (Telnet clients, own polls) are counted
  on a line below. New read-only API action `rf-connections-api.php?action=cms`:
  the CMS log's sessions (`rms_connections`) matched to the same station's
  RF session within 5 minutes. Asked for by K1AJD.

### Added (patch 1.6.1-p29, 2026-12-12)
- System Audit: a dashboard service that is running but not enabled gets a
  warning ("won't start after a reboot", fix: systemctl enable). N3MEL's
  bpq-aprs didn't come back after a reboot (2026-12-10).
- Station → Modems: a status panel for open-hf-2800 (NT7S's beta HF modem,
  which LinBPQ drives as a VARA port and which has no window). Read from the
  modem's local API (STATUS and GET_HEARD only; cached 4 s): LinBPQ link,
  session and peer, busy/clear, CAT frequency, speed level, last S/N, the
  unattended band limits and their blocks, bursts, audio input drops,
  transmitter check, stations it decoded (24 h) and LinBPQ's heard list for
  the port. Its port no longer shows as a second "LinBPQ port attached" pill
  on the VARA HF window panel. New includes/openhf-status.php; config.php
  'openhf' (optional). Not yet: its sessions on RF Connections and in
  bpq-apps HEARD/TODAY (VARA's log parser doesn't see them; a parser for the
  modem's session log waits for a real session to test with).

### Added (tools, 2026-12-11; not part of a patch yet)
- tools/bpq-apps 1.1: LinBPQ node commands for Telnet/RF users, served on
  127.0.0.1 through the Telnet port's CMDPORT: PROP (solar and band
  conditions), HUBS (TPRFN hubs and links from hubs.txt), WX (NWS forecast
  and alerts), HEARD (RF contacts, last 24 h) and TODAY (mail and RF
  sessions, last 24 h; SELECT-only database login). Installed at K1AJD.
  Parked for later: a FORMS command for N3MEL's PKTNET forms.

### Added / Fixed (patch 1.6.1-p28, 2026-12-08, from KE4QCM's install)
- tools/ensure-log-parsers.sh: adds /etc/cron.d/bpq-dashboard when it is
  missing on a station with a database (KE4QCM had none, so RF Connections,
  Traffic and System Logs never updated). Never changes an existing file;
  runs as the web user (never root); warns when cron isn't running. Run by
  update.sh (new *Log parsers* check) and by this patch.
- tools/support-report.sh: a *File system errors (last 7 days)* section
  (EXT4 errors, "Structure needs cleaning", I/O and SD card errors, a
  read-only root) with a plain warning when any are found (KE4QCM's SD card).
- p28 is cumulative (p1-p27 and this). Restarts bpq-aprs.

### Changed (patch 1.6.1-p28)
- Forwarding Review: a 7-day period beside 30 and 60 (forwarding-review.py
  WINDOWS 7/30/60), so a linmail.cfg change shows sooner (K1AJD). The page
  explains that each period counts back from today and is remade daily; when
  linmail.cfg was last saved inside the chosen period it says how many days
  from before that are still counted, and points to 7 days; 7 days carries a
  note that its numbers are small. Tested: script with sample logs; page with
  a mocked review (30/60 and 7-day notes).
- Node Debug: LinBPQ writes NodeDebuglog_YYMMDD.log only from version
  6.0.25.40 (2026-09-05, CommonCode.c Debugprintf); older LinBPQ sends the same
  messages to syslog (ident LINBPQ) and never writes the file (found with
  N3MEL). The page's empty message, install.sh / update.sh's *Node debug log*
  check (now also looks for LINBPQ lines in the journal), USER-GUIDE and
  USER-MANUAL say so.

### Added (patch 1.6.1-p27, 2026-12-08, asked by N3MEL)
- Station → Modems: a status panel for each ARDOP port (DRIVER=ARDOP;
  N3MEL's port 12 had none): ADDR address, LinBPQ's link to it, ardopc when it
  runs here, last heard and today's stations (MH). bpq_linbpq_ports() now
  reads ARDOP ports' ADDR as tnc_host/tnc_port. Tested: parser with N3MEL-style
  block; panel rendered in the browser from a mocked overview.
- p27 is cumulative (p1-p26 and this). Restarts bpq-aprs.

### Fixed (patch 1.6.1-p26, 2026-12-07)
- APRS map: the 📻 RF filter showed no stations after p25 (N3MEL). The new
  HF line broke the filter's if/else chain, so 'rf' fell through to the
  station-type test and hid everything. Tested: RF, HF, WX and All filters.

### Added (patch 1.6.1-p26)
- tools/modem-compare.py: read-only VARA HF vs Data2G report (sessions,
  success, failure reasons, band, waveform, SNR bands, per partner, both-modem
  partners, hour, week, messages by medium) plus a sessions CSV, both in /tmp,
  addresses masked. Speeds over link-up time (Data2G link_sec).
- p26 is cumulative (p1-p25 and this). Restarts bpq-aprs.

### Added (patch 1.6.1-p25, 2026-12-07, asked by N3MEL)
- APRS page → Message: **Send via** Automatic (as before), APRS-IS only,
  VHF radio only, VARA HF only, or All; only the ways that are ready are
  offered (bpq-aprs.php stations 'send_via'). A radio chosen here sends
  whether or not the station was heard on it ('manual' frames), up to 3
  tries until acked (VHF 60 s, HF 180 s apart); sent.json keeps 'via'.
- Station → Modems → VARA HF APRS: **📡 Beacon on HF now** (admin,
  confirmation; at most every 2 min; held like any HF frame while LinBPQ
  has a BBS session; the hourly HF beacon counts from it). modems-api
  beacon_now&src=hf, cache/kiss-hf/beacon-now.json.
- APRS Map: separate **📡 HF** filter beside **📻 RF** (VHF/UHF); stations
  carry RF / HF chips (vhfTs / hfTs); the status line shows the HF link.
  The RF button and the HF button each appear when that modem is set up.
- Automatic sending counts VARA HF too (cache/aprs/hf-heard.json).

### Fixed (patch 1.6.1-p25)
- VARA HF APRS panel said "No news from the APRS service" after 90 s on a
  quiet band: the KISS listener only rewrote its status when something
  happened. It now writes it every 30 s regardless (N3MEL, first night).
- Install Check read root's crontab with plain sudo, which asked for the
  web user's password when the support report ran it (KE4QCM); now sudo -n.
- bpq-vara on a station with no VARA HF port (VARA FM only) exited and was
  restarted every 10 s for good (49,000 restarts on KE4QCM, journal full).
  It now says so once and waits, checking bpq32.cfg every 10 minutes.
- p25 is cumulative (p1-p24 and this). Restarts bpq-aprs.

### Added (patch 1.6.1-p24, 2026-12-06, asked by N3MEL and K1AJD)
- **APRS over VARA HF's KISS port** (scripts/kiss_listener.py, run by
  bpq-aprs): listens to VARA HF's KISS interface (the one PinPoint /
  APRSIS32 use) alongside LinBPQ. APRS heard on HF goes onto the map and
  messages to the station or its HF callsign into the inbox (HF tag).
  Optional receive-only iGate from HF (messages, or everything) to
  APRS-IS; never messages to the station itself. Optional transmit (admin,
  control-operator tick): acks, the station beacon every 30 min-4 h
  (default 60), messages to stations heard on HF, auto-reply; held while
  LinBPQ's BBS log shows a session open, acks older than 5 min dropped,
  4 frames a minute, no path, never relays or sends EMAIL-2/SMSGTE
  replies back over HF. Station → Modems: *VARA HF APRS* panel (settings,
  status, held count, iGate count, packet monitor); modems-api src=hf;
  data/kiss-hf-settings.json over config.php 'kiss_hf'. LAN only.
- RF Connections → Messages: the Via badge for VARA HF sessions reads
  **VARA HF** (was **RF**), beside Mercury, Data2G and VARA FM.
- Docs: User Guide §23 Modems, §8 inbox tag, §25 bpq-aprs, §26 settings,
  §28 limitation; User Manual §10.25; config.php.example 'kiss_hf'.
- p24 is cumulative (p1-p23 and this). Restarts bpq-aprs.

### Added (patch 1.6.1-p23, 2026-12-05, found on ARSSYSTEM)
- Phone alerts: **USB devices gone.** station-watch learns the USB sound
  cards (/proc/asound/cards, USB-Audio) and USB serial ports
  (/dev/serial/by-id) the station has, and alerts when one seen in the last
  7 days is missing for grace_minutes, and again when it is back. The first
  run only learns; a device unseen for 7 days is forgotten. Found when
  ARSSYSTEM's Digirig had been moved to another computer for six days:
  QtSoundModem kept running and LinBPQ stayed connected to it, so nothing
  showed a fault while the VHF port heard nobody.
- Phone alerts: **VHF port silent.** A VHF/UHF packet port (KISS port in
  bpq32.cfg) that has heard no station (net_heard_history) for
  notify.vhf_silent_hours (default 12; 0 = off) sends a message at once.
- watch keys 'devices' and 'vhf_heard'; recovery titles read "... is OK
  again". User Manual §10.24 table, User Guide §23, Maintenance intro.
- p23 is cumulative (p1-p22 and this).

### Added (patch 1.6.1-p22, 2026-12-05, asked by K1AJD)
- Phone alerts are now an install choice. install.sh asks "Send problem
  alerts to your phone?" (default no); yes makes a private ntfy topic
  (BPQ-Dashboard-<CALL>-<10 random>), writes it to config.php 'notify',
  sends a test once the timer runs, and shows the topic and the
  https://ntfy.sh/<topic> link in Next steps.
- tools/phone-alerts-setup.sh for stations already installed: makes the
  topic (or --topic NAME, --server URL), writes config.php 'notify' (backup
  in /root, read back with PHP, put back on any doubt), installs/starts
  station-watch.timer, sends a test and prints the phone steps. --show
  prints the topic again, --off switches alerts off. User Manual §10.24,
  User Guide §23, Maintenance → Phone alerts.
- p22 is cumulative (p1-p21 and this).

### Added (patch 1.6.1-p21, 2026-12-05, asked by K1AJD)
- **Phone alerts (ntfy).** scripts/station-watch.php, run every 2 minutes
  by station-watch.timer as the web user, checks: LinBPQ's service running
  and telnet port listening; each radio modem LinBPQ uses connected (VARA
  HF, Data2G, Mercury, VHF packet; skipped while LinBPQ is down); the radio
  (rig-history readings under 10 minutes old); forwarding partners paused
  by the Connect Watchdog; free disk space (dashboard and LinBPQ disks,
  disk_min_gb or 5%); the database. A problem that lasts grace_minutes
  (default 10; disk and paused partners at once) sends one message to the
  ntfy topic, and one when it clears; nothing repeats while it lasts.
  State in cache/station-watch.json. `--dry-run` shows the checks, `--test`
  sends a test. Off by default: config.php `'notify' => ['enabled' => true,
  'ntfy_topic' => '...']` (ntfy_server, ntfy_token, watch, grace_minutes,
  disk_min_gb, bpq_service). Maintenance → Phone alerts: status, checks,
  📱 Send a test message (maintenance-api notify_status / notify_test).
  System Audit: timer installed and running when switched on, topic usable.
  install.sh and update.sh install the timer. SECURITY.md item 12. User
  Guide §23 (Phone alerts), §25, §26; User Manual §10.24.
- public-status.php's checks moved to includes/station-status.php (shared
  with station-watch); its answer is unchanged.
- p21 is cumulative (p1-p20 and this).

### Fixed (patch 1.6.1-p20, 2026-12-05, found on ARSSYSTEM)
- public-status.php showed VARA HF "down" while LinBPQ was connected to it:
  VARA under Wine takes one client and then stops listening on its port,
  and a modem counted as ready only when it was both listening and
  connected. A modem LinBPQ is connected to now counts as ready.
- p20 is cumulative (p1-p19 and this).

### Added (patch 1.6.1-p19, 2026-12-05, asked by K1AJD)
- **public-status.php**: live station status for the sysop's own web site
  (off by default; `config.php 'public_status' => ['enabled' => true]`).
  JSON: station call / node / grid; node up or down (LinBPQ's telnet port
  listening); each radio modem (VARA HF, Data2G, Mercury, VHF packet) ready
  = its TNC or KISS port listening with LinBPQ connected; the radio's
  frequency, band and transmit state from the rig-history poller (left out
  when older than 10 minutes); the FLRIG radio's scan list from bpq32.cfg:
  the time band in force, its frequencies and bands, when it ends and the
  next band; the last N RF sessions (default 6, last 7 days: time, call,
  in/out, modem, band, OK/failed), the last good session (30 days) and
  24-hour counts. Built at most once a minute (cache/public-status.json).
  Nothing else: no addresses, ports, passwords, paths, errors, message
  contents, S/N or bytes (SECURITY.md item 11). CORS only for
  `cors.allowed_origins`. User Guide §23 (*Live status for your own web
  site*), §26, §30; User Manual §10.23; Install Check lists the file.
- p19 is cumulative (p1-p18 and this).

### Fixed (patch 1.6.1-p19, found on ARSSYSTEM 2026-12-04)
- Forwarding Review's "Making a change safely" command started LinBPQ again
  only if it ran to the end: interrupted during its pause (Ctrl+C, a
  dropped SSH session, a paste into it), it left LinBPQ stopped (ARSSYSTEM
  was down 7 minutes). It now restarts LinBPQ from a trap on EXIT / HUP /
  INT / TERM and ends with 'systemctl is-active'.

### Changed (patch 1.6.1-p18, 2026-12-03, asked by N3MEL)
- Telnet Client on iPad / iPhone: the on-screen keyboard closes after each
  command (Enter or Send) so the reply can be read; it stays open after a
  user name, since the password comes next. A tap on the terminal output
  closes it too (unless text is being selected). New ⌨ button in the input
  bar, shown only on touch screens: ⌨↓ = close after each command
  (default), ⌨ = keep it open; remembered per browser. Desktop unchanged.
- p18 is cumulative (p1-p17 and this).

### Added (patch 1.6.1-p17, 2026-12-03, asked by K1AJD)
- Station > Modems > Transmit: **📶 Receive-only iGate**. bpq-aprs-daemon
  igate(): APRS packets heard on the sound modem go to APRS-IS as
  SRC>DST,PATH,qAR,<APRS login call>:info (raw info bytes, cut at CR/LF).
  Only with Transmit on and 'igate' ticked, a verified login, not RF only.
  Never own packets, third-party ('}'), paths with TCPIP / TCPXX / NOGATE /
  RFONLY / a q construct, bad callsigns; 30 s duplicate check, at most
  60 a minute. Nothing from APRS-IS goes on the air. Counters (passed,
  last, skipped by reason) on the Modems Transmit line and in
  aprs-daemon.json 'igate'. agw_listener: tx 'igate', the decoded frame in
  the on_aprs meta, AGWManager.stat().
- p17 is cumulative (p1-p16 and this).

### Added (patch 1.6.1-p16, 2026-12-03, asked by K1AJD)
- Station > Modems > Transmit: **Station beacon route**, *APRS-IS and RF*
  (as before) or *RF first*. RF first: the beacon goes out on the radio
  only, and digis / iGates carry it to APRS-IS with a real path; APRS-IS
  is used only when no RF beacon went out within max(interval, 30 min)
  + 5 min (modem down, send failed), and always with Transmit off.
  agw_listener tx 'beacon_route'; modems-api cleans it; beacon status
  says when it last went out on the radio; warning to use it only with
  the radio on the APRS frequency.

### Fixed (patch 1.6.1-p16)
- APRS map tracks: fixed digis and home stations drew scribbled 'tracks'
  from a few metres of position wobble (K1AJD's history: KC1FFA-4 289
  points within 4 m, KD0M-1 500 within 63 m). The daemon keeps a new
  track point only after 25 m of movement; the map draws a track only
  when a station's points cover 500 m. Guide explains path lines vs
  tracks (a TCPIP* station has no path lines).
- p16 is cumulative (p1-p15 and this).

### Added (patch 1.6.1-p15, 2026-12-02, asked by K1AJD)
- Admin > Forwarding Review (admin/forwarding-review.html + -api.php): what
  each BBS forwarding partner brings and costs over the last 30 or 60 days
  (selectable, remembered): offers each way and how many were new / taken,
  messages only that partner had, personal and NTS traffic, connects out
  with success rate, failure reasons and connects a day, connects in, its
  linmail.cfg settings. Verdicts with the linmail.cfg lines to change:
  Disable until reachable, Drop (or keep as a slow outlet), Slow down
  (FWDNewImmediately = 0, FwdInterval = 3600), Check the link / Keep;
  check the link, No forwarding; warns when personal mail for an area is
  routed through a partner (HRoutesP) before suggesting a drop. Safe-edit
  steps with the station's LinBPQ service and the watchdog's lock; Print /
  Save as PDF. Built from the ARSSYSTEM forwarding review (61 days of logs).
- scripts/forwarding-review.py (root, read-only; daily at 04:20 from the new
  forwarding-review.timer, or by hand with --print): reads log_*_BBS.txt
  and only harmless linmail.cfg settings (never connect scripts or
  passwords), writes data/forwarding-review.json (root:<web group> 640;
  data/ is closed to the web). Thresholds: config.php 'forwarding_review'.
- Admin menu and Maintenance tile; install.sh and update.sh install and
  enable the timer and make the first review.
- p15 is cumulative (p1-p14 and this).

### Fixed (patch 1.6.1-p15, reported by KE4QCM)
- apply-patch.sh and support-report.sh skip update.sh's backup copies of
  the dashboard (/var/www/<name>.backup-YYYYMMDD-HHMMSS): with one present,
  a patch stopped with "found 2 dashboards".

### Fixed (patch 1.6.1-p14, 2026-12-01, reported by N3MEL)
- Old bulletins came back as new every evening. Cause (from N3MEL's data:
  daily batches of ~2-week-old numbers first seen at ~20:40, no
  renumbering): the 03:30 bulletin purge deletes bulletins first seen more
  than 14 days ago while the BBS still lists them (about a month), so the
  next full LB archived them again as new and bbs-mail-sync delivered them
  again. Now:
  - the purge (timer and Settings button) leaves a tombstone per deleted
    message in bpq_msg_tombstones (number, type, from, to, subject, BID;
    created automatically, kept 180 days); msgdb_archive_messages() skips
    a listed message matching one (fetch log: *purged here already*);
  - a message whose text shows a tombstoned BID (an old bulletin the BBS
    took in again once BPQ forgot its BID, N3MEL's 02-Oct EMGSVC as
    #32234) is dropped, with a tombstone for its new number;
  - bbs-mail-sync.py doesn't deliver a message whose BID it already
    delivered for a row that is gone (purged before p14): marked read,
    not copied;
  - tools/fix-renumbered-mail.py `--store-dups`: removes second copies
    (same BID-based Message-ID) from the mail store, keeping the copy
    saved first, and marks their rows read.
- p14 is cumulative (p1-p13 and this).

### Fixed (patch 1.6.1-p13, 2026-12-01, asked by K1AJD; reported by N3MEL)
- Mail renumbered by the BBS no longer comes back as new, whatever kind of
  renumbering it was. The p7 check only caught a full renumbering (old
  number above the whole listing); N3MEL's single 10/02 bulletin came back.
  Now matched by BID (BPQ keeps it when renumbering, never gives two
  messages the same one): message-db.php msgdb_merge_same_bid(), run by
  fetch-message-bodies.php as each message's text is saved, folds a row
  with the same BID, from, to, type and subject into the original (new
  number moves onto it; read/filed/deleted state and mail-store copy stay;
  a queued kill is queued again under the new number). bbs-mail-sync.py
  never delivers a message whose BID-based Message-ID it already delivered
  for such an original (merges it instead; `--status`/log: *not copied
  again*). Renumberings are noted (cache/message-bodies-listing.json
  last_renumber, bbs-mail-sync.json last_same_bid, Dashboard log warning)
  and System Audit shows *BBS renumbered its messages* for 14 days.
- tools/fix-renumbered-mail.py `--by-bid`: pairs existing duplicates by
  BID (single messages, partial renumberings); used by itself when no
  burst is found.
- Manual §12: MaxMsgno in linmail.cfg sets when BPQ renumbers (K1AJD's was
  9900: raised to 60000).
- p13 is cumulative (p1-p12 and this).

### Fixed (patch 1.6.1-p12, 2026-12-01, asked by K1AJD)
- Telnet Client: a guest on a phone was turned away at the node login
  with the right password: the phone keyboard capitalised or autocorrected
  it (BPQ passwords are case-sensitive; some keyboards ignore
  autocapitalize/autocorrect="off" on a text box). When BPQ asks for
  `password:` the input now becomes a real password field (no
  auto-capitals, autocorrect or word suggestions; dots while typing;
  placeholder says case-sensitive), and turns back once it is sent, on
  reconnect or on disconnect.
- Telnet Client: the BPQ password was kept in the command history, so the
  up-arrow could bring it back into the box. Passwords are no longer kept.
- p12 is cumulative (p1-p11 and this).

### Added (patch 1.6.1-p11, 2026-12-01, asked by K1AJD)
- Telnet Client: **🔑 Log in** for guests. Browsers don't ask for a web
  login on a WebSocket, so a guest whose /ws/telnet needs the Telnet login
  (page public, `satisfy any` + .bpq-telnet-auth) was simply refused. The
  page now checks /ws/telnet (401 = login needed) on load and when a
  connection is refused, shows a bar with 🔑 Log in, which opens a small
  window on /ws/telnet where the browser asks; once accepted, the window
  closes and the page reconnects. Pop-up blocked: log in in the same tab.
  Manual §11 "Telnet access for a guest".
- p11 is cumulative (p1-p10 and this).

### Added (patch 1.6.1-p10, 2026-12-01, asked by N3MEL)
- BBS Mail address book: bulletin addresses and a per-contact message
  type. bpq_contacts.msg_type (P / B / T / '' = as Write says;
  sql/2026-12-01-contacts-msg-type.sql, also added by the patch and on
  first use). A Bulletin contact is GROUP@AREA (PKTNET@USA, WX@ALLUS;
  group 1-6 letters/digits). Writing to it, from its card or by picking it
  in To, sets Type (SB / SP / ST) unless the type was chosen by hand;
  suggestions tag bulletin / NTS contacts; the card shows Send as.
- p10 is cumulative (p1-p9 and this).

### Fixed (patch 1.6.1-p9, 2026-11-30, found on K1AJD's station)
- The 🔔 bell counted unread mail that had been deleted in BBS Mail (in
  Trash, or Trash emptied and waiting to be killed on the BBS) or
  soft-deleted, so it stayed lit with nothing in the Inbox (two unread
  Watchdog duplicates from the renumbering). alerts-api.php now skips
  rows whose mail-store copy is in Trash / (killed) / (gone) and rows no
  longer archived.
- p9 is cumulative (p1-p8 and this).

### Fixed (patch 1.6.1-p8, 2026-11-30, reported by N3MEL)
- VARA FM calls the BBS makes were still missing from the station report:
  forward scripts attach the port with "ATT 7" (then "C KB3PCY-10"), and
  parse-vhf-connections.py only knew "ATTACH 7". It now takes ATT / ATTACH
  and C / CONNECT. The patch re-reads 60 days.
- Modems: a VARA port whose name says VARA FM (e.g. "VARA FM 145.670") is
  labelled VARA FM, not VARA HF.
- p8 is cumulative (p1-p7 and this).

### Fixed (patch 1.6.1-p7, 2026-11-30, found on K1AJD's station)
- Old and deleted mail came back, some twice: BPQ's BBS renumbered its
  messages (9xxx -> 1..2057) and the dashboard, knowing messages by number,
  archived 204 of them again as new; bbs-mail-sync.py copied them into the
  mail store a second time, and kills queued under the old numbers found
  nothing. msgdb_archive_messages() now moves a renumbered message to its
  new number: a listed number not yet archived takes the highest-numbered
  identical original (type, from, to, subject, date, size, first seen in
  the last 200 days) whose number is above every number in the listing
  (fetch-message-bodies.php passes the listing's highest across chunks,
  newest first); a kill pending or lost under the old number is queued
  again under the new one. The fetch log counts them.
- tools/fix-renumbered-mail.py (dry run by default, --apply): undoes a
  renumbering that already happened: pairs the burst of re-archived rows
  with their originals, removes the second mail-store copies (exact
  X-BBS-Number and From, delivered that day), keeps the originals under the
  new numbers and re-queues kills of deleted ones. Manual §12.
- p7 is cumulative (p1-p6 and this).

### Added (patch 1.6.1-p6, 2026-11-30, asked by K1AJD)
- APRS map: **🌤 WX report**: the weather stations within 10–100 miles
  (default 25) of the station's position that reported in the last 1–12 h
  (default 3): summary cards (stations, temperature avg / low / high with
  the reporting station, humidity, wind avg / strongest / top gust,
  pressure mb and inHg, rain since midnight / last hour, snow), notes for
  freezing, heat, strong gusts, heavy rain and a large temperature spread,
  and a sortable table of each station's latest readings (faded over an
  hour old). Show on map (zoom + WX filter), Copy text (plain text for an
  email or bulletin), CSV download, Print (the report only). Choices kept
  in localStorage 'aprsWxReport'. From the data the page already has; no
  server change.
- p6 is cumulative (p1-p5 and this).

### Fixed (patch 1.6.1-p5, 2026-11-30, reported by N3MEL)
- Telnet Client on iPad / iPhone: the input box could sit below Safari's
  toolbar (100vh counts the area behind it) or under the keyboard, so
  nothing could be typed (user name, password). The page now uses the
  visible height (100dvh, and visualViewport while the keyboard is up),
  a 16 px input on touch screens (no zoom on focus), bigger buttons, and a
  ☰ drawer for the target list on narrow screens (closes once connected).
- Station report / RF Connections: VARA FM calls were left out. A
  DRIVER=VARA port whose bpq32.cfg block says VARA FM (or config.php
  vhf.varafm_ports) is now medium 'VARAFM' (parse-vara-log.py port map),
  and parse-vhf-connections.py reads its BBS-log calls as VHF rows with
  link_mode 'VARA FM' (ConnectLog and test connects stay AX.25 only). The
  report's VHF choice is "VHF: packet (AX.25) and VARA FM" with a Modem
  column (VARA FM / VHF packet); Recent connections show a VARA FM chip;
  Forwarded Messages have 📡 VARA FM (counted as RF). The patch re-reads
  60 days once.
- p5 is cumulative (p1-p4 and this).

### Fixed (patch 1.6.1-p4, 2026-11-29, reported by K1AJD)
- Packet monitor: NET/ROM frames (PID CF) showed as garbage (binary
  callsigns as replacement characters). They are now decoded: NODES
  broadcasts as "NODES from ALIAS: MNEMONIC:CALL via NEIGHBOUR qNNN, …",
  NET/ROM I frames with their L3/L4 header (origin > destination, TTL,
  CONN REQ / ACK, DISC, INFO with sequence numbers and text, INFO ACK,
  CHOKE / NAK / MORE), INP3 routing noted; the Type column says
  "UI NODES" / "I NET/ROM". Other binary bytes show as dots, and mostly
  binary frames are labelled "(binary, N bytes)". Text kept to 300
  characters.
- p4 is cumulative (p1-p3 and this).

### Added (patch 1.6.1-p3, 2026-11-29, asked by K1AJD)
- **🔁 Digipeater** through the sound modem (Station > Modems > AGW
  Settings > Transmit; tx 'digi' off / fillin / wide; off by default;
  switching it on needs a second confirmation). agw_listener.py repeats,
  from raw frames only, APRS UI frames heard on the transmit port whose
  next unused hop is WIDE1-1 as the first hop, WIDE2-1/2 (wide), or the
  station's call; the call is inserted as used (traced: ID on every
  repeat). Never: its own frames, frames already through this station,
  third-party packets, TRACE / RELAY / TEMP / WIDE3+ / bogus WIDEn-N
  paths, 8-digi paths, the same packet within 30 s; at most 20 a minute
  (more dropped and counted). Sent with AGW 'K' (raw frame), which _send()
  allows only for the digipeater. Status: digi_sent / digi_dropped /
  digi_last / digi_state ("needs raw frames" with monitor-text modems);
  the Transmit line counts repeats, the monitor shows "UI digi".
- p3 is cumulative (p1, p2 and this).

### Added (patch 1.6.1-p2, 2026-11-29, asked by K1AJD)
- Station > Modems > AGW Settings > Transmit: **Messages, acks,
  auto-replies on the radio**: only to stations heard on RF in the last
  hour (as before) or **to every station** (tx msg_rf 'always'); and
  **RF only**: nothing is sent on APRS-IS while transmit is on (tx
  rf_only): bpq-aprs.php sendmsg skips APRS-IS (refuses a message that
  can't go on RF), the daemon sends no APRS-IS beacon, ack, auto-reply or
  object kill. The Transmit line tags RF only; the service log says so.
- **📡 Beacon on RF now** (Transmit line; modems-api.php beacon_now, admin
  login): the APRS service sends the station beacon on RF once within ~5 s
  (cache/aprs/beacon-now.json, result written back and shown), at most
  once a minute, also when the scheduled RF beacon isn't ticked; counts
  toward the 30-minute RF beacon gap. RF beacons are filed as the
  station's own packet (Station details).
- p2 is cumulative (p1 and these).

### Added (patch 1.6.1-p1, 2026-11-29, asked by K1AJD)
- APRS map: **📇 Station details** for any station, like aprs.fi's station
  page: comment, position in degrees and minutes with a 10-character
  locator and distance / bearing from this station, last position, device
  (from the destination "tocall"; Mic-E noted), last path, positions
  stored, packet rate, objects and items originated, other SSIDs, the 20
  nearest stations, and with AGW how this station's radio heard it (direct
  / via which digipeater; for the station's own callsign, the digipeaters
  repeating its beacon). Opened from map popups, the side panel, a
  📇 <APRS callsign> button, or /bpq-aprs.html#details=CALL.
- bpq-aprs-daemon.py keeps per station: dest, micE, pkts, firstTs and
  rfLog (up to 10 ways heard on RF), and files its own beacon after
  sending it (APRS-IS doesn't echo a station's own packets).

## [1.6.1] - 2026-11-29

Everything from patches 1.6.0-p1 to p19 (listed below, newest first), plus
the items under *Since p19*. Stations on 1.6.0, with or without patches,
update with `sudo bash update.sh` as usual; nothing extra to do. All the new
APRS radio features are off until switched on (Station > Modems).

Highlights:
- APRS: inbox kept until deleted, automatic acks, delivery status,
  auto-reply, map range setting, the indicator bell; Winlink gateways and
  other objects under their own names with their overlay symbols (W);
  Mic-E and compressed positions; the station named by its callsign and
  roles (Station Info), beacon symbol choice.
- Sound modems on AGW (the idea came from N3MEL): stations heard on the
  radio on the APRS map, a live modem panel and packet monitor, settings on
  the Modems page, and optional, rate-limited transmitting (messages, acks,
  auto-reply, beacon). Tested on the air: dashboard on Linux, UZ7HO
  SoundModem on a Windows PC on the LAN.
- VARA HF Terminal: works with rig control inside the VARA port and a
  shared INTERLOCK radio, a Modem menu (VARA HF / Data2G / Mercury), Exit
  and Cancel; attach errors shown.
- Modems page moved under Station (still behind the admin login), remote
  VARA modems get status panels; System Logs message counts; backups
  include the mail store; tools/apply-patch.sh and tools/support-report.sh.

### Since p19 (source only)
- APRS map (asked by N3MEL): 🛤 Tracks are off by default (the browser
  remembers the choice; turning them on draws only the stations shown); a
  🚫 Hide panel keeps stations off the map and list in this browser:
  callsign patterns with * (CW* hides CWOP weather), weather stations,
  objects and items, digipeaters / iGates; the button counts the hidden.
- Modems (asked by N3MEL): a **public, read-only view**, off by default,
  switched on the admin page (data/modems-public.json): bpq-modems.html +
  modems-public-api.php give visitors the AGW panels' status and packet
  monitors only (no addresses, ports, settings, error texts, window
  pictures, Mercury / Data2G; GET only). The visitors' menu link
  (Station > Modems) shows only while it's on (station-info.php
  modems_public); the sysop keeps the full page.
- Modems (asked by N3MEL): **LinBPQ's own AGW port** (AGWPORT in
  bpq32.cfg) as a second, monitor-only AGW source: a live packet monitor
  of every LinBPQ port, with its own panel and settings
  (data/agw-bpq-settings.json, config 'agw_bpq'); never transmits, not
  put on the APRS map. Manual §10.21–10.22.
- The APRS service's log says *AGW listener … (transmit ON for messages,
  acks, …)* when transmit is on, instead of always *listen only*.
- Version 1.6.1 throughout (installer, pages, docs, PDFs); menu
  NAV_VERSION 2026-11-29-3 (the guide link names the 1.6.1 PDF; the
  visitors' Modems link).

### Fixed (patch 1.6.0-p19, 2026-11-29, K1AJD, first on-air test)
- Modems panel: "Sent by the modem" showed [object Object]: p18's transmit
  settings reused the status key 'tx' of that counter (now 'tx_frames').
  The same clash would have dropped the AGW link whenever the modem sent a
  frame for another program in monitor-text mode.
- APRS map: Mic-E positions (Kenwood / Yaesu radios: the position in the
  destination call) and compressed positions (base-91) are now read, with
  speed and course; both are common on RF and were dropped before (only
  DDmm.mmN/DDDmm.mmW was understood). Mic-E altitude and radio-type bytes
  are taken out of the comment. Positions at 0,0 are ignored.

### Added (patch 1.6.0-p18, 2026-11-29, K1AJD)
- **Transmit through the sound modem (optional, off by default).** Station >
  Modems > AGW Settings: also send on RF, choosing messages you send, acks
  to messages heard on RF, auto-reply and the station beacon; modem port
  and path (at most 2 hops, no WIDE3+ / TRACE / RELAY); saving needs the
  admin login and a control-operator confirmation; needs config 'aprs'
  callsign. agw_listener.py sends AGW 'V' (unproto via) frames only from
  its own queue: built by the dashboard, ASCII, under the APRS callsign,
  8 a minute, 3 s apart, 20 queued; never digipeats or relays. Messages /
  acks / auto-replies go on RF only to stations heard on RF in the last
  hour; a message is resent up to 3 times a minute apart until acked; the
  RF beacon at most every 30 min. bpq-aprs.php sends a message on RF only
  when APRS-IS fails and the addressee is heard on RF; RF tags in the
  inbox; Modems panel Transmit line. The beacon thread now starts before
  APRS-IS so the RF beacon goes out without the internet.

### Fixed (patch 1.6.0-p17, 2026-11-29, K1AJD)
- APRS map: symbols with an overlay character (the table byte is a letter
  or digit, e.g. Winlink gateways' W over the red diamond) showed only the
  diamond. The overlay is now drawn on top, as aprs.fi does, on the map,
  the station list and Browse. Browse also drew overlay-table symbols from
  the primary set and at the wrong scale.

### Changed (patch 1.6.0-p16, 2026-11-29, asked by N3MEL)
- Menu: Modems moved from the Admin panel to Station (Modems 🔒). The page
  stays at /admin/modems.html, so the admin login still protects it, its
  API and the AGW settings. The link shows only in a sysop's browser
  (localStorage bpqSysop, set when an /admin/ page opens, as the
  indicator light), so public visitors don't see it. NAV_VERSION
  2026-11-29-1 on every page.

### Changed (patch 1.6.0-p15, 2026-11-29, K1AJD / N3MEL)
- APRS map: the station is no longer called "the BBS". Its marker is
  named by its callsign (or Station Info's name) with its roles beside it
  (Node · BBS · Chat · Winlink, from bpq32.cfg: APPLICATION lines,
  LINMAIL / LINCHAT, CMS=1; config station 'roles' overrides;
  station-info.php 'roles'). "BBS Info" is now "Station Info".
- Beacon: a Symbol choice (BBS /B, packet node /n, Winlink gateway W
  overlay on \a; station-storage.php beacon_symbol, bpq-aprs-daemon.py
  BEACON_SYMBOLS); a beacon never set up starts as the station's own
  position; the object name defaults to the callsign, not "TPRFN BBS";
  the editor warns when Winlink already posts this station's gateway
  (a beacon would add a second marker).

### Fixed (patch 1.6.0-p14, 2026-11-29, asked by N3MEL)
- APRS map: Winlink RMS gateways didn't show. The Winlink system posts
  them as APRS objects, to the nearest mile (spaces for the last digits).
  bpq-aprs-daemon.py read neither: objects and items were filed under the
  station that sent them (one marker for all, jumping around; the known
  object bug), and positions with spaces were dropped. Objects / items
  are now keyed by their own name (sender kept), killed ones are removed,
  ambiguous positions are read as the middle of the area. New 📧 Winlink
  filter (W-overlay 'a' symbol, Winlink / RMS / WL2K in the comment, or
  a WL- name); popups say Winlink gateway and who posted the object.

### Added (patch 1.6.0-p12, settings in p13, 2026-11-29, K1AJD; the idea came from N3MEL)
- **Sound modem on AGW (listen only).** config.php `'agw'` (off by
  default): the APRS service connects to a sound modem's AGWPE port (UZ7HO
  SoundModem, QtSoundModem, Dire Wolf; on this computer or another on the
  LAN, never a public address). scripts/agw_listener.py sends only the
  AGWPE requests that read (R, G, k, m, y and an optional P login), never
  a frame that could transmit or connect. Raw frames are decoded (monitor
  text for modems without them), third-party packets are skipped, and a
  frame heard twice within 30 s counts once.
  - APRS map: stations heard on RF get a green ring and an RF tag, a
    popup line (when, direct or via which digipeater, modem port), a
    📻 RF filter, RF-heard messages are tagged, and the status line names
    the modem. The AGW link starts before APRS-IS, so RF keeps the map
    going without the internet.
  - Admin > Modems: a live panel for the modem (link, AGW version, frames
    heard / APRS / sent, last heard, each port's transmit queue) with a
    packet monitor (last 100 frames, APRS-only, callsign filter, pause).
  - Settings on the Modems page (asked by K1AJD): ⚙ Settings in the
    AGW panel turns it on or off and sets the modem's address, AGW port,
    name and which modem ports to listen to. Test connection asks the
    port for its version and port list (R and G only) so a KISS port or a
    firewall is caught before saving; public addresses are refused.
    Saved in data/agw-settings.json (over config.php 'agw'); the APRS
    service's AGWManager picks a change up within 5 s, no restart.
  - Installation Manual §10.20 (turning on AGW in each modem, Windows
    firewall rule for the LAN only), User Guide §8 and Modems.

### Fixed (patch 1.6.0-p1, 2026-11-27, K1AJD)
- System Logs: a station's Msgs received / Msgs sent stayed 0. They counted
  "Msg " lines, which BPQ's BBS log doesn't write per station. They now
  come from the FBB/B2 exchange: '<CALL FS ...' answers our offers (sent),
  '>CALL FS ...' answers theirs (received); + Y !n An = accepted, the rest
  (- = ...) not counted. scripts/parse-system-logs.py (database) and
  bpq-system-logs.html (file mode). The patch re-parses the last 30 days.

### Added (patch 1.6.0-p11, 2026-11-28, asked by N3MEL)
- **Indicator light** in the menu (bpq-alerts.js, loaded by
  bpq-nav-loader.js): a bell beside the clocks lights up with a count for
  unread personal BBS mail to the station / SYSOP / BBS Mail's extra
  accounts (bpq_messages.is_read, kept in step with IMAP) and for APRS
  inbox messages newer than this browser's aprsInboxSeen. Click: counts and
  links (BBS Mail; /bpq-aprs.html#inbox opens the APRS Inbox). Polls
  alerts-api.php (counts only; `'alerts' => false` turns it off) every
  minute. Shown only in a browser that has opened an admin page
  (localStorage bpqSysop), never to public visitors. NAV_VERSION
  2026-11-28-1. User Guide §2.
- p11 is cumulative (p1–p10).

### Added (patch 1.6.0-p10, 2026-11-28, asked by N3MEL)
- VARA HF Terminal: **⟵ Exit** next to Connect / Disconnect leaves the
  terminal (ends a session first: D, release, scan restore, then leaves);
  the sign-in screen has **✕ Cancel**. Both go back to the dashboard page
  you came from, else RF Connections. The sign-in screen covers the menu,
  so the browser's back arrow was the only way out.
- p10 is cumulative (p1–p9).

### Added (patch 1.6.0-p9, 2026-11-28, asked by N3MEL)
- Modems page: a VARA-type modem on another computer (N3MEL: VARA HF and
  Data2G on a Windows PC) now gets a status panel like the sound modems:
  LinBPQ's link to it (its TCP connection to the modem's address) and the
  stations LinBPQ heard on its port today (net_mheard, like MH 5 / MH 6),
  instead of only a note that its window can't be shown. Ports with
  DRIVER=VARAHF are recognised as VARA-type (they weren't), and "ID text"
  without "=" is read as the port's name (N3MEL's Data2G port).
- p9 is cumulative (p1–p8, and the backup fix below).

### Fixed (2026-11-28, found answering N3MEL's backup question)
- Nightly backup (scripts/bpq-backup.sh) left out the BBS Mail store
  (/var/mail/bpq-dashboard, Dovecot Maildirs) and the dashboard's logs and
  history (/var/log/bpq-dashboard): both are outside its PATHS. They're now
  always added when present, also with older backup.conf files.

### Added (patch 1.6.0-p8, 2026-11-28, asked by N3MEL)
- VARA HF Terminal **Modem menu**: VARA HF, Data2G and Mercury ports (all
  LinBPQ's VARA driver) listed from bpq32.cfg by bpq-vara-daemon.py
  (ws action `modems`: port, ID, kind, INTERLOCK, own RIGCONTROL, and the
  port whose radio tunes it). `connect` takes `port` (must be one of
  them). A port that borrows another port's radio through its INTERLOCK
  group (N3MEL: Data2G port 6, IC-7300 on VARA port 5) gets `RADIO o
  SCANSTOP` and `RADIO o <freq> <mode>` before `ATT`, and `RADIO o
  SCANSTART 15` after `D`. A port tuned by a top-level RADIO n of its
  interlock group (ARSSYSTEM) keeps the RADIO 2 rewrite. BW is sent only
  to VARA. The page QSYs before opening the session (was after attach).
  Attach/tuning replies are shown in the terminal. User Guide §7.

### Added (2026-11-28, for KE4QCM)
- tools/support-report.sh: one text file for troubleshooting help:
  versions, patches, system check, the failing/warning lines of Install
  Check and Health Check (run from the command line), service states and
  their recent warnings/errors, /var/log/bpq-dashboard tails, web server
  errors, cron jobs, LinBPQ port summary, listening ports. Changes nothing;
  masks passwords/passcodes/keys/tokens (USER=/PASSWORD=/CMSPASS= lines,
  key => value, user:pass@ URLs); config.php is not included. Runs on any
  1.5.x/1.6.x install, so it can be sent on its own.

### Added (patch 1.6.0-p7, 2026-11-28, asked by N3MEL)
- APRS map range is a setting: config aprs.range_km (10–500, default 80)
  sets the daemon's default r/lat/lon/N filter and the map's circle (was a
  hard-coded 50-mile circle with an 80 km filter). A custom aprs.filter's
  r/…/N sets the circle instead. User Guide §8. p7 is cumulative.

### Fixed (patch 1.6.0-p6, 2026-11-28, reported by N3MEL)
- VARA HF Terminal: the radio kept scanning and wasn't retuned on stations
  whose rig control isn't an FLRIG "RADIO 2" block (N3MEL: radio and VARA
  on a Windows PC), yet the page said "set". When set_freq can't rewrite
  RADIO 2 (cfg_rewritten=false) the page now says the radio is tuned when
  the session opens and, once attached, sends BPQ's `RADIO <freq> <mode>`
  (ATTACH already stops scanning; BPQ resumes ~15 s after disconnect). The
  mode is config radio.bpq_mode, else a recognised radio's profile; for an
  unrecognised radio without it, the page says how to set it instead of
  guessing (a wrong mode could take the radio out of its data mode).
- VARA HF Terminal: attach errors from BPQ ("port in use", and now
  "interlocked port is in use") were sent as events the page ignored; it
  only said "BPQ login or VARA attach failed". They're shown now.
- p6 is cumulative (p1–p5 and these).

### Fixed (patch 1.6.0-p5, 2026-11-28, reported by N3MEL)
- APRS map empty since p2 ("No stations", daemon live, messages still
  arriving): p2 appended g/<APRS callsign> to the APRS-IS filter. After it,
  N3MEL's daemon got only messages for his callsign and no position
  packets (stations aged out 12 h later; Install Check showed 2 packets
  since the restart). Removed: APRS-IS already delivers messages for the
  login callsign while it beacons.
- Telnet page appeared to stall after connecting on stations whose telnet
  greeting doesn't end in '>' (N3MEL): bpq-telnet-daemon.py waited the full
  5 s for a '>' before showing anything. It now stops at '>' or once the
  greeting has arrived and the line is quiet for ~1 s.
- p5 is cumulative (p1–p4 and these).

### Fixed (patch 1.6.0-p4, 2026-11-28, K1AJD)
- Menu dropdowns opened underneath the map on the APRS page (and the other
  map pages: RF Connections, Connects, System Logs, NWS): Leaflet's layers
  (z-index 200–700) sat above the menu (50), so a dropdown over the map
  was hidden wherever tiles, circles or markers were. `.leaflet-container
  {z-index:0}` keeps the map's layers inside the map. p4 is cumulative
  (p1, p2, p3 and this).

### Fixed (patch 1.6.0-p3, 2026-11-28, reported by N3MEL)
- VARA HF Terminal: "BPQ login or VARA attach failed" on stations whose
  telnet greeting (CTEXT) is custom and doesn't end in a prompt or list the
  nodes (N3MEL: "Welcome to N3MEL's Telnet Server / Enter ? for list of
  commands"). bpq-vara-daemon.py logged "login state unclear" and gave up.
  Now, if the login wasn't refused (user:/password/invalid/sorry/denied in
  the reply) and the session isn't in the BBS, it's taken as the Node
  (BPQ's node has no prompt). p3 holds only this fix.

### Added (patch 1.6.0-p2, 2026-11-27, requested by N3MEL)
- APRS page **Inbox kept by the APRS service**: messages to the station's
  APRS callsign go to cache/aprs/inbox.json (500 max) and stay until the
  sysop deletes them (Delete / Delete all; bpq-aprs.php ?action=inbox,
  POST inbox_delete with the admin login). It used to be rebuilt in the
  browser from the last 200 messages heard in the area, so messages dropped
  off and couldn't be deleted. Unread = newer than when this browser last
  opened the Inbox. Sent messages are listed with their ack status
  (cache/aprs/sent.json, written by sendmsg).
- **Acks**: bpq-aprs-daemon.py acknowledges every message to the APRS
  callsign that carries a number ({nn}, also reply-ack {nn}AB); resends of
  the same message are stored once. Incoming ack/rej mark the matching
  sent message. (p2 also added g/<callsign> to the login filter; p5 took it
  out again, see below.) Message numbers from the page now start
  from the clock (they were 001 on every page load).
- **Auto-reply** (BBS Info): `[AA] text`, once per sender per 6 h, never to
  another auto-reply or to a station messaged in the last 2 h; settings
  autoreply_enabled / autoreply_text in data/stations/bbs-info.json
  (station-storage.php checks them: ASCII, no | ~ {, 62 characters).
- Docs: User Guide §8 (Inbox, Auto-reply).

### Added
- tools/apply-patch.sh: applies a patch (a few corrected files between
  releases): checks its MD5SUMS and the installed version, backs up what it
  replaces (with an --undo), keeps owners and modes, updates the installed
  MANIFEST.md5 so the next update.sh sees them as the dashboard's own, logs
  to /etc/bpq-dashboard/patches.log, then runs the patch's finishing step.

## [1.6.0] - 2026-11-27

General release. No code changes beyond 1.5.102; the version moves to 1.6
to mark the dashboard ready for any LinBPQ sysop.

### Changed
- README opens with an introduction (why it was created, what it is, what
  each menu offers, installing and updating, written by K1AJD).
- Manual *What's New* entry for 1.6.0; version 1.6.0 throughout (installer,
  pages, docs, PDFs). update.sh compares versions with `sort -V`, so 1.6.0
  is seen as newer than every 1.5.x.

## [1.5.102] - 2026-11-27

### Added (system check for installs and updates, K1AJD)
- `tools/system-check.sh` (sourced by install.sh and update.sh; on its own
  it only reports): identifies the OS from /etc/os-release, also when it is
  built on Debian or Ubuntu (Raspberry Pi OS 32/64-bit via ID=raspbian or
  /etc/rpi-issue, Linux Mint via UBUNTU_CODENAME, LMDE via DEBIAN_CODENAME,
  Pop!_OS and others via ID_LIKE): supported (Debian 12/13, Ubuntu 24.04),
  older (Ubuntu 22.04, until April 2027), newer than tested, interim
  (non-LTS Ubuntu), out of support (Debian 11 / Ubuntu 20.04 and older:
  blocks), not recognised (apt-based: asks), not apt-based (blocks).
- Versions: installed (php, python3, mariadb/mysql incl. MariaDB 11's new
  --version text, nginx/apache2, dovecot) else apt's candidate (php from
  php-fpm's dependency); blocks below PHP 8.0, Python 3.8, MariaDB 10.3 /
  MySQL 8.0; notes Dovecot below 2.3. The OS's own packages are used on
  purpose (security fixes for the release's life); nothing from elsewhere.
- Platform: ARM (VARA needs an x86 PC; ARM builds of Mercury/Data2G),
  32-bit, memory < 900 MB, free disk < 2 GB (blocks < 500 MB).
- Updates: waiting / security (apt-get -s upgrade), unattended-upgrades on
  or off, restart pending. install.sh (step 3, after apt update) offers to
  install waiting updates and to turn on automatic security updates (both
  default yes; 20auto-upgrades).
- install.sh: the check runs right after the welcome, before any question;
  a blocking result stops with the reasons and nothing changed; the
  summary at the end shows what the station runs. update.sh: a *System*
  section (reports; warns on security updates waiting, an OS out of
  support, a pending restart).
- /etc/bpq-dashboard/system.json, shown by Install Check's new first
  section *This Computer*.
- Docs: Manual §3 *Supported systems* (table) and What's New, User Guide
  §24, Maintenance *System check* section, README requirements.
- Tested with stand-in os-release files and package versions for 18
  systems (Debian 11/12/13/testing, Ubuntu 20.04/22.04/24.04/25.10/26.04,
  Raspberry Pi OS 64/32-bit, Mint 21/22, LMDE 6, Pop!_OS, an unknown apt
  system, installed Debian 12 / 13) under `set -u`.

## [1.5.101] - 2026-11-27

### Added (BBS Mail: select and delete several, fonts, K1AJD)
- Message list: a tick-box column (first; added in front of saved column
  layouts) and a select-all box in its header (all shown / none; partly
  ticked shows a dash). A box toggles that message like Ctrl+click; Shift
  + box selects the range. The boxes take no clicks themselves (the cell
  does), so they always show the selection.
- Toolbar **🗑 Delete** for the selection, *Delete (N)* with several,
  greyed out with none.
- Several selected: the message pane shows *N messages selected* with
  *Delete N*, *Mark read*, *Mark unread*, *★ Star*, *Clear selection*.
  Delete follows the existing rules (Trash, or for good from Trash with
  the confirm and the BBS kill).
- ≡ → Settings: *Message font* (fixed-width, Courier New, DejaVu Sans Mono,
  sans-serif, Arial, Verdana, Georgia) and *Message text size* (11–20) with
  a live sample, used for reading and Write; *Page text size* (Small to
  Largest). Kept per browser (localStorage prefs); the old fixed-width
  checkbox setting carries over. CSS variables --msg-font, --msg-size,
  --ui-size.
- Docs: User Guide BBS Mail (selecting, Settings), Manual What's New.

## [1.5.100] - 2026-11-26

### Changed (new menu and logo, K1AJD)
- `_nav.html` rebuilt: the meter logo (logo concept A) and "BPQ Dashboard"
  with the station line under it; the 13 page links grouped into Station
  (RF Connections, Traffic, System Logs, Connects), Mail (Email, Messages),
  On air (Chat, VARA, Telnet, APRS), Radio (Rig, RF Power) and Weather
  (NWS alerts), each a click-to-open menu with a one-line description per
  page; Guide; Admin as an amber two-column panel (8 pages); UTC / local
  clocks and the theme button on the right (local clock hidden below
  1240 px). The current page's group is underlined in its colour.
- Phone and small tablet (≤ 1100 px): ☰ opens the groups as a list, the
  current page's group unfolded, Admin last.
- `bpq-nav-loader.js`: one menu open at a time (click outside / Esc
  closes), active page → its group and Admin highlighted (`modems` added to
  the Admin keys), groups whose pages are all switched off are hidden, the
  station line filled from station-info.php, pages without a tab icon get
  `/favicon.svg`. Menu cache 2026-11-28-1.
- The menu always spans the whole window at the very top, also on pages
  that put their content in a centred column with padding (the admin
  pages, Email, Chat, System Logs, NWS …); there it had only the column's
  width, and on a mid-size window the clocks slid over the groups and
  Guide / the theme button were pushed out of sight (fitNav(), also on
  resize). Checked on all 22 pages at 1366, 1150, 820 and 390 px.
- The menu measures whether it fits instead of trusting fixed widths (the
  browser's zoom, the station line and the admin pages' ⚙ button all change
  it): full; else *compact* (station line and local clock hidden); else the
  ☰ layout (always at 1100 px or less). Re-measured on resize and as the ⚙
  button, station line and fonts arrive. Checked on 18 pages at 12 widths
  from 1920 to 390 px (216 checks): no overlaps, nothing off-screen.
- `favicon.svg` is the meter logo (also `logo.svg`).
- Kept for other code: `.bpq-nav`, `.bpq-nav-clocks` with `#navUtcClock`,
  `#navLocalClock`, `#darkModeToggle` (the settings gear joins it),
  `a.bpq-nav-link-guide`, `#bpqNavHamburger`, `#bpqNavLinks`,
  `#bpqNavAdmin(Btn)`, `.bpq-nav-link[data-page]`.

### Added (TPRFN affiliation, K1AJD)
- config.php `station` → `'network'` ('TPRFN' or ''); station-info.php
  returns it as `network`. The menu shows "K1AJD-4 · affiliated with TPRFN",
  or the node callsign alone.
- install.sh step 1 asks *Is this station affiliated with TPRFN?* (default
  No). update.sh asks once where config.php has no `network` yet (not with
  `--yes` or without a terminal), backs config.php up to the update's
  backup folder and adds the line, checking the result still loads.
- config.php.example documents it. Docs: User Guide §2, Manual What's New
  and the installer questions table.

## [1.5.99] - 2026-11-26

### Added (Admin → Modems: sound modems without a window, K1AJD)
- On ARSSYSTEM QtSoundModem runs as `QtSoundModem64 nogui`: no window, so
  nothing to picture. Each LinBPQ KISS-over-TCP port (`IPADDR` / `TCPPORT`)
  now gets a status panel: the sound-modem program(s) running here
  (QtSoundModem, soundmodem, Dire Wolf, ARDOP; options, user, start time,
  "no window" for nogui; read from /proc, no sudo), the KISS address,
  on air / LinBPQ not connected / modem not running / on another computer
  (TCP states as RF Connections' VHF card), the last station heard and
  every station heard today (net_mheard, UTC; connected in green).
- `admin/modems-api.php` overview: `kiss` list (soundmodem_procs(),
  kiss_modems()); works without the database (no heard list then).
- Docs: User Guide §23 Modems, Manual What's New.

### Documentation and installer review for the Modems page (K1AJD)
- Maintenance: new *Modems page* section (window list as the web server
  sees it, x11 tools, relay socket and log, overlap / minimised / remote
  VARA notes), `bpq-modem-relay.socket` in the health check, the helper in
  the sudo-rules paragraph, Key paths row, contents link.
- System Audit: *Modems page can picture modem windows* where a desktop
  runs (helper and xwininfo / xwd present, or the fix).
- Install Check lists the LinBPQ Status, Node Debug and Modems pages.
- install.sh explains the Modems sudo rules with the others and names the
  Modems page in the closing summary.
- User Guide: Admin menu (§2), Maintenance tiles, address table, Modems
  messages in §27, Modems limits in §28. Manual: installer walkthrough
  (relay socket), manual-install services step, pages table. SECURITY.md:
  the read-only helpers and the relay.

## [1.5.98] - 2026-11-26

### Changed (Admin → Modems relay runs only on request, K1AJD)
- New `bpq-modem-relay.socket`: systemd listens on 127.0.0.1:8769
  (`IPAddressAllow=localhost`) and starts `bpq-modem-relay.service` on the
  first request from Admin → Modems. The service has no [Install] of its
  own any more (`Requires=` the socket, `Restart=on-failure`).
- `scripts/bpq-modem-relay.py` takes the listening socket systemd passes
  (LISTEN_FDS / LISTEN_PID) and exits after 10 minutes with no request
  (it still drops a modem connection 30 s after the last look). Run by
  hand it listens itself as before (`--port`).
- install.sh installs both units and enables the socket. update.sh: the
  unit refresh covers `.socket` files; a 1.5.97 station's always-on relay
  is stopped, its boot link removed, and the socket enabled (undo removes
  the socket again).
- System Audit checks the socket (a stopped relay is normal); Admin →
  Modems' and its API's messages name the socket.
- Docs: User Guide §23 / §25, Manual What's New and services table.

## [1.5.97] - 2026-11-26

### Added (Admin → Modems, K1AJD)
- New admin page `admin/modems.html` (Admin menu and a Maintenance tile):
  each modem's own display without opening the station's desktop over VNC.
  Watch-only: nothing on it can click, type into or change a modem.
- **Modem windows** (VARA HF / FM / SAT, flrig, QtSoundModem, ARDOP,
  Mercury and Data2G desktop programs, fldigi; matched by the start of the
  window title): a picture of the window every 1.5 s while its panel is on
  screen, 1:1 size and Pause. VARA HF's panel says whether LinBPQ's VARA
  port is attached. Minimised windows are reported, not shown.
- **Mercury:** spectrum and waterfall (0–3.1 kHz), S/N, bitrate, TX/RX,
  sync, callsigns, bytes, live; no Connect click needed.
- **Data2G:** waterfall (RX/TX colours), constellation, link, mode, RX/TX
  bytes and speed, dial, PTT and BUSY lamps, bursts heard. Its monitor
  password is typed once in the panel and passed to Data2G only; the
  session token stays in that browser tab. Decoded payload text is not
  passed on.
- Panels only update while on screen and the tab is in front; each shows
  the modem's status (running, LinBPQ attached, session, sound card).

### How it stays watch-only
- `tools/modem-view-helper`, installed root-owned as
  `/usr/local/sbin/bpq-dashboard-modem-view`: `list` (modem windows on the
  running X desktops: TigerVNC, Xvnc, Xorg) and `snap :N 0xID` (one listed
  window, as PNG; xwd → PNG in Python, no ImageMagick). Reads pixels only,
  using the X server's own `-auth` file. Two new lines in
  `www-data-tools.sudoers`.
- `scripts/bpq-modem-relay.py` + `bpq-modem-relay.service` (127.0.0.1:8769,
  standard library only, `IPAddressAllow=localhost`): Mercury's `/websocket`
  and Data2G's `/ws` also take commands, so the browser never connects to
  them. The relay keeps the last waterfall rows (Mercury reduced to 512
  bins, at most 8 rows/s) and status, and serves them to
  `admin/modems-api.php` over HTTP. It sends Mercury nothing and Data2G only
  its `hello`; it connects only while someone is watching and closes 30 s
  after the last request (Mercury logs every monitor client).
- `admin/modems-api.php`: overview, snap (one picture a second per window,
  however many viewers), mercury, data2g, d2g_login / d2g_logout (POST,
  same-site and X-BPQ-Dashboard header checks). Behind the admin login like
  the rest of /admin/; no nginx change.

### Installer and update
- install.sh: installs the helper with the admin pages' sudo rules, and the
  relay service (started); `x11-utils` / `x11-apps` where an X desktop runs.
- update.sh: refreshes the sudo rules (two new lines), installs the helper,
  installs and starts `bpq-modem-relay` once (undo removes it), restarts it
  when the script changes; `x11-utils` / `x11-apps` where a desktop runs.
- System Audit checks `bpq-modem-relay`; Firewall Status and System Audit
  label port 8769.
- Menu cache 2026-11-26-1 (Admin → Modems).

### Docs
- User Guide §23 *LinBPQ Status, Node Debug, Modems and Audio Map* (new
  Modems section), §25 service and helper tables. Manual What's New, §11
  (the helper and its rules), services table, §10.15 / §10.17 / §10.18
  pointers, Quick Reference address, sudo-rules rows. README.

## [1.5.96] - 2026-11-24

### Fixed (Email: messages turning unread again, reported by Glenn N3MEL)
- Read messages could turn unread again "at random", in the classic Email
  page and, through the mail sync, in BBS Mail too. Three causes:
  - each Email tab saved its whole list of read messages, so a second tab
    (or one left open from earlier) wiped out reads made in another; tabs
    now merge the list, and a read in one tab shows in the others;
  - the page ignored the database's read marks for messages already in the
    browser's cache, so mail read on another computer or browser, or in
    BBS Mail, stayed unread there; the database's read mark now counts;
  - filing a message (rules, retries, folder moves) sent that browser's view
    of read/unread to the database, so a browser that had not seen the read
    reset it to unread for everyone; filing can now only mark read, and
    only "Mark unread" clears it (message-db.php).

### Documentation and installer review (K1AJD)
- Fresh install of 1.5.96 tested on a clean system: every admin page, the
  Node Debug, LinBPQ Status, drafts and White Pages APIs, the three root
  helpers and the sudo rules came up behind the admin login.
- install.sh summary: lists BBS Mail as the Email page when the mail store
  was set up, adds the Maintenance page (where every admin tool is), and
  points to Manual §4 Part A Steps 7-10 (there is no "After installing").
- User Guide: new chapter 23 *LinBPQ Status, Node Debug and Audio Map*
  (they were filed under System Audit), later chapters and references
  renumbered; contents no longer says "Known limitations in v1.5.25";
  Maintenance chapter lists the tiles, every section and the Watchdog tab
  of Dashboard Settings (and that connect-watchdog.py reads it); System
  Audit lists the v1.5.93 flrig-stale-port and modem-started-before-USB
  checks; HF Channel Quality per modem; Node Debug's Backup / Job / Root
  login reasons; the RTS PTT note; the forms folder (as the line names it);
  root helpers under "What runs behind the pages"; Admin → Logs (the menu
  name); "Updated November 2026".
- Manual: §11 documents the LinBPQ Status helper (also used by Node
  Debug); pages table adds BBS Mail and Node Debug; Quick Reference adds
  the admin pages, bbs-mail-sync.timer, bpq-backup.timer and the full
  sudo-rules description; the update section explains the *Node debug
  log* check; watchdog "not counted" includes Port Suspended; User Guide
  references follow the new chapter numbers.
- Node Debug: no longer says LinBPQ writes the file "when node debug
  logging is on" (not known); the forms-folder advice: create the folder exactly
  as the line names it (LinBPQ 6.0.26: Standard_Templates, underscore); the
  two trailing numbers are an error code. Maintenance: watchdog text mentions Port
  Suspended and that the attempts can be changed. README: LinBPQ Status,
  Node Debug, per-modem channel quality, White Pages addresses.

### Fixed (BBS Mail, K1AJD)
- Write → To suggestions disappeared after a click: closeMenus() (run on
  every mouse-down outside a menu, including the click into the To field)
  removed every .cm element, the suggestion box (.cm.ac) included, and the
  field kept drawing into a box no longer on the page. Menus now leave
  .cm.ac alone, and the box re-attaches itself if anything removes it.
- admin/bbs-mail.html loads bbs-mail.js?v=1.5.96 (was ?v=1.5.89), so browsers
  fetch the new script instead of a copy cached for a day.

### Added (BBS Mail, K1AJD)
- Write → To: LinBPQ's White Pages after the contacts from the second
  letter of a callsign (message-storage.php?action=wp), marked WP, and a
  note when nothing matches instead of the list vanishing.
- includes/wp-lookup.php: the White Pages reader shared by
  message-storage.php (BBS Mail) and bbs-messages.php (Email Client);
  bbs-messages.php answers action=wp before the BBS telnet lock.

### Added (Email Client, K1AJD)
- Compose → To: suggestions from LinBPQ's White Pages (WP.cfg in
  paths.linbpq; bbs-messages.php?action=wp, callsigns with a home BBS,
  parsed once per change of the file) after the saved contacts, marked WP.
  When nothing matches, a note instead of the list vanishing (it used to
  disappear at the second letter when no saved contact started with it).
- Drafts: Compose saves to the server 3 s after typing stops, on Close / ×
  and on leaving the page (message-storage.php saveDraft / deleteDraft /
  drafts, kept in bpq_msg_settings, at most 50). Save draft, Discard, a
  Drafts list with a count on the top bar; a sent draft is removed; an
  untouched reply isn't kept.

### Added (RF Connections, K1AJD)
- Bands → HF Channel Quality (was VARA Channel Quality): a row per modem.
  Data2G cards (per band): its own delivered rate (median, peak, gauge),
  Effective, average S/N, propagation availability, connections, cut-short
  sessions and the modes it used. Mercury cards: Effective median / peak
  (gauge), availability, connections and connect modes (Mercury logs no
  speed or S/N). Rows appear only for modems the station has. All cards
  smaller, filling the width (3-4 across on a wide screen instead of 2).

### Fixed
- Node Debug: "RigControl Opening  for RTS PTT" explained as LinBPQ's start-up
  note for a network rig (flrig / hamlib), nothing to fix; it said to remove
  RTS PTT from bpq32.cfg, which doesn't stop it (K1AJD).
- RF Connections: the Forwarded messages tab count showed the right number
  for a moment, then 0. A refresh timer copied a retired hidden counter
  (always 0) over it every 3 s, then every 30 s; removed (K1AJD).

### Added (Node Debug: backups and other scheduled jobs, K1AJD)
- A LinBPQ restart caused by a scheduled job now says so: "Backup: <name>"
  (ars-backup, the dashboard's bpq-backup, restic/borg/rsync jobs...) or
  "Job: <name>", with when the job started. The LinBPQ Status helper
  reports, for each systemd stop of LinBPQ in the last 8 days, a one-shot
  service that started in the 30 minutes before and had not finished
  (finished jobs like message-bodies and long-running services ignored).
  These were "Root / script" in 1.5.95.
- Connect Watchdog: "Error - Port Suspended" (our own port held, e.g. just
  after LinBPQ starts) is treated like "Port in use": not counted as the
  partner failing.
- A restart typed in a root shell (no sudo record) now says "Root login",
  with where the session came from (SSH address or console) and when it
  started: the helper adds root's sessions from the login records
  (last -F --time-format iso root). Checked after the watchdog, backups /
  jobs, sudo and cron. Unknown restarts also suggest root's shell history.

## [1.5.95] - 2026-11-23

### Added (Admin → Node Debug, K1AJD)
- admin/node-debug.html + admin/node-debug-api.php (admin login), laid out
  like RF Connections, reading LinBPQ's NodeDebuglog_YYMMDD.log (Today / 3 /
  7 days, UTC):
  - status strip (debug log, starts today, internet, sound cards, Winlink
    reports, needs attention); headline cards: LinBPQ starts, neighbour
    links dropped, internet & Winlink CMS outages, Winlink channel reports
    accepted.
  - Neighbours: sessions, data sent/received (KISS session stats), links
    dropped while running vs during LinBPQ restarts, last drop, day blocks.
  - Needs attention / Problems: known lines explained with what to do
    (MISSING SOUNDCARD, Check CMS Failed, DNS failures, chat link failing,
    AXIP from unknown address, forms dir missing, RTS PTT with no port, TCP
    send retried, deferred offers, L4 retries) and any other error lines.
  - Hourly grid of the worst event per UTC hour; Winlink reports per service
    and channel; modem connects; LinBPQ starts with how long each ran.
  - Live log of today's file, polled every 5 s by byte offset, coloured
    (urgent, look at, LinBPQ shutting down, starting, OK), VARA busy/OK/
    alive and heartbeat lines hidden by default, problems-only filter,
    search, pause.
  - Why LinBPQ restarted: each start on the Starts tab says Connect Watchdog
    (with the partner paused or resumed), By <user> (sudo), Dashboard, Cron
    job, Computer restarted (by whom, or after power loss / a hang), Root /
    script, Crashed (segfault, out of memory, error exit, with systemd's
    automatic restart), LinBPQ closed itself, or Unknown. Sources: the
    Connect Watchdog's log (/var/log/bpq-dashboard/connect-watchdog.log,
    local time converted to UTC) and, through the LinBPQ Status helper,
    systemd's record of the service, kernel crash / OOM lines, sudo, su,
    cron and logind lines. Without the helper: "Probably Watchdog" from
    the 5-minute schedule, else Unknown.
  - Each start opens to the evidence, how long LinBPQ was down, whether it
    shut down normally or abruptly, and the last lines it wrote. Unknown
    ones also list what was checked, likely causes, and copyable commands
    for the system logs around that minute. Crashes and unknown restarts
    are listed under Needs attention; the LinBPQ starts card counts them
    by reason.
  - Finding lines: the Show … in the log buttons (problems, neighbours) and
    Search all days look through every day in the chosen range, not just
    the live view (which holds the end of today's file); a known problem
    is searched with the same pattern that counted it, so the numbers
    match. A start opens the log 5 minutes before it to 90 s after, on any
    day, centred on the start. Back to live log returns to the live tail.
  - Lines in the 30 s before a LinBPQ start (links dropped, "called
    without semaphore") are shutdown noise and counted apart.
- install.sh / update.sh check for NodeDebuglog_YYMMDD.log in LinBPQ's logs
  folder: found (and how many days), not written by this LinBPQ (a note, not a
  warning), found but unreadable by the web user, or not written for 48 h.
- tools/linbpq-status-helper also returns admin_events: sudo / su / cron /
  systemd-logind lines about LinBPQ, a reboot or a root shell (PWD dropped,
  passwords masked; the Connect Watchdog's own cron line left out), and the
  kernel's out-of-memory kills of LinBPQ. LinBPQ Status shows an OOM kill as
  "Killed: the computer ran out of memory". Same sudo rule as before.
- Admin menu entry and Maintenance tile. The Log Viewer's archive code now
  takes any dated log name (%y%m%d) and refuses a date that isn't six digits.

## [1.5.94] - 2026-11-23

### Added (Admin → LinBPQ Status, requested by N3MEL)
- admin/linbpq-status.html + admin/linbpq-status-api.php (admin login):
  LinBPQ running or not, pid, uptime, how it is run (systemd unit, screen
  session, tmux, other; detected from the process's cgroup and parents),
  starts / stops / crashes / automatic restarts over 30 days, core dumps,
  and a live console refreshed every 5 s: the unit's journal, or the screen
  window with scrollback (screen -X hardcopy -h as the session owner, into a
  private temporary folder). Error lines highlighted; errors-only filter;
  pause ("VARA Thread Terminated", printed at every stop, in amber, not
  as an error). Crash records of one event (systemd exit, "failed", kernel
  segfault) merged. Notes for screen (no clean-stop history), a journal not
  kept across boots, and Restart=no.
- tools/linbpq-status-helper → /usr/local/sbin/bpq-dashboard-linbpq-status
  (root, read-only, arguments "" or "console" only; masks password and
  USER= lines). www-data-tools.sudoers: two lines. install.sh and update.sh
  install it where the admin pages' sudo rules are installed. Admin menu,
  Maintenance tile.

## [1.5.93] - 2026-11-23

### Fixed (NTS report: old forwarded messages shown as "Not Yet Forwarded", N3MEL)
- nts-forwarding-report.php only knew a message was forwarded from its
  offer in the BBS log, so messages forwarded before the oldest log still
  kept (N3MEL: 22 of 204, back to June, with 9 days of logs) showed "Not Yet
  Forwarded" although BPQ lists them TF.
- New columns bpq_messages.bbs_status / bbs_status_at (sql/2026-11-23-
  messages-bbs-status.sql): fetch-message-bodies.php records BPQ's status
  letters from every listing (LL every run, LP/LT/LB daily).
- The report uses them when the log has no record: Forwarded (F), Delivered
  (D), Read here (Y), Held (H), Killed (K), with "BPQ status TF — handled
  before the oldest BBS log kept (date)"; a message older than the logs
  with no status recorded yet shows "Older than logs" instead of "Not Yet
  Forwarded". New totals: Delivered / Read here, Older Than Logs.

### Added (System Audit: radio stopped scanning, K1AJD 2026-11-22)
- On ARSSYSTEM the radio's USB devices dropped off and came back on another
  hub port (ttyUSB0 → ttyUSB3); flrig kept the dead port, answered as usual
  but couldn't tune the radio, so LinBPQ's scanning stopped, and Data2G
  lost its sound card, was killed and hung on restart without opening its
  command port.
- System Audit "flrig is still on the radio's old serial port" (crit): the
  serial port in flrig's settings (~/.flrig/*.prefs, the rig in use) is a
  device newer than the flrig process. If the settings can't be read, any
  /dev/serial/by-id device newer than flrig gives a warning. Fix shown:
  flrig Config → Setup → Transceiver → Init.
- Data2G status "noport" (System Audit crit, RF Connections "Command port
  closed"): the process runs but its command port isn't listening. Fix
  shown: sudo systemctl restart data2g; LinBPQ reconnects by itself.
- System Audit "<modem> started before the radio's USB devices last came
  back" (warn) for Data2G, Mercury, QtSoundModem and VARA HF: the process
  is older than the newest USB sound card (/proc/asound/cardN/usbid,
  /dev/snd/pcmCN*) or USB serial port (/dev/serial/by-id). On ARSSYSTEM all
  four (and flrig) kept the dead devices after the 2026-11-22 drop and each
  needed a restart. The finding names the device, when it came back, and
  the restart for that modem.

## [1.5.92] - 2026-11-22

### Fixed (Winlink sessions on VARA and VHF, K1AJD)
- parse-vara-log.py labelled every successful incoming VARA call with no
  BBS line WL2K, and gave it the frequency of the nearest other call within
  30 minutes (any band on a scanning radio). Now a call is WL2K only when
  CMSAccess_YYYYMMDD.log has the caller connecting to CMS within 5 minutes
  (the old rule stays for days with no gateway log), and the frequency is
  the most common transmit frequency in rig-history.jsonl during the call
  (the old guess only without rig history). Non-Winlink calls get their
  band from that frequency.
- --backfill-freq [--days 30] [--dry-run] on parse-vara-log.py corrects
  stored VARA rows (frequency empty or WL2K); BBS-log frequencies are never
  changed.
- parse-vhf-connections.py: rows get the port's frequency (config.php
  vhf.freq_mhz, else the port's WL2KREPORT frequency in bpq32.cfg) and band
  WL2K for incoming calls the gateway log confirms; a re-read updates band
  and frequency (--days 30 once for older rows).
- New scripts/winlink_match.py shared by the VARA, Data2G and VHF parsers.
  config.php vara.rig_history / data2g.rig_history = false where that
  modem's radio isn't the one flrig reads.

## [1.5.91] - 2026-11-22

### Fixed (Data2G Winlink calls had no band or frequency, K1AJD)
- A Winlink user calling the RMS gateway call (KQ4WUH > K1AJD-10) never
  reaches the BBS, so LinBPQ writes no "Incoming Connect ... Freq" line
  and parse-data2g-log.py stored the call with no frequency or band
  ("Unknown"). Incoming calls the gateway log (CMSAccess_YYYYMMDD.log,
  "Connected to CMS", within 2 minutes) confirms now get band WL2K, as
  VARA's Winlink sessions do. Calls without a frequency take the dial
  frequency the radio was on while transmitting during the call, from
  rig-history.jsonl (paths.datalog; flrig, every 3 s while transmitting),
  not a guess from other calls: the Data2G radio scans.
- --backfill-freq fills the WL2K label and frequency on rows already
  stored, never changing a frequency that is there.
- config.php data2g.rig_history = false where Data2G uses a radio flrig
  doesn't read.

## [1.5.90] - 2026-11-22

### Changed (message-bodies: list only new messages, K1AJD)
- fetch-message-bodies.php listed the newest 100 messages (LL 100) every
  5 minutes, and BPQ writes every listed line to the BBS log: about
  29,000 lines a day that buried the forwarding sessions. Normal runs now
  send LL 25 (config messages.list_quick, 10-200) and remember the highest
  message number seen; LL <bulletin_list_recent> is sent only when all of
  them were new or the last run left messages unread. The daily full
  LP/LT/LB is unchanged. State in cache/message-bodies-listing.json.

### Added (Connect Watchdog settings in Dashboard Settings, K1AJD)
- New Watchdog tab in ⚙ Dashboard Settings: failed attempts before a
  pause, pause length (1-168 h), restart sharing (batch_mins), never-pause
  list and BBS messages. Saved to data/settings.json, which overrides
  config.php 'watchdog' once saved; until then the tab shows what the
  watchdog used on its last run and nothing is written. Advice on choosing
  the pause length (longer than the forwarding interval; 2-3 h for hourly).
- connect-watchdog.py reads the override and records all its settings in
  cache/watchdog-state.json.

## [1.5.89] - 2026-11-21

### Fixed (BBS Mail → Write: address suggestions, K1AJD)
- The To field's suggestions matched the typed letters anywhere in a
  contact, including the routing part of its address
  (`.#SEWA.WA.USA.NOAM`), and sorted by use only: typing "N" listed nearly
  every contact and the callsign being typed could be missing from the 8
  shown. Now ranked: callsign starts with it, then a name or nickname word,
  then the address before the @ or the email; two or more letters also
  match inside a callsign or name; the routing part matches only when an
  @, . or # is typed. The callsign is shown in bold in each suggestion.
- Clicking into an empty To box (or after a comma) lists the most used,
  starred and personal contacts.

## [1.5.88] - 2026-11-21

### Changed (System Logs laid out like RF Connections)
- bpq-system-logs.html uses bpq-page.css like Messages, Traffic and
  Connects: header with range, Refresh, Report (PDF) and Dark; a status
  strip (logs, last error, watched stations not heard, heard list, fresh
  NetRom nodes); headline cards for node activity, messages, errors (share
  of events, chips by kind) and internet links (Winlink CMS, mail server);
  "Heard on your ports" as a table with status dots, watched stations
  starred and listed first; activity by hour (connections above, messages
  below) and event mix as CSS bars (Chart.js dropped); an always-open
  Errors card; tabs for Live log, NetRom nodes, Most active and Internet;
  a callsign panel with its log lines and where it was heard.
- Same data code and element ids as before (database API first, the log
  files as fallback); the layout script at the end of the page replaces
  only the drawing functions.

## [1.5.87] - 2026-11-21

### Fixed (Messages page slow to load)
- The page downloaded up to 30 days of LinBPQ's BBS and mail-server logs
  (a busy BBS writes megabytes a day) and waited for the BBS's forwarding
  queue before showing anything; it could take minutes, before and after
  1.5.86. New mail-log-api.php sends only the lines the page reads (offers,
  answers, connects; mail-server logins and refusals), cached per day in
  cache/mail-log/: about 4% of the size on a real log. The page loads 8
  days (30 only when 30 days is chosen), shows as soon as the logs are in,
  and fills in the queue when the BBS answers ("asking the BBS…"). Without
  the endpoint it falls back to reading the files as before.

## [1.5.86] - 2026-11-21

### Changed (Messages, Traffic and Connects laid out like RF Connections)
- The three pages share RF Connections' layout and look (new shared
  stylesheet bpq-page.css): header with range buttons, UTC clock, Refresh
  and Dark; a status strip; four headline cards whose chips open the rows
  behind them; a partner/station table with status dots, plain-words notes
  and day or report blocks; side charts; tabs; and a detail panel from the
  right for any call. Light and dark, phone width. No Tailwind or Chart.js
  on these pages any more.
- **Messages** (bpq-email-monitor.html): each offer (FA/FB/FC) in the BBS
  log is matched with its answer (FS), so "Messages moved" counts only
  messages that really moved; "already had" (duplicates) is counted apart,
  and offers that got no answer flag the partner ("link dropped?"). New:
  the forwarding queue (bpq-fwd-queue.php, FWD QUEUE) as a card, a strip
  pill and a tab; partner status (red: mail waiting and nothing moved for a
  day; amber: waiting over 3 h or unanswered offers); partners saved on RF
  Connections listed even when quiet; mail by hour in/out; busiest senders;
  security events from the mail-server log with "new since you looked";
  Mail clients tab (replaces the SMTP/POP mode button). Windows line
  endings in the logs are handled (they made lines unreadable before).
- **Traffic** (bpq-traffic.html): headline cards for messages, rejects (and
  the share of offers), data and stations; a BBS partners table with one
  block per report and a high-reject flag; messages by report; message mix;
  Rejections and Efficiency tabs; per-station panel by type and report.
  Message totals now include NTS (T) traffic (they counted P and B only).
  Ranges 1 week, 4 weeks, 12 weeks, 1 year. traffic-api.php gains
  `action=history` (per report date and callsign), also returned by
  `action=all`.
- **Connects** (bpq-connect-log.html): loads 90 days of ConnectLog files once
  and finds first-time callers ("New this period", New faces); connects
  compared with the 90-day average; by-path card (click to filter the log);
  busiest hour; regulars with 7-day blocks; a day x UTC-hour grid; Log, Map
  (drawn when its tab opens), Trends and Stations tabs; per-station panel
  with the hours it usually connects.

## [1.5.85] - 2026-11-21

### Added (RF Connections → Station report: every modem)
- The Station report dialog has a **Modem** choice: All modems (default),
  VARA HF, Mercury, Data2G or VHF packet. Until now it covered VARA only.
  With All modems the PDF adds a **By Modem** table (connections, success,
  average S/N, average peak speed, bytes, airtime per modem) and a Modem
  column in the session list. Mercury and VHF sessions record no S/N or
  speed: they show "–", and the averages use the sessions that have them
  (a note says so). The file name carries the modem when one is chosen
  (rf-activity-n4sd-data2g-24h-….pdf). scripts/generate-rf-report.py
  `--modem`; generate-report.php `modem=` (checked against the list).

## [1.5.84] - 2026-11-20

### Fixed (BBS mail store on Dovecot 2.4)
- tools/bbs-mail-setup.sh: Dovecot 2.4 (Debian 13, Ubuntu 25.04 and later)
  refuses 2.3 settings ("passdb { } is missing section name"). The script
  now reads the installed version and writes the 2.4 form there: named
  passdb/userdb with passwd_file_path and auth_username_format,
  auth_allow_cleartext = no, mail_driver/mail_path/mail_inbox_path/
  mailbox_list_layout, ssl_server_cert_file/ssl_server_key_file, listen in
  the 143 listener, result_success = continue for the dashboard's master
  login. 2.3 output unchanged (byte-identical on 2.3.21). A broken 2.3-style
  file from an earlier run is replaced. Stock 30-dict-server.conf (2.4) no
  longer trips the "settings this script didn't write" stop. Tested on
  2.4.1-4: mail-app login on 993, master login on 143, PAM logins refused,
  dovecot-lda into INBOX and Bulletins/<group>, the copier's doveadm
  fetch/search/flags/expunge, the dashboard IMAP client (append, sort,
  move, folders), --status and --remove.
- System Audit BBS mail store security check: accepts 2.4's `listen =` in
  the 143 listener (it would have warned "plain IMAP not kept local").

## [1.5.83] - 2026-11-20

### Fixed
- Forwarding schedule check (fwd-times.php): read partners only inside
  linmail.cfg's BBSForwarding section. On ARSSYSTEM it also listed the
  later sections (HOUSEKEEPING, UIPORT1-6, BBSUSERS) as partners.

## [1.5.82] - 2026-11-20

### Added (to-do #49: TIMES gap checker)
- includes/fwd-times.php: linmail.cfg BBSForwarding partners, ConnectScript
  `TIMES hhmm-hhmm` bands (over midnight too), uncovered spans.
- System Audit `fwd-times`: warn for enabled partners with gaps (with hours
  a day), ok when all timed scripts cover the day, info when linmail.cfg
  isn't readable (no advice to loosen its permissions).
- scripts/fwd-times.php (CLI only): bands and gaps per partner.
- Maintenance → Forwarding schedule gaps.

### Fixed (Mercury / Data2G forwards shown as VARA)
- scripts/parse-vara-log.py: a DRIVER=VARA port whose `ADDR 127.0.0.1 <port>`
  is Mercury's TNC port (config `mercury.tnc_port` / mercury.ini
  `arq_tcp_base_port`) or Data2G's (`data2g.tnc_port` / unit
  `--command-port`) is medium MERCURY / DATA2G (defaults not guessed);
  incoming messages tagged VARA that fall inside a Mercury / Data2G
  session with the partner (rf_connections) and no VARA session get that
  modem. One-off: the next run re-tags 365 days (marker
  cache/.media-modems-1.5.82).
- RF Connections: RF_MEDIUMS (VARA, MERCURY, DATA2G) count as RF;
  📡 Mercury / 📡 Data2G badges; filter options VARA HF / Mercury / Data2G.
  Guide §27 limitation removed.
- Docs: Guide §12 (Via), §22, §27; Manual What's New.

## [1.5.81] - 2026-11-20

### Changed (to-do #47: watchdog batching)
- scripts/connect-watchdog.py: fewer LinBPQ restarts.
  - A resume that's due waits up to `watchdog.batch_mins` (default 90; a
    partner heard from again: 30) for another change to share the restart;
    status `resume_waiting` (tile: ⏸ Resuming with the next restart).
  - When a restart happens (a pause, or a resume that has waited long
    enough), resumes due within `batch_mins` are applied with it, early.
  - No restart while the radio is in use: any open BBS session (any
    station, from the BBS log), or an open Mercury / Data2G call (their
    parsers run on the last 512 KB of the log, only if written in the last
    10 min). The change waits for a later run.
  - `--status` no longer crashes when linmail.cfg is missing, and shows
    "resuming next restart".
  - `batch_mins` 0 = the old behaviour. Tested with a harness (fake
    linmail.cfg / state / BBS log / Mercury log, stop/start commands
    stubbed): wait, batch with early resume, defer for an open session,
    restart after it ends, batch off.
- RF Connections partner tile: *Resuming with the next restart*.
- Docs: Guide §12 watchdog, Manual §10.1 + What's New, config.php.example,
  Maintenance → Connect Watchdog.

## [1.5.80] - 2026-11-20

### Fixed (to-do #48: Mercury auto-detect vs port 8400)
- includes/mercury-status.php: with `mercury.enabled` 'auto', a listener
  on the default 8400 (Data2G's web monitor default, or any other program)
  no longer counts as Mercury unless the port is known (config.php
  `tnc_port` or a readable mercury.ini `arq_tcp_base_port`) or a `mercury`
  process runs. Before, such stations got a Mercury card stuck at "TNC not
  attached" and Mercury findings in System Audit. Same guard Data2G has had
  since 1.5.64 (`tnc_port_known`). Reproduced and tested with a listener on
  8400 (no ini → hidden; ini with 8400 → shown).
- Docs: Manual §10.17, What's New.

## [1.5.79] - 2026-11-20

### Action needed (nginx stations): two lines in your site file
Pages are now sent with `Cache-Control: no-cache` so browsers show a new
version straight after an update (K1AJD's browser kept the 1.5.77 BBS Mail
after updating to 1.5.78). update.sh doesn't edit site files, so add:
- above the first `server {`:
  `map $sent_http_content_type $bpq_page_cache { ~^text/html "no-cache"; default ""; }`
- in each `server {` block, next to the other add_header lines:
  `add_header Cache-Control $bpq_page_cache always;`
- `sudo nginx -t && sudo systemctl reload nginx`
Templates (bpq-dashboard.conf, nginx-bpq-dashboard.conf) and install.sh
have it. System Audit (*page-cache*) warns until it's there. Meanwhile
BBS Mail and the Email Client compare their version with /VERSION and
reload once when the dashboard was updated.

### Added (K1AJD)
- BBS Mail: **Forwarded to** line in the message view (bbs-forwards.php
  `for_bid`, by BID, last 7 days of BBS logs; hidden when none).
- BBS Mail on iPad / phones: toolbar fits (≡ was off-screen on iPad
  portrait; secondary buttons icon-only under 1180 px; on phones NTS
  Report, Forms and Check-In hidden and added to ≡), bigger touch targets,
  touch-and-hold opens the right-click menu, tapping a submenu item opens it.
- Docs: Guide §9 (BBS Mail), §22; Manual What's New (site-file steps).

### Correction
- LinBPQ's logging was never off on ARSSYSTEM: linbpq runs with
  `logdir=<web root>`, so logs are in `<web root>/logs/`.

## [1.5.78] - 2026-11-19

### Added (K1AJD: items 1, 2 and 4 of the BBS Mail ideas list)
- **Tools** in BBS Mail (≡ → Tools), moved from the older Email Client and
  read from the server: Forwarding Activity (bbs-forwards.php), BBSes Seen
  (`message-storage.php?action=bbsSeen`, routes from the "From: CALL@BBS…"
  line, 180 days), Statistics (`mailStats`), Killed on the BBS (`killList`:
  bpq_bbs_kills and kept-after-kill messages).
- **Drafts**: Write saves to the mail store's Drafts (special-use \Drafts,
  created when first needed) every 20 s while it changes, on page hide /
  unload (keepalive) and when the tab closes with ✕; opening a draft
  reopens Write; sent or discarded (Cancel) drafts are expunged. imap-client
  `append()` (LITERAL+, APPENDUID), `lastOk`; row `draft` from
  `X-BBS-Draft-To` / `X-BBS-Draft-Type`; actions msDraftSave / msDraftDelete.
  Drafts list shows recipients like Sent.
- **Plain characters check** before sending: non-ASCII (curly quotes,
  dashes, accents, symbols, emoji, odd spaces) listed with replacements;
  Use plain characters and send / Send as written / Go back.

### Fixed
- BBS Mail menus: a submenu near the right edge opened on top of its own
  item; it now opens to the left. Submenus also open on a tap.
- Statistics shows Winlink senders by address, not "RMS:TONY".
- Docs: Guide §9 (BBS Mail), §25; Manual What's New.

## [1.5.77] - 2026-11-19

### Added (K1AJD: "can we add Winlink polling?")
LinBPQ's BBS polls Winlink itself (user flag *Poll RMS* + *CMS Pass*, on
every RMS forwarding run); the dashboard now handles that mail.
- bbs-mail-sync.py: `RMS:user@domain` / `SMTP:…` / `CALL@winlink.org`
  senders and recipients keep their address (`"user@domain (Winlink)"
  <rms.user.domain@bbs.invalid>`); new headers `X-BBS-From`, `X-BBS-To`,
  `X-BBS-Via: Winlink`. Copies made earlier keep their old From line.
- **Other accounts**: BBS Mail → Settings; `bpq_mail_prefs` `accounts`
  (also `config.php` `bbs_mail.accounts`); mail to them → `INBOX/<CALL>`,
  from them → Sent; saving re-queues messages skipped earlier and makes the
  folders. Actions msAccountsGet / msAccountsSave.
- BBS Mail: Winlink label (Type column, message pane, ✉ before the
  sender); Reply to a Winlink sender goes to `rms:user@domain`; To accepts
  `rms:` / `smtp:` addresses with their case. imap-client returns
  `fromAddr`, `toAddr`, `winlink`.
- Email Client: Winlink tag in the list and reader; `rms:` in To keeps its
  case.
- bbs-messages.php: `rms:user@domain` accepted and sent as `SP rms:…`.
- Maintenance → **Winlink mail** (status from
  `message-storage.php?action=winlinkStatus`, Poll RMS / CMS Pass steps,
  check command).
- connect-watchdog.py: RMS is always excluded.
- Docs: Guide §9 (Email Client, BBS Mail), §12 watchdog, §25; Manual
  What's New, §10.19, watchdog example.

## [1.5.76] - 2026-11-19

### Fixed (Glenn: "Load failed" after a bulletin that did send)
- **No double posts after a dropped connection.** Both mail pages send
  through `bpq-send-once.js`: each message carries a one-time `send_id`;
  after a network error (iPad screen lock / app switch, Wi-Fi drop) the
  page asks `bbs-messages.php` with `check_only` instead of showing an
  error: done → the first answer (`repeat`), pending → wait, unknown → send
  now with the same id; gives up after ~2½ minutes with "couldn't confirm".
  `bbs-messages.php` claims the id atomically **before the BBS lock**
  (`data/sends/<id>.json`: outcome and hash, no text; 7 days), never posts
  an id twice, gives the id back when the send stops before reaching the
  BBS or fails, keeps running if the browser goes (`ignore_user_abort`).
  Sends without an id work as before.
- Email Client: unconfirmed sends are shown as *Not confirmed: check Sent*,
  not *Send failed*; long toasts stay 10 s. BBS Mail: per-tab ids per
  recipient; unconfirmed recipients stay in To.

### Added (K1AJD)
- **install.sh (new STEP 17) and update.sh offer to set up BBS Mail**
  (`tools/bbs-mail-setup.sh`) where `/etc/bpq-dashboard/bbs-mail.php` is
  missing: default No; a No is remembered in
  `/etc/bpq-dashboard/bbs-mail-declined`; never with `--yes` or without a
  terminal (update.sh then prints the command; the install summary lists
  it). Backups became STEP 18.
- System Audit: `data/sends` in the writable-folders check.
- Docs: Guide §9 (*If the connection drops while sending*, BBS Mail Write),
  §25; Manual What's New, §4 Step 5 questions, *Updating*, §10.19;
  Maintenance *BBS mail*.

## [1.5.75] - 2026-11-19

### Changed (K1AJD: "drop the Classic View for rf-connections and the old
email client")
- Where the mail store is set up, **Email always opens BBS Mail**:
  bbs-messages.html switches to /admin/bbs-mail.html every time (hidden up
  to 3 s while it checks msStatus, so no flash); `?classic=1` and the
  `bpq_mail_view` choice are gone; BBS Mail's *Classic view* button and the
  old page's *BBS Mail view* button and Mail store folders are removed;
  `bbs-mail-store.js` retired. Stations without the mail store (or whose
  mail server isn't answering) keep the older Email Client, with a note on
  how to set the mail store up (× hides it 30 days in that browser).
- **Quick Check-In moved into BBS Mail** (toolbar ✅ Check-In, ≡ → Quick
  Check-In…): fills a Write tab (new compose kind `fixed`, no signature).
  Details kept on the station (`bpq_mail_prefs` name `checkin`; actions
  msCheckInGet / msCheckInSave), brought over once from the older
  client's browser copy; band, mode, type and station are remembered too.
- **RF Connections' Classic view retired**: bpq-rf-connections-classic.html
  removed (update.sh deletes it), links and install-check entry dropped.
- Docs: Guide §9, §12 and the page list; Manual What's New; README. Menu cache 2026-11-19-1.

## [1.5.74] - 2026-11-18

### Added (K1AJD)
- BBS Mail → Write: **NTS traffic (ST)** type; the To hint follows the
  type. bbs-messages.php `send` accepts type T (sends ST).
- **Retention policy** for the mail store (Thunderbird-style): bulletin
  default days (Settings), per-folder Properties (default / never / N days),
  always keep starred; Run retention cleanup now. Table `bpq_mail_prefs`
  (sql/2026-11-18-mail-prefs.sql); actions msRetentionGet/Save/Run;
  bbs-mail-sync.py expire() follows it (sentbefore <date>, NOT FLAGGED),
  Trash still 30 days. Never touches the BBS.
- Docs: Guide §9, §25; Manual What's New; Maintenance *BBS mail*. Menu cache 2026-11-18-8.

## [1.5.73] - 2026-11-18

### Added (K1AJD: "message filtering so I can have messages directly in
different folders, ability to mark inbox and bulletins as read")
- BBS Mail → **Message Filters** dialog (list with enable, order, hit
  count, Run Now / Run All on a folder) and filter editor (match all/any;
  From, To, Subject, Body, Type, Bulletin group; contains / doesn't
  contain / is / isn't / begins / ends; move to folder or new Inbox folder,
  mark read, star, stop). Create Filter From Message; Run Filters on Folder.
  Table `bpq_mail_filters` (sql/2026-11-18-mail-filters.sql); actions mf*
  (includes/mail-filters-actions.php). `bbs-mail-sync.py` applies enabled
  "new mail" filters while copying (apply_filters / filter_matches, same
  rules as PHP), sets \Seen / \Flagged with doveadm, counts hits; the
  dry run shows the filter per message.
- Mark read in bulk: msMarkFolderRead `tree` (a folder and its subfolders);
  folder menu Mark All Bulletins Read / Mark … and Its Folders Read;
  ≡ → Mark All Read ▸.
- Docs: Guide §9, §24, §25; Manual What's New; Maintenance *BBS mail*. Menu cache 2026-11-18-7.

## [1.5.72] - 2026-11-18

### Added (K1AJD: "an address book that looks and feels like Thunderbird's")
- BBS Mail → **Address Book** tab: books pane (All, Personal with lists,
  Collected Addresses, Starred), contact cards, details pane (fields, QRZ
  link, lists, recent messages from the mail store), inline editing,
  lists with members, right-click menus, keyboard, drag onto lists,
  import (Email Client's book, senders, vCard/CSV) and export (vCard/CSV).
  New table `bpq_contacts` (sql/2026-11-18-contacts.sql) and actions ab*
  in message-storage.php (includes/contacts-actions.php).
- Write: To suggestions (contacts, lists, Email Client addresses), several
  recipients and lists (one BBS message each, max 25; bulletins one
  address); recipients you write to land in Collected Addresses (abUsed).
- Names next to callsigns; sender menu (add/edit contact, write, search,
  copy); Print; Save As Text; Settings (check interval, desktop
  notifications, font, names, signature via saveSignature); unread count in
  the tab title.

### Notes
- update.sh adds `bpq_contacts`. Menu cache 2026-11-18-6. Docs: Guide §9, §25, §28; Manual What's New.

## [1.5.71] - 2026-11-18

### Added (K1AJD: "mimic a Thunderbird email page as much as possible")
- **BBS Mail**, admin/bbs-mail.html + admin/bbs-mail.js: Thunderbird
  Classic layout over the mail store — folder tree (unread counts, fold,
  right-click: new/rename/delete folder, mark folder read, empty trash),
  message list (★, ●, Subject, Correspondents, Date, Size, Type, BBS #;
  sort by click, resize, show/hide via right-click, infinite scroll),
  message pane (Reply, Forward, ★, Delete, ⋯), tabs (folder, messages,
  Write), Quick Filter (Unread, Starred, Sender/Recipients/Subject/Body),
  search across folders, right-click menus with Mark / Move To / Copy To,
  drag and drop onto folders (Ctrl = copy), Thunderbird shortcuts, status
  bar, light/dark. Write/Reply/Forward send via bbs-messages.php (send),
  with the Email Client's address book and signature.
- message-storage.php mail store actions: msList sort/dir/fields/flagged,
  msSearchAll, msFlag, msCopy, msMarkFolderRead (imap-client query(),
  setFlagged, copy, setSeenAll).
- bbs-messages.html opens BBS Mail where the mail store is set up, unless
  this browser chose Classic view (or ?classic=1); it gets a
  "📬 BBS Mail view" button.

### Fixed
- Mail store dates: a weekday name that didn't match the date made PHP
  move it to the next such weekday.

### Notes
- Lives in /admin/ so the existing admin login covers it (no web-server
  change). Menu cache 2026-11-18-5. Docs: Guide §2, §9 (*BBS Mail*), §28,
  §29; Manual What's New; Maintenance *BBS mail in a mail app*.

## [1.5.70] - 2026-11-18

### Added (asked for by K1AJD)
- Email Client → 📬 Mail store: **Trash kills on the BBS.** Messages that
  leave the mail store's Trash are killed on the BBS: *Empty Trash*
  (right-click Trash or ⋯), *Delete for good + kill on BBS*, emptying Trash
  in a mail app, and Trash's 30-day clean-up. New table `bpq_bbs_kills`
  (sql/2026-11-18-bbs-kill-queue.sql), filled by
  includes/mail-store-actions.php and scripts/bbs-mail-sync.py, worked
  through by scripts/fetch-message-bodies.php (step 5: R <n>, From/Title
  check, K <n>; killed / gone / other / error after 3 tries; honours
  features.bbs_write). An empty message list from Dovecot is never taken
  as "everything deleted".
- **Your own folders** in the mail store: right-click Inbox (or ⋯) → New
  folder in Inbox; New folder inside / Rename / Delete on your folders
  (deleting moves its messages to Trash). **Move to…** in the selection bar
  and the reader. Folder tree with 📁.
- System Audit: *Trash → BBS kills* (waiting > 30 min, or failed).
- Menu cache version 2026-11-18-4 (guide PDF link).
- `bbs-mail-sync.py --status` shows messages removed from Trash and kills
  waiting.
- Docs: Guide §9, §22, §24, §27; Manual What's New and §10.19; Maintenance
  *BBS mail in a mail app*.

### Updating
- update.sh adds `bpq_bbs_kills`. Nothing else to do.

## [1.5.69] - 2026-11-18

### Added
- Email Client → 📬 Mail store: select several messages (checkboxes,
  Select all, Ctrl-click, Shift-click range) with a bar for Read, Unread
  and 🗑 Trash; in Trash, ✖ Delete for good (confirmed; new action
  `msDelete`, Trash only). Asked for by K1AJD on the first day of use.
- Menu cache version 2026-11-18-3 (guide PDF link).
  The BBS copies are never touched. Guide §9.

## [1.5.68] - 2026-11-18

### Added
- Email Client → **📬 Mail store**: the BBS mail store's folders (Inbox,
  Sent, Bulletins ▸ groups, folders made in a mail app, Trash) in the
  folder pane, read live over IMAP (`bbs-mail-store.js`, new actions
  `ms*` in message-storage.php via `includes/mail-store-actions.php` and
  `includes/imap-client.php`; no PHP imap extension, no web-server change).
  Reply/Forward over the BBS, Unread, Trash, server-side search, paging,
  reader Prev/Next. Hidden until the mail store is set up.
- Read marks shared both ways: `bbs-mail-sync.py` syncs
  `bpq_messages.is_read` ↔ `\Seen` (doveadm), new `bpq_mail_sync` columns
  `msgid`, `seen_synced`, `read_changed_at` (sql/2026-11-18-bbs-mail-sync-read.sql);
  the Email Client polls `action=readChanges` every 2 minutes; *Unread* now
  reaches the database (`action=markUnread`), and reading a message that
  isn't filed marks it read in the database by number. `--no-reads`.
- tools/bbs-mail-setup.sh: the Email Client's own login (Dovecot master
  user `<call>*bpqdash`, 127.0.0.1 only, random password in
  /etc/bpq-dashboard/bbs-mail.php, root:<web group> 640); `--status` shows it.
- Mail store Trash emptied after 30 days.

### Fixed (found installing 1.5.67 on K1AJD's station)
- Setup stopped with "Dovecot already has settings" because of Debian's
  own `20-pop3.conf`.
- Dovecot wouldn't start: an older `protocols = imap pop3` line in
  dovecot.conf (after the conf.d include) won over the drop-in, so POP3
  tried LinBPQ's port 110. Such lines are now commented out (backup in
  /root), and with dovecot-pop3d installed its listeners are set to port 0.
- Mail apps on the LAN hung on iptables stations with a closed INPUT
  policy: the setup now adds an ACCEPT for 993 from the station's own
  network (and saves it); `--remove` takes it out.
- System Audit: notes whether the Email Client has its login, and warns if
  its file is readable by everyone.
- Docs: Guide §9 (*📬 Mail store in this Email Client*, hosts file,
  Thunderbird *Advanced config*), §19, §22, §24, §25, §27; Manual What's New
  and §10.19; Maintenance *BBS mail in a mail app* and Key paths.

- Menu cache version 2026-11-18-2 (guide PDF link).

### Updating
- update.sh adds the new columns. Where the mail store is set up, run
  `sudo bash <web root>/tools/bbs-mail-setup.sh` once afterwards (keeps the
  mail password) to create the Email Client's login and the firewall rule.

## [1.5.67] - 2026-11-18

### Added
- BBS mail in any mail app (optional, first part of a larger plan):
  `tools/bbs-mail-setup.sh` sets up Dovecot as a small IMAP mail store with
  a copy of the BBS mail (INBOX: personal and NTS mail to the callsign or
  SYSOP; Sent: from the callsign; Bulletins/<group>: every bulletin, kept
  90 days). `scripts/bbs-mail-sync.py` (bbs-mail-sync.timer, every 2
  minutes, root) copies new messages from `bpq_messages` with dovecot-lda;
  table `bpq_mail_sync` records what's been copied. Read only: nothing is
  written to the BBS, no SMTP, nothing on port 25.
- Security: IMAPS 993 only (plain 143 on 127.0.0.1), one mail login with
  its own SHA512-CRYPT password typed at the terminal, the computer's own
  accounts turned off in Dovecot, logins from private networks only
  (allow_nets), the Let's Encrypt certificate when there is one (renewals
  reload Dovecot). Options `--dry-run --status --password --domain --remove
  [--purge] --force`. Works where IPv6 is switched off.
- System Audit: *BBS mail store* (running, last copy) and its security
  check. Log Viewer: *BBS mail store copy*. Firewall page labels 993 / 143.
  Maintenance: new section *BBS mail in a mail app*, Key paths row.
- Docs: Guide §9 (*Reading BBS mail in a mail app*), §19, §20, §21, §22,
  §24 timers, §25 settings, §27 limitations; Manual What's New and §10.19;
  config.php.example `bbs_mail`.

### Changed
- Menu cache version 2026-11-18-1 (the guide link in the menu names the
  new PDF).

### Fixed (same day)
- scripts/bbs-mail-sync.py didn't compile on Python 3.11 (Debian 12): an
  f-string reused its own quote marks, which only Python 3.12+ accepts.
  Release check now compiles every script with Python 3.11.

### Updating
- update.sh adds the `bpq_mail_sync` table. Nothing else changes until you
  run `sudo bash <web root>/tools/bbs-mail-setup.sh`.

## [1.5.66] - 2026-11-18

### Changed
- Rig Status → Radio settings is hidden unless flrig reports an FTdx-3000
  (it showed "flrig did not answer" or "FTdx-3000 only" on every other
  station). If it was showing and flrig goes away, it stays and says so.
- New optional `radio.settings_panel` (config.php): `false` hides the card
  and refuses changes even on an FTdx-3000 (rig-control-api.php answers
  `disabled`). Default `'auto'`. Guide §16, Manual What's New and the
  config table, config.php.example. Nothing to do when updating.

## [1.5.65] - 2026-11-18

Release checks before the public release of 1.5.43–1.5.64: a clean install
of the GitHub-style package on Ubuntu 24.04, and real updates from the
public 1.5.42 and 1.5.21 (database applied, data kept, same result as a new
install).

### Fixed
- Data2G card and System Audit row on stations that don't run Data2G:
  Data2G's default TNC port is 8300, VARA's too, so any VARA port in
  bpq32.cfg looked like a Data2G port and the card showed "not running".
  A LinBPQ port now counts only when Data2G's port comes from config.php
  or its own service file (`tnc_port_known`).
- install.sh's last check and health-check.php asked api/config.php, which
  the web-server rule guarding config.php refuses (on purpose: it shows
  server paths). Every new install warned "answered 403". Both now ask
  station-info.php.
- README: features from 1.5.50 to 1.5.64 listed.

## [1.5.64] - 2026-11-18

### Changed
- Bitrates: VARA's tx/rx_max_bps is its peak speed level, Data2G's is
  delivered bytes over its best stats minute; Mercury has none. The page
  mixed them. apiRowToConnection keeps maxBps for VARA only (the VARA
  stats, path scores, band tiers and propagation report use it) and puts
  Data2G's in modemBps. Recent connections and the station modal: "Modem
  rate" (each modem's own, explained on hover) + "Effective" (bytes x 8 /
  seconds connected, every modem). Recent table cells hidden on phones now
  match their hidden headers.
- Modem performance: effective throughput medians (all good sessions;
  message sessions >= 500 B), head-to-head table (same base call + band,
  two or more modems), throughput finding.

### Added
- rf_connections.link_sec (sql/2026-11-18-rf-connections-link-sec.sql,
  in migrations.list): seconds the link was up. parse-data2g-log.py stores
  the "session N s" figure (else end - connect); parse-mercury-log.py end -
  connect. Both: --backfill-link re-reads the log (+ .1) and fills link_sec
  on stored rows where it is NULL. API sessions returns link_sec.
- **After updating, run the two --backfill-link commands once** (Manual
  What's New 1.5.64) so older Mercury / Data2G rows get link_sec.

## [1.5.63] - 2026-11-18

### Added
- RF Connections → "Modem performance" tab (new `rf-modem-report.js`,
  loaded only when the tab opens): per modem (VARA / Mercury / Data2G, VHF
  left out) success, outcomes, S/N, bytes, stations; S/N timeline over
  3-hourly planetary Kp; success by band; daily table with planetary and
  Fredericksburg A, highest Kp, per-modem passed/attempted and median S/N;
  computed findings (best band, unanswered share, Kp >= 4 vs < 3 when there
  are >= 5 disturbed calls). Data: rf-connections-api.php?action=sessions
  (7/14/30 days) and geomag-proxy.php?data=dgd (NOAA DGD, 30 days). Built
  from the K1AJD 15-18 Nov analysis. Guide §12, Manual What's New.

## [1.5.62] - 2026-11-18

### Added
- RF Connections: tab "Packet Live NetRom/Node Map" (after VHF paths), an
  iframe of https://nodes.ukpacketradio.network/maps/packet, src set only
  when the tab is opened; sandboxed (scripts, same-origin, popups, forms; no
  top navigation), no referrer; "Open in a new tab ↗" link and a note
  behind the frame in case the site refuses framing. Guide §12, Manual
  What's New.

## [1.5.61] - 2026-11-18

### Changed
- RF Connections: a successful Data2G call ended by LINK_LOST / LINK_FAILED,
  or a successful Mercury call ended by timeout, with bytes moved, shows an
  amber "⚠ traffic passed, link lost before sign-off" (status and tooltip)
  instead of a green ✓ "nothing heard from the other station (link lost)".
  Still status success. Seen on K7EK 2026-11-18 05:55Z (664 B acked, the
  final 4 B never confirmed). Guide §12 (Mercury and Data2G result lists),
  Manual What's New.

## [1.5.60] - 2026-11-17

### Added
- Rig Status → 🎛️ Radio settings (Yaesu FTdx-3000; new `rig-control-api.php`).
  Reads through flrig's rig.cat_string (SH via rig.get_bws / get_bw, NA, IS,
  RF, PA, RA, GT, NB, NR, RL, BC, BP00/BP01, PR, ML; meters RM3-RM6) and
  sets through rig.cat_priority, then reads back. Changes need the vara-api
  session unlock (BBS password) and are refused while PTT is on, a TX sample
  is in rig-history.jsonl from the last 45 s, or Mercury / Data2G status is
  `session`. Logged to cache/rig-control-log.jsonl (addresses only shown to
  the unlocked sysop) and the web server error log (`[rig-control]`).
  Speech processor and monitor are read-only (PR answer codes ambiguous).
- The FTdx-3000's EX menu doesn't answer reads through flrig 2.0.10 (6 s
  time-outs on K1AJD's station), so the data menu (067-079, 103, 104) is a
  static front-panel checklist on the card.
- Log Viewer: *Radio settings changes*. Maintenance → Rig Status: state and
  change-log checks. Guide §1, §16, §26, §27; Manual What's New, §6 table.
- Nothing to set up; update.sh installs the new file.

## [1.5.59] - 2026-11-17

### Fixed
- Station Map: with `mercury.in_headlines` / `data2g.in_headlines` true
  (K1AJD turned both on 2026-11-17), those rows are in `connections` and
  stats.stations, so they were drawn as VARA lines and lost their own.
  updateMap now builds the VARA set from VARA rows when either is on, and
  draws Mercury / Data2G / VHF from their own lists always (range cut-off).
- FAILURE_REASON_MAP: `busy` → Channel busy (Data2G/Mercury).
- Guide §12 (Station Map), Manual What's New.

## [1.5.58] - 2026-11-16

### Fixed (Audio Map, first run on ARSSYSTEM)
- VARA (Wine) showed no ports and LinBPQ port 3 "nothing listens": VARA
  stops listening once LinBPQ connects, and Wine's sockets belong to
  wineserver. Helper: connected server-side ports (< 32768) count, and
  wineserver's ports are reported (`wine`); the API gives them to the
  user's Wine .exe (VARA FM ↔ LinBPQ ports named "FM" when there are two).
  A LinBPQ port counts as answered when its port is listening or connected.
- Mercury 8400-8402 "not dropped": iptables `multiport dports a:b,c` now
  recognised. Exposure notes grouped per program; `::` listeners also need
  an ip6tables drop (ip6tables -L via the existing sudo rule).
- dmix/dsnoop attachment: shared-memory keys ipc_key..ipc_key+2 belong to
  the device (ARSSYSTEM: 37017/37018 dmix, 27019 dsnoop); `attached` per
  device in the API, ×n for both directions.
- Radio "keyed by VARA HF +1": LinBPQ keying listed first; a program with
  no LinBPQ port only when nothing else keys the radio.
- Mixer blank: php-fpm runs with PrivateDevices=yes, so amixer saw no
  /dev/snd. Helper now runs amixer via `nsenter -t 1 -m` or a one-off
  `systemd-run --pipe --wait`; else the page says "mixer not readable from
  the web server".
- Users' ~/.asoundrc read by the helper (regular file owned by the user, no
  links, <= 64 KB) and merged with /etc/asound.conf.
- Guide §22 *Audio Map*, Manual What's New.

## [1.5.57] - 2026-11-16

### Added
- **Admin → Audio Map** (`admin/audio-map.html`, `admin/audio-map-api.php`):
  how each LinBPQ radio port reaches its radio, read from the running
  system and drawn as one diagram: LinBPQ port (bpq32.cfg VARA-type ADDR /
  KISS IPADDR+TCPPORT, INTERLOCK, BW, PTT; RADIO n via flrig/Hamlib) → the
  modem program listening on it (VARA under Wine, Mercury, Data2G,
  QtSoundModem, Direwolf, SoundModem, ARDOP …; service or desktop login,
  pid, TCP ports, Data2G's TX level) → the ALSA device it goes through
  (/etc/asound.conf plug/asym/dmix/dsnoop, found from the SysV segments the
  process is attached to; ×n programs per dmix/dsnoop) or the card directly
  → sound card (/proc/asound, mixer levels) → radio (keyed by LinBPQ RADIO n
  or by the modem). Notes: modem port on all interfaces without a firewall
  drop, LinBPQ port with no modem / not connected, a card one program has
  to itself. Tables: programs, cards + all mixer controls, ALSA devices,
  LinBPQ radio ports. config.php `audio_map.cards` names the radios.
- `tools/audio-map-helper` → root-owned `/usr/local/sbin/bpq-dashboard-audio-map`:
  read-only (/proc fds, maps, cgroup, net/tcp, sysvipc/shm; `amixer -c N
  scontents`), JSON out, no command lines or secrets, no arguments.
  `www-data-tools.sudoers` gains `... bpq-dashboard-audio-map ""`; update.sh
  (and install.sh with the sudo rules) installs the helper where the rules
  are in place. Without it the page shows cards, asound.conf and LinBPQ
  ports and says what's missing.
- Menu: Admin → Audio Map (NAV_VERSION 2026-11-16-1); Maintenance tool link;
  install-check lists the page.

### Changed
- Data2G rows: `link_mode` is the data bursts' waveform used most (was
  any non-ack burst, so the robust `fsk16r25` control mode won);
  LINK_LOST reads "nothing heard from the other station" (page and card).
- Manual §10.18: ALC guidance (FSK connect calls drive hardest; overdrive
  spoils 16-QAM data), `--ptt-on-delay-ms 300` (K1AJD: callers never heard
  Data2G's answer at the default 100 ms through flrig/CAT), the monitor's
  Settings tab showing the sound card empty.
- Guide §2 menu, §12 Data2G wording, §22 *Audio Map*, §25, §29; Manual
  What's New, install table, URL table, §11 (the helper).

### Station action (update.sh does it)
- Where `/etc/sudoers.d/www-data-tools` is installed, update.sh refreshes it
  (adds the Audio Map rule) and installs the helper. Stations without those
  rules: copy them as in Manual §11 to see the programs on the Audio Map.

## [1.5.56] - 2026-11-15

### Added
- **Data2G HF modem on RF Connections, the same way as Mercury** (K1AJD
  installed Data2G 0.5.1 as LinBPQ port 6, 2026-11-15; Manual §10.18).
  - `includes/data2g-status.php` + `rf-connections-api.php?action=data2g`:
    the **Data2G HF** card in Modems (and on the Classic view) and a
    **Data2G** pill in the status strip. Read from outside, like Mercury's:
    the process (`data2g-host` or `data2g-web`), its TNC sockets, the
    service file's ports (`--command-port`, `--kiss-port`, `--web-port`)
    and Data2G's log (`cache/data2g-state.json`).
  - `scripts/parse-data2g-log.py` (run by parse-vara-log.py every 5
    minutes, no cron line; `--no-data2g` skips it): one rf_connections row
    per call, `modem = 'data2g'`, with frequency/bandwidth from the BBS log
    (Mercury's matching), bytes from Data2G's session line, **S/N** (average
    of the bursts heard) and **bitrate** (best stats/session rate), the
    waveform used most as `link_mode`, `end_reason` client / peer / abort /
    no_answer / busy / refused_<why>. A caller turned away within 2 minutes
    is one row. Data2G logs every CONNECT heard; only one answered or
    refused on the next line is ours. ABORT (no totals) falls back to the
    per-minute stats lines, then to whether data bursts went either way.
  - The page: orange **Data2G** chip and Modem filter choice, plain-words
    status (we hung up, the other station hung up, turned away …), hover
    title, hourly-chart bar and tile, 7-day history footer, partners' Last
    good "· Data2G", Station Map orange dash-dot line and dot. Headline
    numbers stay VARA's unless config.php `data2g.in_headlines` is true.
  - `tools/data2g-monitor.sh`: Data2G's own monitor page on the station
    desktop. Firewalls port 8520 first, builds `data2g-web` from the source
    on the machine (qt6-websockets-dev; Qt 6.4 fix for
    `QWebSocket::errorOccurred`), asks for the page password at the
    terminal (hashed, file made 600), switches data2g.service from
    data2g-host to data2g-web (backup in /root, waits for a session to end,
    adds TZ=UTC), checks LinBPQ re-attaches, desktop launcher. `--password`,
    `--off`, `--port`, `--now`.
  - System Audit: `data2g`, `data2g-local`, `data2g-ui-exposed`,
    `data2g-parser`. Maintenance → *Data2G HF modem* (+ parser command and
    Key paths row). Log Viewer → *Data2G HF*. Firewall page labels 8500,
    8501, 8510, 8520. install-check lists the Mercury and Data2G parsers.
    config.php.example `data2g` section.
- Guide §12 (Data2G card, *Data2G calls on this page*, chart, map, Modem
  menu), §19 Maintenance, §20 Firewall, §21 Log Viewer, §22 System Audit,
  §24, §25, §26, §27; Manual What's New
  and **§10.18 Data2G HF modem beside VARA and Mercury**; README.

### Database
- `sql/2026-11-15-rf-connections-data2g.sql` (update.sh runs it, safe to
  repeat): `modem` ENUM gains `'data2g'`; `link_mode` VARCHAR(12) → (24)
  for Data2G's waveform names (`w48-256l-r5/8`).

### Station (K1AJD, not in this package)
- After installing: `sudo bash /var/www/tprfn/tools/data2g-monitor.sh`
  for the desktop monitor (asks for a page password at the terminal).

## [1.5.55] - 2026-11-15

### Fixed
- **parse-mercury-log.py: a Mercury session ended by LinBPQ was saved as
  failed / no_data with no bytes.** After the host's DISCONNECT and ABORT,
  Mercury logs `[arq] Disconnected (the host was told at its ABORT)` and
  only then `[TMG] disconnect reason=abort tx_bytes=52 rx_bytes=558`. The
  reader closed the call at "Disconnected", so the byte line found no call.
  Now a call is held open after "Disconnected" until the TMG line (or any
  other line) arrives; open at the end of the log, it is read again next
  run. Seen on K7EK's first message over Mercury, 2026-11-15 17:47Z (40 m,
  7116.5 kHz, DATAC16, 558 bytes in). The page words `abort` as "we hung
  up". Re-read: `parse-mercury-log.py --reset`.

## [1.5.54] - 2026-11-15

### Fixed
- **Frequencies were rounded to the whole kHz** (K1AJD: KG9NI's 7.101300
  showed as 7.1010 MHz). `rf_connections.freq_khz` was INT; it is now
  DECIMAL(9,2) (`sql/2026-11-15-rf-connections-freq-decimal.sql`, run by
  update.sh, safe to repeat). parse-vara-log.py, parse-mercury-log.py and
  network-api.php keep tenths (7101.30; incoming "Freq 7102400" → 7102.40);
  the pages read the decimal; the Station report prints it.
  - Rows from before keep their rounded value until re-read: Mercury with
    `parse-mercury-log.py --reset` (quick); VARA with `parse-vara-log.py
    --reset` (re-reads the whole VARA log; optional).
- **Docs:** User Guide §12 (frequencies); Manual What's New.

## [1.5.53] - 2026-11-15

### Added
- **RF Connections → Map: Mercury HF and VHF packet links** (K1AJD). The
  Mercury and VHF rows in the selected range (the same ones Recent
  connections shows) are drawn from home as a teal dashed line (Mercury)
  and an indigo dotted line (VHF), weight by number of calls, faint when
  none connected. Each line's popup: calls (VHF: how many were test
  connects), connected and %, bytes TX/RX (Mercury), bands, last call. A
  station reached only by Mercury or VHF gets a teal / indigo dot with the
  same details; its location is looked up like the VARA stations'. Legend
  "Lines: VARA / Mercury / VHF". VARA dots, lines, popups and Best Paths
  unchanged.
- **Docs:** User Guide §12 (Map); Manual What's New.

## [1.5.52] - 2026-11-15

### Fixed
- **RF Connections → Map now centres on the home station** (K1AJD). The
  map fitted all known station locations, so its centre was the middle of
  them all (far from home with overseas partners). Each station is now
  mirrored through home before fitting (taking the short way round in
  longitude), so the zoom shows them all with 🏠 in the centre; then the
  view is set exactly on home. Re-done when the Map tab opens (a hidden map
  has no size, so a fit made then came out wrong). Max zoom 9.
- **Docs:** User Guide §12 (Map); Manual What's New.

## [1.5.51] - 2026-11-15

### Added
- **VHF packet connections in RF Connections → Recent connections**
  (K1AJD). New `scripts/parse-vhf-connections.py` writes `rf_connections`
  rows with `modem = 'vhf'` for the packet-TNC ports in bpq32.cfg
  (KISS/ASYNC, UZ7HO, AGW, SCS; or config.php `vhf.ports`):
  - the BBS's connects out on a VHF port, from the BBS log (`C 4 CALL`, or
    `ATTACH 4` then `C CALL`): connected / failed (*Failure with* → no answer,
    *Busy from* → busy) and the length;
  - calls into the BBS (`Incoming Connect from X on Port 4`);
  - calls into the node from LinBPQ's `ConnectLog` (`LogAllConnects=1`),
    counted only when the caller was heard on the VHF port from 3 minutes
    before to 8 minutes after. The connect log doesn't give the port and
    labels AXIP links "AX.25" too (at K1AJD: LU4EGV, F1UBL, GB7BED …);
  - the scheduled test connects (`link_probes`), marked *test connect*.
  It re-reads the last 2 days on every run (rows keyed on start + call, so
  updates don't duplicate). `parse-system-logs.py` runs it every 5 minutes:
  **no cron line to add**.
  - The page: an indigo **VHF** chip, a *VHF packet* choice in the Modem
    menu, status *✓ / ✗ no answer / busy* (and *test connect*), no S/N,
    bitrate or bytes (LinBPQ doesn't log them for AX.25). VHF rows count in
    the partner 7-day blocks and the 7-day history; never in the headline
    numbers (also not with `mercury.in_headlines`). Classic view: VARA only.
- **Database:** `sql/2026-11-15-rf-connections-vhf.sql` adds `'vhf'` to
  `rf_connections.modem` (update.sh runs it; safe to repeat).
- **Docs:** User Guide §12 (VHF packet rows), §24 (the parser), §25
  (`vhf.ports`); Manual What's New and §10.14; Maintenance → Watched
  stations (the parser command); Install Check lists the script;
  `config.php.example`.

## [1.5.50] - 2026-11-15

### Added
- **VHF path history** (K1AJD: "develop a propagation connection history"
  for KP2L-10). RF Connections has a new **VHF paths** tab: for each
  watched station, a grid of UTC days × hours showing how often it was
  heard (light / mid / dark green) and the scheduled test connects (✓
  answered, ✗ no answer or busy), with last heard, hours heard, answered
  count and average seconds to connect. 7 / 14 / 30 / 90 days.
  - **Passive:** `parse-system-logs.py` now keeps every hearing from the
    5-minute MHeard poll in a new table `net_heard_history` (90 days,
    `system_logs.history_days`).
  - **Active, optional — transmits:** new **Test connect** column on Admin →
    Maintenance → Watched stations (off, or every 1/2/3/4/6/8/12/24 h; needs a
    port). New `scripts/link-probe.py` logs in to the node (`bbs.user` /
    `bbs.pass`), sends `C <port> <call>`, records connected / failed / busy /
    error and the seconds to answer in `link_probes`, then hangs up at once.
    Slots start 7 min past the hour from 00:00 UTC (every 4 h = 00:07,
    04:07 …), one try per slot. `parse-system-logs.py` starts it in the
    background every 5 minutes: **no cron line to add**. `--list`,
    `--now CALL`, `--due --dry-run`. Settings: `link_probe` (`enabled`,
    `offset_minutes`, `timeout`). Use only with the other sysop's
    agreement (a Winlink gateway opens a CMS session per connect).
  - API: `rf-connections-api.php?action=paths&days=N`.
- **Admin:** Maintenance → Watched stations (Test connect column with the
  last result; `link-probe.py --list` command); System Audit *Test connects
  to CALL running / not running*; Log Viewer *Link Probe*; Install Check
  lists the script.
- **Database:** `net_heard_history` and `link_probes` in
  `data/system-logs-schema.sql` (update.sh applies it; safe to repeat).
- **Docs:** User Guide §12 (VHF paths tab), §14 (Watched stations), §20
  (Maintenance), §24 (`link-probe.py`, history), §25 (`link_probe`,
  `history_days`), §26 (audit message); Manual What's New and §10.14 (*Path
  history and test connects*); `config.php.example`.

### Upgrade notes
- Nothing to do for the history. For test connects, set **Test connect** on
  Admin → Maintenance → Watched stations and Save.

## [1.5.49] - 2026-11-15

### Added
- **`tools/mercury-monitor.sh`: Mercury's own monitor on the station
  desktop** (K1AJD). Mercury 1.9.x can serve its built-in monitor pages
  (`ui_enabled`): `waterfall.html` (watch only: waterfall, S/N, bitrate,
  direction, sync, callsigns, TX/RX) and `mercury.html` (full page, can
  change audio, PTT and TX level). The script: blocks the port from the
  network first (Mercury binds it on all interfaces with no password; rule
  saved), sets `ui_enabled = true`, `ui_port = 8403` (10000 is often
  Webmin), `ui_protocol = ws`, `waterfall_enabled` in `[main]` of
  mercury.ini (backup in /root), restarts Mercury after any session in
  progress (LinBPQ reconnects; checked), checks the page answers on
  127.0.0.1, and puts a **Mercury Monitor** launcher on the desktop of the
  user Mercury runs as. `--port N`, `--no-waterfall`, `--now`, `--off`.
- **System Audit:** *Mercury monitor (port N) kept local / may be reachable
  from the network* when mercury.ini has `ui_enabled = true`. The Firewall
  page labels the port.
- **Docs:** Manual §10.17 (*Mercury's own monitor*) and What's New; User
  Guide §12 (Mercury card note) and §26 (the audit warning); Maintenance →
  Mercury HF (the command); `docs/MERCURY-ROADMAP.md`.

### Upgrade notes
- Nothing changes until you run `sudo bash <web root>/tools/mercury-monitor.sh`.

## [1.5.48] - 2026-11-15

### Changed
- **RF Connections: Modems card horizontal** (K1AJD). It was a narrow
  column beside the forwarding partners; it is now a full-width card under
  them with VARA HF, Mercury HF and VHF packet side by side (they wrap to
  two or one column on narrower screens). The partners table now uses the
  full width.
- **Docs:** User Guide §12 (*Modems*); Manual What's New.

## [1.5.47] - 2026-11-14

### Fixed
- **Forwarding partners: *Last good* ignored Mercury.** It was built from
  VARA sessions only, so a partner forwarded to over Mercury only (K7EK at
  K1AJD since 2026-11-14) would have shown "no contact" and turned amber
  after 24 h. Good Mercury sessions now count, marked "· Mercury" under the
  time. The headline numbers stay VARA's (Option 2).
- **Docs:** User Guide §12 (*Last good*, *Mercury calls on this page*);
  Manual What's New.

## [1.5.46] - 2026-11-14

### Added
- **Mercury HF calls on RF Connections** ("Option 2", K1AJD). For stations
  running Mercury beside VARA (Manual §10.17):
  - New `scripts/parse-mercury-log.py` reads `/var/log/mercury/mercury.log`
    (config.php `mercury.log`) and writes one row per call into
    `rf_connections` with `modem = 'mercury'`: incoming calls (connected,
    or not completed), our outgoing calls (connected, or no answer), links
    that carried nothing, and calls cut off by a LinBPQ or Mercury restart.
    It keeps the bytes each way, the link mode (DATAC16 …) and how the link
    ended (`peer_ack`, `rx_disconnect`, `timeout`). Frequency and bandwidth
    come from the BBS log (*Incoming Connect … Freq*, or the RADIO line
    before an outgoing call). Incremental, follows the rotation to
    `mercury.log.1`; the first run reads `.1` and the log.
  - `parse-vara-log.py` starts it after itself every 5 minutes when
    Mercury's log is there (`--no-mercury` to skip), so **no new cron
    line**. Its summary line is in `parse-vara-log.log`.
  - The page shows them in **Recent connections** (new **Modem** column, a
    Modem filter, results in plain words), the partners' **7-day blocks**,
    the **7-day history** (Modem column) and the **hourly chart** (a teal
    Mercury bar and a "Mercury good / calls" tile).
  - The **headline numbers** (success rate, failure chips, average S/N,
    stations), Best band, channel quality, the propagation report and the
    Station report stay **VARA only**. `config.php` `mercury.in_headlines =
    true` counts Mercury there too (the API's `stats` and `heatmap` follow
    the same switch). The Classic view shows VARA only.
  - `rf-connections-api.php?action=sessions` returns `modem`, `link_mode`
    and `end_reason` (and `?modem=vara|mercury`), and works before the
    migration has run.
- **Database:** `sql/2026-11-14-rf-connections-modem.sql` adds `modem`,
  `link_mode`, `end_reason` and `idx_modem` to `rf_connections` (update.sh
  runs it; safe to repeat).
- **System Audit:** *Mercury calls read into RF Connections* (warns when the
  migration hasn't run or the parser hasn't read the log for 30 min).

### Fixed
- **Recent connections listed the oldest session first** on the database
  path (the API sends newest first and the table reversed it). It now
  sorts newest first, whatever the source.

### Changed
- `parse-vara-log.py --reset` clears only the VARA rows; Mercury rows are
  rebuilt with `parse-mercury-log.py --reset`.
- `generate-rf-report.py` (Station report) reads VARA sessions only.
- **Docs:** User Guide §12 (headline numbers are VARA's; Modem column and
  filter; partner blocks, 7-day history and activity chart include
  Mercury; new *Mercury calls on this page*), §24 (the Mercury parser),
  §25 (`mercury.in_headlines`), §26 (no Mercury rows), §27 (Mercury
  limitation reworded); Manual What's New and §10.17 (*Mercury calls in RF
  Connections*); `docs/MERCURY-ROADMAP.md` step 2 done;
  `config.php.example` (`in_headlines`). Admin: Maintenance → Log parsers
  (Mercury dry run, reset, freshness query by modem) and the Mercury
  section; System Audit check above.

### Upgrade notes
- Nothing to do by hand: update.sh runs the migration, and the next VARA
  parser run (within 5 minutes) reads Mercury's log. To see it at once:
  `sudo -u www-data python3 <web root>/scripts/parse-mercury-log.py`.
- Mercury's log and the BBS log are matched on the same clock: keep Mercury's
  `log_utc = true` on a server running UTC (as at K1AJD).

## [1.5.45] - 2026-11-14

### Fixed
- **Connect Watchdog BBS notices were never sent** (K1AJD's log: *BBS
  message not sent: no BBS prompt after login*, at every pause and resume).
  The watchdog moved on to the BBS only when the node's greeting ended in
  `}`. K1AJD's node greeting (CTEXT) ends with a list of node aliases, so it
  stayed at the node.
  - `send_bbs_message()` now makes the same decisions as
    `includes/bbs-login.php`, which works everywhere: after the greeting it
    sends `bbs.alias`, unless it is already at the BBS prompt. It recognises
    the BBS prompt by "de CALL>", or by a line ending in ">" after
    "Connected to BBS" or the SID.
  - Tested against a fake BBS that mirrors K1AJD's greeting.

### Added
- **`connect-watchdog.py --test-notice`** sends one test BBS message to the
  notice address and changes nothing else. It's on Maintenance → Connect
  Watchdog.

### Changed
- **Docs:**
  - Manual §12 *Forwarding to one partner stopped*: the notice fix,
    `--test-notice`, and that every pause and resume restarts LinBPQ, which
    drops any session in progress. K1AJD's 14 Nov log showed 9 restarts in
    12 h.
  - User Guide §19 and the §26 message row.
- `NAV_VERSION` 2026-11-14-2 (the guide PDF link in the menu changed).

### Upgrade notes
- Nothing to do. After updating, check with
  `sudo python3 <web root>/scripts/connect-watchdog.py --test-notice` and
  look for the message in your BBS.

## [1.5.44] - 2026-11-14

### Changed
- **RF Connections redesigned ("layout A", K1AJD).** The page uses the same
  data code and element ids as before, with the markup rearranged:
  - **Header:** the GitHub link to github.com/bpq-dashboard/bpq-dashboard,
    the title with version and a **Classic view** link, the period, live
    status, last update and a UTC clock, the range buttons, Refresh, Station
    report, and a Dark/Light switch.
  - **Status strip** of pills: VARA HF last good session; Mercury state and
    calls completed/heard; VHF modem state and stations heard; Watchdog
    paused or failing partners; Kp; the last forwarded message. Each pill
    jumps to its details. The geomagnetic storm alert is now a red line
    under the header.
  - **Four headline numbers:**
    - Success rate, with average bitrate;
    - Failed connections, with a bar split by reason and clickable chips
      (Timeout, Busy, Port in use, Incoming, No data, Other) that open the
      Recent connections tab filtered;
    - Average S/N by band;
    - Stations, which opens the sortable station table.
  - **Forwarding partners as table rows**, sorted by what needs attention
    (paused, failed attempts, no contact for a day or more). Each row has:
    - a status dot and a note;
    - last good contact (how long ago and the UTC time) and its band;
    - queued messages, which click through to Forwarded messages filtered
      to that partner;
    - RF sent/received;
    - a **7-day strip**, one block per UTC day: forwarded, mixed, failed or
      no attempt.
  - **Side column, Modems:** a new VARA HF card (active or quiet, last good
    session, last attempt, today's count), plus the Mercury and VHF cards.
  - **Conditions, across the page** under partners and modems (moved from
    the side column at Tony's request to fill the space): K, A, SFI and SSN
    on the left; the six 4-hour best-band slots side by side on the right,
    with the current one outlined, plus "Show best paths on map". It wraps
    to 3 and then 2 slots per row on narrower screens.
  - **Activity by hour:** the hourly connections and messages chart, full
    width.
  - **Tabs:** Recent connections, Forwarded messages (with its count),
    Propagation report (built in the tab when opened; the pop-up is gone;
    Rebuild and Print / PDF), Map, Bands and channel quality (hourly band
    grid, band summary, VARA channel quality), Geomagnetic history (storm
    activity, K and A charts). The last tab used is remembered.
  - **7-day history** opens as a side panel from any callsign (partner
    rows, Recent connections, Stations). It adds a day strip, the queue and
    watchdog state, and shortcuts to the map, the report, messages with
    that station and a QRZ.com lookup. Esc closes it.
  - **Styling:** CSS tokens for light and dark (`[data-theme="dark"]`),
    with the old blocks' gradient and card chrome flattened inside the tabs.
- **New `bpq-rf-connections-classic.html`:** the v1.5.43 page unchanged
  apart from its title and a link to the new layout, kept for comparison.
  It's listed in Install Check.
- **Mercury and VHF data shared with the status strip:**
  `loadMercury()` / `loadModemBadges()` keep their data in
  `window._rfMercury` / `window._rfVhf`.
- **`updateStatGridCols()`** now returns quietly when its grid is absent.
- **Docs:** User Guide §12 rewritten for the new layout; §19/§22/§26/§27
  wording (partner rows); §29 adds the classic page; Manual What's New and
  §10.1 wording. `NAV_VERSION` 2026-11-14-1.

### Upgrade notes
- Nothing to do: `update.sh` installs both pages. On a station whose web
  server rewrites `/bpq-rf-connections.html` to a wrapper (e.g. a
  visitor-logging PHP), the new page is served the same way, and the
  classic page is a plain static file.

## [1.5.43] - 2026-11-13

### Added
- **Mercury HF Status card on RF Connections** (K1AJD). It is for stations
  running the open-source Mercury HF modem (Rhizomatica; VARA-style TNC) as
  a LinBPQ VARA-type port beside VARA, sharing the radio through
  `INTERLOCK`.
  - The card shows:
    - the state: On air / In session / LinBPQ not attached / No audio /
      Modem not running;
    - the version, LinBPQ port and callsign;
    - the current or last session (peer, direction, times, frames, bytes,
      S/N range, how it ended);
    - the S/N of the last decoded frame, the last transmit and the
      listening state;
    - errors in 24 h and recent activity.
  - Checked against K1AJD's first night with K7EK. Added to match it:
    - **Calls (24 h)**: connected / attempts;
    - calls *not completed*, grouped per caller;
    - LinBPQ attached / detached in the activity list;
    - the session's mode, bytes each way and how it ended (from Mercury's
      `[TMG] arq-timing` disconnect line and *link lost* warning), with ⚠
      when nothing came back;
    - frames cut by LinBPQ's scan hops, counted in the *Listening* tooltip.
    - `DECODED FRAME` S/N isn't logged at INFO, so the *Last decode* row only
      shows with verbose logging.
  - It refreshes every minute. It's hidden on stations without Mercury, and
    the stat-card row widens to 6 columns (3 + 3 on mid-size screens) when
    both the VHF and Mercury cards show.
  - `includes/mercury-status.php`, served by
    `rf-connections-api.php?action=mercury` (no database):
    - reads `/proc` for the process, and `/proc/net/tcp` for the TNC port
      listening and LinBPQ attached;
    - reads Mercury's log (`-L`, UTC with `log_utc = true`) incrementally,
      keeping the inode and offset in `cache/mercury-state.json`; on
      rotation to `.1` it finishes the old file first, and the first look
      ever reads the last 4 MB;
    - never connects to Mercury, because LinBPQ holds its one TNC
      connection.
  - `bpq_linbpq_ports()` now also returns each port's driver and, for
    VARA-type ports, the `ADDR` host and port. That is how the card names the
    LinBPQ port.
  - config.php `'mercury' => ['enabled' => 'auto', 'log', 'ini', 'tnc_port']`,
    all optional; the TNC port defaults to `arq_tcp_base_port` in
    `/etc/mercury/mercury.ini`.
- **System Audit:**
  - `mercury`: running, LinBPQ attached, audio.
  - `mercury-exposed` (Security): Mercury listens on every interface with
    no password, so this checks for a DROP/REJECT rule for its TNC port and
    gives the fix line.
- **Firewall page:** Mercury's TNC, data and broadcast ports are labelled
  *keep local*.
- **Log Viewer:** *Mercury HF* (group VARA).
- **Maintenance:**
  - new section *Mercury HF modem*: status and LinBPQ attached, the log
    without LISTEN lines, the firewall rule, checking a shared sound card,
    restart;
  - Key paths row.
- **Installation Manual §10.17** *Mercury HF modem beside VARA*:
  - build 1.9.24 from source on Debian 12;
  - share the radio's sound card between VARA under Wine and Mercury, with
    an ALSA dsnoop/dmix device;
  - Wine's `ALSAInputDevices` / `ALSAOutputDevices` so VARA can choose it;
  - **Scanning**: each hop drops what Mercury is decoding, and LinBPQ holds
    a pending call only six scan intervals, which cancels slow links. Remedy:
    a longer dwell or held frequencies;
  - `ipc_key`s thousands apart: dmix uses key+1 and dsnoop key+2, and close
    keys left VARA keying with no audio, *unable to initialize sum ring
    buffer*;
  - `mercury.ini`: ports 8400–8402, because 8100 is QtSoundModem's and
    10000 Webmin's;
  - the systemd unit, the firewall rule, and the LinBPQ port block.
- `docs/MERCURY-ROADMAP.md`: step 2, Mercury sessions in RF Connections'
  statistics (parser, `modem` column, Timeout like VARA), and a possible
  live status feed from Mercury's WebSocket UI through a local proxy.

### Changed
- User Guide:
  - §12 (Mercury HF Status card);
  - §19, §20, §21, §22;
  - §24 (`mercury.service`), §25 (`mercury` keys), §26 (two messages);
  - §27 (Mercury sessions not yet in the statistics; heading now
    v1.5.43).
- `NAV_VERSION` 2026-11-13-1.
- Two source comments carried the wrong version: `?action=bbslines` is
  v1.5.39, and System Logs' lines API is v1.5.41.

### Upgrade notes
- Nothing to do: `update.sh` applies it. The card appears only where
  Mercury is installed.

## [1.5.42] - 2026-11-12

### Added
- **Nightly station backups for every sysop: optional, recommended**
  (K1AJD). Generalised from ARSSYSTEM's own backup.
  - `scripts/bpq-backup-setup.sh` (run as root, any time) explains that the
    backup is optional, installs restic if needed, asks for the mounted
    backup folder (warns if it's on the system disk), reads the LinBPQ
    folder from config.php and finds the `bpq`/`linbpq` service, makes and
    shows the password once, creates the store
    (`<drive>/restic-<hostname>`), writes `/etc/bpq-dashboard/backup.conf`
    (600), installs and enables `bpq-backup.timer` (nightly ~03:15,
    Persistent) and offers the first run. It never formats a drive.
  - `scripts/bpq-backup.sh` (the nightly run): LinBPQ's folder copied with
    LinBPQ stopped for a few seconds, `mysqldump --all-databases`, the
    dashboard, /etc, /root, /home, /opt, /usr/local/{bin,sbin}, crontabs,
    and lists of packages / enabled units / firewall rules; keeps 30 daily,
    12 weekly, 6 monthly; `restic check` 5% on Sundays; writes
    `/var/lib/bpq-backup/status.json`, so Maintenance → Backups and System
    Audit show it. Log `/var/log/bpq-dashboard/backup.log`.
  - `bpq-backup.service` / `bpq-backup.timer` (only start once
    backup.conf exists).
  - The installer's new last step (STEP 17) offers it with default **No**,
    and the summary repeats the command; `update.sh` ends with a reminder
    while no backup reports; System Audit's Info line gives the command.
- Installation Manual §10.16 rewritten (the tool, preparing a drive with a
  `nofail` fstab line, checking and restoring, your own script), §3 and
  the installer questions table; User Guide §19, §22, §24 (*Nightly
  backup*), §26; Maintenance *Backups* (set-up and run-now commands).
  NAV_VERSION 2026-11-12-4.
- Nothing to do by hand to update. ARSSYSTEM keeps its own `ars-backup`
  (it already reports to the dashboard), so don't run the setup there.

## [1.5.41] - 2026-11-12

### Fixed
- **System Logs took a long time to load** (K1AJD). The cards were already
  database-backed, but the page first downloaded whole daily BBS logs, ten
  in parallel, until it had 100,000 lines for the Live Log Viewer, and only
  then asked the database for the cards. On ARSSYSTEM a day's log is
  40–50 MB, so a batch of ten was hundreds of MB.
  - The database request now starts first and the cards fill in at once.
  - New `system-logs-api.php?action=lines&limit=N` (no database needed):
    the newest N lines (default 100,000), read backwards from the end of
    today's log and earlier days (at most 90), returned oldest-first as
    plain text. The viewer uses it, and falls back to the files if the API
    isn't there. Test: 50,000 lines across two days in 29 ms.
  - A database table for raw log lines was considered and not built: the
    files are the source, a busy hub writes hundreds of thousands of lines a
    day, and the viewer only needs the newest ones.
- User Guide §14 Tips. NAV_VERSION 2026-11-12-3.
- Nothing to do by hand: `sudo bash update.sh --web-root /var/www/tprfn`.

## [1.5.40] - 2026-11-12

### Fixed
- **BPQ's BBS log grew 40–50 MB a day** (K1AJD: 472,444 of 490,545 lines
  on 2026-11-11 were the BBS sending to K1AJD-4). `message-bodies.timer`
  listed Bulletins with `LB` every 5 minutes; BPQ answers `LB` with the
  whole bulletin list (~1,640 lines) and logs every line it sends. Most
  runs now use `LL <n>` (the newest n messages of every type; bulletins
  kept), with a full `LB` once a day and on `--backfill`. New config.php
  `messages.bulletin_list_recent` (default 100) and
  `messages.bulletin_full_list_hours` (24); state in
  `cache/message-bodies-listing.json`. The summary line names the listing
  used. `LB <n>` isn't supported by BPQ (tested on K1AJD: no output).
- NAV_VERSION 2026-11-12-2. Installation Manual *Message text* paragraph, User Guide §24,
  Maintenance *Messages*, config.php.example.
- Nothing to do by hand: `sudo bash update.sh --web-root /var/www/tprfn`.

## [1.5.39] - 2026-11-12

### Fixed
- **RF Connections: 7 / 30 / 90 Days took a long time to fill in** (K1AJD).
  For each day of the period the page downloaded the whole BPQ BBS log
  (`log_YYMMDD_BBS.txt`) and re-read it in the browser. On ARSSYSTEM those
  are 40–50 MB a day, 1.3 GB for 30 days, of which the page uses a few
  hundred KB: RADIO commands, *Incoming Connect … Freq*, channel busy /
  port in use / session attached / *Failure with*, and FA/FB/FF/FC lines.
  New `rf-connections-api.php?action=bbslines&file=log_YYMMDD_BBS.txt`
  returns only those lines, cached in `cache/bbs-lines/` and extended as
  today's log grows (each log is read once; a partly written last line
  waits for the next request). Falls back to filtering on the fly if the
  cache folder isn't writable, and to the raw file if the API fails. Test:
  a 48 MB log → 343 KB, 0.5 s the first time, 7 ms after.
- User Guide §12 (At the top), Maintenance *Key paths*. NAV_VERSION
  2026-11-12-1.
- Nothing to do by hand: `sudo bash update.sh --web-root /var/www/tprfn`.

## [1.5.38] - 2026-11-11

### Changed
- **Connect Watchdog: a paused partner that connects ends its pause**
  (K1AJD). A good session with a paused partner (usually it calls us)
  re-enables it at the next run, within 5 minutes, with a *"forwarding
  resumed early"* BBS message. KK4DIV-1 called in three times on
  2026-11-11 while paused and still waited out its 6 hours.

### Fixed
- **Long good sessions were thrown away:** an attempt was dropped as "never
  ended" 15 minutes after its *start*, so a 15-minute exchange (KK4DIV
  01:15–01:31Z) never reset the failed count. Now measured from its last
  line, and a session that had answered always counts as good.
- **Attempts that never went on the air counted as failures:** `Connecting
  to BBS N4SFL` / `N4SFL Disconnected` in the same second (12:00 and 12:04Z,
  just after the 11:50 resume; KK4DIV 12:04) paused KK4DIV and N4SFL again
  at 12:10Z. A failure now needs a failure message from the modem/node
  (*Failure with*, *Can't connect*, *Timeout*…) or the connect command plus
  20 s without an answer. A real failure after an ELSE that hit a busy port
  still counts.
- **BBS notices never sent** (*"no BBS prompt after login"*): the login now
  works like `scripts/poll-mheard.php` (answers telnet option requests,
  CR LF, waits for the greeting); a failure logs the BBS's last words
  (password masked).
- Replayed on 2026-11-10/11 logs: only N4SFL's real failures (05:35, 05:46Z)
  pause anything.
- Installation Manual §10.1, User Guide §12 / §26, Maintenance *Connect
  Watchdog*. NAV_VERSION 2026-11-11-1.
- Nothing to do by hand: `sudo bash update.sh --web-root /var/www/tprfn`.

## [1.5.37] - 2026-11-10

### Fixed
- **Connect Watchdog counted attempts that weren't the partner's fault**
  (K1AJD, from his 2026-11-10 BBS log; tiles showed KK4DIV-1 and KD4WLE-3
  with 1 failed attempt).
  - `Error - Port in use`: at 23:11Z BPQ tried KD4WLE and KK4DIV while
    N4SD-11's session on the VARA port was ending, so both attempts stopped
    at our own port. Such attempts (and `CHANNEL BUSY`) are no longer
    counted either way.
  - The partner calling us is logged under its full call (`KK4DIV-1`,
    `N4SD-11`, `KD4WLE-3`) while its linmail.cfg block is `KK4DIV`; those
    good sessions were ignored, so they never reset the count. Lines are
    now matched on the base call (one good event per incoming session).
  - Replayed on that day's log: all five partners end at 0 failed; N4SFL's
    real run of `VARA} Failure with N4SFL-1` (06:26–13:17Z) would have
    paused it at 06:37Z, as intended.
- Installation Manual §10.1 (what counts), What's New. NAV_VERSION
  2026-11-10-3.
- Nothing to do by hand: `sudo bash update.sh --web-root /var/www/tprfn`.
  The tiles correct themselves on the watchdog's next run.

## [1.5.36] - 2026-11-10

### Added
- **System Audit: Connect Watchdog checks** (K1AJD). OK running / Info with
  each paused partner and its resume time / Warn if its state is older
  than 30 minutes (not running) / Warn for RF Forwarding Partners with no
  linmail.cfg entry (not watched). Only once the watchdog has run.
- Docs for the v1.5.35 watchdog everywhere it applies: User Guide §22
  (audit), §24 (*Forwarding tools*: watchdog, scheduler, storm monitor,
  the shared lock), §25 (`watchdog` settings), §26 (its BBS messages and
  log lines); Installation Manual §12 *Forwarding to one partner stopped*,
  §10.1 cross-references; Maintenance *Key paths* row and a note in
  *Propagation scheduler & storm monitor* about the lock; Log Viewer
  descriptions.
- `NAV_VERSION` 2026-11-10-2 (Guide PDF link).
- Nothing to do by hand: `sudo bash update.sh --web-root /var/www/tprfn`.

## [1.5.35] - 2026-11-10

### Changed
- **Connect Watchdog rewritten** (K1AJD): pause a hub that doesn't answer.
  `scripts/connect-watchdog.py` now watches RF Connections → RF Forwarding
  Partners (`data/stations/partners.json`; N3MEL-2 → linmail.cfg block
  N3MEL) instead of a list inside the script. After **2 failed forwarding
  attempts in a row** it sets `Enabled = 0` for **6 hours**, then
  `Enabled = 1`; a good session (either direction) resets the count.
  - Failed vs good is read from the BBS log per attempt (from
    "Connecting to BBS", including the ConnectScript's ELSE steps):
    good when the partner answered (SID, FS/FF/FQ/FA/FC, "Connected to").
    Before, any session under 2 minutes counted as a failure, so a quick
    successful exchange could pause a partner.
  - One LinBPQ restart per run for all changes, put off while a
    forwarding session is in progress; `linmail.cfg.watchdog.bak`.
  - Manual `--resume` / `--pause` now restart LinBPQ (before, they wrote
    linmail.cfg while LinBPQ ran, which LinBPQ then overwrote on its next
    stop). New `--dry-run`; `--status` shows each partner's block, Enabled,
    failed count and pause end.
  - BBS messages use config.php `bbs` (they never sent before: a missing
    import was swallowed). Settings in config.php `watchdog`
    (`fail_count`, `pause_hours`, `notify`, `notify_to`, `exclude`;
    config.php.example).
  - A partner you disabled yourself is left alone; one you re-enable by
    hand clears its pause.
  - Cron runs write only to its log (no output every 5 minutes).
- **RF Forwarding Partners tiles** show ⏸ *Paused until HH:MMZ* (red tile)
  and ⚠ *N failed attempts* (`rf-connections-api.php?action=watchdog`,
  from `cache/watchdog-state.json`).
- **`cache/linmail.lock`**: the watchdog, `prop-scheduler.py --apply` and
  `storm-monitor.py` take turns editing linmail.cfg.
- Admin → Maintenance → **Connect Watchdog** section; Install Check's
  suggested cron line updated. Installation Manual §10.1 rewritten; User
  Guide §12 (RF Forwarding Partners), §19, §27.
- `NAV_VERSION` 2026-11-10-1.
- To use it: `sudo bash update.sh --web-root /var/www/tprfn`, then add the
  cron line in §10.1 to root's crontab (it isn't scheduled by the update).

## [1.5.34] - 2026-11-09

### Added
- **Admin → Maintenance → Backups: the station's last backup** (K1AJD).
  The dashboard doesn't make backups; a backup script reports by writing
  `/var/lib/bpq-backup/status.json` (result, finished_at, last_ok_at,
  message, snapshot, tool, drive, keep). The section shows the last good
  backup and its age, a failed run's reason, and the drive's free space:
  green up to date, amber older than 36 h or drive ≥ 90% full, red failed.
  Same check in **System Audit** (Info when nothing reports). New
  `includes/station-config.php` `bpq_backup_status()`,
  `maintenance-api.php?action=backup_status`, optional config.php
  `'backup' => ['status_file', 'max_age_hours']` (config.php.example).
- **Installation Manual §10.16** *Backing up the station*: what to back up
  on a packet station, restic, nofail mounts, testing a restore, and the
  status file format with a bash example. User Guide §19 (Backups) and
  §22 (Backups check).
- `NAV_VERSION` 2026-11-09-3 (Guide PDF link).
- Nothing to do by hand: `sudo bash update.sh --web-root /var/www/tprfn`.

### Docs
- README and Installation Manual §4: the quick-install `wget` line still
  downloaded `v1.5.26.zip`, a tag that was never published (404), then
  `cd bpq-dashboard-1.5.33`. Now `v1.5.33.zip`. The version bump didn't
  touch this line from 1.5.27 on.

## [1.5.33] - 2026-11-09

### Fixed
- **Email Client: "Mark read" didn't clear the red unread badge** (K1AJD,
  Bulletins). Badges count a folder's database-only copies (rows this
  browser never fetched, e.g. past *Max messages per list*), but bulk
  Read only marked messages in the browser's inboxes, and the Bulletins
  view didn't even list the groups' database-only bulletins. Read now marks
  those too (folder cache + server), and the Bulletins view includes them,
  so what the badge counts is what you can see and clear. (User Guide §9
  selecting messages.)
- `NAV_VERSION` 2026-11-09-2 (Guide PDF link).
- Nothing to do by hand: `sudo bash update.sh --web-root /var/www/tprfn`.

## [1.5.32] - 2026-11-09

### Added
- **Email Client: ⚙ Properties menu** (K1AJD) at the right of the top bar:
  every option in one Thunderbird-style menu: Mail (Get Mail, Compose,
  Quick Check-In, PKTNET Forms, NTS Report, auto-fetch interval), View
  (show killed-on-BBS, pop-up / pane), Folders (new, rename / empty the
  open folder, bulletin clean-up, retention), Contacts, Settings (Rules,
  Signature, Muted groups, Killed list — each opens Preferences at its
  section — All Preferences, Statistics), Help (User Guide). Esc or a click
  outside closes it. (User Guide §9 *What you see*.)

### Fixed
- **Email Client: a new message could sort to the bottom of a folder**
  (K1AJD, N3MEL folder). Lists sorted on when the dashboard first saw each
  message, and database rows and the browser's clock didn't agree. Now
  newest first by the message's own date (year inferred), then first
  seen, then number.
- Menu **📖 Guide** could open a removed PDF (404) in browsers that had
  cached the menu: `NAV_VERSION` wasn't bumped in 1.5.29–1.5.31 when the
  Guide link changed. Now `2026-11-09-1` on every page.
- Nothing to do by hand: `sudo bash update.sh --web-root /var/www/tprfn`.

## [1.5.31] - 2026-11-09

### Changed
- **Email Client: messages killed on the BBS are hidden by default**
  (K1AJD). Copies kept in 📌 folders (and local copies BPQ no longer has)
  filled folders with faded "⚠ killed on BBS" rows. New Preferences switch
  *Show messages killed on the BBS* (off by default, kept in this browser);
  the list's count adds "· N killed on BBS hidden", and hidden ones don't
  count toward unread badges. Nothing is deleted. Empty folder still
  empties everything. (`bbs-messages.html`; User Guide §9 📌 section and
  Preferences.)

### Fixed
- Email Client: saved messages without a BPQ status showed "undefined" in
  the row; they show the message type.
- Nothing to do by hand: `sudo bash update.sh --web-root /var/www/tprfn`.

## [1.5.30] - 2026-11-09

### Fixed
- **RF Connections: unanswered calls are Timeout (no prop), not No Data**
  (K1AJD, N3MEL). An outgoing VARA call that ran all its tries ("Connecting
  to … 15/15", ~45 s) and never logged "Connected to" ended 0/0 bytes and
  was filed as No Data. `parse-vara-log.py` now stores it as `no_answer`,
  which the page counts under Timeout (no prop); `no_data` stays for a
  link that came up and carried nothing. `sql/2026-11-09-vara-no-answer.sql`
  moves the existing rows (outgoing, 0/0 bytes, no S/N); safe to repeat.
- VARA's "Disconnected (Timeout)  TX: …" line (a reason in brackets) wasn't
  recognised by the parser or the page, so the session stayed open until
  the next one closed it as superseded. Both now read it.
- User Guide §12 (Failures card) explains Timeout vs No Data. RF report
  label "✗ no answer".
- Nothing to do by hand: `sudo bash update.sh --web-root /var/www/tprfn`.

## [1.5.29] - 2026-11-08

### Added
- **RF Connections → VHF Connections Status: stations heard in the
  reporting period** (K1AJD). Under each sound-modem port: "Heard today:
  N" and every station heard on that port since 00:00Z (or in the last 7 /
  30 / 90 days, with dates), newest first, UTC times, 🔗 for stations BPQ
  marks as connected. Follows the page's Today / 7 / 30 / 90 Days buttons.
  From `net_mheard` (BPQ MHeard + the live MHU poll), which keeps each
  station once at its latest time, so it lists stations, not every contact.
  (`rf-connections-api.php` `action=soundmodem&days=N`,
  `bpq-rf-connections.html`; User Guide §12.)
- Nothing to do by hand: `sudo bash update.sh`.

## [1.5.28] - 2026-11-08

### Changed
- **RF Connections: "VHF Connections Status" card** (K1AJD). The
  sound-modem status moved from a badge in the top-right status box
  (v1.5.23) into its own card beside RF Connections Status: large status
  (On air / LinBPQ not connected / Modem not running), the port's name, the
  newest station heard on it and its watched stations. One block per
  KISS-over-TCP port; the card and the fifth grid column only appear on
  stations that have one. (`bpq-rf-connections.html`; User Guide §12;
  Maintenance → Sound modem and Watched stations wording.)

### Docs
- Installation Manual §10.15 after K1AJD's reboot test: start-up script v3
  (`9>&-` so flrig / VARA don't inherit the lock; exits when its Xtigervnc
  is gone), only the TigerVNC service starts the desktop (no `@reboot
  vncserver` crontab beside it), `ExecStopPost` clean-up, LinBPQ
  `wait-flrig` drop-in (LinBPQ doesn't reconnect to flrig), other
  `snd-usb-audio` lines in `/etc/modprobe.d/` override the card numbers,
  flrig 2.0.10 can garble `sep_serial_port` ("Cannot access NONE…").
- Nothing to do by hand: `sudo bash update.sh`.

## [1.5.27] - 2026-11-08

### Docs
- **Installation Manual §10.15 *VARA HF under Wine (no Windows PC)*** —
  from K1AJD moving VARA HF off its Windows PC: the layout (VARA under Wine
  on 127.0.0.1:8300/8301, flrig the only program on the CAT port, LinBPQ
  keys by `PTT CAT` through flrig, VARA's PTT None, syslog to 127.0.0.1),
  fixed device names, pinned ALSA card numbers next to a packet sound card,
  flrig CAT-only PTT and an always-release PTT test, the 32-bit Wine prefix
  and winetricks components, the full VARA setup zip (its `OCX` folder; the
  *MSCOMM32.OCX not found* error), LinBPQ / config.php changes, a TigerVNC
  desktop service with an autostart watchdog (VARA's process is
  `C:\VARA\VARA.exe` under Wine), the on-air test and the way back.
  §8 requirements and What's New point to it.
- **Maintenance → Rig Status & RF Power Monitor:** VARA + flrig running and
  linked check, and a 2-second flrig PTT test.
- No code changes. Nothing to do by hand.

## [1.5.26] - 2026-11-08

### Added
- **Maintenance → Watched stations** (K1AJD): edit the System Logs watch
  list (callsign, port or any, hours before it's flagged) and the live
  MHeard switch on the page, with each station's last-heard time. Saved by
  `admin/maintenance-api.php` (`watch_get`, `watch_save`; admin login and
  the page's request header, as the other actions) to
  `data/system-logs.json`, written atomically, mode 640; `config.php` is
  never written by the web server (it holds passwords). Once saved there,
  that list replaces `config.php`'s `system_logs.watch`; live MHeard is off
  if either says off. At most 20 stations, 0.5–720 hours.
  (`includes/station-config.php` `bpq_system_logs_saved()`,
  `bpq_live_mheard_on()`, `bpq_watch_source()`.)

### Docs
- User Guide §14, §19 (Maintenance list), §25; Manual What's New and
  §10.14; `config.php.example` note. Nothing to do by hand: a watch list
  already in `config.php` keeps working until the page saves one.

## [1.5.25] - 2026-11-08

### Added
- **Live MHeard on System Logs** (K1AJD). LinBPQ writes `MHSave.txt` only
  when it stops, so the MHeard card showed the list as of the last restart.
  New `scripts/poll-mheard.php` (command line only) logs in to the node like
  the Telnet Client's NetROM list (`bbs.user` / `bbs.pass`, `NODE` when the
  login lands in the BBS), runs `MHU <port>` for every PORT in `bpq32.cfg`
  and prints JSON; `parse-system-logs.py` runs it every 5 minutes and merges
  it with `MHSave.txt` (newest time wins; bytes, status, grid and frequency
  stay from the file; stations heard only live are added). Off switch:
  `config.php` → `'system_logs' => ['live_mheard' => false]`.
- **Watched stations** — listen-only check that a station is still on the
  air: `'system_logs' => ['watch' => [['call' => 'KP2L-10', 'port' => 4,
  'hours' => 6]]]`. System Logs shows each as 👁 heard / ⚠ quiet (above the
  MHeard tabs); a watched station on a sound-modem port also appears under
  that port's badge on RF Connections. Nothing is transmitted.
  (`includes/station-config.php` `bpq_watch_list()` / `bpq_watch_status()`;
  `system-logs-api.php ?action=mheard` and `rf-connections-api.php
  ?action=soundmodem` return `watch`.)

### Removed
- Known limitation "MHeard as of LinBPQ's last restart" (User Guide §27).

### Docs
- User Guide §12 (badge), §14 (MHeard, watch), §24, §25, §27; Manual What's
  New and §10.14; Maintenance → Log parsers (poll test command);
  `config.php.example` (`system_logs`).

### To do by hand
- The watch list is empty by default. To watch a station, add to
  `config.php` (inside the main array), then nothing else is needed:
  `'system_logs' => ['watch' => [['call' => 'KP2L-10', 'port' => 4, 'hours' => 6]]],`

## [1.5.24] - 2026-11-08

### Fixed
- **Forwarded Messages never listed the BBS's Winlink (CMS) traffic.** BPQ
  Mail logs forwards to and from the CMS (partner **RMS**) in Winlink's B2F
  form (`FC EM 7229_K1AJD 277 237 0`, no from / to / type), which the
  parser didn't recognise. They are now stored as personal messages from
  the sender BPQ logs (`B2 From`), with the route in the *To* column:
  `WINLINK@CMS` (internet) or `WINLINK@<gateway>` when the connect script's
  `ELSE` step went through an RF gateway (K1AJD: KP2L-10). Accept status
  comes from the `FS` reply as for other partners.
- A connect script with `ELSE` (first attempt fails, second connects) lost
  track of the session: the failed attempt's "Disconnected" line, logged
  after the second "Connecting", ended the live session, so its messages
  got no route. (`scripts/parse-vara-log.py`; normal BBS forwards are
  unchanged.)

### Added
- Forwarded Messages: **Via → 📮 Winlink (CMS)** lists the RMS partner's
  traffic by either route. (`bpq-rf-connections.html`; User Guide §12;
  Manual What's New, §10.14.)

### Upgrade note
- Earlier Winlink forwards appear after one re-scan:
  `sudo -u www-data python3 <web root>/scripts/parse-vara-log.py --bbs-log-dir <web root>/logs --my-callsign YOURCALL --rescan-messages-days 30`.

## [1.5.23] - 2026-11-08

### Added
- **RF Connections: sound-modem status badge** (K1AJD). For each LinBPQ port
  that is KISS over TCP (`TYPE=ASYNC` with `IPADDR` / `TCPPORT`, e.g.
  QtSoundModem or Direwolf), named from `bpq32.cfg`: On air (LinBPQ
  connected to the modem), LinBPQ not connected (modem listening, no
  connection), or Modem not running (nothing on its KISS port; local modems
  only), plus the newest station in BPQ's MHeard list for that port.
  Refreshed every minute. New `rf-connections-api.php?action=soundmodem`
  (works without the database; reads `/proc/net/tcp`, runs no commands;
  returns names and states only, never the modem's address or port).
  `bpq_linbpq_ports()` also notes each KISS port's address for the server.
  (`bpq-rf-connections.html`; User Guide §12; Manual What's New.)
- Installation Manual §10.13 *VHF/UHF packet with a sound modem
  (QtSoundModem)* and §10.14 *Winlink: an RF gateway as the outage route*
  (from K1AJD's setup, 2026-11-08); Maintenance page section *Sound modem*
  (service, LinBPQ link and PTT checks).
- Nothing to do by hand: `sudo bash update.sh`.

## [1.5.22] - 2026-11-08

### Fixed
- **System Logs MHeard tabs are your own ports.** There were five fixed
  tabs named for one station's ports (Telnet Server, Internet, VARA HF,
  ARDOP, VHF 1200), so a station whose port 4 is VHF packet saw its VHF
  stations under "ARDOP" (K1AJD after adding QtSoundModem as port 4). Tabs
  are now built from the PORT blocks in `<paths.linbpq>/bpq32.cfg`, named
  by their `ID=` lines (commented-out ports ignored; only names leave the
  server, never addresses). Ports above 5 are parsed and shown too
  (`scripts/parse-system-logs.py` stopped at port 5); a port with heard
  stations that isn't in the file shows as "Port N". Grid and frequency
  columns appear where BPQ records them; 6 m, 2 m, 1.25 m and 70 cm get
  band labels. The parser now reads `MHSave.txt` and `RTKnown.txt` from
  LinBPQ's own folder (`paths.linbpq`) when that copy is newer than the one
  in the logs folder, which nothing kept up to date on stations where an old
  copy script had stopped (K1AJD). (`bpq-system-logs.html`, `system-logs-api.php`
  `?action=mheard` now also returns `ports`, `includes/station-config.php`
  `bpq_linbpq_ports()`.)
- **`update.sh` database step** ran the repeat-safe database files as the
  dashboard's own database user. Where that user may only read and write
  data, every update warned that 7 files "didn't apply cleanly" (CREATE /
  ALTER command denied) although the tables were there. update.sh runs
  under sudo, so it now uses MariaDB's root over the local socket when it
  can, else the dashboard user, and reports refused CREATE/ALTER as one
  short note instead of warnings.

### Added
- `config.php` → `'system_logs' => ['port_names' => [4 => 'VHF 1200']]`
  (optional): names for the MHeard tabs where the web server can't read
  `bpq32.cfg`, or to rename one.

### Docs
- User Guide §14 (MHeard), §25 (settings), §27 (limitation removed);
  Manual What's New. Nothing to do by hand: `sudo bash update.sh`.

## [1.5.21] - 2026-11-04

From N3MEL's report after updating to 1.5.20.

### Fixed
- **System Logs: "Maximum call stack size exceeded"** (top right) on large
  logs, seen on iPad/Safari. Lines were appended with `push(...lines)` and
  the VARA bitrate range used `Math.min(...)`; both pass every item as a
  function argument, which overflows the stack on big files. Now plain
  loops. (`bpq-system-logs.html`)

### Added
- **RF Connections: Failures card rows are clickable.** Timeout, Channel
  Busy, No Data, Port in Use and Incoming Failed (or the total) filter
  Recent Connections to those sessions, with the reason in the Status
  column; a chip by the heading clears the filter.
  (`bpq-rf-connections.html`; User Guide §12)
- **Email Client, Quick Check-In: "Send as"** Bulletin (SB, default) or
  Personal (SP), remembered with the address — e.g. SP N3MEL to check in
  with the net manager. (`bbs-messages.html`; User Guide §9)

### Changed
- **Email Client reads message texts up to 10 per BBS login** (new
  `bbs-messages.php?action=read_many&msgs=…`, at most 20) instead of one
  login per message. Each read stops at the BBS prompt seen at login, so
  quoted `>` lines can't end a message early. Anything not returned
  cleanly is read singly. (`bbs-messages.php`, `bbs-messages.html`;
  User Guide §9)
- User Guide: §9 Getting mail and Net check-ins, §12 Cards and Recent
  Connections, §27 heading. Manual: What's New.
- Nothing to do by hand: `sudo bash update.sh` applies it all.

## [1.5.20] - 2026-11-03

### Fixed
- **Maintenance page: "⟳ Check for a new release" and "⟳ Check again"
  (PKTNET forms) answered "Unknown action".** The page added `&refresh=1`
  to the action name and then encoded it, so the server saw one unknown
  action (`version_status&refresh=1`). The first check when the page opens
  was fine. Options now go as their own query parameters; a failed check
  also clears the old "Up to date" note. (`admin/bpq-maintenance.html`)
- **`update.sh`:** the `--dry-run` plan now also lists the systemd units and
  the sudo-rules file it would refresh, with the `diff` command to compare
  them first. Refreshing `/etc/sudoers.d/www-data-tools` no longer adds the
  admin-password rule on a station that never chose it (kept only where it
  is already set up); a helper it newly installs is removed again by
  `--rollback`.
- **`update.sh` keep list:** a station can list files it deliberately runs
  in its own version in `/etc/bpq-dashboard/update-keep.txt` (one path per
  line, wildcards, `#` comments; or `--keep-list FILE`), or keep everything
  changed on the server since the last update with `--keep-local`. Kept
  files are never replaced or removed and are listed in the plan. The list
  can also name `/etc/systemd/system/<unit>` or
  `/etc/sudoers.d/www-data-tools` to keep a hand-tuned unit or rules file.
- `update.sh`: the "web-server template changed" note now appears only when
  the template really changed between the installed and the new release.
- First release installed on the station with `update.sh`.

## [1.5.19] - 2026-11-02

The release the first Linux Mint and Ubuntu installs asked for. Thanks to
Glenn, N3MEL (page choices, home-folder access, logs, Traffic and Connect
messages, the signature line, the PKTNET forms update), Ernie, KG9NI (Install
Check's PHP packages), and Lee, K5DAT (web server and port of your choice,
leaving an existing nginx alone).

### Added — installer
- **Choose your pages** (step 9): Telnet Client, Chat, APRS map, VARA HF
  Terminal, VARA callsign check; Rig Status / RF Power Monitor follow the
  flrig question. Answers go to new `config.php 'pages'`; only the chosen
  pages' helpers are installed and started (step 13), helpers of pages not
  chosen are switched off on a re-run. Chat and VARA defaults follow what
  `bpq32.cfg` / `chatconfig.cfg` show.
- **Web server and port** (step 4, K5DAT): nginx or Apache, port 80 or its
  own port, optionally on 127.0.0.1 only. On a machine that already serves
  other sites, existing sites, the default site and port 80 are left alone
  (no `default_server`, stock site not removed), `/etc/nginx` is backed up to
  `/root/`, a failed `nginx -t` / `apache2ctl configtest` takes the dashboard
  site out again, and a reverse-proxy example is written to
  `/root/bpq-dashboard-reverse-proxy.txt`. Installing Apache or nginx while
  the other holds port 80 no longer fails (`policy-rc.d` during the install).
  Smoke tests and the closing address use the chosen port.
- **VARA log source** (step 1): this server (rsyslog + vara-logger), the
  TPRFN server (new `vara_remote`, `vara-remote.timer`), or not used.
- **Home-folder access check** (step 12): tests the LinBPQ folder and its
  logs as the web user and offers the narrow ACL fix (x on parents, rx on the
  LinBPQ folder, rX + default on logs, r on Traffic reports); bpq32.cfg stays
  closed.
- `/var/log/bpq-dashboard` and `/var/lib/bpq-dashboard` always created;
  `/etc/logrotate.d/bpq-dashboard` installed; Traffic reports already on the
  machine loaded once (`--backfill`).
- **Optional firewall step** (step 16, default No) running the new
  **`tools/setup-firewall.sh`**: questions per port (home network or
  anywhere for SSH, dashboard, BPQ telnet/FBB; BPQ web management home-only),
  VARA syslog senders and AXIP/AXUDP ports found automatically, the current
  SSH session always allowed, every rule shown and confirmed before `ufw
  enable`, adds only missing rules on an active ufw, `--dry-run`, offers
  fail2ban. Summary lists pages left out and how to add them.

### Changed
- **Rig Status / RF Power Monitor are no longer deleted** when flrig is
  skipped: `radio.enabled = false` hides them and rig-history-poller isn't
  installed (adding a radio later no longer needs a reinstall).
- **The menu hides switched-off pages** (`bpq-nav-loader.js` reads
  `pages_off` from `station-info.php`; `bpq_pages()` /
  `bpq_pages_off()` in `includes/station-config.php`). A switched-off page
  opened directly shows a note. `NAV_VERSION` 2026-11-02-1.
- **The dashboard's own logs go to `/var/log/bpq-dashboard/`**
  (`paths.app_logs`; `bpq_app_log()` in PHP, `app_log_dir()` in
  `bpq_db_config.py`), not LinBPQ's logs folder: bpq-telnet, bpq-vara (which
  stopped at start where that folder was read-only, N3MEL), Email Client,
  message-text job, NWS post / auto-post, dashboard.log, prop-scheduler,
  storm-monitor, connect-watchdog, vara-validator. Falls back to the old
  folder when the new one isn't there; the daemons log to the journal only
  rather than stop when no file is writable. Log Viewer shows the older copy
  until the new file has content.
- **vara-validator runs on any station**: unit `User=www-data`, script from
  `$WEB_ROOT/scripts`, settings from `config.php 'vara_validator'` (VARA
  host/port, listen host/port, allow/deny), listens on 127.0.0.1 by default,
  log in `/var/log/bpq-dashboard/`.
- `scripts/fetch-forms.sh`: builds the new copy beside the old one and swaps
  with renames, `FORMS_PREV_DIR` keeps the replaced copy, `.source` records
  the author's commit.

### Added — in-place updates
- **`update.sh`** in every release from now on: `sudo bash update.sh` in the
  unzipped new release updates an existing install (found automatically, or
  `--web-root`) without a reinstall. Keeps config files, `data/`, `cache/`,
  the logs link, `pktnet-forms/`, `img/`, `yapp-files/`, the database
  contents and the web-server site file. Backs up every file it replaces or
  removes to `/root/bpq-dashboard-update-<date>/` with `restore.sh` and a log
  (`--rollback DIR`); copies with owner/mode kept and checks each md5;
  removes files the release dropped; re-applies the installer's path and
  callsign edits (`vara-logger.sh`, unit files); applies
  `sql/migrations.list` (credentials from config.php / db-config.php through
  a temporary option file); refreshes installer-made systemd units and the
  sudo rules where they changed (own units left alone); restarts only helpers
  whose program, module or unit changed; installs `vara-remote` when
  config.php asks for it. `--dry-run`, `--yes`, `--force`. Refuses a
  same/older version without `--force`. Works on 1.5.18 and earlier.
- **`VERSION`** and **`MANIFEST.md5`** in every release
  (`tools/make-manifest.py`); the installed copy lets the next update list
  files edited on the server and files a release removed.
- **`sql/migrations.list`**: the database files, shared by install.sh and
  update.sh (the installer's list moved there).
- Maintenance → *Install check, updates & backups*: installed vs latest
  release (`maintenance-api.php version_status`, GitHub tags, cached 6 h)
  and the update commands.
- Tested: 1.5.18 → 1.5.19 → simulated 1.5.20 (hand edit listed and backed
  up, dropped file removed, added file), both rollbacks (files identical to
  before), database step on MariaDB (repeat-safe; password with `\` and `"`;
  db-config.php precedence).

### Added — pages and admin
- **Email Client signature** (N3MEL): Preferences → Signature (on/off, text
  up to 10 lines, also on replies, `-- ` line); stored on the server
  (`message-storage.php` `signature` / `saveSignature`, `bpq_msg_settings`);
  added when Compose opens, never to Quick Check-In.
- **Maintenance → Change admin password**: `admin/maintenance-api.php`
  checks the current password (`htpasswd -v`, 5 wrong tries / 15 min), then
  runs the root-owned helper `/usr/local/sbin/bpq-dashboard-set-admin-password`
  (from `tools/set-admin-password`) through one new sudo rule; changes only
  the login of this request, password on stdin, never logged.
- **Maintenance → PKTNET forms**: installed vs the author's latest commit,
  **Update forms** and **Undo** (kept copy in `/var/lib/bpq-dashboard`).
- **Maintenance** sections *Optional pages*, *Firewall setup*, *LinBPQ in a
  home folder*; VARA download row; validator section rewritten; log paths.
- **`scripts/fetch-vara-remote.py`** + `vara-remote.service/.timer`: the
  station's VARA log from the TPRFN server every 5 minutes, only the new part
  (HTTP Range), temp file + rename, full refetch when the server file shrank,
  `BPQ-Dashboard/<ver> (<CALL>)` user agent, status in
  `cache/vara-remote-status.json`.
- **Traffic page** explains an empty range (weekly reports, where the parser
  looks, Install Check row); **Connect Log** explains `LogAllConnects=1` when
  there are no ConnectLog files.

### Install Check / System Audit / Log Viewer
- Install Check: PHP package names follow the running PHP (was always
  php8.3-…, KG9NI); rows for switched-off pages pass as *not used* (LINCHAT,
  CHAT APPLICATION, bpq-chat / bpq-aprs / validator); new rows *LinBPQ
  folder* (with the ACL commands for the path), *Dashboard's own logs*,
  *Traffic reports*, *LogAllConnects=1* / *ConnectLog files*, *VARA HF log —
  download from the TPRFN server*; absolute `logs.vara_file` supported.
- System Audit: a switched-off page's helper is *not in use* (Info);
  vara-logger not needed with `vara_remote`; new *VARA log download* check;
  logrotate advice covers `/var/log/bpq-dashboard`.
- Log Viewer: dashboard logs from `/var/log/bpq-dashboard` (older copy in
  `logs/` until the new one fills), new *VARA download* entry, validator log
  in the new folder.

### Docs
- README: updating with update.sh.
- User Guide: §2 (optional pages), §9 (signature, PKTNET forms update,
  Preferences), §13 and §15 (empty-page explanations), §19 (Maintenance
  sections, update card), §20, §21, §22, §23, §24 (services, timers, log
  folder), §25, §26 (new messages), §27 (reverse proxy, home folders), §29
  (own port), §30 (Updating).
- Installation Manual: What's New, §4 Part A (questions and answers, helper
  step, own port), *Updating* (rewritten around update.sh; v1.5.19 notes), Part B (new config keys, log
  folders, nginx/Apache side by side, logrotate, backfill), §6, §10.9
  (validator), §10.11 (TPRFN download), §11 (firewall script, admin-password
  sudo rule), §12 (home folders, empty Connect Log), §13.
- SECURITY.md (firewall step, the one non-read-only sudo rule),
  `config.php.example` (`pages`, `paths.app_logs`, `vara_validator`,
  `vara_remote`), `www-data-tools.sudoers`.

## [1.5.18] - 2026-11-01

Fixes from the first Linux Mint install (N3MEL: Mint 22.3, LinBPQ in a home
folder, `linbpq64`, BPQ telnet/FBB on 8015/8017). Thanks to Glenn, N3MEL, for
the testing, and to Ernie, KG9NI, whose Ubuntu report led to v1.5.16; both are
now credited in CREDITS.md (*Testers*). Their installs also led to the next
release's main change: the installer will ask which pages and helper services
a station wants (Chat, APRS map, Telnet Client, VARA HF Terminal, Rig) and
install only those. Email Client, message-text job and forwarding queue now log in on
his BBS; Telnet Client uses the station's own BPQ ports; Traffic Report finds
BPQ's reports in the LinBPQ folder; System Audit stops raising false alarms.

### Fixed — BBS login ("Login failed")
- New **`includes/bbs-login.php`** (`bpq_bbs_login()`), one login for every
  page and job, based on the logic `bpq-nodes-api.php` already used: after
  the password it waits for BPQ's greeting to finish; a node prompt `}`, a
  BBS prompt (`de CALL>`, "Connected to BBS", the SID) or quiet all count as
  logged in, and *sorry / invalid / incorrect / bad password* or a repeated
  `user:` / `password:` as refused. At the node it sends `bbs.alias`;
  already in the BBS (USER line whose application is BBS) it carries on.
  Errors name the step and BPQ's last line ("Login refused: check bbs.user /
  bbs.pass …", "nothing came back after the password", "No BBS prompt after
  'bbs'"); the password is never logged.
- Before, `bbs-messages.php` (7 places), `bpq-fwd-queue.php` and
  `scripts/fetch-message-bodies.php` waited 20 s for a `}` after the password
  and threw "Login failed" when the greeting had none, as on N3MEL's station
  (`USER=…,"",SYSOP`, lands at the node, greeting without `}`). All nine now
  call the shared login. `sendMessage()` and `nws-bbs-post.php` were not
  affected (they don't wait for `}`) and are unchanged.
- Tested against a scripted BPQ: greeting with `}`, without `}`, slow
  greeting, landing in the BBS, wrong password, connection closed, silence;
  and `fetchMessages()` end to end with the no-`}` greeting.

### Fixed — Telnet Client ports
- `bpq-telnet.html`: the Node / BBS / Chat buttons, the Custom port default,
  the NetROM node buttons and file-transfer mode used 8010 / 8011. They now
  use the station's ports from `station-info.php` (new fields
  `bpq_telnet_port`, `bpq_fbb_port`).
- `includes/station-config.php`: new `bpq_bbs_ports()` — telnet from
  `bbs.port`; FBB / web from new optional `bbs.fbb_port` / `bbs.http_port`,
  else `FBBPORT=` / `HTTPPORT=` in `<paths.linbpq>/bpq32.cfg`, else 8011 /
  8008. `config.php.example` documents the two optional keys.
- `scripts/bpq-telnet-daemon.py`: the allowed ports (23, 8010, 8011, 8008,
  8772) now also include `bbs.port`, `bbs.fbb_port`, `bbs.http_port` and
  bpq32.cfg's TCPPORT / FBBPORT / HTTPPORT; the list is logged at start.

### Fixed — Traffic Report empty
- `scripts/parse-traffic-report.py`: BPQ writes `Traffic_YYMMDD.txt` in the
  LinBPQ folder, but the parser only looked in `logs/` (N3MEL: 74 reports in
  `/home/n3mel/linbpq`, `logs/` linked to LinBPQ's `logs` subfolder). It now
  searches `paths.logs` then `paths.linbpq` (`--logs-dir` still overrides;
  dated lookups need only search permission on the folder, `--backfill`
  needs read). When a run finds none, the log says which folders it searched.

### Fixed — System Audit / Install Check false alarms
- LinBPQ running as `linbpq64` or `pilinbpq` is recognised
  (`pgrep -x 'linbpq|linbpq64|pilinbpq'`; Install Check's
  `ps -C linbpq,linbpq64,pilinbpq`). Was "LinBPQ is not running" (critical).
- A dashboard service that is installed but disabled is *Info* ("switched
  off: … not in use") for every service, not just the optional ones; enabled
  but not running stays *Critical* ("failed or keeps restarting").
- SSH ports: only ports reachable from the network count; the local-only
  X11-forwarding ports `ssh -X` opens (127.0.0.1:6010+) no longer show as
  "SSH listening on port 22, 6010".
- nginx error count ignores `bpq-protection-probe`, the Maintenance page's own
  check that the admin pages are locked (four lines per page load).
- "Station ports open to the internet" → "Station ports open to every
  network (check your router)", with a line saying only ports the router
  forwards are reachable from the internet.

### Docs
- Guide §6 Telnet Client (ports, troubleshooting), §9 Email Client (how the
  login works), §10 file-transfer mode (FBB port), §13 Traffic Report (where
  the reports are, backfill), §22 System Audit (what's checked, *switched
  off*, enabled-but-down), §26 three login messages. Manual What's New *In
  v1.5.18*, §8 YAPP FBB port, §12 new *Email Client or message text job:
  "Login refused" / "Login failed"*, *Telnet or VARA page can't connect*
  ports line, *YAPP transfer fails* FBB port. Maintenance page: login note
  (Email section), traffic parser row, FBB port row, listening-ports row,
  *Messages you can ignore* (`bpq-protection-probe`).
- Version 1.5.18: badges, menu (`NAV_VERSION` 2026-11-01-1), PDFs
  `BPQ-Dashboard-v1.5.18-*.pdf`, installer and script headers, README and
  Manual download commands, PUBLISHING.md, screenshots.

## [1.5.17] - 2026-10-30

Log Viewer fix. Logs that record raw BBS sessions (Message text job, Email
Client (BBS), Dashboard log) wouldn't open: *"Failed to load: JSON.parse:
unexpected end of data"*. They now open, with any unreadable bytes shown as
�. Nothing else changes; update the two Log Viewer files (and the PDFs).

### Fixed (2026-10-30) — Log Viewer: "JSON.parse: unexpected end of data"
- **`admin/log-viewer-api.php` 1.3.1**: a log holding bytes that aren't
  valid UTF-8 (Latin-1 / CP437 characters and control codes from BBS
  sessions, or a multi-byte character cut by the tail read) made
  `json_encode()` return false, so the API sent an empty body. All replies
  now go through one `out()` helper using `JSON_INVALID_UTF8_SUBSTITUTE`
  (bad bytes → U+FFFD) and `JSON_PARTIAL_OUTPUT_ON_ERROR`; if encoding still
  fails it answers HTTP 500 with the JSON error instead of nothing. Affects
  `list`, `read`, `search` and `dates`.
- **`admin/log-viewer.html`**: Read and Search parse the reply with a new
  `readJson()` helper, so an empty or non-JSON reply shows *"Empty reply
  from the server (HTTP n) …"* or *"Server reply was not JSON (HTTP n): …"*
  rather than a bare JSON.parse error.
- Docs: Guide §21 (Dashboard services list names the Dashboard log and NWS
  auto-post; � note; auth-log note on the `adm` group; what to do when a log
  won't open), §26 (two Log Viewer rows); Manual What's New *In v1.5.17*, §12
  new *Log Viewer: "JSON.parse: unexpected end of data"*, §10 NWS posting
  log label corrected to *Dashboard log*; maintenance page *Web server & PHP*
  new *log viewer* row (find non-UTF-8 lines).
- `scripts/generate-user-manual-pdf.py`: � (U+FFFD) printed as
  "(replacement character)" — the PDF fonts have no glyph for it. Manual §12
  *"JSON.parse: unexpected character"*: the long `tail` line no longer runs
  off the page.
- Version 1.5.17: badges, menu (`NAV_VERSION` 2026-10-30-2), PDFs
  `BPQ-Dashboard-v1.5.17-*.pdf`, installer and script headers, README and
  Manual download commands, PUBLISHING.md, screenshots.

## [1.5.16] - 2026-10-30

Fresh-install fixes from KG9NI's report (Ubuntu, PHP 8.5, nginx). The v1.5.15
installer left the admin login file readable by root only, so on a fresh
nginx install every page behind the admin login answered 500; and it could
write a PHP-FPM socket that doesn't exist, so PHP pages answered 502. Both
are fixed, the installer now tests PHP and the login before it finishes, and
Install Check / System Audit flag both problems. Existing installs that work
need nothing; one that shows these errors can be fixed by hand (Manual §12)
or by re-running `install.sh`.

### Fixed (2026-10-30) — Ubuntu / PHP 8.5 install: 502 and 500 errors
Reported by KG9NI after a v1.5.15 install on Ubuntu with PHP 8.5 and nginx:
every PHP page failed, and every admin-login page answered 500.
- **`install.sh` — PHP-FPM socket**: nginx was written with
  `fastcgi_pass unix:/run/php/php-fpm.sock` (the first `*fpm.sock` found, or
  that generic fallback), which didn't exist on that server. The version now
  comes from the installed PHP (`php -r`, falling back to the newest
  `phpX.Y-fpm` unit), the socket from that version's pool file
  (`listen =`, default `/run/php/phpX.Y-fpm.sock`), waiting up to 10 s for it
  to appear; the generic alias is never written unless nothing else is found,
  and then with a warning.
- **`install.sh` — admin login file**: `/etc/nginx/.bpq-mgmt-auth` was left
  `root:root 640`, so nginx's workers couldn't read it (`open() … failed (13:
  Permission denied)`) and every page behind the login answered 500. Now
  `root:<nginx worker group> 640` (www-data by default), checked with
  `sudo -u www-data test -r`; `/etc/nginx` is created first on Apache-only
  servers.
- **`install.sh` — web smoke test** after the site is written: a PHP file
  (expects 200, names the socket on 502), an admin page with no login
  (expects 401, names the login-file fix on 500) and with the admin login
  (expects 200; password passed to curl on stdin).
- **`fix-permissions.sh`**: new Step 6 sets the admin login file to
  `root:www-data 640` (`AUTH_FILE=` to override). **`set-permissions.sh`**:
  points the copied template at this server's `phpX.Y-fpm.sock` and fixes the
  login file's owner/mode.
- **Install Check**: *PHP-FPM socket exists* found only 8.1–8.4 (PHP 8.5
  failed); now any version, preferring the one serving the page. New *PHP-FPM
  socket in site config*: fails when a `fastcgi_pass` socket doesn't exist,
  warns on the generic `php-fpm.sock`.
- **System Audit**: new *nginx PHP-FPM socket(s)* row (crit missing / warn
  generic, all enabled sites); *Admin login file* goes critical when the web
  user can't read it.
- Templates `nginx-bpq-dashboard.conf` / `bpq-dashboard.conf`: header notes to
  use your versioned socket; login-file setup lines add the chown/chmod.
- Docs: Manual Part B step 6 (login file chown/chmod, socket version), Part A
  Step 6 (smoke test), §12 *502 Bad Gateway* (socket) and new *500 Internal
  Server Error on the admin pages*; Guide §22 System Audit, §23 Install Check,
  §26 (500 and 502 rows); maintenance page: Admin login *fix 500* row, Web
  server & PHP *socket* row, Permissions labels.
- **`fix-permissions.sh --dry-run`** says `[WOULD]` for each change instead
  of `[ OK ] … set to`, which read as if the change had been made.
- Version 1.5.16: badges, menu (`NAV_VERSION` 2026-10-30-1), PDFs
  `BPQ-Dashboard-v1.5.16-*.pdf`, installer and script headers, README and
  Manual download commands (tag v1.5.16); Manual *What's New* "In v1.5.16".

## [1.5.15] - 2026-10-27

VARA HF log for RF Connections on fresh installs: the installer now sets up
the syslog receiver for VARA HF (rsyslog, UDP 514, VARA computer only) and
installs rsyslog where it's missing; `vara-logger` converts the timestamps
rsyslog writes on Debian 12 / Ubuntu 24.04, which left RF Connections empty
on a fresh install; Install Check shows whether the log arrives; Manual §10.11
walks through VARA HF's Syslog setting. Upgrading from 1.5.14: re-run
`install.sh`, or replace `vara-logger.sh` and restart `vara-logger` (USER-MANUAL
"Updating to a newer version").

### Fixed (2026-10-27) — VARA HF log on fresh installs
- **`vara-logger.sh`**: rsyslog on Debian 12 and Ubuntu 24.04 writes
  timestamps as `2026-10-27T13:15:48-04:00`; the VARA parser and RF
  Connections only read `Oct 27 13:15:48`, so a fresh install's RF
  Connections stayed empty. Lines are now rewritten to the traditional form
  (same local time) as they are saved; traditional lines pass unchanged.
  Header rewritten (no `setup.sh`, unused `BPQ_LOG_DIR` removed).
- **`vara-logger.service`**: `KillMode=control-group` (was `process`, which
  left the `tail | grep | loop` pipeline running after each restart, so
  copies piled up); header rewritten.
- **`install.sh`**: installs `rsyslog` (Debian 12 doesn't), and a new Step 1
  question (default Yes) sets up the receiver for VARA HF's syslog:
  `/etc/rsyslog.d/10-bpq-dashboard-vara.conf` (UDP 514, `$AllowedSender`
  127.0.0.1 + the VARA computer), checked with `rsyslogd -N1`; left alone if
  another config already receives UDP; ufw rule for that address when ufw is
  active; starts `vara-logger`; prints the VARA HF settings.
- **Install Check**: *VARA HF log — syslog receiver (UDP 514)* and *VARA HF
  log — <file>* (missing / empty / last line age; warning after 7 days).
- Docs: Manual §10.11 rewritten step by step (VARA HF: Settings → VARA Setup
  → Syslog, Host, UDP 514, Station Name `H-<call-SSID>`; rsyslog receiver;
  firewall; vara-logger; test with `logger -t VARATEST`), Part A installer
  table, *Updating*; Guide §12 *Where the data comes from*, §23 Install
  Check, §26 *No VARA Log File Found*; maintenance page: receiver and test
  commands. PDFs regenerated.
- Version 1.5.15: badges, menu (`NAV_VERSION` 2026-10-27-2), PDFs
  `BPQ-Dashboard-v1.5.15-*.pdf`, installer and script headers, README and
  Manual download commands (tag v1.5.15); Manual *What's New* "In v1.5.15".

## [1.5.14] - 2026-10-27

Everything since 1.5.13 (2026-09-26). Highlights: the admin login now
guards everything that acts as the station, checked by the PHP as well as
the web server; Kill/Forward as POST, same-origin CORS and rate limits;
message text saved on the server and the message pop-up in the Email
Client; Forwarded Messages delivery method and status; the APRS BBS beacon;
rig pages for non-Yaesu radios; NWS Post to BBS fixed; the APRS map's CARTO
key in config.php; `CREDITS.md`. Since the first 1.5.14 freeze (2026-10-20):
YAPP file transfer reworked; automatic NWS Warning/Watch bulletins
(optional); fresh installs get working Telnet Client, VARA HF Terminal,
NetROM list and Apache PHP; the VARA terminal and NetROM list read their
login from config.php and cope with a custom BBS prompt; admin pages report
the install accurately; NWS page posts bulletins (`SB`); the station's own
callsign on every page instead of placeholders; NTS Report behind the
login; `smartplug` in `config.php.example`; User Guide and Manual checked
against the code. Upgrading: re-run `install.sh` (see USER-MANUAL
"Updating to a newer version", including the one-time history steps for
older installs).

### Fixed (2026-10-27, later) — new-user fixes before the release
- **NWS page posting** (`nws-bbs-post.php` 1.4.0): an address like `WX@GA`
  is sent as a bulletin (`SB`), one starting with a callsign as a private
  message (`SP`); before, everything went as `SP`, so a hand-posted alert
  never flooded. The page's destination now starts as the server default
  (`nws.post_destination`; empty = `WX@<nws.auto_post.area>`, else `WX@ALLUS`,
  via `GET nws-bbs-post.php?action=config`) and shows how it will be sent.
- **Placeholder text replaced by the station's own** (`station-info.php`):
  Chat (opening box, status bar node, sysop view = station callsign; handle
  no longer defaults to `YOURCALL`), VARA HF Terminal (login box node; no
  "BPQ Port 3"), Email Client ("Forwarded by <callsign>"), NWS (*Your
  Callsign* starts as `station.callsign`). Chat and VARA access requests are
  e-mailed by the server (`vara-api.php action=request`, `service=chat`) to
  `station.email`; the address is no longer shown or returned, the page says
  when the server couldn't send, one request per address per 10 minutes
  (`cache/access-requests.json`).
- **NTS Report behind the admin login**: `nts-forwarding-report.php` checks
  the web-server login; `install.sh` (nginx + Apache), `nginx-bpq-dashboard.conf`
  and `bpq-dashboard.conf` protect it; Install Check expects it in the login
  locations.
- **Power switch** (`smartplug`): in `config.php.example` (host empty); the
  built-in `192.168.1.100` / `admin` / `admin` default is gone — with no host
  nothing is contacted, Rig Status shows *Not set up*, the power buttons
  answer "No power switch is set up".
- Docs: Guide §1 login table, §5 Chat, §7 VARA, §9 NTS Report, §16 Rig
  Status, §18 NWS Configuration / Post to BBS, §26 two new messages, §27
  three items removed, §29 NTS Report URL (admin login); Manual What's New,
  Part B config table (`nws.post_destination`, `smartplug`), §9 VARA access
  requests, §10.4, §10.7, URL table, *Updating* (NTS login, power switch).
  Maintenance page: NTS report needs the login. PDFs regenerated.

### Fixed (2026-10-27) — VARA HF Terminal / NetROM list with a custom BBS prompt
- `scripts/bpq-vara-daemon.py`, `bpq-nodes-api.php`: after login, the BBS
  was only recognised by the prompt `de <user>>`. BPQ Mail's prompt is
  configurable (e.g. `CALL: hello de BBSCALL>`) and can follow
  `Connected to BBS` and the SID after a pause; the node prompt in that line
  (`ALIAS:CALL-N}`) made the daemon think it was at the node, so `ATT` went
  to the BBS ("Output aborted") and the terminal never attached. Now
  `Connected to BBS`, a SID or any `de …>` prompt counts as the BBS; both wait
  up to 10 s for the prompt, then `NODE`. Users landing at the node are
  unchanged.

### Changed (2026-10-27) — Menu cache version
- `NAV_VERSION` in `bpq-nav-loader.js` and the `?v=` on all 17 pages'
  loader tags raised `2026-10-25-1` → `2026-10-27-1`, so browsers that cached
  an older menu (📖 Guide link to an older PDF) fetch the current `_nav.html`.
  No menu content change; User Guide / Manual / admin pages unaffected
  (System Audit's nav-version check reads the value from the loader).

### Added (2026-10-26) — Automatic NWS Warning/Watch bulletins
- **`scripts/nws-auto-post.php`** + `nws-auto-post.service` / `.timer` (every
  5 min): posts the first issue of each new NWS Warning or Watch for one state
  (`config.php` `nws.auto_post`, e.g. `GA` → `WX@GA`) as a bulletin with `SB`,
  through the Email Client's `sendMessage()` and the shared BBS lock. No
  updates, extensions or cancellations; already-ended alerts skipped; never
  posts the same alert twice (`cache/nws-auto-post-state.json`). A watch issued
  by several NWS offices (same watch number) becomes one bulletin listing that
  state's counties, after a `watch_hold_minutes` wait for the other pieces.
  Retries an unreachable BBS every run; a post the BBS may have taken is
  retried at most 3 times. `--dry-run`, `--seed`, `--verbose`, `--file=`.
  Off until `nws.auto_post.enabled` is `true`.
- Log Viewer: *NWS auto-post* (`logs/nws-auto-post.log`).
- `config.php.example` gets an `nws` section (`post_destination`, `auto_post`).
- **install.sh** asks (Step 1, default No) whether to turn it on, then for the
  2-letter state code (checked against the US state/territory list), the
  bulletin address (default `WX@<state>`) and Warnings + Watches or Warnings
  only. It writes the `nws` section to `config.php` (bulletin times in the
  state's main time zone, since servers usually run on UTC), always installs
  the two unit files, and enables the timer only on Yes.
- `area` no longer defaults to `GA`: with no state set the script says so
  (enabled runs) and does nothing; `destination` empty = `WX@<area>`.
- **Maintenance page:** new section *NWS automatic bulletins* (status,
  dry run, seed, enable, "posted but no other BBS gets it"); timers line.
- **Docs:** Guide §18, §24 timers, §25 settings, §26 four messages, §27 two
  known limitations (the NWS page's Post buttons send `SP`, a private
  message; the page doesn't know about automatic posts). Manual §2, §4
  (installer questions, after-install, Part B config table), §10.4,
  services/timers tables. README. Guide and Manual PDFs regenerated.
- **System Audit:** row for `nws-auto-post.timer` when it is switched on
  (not installed / stopped / last run failed / no state set); its log is in
  the log-rotation check.

### Fixed (2026-10-25) — Fresh installs: Telnet Client, VARA HF Terminal, NetROM list, Apache
- **The installer's site file now connects the Telnet and VARA pages** (nginx
  and Apache): `/ws/telnet` → `bpq-telnet` (8765), `/ws/vara` → `bpq-vara`
  (8767). Both pages, both connections and `bpq-nodes-api.php` are behind the
  admin login. The VARA bridge has no login of its own, so this is what stops
  others transmitting as the station. Same blocks in `nginx-bpq-dashboard.conf`.
- **Apache: PHP now runs.** The installer installed PHP-FPM but never hooked
  it into Apache (`a2enmod php*` found no module), so every PHP page and API
  was sent as text. It now enables `proxy_fcgi` + `a2enconf php*-fpm`, plus
  `proxy_wstunnel` for the two WebSockets.
- **`bpq-telnet.html`** always connects through `/ws/telnet` (over HTTP it went
  straight to port 8765, which only works on the server itself).
- **`scripts/bpq-vara-daemon.py` reads `config.php`** (via
  `scripts/print-bbs-config.php`): `bbs` login, optional `vara.user`/`vara.pass`,
  and the VARA port from new `vara.bpq_port` — `0` (default) finds the first
  `DRIVER=VARA` port in `bpq32.cfg` that isn't VARA FM. Stops at start-up with
  a clear `FATAL:` line when the login isn't set or no port is found; logs the
  login and port it uses. Web root from its own location.
- **`bpq-nodes-api.php` reads `config.php`** (`bbs` login, `station.node`):
  the NetROM list was empty on every install. Works for users that land in the
  BBS or straight at the node; no longer waits for one station's node alias.
- `config.php.example` and the installer's `config.php` get a `vara` section.
- **Install Check:** new rows *Telnet / VARA connections* (nginx: fails if
  `/ws/vara` has no login; Apache: ProxyPass + `proxy_wstunnel`) and *VARA HF
  port*. **Maintenance** VARA section: config and NetROM-list check commands.
- Docs: Guide §1, §6, §7, §26, §29; §27 three limitations removed. Manual
  Part A Step 9 (replaces "three things the installer doesn't do yet"),
  Step 11, Part B, §6, §9, troubleshooting, *Updating* (two new items).
  PDFs: guide `e1a689d0…`, manual `e4b9903b…`.
- Tested: installer nginx and Apache site files rendered and run (nginx
  1.24, Apache 2.4.58, PHP-FPM 8.3) with a fake LinBPQ telnet port and the
  real VARA daemon as www-data — 401 without login on pages/APIs/WebSockets,
  login → Telnet page WebSocket echo in Chromium over HTTP, VARA attach on the
  right port, NetROM list for BBS- and node-default users; `nginx -t` on the
  template.

### Fixed (2026-10-25) — ⚙ Dashboard Settings
- The ⚙ button never appeared: `shared/settings-modal.js` looked for a
  `#navClocks` element the shared menu doesn't have, and ran before the menu
  was loaded. It now attaches to the menu's clock row once it appears, and
  is loaded by the four admin pages only (it was on seven public pages).
  It edits `data/settings.json`, which overrides `data/partners.json` (when
  it lists partners) and the propagation scheduler's / storm monitor's own
  settings; the User Guide §19 and the Maintenance page say so, and the
  Maintenance page has a command that shows what it overrides.

### Security (2026-10-25) — VARA HF Terminal behind the admin login
- The VARA service (`bpq-vara-daemon.py`) has no login of its own, so anyone
  who could reach `/ws/vara` got a VARA session as the station; the
  templates only limited it by address. `bpq-dashboard.conf` now puts
  `bpq-vara.html` and `/ws/vara` behind the admin login as well (address AND
  login). The installer's site has no `/ws/vara` yet: USER-MANUAL Part A,
  Step 9 gives the blocks, with the login.

### Docs (2026-10-25) — User Manual checked against the code
- **`USER-MANUAL.md` (and its PDF) corrected throughout:** installer
  questions and defaults, services and timers, a new Part A Step 9 section
  for the Telnet and VARA pages (web-server WebSocket blocks behind the admin
  login, the VARA service login, the NetROM nodes list), page reference as a
  table of login and requirements, YAPP, VARA, and the optional tools as they
  really work: the connect watchdog pauses failing partners, the propagation
  scheduler and storm monitor rewrite `linmail.cfg` (the storm monitor reacts
  to the K-index, it doesn't post weather), NWS posting needs only
  `config.php`, archive, power switch, callsign validator, VARA log
  collection from syslog, NetROM RTT. Quick reference: paths, services,
  timers, cron lines and URLs.
- **`install.sh` loads `sql/2026-10-06-rf-messages-delivery.sql`** with the
  other schemas. It was missing, so fresh installs never got Forwarded
  Messages' Via/Status/Received columns. Earlier installs: load it once
  (USER-MANUAL, "Updating to a newer version").
- User Guide §7/§18/§27: the VARA connection needs web-server protection;
  NWS alerts are posted only by the Post buttons; the forwarding tools'
  settings live in the scripts / `data/settings.json`.

### Docs (2026-10-25) — User Guide checked against the code
- **`USER-GUIDE.md` (and its PDF) rewritten where it no longer matched the
  pages:** the navigation bar (flat links + Admin menu, not dropdowns; real
  screenshot `docs/screenshots/nav-bar.png`), Chat (layout, callsign box,
  guest mode, no back-scroll, one tab per browser), Telnet (sidebar targets,
  allowed hosts), VARA (actual quick frequencies, no GO button, D vs End
  Session, real status messages), APRS (Heard filter, popup contents),
  Email Client (no page password, auto-fetch every 5 minutes by default,
  Trash is a folder you create, search is per folder, Compose type and
  SMTP, Archive, BBSes Seen, Forwarding Activity, Rules, Preferences), and
  full rewrites of Message Monitor, RF Connections, Traffic Report, System
  Logs, Connect Log (incoming only), Rig Status, RF Power Monitor and NWS.
- New sysop chapters: Health Check, what runs behind each page (services,
  timers, parsers), where settings are kept, common messages, known
  limitations in v1.5.14, and a URL table with the login each page needs.
- Two screenshot mock-ups that showed features the pages don't have were
  removed from the guide (`rf-connections.svg`, `vara-terminal.svg`), and
  `telnet-yapp.svg` (it showed a "YAPP" button; the page has **📁 Files** next
  to **Send ↵**).
- `scripts/generate-user-manual-pdf.py`: the 📡/👤/🔧 audience markers
  become [Sysops]/[Visitors]/[Admins] only in the "For …" callouts; 📁 no
  longer prints as "[YAPP]"; plain
  fallbacks for symbols the PDF fonts lack.

### Fixed (2026-10-25) — Admin pages report this install accurately
Every check and list on the four admin pages was compared with the code as
it is now; what no longer applied was removed and what was missing added.
**Upgrading:** copy the `admin/` folder, `includes/admin-firewall.php`,
`bpq-nav-loader.js` and every page (the menu `?v=` changed), then install the
new sudo rules: `sudo cp www-data-tools.sudoers /etc/sudoers.d/www-data-tools
&& sudo chmod 440 /etc/sudoers.d/www-data-tools && sudo visudo -c`.

- **System Audit (`admin/system-audit-api.php`, rewritten):**
  - 19 paths were the literal text `/var/www/<dashboard>`, so on every install
    "Cache directory missing", "Shared nav files missing" and "WaveNode live
    JSON missing" showed as critical, chat and APRS heartbeats as warnings, and
    the web-root, YAPP and nav-version checks never ran. Paths now come from
    the folder the audit runs in.
  - Its sudo commands didn't match `www-data-tools.sudoers` (`iptables -L
    INPUT -n`, `/usr/bin` vs `/usr/sbin/fail2ban-client`, Webmin `grep`), so
    "Firewall policy is not DROP" and "Fail2ban not running" (critical) showed
    on correctly set-up servers. Commands now match the sudoers file and run
    with `sudo -n`; a missing rule is reported as "not checked", not as a fault.
    MariaDB checks used `mysql -u root`, which never worked as www-data; they
    now use the dashboard's own database login.
  - Removed: WaveNode data and sync (hardware retired), PAT Winlink, nws-monitor,
    Webmin (twice), Conky, fwupd, xinetd, the PHP "end-of-life" list (Debian and
    Ubuntu patch their own PHP) and the "restart Firefox" swap advice.
  - Added: admin pages and private files tested without a login (via the
    server itself), config file modes, CORS, IPv6 firewall when the server has
    a public IPv6 address, BPQ / MariaDB / flrig / WebSocket ports open to the
    internet (follows ufw and fail2ban chains), database tables and the
    2026-09/10 migrations, data size vs buffer pool, the three log parsers
    (scheduled, recent, error-free), LinBPQ by process, every dashboard daemon
    including vara-logger and rig-history-poller (installed / running / status
    file fresh), APRS-IS login and BBS beacon state, message-bodies and
    bulletin-retention timers and their last result, flrig, callsign-lookup
    failures, writable cache/data folders, and every page's menu `?v=` against
    the loader's `NAV_VERSION`.
  - New **info** status for "not installed / not checkable": shown grey, not
    counted in the score. The page header shows the station callsign.
- **Firewall Status (`admin/firewall-api.php`, `admin/firewall-status.html`):**
  - Port list = what actually listens (with the program name) plus what the
    rules open. **Localhost** now means bound to 127.0.0.1 (the status was never
    set; that filter listed IP-restricted ports). Reachability follows jumps
    into ufw, fail2ban and custom chains; ufw's allow rules are shown.
  - LAN = every private range (10/8, 172.16/12, 192.168/16, 100.64/10, IPv6
    ULA / link-local), not only `10.0.0.x` and `192.168.x`.
  - IPv6 policy and the ports open over IPv6 (the page was IPv4-only).
  - Port labels from config.php / bpq32.cfg; the one-station list (Wine, PAT,
    XRDP, CUPS, GPSD …) is gone. Port ranges shown in full (only the first port
    was shown). fail2ban: banned-now total and addresses across all jails.
    Notices say exactly what couldn't be read and how to fix it. Raw iptables
    output no longer sent to the browser.
  - New `includes/admin-firewall.php`: rule parser shared with the audit; finds
    columns by content, so iptables-legacy and nft layouts both work.
- **Log Viewer (`admin/log-viewer-api.php`, `admin/log-viewer.html`):**
  removed NWS Monitor (not in the package); added bpq-telnet and bpq-vara
  daemon logs, the message-text job, the Email Client's BBS log, the NWS
  posting log, the three parser logs (found from `/etc/cron.d/bpq-dashboard`),
  storm monitor, and today's BPQ TCP, Connect and CMS logs. The VARA log comes
  from config.php `logs.vara_file`; the web-server log prefers the installer's
  own file. Optional logs say "not used here" and why; a missing log says where
  it was looked for.
- **Maintenance page:** new sections for the Firewall/Audit sudo rules, Chat,
  APRS map & beacon (CARTO key) and callsign lookups (QRZ test); CORS check;
  the BBS-session lock ("the BBS is busy"); `tools/reconcile-production.py`;
  `health-check.php` in the login tests and the status box; both timers in the
  health check. Corrected: the RF Forwarding Partners list is saved on the
  server (`data/stations/partners.json`), separate from `data/partners.json`;
  fix-permissions.sh does set db-config.php to 640; rate limits answer 429; the
  NTS report's log folder; the menu `?v=` must equal `NAV_VERSION`.
- **Partners API:** checks the admin login itself like the other admin APIs,
  and 5 wrong BBS passwords from one address in 15 minutes get 429 (the
  status-box probe, which sends none, isn't counted).
- **`www-data-tools.sudoers`:** exactly the six commands the pages run
  (`iptables`/`ip6tables -L -n --line-numbers -v`, `fail2ban-client status`
  and `status *`, `ss -tlnp`, `nginx -t`). **`install.sh`** offers to install
  it (checked with `visudo -c` first).
- **Log folders that pointed at old paths:** `nts-forwarding-report.php` and
  `bbs-forwards.php` fell back to `/var/www/html/logs` (every NTS message
  showed "Not Yet Forwarded" on a standard install); they now use config.php
  `paths.logs`, else `<web root>/logs` (`BPQ_LOG_DIR` still overrides).
  `scripts/storm-monitor.py` used `/var/www/html/bpq` and
  `/home/SYSOP/linbpq`, and `scripts/connect-watchdog.py` fixed
  `/var/www/bpq-dashboard` paths; both now follow the install folder and
  config.php `paths`, like prop-scheduler.py.
- **Menu cache-bust:** every page's `bpq-nav-loader.js?v=` raised from
  `2026-04-29-3` to `2026-10-25-1`, equal to the loader's `NAV_VERSION`, so
  browsers pick up menu changes made since April.
- After the first live run (K1AJD): the certificate check asks nginx on the
  server itself (127.0.0.1 with the name) before the public address, which
  most home routers don't loop back to; parsers run from any crontab are
  found by their log file; "Database listens on the network" is info when the
  firewall keeps 3306 off the internet; `du` permission noise suppressed.
  `private/tprfn.conf` also refuses `db-config.php` / `bpqdash-config.php`.
- Install Check lists `includes/admin-firewall.php`. User Guide §19–22 and the
  manual's admin-page, sudoers and troubleshooting text rewritten to match.

### Fixed (2026-10-24) — Chat "Online" panel
- **The Online side panel on the Chat page never listed anyone.** The `who`
  request in `bpq-chat.php` shared the page's poll position, so a poll landing
  during its 1.5 s wait took the `/U` reply: the page hid it and `who` found
  nothing. It now scans the message buffer without touching the poll position
  and waits for the whole reply (up to 5 s).
- **`bpq-chat-daemon.py` re-enters chat after BPQ's 2-hour idle disconnect.**
  LinBPQ drops a chat user that sends no real chat line for 2 hours; the
  daemon was left at the node prompt still reporting "connected".
- `bpq-chat.html`: 👥 Users updates the panel (and prints the list); chat
  lines arriving with a `/U` reply are no longer dropped; live join/topic/leave
  tracking matches BPQ's timestamped formats; the panel explains when `/U`
  gets no answer; `/W` hints corrected to `/U`.

### Changed (2026-10-24) — RF Connections wording
- "TPRFN Hub Station Forwarding Partners" → **RF Forwarding Partners**;
  "TPRFN Hub Station Propagation Report" → **HUB Station Propagation Report**
  (card and pop-up); "TPRFN Hub Station HF Efficiency Report" → **HUB Station
  HF Efficiency Report**; the Manage Forwarding Partners text and the Network
  Map note no longer say TPRFN.
- The "No VARA Log File Found" message pointed to a `fetch-vara-tprfn` script
  that isn't in the package; it now names the included `vara-logger` service.

### Changed (2026-10-24, afternoon) — YAPP upload feedback
- If the BBS answers an upload with plain text instead of a YAPP reply (it
  has dropped out of YAPP and printed an error/prompt), the daemon now shows
  that text and stops with "The BBS answered with text instead of confirming"
  — it used to drop it byte by byte and wait for the timeout.
- While the node sends an upload on, the panel shows a moving bar and
  "Sending to the BBS…" with the time waited, instead of a finished-looking
  100 % and a 1200-baud estimate.

### Fixed (2026-10-24, later) — YAPP uploads and Abort
- **Uploads to a BPQ BBS failed for files over 255 bytes.** Full 256-byte
  blocks were sent with length byte 0 ("0 = 256" in the YAPP spec); LinBPQ
  reads the byte literally, so the upload went out of step. Blocks are now
  254 bytes (as BPQ itself does: paclen − 2).
- **Uploads over ~750 KB closed the connection** (WebSocket 1 MiB message
  limit); the daemon now accepts the full 10 MB.
- **Abort Transfer:** no longer types junk into the BBS command line when
  nothing has started; after cancelling a download, blocks the BBS had queued
  are discarded instead of filling the terminal with binary; an upload is
  stopped on a block boundary (a Cancel inside a block left BPQ waiting); the
  page shows Stopping…/Stopped and says when the BBS may still keep a file
  the node already had in full.

### Changed (2026-10-24) — YAPP file transfer (Telnet Client)
- **Fixed: transfers longer than ~2 minutes were cut off.** The timeout was
  measured from the start of the transfer, not the last progress, and fired
  on the first 1-second gap after that — routine on RF. It's now 2 minutes
  with nothing received, plus the file's time on air while an upload waits for
  the BBS to confirm.
- **One-click file-transfer mode.** The 📁 Files panel reconnects on the FBB
  port with the login typed in that tab (memory only), enters the BBS and
  lists its files. A refused login is reported.
- **Uploads:** drag and drop; no `YUPLOAD` step (a BPQ BBS detects YAPP
  uploads itself — the old instructions were wrong); duplicate names are
  caught before sending; BPQ's refusal text ("already exists", "larger than
  limit") is shown. Data is handed to the node in chunks so progress is real.
- **Downloads:** speed and time left; filter for long lists; "File … not
  found" / node-prompt mistakes reported at once instead of after a timeout;
  a "Received recently" list; BBS text after a transfer is shown.
- Telnet terminal: the password typed at BPQ's prompt is masked; the BPQ BBS /
  BPQ Chat quick-connect buttons now send `BBS`/`CHAT` (after login) — they
  sent an empty line before.

### Added (2026-10-20) — Credits
- **`CREDITS.md`**: John Wiseman G8BPQ (BPQ32 / LinBPQ), Dave Freese W1HKJ
  (flrig and the fldigi suite), Glenn Allison N3MEL (PKTNET / TPRFN HTML
  Forms), plus the other projects and services the dashboard uses. Linked
  from the README and the User Guide (§26).

### Security (2026-10-20) — public-code backlog (task t07)
- **Email Client Kill and Forward are POST requests.** They were GETs
  (`bbs-messages.php?action=kill&msg=N`), which a link, an `<img>` tag or a
  browser prefetch could trigger for a logged-in sysop. `bbs-messages.html`
  sends them as JSON POSTs like Send; the PHP answers a GET with 405.
  **Update both files together.**
- **`features.bbs_write` is honoured.** Send, delete, Forward and Kill are
  refused (403) when it is `false`, and so in public mode, which forces it
  off. Reading mail is unaffected.
- **CORS is same-origin by default.** `includes/bootstrap.php`,
  `callsign-lookup.php`, `network-api.php`, `geomag-proxy.php` and
  `solar-proxy.php` sent `Access-Control-Allow-Origin: *`, so any web site
  could call them from its visitors' browsers (QRZ lookups, proxies, BBS
  logins). Now they send it only for origins listed in
  `config.php` `'cors' => ['allowed_origins' => [...]]`; `'allow_all' => true`
  restores the old behaviour. New helper `bpq_cors_headers()` in
  `includes/station-config.php`. `config.php.example` and `install.sh` write
  `'allow_all' => false`; Install Check warns when it is `true`.
- **`bpq-fwd-queue.php` rate limit.** This public endpoint logged in to the
  BBS as SYSOP on every request. The answer is now cached for 60 s
  (`cache/fwd-queue.json`) and only one request at a time logs in, so the
  home page's forwarding card costs at most one BBS login a minute however
  many visitors there are. Responses gain `cached: true|false`.
- **`settings-api.php` wrong-password throttle.** 5 wrong BBS passwords
  from one address within 15 minutes now get 429 for the rest of the 15
  minutes (`cache/settings-auth/`). The password comparison uses
  `hash_equals()`.
- **`migrate-json-to-db.php`** refuses web requests (403); it runs from the
  command line only, as documented.
- **`health-check.php`** is behind the admin login, like Install Check (it
  lists paths, permissions and versions and tries a BBS login). The nginx
  and Apache sections of `install.sh` and both nginx templates protect
  `install-check.php` and `health-check.php` with one rule. From the
  command line it runs without the login.

### Fixed (2026-10-20) — APRS map "API KEY REQUIRED"; NWS Post to BBS
- **APRS map key from config.php.** CARTO now requires an API key on its
  map tiles and stamps "API KEY REQUIRED" across them without one. The
  package page had no key (the 2026-09-26 comment said none was needed),
  so every install showed the stamp. `bpq-aprs.html` now reads the key
  from **`config.php` `'map' => ['carto_key' => '...']`** through
  `station-info.php` (which returns it as `carto_key`) and adds it to the
  dark and light tile URLs. With no key the map still loads, and its
  attribution line says how to fix it. `install.sh` asks for the key
  (optional), `config.php.example` has the new `'map'` section, and
  Install Check has a **CARTO map key (APRS map)** row. How to get a key:
  USER-MANUAL.md, Section 4, Step 10.
- **NWS Alerts → Post to BBS / Post All** failed every time with
  "Missing required fields: subject, message": `nws-dashboard.html` sent
  no subject. It now sends a title built from the alert (event and first
  area, up to BPQ's 60 characters). `nws-bbs-post.php` now posts to the
  page's **Destination** box (it always used `nws.post_destination`
  before; that stays the default when the box is empty), rejects
  addresses with anything other than BBS address characters, strips line
  breaks from the title so they can't reach the BBS as commands, and
  answers `action: status` without needing a subject. The page shows the
  BBS's own error message on failure, and Post All logs each failure.

### Fixed (2026-10-19) — Callsign lookups, propagation scheduler, message forms (merged from the live server)
- **`callsign-lookup.php`** — brings in the fixes made on the live server
  on 2026-10-06 and 10-10: a failed lookup (QRZ or callook.info down,
  timeout, login problem) no longer replaces a known station location with
  "not found" or a country guess — the location is kept, marked stale and
  re-checked after an hour; "not found" is only cached when every source
  says so; failures go to the PHP log and `cache/lookup-health.json`; a
  rejected QRZ login waits 30 minutes instead of retrying on every request;
  an account without the XML data subscription is reported as such; new
  check `php callsign-lookup.php --qrz-test [CALL]` (never prints the
  password). The QRZ login now comes from **`config.php` `'qrz'`**
  (`username`, `password` — added to `config.php.example`); older
  `bpqdash-config.php` / `tprfn-config.php` files are still read when
  config.php has none. Saving/deleting manual locations still needs the
  dashboard admin login.
- **`scripts/prop-scheduler.py`** — the database login now comes from
  `scripts/bpq_db_config.py` (db-config.php, config.php `'db'`, `BPQ_DB_*`)
  like the log parsers, instead of a placeholder that made every history
  query fail on a fresh install; the password goes to `mysql` in a private
  0600 option file instead of on the command line (visible in the process
  list). Its Linux paths (logs, state, backups, `linmail.cfg`) now follow
  the install location and config.php `paths` instead of a hard-coded
  `/var/www/html/bpq`, where the script stopped at start-up on a standard
  install. `data/settings.json` paths still override them.
- **Message forms** — `pktnet-forms/` is the authors' current suite
  (TPRFN HTML Forms, 2026-09-25: General, ICS and Weather forms).
  **`scripts/fetch-forms.sh`** now renames the downloaded `General/ ICS/
  Weather/` folders to the lower-case names the suite's index links to;
  before, every form link on the index page was a 404 on Linux.

### Added (2026-10-19) — `tools/reconcile-production.py`: live server ↔ package check
- Compares a running install against a release package (the .zip or an
  unpacked folder) and reports, file by file: identical, an expected
  station-specific copy (matches `private/live-*/`), still on a recorded
  pre-deploy version (`*.live-before`), **differs**, or missing. Also lists
  live-only pages/code (to add to the package or retire), checks credential
  files aren't world-readable without ever reading them, and compares
  installed systemd units (install path rewritten as `install.sh` does) plus
  any pairs in `private/system-files.txt` (e.g. the live nginx site config).
- Writes `report.txt`, a package → live diff per differing file, and
  `production-changes.tgz` with the live copies to merge back (credential
  files never included; files that look like they hold a password are
  flagged). Read-only on the live system. Exit 0 = in sync, 1 = drift.
- Usage: `sudo python3 tools/reconcile-production.py PACKAGE.zip /var/www/bpq-dashboard`
- Optional `private/reconcile-ignore.txt` ("<glob>  # reason"): live-only
  files that belong to something else in the same web folder (another site,
  generated data, logs) are counted per reason instead of listed, and kept
  out of the bundle.

### Fixed (2026-10-19) — Rig pages: radio model detection and meter readings on non-Yaesu radios
- **Model detection (`vara-api.php`):** matching against the radio list was
  partial and tested in table order, so an FTdx101D was identified as an
  "FTdx10" (same DATA-U mode, wrong name on the Rig page), and short names
  like K3/K4 could match inside other model names. Matching now ignores case,
  dashes and spaces, only matches where the model name starts, never when
  another digit follows (FTdx10 ≠ FTdx101D, but K3 = K3S and IC-7300 =
  IC-7300MK2), and tries the longest names first. The same rule applies to a
  `radio.model` override in config.php.
- **Meter readings (`vara-api.php`):** frequency, power, SWR, S-meter and PTT
  are now read with one parser that accepts every reply type flrig uses
  (`<i4>`, `<i8>`, `<int>`, `<double>`, `<string>` or a bare `<value>`).
  Before, power/SWR/S-meter only understood the bare form the FTdx3000 uses,
  so on radios whose flrig replies are typed the RF Power gauge and history
  stayed blank. The smart-plug "don't cut power while transmitting" check reads
  power the same way, so it now works on those radios too.

### Changed (2026-10-19) — Browser tab titles: "Page - BPQ Dashboard" on every page
- Every dashboard page (including the four admin pages) now shows
  `<Page> - BPQ Dashboard` in the browser tab, e.g. `RF Connections - BPQ
  Dashboard`. Previously most read `<Page> — YOURCALL BPQ` or `— BPQ BBS`, and
  APRS Map, Maintenance, Email Client and Traffic Report replaced the title
  with the station callsign after loading; those rewrites are removed so the
  title stays the same. The callsign still shows on the pages themselves.
- The packet forms in `pktnet-forms/` keep their own titles, because those
  titles appear on printed forms.

### Fixed (2026-10-19) — System Logs "RF Fail" didn't match RF Connections "Failures"
- **What it was:** the two pages count different things. System Logs' Errors
  card showed "RF Fail" for BBS log lines containing "Error - Port in use"
  only, which is one kind of RF failure. RF Connections counts every failed
  VARA session: timeouts, no data, channel busy, port in use and incoming
  failed. The pages also default to different ranges (System Logs 7 days,
  rolling; RF Connections "Today", UTC calendar days), and the RF card's
  breakdown left out Port in Use and Incoming Failed, so its rows didn't add up
  to its own total.
- **`bpq-system-logs.html`:** the counter is now labelled **Port in Use**, with
  a tooltip saying what it counts and where the full RF failure total lives.
- **`bpq-rf-connections.html`:** the failures card now also lists **Port in
  Use** and **Incoming Failed**, plus an **Other** row (shown only when non-zero)
  for failures with no recognised reason, so the rows always sum to the total.
  Per-band "incoming failed" counts were always 0 on the database path (it
  checked for `incomingFailed` but the type is `incoming`); fixed.

### Security (2026-10-19) — nginx: block config, source and work files in the web root
- **Found on a live install:** nginx configs, a sudoers file, systemd units,
  an old copy of a daemon with its APRS-IS login typed in, editor/work
  copies, a driver build tree and the QRZ lookup cache were all downloadable
  from the web root, and browser-download duplicates such as
  `something(1).php` would run as PHP.
- **`bpq-dashboard.conf`** (both vhosts) and **`nginx-bpq-dashboard.conf`**:
  403 for `.conf .service .sudoers .ps1 .py .pl .exp .jsx .ajd .wrk* .htmlN
  .save .doc(x) .xls(x) .zip .tar .gz .tgz .xz .o .ko .mod .c .h`,
  `.before-*` copies, `name(N).ext` duplicates, and `/callsign-cache.json` +
  `/manual-locations.json` (written next to `callsign-lookup.php`, which is
  the only thing that reads them). **`install.sh`** already blocked
  py/cfg/conf/service/timer/sudoers/sql and now adds the rest. Pages,
  scripts, styles, logs, `.vara`, PDFs and every PHP endpoint are unaffected;
  `/yapp-files/` keeps its own rule.
- **Upgrading:** merge the new `location` lines into your site config next to
  the other `return 403` rules, then `sudo nginx -t && sudo systemctl reload nginx`.
  Also worth a look: anything in your web root that isn't part of the
  dashboard (old copies, backups) is better moved out of it entirely.

### Fixed (2026-10-19) — Email Client: "Could not save messages — local storage may be full"
- **What it was:** `bbs-messages.html` keeps an offline copy of all three
  inboxes in the browser's localStorage, every message body included ('eager'
  mode fetches them all; the database load brings up to 200 per type).
  Browsers allow about 5 MB per site, shared by every page on it — iPhone
  Safari is the strictest — and the copy outgrew it. The save failed with an
  error toast. Nothing was lost: the messages and their text are in the
  database, and the next page load refilled everything from there.
- **Now:** when the full copy doesn't fit, the page saves a smaller one —
  first without bulletin text, then without any message text — and logs one
  console line instead of showing an error. Text of messages already gone
  from the BBS is always kept. On the next load the database fills the text
  back in (`mergeArchiveIntoInbox`), and an opened message still finds its
  text in the database first. The page in memory is never trimmed.
- If even the text-free copy doesn't fit (something else on the site is
  using the space), the out-of-date copy is removed so the next load comes
  straight from the database, and one calmer notice appears at most every 10
  minutes. `persistSettings()` / `persistReadSet()` no longer throw when
  storage is full.

### Fixed (2026-10-19) — Random "503 Service Temporarily Unavailable" on both sites
- **Cause: nginx's rate limiter, not PHP.** `limit_req` answers with 503 by
  default. In the two-site config (`bpq-dashboard.conf`) both vhosts shared
  one PHP bucket per client (`dashboard_api`, 5 r/s), and each site's home
  page (`/` → `index-log.php` / `rf-log.php`) is PHP too, so it competed
  with the page's own API calls. A burst from one page — in practice the
  Email Client (`bbs-messages.html`) running a per-message loop — filled the
  bucket and every page on **both** sites got 503 until it drained.
- **`bbs-messages.html`:** every request to `message-storage.php` now goes
  through one pacer (4 requests/second, under nginx's 5): `postToStorageApi()`,
  `safeFetchJson()` for message-storage URLs, and the Get Mail archive call.
  Covers Mark Read on a selection, Empty folder, bulk Kill, folder renames and
  migrations, rule filing. A 503/429 slows the whole queue instead of each
  call retrying on its own. Bulk actions on large selections take a little
  longer in the background but no longer trip the limit.
- **`bpq-dashboard.conf`:** new zone `bpq_dashboard_api` for the BPQ vhost
  (the sites no longer share a bucket); the home-page PHP files use the page
  bucket (`dashboard_limit`) instead of the API bucket; catch-all PHP burst
  10 → 30, page burst 20 → 40 (rates unchanged); `limit_req_status 429` and
  `limit_req_log_level warn` so a rate limit shows as "429 Too Many Requests"
  rather than looking like an outage.
- **`nginx-bpq-dashboard.conf`:** `limit_req_status 429`, `limit_req_log_level warn`.
- **Also (security, from a 2026-10-10 live fix):** the backup-file block now
  matches a digit right after the suffix (`.bak3`, `.old2`) in
  `bpq-dashboard.conf`, `nginx-bpq-dashboard.conf` and the config `install.sh`
  writes — a `.json.bak3` had been downloadable.
- **Upgrading:** copy `bbs-messages.html` (hard-refresh the browser). If you
  use the two-site template, merge the `limit_req` changes into your site
  config, then `sudo nginx -t && sudo systemctl reload nginx`.
- **Docs:** USER-MANUAL §12 Troubleshooting "503 / 429"; Manual PDF regenerated.

### Added (2026-10-16) — APRS Map: BBS beacon to APRS-IS (aprs.fi)
- **The dashboard can put the BBS on aprs.fi.** New section in the BBS Info
  editor: **📡 Beacon this BBS to APRS-IS**, off by default. Send as an
  **object** with its own name (e.g. `TPRFN BBS`) or as the station's own
  position; BBS symbol (`/B`) at the marker position; comment up to 43
  ASCII characters (**↧ From info** builds one from the first
  port/frequency, BBS callsign and hours); every 10/15/20/30/60 minutes.
  The editor shows the exact packet and whether the service is beaconing
  (last sent, next in N min, or why not), and the BBS panel links to the
  object on aprs.fi.
- **Sent by `bpq-aprs-daemon.py`** over its existing APRS-IS login (the
  config.php `aprs` callsign) — BPQ32's APRSDIGI is not involved. It reads
  `data/stations/bbs-info.json` every 30 s, beacons at the set interval, an
  edited beacon goes out within ~2 minutes (never more often), and a
  restart doesn't resend early (`cache/aprs/beacon-state.json`). Switching
  the beacon off, renaming the object or changing to position mode sends
  one **kill** packet for the old object so aprs.fi drops it. Nothing is
  sent unless APRS-IS answers "verified" (passcode `-1` = receive-only =
  no beacon). `aprs-daemon.json` gains `call`, `verified` and `beacon`
  (shown through `bpq-aprs.php?action=status`).
- `station-storage.php` `saveBbsInfo` validates the beacon fields (object
  name 1–9 of `A-Z a-z 0-9 space . - /`, comment printable ASCII without
  `| ~` and ≤ 43, interval 10–120, a marker position required when on).
- **Upgrading:** restart `bpq-aprs` after copying the daemon.
- **Docs:** User Guide §8 ("Your BBS on the map", "Putting your BBS on
  aprs.fi"), USER-MANUAL (APRS Map page, Step 10 APRS note), README
  feature list, config.php.example; both PDFs regenerated.

### Added (2026-10-16) — APRS Map: BBS station info, version badge
- **BBS station info.** The orange BBS marker used to show only
  "<call> BBS" (the live page even showed "YOURCALL BBS"), with no way to
  change it. New **🏠 BBS Info** toolbar button; clicking the marker shows a
  short popup and the full info in the detail panel, with **✏ Edit**. The
  editor holds name, BBS callsign, location, sysop, ports/frequencies (one
  per line), services, hours, website, notes and an optional marker
  position (type it, or **📍 Pick on map**; **↺ Grid centre** goes back to
  the config.php grid square). A position set here also centres the map,
  the 50-mile circle and the distances. Everything is public (the APRS map
  is a public page) and the editor says so.
- **Storage:** `station-storage.php` `GET ?action=bbsinfo` (public) and
  `POST {action:"saveBbsInfo", info:{…}}` (admin login, like every other
  write there), file `data/stations/bbs-info.json`. Text is cleaned and
  length-limited server-side, the callsign must look like CALL[-SSID], the
  website must be http(s), the position must be in range; the page escapes
  everything it shows. No web-server change: existing configs already put
  the login on `station-storage.php` writes and deny them on the public site
  (the editor then says to use the sysop site).
- **Version badge visible.** The badge sat at the far end of a one-line
  toolbar and was pushed off-screen on most windows. It is now next to a
  "📍 APRS Map" title at the start of the toolbar, and the toolbar wraps to
  a second row instead of overflowing.
- **Fixed:** weather-station markers failed to draw (`bearingTo()` still
  used the `HOME_LAT`/`HOME_LON` globals removed on 2026-09-26, a
  ReferenceError for every WX station). Page title now uses the station
  callsign instead of "YOURCALL".

### Added (2026-10-12) — Message text saved server-side every 5 minutes
- **`scripts/fetch-message-bodies.php` + `message-bodies.timer`.** Lists the
  newest Personal, NTS and Bulletins on the BBS (one login), archives them
  and saves the text of every message that has none yet. It no longer depends
  on an Email Client tab being open, on *Body fetching*, or on the page's saves
  getting past the rate limit. On K1AJD only about 1% of bulletins had their
  text saved, and BPQ removed them within days. A reply is stored only when
  BPQ's From:/Title: header matches the saved row (BPQ reuses numbers); "not
  found" replies are never stored. Bulletins: config.php
  `'messages' => ['bulletin_text' => 'all'|'pinned'|'none']` (default all).
  `--backfill` fetches text for everything already in the database once;
  `--dry-run`, `--days=N`, `--limit=N`, `--verbose`.
- **One BBS session at a time.** `bbs-messages.php` and the script share a
  lock (`cache/bpq-telnet.lock`), and a new login waits until 2 s after the
  last one ended. This fixes the occasional "No password prompt" when two
  sessions came back to back. The script's sessions are short (20 reads /
  25 s), so the page waits only seconds; if it has to wait more than 40 s it
  says the BBS is busy.
- **Text that isn't UTF-8 is converted, not refused.** 7plus-encoded files
  (CP437) and Latin-1 bulletins were rejected by the database, and one
  rejection used to end the whole read session.
- **No more "Message N not found" saved as text.** `message-db.php` refuses
  it, the page's download checks the header, and the script clears rows
  saved that way earlier.
- Opening a message without text looks in the database first, then asks the
  BBS (header-checked).
- Installer installs and enables the timer; USER-MANUAL, config.php.example
  and the Maintenance page document it.

### Fixed (2026-10-12) — Email Client: "This message was removed from the BBS" on messages that weren't
- **Older messages were wrongly marked "⚠ killed on BBS".** Get Mail lists
  only the newest *Max messages per list* (default 50) per type, and every
  message outside that window was flagged as killed. Flagged messages were
  never downloaded, so a bulletin that scrolled out of the window before its
  text was fetched (lazy mode, or an eager download cut short) opened as
  "removed from the BBS" for good, with nothing saved to the database. Now
  only a number missing from *inside* the listed window counts as gone, and
  eager download fetches the messages in the current listing.
- **A folder view hid the database's copy.** In a folder such as
  *Bulletins - SITREP*, a local copy without text took the place of the
  database copy that had it. The text is now taken from the database copy.
- **Opening a message with no text** now looks in the database, then asks
  the BBS. The BBS reply is used only if its From:/Title: header matches the
  listing (BPQ reuses message numbers), and is then saved to the database.
  When the text really is lost the message now says so plainly.
- Maintenance page: the "⚠ killed on BBS" note is updated, and a new query
  shows which messages in a folder have their text saved.

### Added (2026-10-12) — Email Client: message pop-up window, resizable columns
- **Messages open in a pop-up window.** Clicking a message opens it in a
  window that carries **Compose, NTS Report, PKTNET Forms and Quick
  Check-In** along with the message's own Reply / Forward / Unread /
  Archive / Move / Properties / Kill buttons and the forwarding panel.
  ‹ Prev / Next › (and `←` / `→`) step through the list; A− / A+ change the
  text size; ⤢ fills the browser window; the window can be resized from its
  corner. Size, text size and maximize are remembered per browser
  (localStorage `bbs_v2_layout`). Closes with ✕, `Esc` or a click outside.
- **Preferences → Open messages in:** *Pop-up window* (default) or *Reading
  pane on the right* (the old layout). ▣ Dock / ⧉ Pop out switch between
  them from the message itself.
- **Resizable columns.** Drag the dividers between the folder list, the
  message list (Personal / NTS / Bulletins …) and the reading pane;
  double-click resets. Widths are remembered and kept inside the window.
- **Fixed:** Ctrl-click and Shift-click in the message list only opened the
  message, although the User Guide described them as add-to-selection and
  range select. They now select (Ctrl/⌘ toggles one row, Shift selects a
  range) without opening the message.

### Added (2026-10-06) — Forwarded Messages: delivery method, status and received time
- **Via column + filter.** Each message shows how it travelled — 📡 RF (VARA),
  🔗 NET/ROM, 🛰 AXIP, 🌐 Telnet, 📻 AX.25 or "Port N". Outbound sessions are
  now tagged from the BBS connect script (`C 2 COSCO` → port 2's driver in
  `bpq32.cfg`; `C <call>` → NET/ROM; VARA-session overlap as fallback) —
  ConnectLog only records incoming connects, so every outbound message was
  previously untagged and counted as RF. Connect scripts match
  case-insensitively (`c 2 GYBBBS`). Incoming ConnectLog matching now prefers
  the connect *before* the message. New `--bpq-cfg` and
  `--rescan-messages-days N` parser options.
- **Status + Received columns.** The parser follows each FBB exchange (offer →
  `FS` reply → transfer): ✅ accepted/delivered, ⛔ rejected (already held),
  ⏸ deferred, plus the UTC time the transfer finished and the delay after the
  offer. Status filter (Delivered / All offers / Rejected / Deferred); rejected
  rows load on demand, with totals from the API's new `status_counts`.
- **One row per partner.** `rf_messages` is keyed on (bid, direction, partner)
  so a bulletin sent to several hubs counts for each of them.
- **Counts are deliveries.** Hub tiles, summary card, hourly chart, station
  modals and the Propagation Report now count delivered messages only —
  previously every offer counted, including the ~70% rejected as duplicates.
- Migration: `sql/2026-10-06-rf-messages-delivery.sql`. API
  `?action=messages` gains `status=delivered|rejected`, `counts=1`, and a
  50,000-row limit; old calls behave as before.

### Changed (2026-10-05) — Rig Status, RF Power Monitor
- **Rig pages only with flrig.** `install.sh` leaves out Rig Status, RF Power
  Monitor, their nav links and the history poller when flrig is skipped, and
  writes `radio.enabled => false`. With flrig it now also installs
  `rig-history-poller.service`. Install Check and health-check follow suit.
- **Scan frequencies from bpq32.cfg.** The Rig page's scan card was a
  hard-coded list. It now reads the FLRIG `RADIO` block (new
  `includes/bpq-radio.php`, `vara-api.php` action `get_scan_freqs`): one row
  per time band, the current band (UTC) highlighted, mode and dwell per
  channel, and a "scan paused" note during a VARA keyboard session. Only
  frequencies/modes are returned, never other config lines. `radio.bpq_radio`
  picks a specific RADIO block. Install Check reports the block it finds.
- **TX power from the Rig page.** New TX Power card (flrig `rig.get_power` /
  `rig.set_power` / `rig.get_maxpwr`); changing it needs the sysop unlock,
  is limited by the radio's maximum or `radio.max_power`, read back and logged.
  `flrigCall()` now sends integers as `<i4>`.
- **Fixed:** the Rig page's 🔒 needed two clicks to open the password box;
  the active scan tile's band label was invisible in light mode. USER-MANUAL
  §10.7 named a non-existent `radio.power_switch` (it is `smartplug`).

### Security (2026-10-05) — Telnet daemon log
- **`bpq-telnet-daemon.py` no longer writes passwords to its log.** At DEBUG
  level the websockets library logged every WebSocket frame, so the
  password typed after BPQ's `password:` prompt (and part of an FBB-mode
  login) reached `logs/bpq-telnet-daemon.log`. The websockets logger now
  stays at INFO whatever the daemon's level, and a filter on the log
  handlers blanks every password the daemon receives (connect message,
  FBB login, the line typed after a `password:` prompt) as `[redacted]`,
  including escaped forms and tracebacks. The log file is created 640.
  The unused `bpq_login()` helper's raw-buffer dumps are DEBUG only.

### Security (2026-10-05) — Install Check and the admin pages
- **Install Check no longer has its own password.** `?pass=bpqcheck` was
  published in the docs, so it protected nothing. The page now runs only when
  the web server checked the admin login (the same rule as the Email Client
  APIs), and otherwise explains which config line is missing. The old
  `?pass=` is ignored.
- **Log Viewer, Firewall Status and System Audit asked for the BBS password
  and sent it in the URL** (`?password=…`), where it ends up in web-server
  logs. The check behind it never ran anyway: the three APIs looked for their
  config in `admin/` (`config.php` / `dashboard-config.php`), which never
  exists there. The prompt is gone; the APIs use the admin login check
  (`includes/web-login.php`), and the pages drop any password saved in the
  browser session.
- **Log Viewer read from the wrong folders.** Because it never found
  `config.php`, the web root and log folder resolved to `admin/` and most logs
  showed "File not found". It now reads `config.php` `paths` (default: the
  web root's `logs/`). System Audit now reads optional `ssl_domains` from
  `config.php` too.
- `fix-permissions.sh` and the installer's final sweep also set
  `db-config.php`, `bbs-config.php`, `nws-config.php`, `tprfn-config.php` and
  `bpqdash-config.php` to 640 when present (before: only `config.php`).
- New `SECURITY.md`: how to report a problem privately, and how to run the
  dashboard safely (HTTPS + admin login, IPv6 firewall, secrets and backups
  out of the web root). Linked from the README.

### Security (2026-10-04) — secure by default
- **Fresh installs now protect everything that acts as the station.** The
  installer (nginx and Apache) and both nginx templates put the admin login
  on the Email Client (page + `bbs-messages.php` + `message-storage.php`),
  NWS posting, Chat (page + API), and on writes to `station-storage.php`,
  `bpq-aprs.php` and `callsign-lookup.php` (reads stay public). Before,
  only `/admin/` and `install-check.php` had a login. The two-site template
  refuses these on the public site, as the live setup does.
- **The PHP checks too.** New `includes/web-login.php`: those endpoints
  refuse (403, `login_required`) unless the web server says it checked the
  login. On nginx that is `fastcgi_param BPQ_WEB_LOGIN $remote_user;` in
  the protected locations; nginx's own `REMOTE_USER` is not trusted,
  because nginx fills it from any `Authorization` header a visitor sends,
  even where nothing is checked. On Apache, `REMOTE_USER`. Never
  `PHP_AUTH_USER`. Behind `limit_except GET` only writes are accepted.
  CLI is exempt; `'require_web_login' => false` in config.php opts out.
- **Upgrading with your own web-server config:** add the login and the
  `BPQ_WEB_LOGIN` line (see the LOGIN section of `nginx-bpq-dashboard.conf`),
  or re-run `install.sh`, or those pages will refuse. Install Check has two
  new rows, *Login reaches PHP* and *Station-acting pages behind the login*.

### Security (2026-10-04)
- **APRS: the "sending needs the login" rule could be bypassed.** The web
  server only asks for the login on non-GET requests to `bpq-aprs.php`, but
  `sendmsg` read its JSON body whatever the method, so a GET with a body sent
  an APRS message as the station without a login. `sendmsg` is now POST-only
  (405 otherwise).
- `bpq-aprs.php` `sendmsg` no longer hard-codes a callsign and passcode: it
  uses `config.php` `aprs` `callsign` / `passcode` (optional `server`,
  default `rotate.aprs2.net:14580`), refuses to send when they're missing,
  `-1`, or the passcode doesn't match the callsign, rejects control
  characters and `| ~ {` in the text (a newline could inject a second
  packet), checks the recipient, and only sends after APRS-IS says
  "verified". The APRS page shows and filters by that callsign and greys
  out Send when sending isn't set up.
- **YAPP: received files were served to anyone, and could run.** Files the
  Telnet Client receives land in `yapp-files/` in the web root; every
  config served them with no login, a received `*.php` would have been run
  by PHP, and a received `.html`/`.svg` opened as a page on the dashboard's
  site. Now `/yapp-files/` needs the admin login (installer nginx + Apache,
  `nginx-bpq-dashboard.conf`) or the same access as `/ws/telnet`
  (`bpq-dashboard.conf`), never runs as PHP/CGI, and is always sent as a
  download (`Content-Disposition: attachment`, nosniff, sandbox CSP).
  `yapp_protocol.py` stores risky names as `name_ext.bin`; the Telnet page
  escapes the sender-supplied filename (it was inserted into the page as
  HTML). `bpq-telnet-daemon.py` also finds `/var/www/bpq-dashboard`.
  Apache installs now enable `mod_headers`.

### Fixed (2026-10-04)
- **Email Client: new mail hidden as "previously killed".** The killed list
  remembered message numbers only, for 90 days, but BPQ reuses numbers once
  its counter wraps (this station went past ~9999 back to 1 inside that
  window). New mail on a reused number was dropped on every Get Mail
  (e.g. #3453 from N4VAD). Kills now also record sender + subject, and an
  entry is ignored (and removed) when the message now using that number is
  a different one or is dated after the kill. Existing entries need no reset.
- **Email Client: "Invalid Command" on every message opened.** Opening a
  message sent `Y <n>` (Mark unread: `N <n>`) to set the BBS read flag; BPQ
  has no such command and refused it each time. Removed from the page and
  the `mark` action from `bbs-messages.php`, along with the Settings option
  "Mark read on BBS when opened". BPQ sets the read flag itself when the
  addressee reads a message (`R <n>`, which the body fetch does); read/unread
  in the Email Client stays local.
- **Email Client: bulletins in 📌 pinned groups were not saved and got
  purged.** Filing a bulletin into its `Bulletins - GROUP` folder was one
  `saveMessage` POST per message; `runWithConcurrency()` capped requests in
  flight, not per second, so a large Get Mail ran past nginx's `tprfn_api`
  limit and got 503s. The page never retried, the rows stayed unfiled, and
  the 14-day purge deleted them. Now `message-db.php` files bulletins into
  their existing group folder when they are archived; new bulk action
  `fileMessages` (`message-storage.php`) replaces per-message filing and
  "Move to folder"; `postToStorageApi()` retries 503/429; filings the server
  didn't confirm are retried on the next sweep; and the purge keeps an
  unfiled bulletin whose group is pinned.
  **Upgrading:** the first Get Mail after the update files any bulletins the
  server never confirmed. Bulletins already stored unfiled in a pinned group
  can be filed once (back up the two tables first; safe to repeat):
  ```sql
  UPDATE bpq_messages m
    JOIN bpq_msg_folders f ON f.name = CONCAT('Bulletins - ', UPPER(TRIM(m.to_call)))
                          AND f.keep_on_kill = 1
     SET m.folder_id = f.id
   WHERE m.msg_type = 'B' AND m.folder_id IS NULL;
  ```

### Security (2026-10-03)
- `bbs-messages.php` no longer writes the BBS password to `logs/bbs-messages.log`.
- Web-server configs (installer nginx + Apache, both templates) refuse BPQ Telnet/daemon/app logs, `*.cfg`, and stray `*.txt` in the web root; only `ConnectLog_*`/`CMSAccess_*` `.log` files stay readable.
- `vara-api.php`: changing or restoring the frequency requires the VARA login (sliding 1-hour session).
- `callsign-lookup.php`: `clear_cache` is POST-only.

### Docs
- User Guide: new "Which pages ask for a login" table; Chat, APRS sending, NWS posting, map saves documented as login-protected; corrected Chat commands, Telnet/FBB login, VARA restore, admin page paths, Install Check, keyboard shortcuts; dropped v1.5.12 "what's new" notes and other outdated items. PDF regenerated.

### Security
- **Admin pages could open without a login on some setups.** The pages and
  their APIs moved to `/admin/` in 1.5.12, but `bpq-dashboard.conf` still
  protected the old top-level names one by one, `nginx-bpq-dashboard.conf`
  (installed by `set-permissions.sh`) had no admin login at all, and
  `nginx-maintenance-block.conf` didn't match `/admin/`. All three now
  protect the whole `/admin/` folder and `install-check.php`; the
  two-site template also redirects them away from the site that has no
  login. Installs made with `install.sh` were already protected.
- **`admin/partners-api.php`** looked for `admin/data/partners.json` and
  `admin/bpqdash-config.php` after the move, so the Partners editor
  couldn't load and its password check never ran. It now uses the web
  root's `data/partners.json` and the BBS password from `config.php`
  (`bbs.pass`), sent in an `X-BBS-Password` header instead of the URL,
  refuses to open if that password isn't set, and saves atomically after
  the backup.

### Changed
- **`install-check.php`** finds the nginx site file by its `root` line
  instead of fixed names (the installer's `sites-enabled/bpq-dashboard`
  and custom names like `tprfn.conf` were reported as "No site config"),
  and adds a **"Admin folder behind the login"** check that fails when any
  server block serving the dashboard folder doesn't guard `/admin/` —
  exactly the second-vhost gap found on 2026-10-03.
  LINMAIL / LINCHAT now also pass when LinBPQ is started with `mail` /
  `chat` on its command line (and tolerate leading spaces / comments);
  TCPPORT and the optional LAN-only check show PASS instead of a warning
  with a stray "1"; fix commands show the real paths instead of
  `/var/www/<dashboard>`.
- **Maintenance page rebuilt** (`admin/bpq-maintenance.html`):
  - A box at the top checks every time the page opens whether the page,
    the Partners API and `install-check.php` can be opened without the
    admin login, and turns red if they can.
  - "Your install" fields (web root, LinBPQ folder, database name/user,
    site address) rewrite every command; Copy copies what's shown.
  - New sections: admin login and private-file tests, database &
    credentials (`db-config.php`), the three log parsers, the 📌
    keep-after-kill and message-text checks, rig-history-poller,
    vara-logger, updates/backups, install check, forms download,
    publishing check.
  - Removed what no longer applies: the four WaveNode sections and
    warnings (hardware retired; RF Power uses flrig), the NOAA format
    note, `restore-radio2.sh`, Windows-machine steps, the per-page nginx
    auth instructions, references to files that don't exist.
  - Fixed: 69 paths written as `/var/www/<dashboard>/…`, which the
    browser swallowed as an HTML tag (commands copied as `/var/www//…`);
    Copy buttons missing from the second half of the page; the copy
    fallback that never copied.
- `nginx-bpq-dashboard.conf`: removed a second `try_files` in the PHP block
  that made `nginx -t` fail with Debian's `fastcgi-php.conf` snippet.
- User Guide §19 and Manual §6/§11 describe the page and the `/admin/`
  login as they are now.

### Removed
- `admin_deploy__nav.html`, `admin_deploy_bpq-nav-loader.js` — byte-identical
  leftovers of `_nav.html` / `bpq-nav-loader.js`, referenced by nothing.

## [1.5.13] - 2026-09-26

First public release of 1.5.13. It includes the changes first packaged
on 2026-09-16 together with everything since.

### Added

- **`scripts/fetch-forms.sh` — message forms downloaded, not bundled.**
  The Email Client's "PKTNET Forms" button opens `pktnet-forms/index.html`.
  That folder is third-party work (TPRFN HTML Forms by N3MEL) and is no longer part of the repository: `install.sh`
  downloads it from the authors' repository
  (`https://github.com/N3MEL39/TPRFN_HTML_Forms`; override with
  `FORMS_REPO=`) when it's missing, and keeps an existing copy on
  upgrades. `install-check.php` warns if it's missing and shows the fix
  command. `LICENSES/README.md` and the bundled-jQuery notices were
  updated to match.
- **`LICENSE` (GPLv3) and `LICENSES/`** — the README already linked
  both, but neither existed.

- **Installation guide rewritten for newcomers** (`USER-MANUAL.md` §4).
  An 11-step guided-install walk-through: a table of every installer
  question with where to find each answer, download, run, read the
  summary, open, self-test, switch on services, optional settings,
  staying safe. Plus "Updating to a newer version" and a condensed manual
  install mirroring the installer. README quick install, §2 "What's New",
  §3 and §10.8 were updated to match, and the old `/var/www/html/bpq` path
  was replaced by `/var/www/bpq-dashboard` throughout the current docs.
- **`tools/prepublish-check.py` + `docs/PUBLISHING.md`** — scans exactly
  what Git would publish and blocks private keys/tokens, real-looking
  password values, a local `!` term list, and (with `--secrets-from DIR`)
  the live config's actual secrets, which are never printed. Warns on
  public IPs, real emails and non-`!` terms. The terms list lives in the
  gitignored `private/prepublish-terms.txt`.
- **APRS page and daemon made config-driven.** `bpq-aprs.html` now takes
  the home position/callsign from `station-info.php` (grid-square centre;
  was hard-coded exact coordinates and a town name) and uses CARTO
  basemaps without an API key (a hard-coded key was removed).
  `scripts/bpq-aprs-daemon.py` reads its APRS-IS login/passcode/filter
  from a new `config.php` `aprs` section (`passcode` -1 = receive-only;
  empty filter = 80 km around the station), and its cache dir from its own
  location (matching `bpq-aprs.php`). A real APRS-IS passcode was removed
  from the code.
- **Station-specific values moved into `config.php`** (phase 2 part B).
  New public-safe endpoint `station-info.php` (callsign, node, grid and
  the **grid-square centre** as the map position; never the exact
  lat/lon, email or secrets) and helper `includes/station-config.php`.
  RF Connections' home station/map, and the Email Client and Traffic
  page titles, now come from it instead of hard-coded K1AJD values.
  `network-api.php` reads the correlation hub from `station.hub`
  (empty = feature off). Python scripts take defaults from config via
  `bpq_db_config.load_config_section()`: VARA log (`paths.logs` +
  `logs.vara_file`), logs dir, and `paths.linbpq` for `WP.cfg` /
  `linmail.cfg`. `install-check.php` looks in `paths.linbpq` first. The
  template gains `station.hub`, `station.grid` and `paths.linbpq`; the
  systemd unit templates and `fix-permissions.sh` default to
  `/var/www/bpq-dashboard`.
- **nginx templates**: also block backup suffixes (`.bak-*`, `.bak.1`,
  …), `.sql` dumps and `SESSION-JOURNAL*` (the old rule only matched
  names ending in `.bak`).

- **Database credentials moved out of the code** into a local, gitignored
  `db-config.php` (template: `db-config.php.example`), falling back to
  `config.php`'s `db` section. `tprfn-db.php` (`tprfn_db_settings()`),
  `generate-report.php`, and the three parsers (via the new shared
  `scripts/bpq_db_config.py`) all read it. The live password is no longer
  hard-coded anywhere in the package. (Station deploy notes kept privately.)
- **`.gitignore`** — local config/credential files, `private/`, runtime
  data (logs, cache, data/stations, data/backups, archives), `*.bak*`.
- **`private/`** — station-specific files kept out of Git; `tprfn.conf`
  (live nginx config) moved here. `bpq-dashboard.conf` remains the
  public template.

- **`data/rf-connections-schema.sql` / `scripts/parse-vara-log.py` — new `rf_messages` table, Forwarded Messages moved server-side (Phase 3)** — The "Forwarded Messages" panel on `bpq-rf-connections.html` previously re-parsed the full lazy-loaded BBS log window for FA/FC message-proposal lines client-side, in every visitor's browser, on every page load and every 15-minute auto-refresh. `parse-vara-log.py` gained `build_forwarded_messages()` (regexes ported verbatim from the legacy JS `faMatch`/`fcMatch` patterns) and `upsert_message()`, writing into a new `rf_messages` table deduped on `(bid, direction)`. New `rf-connections-api.php` `?action=messages` endpoint serves it. `bpq-rf-connections.html` fetches from the API first (`fetchMessagesFromApi()`/`apiRowToMessage()`, `USE_MSG_API` flag) and only falls back to client-side BBS-log regex parsing if the API/table is unavailable — same graceful-degradation pattern as the Phase 1 sessions API. When the API succeeds, `parseBBSLog()` skips the FA/FC matching block entirely (the actual CPU saving), and message history is no longer capped by whatever BBS-log window the browser had lazy-loaded — the API returns full history regardless.

- **`scripts/parse-vara-log.py` — Channel Busy failures now detected** — The DB-backed parser previously had no way to classify a "Channel is busy" rejection (`status`/`failure_reason` stayed `no_data` or `superseded`) because it only ever read the VARA session log, never the BBS log, for failure classification. New `RE_BBS_CHANNEL_BUSY` regex + `build_channel_busy_lookup()` correlate the BBS log's `Sorry, Can't Connect - Channel is busy` rejection against failed sessions (±120s tolerance, same approach as the existing frequency correlation), overriding `failure_reason` to `channel_busy` in `upsert_session()`. `bpq-rf-connections.html`'s `apiRowToConnection()` now also maps the API's `failure_reason` field to the page's internal `failureType` at all (`FAILURE_REASON_MAP`) — previously dropped entirely, which meant the Failures card's Timeout/Channel Busy/No Data breakdown always read 0 on the DB-backed path even though the total failure count was correct.

### Removed

- `generate-propagation-report.py` (superseded by the in-page Propagation
  Report on RF Connections), `vara-analysis.sh` (superseded by RF
  Connections; its report file was never read), `bbs-fetch.exp` (BBS
  fetching is done in PHP by `bbs-messages.php`), root-level
  `vara-callsign-validator.py` (older duplicate of
  `scripts/vara-callsign-validator.py`), `visitor-log.php` (orphaned; the
  `index.php` / `rf-log.php` it hooks into don't exist). The
  `USER-MANUAL.md` §10.11 install steps for `vara-analysis.sh` were
  removed to match.

### Changed

- Both PDF manuals regenerated from the current Markdown (they predated
  the Traffic/System Logs DB migrations, muting, 📌 keep, and 14-day
  retention).

- **Bulletin retention: 14 days, pin-aware** (`message-db.php`,
  `scripts/purge-old-bulletins.php`, `bbs-messages.html`,
  `admin/bpq-maintenance.html`) — replaces "unfiled bulletins older than
  30 days". Every bulletin is auto-filed into its group folder, so the
  old rule effectively purged only Trash, and group folders grew forever.
  Now bulletins older than 14 days are deleted unless they're in a 📌
  pinned group or one of the user's own (non-`Bulletins - `) folders.
  Personal and NTS mail are unchanged (kept indefinitely). The policy is
  defined once in `msgdb_bulletin_purge_where()` and shared by the daily
  timer script and the Settings button. The script's `--dry-run` prints a
  per-folder breakdown. Before the keep migration is applied, it falls
  back to the old unfiled-only rule. The page prunes its localStorage
  copies on the same rule. Emptying Trash is now database-only for
  anything not in the last Get Mail listing (no BBS kill by a possibly
  reused message number). (Station deploy notes kept privately.)
- **Email Client: 📌 "keep after kill" folders** (`bbs-messages.html`,
  `message-db.php`, `message-storage.php`) — per-folder opt-in
  (`bpq_msg_folders.keep_on_kill`, toggled from a 📌 icon on each folder
  row except Trash). Killing a message filed in a pinned folder removes
  it from the BBS but keeps its database copy in the folder, stamped
  `bpq_messages.killed_on_bbs_at` and shown as "no longer on BBS".
  Unpinned folders are unchanged. Before a pinned message is killed, its
  body is fetched from BPQ if needed and saved first. Kill is refused on
  an already-kept copy, because BPQ reuses message numbers; Empty Trash
  removes kept copies database-only. New migration
  `sql/2026-09-26-message-keep-and-bodies.sql`; see
  the station's private deploy notes.
- **Email Client: message bodies persisted to the database** — new
  `saveBodies` action / `msgdb_save_bodies()`. Bodies fetched on preview
  or eager prefetch are now written to `bpq_messages.body`; previously
  they only went to browser `localStorage`, and the database archive was
  effectively headers-only. Includes a one-time, update-only backfill of
  bodies already cached in the browser.

- **`bpq-system-logs.html` migrated to DB-backed data** — Previously
  fetched and re-parsed up to 365 days / 100,000 lines of
  `log_YYMMDD_BBS.txt` client-side on every page load (`parseLogStats()`,
  ~480 lines of regex classification), plus three more separate
  fetch+parse passes for NodesRTT, RMS/CMSAccess logs, and TCP logs.
  New standalone parser `scripts/parse-system-logs.py` (kept separate
  from `parse-vara-log.py`, matching `parse-traffic-report.py`'s
  precedent) with six sub-parsers — `system`, `rms`, `tcp` (idempotent
  "since window" re-scans) and `nodesrtt`, `mheard`, `rtknown` (live
  snapshots, DELETE + re-INSERT every run since BPQ itself rewrites
  those three files with current state only). Ten new tables
  (`data/system-logs-schema.sql`): `sys_events`, `sys_station_daily`,
  `sys_internet_stations`, `rms_connections`, `rms_login_failures`,
  `tcp_events`, `net_nodes_rtt`, `net_mheard`, `net_rtknown`,
  `sys_logs_parser_state`. New `system-logs-api.php` (11 endpoints).
  **Scope is stats/charts only** — the raw log viewer and its
  search/filter UI keep reading the log files directly, unchanged, by
  design (millions of raw lines vs. thousands of classified events;
  the viewer was never the slow part). One row per classified event,
  not per raw line — same philosophy as `rf_messages` — with
  `sys_events.raw_line` populated only for `event_type='error'` so the
  Recent Errors list and "find in viewer" keep working. RMS sessions
  now get real per-station byte/duration attribution via Connect/
  Disconnect pairing, an improvement over the original (which summed
  bytes globally since the log's Disconnect line carries no callsign).
  To load older history once, see USER-MANUAL.md, "Updating to a newer
  version" (`parse-system-logs.py --backfill`).

- **`bpq-traffic.html` migrated to DB-backed data** — Previously fetched
  and parsed every `Traffic_YYMMDD.txt` file client-side on every page
  load. New `traffic_stats`/`traffic_parser_state` tables (own schema,
  not an extension of `rf_connections` — BPQ's traffic accounting
  covers every connection type, not just VARA HF), a new
  `scripts/parse-traffic-report.py` parser (5-minute cron, same cadence
  as `parse-vara-log.py`), and a new `traffic-api.php` endpoint. The
  page tries the DB-backed path first and falls back to legacy
  client-side file parsing if the API's unavailable. Deployed and
  verified live 2026-09-20 (see `docs/SESSION-JOURNAL.md`).

- **`bbs-messages.html` — mute individual bulletin distribution groups**
  — Each group under Bulletins in the sidebar (SITREP, WX, PKTNET, etc.)
  now has a 🔔 toggle; muting a group removes its row from the sidebar
  list entirely (not just its messages) and drops it from the umbrella
  Bulletins view and unread badge — aimed at trimming a long group list
  down to what you actually read. A "Muted bulletin groups" chip list
  in Settings is the way back: click a chip's ✕ to unmute (its sidebar
  row returns), or click its label to open that folder directly without
  unmuting. Display-only — BPQ still receives, stores, and forwards
  every muted group exactly as before; this doesn't touch BPQ32's own
  mailbox forwarding/distribution-area configuration, which is what
  actually controls what gets downloaded in the first place. Also worth
  knowing: any bulletin-group folder, muted or not, is exempt from the
  automatic 30-day bulletin purge (same rule as any other filed
  folder), so a muted group will keep accumulating in storage unless
  cleared out manually.

- **`bpq-rf-connections.html` — "TPRFN Hub Station Forwarding Partners" and "Messages To Be Forwarded by RF" merged into one card** — Both cards were keyed off the same partner list; each partner tile now shows last-connect status and its live FWD QUEUE pending-message count together instead of split across two cards.

- **`bpq-rf-connections.html` — Msgs Sent/Recv now reflect real message data, not a byte-count guess** — The top "RF Connections Status" card's `Msgs Sent`/`Msgs Recv` previously came from the MSG_THRESHOLD heuristic (>=175 bytes transferred on a connection = "probably a message"), while the Forwarded Messages panel already showed the real, BID-accurate count from actual message parsing — two different numbers answering the same question. `recalculateStats()` now overwrites the heuristic with real counts (also fixing the Hourly Chart's message bars/summary, which read the same `stats` fields) whenever BBS logs loaded successfully; the heuristic remains only as a fallback if they didn't, flagged with a small "(est.)" badge so it's clear when the number is a guess.

### Fixed

- **`install.sh` security**: it linked the web `logs/` folder to the
  *whole* LinBPQ folder (exposing `bpq32.cfg` and its passwords), and its
  web-server config lacked protection rules. It now links LinBPQ's `logs`
  subfolder and blocks code, data, SQL, config, backups, docs and non-log
  files under `/logs/` (nginx and Apache, both tested live).
- **`install.sh` admin protection**: the password rule matched the admin
  pages' old top-level names, so everything under `/admin/` (pages and
  APIs) was open. The whole `/admin/` folder is now protected, and the old
  URLs redirect.
- **`install.sh` completeness**: loads all 6 base schemas (was 3) plus the
  upgrade migrations; schedules the three log parsers
  (`/etc/cron.d/bpq-dashboard`) and `bulletin-retention.timer`; installs
  `python3-pymysql`, `-reportlab`, `-websockets` and `rsync`; writes
  `station.grid` (computed from lat/lon), `station.hub`, the `aprs`
  section and `paths.linbpq` into `config.php`; creates the cache
  subfolders and `data/partners.json`; downloads the APRS symbol sprites;
  sets PHP `max_execution_time` 90; fixes the vara-logger paths; and
  never copies `private/`, `.git` or the journal into the web root.
- **`install-check.php` false failures**: admin pages/APIs were checked at
  the top level; it checked long-renamed `dashboard-*.php` files and
  tables no schema creates; its daemon-path check compared against a
  literal placeholder; it required `logs/` to be writable; the optional
  watchdog/validator showed as failures; and APRS used old config keys.
  It now also checks the Python modules and the parser schedule.
- `vara-logger.service` / `vara-logger.sh` pointed at `/var/www/html/bpq`.

- `USER-MANUAL.md` §4.3 listed `station.call`; the key is
  `station.callsign`. The example coordinates are now generic (W1AW).

- **`msgdb_save_message()` blanked stored bodies on re-file** — filing a
  message whose body wasn't loaded in that browser (including rule-based
  auto-filing, which runs before bodies are fetched) overwrote the stored
  body with an empty string. Now keeps the existing body unless a new
  one is supplied.

- **`scripts/parse-system-logs.py` — snapshot poller (`net_nodes_rtt`/
  `net_mheard`/`net_rtknown`) failed with `DROP command denied to user
  'tprfn_app'@'localhost'`** — the three live-snapshot tables were
  cleared with `TRUNCATE TABLE` before each re-poll, which is DDL and
  requires the `DROP` privilege; a correctly-scoped app DB user
  (`SELECT`/`INSERT`/`UPDATE`/`DELETE` only) doesn't have that, by
  design. Switched to `DELETE FROM`, which only needs `DELETE` (already
  granted) and, as a side benefit, participates properly in the
  surrounding transaction — a failure partway through repopulating one
  of these tables now rolls back cleanly instead of leaving it empty
  (TRUNCATE's implicit-commit behavior meant a rollback couldn't undo
  it). No schema, API, or HTML changes needed — reproduced against a
  real least-privilege DB user before and after the fix.

- **`bpq-rf-connections.html` — Forwarded Messages panel (and TPRFN Hub
  Station tile counts) included messages carried over NET/ROM/AX.25 and
  Telnet, not just RF (VARA HF)** — `rf_messages` was populated purely
  from the BBS forwarding log's FA/FC lines, which record a proposal
  identically no matter which port carried it, and the partner callsign
  was stored with its SSID stripped — so e.g. `N3MEL-2` (a real VARA HF
  hub partner) and `N3MEL-7` (a NET/ROM node) both collapsed to the same
  `N3MEL` partner and were uncountable-apart. `scripts/parse-vara-log.py`
  now correlates every message against BPQ's `ConnectLog_YYMMDD.log`
  (`build_connect_mode_lookup()`/`lookup_mode_for_message()`, indexed by
  callsign with binary search — not a linear scan, which hung in
  practice against a full-history ConnectLog of ~250K events) and tags it
  with the medium that actually carried it (`VARA`/`NETROM`/`AX.25`/
  `TELNET`); `rf_messages` gets a new `medium` column
  (`sql/2026-09-21-rf-messages-medium.sql`); `getFilteredForwardedMessages()`
  filters to `medium === 'VARA'` (treating unknown/uncorrelated as "keep,
  not proven non-RF" so ConnectLog coverage gaps never hide real
  messages). Fixes every consumer of that shared function at once — the
  message table, hub station tiles, summary card, hourly chart, station
  modals, and Propagation Report. See
  USER-MANUAL.md, "Updating to a newer version", for the one-time backfill.

- **`bpq-rf-connections.html` — Hourly RF Connections & Messages chart
  overcounted messages from non-RF-forwarding-partner stations** — The
  chart's Msgs Sent/Recv totals were pulled from the full real-message
  set with no partner filter, so they could include traffic with
  stations outside the configured RF forwarding partner list (e.g.
  telnet-forwarded systems). Now filtered to configured RF forwarding
  partners only, matching the convention the per-partner tiles already
  used — chart and tiles now agree.

---

## [1.5.12] - 2026-08-30

### Added

- **bpq-telnet.html — YAPP Browse Files** — New 📂 Browse Files button in the YAPP modal Receive tab queries the BBS for available files and renders them as a clickable list. Click a file → automatically arms the receiver and sends `YAPP <filename>` to initiate the transfer. Works on local BPQ BBS and on remote BBSes you're connected to. Handles pagination (`--More--`), empty file areas, and filenames containing spaces. Sizes shown human-readable (B / KB / MB). Closes the last UX gap in the YAPP feature: users no longer need to know filenames in advance.

- **scripts/bpq-telnet-daemon.py — `yapp_list_files` WS action** — Issues `Files
` to the connected BBS, captures the response (suspending normal text passthrough so the listing doesn't spam the terminal), parses each line as `<filename> <size>`, and returns a structured `[{name, size}, ...]` array to the browser. Auto-sends space for pagination prompts. 10-second hard timeout; 1.5-second stability fallback. The parser tolerates filenames with spaces by taking the last whitespace-separated token as the size.

### Fixed

- **bbs-messages.php — bulletin/message fetch count-limiting sliced the wrong end of the list (BIG)** — All three count-limiting call sites (`fetchMessageListByType()`, `fetchAllLists()`, `fetchBulletins()`) assumed BPQ's L* listing commands return messages oldest-first and sliced from the end of the array to keep the newest `$count`. Verified against raw fetch logs that BPQ's actual output is newest-first — so the slice was keeping the *oldest* `$count` and silently discarding everything newer, every single fetch. This was the real cause of bulletins appearing to stop arriving for days at a time; it happened upstream of the database and browser entirely, so no amount of frontend or archive-layer fixing could have caught it. All four `array_slice(..., -$count)` calls changed to `array_slice(..., 0, $count)`; truncation-warning log text corrected to match (a truncated response is now correctly understood as missing the *oldest* entries, not the newest).

- **bbs-messages.html — bulletin Kill blocked on `_stale` messages, defeating the "already gone" handling meant to unstick them** — `actKill()`/`bulkKill()`'s safety gate (bulletins can only be killed once BPQ shows status `BF`, to avoid pulling one out of the outbound queue before it forwards) applied unconditionally, including to bulletins already confirmed missing from BPQ's own mailbox (`_stale`). That meant a stale bulletin's Kill request never reached the backend's "Not found" → `alreadyGone` handling — it was rejected client-side before the request was ever sent, so it could never actually be removed. Both gates now let a message through when `_stale` is true regardless of status; genuinely live, unforwarded bulletins are still blocked exactly as before.

- **bbs-messages.html — new-mail archiving could lose an entire fetch to a rate-limit collision with its own housekeeping** — `getMail()` fired a burst of concurrent folder-filing/auto-creation requests (`applyRulesToInboxes()`) at `message-storage.php` *before* the one call that actually persists the fetched batch to the database (`archiveFetchedMessages()`). Both share the same endpoint's nginx rate-limit budget; a large enough filing burst (e.g. a big bulletin-group delivery) could exhaust it, leaving the archive call to get rejected with no retry and no user-visible error — that entire batch of new mail then simply never existed in the database. Fixed by reordering (archive now runs first, claiming the budget before filing) and adding a single retry with backoff on a failed/non-OK archive response instead of silently dropping it.

- **bbs-messages.html — message sort assumed `bbs_number` only ever increases** — Every message-list sort (`mergeInbox()`, `mergeArchiveIntoInbox()`, both `currentFolderMessages()` sorts) ordered purely by `bbs_number DESC`, which silently breaks the moment BPQ's own message counter wraps around and starts again from a low number — old, large pre-wrap numbers then permanently outrank genuinely newer, small post-wrap ones. All four sort sites now key on a proper receipt timestamp (`_archivedAt` — sourced from the DB's `first_seen_at` for archived messages, or stamped at receipt time for freshly live-fetched ones) and only fall back to `bbs_number` when neither side has one. Both merge functions preserve a message's original `_archivedAt` across re-fetches rather than re-stamping it, so order stays stable across repeated Get Mail cycles.

### Changed

- **Light-mode CSS now covers all dashboard pages** — Eight admin/utility pages were previously dark-only and ignored the theme toggle. Each now defines a `[data-theme="light"]` block that redefines its CSS variables for light backgrounds with darker accent colors for proper contrast: firewall-status, log-viewer, system-audit, bpq-maintenance, bpq-vara, rig-status, bpq-telnet, rf-power-monitor. Two pages use Tailwind (rf-power-monitor) or other unique structures and got targeted utility-class overrides. Deliberate "stay dark" exceptions: the terminal panes in bpq-telnet and bpq-vara retain their green-on-black look since that's the conventional terminal aesthetic, and the rf-power-monitor's meter card retains its instrument-dark gradient since LED-style readouts work better dark. With this change, every page on the dashboard responds correctly to the day/night toggle.

- **firewall-api.php — column-index off-by-one fixed (BIG)** — The iptables parser was reading source from `$parts[7]` which is the OUT interface field (always `*` for INPUT chain rules). Real source address is at `$parts[8]`. Effect: every port was categorized as "ip-restricted" because the `strpos($source, '10.0.0.')` checks always failed, so Public/LAN-Only/Blocked summary cards all read 0. Fix: shift indices to `$parts[8]` (source) / `$parts[9]` (dest) / `$parts[10]+$parts[11]` (extra). Page now shows correct categorization and real source IPs in the rules table.

- **firewall-api.php / system-audit-api.php — sudoers documentation** — Updated comment blocks to reflect that both `fail2ban-client status` AND `fail2ban-client status *` rules are required. The wildcard `*` in sudoers matches ONE OR MORE args (not zero), so bare `status` (used to list all jails) needs its own rule. Without this, per-jail data was returning empty.

- **system-audit-api.php — SSL cert check now covers all configured domains** — The original check hardcoded a single domain. Operators with multiple Let's Encrypt certs (e.g. one for the public dashboard, one for an admin domain) were getting one cert monitored and the others silently expiring. The check now iterates a `$cfg['ssl_domains']` config array, or falls back to `$_SERVER['HTTP_HOST']` if not set. Each domain gets its own finding row so per-cert expiry is visible at a glance.

- **system-audit-api.php — openssl s_client calls now have 5-second timeouts** — Without an explicit timeout, openssl s_client can hang for 30+ seconds when a domain is unreachable, eventually triggering PHP-FPM's request_terminate_timeout and crashing the worker. Browser then saw "JSON.parse: unexpected character" because nginx received a connection reset with no body. Wrapped in `timeout 5 sh -c '...'` to guarantee the call returns within 5 seconds even if the network is hung. Also added RFC-1035 hostname validation on the domain string before passing to shell.

- **system-audit-api.php — nginx-stale-configs check now compares directories dynamically** — Previously hardcoded `^(default|tprfn\.conf)$` as the "not stale" filter, with remediation hardcoding specific filenames. Replaced with `array_diff(sites-available, sites-enabled, ['default'])` — actually computes which configs are present-but-not-symlinked. Remediation lists the real stale filenames at runtime instead of guessing. Works on any installation.

- **rig-status.html — error messages now config-aware** — Static "flrig offline" error no longer hardcodes `127.0.0.1` (stale after FLRIG migration). Catch block now displays the actual API error message dynamically rather than the placeholder text, so failures show useful info like "Cannot reach flrig at 192.168.1.50:12345".

---

## [1.5.11] - 2026-05-21

### Added

- **bpq-telnet.html — YAPP file transfer** — Binary file transfer via YAPP protocol (Yet Another Packet Protocol) and YAPP-C (FBB extension with checksum). New 📁 YAPP button next to Send opens a floating panel (non-blocking — terminal stays interactive). Receive tab arms an incoming-file watcher; downloaded files land in `/var/www/<dashboard>/yapp-files/` with the real filename from the HD packet (e.g. `20260521-000614-update-bpq` rather than a generic `.bin`). Download link in the panel reflects the proper name. Send tab picks a local file and pushes it via YAPP. Requires FBB-mode connection (port 8011 — transparent TCP, no telnet IAC) — the modal includes an "FBB Mode Required" warning with BPQ credential inputs and a "Switch to FBB Mode" button that reconnects via FBB and auto-logs in. Progress bar with KB/total updates in real time. Abort button cancels mid-transfer. 10 MB file size cap, filename sanitization, 120s no-progress timeout. **Verified end-to-end in production**: local 55-byte test transfer in ~3 seconds, and a real over-the-air 2,139-byte sysop-to-sysop transfer with neighboring BBS — receiving a bash script (`update-bpq`) cleanly through the YAPP protocol over packet radio.

- **scripts/yapp_protocol.py** — NEW transport-agnostic YAPP 1.1 state machine (~660 lines). Implements all packet types per WA7MBL spec and FBB YappC extension. Round-trip tested locally with both classic and YappC variants. Used by the telnet daemon to handle transfer state — sends RR after SI, parses HD for filename/size, negotiates YappC via RT (ACK 02 ACK), receives DT data blocks, ACKs EF with AF, handles ET (with checksum byte in YappC mode), responds with AT. Tolerates BPQ's quirk of sending classic-style EOT (`04 01`) even when YappC was negotiated. On successful receive, the on-disk file is renamed from `<timestamp>-pending.bin` to `<timestamp>-<real-filename-from-HD>` (sanitized: alphanumerics + dot/underscore/dash only, 80-char limit).

- **scripts/bpq-telnet-daemon.py — YAPP integration** — TelnetSession now routes incoming TCP bytes through the YAPP state machine when armed (instead of decoding as text). New WebSocket actions: `yapp_send` (file upload from browser as base64), `yapp_recv` (arm receiver), `yapp_abort`. Daemon emits `yapp_started`, `yapp_progress`, `yapp_complete`, `yapp_error` messages back to the browser. Verbose RX/TX hex byte logging during transfers for diagnostics. 10 MB transfer size cap. Auto-creates `/var/www/<dashboard>/yapp-files/` on startup.

- **scripts/bpq-telnet-daemon.py — FBB mode connection** — TelnetSession constructor accepts `fbb_mode`, `username`, `password` parameters. When `fbb_mode=True`, after TCP connect the daemon waits 300ms then sends `username\rpassword\r` for transparent FBB-mode authentication (required for YAPP — port 8011 on standard BPQ installs). IAC option-negotiation stripping is bypassed in FBB mode since it's a binary-clean TCP path. WebSocket `connect` action accepts `fbb`, `username`, `password` fields; `connected` response includes `fbb` flag. Outbound text commands use `\r` (not `\r\n`) line endings in FBB mode to avoid spurious LF bytes confusing BPQ.

- **bpq-maintenance.html — YAPP File Transfer section** — New ops section with 7 commands: list received files with sizes, filter daemon log for YAPP events, restart bpq-telnet, verify FBBPORT config, check listening ports, 30-day cleanup find command, and run the YAPP protocol self-test.

- **system-audit-api.php — bpq-telnet daemon check** — Auditor now checks bpq-telnet daemon health alongside bpq-vara/chat/aprs. Reports OK if active (no warning on stale heartbeat since telnet daemon only writes during active connections). Critical if not active.

- **system-audit-api.php — YAPP files directory monitor** — Counts files and total size in `/var/www/<dashboard>/yapp-files/`. Warns at 100 MB and 500 MB thresholds with cleanup suggestion using `find -mtime +30 -delete`.

### Changed

- **Version badges synced across all pages** — Bumped from v1.5.10 → v1.5.11 across all 18 dashboard pages. Pages that previously lacked a version badge (bpq-telnet, bpq-vara, firewall-status, log-viewer, rf-power-monitor, rig-status, system-audit, bpq-aprs, bpq-chat) now display one. Consistent purple-to-blue gradient pill styling on all badges.

- **Nav rename: BBS → Email** — The BBS nav link now reads "Email" since the page is a full-featured email client (NTS-aware inbox, custom folders, multi-select, forwarding visibility, address book). Page title also updated to "Email Client" from "BBS Mail". The internal `data-nav-page="bbs"` key is preserved so existing per-page nav highlighting continues to work.

- **Theme toggle now in shared nav** — Day/night theme button (🌙 / ☀️) added to the shared `_nav.html` between the local clock and the right-edge controls. Auto-appears on every page since they all load the shared nav. Uses the same `bpq-dark-mode` localStorage key and `data-theme` attribute pattern that existing per-page theme code uses, so pages with their own theme code continue to work — `bpq-nav-loader.js` only installs the central implementation if `window.toggleDarkMode` isn't already defined. Pages without their own theme code now get the central implementation, including OS-preference fallback via `prefers-color-scheme`.

- **`bbs-messages.html` dark mode** — Was the only one of the daily-driver pages without dark-mode CSS. Now uses a clean CSS-variables-flip override (`[data-theme="dark"]` redefines `--bg-page`, `--bg-panel`, `--text-strong` etc.), so the entire 3-column email client switches between light and dark cleanly. Inputs, panels, sidebar, and message list all adapt automatically.

- **Removed legacy duplicate navs from `bpq-aprs.html` and `bpq-chat.html`** — Both pages had a static `<div id="topbar">` legacy nav with hard-coded links (no Telnet/VARA/Rig/RF Power/Admin, said "BBS" instead of Email) that pre-dated the shared `_nav.html` system. The shared nav was loaded too, so users saw double nav bars. Removed the legacy block; pages now use only the shared nav like the rest. Also made the `applyTheme()` and clock-update functions null-safe for the legacy nav's removed DOM elements (`.theme-btn` and `#utcClock`), preventing the APRS map regression where the JavaScript error blocked `initMap()` from running.

- **bpq-maintenance.html — Health Check expanded to 8 daemons** — Was listing 5 (nginx, php8.3-fpm, bpq, vara-validator, bpq-vara). Added the 3 missing dashboard daemons: bpq-telnet (powers Telnet page + YAPP), bpq-chat (powers Chat page), bpq-aprs (powers APRS map data). Each has restart command, log path, and description.

- **install-check.php — page list complete** — Now verifies all 17 dashboard pages on a fresh install. Previously missing: bpq-telnet, bpq-vara, rig-status, rf-power-monitor. Renamed "BBS Messages" → "Email Client" and "Email Monitor" → "Message Monitor".

- **system-audit-api.php — SSL cert check now covers all configured domains** — The original check hardcoded a single domain. Operators with multiple Let's Encrypt certs (e.g. one for the public dashboard, one for an admin domain) were getting one cert monitored and the others silently expiring. The check now iterates a `$cfg['ssl_domains']` config array, or falls back to `$_SERVER['HTTP_HOST']` if not set. Each domain gets its own finding row so per-cert expiry is visible at a glance.

- **system-audit-api.php — openssl s_client calls now have 5-second timeouts** — Without an explicit timeout, openssl s_client can hang for 30+ seconds when a domain is unreachable, eventually triggering PHP-FPM's request_terminate_timeout and crashing the worker. Browser then saw "JSON.parse: unexpected character" because nginx received a connection reset with no body. Wrapped in `timeout 5 sh -c '...'` to guarantee the call returns within 5 seconds even if the network is hung. Also added RFC-1035 hostname validation on the domain string before passing to shell.

- **system-audit-api.php — nginx-stale-configs check now compares directories dynamically** — Previously hardcoded `^(default|tprfn\.conf)$` as the "not stale" filter, with remediation hardcoding specific filenames. Replaced with `array_diff(sites-available, sites-enabled, ['default'])` — actually computes which configs are present-but-not-symlinked. Remediation lists the real stale filenames at runtime instead of guessing. Works on any installation.

- **rig-status.html — error messages now config-aware** — Static "flrig offline" error no longer hardcodes `127.0.0.1` (stale after FLRIG migration). Generic text references config.php instead. Catch block now displays the actual API error message dynamically rather than the placeholder text, so failures show useful info like "Cannot reach flrig at 192.168.1.50:12345".

- **nws-dashboard.html — Convective panel now nationwide** — Previously scoped to NWS Norman OK only (which excluded all other WFOs and SPC's nationwide watches). The filter now matches purely on convective event type (Tornado / Severe Thunderstorm / Flash Flood Watches and Warnings) across all NWS offices. The Storm Prediction Center's nationwide watches are now included. Panel renamed from "Norman OK Convective" to "Severe Weather"; modal renamed from "Norman OK Convective Alerts" to "Severe Weather — Watches & Warnings". Each row's badge shows the actual issuing office (e.g. "Norman OK", "Mount Holly NJ", "Storm Prediction Center") with full sender name in the tooltip. SPC badges are purple, WFO badges are red. Built-in severity ranking: Warnings before Watches; Tornado before Severe Tstm before Flash Flood; within tier, newest first. Also added "Severe Thunderstorm Watch Statement" and "Tornado Watch Statement" to the event-type allowlist (SPC issues these as ongoing status updates for active watches).

### Removed

- **`hub-ops.html`** — Multi-station hub operations view deleted. The page was a vestigial admin tool no longer used. Cleaned up four references: `_nav.html` Admin dropdown link, `bpq-nav-loader.js` `ADMIN_KEYS` array, `install-check.php` page list, `bpq-maintenance.html` nginx auth path docs, and the redirect/auth-protection blocks from `bpq-dashboard.conf`. Admin dropdown now has 4 items: Maintenance, Firewall, Logs, Audit.

### Deployment notes (operator-only, not code changes)

- **FLRIG host moved** from local Wine instance to LAN host. Fix made in `/var/www/<dashboard>/config.php` `radio.flrig_host` — code in `vara-api.php` correctly reads this from config when present and falls back to `127.0.0.1` otherwise. `bpq32.cfg`'s `FLRIG ...:12345 HAMLIB=...:4532` line in `/path/to/linbpq/bpq32.cfg` may also need updating if VARA HF outbound is in use.

---

## [1.5.10] - 2026-05-20

### Added

- **bbs-messages.html — NTS as first-class inbox** — Traffic (T) messages now live in their own dedicated sidebar inbox alongside Personal (P) and Bulletins (B), rather than being combined with Personal. Auto-split happens at fetch time; any message identified as traffic (typeName === 'traffic' OR status flag contains 'T') routes to NTS automatically. Migration on page load moves any existing traffic out of personal into nts. The "Personal & Traffic" label became just "Personal" since traffic now has its own home.
- **bbs-messages.html — Custom mail folders** — Hybrid local folders for filing messages. Sidebar "My Folders" section with create/rename/delete via folder modal. Per-folder unread badge that matches built-in inbox behavior (hides at zero). Filed messages get a "▸ FolderName" chip after their subject. Deleting a populated folder returns its messages to their origin inbox rather than discarding them.
- **bbs-messages.html — Multi-select with checkboxes** — Checkbox column on every message row plus a master select-all checkbox in the list header (respects search filter, shows indeterminate state). Selection toolbar appears above the list when ≥1 message selected with bulk actions: Move to folder, Mark Read, Archive, Kill (with confirmation), Clear selection. Bulk Kill is serial to avoid BPQ telnet collisions.
- **bbs-messages.html — Preview-pane Move button** — File the currently-open message into a folder without using the multi-select flow. Dropdown shows existing folders, "+ New folder…" (auto-moves on create), and an "Unfile (return to inbox)" option for already-filed messages. Button label reflects current folder ("Move (FolderName) ▾").
- **bbs-messages.html — Body-derived address book** — Address book entries now use the proper reply address from the message body's `From:` line (e.g., `K7EK@K7EK.#NOKY.KY.USA.NOAM`) rather than the bare callsign from the listing row. New "Rescan bodies" button in the Address Book modal manually re-scans all cached message bodies. Retroactive scan also runs silently on every page load.
- **bbs-messages.html — Killed message tracking** — Messages you kill are remembered for 90 days so BPQ's eventually-consistent kill propagation can't redeliver them. New `bbs_v2_killed_set` localStorage key tracks `{ msgNumber: timestamp }`. Get Mail filters fetched results against the kill list. Preferences modal shows the current count with a "Forget killed list" button.
- **bbs-messages.html — Forwarding Activity** — New `↗ Forwarding Activity…` sidebar item between BBSes Seen and Settings. Shows recent outbound forwarding events from this BBS parsed from the daily BBS log: destination BBS, type (FA/FC), timestamp, sender/recipient/subject, BID, size. Time window selectable (1h to 7 days). Sidebar badge auto-refreshes every 5 minutes with the current 24-hour forward count.
- **bbs-messages.html — Per-message forwarding events** — When viewing any message that has a BID, the preview pane shows a "Forwarded by this BBS" panel below the body listing every destination BBS the message was relayed to, with timestamps and protocol (FA vs FC). Useful for NTS traffic handlers who need to demonstrate the message was relayed onward.
- **bbs-forwards.php** — NEW endpoint that parses BPQ's daily BBS log (typically `/var/www/<dashboard>/logs/log_YYMMDD_BBS.txt`) for FA (Forward Available) and FC (Forward Compressed) outbound events. Three actions: `list` (recent events with hours/limit filtering), `for_bid` (events for a specific BID across last 7 days), `stats` (24-hour summary). 30-second result cache; streams log file line-by-line for memory efficiency.

### Fixed

- **bbs-messages.html — Custom folder click handlers** — Three locations were building inline `onclick="moveSelectedToFolder(${JSON.stringify(name)})"` patterns. Because `JSON.stringify` produces double-quoted output and the outer `onclick=""` also uses double quotes, the rendered HTML prematurely closed the attribute and the click handler became a no-op. All three (bulk Move dropdown, sidebar folder nav, preview Move dropdown) now use `data-folder-name` attributes with `addEventListener` wiring.
- **bbs-messages.html — Folder badge counted total, not unread** — Custom folder badges in the sidebar were counting all messages in the folder rather than unread-only. Now matches Personal & Bulletins behavior: shows count of unread messages and hides entirely when all are read.
- **bbs-messages.html — Emoji rendering on Windows** — The 📁 (file folder) and 📩 (envelope with arrow) emoji didn't render in Firefox's font fallback on Windows, causing blank-looking buttons in the bulk-select toolbar and preview-pane toolbar. Replaced with text labels and a small ▸ triangle for folder iconography. Other emoji on the page render fine and are unchanged.
- **bbs-messages.html — Address book scan order** — Address book recording moved from before body prefetch to after, so `recordContact` can scan each message's body `From:` line. Previously contacts were recorded with just the bare callsign because bodies weren't loaded yet.

### Changed

- **bbs-messages.html — Storage keys** — New persistent keys: `bbs_v2_custom_folders`, `bbs_v2_killed_set`. Existing keys unchanged.
- **bbs-messages.html — Personal inbox semantics** — `inboxes.personal` now contains P-only messages (was P+T merged). Existing local state is migrated automatically on first page load after upgrade.

---

## [1.5.9] - 2026-05-20

### Added

- **bbs-messages.html — Email-client redesign (v2)** — Complete rewrite as a 3-column email-client UI replacing the old single-pane interface. Two auto-categorized inboxes: Personal & Traffic (P+T merged), and Bulletins (B). Sidebar with unread badges, archived/sent folders, address book, BBSes-seen, settings, and statistics.
- **bbs-messages.html — Auto-fetch timer** — Configurable interval (off / 1 / 5 / 15 / 30 / 60 min), pauses on backgrounded tabs, visible countdown chip. Defaults to 5 min.
- **bbs-messages.html — Full message actions** — Reply (auto-quotes original), Forward via BPQ's `SC` (Send Copy) command, Kill, Mark Unread, Archive (local), Properties (BPQ status decode).
- **bbs-messages.html — Address Book** — Auto-populated from personal/traffic message senders (bulletins excluded). Tracks first-seen, last-seen, message count, display name, notes. Searchable, sortable by recent/frequent/alphabetical. Click ✉ to compose to a contact.
- **bbs-messages.html — BBSes Seen list** — Separate book tracking BBS callsigns observed in routing fields. Sorted by activity.
- **bbs-messages.html — Compose autocomplete** — Dropdown suggests matching addresses as user types in the To field. Arrow-key navigation, Enter to select. Quick-pick chips above the input show six most recent contacts.
- **bbs-messages.php — Combined-session list_all** — New action that fetches Personal (LP), Traffic (LT), and Bulletins (LB) in a single BPQ telnet session. Replaces three separate sessions, eliminating session-cleanup races that caused intermittent "No password prompt" errors.
- **bbs-messages.php — Action handlers** — `forward` (via BPQ `SC`), `mark` (status flag), `kill` (delete), `list_personal`, `list_traffic`, `list_bulletins`, `list_all`.

### Fixed

- **bbs-messages.php — UTF-8 in json_encode** — Bulletin subjects from non-English BBSes contained bytes that weren't valid UTF-8, causing `json_encode()` to silently return `false` and emit a 0-byte HTTP response for any response containing such messages. All 13 `json_encode()` calls now use the `JSON_INVALID_UTF8_SUBSTITUTE` flag, which replaces bad bytes with the Unicode replacement character instead of failing.
- **bbs-messages.php — Missing Content-Type** — JSON responses were not setting `Content-Type: application/json` (only the password-management endpoint did). nginx defaulted them to `text/html`, which combined with gzip encoding caused some browsers to discard the response. Header is now set unconditionally before the action dispatcher.
- **bbs-messages.php — fclose() hang after Bye** — Removed and then re-added the 500ms `usleep` between sending `B` and `fclose($socket)` in `fetchAllLists()`. Without it, the orderly TCP shutdown blocked PHP-FPM workers waiting for the peer's FIN. The half-second sleep is functional, not cosmetic.
- **bbs-messages.html — Concurrent BPQ session collisions** — `Promise.all` parallel fetches and 5-wide body prefetch caused BPQ telnet to interleave responses or refuse new sessions. All list and body fetches are now serial. Added `safeFetchJson()` helper so empty/malformed responses surface as readable errors instead of bubbling `JSON.parse` exceptions.
- **bbs-messages.html — Forward command syntax** — Original `F <msgnum> <addr>` returned "Invalid Command" because BPQ Mail has no user-callable `F`. Replaced with `SC <msgnum> <addr>` (Send Copy) per BPQ documentation.
- **bbs-messages.html — Send action routing** — Compose POST was putting `action=send` in the URL query string, but the PHP POST handler reads `$action` from the JSON body. Moved to the body. Send/Reply/Forward all work end-to-end.
- **bbs-messages.html — Emoji rendering on Windows** — The 📁 (file folder) and 📩 (envelope with arrow) emoji didn't render in Firefox's font fallback on Windows, causing blank-looking buttons in the bulk-select toolbar and preview-pane toolbar. Replaced with text labels and a small ▸ triangle for folder iconography. Other emoji on the page (🗂 🗑 ✕ ↩ → ℹ etc.) render fine and are unchanged.

### Changed

- **nginx — fastcgi_buffering off for bbs-messages.php** — Added a dedicated location block disabling FastCGI buffering for the BBS Mail endpoint. Not strictly required (the real bug was the UTF-8 issue), but defends against future large-response buffer-truncation bugs and adds 120s read/send timeouts for telnet operations.
- **bbs-messages.html — localStorage keys** — Migrated to `bbs_v2_*` keyspace. Old `bbs_saved_messages` and related keys are untouched but no longer read. Clean-slate migration. New keys added for custom folders (`bbs_v2_custom_folders`) and address/BBS books.

---

## [1.5.5-patch2] - 2026-04-06

### Added

- **bpq-aprs.html — APRS Messaging modal** — Send/inbox two-way messaging. Compose tab with 67-char limit. Inbox for messages to YOURCALL-1. Reply button. Unread badge. Double-click marker or click list pre-fills callsign.
- **bpq-aprs.html — Full WX detail panel** — All APRS WX fields in imperial (°F, mph, inHg, inches). Wind direction as compass bearing. Both popup and detail panel updated.
- **bpq-aprs.html — Station Browser modal** — Categorized by Mobile/WX/Digi/iGate/Fixed/Object. Sorted by distance. Expandable rows with full details. Show on map / Message / aprs.fi links.
- **bpq-aprs.html — Distance from home station** — Haversine distance + compass bearing for all WX stations in popup, detail panel, browser summary and browser detail.
- **bpq-aprs.html — PHG/RNG circles** — ⭕ PHG toggle button. Parses PHGpppp and RNGnnnn from comments. Color-coded by station type. Excludes mobiles.
- **install-check.php — Post-installation troubleshooter** — 16 check categories: PHP, Nginx, HTML files, PHP files, Scripts, Data files, Directories, Config, Service files, Cron jobs, Log files, LinBPQ, Database, Network, Security. Password protected. Daemon heartbeat checks, cron race condition detection, malicious cron detection.

---

## [1.5.5-patch1] - 2026-04-05

### Added

- **bpq-aprs.html — Mobile track trails** — Solid blue polyline with position dots. 2-hour history. Toggle with Tracks button. Loads 12-hour server-side history from daemon on page load.
- **bpq-aprs.html — Digi path lines** — aprs.fi style: hover station to see green/blue/purple dashed lines to digipeaters and iGate. parseDigiPath() extracts used digis from path field.
- **bpq-aprs.html — Time filter** — ⏱ Last heard dropdown (1-12 hours). Filters markers, list, and track length simultaneously.
- **bpq-aprs-daemon.py — APRS-IS daemon** — Persistent Python daemon, stays connected 24/7. Writes stations/history/messages cache every 15s. Auto-reconnect. 12-hour track history server-side.
- **bpq-aprs.service — systemd service** — enabled, runs as www-data, auto-restart.

### Fixed

- **bpq-aprs-daemon — No packets bug** — APRS-IS requires vers NAME SPACE VERSION. "vers test" invalid. Fixed to "vers BPQ-Dashboard 1.0". Switched to rotate.aprs2.net.
- **bpq-aprs.php — Simplified** — Now cache-reader only, no direct APRS-IS connection.

---

## [1.5.5] - 2026-04-04

### Added

- **bbs-messages.html — Folder unread indicators** — Icon changes 📁→📬, folder name turns blue/bold with accent border, red unread count badge. Cleared when folder opened.
- **bbs-messages.html — Sort by column** — All 5 column headers clickable (#, Date, From, To, Subject). Toggle asc/desc with arrow indicators. Default Date ↓.
- **bbs-messages.html — Rule-matched highlighting** — Green border/background/text on rule-matched messages. ⚙ RuleName badge. Highlight cleared when message opened.
- **bbs-messages.html — Search feature** — Live search across Subject/From/To/Body/#/Date. Yellow match highlighting. N found counter. ✕ and Escape to clear.
- **bpq-aprs.html — New APRS dashboard page** — Leaflet map centered on Hephzibah GA with 150km radius. Station list, APRS messages panel, station detail overlay. Auto-refresh every 2 minutes.
- **bpq-aprs.php — APRS-IS backend** — Connects directly to noam.aprs2.net:14580, parses all packet types, caches stations. No BPQ32 APRSDIGI required.
- **APRS symbol sprites** — Two local PNG sprite sheets from hessu/aprs-symbols. Primary and alternate symbol tables. 24x24px symbols.
- **tprfn.conf — Extended timeouts** — bpq-aprs.php (60s) and bpq-chat.php (90s) location blocks added.

---

## [1.5.4-patch6] - 2026-04-04

### Fixed

- **bpq-chat — Who panel 171+ users** — who action was returning entire /U history. Fixed by advancing seq before sending /U so only the fresh response is returned.
- **bpq-chat — Who panel not updating** — startWhoRefresh() missing from guest and page-resume paths. Added to startReadOnlyPoll() and init check.
- **bpq-chat — renderWho() null crash** — whoEmpty div destroyed by innerHTML clear. Fixed to rebuild inline. Added null guard at top of renderWho().
- **bpq-chat — Join/leave regex** — corrected to match actual BPQ format (name after colon for joins).

---

## [1.5.4-patch5] - 2026-04-04

### Added

- **bpq-chat.html — Who Online panel** — Persistent right sidebar showing users grouped by topic. Your callsign highlighted blue, others green. Shows callsign, name, node, idle time. Auto-refreshes every 30 seconds. Manual ⟳ refresh button. Toggleable via Who Panel button. Hidden on mobile.

### Fixed

- **bpq-chat.html — Who panel duplicating users** — whoRefreshPending flag prevents same /U response parsed twice. Tighter detection — only triggers on N Station(s) connected: line. /U output suppressed from server terminal pane.

---

## [1.5.4-patch4] - 2026-04-04

### Fixed

- **bpq-chat.html — Double callsign in messages** — sendRoomMsg() and sendServerCmd() were echoing messages locally AND receiving BPQ's echo via poll causing duplicates (YOURCALLYOURCALL: text). Removed local echo — BPQ's echo is the single display source.
- **bpq-chat.html — /B closing entire chat** — /B is BPQ's full chat exit command. In a room tab /B now sends /T General (return to General topic, stay in chat) and closes the tab. /QUIT triggers full disconnect. /B in server pane retains standard BPQ behavior.

---

## [1.5.4-patch3] - 2026-04-04

### Added

- **bpq-chat.html — Auth system** — Auth modal on page load. Three levels: guest (read-only), user (own BPQ credentials), sysop (config.php). Guest mode shows orange banner, disables all send controls. Guest request modal opens mailto: pre-filled to sysop@example.com with callsign/name/note.
- **bpq-chat.php — Per-user credentials** — Non-sysop users can connect with their own BPQ callsign/password, appearing on network as themselves.

### Fixed

- **bpq-chat.php — config.php not loaded** — $BBS_USER undefined error fixed by loading config.php at top of file.
- **bpq-chat.php — phantom require_once** — Removed leftover bpq-chat-connect.php reference causing fatal error.

---

## [1.5.4-patch2] - 2026-04-04

### Added

- **bpq-chat.html — Split screen layout** — Complete redesign. Top pane shows chat server output (always active). Bottom pane shows room tabs. Draggable divider to resize split, touch-friendly. Each /T RoomName command opens a new tab automatically. Multiple rooms supported simultaneously with unread badges.
- **bpq-chat.html — Message routing** — Incoming messages automatically sorted to correct room tab or server pane based on [RoomName] prefix and topic join/leave patterns.
- **bpq-chat.html — Full BPQ command set** — Quick commands panel updated with all BPQ chat commands: /U /N /Q /T /P /A /E /Keepalive /ShowNames /Time /S /F /B /History. Prompt dialogs for /N, /Q, /History nn, /S CALL msg. Corrected /W to /U for Show Users.

---

## [1.5.4-patch1] - 2026-04-04

### Fixed

- **bpq-chat-daemon.py — persistent connection** — Replaced sock.settimeout with select.select() in reader_thread. Timeout exceptions were breaking the read loop causing disconnects.
- **bpq-chat — multiple daemon instances** — Removed pkill from PHP connect. Added fcntl single-instance lock to daemon. Systemd manages lifecycle.
- **bpq-chat — state file going stale** — Added heartbeat_thread() updating state file every 15s. PHP stale threshold raised to 60s.
- **bpq-chat — messages repeating** — Sequence-number tracking replaces timestamp/cookie approach. Daemon writes incrementing seq on each message. PHP tracks last seen seq per session server-side. Session ID passed in request body.
- **bpq-chat — JSON parse error on send** — PHP was writing to FIFO, daemon reading from JSON queue. Fixed PHP sendCommand() to write to chat-cmd-queue.json.
- **bpq-chat — command echo suppressed** — BPQ echoes sent commands back. Added filter for lines matching /^:\s*\//

---

## [1.5.4] - 2026-04-02

### Added

- **bpq-chat.html — BPQ Chat & Terminal client** — Full GUI chat client. Persistent Python daemon (bpq-chat-daemon.py) maintains telnet connection to BPQ node. PHP broker (bpq-chat.php) reads messages from JSON file and sends commands via FIFO pipe. Dark terminal theme, color-coded output, sound alerts, browser notifications, unread badge, quick commands panel, export log, day/night theme toggle.
- **Chat nav link** — bpq-chat.html added to navigation bar on all dashboard pages.

### Changed

- **Version bump to v1.5.4** — All dashboard pages updated from v1.5.3 to v1.5.4.

---

## [1.5.3-patch16] - 2026-04-02

### Fixed

- **visitor-log.php — tprfn-network-map logging** — Visits to YOUR-TPRFN-HUB were not being recorded. Fixed by adding 'tprfn-index-log.php' and 'tprfn-network-map' to the allowed pages list, and adding page name resolver (tprfn-index-log.php → tprfn-network-map). Root cause was the @ error suppressor hiding the write result during debugging — logging was actually working after the allowed list fix was applied.

---

## [1.5.3-patch15] - 2026-03-31

### Fixed

- **callsign-lookup.php — QRZ.com primary lookup** — Archived version was outdated (callook.info + HamDB). Live version on the live server uses QRZ.com as primary with callook.info fallback. Updated both archives with live 876-line version. Lookup confirmed working — browser cache was causing apparent failures. Hard refresh resolved all callsigns except N4DGE (not in QRZ database).

---

## [1.5.3-patch14] - 2026-03-31

### Fixed

- **bbs-messages.html — iOS Safari portrait blank screen** — Viewport meta tag was missing `maximum-scale=1.0, user-scalable=no`. Without these iOS Safari applied its own scaling, reporting `window.innerWidth` larger than physical screen width, preventing the `@media (max-width:767px)` mobile layout from triggering. Fixed to match all other dashboard pages. Also added full iOS Safari height chain: `100svh`/`100dvh`/`100vh` cascade, `@supports (-webkit-touch-callout:none)` detection, `-webkit-fill-available`, `-webkit-overflow-scrolling:touch` on scroll containers, and `viewport-fit=cover` for notch/safe area support.

---

## [1.5.3-patch13] - 2026-03-30

### Fixed

- **Visitor tracking restored** — nginx dual-domain reconfiguration broke visitor logging on both domains. Created `tprfn-index-log.php` wrapper to log TPRFN Network Map visits (index.php is pure HTML, cannot include PHP directly). Restored nginx rewrite rules on `YOUR-DASHBOARD-DOMAIN` to route through `tprfn-rf-log.php`. Both `YOUR-TPRFN-HUB` and `YOUR-DASHBOARD-DOMAIN` visits now tracked in visitor-log.php.

---

## [1.5.3-patch12] - 2026-03-30

### Fixed

- **bbs-messages.html — Infinite recursion on Get Mail** — Mobile responsive patch used JS wrapper functions (`const _origX = X; function X() { _origX()... }`) causing infinite recursion. Fixed by injecting mobile sync calls directly into existing function bodies.
- **bbs-messages.html — Folders wiped on reload** — `loadSavedFromServer()` was replacing the local folder array with the server's list (`['Saved']`), wiping all user-created folders on every page load when server storage mode was active. Fixed to merge local + server folders using Set (no duplicates).
- **bbs-messages.html — Folder list clipping** — With 18 folders the sidebar and save picker overflowed. Added `overflow-y:auto` scroll to `#folderList` and `max-height:280px` to save picker.
- **bbs-messages.html — Wrong localStorage key in deleteFolder** — `persist('bbs_saved', ...)` corrected to `persist('bbs_saved_messages', ...)` in three places.
- **bbs-messages.html — Save picker not updating on folder create** — `createFolder()` now calls `renderSaveFolderList()` to keep save picker in sync.
- **network-api.php — rename() warnings** — `cache/` directory was missing. Fix: `sudo mkdir -p /var/www/<dashboard>/cache && sudo chown -R www-data:www-data /var/www/<dashboard>/cache`.

### Added

- **bbs-messages.html — Rules Test button** — 🔍 Test button in rules modal tests rule against currently loaded inbox, shows match count and preview.
- **bbs-messages.html — Msg # field in rules** — Added message number as a matchable field in the rules engine.

---

## [1.5.3-patch11] - 2026-03-29

### Added

- **tprfn.conf — Dual domain nginx config** — Complete nginx config serving both YOUR-TPRFN-HUB (TPRFN Network Map) and YOUR-DASHBOARD-DOMAIN (BPQ Dashboard) from /var/www/<dashboard>/. YOUR-DASHBOARD-DOMAIN root serves bpq-rf-connections.html. All BPQ Dashboard URLs on YOUR-TPRFN-HUB redirect 301 to YOUR-DASHBOARD-DOMAIN. All original security rules (bot blocking, rate limiting, headers, directory protection) preserved and applied to both domains. Port 514 syslog unaffected.

---

## [1.5.3-patch10] - 2026-03-29

### Added

- **bpq-rf-connections.html — GitHub download banner** — Deep space themed banner between nav and dashboard with animated stars, feature pill badges (RF Analytics, BBS Client, Storm Monitor, Prop Scheduler), and a "Download Free" button linking to https://github.com/bpq-dashboard/bpq-dashboard. Dismissible with × button that saves preference to localStorage.

---

## [1.5.3-patch9] - 2026-03-29

### Fixed

- **bbs-messages.html — Signature not appending** — `buildBody()` now re-reads localStorage as fallback when `signature.text` is empty in memory. `saveSig()` warns if text is empty while enabled.
- **bbs-messages.html — Full mobile responsive layout** — At <768px switches to single-pane app layout with bottom tab bar (Inbox/Message/Folders), slide transitions, touch-friendly rows, sheet-style modals, and mobile bulk select. Desktop three-pane layout unchanged.
- **visitor-log.php — PHP syntax error breaking bpq-rf-connections.html** — Bcrypt hash was truncated by shell `$` expansion during injection, leaving VIEWER_PASSWORD_HASH define unterminated. Fixed with Python. Also fixed placeholder check that was replaced with real hash causing perpetual "not configured" error.

### Added

- **GitHub repository** — Full project published at https://github.com/bpq-dashboard/bpq-dashboard (83 files).

---

## [1.5.3-patch8] - 2026-03-27

### Added

- **bbs-messages.html — Message Rules Engine** — Full email-client-style rules engine for auto-filing messages. Rules match on From/To/Subject using contains/starts-with/equals operators. First matching rule wins. Messages are fetched, saved to the target folder, and removed from Inbox automatically. Rules run silently after every Get Mail and on demand via Apply Rules Now. Sidebar folder badges show blue unread count when rules file new messages; badge clears when folder is opened. Rules manager (⚙ toolbar button) supports add, enable/disable toggle, priority reorder, delete. Rules persisted in `localStorage` as `bbs_rules`. Unread counts persisted as `bbs_unread`.

---

## [1.5.3-patch7] - 2026-03-27

### Changed

- **bbs-messages.html — Full Thunderbird-style redesign** — Complete rebuild from 2,533 lines (purple gradient, modal-based) to 1,738 lines. Three-pane Thunderbird layout: folder sidebar, message list with draggable resize handle, inline preview pane. IBM Plex Sans/Mono fonts. Dark terminal theme with 🌙/🌑 day/night toggle persisted in localStorage. Auto-login via session + remembered hash. Multi-select mode with bulk save-to-folder and bulk delete. All original functionality preserved: auth, compose, reply, bulletins, address book, folder management, server/browser storage.

### Fixed

- **bbs-messages.html — Auth action names** — New page was sending `action:'setupPassword'`/`action:'verifyPassword'` but PHP expects `authAction:'setup'`/`authAction:'verify'`/`authAction:'checkAuth'` (POST). Fixed to match backend.
- **bbs-messages.html — localStorage key mismatch** — Old page used `bbs_saved_messages`; new page was using `bbs_saved`. Fixed so existing saved messages are immediately visible.
- **bbs-messages.html — Server storage URL and actions** — Corrected to `./message-storage.php` with `?action=messages` and `?action=folders` (separate endpoints matching old page).

---

## [1.5.3-patch6] - 2026-03-26

### Fixed

- **connect-watchdog.py — subprocess NameError crashing script** — `apply_enabled_change()` used `subprocess` and `time` directly but neither was in the top-level imports — only imported locally inside other functions. Every BPQ restart attempt caused `NameError: name 'subprocess' is not defined`, silently crashing the script and halting all log output. Added `import subprocess` and `import time` to top-level imports. BPQ restart on pause and restore now confirmed working end-to-end.

---

## [1.5.3-patch5] - 2026-03-26

### Added

- **connect-watchdog.py — BPQ restart on pause and restore** — `Enabled=0/1` changes to linmail.cfg have no effect until BPQ reloads its config. Added `restart_bpq()` function (stop/wait 3s/start via systemctl) called only when `Enabled` actually changes — not on every failure count update. Added `bpq_stop_cmd` / `bpq_start_cmd` to CONFIG. Full watchdog flow now complete: detect → write Enabled=0 → restart BPQ → notify → restore after 4h → write Enabled=1 → restart BPQ → notify.

---

## [1.5.5-patch2] - 2026-04-06

### Added

- **bpq-aprs.html — APRS Messaging modal** — Send/inbox two-way messaging. Compose tab with 67-char limit. Inbox for messages to YOURCALL-1. Reply button. Unread badge. Double-click marker or click list pre-fills callsign.
- **bpq-aprs.html — Full WX detail panel** — All APRS WX fields in imperial (°F, mph, inHg, inches). Wind direction as compass bearing. Both popup and detail panel updated.
- **bpq-aprs.html — Station Browser modal** — Categorized by Mobile/WX/Digi/iGate/Fixed/Object. Sorted by distance. Expandable rows with full details. Show on map / Message / aprs.fi links.
- **bpq-aprs.html — Distance from home station** — Haversine distance + compass bearing for all WX stations in popup, detail panel, browser summary and browser detail.
- **bpq-aprs.html — PHG/RNG circles** — ⭕ PHG toggle button. Parses PHGpppp and RNGnnnn from comments. Color-coded by station type. Excludes mobiles.
- **install-check.php — Post-installation troubleshooter** — 16 check categories: PHP, Nginx, HTML files, PHP files, Scripts, Data files, Directories, Config, Service files, Cron jobs, Log files, LinBPQ, Database, Network, Security. Password protected. Daemon heartbeat checks, cron race condition detection, malicious cron detection.

---

## [1.5.5-patch1] - 2026-04-05

### Added

- **bpq-aprs.html — Mobile track trails** — Solid blue polyline with position dots. 2-hour history. Toggle with Tracks button. Loads 12-hour server-side history from daemon on page load.
- **bpq-aprs.html — Digi path lines** — aprs.fi style: hover station to see green/blue/purple dashed lines to digipeaters and iGate. parseDigiPath() extracts used digis from path field.
- **bpq-aprs.html — Time filter** — ⏱ Last heard dropdown (1-12 hours). Filters markers, list, and track length simultaneously.
- **bpq-aprs-daemon.py — APRS-IS daemon** — Persistent Python daemon, stays connected 24/7. Writes stations/history/messages cache every 15s. Auto-reconnect. 12-hour track history server-side.
- **bpq-aprs.service — systemd service** — enabled, runs as www-data, auto-restart.

### Fixed

- **bpq-aprs-daemon — No packets bug** — APRS-IS requires vers NAME SPACE VERSION. "vers test" invalid. Fixed to "vers BPQ-Dashboard 1.0". Switched to rotate.aprs2.net.
- **bpq-aprs.php — Simplified** — Now cache-reader only, no direct APRS-IS connection.

---

## [1.5.5] - 2026-04-04

### Added

- **bbs-messages.html — Folder unread indicators** — Icon changes 📁→📬, folder name turns blue/bold with accent border, red unread count badge. Cleared when folder opened.
- **bbs-messages.html — Sort by column** — All 5 column headers clickable (#, Date, From, To, Subject). Toggle asc/desc with arrow indicators. Default Date ↓.
- **bbs-messages.html — Rule-matched highlighting** — Green border/background/text on rule-matched messages. ⚙ RuleName badge. Highlight cleared when message opened.
- **bbs-messages.html — Search feature** — Live search across Subject/From/To/Body/#/Date. Yellow match highlighting. N found counter. ✕ and Escape to clear.
- **bpq-aprs.html — New APRS dashboard page** — Leaflet map centered on Hephzibah GA with 150km radius. Station list, APRS messages panel, station detail overlay. Auto-refresh every 2 minutes.
- **bpq-aprs.php — APRS-IS backend** — Connects directly to noam.aprs2.net:14580, parses all packet types, caches stations. No BPQ32 APRSDIGI required.
- **APRS symbol sprites** — Two local PNG sprite sheets from hessu/aprs-symbols. Primary and alternate symbol tables. 24x24px symbols.
- **tprfn.conf — Extended timeouts** — bpq-aprs.php (60s) and bpq-chat.php (90s) location blocks added.

---

## [1.5.4-patch6] - 2026-04-04

### Fixed

- **bpq-chat — Who panel 171+ users** — who action was returning entire /U history. Fixed by advancing seq before sending /U so only the fresh response is returned.
- **bpq-chat — Who panel not updating** — startWhoRefresh() missing from guest and page-resume paths. Added to startReadOnlyPoll() and init check.
- **bpq-chat — renderWho() null crash** — whoEmpty div destroyed by innerHTML clear. Fixed to rebuild inline. Added null guard at top of renderWho().
- **bpq-chat — Join/leave regex** — corrected to match actual BPQ format (name after colon for joins).

---

## [1.5.4-patch5] - 2026-04-04

### Added

- **bpq-chat.html — Who Online panel** — Persistent right sidebar showing users grouped by topic. Your callsign highlighted blue, others green. Shows callsign, name, node, idle time. Auto-refreshes every 30 seconds. Manual ⟳ refresh button. Toggleable via Who Panel button. Hidden on mobile.

### Fixed

- **bpq-chat.html — Who panel duplicating users** — whoRefreshPending flag prevents same /U response parsed twice. Tighter detection — only triggers on N Station(s) connected: line. /U output suppressed from server terminal pane.

---

## [1.5.4-patch4] - 2026-04-04

### Fixed

- **bpq-chat.html — Double callsign in messages** — sendRoomMsg() and sendServerCmd() were echoing messages locally AND receiving BPQ's echo via poll causing duplicates (YOURCALLYOURCALL: text). Removed local echo — BPQ's echo is the single display source.
- **bpq-chat.html — /B closing entire chat** — /B is BPQ's full chat exit command. In a room tab /B now sends /T General (return to General topic, stay in chat) and closes the tab. /QUIT triggers full disconnect. /B in server pane retains standard BPQ behavior.

---

## [1.5.4-patch3] - 2026-04-04

### Added

- **bpq-chat.html — Auth system** — Auth modal on page load. Three levels: guest (read-only), user (own BPQ credentials), sysop (config.php). Guest mode shows orange banner, disables all send controls. Guest request modal opens mailto: pre-filled to sysop@example.com with callsign/name/note.
- **bpq-chat.php — Per-user credentials** — Non-sysop users can connect with their own BPQ callsign/password, appearing on network as themselves.

### Fixed

- **bpq-chat.php — config.php not loaded** — $BBS_USER undefined error fixed by loading config.php at top of file.
- **bpq-chat.php — phantom require_once** — Removed leftover bpq-chat-connect.php reference causing fatal error.

---

## [1.5.4-patch2] - 2026-04-04

### Added

- **bpq-chat.html — Split screen layout** — Complete redesign. Top pane shows chat server output (always active). Bottom pane shows room tabs. Draggable divider to resize split, touch-friendly. Each /T RoomName command opens a new tab automatically. Multiple rooms supported simultaneously with unread badges.
- **bpq-chat.html — Message routing** — Incoming messages automatically sorted to correct room tab or server pane based on [RoomName] prefix and topic join/leave patterns.
- **bpq-chat.html — Full BPQ command set** — Quick commands panel updated with all BPQ chat commands: /U /N /Q /T /P /A /E /Keepalive /ShowNames /Time /S /F /B /History. Prompt dialogs for /N, /Q, /History nn, /S CALL msg. Corrected /W to /U for Show Users.

---

## [1.5.4-patch1] - 2026-04-04

### Fixed

- **bpq-chat-daemon.py — persistent connection** — Replaced sock.settimeout with select.select() in reader_thread. Timeout exceptions were breaking the read loop causing disconnects.
- **bpq-chat — multiple daemon instances** — Removed pkill from PHP connect. Added fcntl single-instance lock to daemon. Systemd manages lifecycle.
- **bpq-chat — state file going stale** — Added heartbeat_thread() updating state file every 15s. PHP stale threshold raised to 60s.
- **bpq-chat — messages repeating** — Sequence-number tracking replaces timestamp/cookie approach. Daemon writes incrementing seq on each message. PHP tracks last seen seq per session server-side. Session ID passed in request body.
- **bpq-chat — JSON parse error on send** — PHP was writing to FIFO, daemon reading from JSON queue. Fixed PHP sendCommand() to write to chat-cmd-queue.json.
- **bpq-chat — command echo suppressed** — BPQ echoes sent commands back. Added filter for lines matching /^:\s*\//

---

## [1.5.4] - 2026-04-02

### Added

- **bpq-chat.html — BPQ Chat & Terminal client** — Full GUI chat client. Persistent Python daemon (bpq-chat-daemon.py) maintains telnet connection to BPQ node. PHP broker (bpq-chat.php) reads messages from JSON file and sends commands via FIFO pipe. Dark terminal theme, color-coded output, sound alerts, browser notifications, unread badge, quick commands panel, export log, day/night theme toggle.
- **Chat nav link** — bpq-chat.html added to navigation bar on all dashboard pages.

### Changed

- **Version bump to v1.5.4** — All dashboard pages updated from v1.5.3 to v1.5.4.

---

## [1.5.3-patch16] - 2026-04-02

### Fixed

- **visitor-log.php — tprfn-network-map logging** — Visits to YOUR-TPRFN-HUB were not being recorded. Fixed by adding 'tprfn-index-log.php' and 'tprfn-network-map' to the allowed pages list, and adding page name resolver (tprfn-index-log.php → tprfn-network-map). Root cause was the @ error suppressor hiding the write result during debugging — logging was actually working after the allowed list fix was applied.

---

## [1.5.3-patch15] - 2026-03-31

### Fixed

- **callsign-lookup.php — QRZ.com primary lookup** — Archived version was outdated (callook.info + HamDB). Live version on the live server uses QRZ.com as primary with callook.info fallback. Updated both archives with live 876-line version. Lookup confirmed working — browser cache was causing apparent failures. Hard refresh resolved all callsigns except N4DGE (not in QRZ database).

---

## [1.5.3-patch14] - 2026-03-31

### Fixed

- **bbs-messages.html — iOS Safari portrait blank screen** — Viewport meta tag was missing `maximum-scale=1.0, user-scalable=no`. Without these iOS Safari applied its own scaling, reporting `window.innerWidth` larger than physical screen width, preventing the `@media (max-width:767px)` mobile layout from triggering. Fixed to match all other dashboard pages. Also added full iOS Safari height chain: `100svh`/`100dvh`/`100vh` cascade, `@supports (-webkit-touch-callout:none)` detection, `-webkit-fill-available`, `-webkit-overflow-scrolling:touch` on scroll containers, and `viewport-fit=cover` for notch/safe area support.

---

## [1.5.3-patch13] - 2026-03-30

### Fixed

- **Visitor tracking restored** — nginx dual-domain reconfiguration broke visitor logging on both domains. Created `tprfn-index-log.php` wrapper to log TPRFN Network Map visits (index.php is pure HTML, cannot include PHP directly). Restored nginx rewrite rules on `YOUR-DASHBOARD-DOMAIN` to route through `tprfn-rf-log.php`. Both `YOUR-TPRFN-HUB` and `YOUR-DASHBOARD-DOMAIN` visits now tracked in visitor-log.php.

---

## [1.5.3-patch12] - 2026-03-30

### Fixed

- **bbs-messages.html — Infinite recursion on Get Mail** — Mobile responsive patch used JS wrapper functions (`const _origX = X; function X() { _origX()... }`) causing infinite recursion. Fixed by injecting mobile sync calls directly into existing function bodies.
- **bbs-messages.html — Folders wiped on reload** — `loadSavedFromServer()` was replacing the local folder array with the server's list (`['Saved']`), wiping all user-created folders on every page load when server storage mode was active. Fixed to merge local + server folders using Set (no duplicates).
- **bbs-messages.html — Folder list clipping** — With 18 folders the sidebar and save picker overflowed. Added `overflow-y:auto` scroll to `#folderList` and `max-height:280px` to save picker.
- **bbs-messages.html — Wrong localStorage key in deleteFolder** — `persist('bbs_saved', ...)` corrected to `persist('bbs_saved_messages', ...)` in three places.
- **bbs-messages.html — Save picker not updating on folder create** — `createFolder()` now calls `renderSaveFolderList()` to keep save picker in sync.
- **network-api.php — rename() warnings** — `cache/` directory was missing. Fix: `sudo mkdir -p /var/www/<dashboard>/cache && sudo chown -R www-data:www-data /var/www/<dashboard>/cache`.

### Added

- **bbs-messages.html — Rules Test button** — 🔍 Test button in rules modal tests rule against currently loaded inbox, shows match count and preview.
- **bbs-messages.html — Msg # field in rules** — Added message number as a matchable field in the rules engine.

---

## [1.5.3-patch11] - 2026-03-29

### Added

- **tprfn.conf — Dual domain nginx config** — Complete nginx config serving both YOUR-TPRFN-HUB (TPRFN Network Map) and YOUR-DASHBOARD-DOMAIN (BPQ Dashboard) from /var/www/<dashboard>/. YOUR-DASHBOARD-DOMAIN root serves bpq-rf-connections.html. All BPQ Dashboard URLs on YOUR-TPRFN-HUB redirect 301 to YOUR-DASHBOARD-DOMAIN. All original security rules (bot blocking, rate limiting, headers, directory protection) preserved and applied to both domains. Port 514 syslog unaffected.

---

## [1.5.3-patch10] - 2026-03-29

### Added

- **bpq-rf-connections.html — GitHub download banner** — Deep space themed banner between nav and dashboard with animated stars, feature pill badges (RF Analytics, BBS Client, Storm Monitor, Prop Scheduler), and a "Download Free" button linking to https://github.com/bpq-dashboard/bpq-dashboard. Dismissible with × button that saves preference to localStorage.

---

## [1.5.3-patch9] - 2026-03-29

### Fixed

- **bbs-messages.html — Signature not appending** — `buildBody()` now re-reads localStorage as fallback when `signature.text` is empty in memory. `saveSig()` warns if text is empty while enabled.
- **bbs-messages.html — Full mobile responsive layout** — At <768px switches to single-pane app layout with bottom tab bar (Inbox/Message/Folders), slide transitions, touch-friendly rows, sheet-style modals, and mobile bulk select. Desktop three-pane layout unchanged.
- **visitor-log.php — PHP syntax error breaking bpq-rf-connections.html** — Bcrypt hash was truncated by shell `$` expansion during injection, leaving VIEWER_PASSWORD_HASH define unterminated. Fixed with Python. Also fixed placeholder check that was replaced with real hash causing perpetual "not configured" error.

### Added

- **GitHub repository** — Full project published at https://github.com/bpq-dashboard/bpq-dashboard (83 files).

---

## [1.5.3-patch8] - 2026-03-27

### Added

- **bbs-messages.html — Message Rules Engine** — Full email-client-style rules engine for auto-filing messages. Rules match on From/To/Subject using contains/starts-with/equals operators. First matching rule wins. Messages are fetched, saved to the target folder, and removed from Inbox automatically. Rules run silently after every Get Mail and on demand via Apply Rules Now. Sidebar folder badges show blue unread count when rules file new messages; badge clears when folder is opened. Rules manager (⚙ toolbar button) supports add, enable/disable toggle, priority reorder, delete. Rules persisted in `localStorage` as `bbs_rules`. Unread counts persisted as `bbs_unread`.

---

## [1.5.3-patch7] - 2026-03-27

### Changed

- **bbs-messages.html — Full Thunderbird-style redesign** — Complete rebuild from 2,533 lines (purple gradient, modal-based) to 1,738 lines. Three-pane Thunderbird layout: folder sidebar, message list with draggable resize handle, inline preview pane. IBM Plex Sans/Mono fonts. Dark terminal theme with 🌙/🌑 day/night toggle persisted in localStorage. Auto-login via session + remembered hash. Multi-select mode with bulk save-to-folder and bulk delete. All original functionality preserved: auth, compose, reply, bulletins, address book, folder management, server/browser storage.

### Fixed

- **bbs-messages.html — Auth action names** — New page was sending `action:'setupPassword'`/`action:'verifyPassword'` but PHP expects `authAction:'setup'`/`authAction:'verify'`/`authAction:'checkAuth'` (POST). Fixed to match backend.
- **bbs-messages.html — localStorage key mismatch** — Old page used `bbs_saved_messages`; new page was using `bbs_saved`. Fixed so existing saved messages are immediately visible.
- **bbs-messages.html — Server storage URL and actions** — Corrected to `./message-storage.php` with `?action=messages` and `?action=folders` (separate endpoints matching old page).

---

## [1.5.3-patch6] - 2026-03-26

### Fixed

- **connect-watchdog.py — subprocess NameError crashing script** — `apply_enabled_change()` used `subprocess` and `time` directly but neither was in the top-level imports — only imported locally inside other functions. Every BPQ restart attempt caused `NameError: name 'subprocess' is not defined`, silently crashing the script and halting all log output. Added `import subprocess` and `import time` to top-level imports. BPQ restart on pause and restore now confirmed working end-to-end.

---

## [1.5.3-patch5] - 2026-03-26

### Fixed

- **connect-watchdog.py — BPQ restart on pause and restore** — linmail.cfg `Enabled=0/1` changes had no effect until BPQ restarted. Added `restart_bpq()` function (stop/3s gap/start via systemctl) called after every `Enabled` flag change. `bpq_restart_needed` flag ensures restart only fires on actual suspension or restore — not on failure count updates. Added `bpq_stop_cmd` / `bpq_start_cmd` to CONFIG for overridability.

---

## [1.5.3-patch4] - 2026-03-26

### Fixed

- **connect-watchdog.py — set_enabled using connect_call instead of partner_key** — Watchdog correctly detected 3 failures for N4VAD at 23:40 UTC but failed to write `Enabled=0` because `set_enabled()` searched linmail.cfg for `N4VAD-7 :` (the connect_call with SSID) instead of `N4VAD :` (the actual block name). All five `set_enabled()` call sites updated to use partner_key (`partner_key`, `call`, or `pk`) instead of `connect_call`.

---

## [1.5.3-patch3] - 2026-03-25

### Fixed

- **bpq-rf-connections.html — WL2K sessions completely invisible** — WL2K stations (direct Winlink HF users e.g. WB2HJQ, W4BLW) connect to RMS port 10 and are logged only in `CMSAccess_YYYYMMDD.log`. The VARA log never emits a `connected VARA HF` line for them — only `Average S/N` and `Disconnected`. Without a connected line `curr` was never created so sessions were silently dropped.

  Fix: CMSAccess parser now builds a `wl2kSessions{}` dict with callsign, time, and seconds. The `Average S/N` handler checks `wl2kSessions` within ±5 minutes when `curr` is null, creates a synthetic `curr` with `band: 'WL2K'` and inferred frequency from `findNearestFrequency()`. WL2K sessions now appear in the connections table with correct callsign, time, S/N, bytes transferred and inferred frequency (marked `~`). Own outbound CMS connections (YOURCALL-7) correctly excluded.

---

## [1.5.3-patch2] - 2026-03-25

### Fixed

- **bpq-rf-connections.html + hub-ops.html — VARA log dual date format** — yourcall.vara contains two date formats: old LinBPQ `YYMMDD HH:MM:SS` and new `Mon DD HH:MM:SS`. Both parsers were silently skipping half the log. Added dual-format detection to `varaLogs.forEach()` and `bbsLogs.forEach()` in both files. YYMMDD format converted to Mon DD internally for compatibility.

- **bpq-rf-connections.html — WL2K frequency resolution** — `allFreqByDate` was declared with `let` inside `findNearestFrequency`'s scope, shadowing the outer variable populated during BBS log parsing. WL2K sessions now correctly resolve to inferred frequency and band within ±15 minutes of known RF activity.

- **connect-watchdog.py — three bugs causing missed failures:**
  1. **State reset on old lines** — `if ts < cutoff: reset state` destroyed pending state at the lookback boundary. Failures straddling the window edge were missed. Removed state reset from old-line skip — state now preserved across cutoff boundary.
  2. **Lookback too short** — `lookback_mins` raised from 10 to 30 (25-minute overlap per 5-minute cron run).
  3. **Failure window too narrow** — `fail_window_mins` raised from 20 to 180 minutes. Partners failing once every 10 minutes for hours never accumulated 3 failures in the old 20-minute window. New 3-hour window catches persistent slow failures. Also: `fail_window_secs` 30→120, `pause_hours` 2→4.
  - **Bonus:** Midnight log gap fixed — yesterday's BBS log now loaded when lookback crosses midnight.
  - **Bonus:** Duplicate log lines fixed — `propagate=False` + `if not log.handlers` guard.

---

## [1.5.3-patch1] - 2026-03-25

### Fixed

- **bpq-rf-connections.html — WL2K frequency resolution** — Variable scoping bug caused `findNearestFrequency()` to always search an empty object. `allFreqByDate` was declared with `let` inside the function's closure, shadowing the outer-scope variable populated during BBS log parsing. WL2K sessions within ±15 minutes of known RF activity now correctly resolve to the inferred frequency and band.

- **storm-monitor.py — duplicate log lines** — `logging.basicConfig()` set up the root logger with both FileHandler and StreamHandler. Named logger propagated to root AND cron redirected stdout to the same log file, doubling every entry. Fixed with `propagate=False` and `if not log.handlers` guard.

---

## [1.5.3] - 2026-03-22

### Added

- **partners.json** (`data/partners.json`) — Shared editable partner configuration file. Single source of truth for all forwarding partner data including callsign, bands, frequencies, distances, and storm thresholds. Both `prop-scheduler.py` and `storm-monitor.py` read this file at startup. Edit to add/remove/update partners without touching Python code. Set `active: false` to disable a partner temporarily. Priority order: partners.json → settings.json → hardcoded fallback.

- **Partners Editor** (`bpq-maintenance.html`) — Live web editor for `data/partners.json` embedded in the maintenance page. BBS password protected. Features: per-partner cards with all fields editable, active/inactive toggle, band add/remove, storm suspend Kp threshold, fallback script field. Saves with automatic timestamped backup to `data/backups/`. Requires `partners-api.php`.

- **partners-api.php** — PHP backend for Partners Editor. Actions: load (GET), save (POST with validation), validate. Creates timestamped backup on every save. BBS password auth.

- **tprfn-hub-report.php** — Live HTML hub health report with PDF print support. Queries the MariaDB database directly. 10 sections: network overview, hub performance table, today's activity, hubs requiring attention, hub-to-hub link quality, top polling stations, 14-day trend, VARA speed distribution, prop scheduler decision history, schedule change impact (pre/post 7-day correlation). Uses the configured app credentials. Print/Save PDF via browser native print dialog with full `@media print` stylesheet.

- **prop_decisions table** (`data/prop-decisions-schema.sql`) — MariaDB table tracking every prop-scheduler.py decision run. 14 columns including run_at, mode (dry/apply), SFI, Kp, season, partner, changed flag, old/new ConnectScript, historical band stats summary, and time block assignments as JSON. One row per partner per run, both changed and unchanged partners recorded. Enables correlation analysis between scheduling decisions and session success rates.

- **prop-scheduler.py** — Updated to record every decision run to `prop_decisions` table via `save_decisions()` function. Called after both `--apply` and dry runs. Also updated to load partners from `partners.json` via `load_partners_json()` and `build_partners_from_list()`. `active: false` partners silently skipped.

- **storm-monitor.py** — Major update: tiered distance-based partner suspension during geomagnetic storms. Uses `Enabled = 0/1` in linmail.cfg (cleaner than ConnectScript modification — scripts never touched for suspended partners). New functions: `get_enabled()`, `set_enabled()`, `get_partner_action()`. Tiered by Kp severity and distance: G1(Kp≥5)=80m only, G2(Kp≥6)=suspend partners ≥500mi, G3(Kp≥7)=suspend ≥300mi, G4(Kp≥8)=suspend all >200mi. Also updated to load partners from `partners.json`.

- **nginx-maintenance-block.conf** — nginx location block restricting all admin/maintenance pages to LAN only (10.0.0.0/8 + localhost). Prevents Google crawler and external access to bpq-maintenance.html, system-audit.html, firewall-status.html, log-viewer.html, and all API PHP files.

### Fixed

- **bpq-maintenance.html** — Removed `document.execCommand('copy')` which triggered Google Safe Browsing false positive virus warning. Replaced with safer clipboard fallback using `setSelectionRange()`. All admin/maintenance pages should be restricted to LAN only via nginx (see `nginx-maintenance-block.conf`).

- **wp_manager.py blacklist** — Fixed relative path issue causing blacklist file to resolve to different locations depending on run directory. All file paths (`BLACKLIST_FILE`, `WHITELIST_FILE`, `REVIEW_FILE`, `BASELINE_FILE`, `LOG_FILE`) now use `os.path.join(os.path.dirname(os.path.abspath(__file__)), ...)` for consistent resolution regardless of working directory. Merged duplicate `/root/wp_blacklist.txt` into `/var/www/<dashboard>/scripts/wp_blacklist.txt`.

- **storm-monitor.py** — `state['suspended_partners']` list added to storm-state.json so suspended partners are correctly unsuspended on restore (previously only 80m-switched scripts were restored, suspended partners stayed disabled).

### Changed

- **prop-scheduler.py** — `PARTNERS` dict now loaded from `data/partners.json` at startup (Priority 1), then `data/settings.json` (Priority 2), then hardcoded (fallback). New `distance_mi` and `last_resort_else` fields added to partner data model.

- **storm-monitor.py** — `storm_partners` CONFIG now loaded from `data/partners.json` at startup. `suspend_kp` and `distance_mi` per-partner fields replace hardcoded tiering logic.

---

## [1.5.1] - 2026-03-06

### Added

- **Maintenance Reference Card** (`bpq-maintenance.html`) — Standalone HTML reference page covering all common maintenance tasks. Sections: Propagation Scheduler, Storm Monitor, BPQ/linmail.cfg, Cache & Dashboard Data, Nginx & PHP, Logs & Disk, Permissions, Key Paths table. Each command block has a one-click Copy button. Dark theme, no external dependencies, works offline. Drop in web root alongside other dashboard pages.

### Fixed

- **bpq-rf-connections.html template literal injection** — `sed`-based script tag injection during v1.5.0 build landed inside a `printWindow.document.write()` template literal, producing `Uncaught SyntaxError: literal not terminated` and preventing all page JavaScript from running (page stuck on "Loading..."). Removed misplaced tag from inside the template literal; correct tag at real `</body>` retained.

- **bpq-rf-connections.html loadLogs() never firing** — Startup chain `loadLocationsFromServer().then(() => loadLogs())` would hang indefinitely if `station-storage.php` stalled or errored. Added `Promise.race` with 5-second timeout so `loadLogs()` always fires. Added `AbortController` 8-second timeout on the `station-storage.php` fetch itself.

- **bpq-maintenance.html copy button syntax error** — `Uncaught SyntaxError: unterminated regular expression literal` caused by Python string escaping mangling a regex in the injected copy script. Rewrote entire copy script block without regex using plain ES5.

- **bpq-maintenance.html favicon 404** — Added `<link rel="icon" type="image/svg+xml" href="favicon.svg">` so browser uses existing `favicon.svg` instead of requesting missing `favicon.ico`.

## [1.5.0] - 2026-03-06

### Added

- **Dashboard Settings System** — Web-based configuration UI accessible via ⚙ gear icon in the nav bar on every dashboard page. Replaces hardcoded Python/PHP configuration and provides a single place to configure the entire BPQ Dashboard installation.

  - `settings-api.php` — PHP backend: reads/writes `data/settings.json`; BBS password authentication required for writes; supports auto-detect of platform paths and import from linmail.cfg
  - `shared/settings-modal.js` — JavaScript module auto-injected into all 8 dashboard pages; renders full-screen tabbed modal with 5 configuration tabs
  - `data/settings.json` — Persistent configuration store (server-side JSON; auto-created on first save)

  **Settings Tabs:**
  - **Station Info** — Callsign, grid square, lat/lon, notes; BBS host/port/user/pass/alias/timeout
  - **Forwarding Partners** — Add/edit/remove partner rows with per-partner callsign, SSID, name, location, lat/lon, attach port, fixed-schedule toggle, and band/frequency/mode sub-table; Import from linmail.cfg button (parses ConnectScript entries)
  - **Propagation Scheduler** — Enable/disable toggle, run interval, lookback days, min sessions threshold, scoring weight sliders (prop/S-N/success), conservative mode toggle
  - **Storm Monitor** — Enable/disable toggle, Kp storm threshold, Kp restore threshold, consecutive calm hours, G-scale reference
  - **Paths & System** — linmail.cfg path, BPQ stop/start commands, log directory, backup directory; Auto-Detect button fills in platform defaults

  **Security:** Write operations require BBS password verification (same credential as BBS Messages page). Read-only access (e.g. displaying callsign in nav) is unauthenticated.

- **Settings.json integration in `scripts/prop-scheduler.py`** — Added `load_settings_json()` and `apply_settings_json()` functions. At startup, if `data/settings.json` exists, it overrides the hardcoded `CONFIG` dict (BBS credentials, paths, scoring weights, run interval, lookback days) and rebuilds the `PARTNERS` dict from the settings partners list. Fully backward-compatible: if settings.json is absent the script runs exactly as before.

- **Settings.json integration in `scripts/storm-monitor.py`** — Same pattern as prop-scheduler. Overrides CONFIG (BBS credentials, paths, storm thresholds) and rebuilds `storm_partners` from settings partners that have an 80m band entry. Backward-compatible.

## [1.4.2] - 2026-03-01

### Added

- **Dark Mode** (All 7 Dashboard Pages)
  - Automatic OS preference detection via `prefers-color-scheme: dark`
  - Manual 🌙/☀️ toggle button in nav bar next to UTC/Local clocks
  - Preference persisted to localStorage across sessions
  - Chart.js integration: text and grid colors update on toggle, all charts re-render
  - Full coverage: backgrounds, stat cards, gradients, tables, forms, log viewer entries, Leaflet map controls, popups, modals, scrollbars
  - All CSS and JS embedded inline (no external files required)

- **Forwarded Messages Panel** (RF Connections)
  - Collapsible panel below the Forwarding Partners card showing actual FBB protocol message transfers
  - Parses all FBB proposal variants: `FA` (accept), `FB` (basic), `FC` (compressed/LZH), `FF` (forced)
  - FC compressed format uses different field order — parser handles both FA and FC layouts
  - Hierarchical BBS addressing supported in To/Category fields: dotted paths (`KD8NOA.MI.USA.NOAM`), hash separators (`N0CALL#XXX.GA.USA.NOAM`), and @ routing (`KM2E@WA2UET.#ENY.NY.USA.NOAM`)
  - Summary cards: received count, forwarded count, bulletin/personal/traffic breakdown, total transfer size
  - Filterable by forwarding partner and message type (Bulletin, Personal, Traffic)
  - **Time range aware** — respects Today/7 Day/30 Day selection; badge, summary cards, partner dropdown, and table all update when range changes
  - Message table columns: Time, Direction (⬇/⬆), Partner, Type (BUL/PER/TFC), From, To (category@area), BID, Size
  - Deduplicates by BID per direction, displays up to 200 messages sorted newest first

- **VARA Performance in Station Map Popups** (RF Connections)
  - Station marker and connection line popups now include VARA-specific analytics
  - Modulation tier (BFSK/BPSK → 4PSK → 8QAM → 16QAM → 32QAM+) color-coded
  - Average and peak bitrate, S/N range (min to max)
  - Primary frequency (most-used), bands, average session duration
  - Data transferred (TX/RX formatted as KB/MB), message counts (sent/received)

- **Security Audit Document** (`SECURITY-AUDIT.md`)
  - Comprehensive code-level audit: 5 critical, 5 high, 5 medium, 4 low findings
  - Per-file remediation with code examples
  - Hardening checklists for LAN-only and internet-facing deployments
  - Cross-referenced with existing `PUBLIC-DEPLOYMENT.md` and `CODE-REVIEW.md`

- **Nginx Security Hardening** (`nginx-tprfn.conf`)
  - Complete server block replacement for `YOUR-TPRFN-HUB` with access controls
  - Blocks direct access to config files (config.php, bbs-config.php, tprfn-config.php) — previously exposed BBS credentials and API keys to the public
  - Blocks protected directories: `includes/`, `scripts/`, `data/`, `cache/`, `archives/`
  - Blocks documentation files (.md), backup files (.bak, .old, .example), and hidden files (.git, .env)
  - Blocks PHP execution in `logs/` directory — prevents uploaded malicious scripts from running
  - Disables directory listing — browsing to any directory no longer shows contents
  - Security headers on every response: X-Content-Type-Options, X-Frame-Options, X-XSS-Protection, Referrer-Policy, Permissions-Policy
  - Logs directory restricted to .txt, .log, .csv, .vara, and .js file types only
  - PDF and VARA files served with proper MIME types and caching
  - Configured for PHP 8.3 FPM, SSL via Let's Encrypt/Certbot

### Changed

- **Message Counting Algorithm** (RF Connections)
  - Threshold raised from 175 bytes (per-direction) to 446 bytes (total TX+RX), aligned with TPRFN Network Map CMS ground truth
  - Sessions below 446 total bytes are FBB handshakes/negotiations, not actual messages
  - Direction now determined by which is larger: TX > RX = sent, otherwise received
  - Applied consistently across all 8 counting locations: parseConnections (×2), filterAndProcess (×2), propagation report per-station/per-band/per-day/global

- **WL2K Frequency Inference** (RF Connections)
  - `findNearestFrequency()` now searches ±15 minutes in both directions (was backward-only)
  - Cross-date support: checks previous/next day for connections near midnight
  - Pending user verification with next WL2K incoming connection

- **Callsign Lookups Centralized** (RF Connections & Connect Log)
  - RF Connections: replaced direct callook.info API calls with `callsign-lookup.php` (QRZ.com primary, callook.info fallback)
  - Connect Log: removed inline callook.info + HamDB fallback chain; uses `callsign-lookup.php` exclusively with batch processing (groups of 50)
  - International stations (VE/VA, G/M, VK, etc.) now properly located on maps

- **System Logs Auto-Refresh** reduced from 60 seconds to 300 seconds (5 minutes), matching MHeard and RTKnown refresh intervals

- **System Logs Display** — `displayLogs()` rewritten from per-line `createElement`/`appendChild` loop to single-pass `innerHTML` batch rendering with HTML escaping

- **Chart.js Animations Disabled** on 8 charts across 3 pages for instant data updates:
  - `bpq-connect-log.html`: mode doughnut, hourly bar, daily bar (3 charts)
  - `bpq-traffic.html`: connections bar, messages doughnut, bytes bar, traffic type pie (4 charts)
  - `bpq-email-monitor.html`: hourly activity bar (1 chart)

- **Version numbers** updated to v1.4.2 across all pages and documentation

### Fixed

- **RF Power Monitor Data Loading Failure** — multi-line `console.log` spanning 7 lines was partially removed by sed (only first line deleted), leaving orphaned object properties as broken JavaScript that silently prevented data loading. Properly removed entire block.

- **RF Power Monitor API Memory Exhaustion** (`api/data.php`) — `parseDataLogFile()` used `file_get_contents()` + `explode()` which loaded entire 14MB DataLog files into memory, then duplicated content into line arrays. With 30 days of files, this exceeded PHP's 512MB memory limit. Replaced with streaming `fopen()`/`fgets()` line-by-line reading (one line in memory at a time) and automatic downsampling: files >5MB keep every 30th sample, 2-5MB every 10th. Reduces memory usage by ~97% for large files with no visible impact on chart quality.

- **BBS Message Sending Rewrite** (`bbs-messages.php`) — Rewrote `sendMessage()` to match the proven `nws-bbs-post.php` telnet flow. Uses `fsockopen()` with proper prompt-aware `readUntilBBSPrompt()` function. Body prompt wait uses non-blocking 2-second drain instead of pattern matching (BBS prompt ends with `)` which doesn't match standard prompt characters). Added missing `validateMsgNum()` and `validateAddress()` utility functions. Added fatal error handler for better diagnostics.

### Added

- **Best Paths Visualization** (`bpq-rf-connections.html`) — Quality-scored station-to-home links on Station Map, adapted from TPRFN Network Map. Toggle button in map header. Scoring: S/N (40%), VARA throughput (35%), reliability (25%). Color-coded lines (red→green) with thickness proportional to score. Animated particles on top 5 paths. Click paths for popup with score, S/N, sessions, avg/peak speed, primary band. Time-range aware — updates with Today/7 Day/30 Day selection. Dark mode supported.

- **Propagation-Based Forwarding Scheduler** (`scripts/prop-scheduler.py`) — Automatically adjusts HF forwarding ConnectScript schedules in linmail.cfg based on NOAA solar flux, Kp index, seasonal NVIS models, and historical BBS connection data. Combines propagation model (25% weight) with historical per-band success rates (75%). Generates optimized time blocks with fallback bands per partner. Supports `fixed_schedule` flag for stations with published scanning schedules (e.g., K7EK). Uses stop → write → start sequence to avoid BPQ config-on-shutdown overwrite. Sends report as BBS personal message. Runs via cron every 48 hours.

- **Geomagnetic Storm Monitor** (`scripts/storm-monitor.py`) — Lightweight hourly companion to prop-scheduler. Monitors NOAA Kp index and forces all HF forwarding to 80m-only when Kp ≥ 5 (G1+ storm). Saves current schedules before overriding. Auto-restores optimized schedules when Kp drops below 3 for 2 consecutive hours. Sends BBS alerts for both storm activation and recovery. Runs via cron every hour.

### Removed

- **69 console.log statements** removed across 5 files:
  - `bpq-system-logs.html` (23), `bbs-messages.html` (18), `rf-power-monitor.html` (15), `bpq-rf-connections.html` (9), `bpq-traffic.html` (4)

- **Text selection blocking** (`user-select: none`) removed from 5 pages: system logs, RF connections, connect log, traffic, email monitor

- **Right-click and keyboard blocking** (contextmenu preventDefault, F12/Ctrl+U/Ctrl+S interception) removed from 5 pages

- **HamDB.org lookups** removed from Connect Log (replaced by centralized `callsign-lookup.php`)

- **Direct callook.info API calls** removed from RF Connections and Connect Log

### Performance

- Batch DOM rendering: eliminates hundreds of individual DOM operations per log refresh
- 69 fewer console.log calls per page load/refresh cycle

## [1.4.2] - 2026-02-07

### Added

- **System Logs - Callsign Search & PDF Reports**
  - New callsign search box in Live Log Viewer filters logs by station
  - Search results summary shows count and active filters
  - PDF Report generation with jsPDF library:
    - Professional formatted reports with title, metadata, and summary statistics
    - Color-coded log entries (green=connections, blue=disconnects, purple=messages, red=errors)
    - Multi-page support with headers
    - Filename includes callsign and date (e.g., `BPQ-Log-N5MDT-2026-02-07.pdf`)

- **System Logs - Enhanced Error Details Panel**
  - Click "Errors ▼" in Event Distribution to expand detailed breakdown
  - Error categories tracked: RF Failures, Node Disappeared, Protocol Errors, Timeouts, Connect Failures, Other
  - Table view with count, percentage, and visual distribution bars
  - Recent Errors list shows last 10 error messages with color coding
  - Click any error to search for that callsign in logs
  - "View All in Log" link filters log viewer to errors only

- **NWS Dashboard - Complete Visual Redesign**
  - Rebuilt from scratch with BPQ Dashboard light theme styling
  - Light gray background (#f3f4f6) with white glass containers
  - Purple/blue gradient accents matching other dashboard pages
  - Nav bar with UTC/Local clocks consistent across all pages
  - Stats cards with colored left borders (Active Alerts, Warnings, Watches, Posted)
  - Alert items with severity-colored left borders and gradient backgrounds
  - Region buttons with purple gradient when active
  - Alert type toggles with purple highlight styling
  - BBS preview with dark terminal-style background
  - Toast notifications matching theme
  - Mobile responsive: alerts appear first on phones/tablets
  - All functionality preserved: region filtering, alert types, NWS API fetch, BBS posting, export
  - **Configurable auto-refresh interval** with live countdown timer:
    - 30 seconds (active severe weather)
    - 1 minute (default)
    - 5 minutes (quiet monitoring)
    - 15 minutes (background awareness)
    - Off (manual refresh only)
  - Setting saved to localStorage for persistence

### Changed

- Navigation labels updated: "Email" → "Messages" across all pages
- NWS dashboard reduced from 2316 lines to 871 lines (62% smaller)
- Error detection expanded to include Timeout and Failed patterns
- Version numbers updated to v1.4.2 on all pages

### Fixed

- Dynamic year display replaces hardcoded "26" in footer timestamps
- NWS dashboard mobile layout shows alerts before sidebar controls

## [1.4.0] - 2026-02-01

### Added

- **VARA Channel Quality Analysis** (RF Connections)
  - New dedicated panel between Band Summary and Recent Connections
  - Maps observed VARA bitrate to modem modulation tier (BFSK→BPSK→4PSK→8QAM→16QAM→32QAM)
  - Per-band cards show: modulation tier badge, quality distribution bar, avg/median/peak bitrate, avg S/N, propagation availability
  - 7-day trend analysis: compares recent S/N and bitrate against older data with directional indicators (📈/📉/→)
  - QSB/multipath detection: flags when S/N is adequate but VARA can't ramp up speed
  - S/N-to-bitrate mismatch warnings indicating path instability despite good signal strength
  - Color-coded quality distribution stacked bar showing connection counts per modulation tier

- **Propagation-Aware Scoring** (RF Connections - Best Band)
  - Failure classification: timeout/nodata/incoming = RF propagation failures; channel busy/port in session = infrastructure
  - Propagation success rate excludes infrastructure failures from band condition assessments
  - Channel quality scoring from VARA modulation tiers (35% weight) replaces raw bitrate linear scaling
  - S/N trend bonus/penalty (±0.08) when recent 7-day S/N diverges from older average by >3 dB
  - Bitrate trend bonus/penalty (±0.06) when recent throughput ratio exceeds 1.5× or drops below 0.6×
  - Multipath penalty (−0.08) when S/N ≥ 8 dB but avg bitrate < 300 bps
  - Revised weighting: propSuccessRate 40% + channelQuality 35% + S/N 15% + sampleBonus 10%
  - Best Band reason text shows modulation tier label (QAM+/QAM/PSK/FSK) alongside propagation rate
  - Bar colors reflect channel quality tier instead of raw success rate
  - Enriched tooltips: score, avg bps, S/N, recent S/N, recent bps, quality notes, infra exclusions

- **Propagation Report Enhancements** (RF Connections)
  - Propagation Availability metric (purple) separating RF failures from infrastructure failures
  - Failure-by-band table with RF Fail / Infra Fail / Total columns
  - Band Efficiency table with Prop% column (purple, bold, color-coded)
  - Failure insights comparing propagation vs link availability to identify infrastructure bottlenecks
  - Week-over-week propagation availability trend
  - Band summary cards show "X% prop" badge with infrastructure failures listed separately

- **Enhanced Data Collection** (RF Connections)
  - Both VARA and BBS log parsers now track `recentSnrSum/Count` and `recentBitrateSum/Count` per band per time slot
  - Enables recent-vs-older trend analysis for S/N and bitrate independently
  - Dashboard stats card relabels timeout as "Timeout (no prop)" for clarity

- **UTC & Local Clocks** (All Pages)
  - Dual digital clocks in the nav bar on all 7 dashboard pages
  - UTC/Zulu time (purple gradient pill) and local browser time (gray pill)
  - Second-resolution updates with drift-free millisecond synchronization

- **Station Location Persistence** (RF Connections)
  - New `station-storage.php` API for server-side storage of station locations and forwarding partners
  - Server-primary architecture: data stored in `data/stations/` via PHP, with `localStorage` as automatic fallback
  - Locations and forwarding partners persist across browsers, devices, and browser data clears
  - Bidirectional sync: browser-only entries pushed to server, server entries merged to browser
  - Import/export still available for manual backup and migration
  - Validated storage with callsign sanitization, coordinate bounds checking, and 500-station limit

- **Enhanced Best Band Recommendations** (RF Connections)
  - 6×4-hour seasonal time slots (replacing fixed 4×6-hour blocks)
  - Automatic sunrise/sunset calculation from station coordinates (solar geometry)
  - Trend indicators comparing recent 48-hour performance vs full 7-day history
  - Dual band recommendations when two bands score within 15% of each other
  - VARA-optimized bitrate scoring (calibrated to 2000 bps scale)
  - Compact responsive layout with visual score bars and trend arrows

- **30-Day Geomagnetic Tracking** (RF Connections)
  - K-index chart expanded from 24 hours to full 3 days of 3-hour intervals
  - A-index chart expanded from 3 days to 30 days using NOAA DGD (Daily Geomagnetic Data)
  - Official Estimated Planetary Ap values from `daily-geomagnetic-indices.txt`
  - Fixed-width column parsing handles NOAA's concatenated negative-value edge cases
  - Graceful fallback to K-index-derived A values if DGD endpoint unavailable
  - Date labels on midnight bars for multi-day K-index readability

- **Enhanced Propagation Report** (RF Connections)
  - Failure analysis section with breakdown by type (timeout, rejected, zero-byte)
  - Station × Band performance matrix with color-coded cells
  - Week-over-week trend comparison (current 7 days vs prior 7 days)
  - Solar conditions panel showing SFI, K-index, and A-index averages
  - Message delivery metrics (sent/received counts, delivery ratio)
  - Interactive heatmap grid replacing horizontal bar charts for band activity
  - Seasonal time slot labels matching Best Band Recommendations

- **Hourly Charts Redesign** (RF Connections)
  - Vertical stacked bars for hourly connections and messages
  - Interactive heatmap grid for hourly band activity
  - Improved visual density and readability

- **Performance Optimizations** (RF Connections)
  - Frequency lookup indexing: O(n) → O(n/days) via date-partitioned index
  - Callsign cache: eliminated repeated JSON.parse with in-memory cache layer
  - Dead array removal: removed unused `snrValues[]` and `allBitrates[]` allocations
  - Pre-computed `baseCall` on connection objects (eliminates 21 regex calls per cycle)
  - Set-based partner lookup: O(partners.length) → O(1) per connection
  - Non-blocking UI updates via requestAnimationFrame and deferred map rendering
  - Cached loop thresholds: Date.now() computed once outside hot loops

- **Server-Side Data API** (`api/data.php`)
  - New PHP endpoint parses DataLog CSVs and VARA/BBS logs server-side with intelligent caching
  - Dramatically improves RF Power Monitor load times (seconds vs minutes)
  - Automatic fallback to direct file loading if API unavailable
  - API/Direct status badge shows active data loading method

- **RF Power Monitor Enhancements**
  - Frequency correlation: TX events annotated with frequency, band, and callsign from VARA connections
  - Success/Failed connection indicators on TX event rows
  - Session consolidation: multiple TX bursts per connection grouped into single rows
  - UTC display for all timestamps (consistency with log sources)
  - 4-channel RF power monitoring with real-time gauges and history charts
  - Requires WaveNode hardware meter

- **VARA Timeout Disconnect Handling** (`api/data.php`)
  - Two new disconnect regex patterns: `Disconnected (Timeout) TX:` and `Incoming Connection failed`
  - Fixes connection windows staying open 30–100 minutes due to unrecognized disconnect patterns
  - Auto-marks 0-byte transfers as failed connections
  - 51% reduction in bloated connection windows

- **Health Check Diagnostic Tool** (`health-check.php`)
  - Comprehensive installation diagnostic page
  - Tests PHP version, extensions, directory permissions, config validity
  - Checks all API endpoints, log file availability, BBS connectivity
  - Provides specific fix instructions for each issue found

- **UI Reorganization: MHeard & Known Stations**
  - MHeard Stations display moved from RF Connections → System Logs
  - Known Stations Routing Table moved from RF Connections → System Logs
  - Better organization: node infrastructure data alongside system-level monitoring
  - Both features include auto-refresh every 5 minutes

- **Calendar-Based Date Filtering** (Traffic & Email Monitor)
  - Traffic Report: 7D/4W/12W buttons filter by actual calendar days (not file count)
  - Email Monitor: new 7D/4W/30D range selector with instant client-side re-filtering
  - All data loaded once upfront; range switching is instant (no re-fetching)

- **Empty State Warnings** (Traffic & Email Monitor)
  - Detailed warnings when no data files found for selected range
  - Shows required file type, expected location, example filename, and date range searched
  - Email Monitor shows "nearest data available" indicator when data gap exists

- **TCP Log File Validation** (Email Monitor)
  - Rejects HTML files and non-log content that share the same `log_YYMMDD_TCP.txt` filename pattern
  - Validates files contain timestamp patterns (`HH:MM:SS`) before accepting as log data
  - Console logging identifies skipped files for troubleshooting

- **Unified Configuration System**
  - Single `config.php` replaces multiple config files
  - Server-side configuration API (`api/config.php`)
  - Client-side config loader (`shared/config.js`)

- **Security Modes**
  - `local` mode (default): Full features for home network
  - `public` mode: Read-only, rate-limited for internet exposure

- **Security Hardening**
  - Rate limiting (30 requests/minute, burst protection)
  - Input validation for all user inputs
  - CORS control (configurable per security mode)
  - Security headers (X-Content-Type-Options, X-Frame-Options, etc.)
  - Centralized bootstrap security layer

- **Data Archival System**
  - Automated archival scripts for logs and traffic data
  - Weekly and monthly archive creation
  - Windows (`archive-bpq-data.bat`) and Linux (`archive-bpq-data.sh`) scripts

- **MHeard Stations Display** (System Logs)
  - Tabbed interface for 4 ports: Telnet Server, Internet, VARA HF, ARDOP
  - Parses MHSave.txt from BPQ logs directory
  - RF ports show grid square, frequency, band with color-coded badges
  - Time-ago display with status indicators (✅ Connected, ❌ Failed/Heard)
  - Station counts per port in summary bar

- **Known Stations Routing Table** (System Logs)
  - Searchable and filterable routing table display
  - Parses RTKnown data from BPQ
  - Region identification from callsign prefixes

- **Traffic Report Enhancements**
  - Efficiency metrics cards: Overall Efficiency %, Messages/Connection, KB/Message
  - "Active BBS Partners" filter to show only BBS nodes with traffic
  - Per-station efficiency column with color coding

- **New Files**
  - `api/data.php` - Server-side DataLog/connection data API
  - `health-check.php` - Installation diagnostic tool
  - `config.php.example` - Main configuration template
  - `includes/bootstrap.php` - Security and config loader
  - `shared/config.js` - Client-side configuration
  - `api/config.php` - Configuration API endpoint
  - `station-storage.php` - Server-side station location and forwarding partner storage
  - `PUBLIC-DEPLOYMENT.md` - Internet deployment guide
  - `scripts/archive-bpq-data.sh` - Linux archival script
  - `scripts/archive-bpq-data.bat` - Windows archival script

### Changed
- **Archive Scripts** (Linux + Windows)
  - Monthly archives now collect every day of the previous calendar month (was: copy of one weekly snapshot)
  - Shared `collect_logs_for_date()` helper (Linux) / PowerShell day-iteration loop (Windows)
  - Archives now include station location data (`station-locations.json` or `data/stations/`) when present
  - Monthly manifest shows days-in-month, days-with-logs, and month name
  - Monthly retention cleanup added to both scripts (configurable, default 12 months)
  - Version bumped to 1.4.0

- **RF Connections - Geomagnetic Conditions**
  - K-index chart: 24 hours → 3 days of 3-hour interval bars
  - A-index chart: 3 days (derived from Kp) → 30 days (official NOAA Planetary Ap)
  - New data source: NOAA SWPC `daily-geomagnetic-indices.txt` (DGD product)
  - Auto-skip labels on K-index chart for readability; date shown at midnight bars

- **RF Connections - Best Band Recommendations**
  - Seasonal time slots (6×4hr) with sunrise/sunset-aware labels replace fixed 4×6hr blocks
  - Trend indicators (↑↗→↘↓) show whether band conditions are improving or declining
  - Dual recommendations shown when top two bands score within 15%
  - Scoring calibrated to VARA bitrate scale (2000 bps max)

- **RF Connections - Propagation Report**
  - Hourly band activity uses interactive heatmap grid instead of horizontal bars
  - New failure analysis, station×band matrix, week-over-week trends, and solar panels
  - Message delivery metrics added alongside connection statistics

- **RF Connections - Hourly Charts**
  - Vertical stacked bars replace horizontal bars for connections and messages
  - Interactive heatmap grid for band activity visualization

- **RF Connections - Station Map**
  - Station locations and forwarding partners now stored server-side via `station-storage.php`
  - Server-primary with `localStorage` fallback; bidirectional sync at startup
  - Live storage status indicator (🟢 server / 🟠 browser only) in Manage Locations and Manage Partners modals
  - Export/Import buttons retained for manual backup and migration
  - `$SKIP_BBS_CHECK` bypasses BBS password validation for data-only endpoint

- **All Pages** - UTC and Local digital clocks in nav bar (second-resolution)

- **Traffic Report**
  - Range buttons changed from 1W/4W/12W to 7D/4W/12W (calendar-day filtering)
  - Default view: 4 weeks (28 days)
  - Status shows filtered report count and date range
  - "BBS Nodes" renamed to "BBS Partners"

- **Email Monitor**
  - Added 7D/4W/30D range selector (default: 4W)
  - Date range and line count displayed in header
  - Refresh button added to header
  - File validation prevents HTML/non-log files from being processed

- **RF Connections**
  - MHeard Stations and Known Stations Routing Table relocated to System Logs
  - Cleaner focus on VARA connection analysis, band stats, and station mapping

- **System Logs**
  - Now includes MHeard Stations (4-port tabbed display) and Known Stations Routing Table
  - Comprehensive node operations view: live logs, MHeard, routing, and station activity

- **All Pages** - Version badge updated to v1.4.0
- All PHP files now use centralized bootstrap for security
- Configuration migrated from multiple files to single `config.php`

### Performance
- Frequency lookup: O(n) → O(n/days) via date-partitioned index
- Callsign cache: in-memory layer eliminates repeated localStorage JSON.parse
- Partner filtering: Set-based lookup O(1) replaces Array.includes O(n)
- Memory: removed 2 dead arrays (snrValues, allBitrates) from stats
- UI responsiveness: non-blocking update chain via requestAnimationFrame
- Loop overhead: pre-computed baseCall and cached Date.now() thresholds

### Fixed
- **RF Power Monitor** - Timezone mismatch between DataLog CSVs and VARA connection timestamps
- **RF Power Monitor** - Frequency correlation search window narrowed from ±5 min to ±2 min
- **VARA Connection Parsing** - Unhandled "Disconnected (Timeout)" and "Incoming Connection failed" patterns
- **Email Monitor** - HTML files with matching filenames incorrectly processed as TCP logs
- **Traffic Report** - Range filter was counting files instead of filtering by calendar date
- **Station Locations** - Export function was broken (empty loop body, console-only output)

### Removed
- `bbs-config.php` support (migrate to `config.php`)
- `nws-config.php` support (migrate to `config.php`)
- Hardcoded station information from HTML files

### Security
- Default password check prevents deployment with unchanged password
- Write operations blocked in public mode
- Rate limiting prevents abuse
- Input validation prevents injection attacks

## [1.3.0] - 2026-01-19

### Added
- **MHeard Stations Display** (RF Connections Dashboard)
  - New "Latest MHeard Stations" card showing stations heard by BPQ
  - Tabbed interface for 4 ports: Telnet Server, Internet, VARA HF, ARDOP
  - Parses MHSave.txt file from BPQ logs directory
  - RF ports (VARA HF, ARDOP) show grid square, frequency, and band
  - Color-coded band badges matching RF Connections style
  - Time-ago display (e.g., "5m ago", "2h ago", "Jan 15")
  - Status indicators: ✅ Connected, ❌ Failed/Heard
  - Auto-refresh every 5 minutes
  - Station counts per port in summary bar

- **Traffic Report Enhancements** (v1.0.5)
  - Weekly time ranges (1W/4W/12W) instead of daily
  - Efficiency metrics cards: Overall Efficiency %, Messages/Connection, KB/Message
  - "Active BBS Partners" filter option
  - Efficiency column (Eff%) with color coding

- **Time Range Filtering** (System Logs & Traffic)
  - UTC-based time range selection (1D/7D/30D for System Logs)
  - Hourly Activity chart respects selected time range

### Changed
- All PHP files now use centralized bootstrap for security
- Configuration migrated from multiple files to single `config.php`

## [1.2.0] - 2026-01-18

### Added
- **Station Connection Info Modal** (RF Connections)
  - Click any callsign for 7-day history and efficiency analysis
  - Band activity breakdown, best time recommendations, connection timeline

- **Password Protection** for BBS Messages and NWS Weather posting
- **Performance Optimizations** - CDN preconnect, deferred loading, debounced search
- **NWS Region Filtering** - Proper client-side filtering by NWS region

### Changed
- System Logs shows entire day when specific date selected
- UTC time display with "Z" suffix

### Fixed
- Email Monitor orphaned code block
- NWS Region Filter API parameter issue

## [1.1.5] - 2025-01-17

### Added
- **BBS Messages Dashboard** - Full BBS client with read/compose/delete
- **Bulletin Downloads** - Fetch by category (WX, NEWS, TECH, DX, ARRL)
- Folder management, multi-select, bulk operations

## [1.1.0] - 2025-01-15

### Added
- **Propagation-Aware Best Band Recommendations** with SFI and K-index integration
- Visual band performance indicators

### Fixed
- RF Connections syntax errors and orphaned code
- System Logs time range filtering

## [1.0.4] - 2025-01-10

### Added
- TPRFN Hub Stations identification
- Station location caching and manual entry

## [1.0.3] - 2025-01-05

### Added
- Geomagnetic conditions display (K-index, A-index, storm alerts)

## [1.0.2] - 2024-12-28

### Added
- Band-by-band statistics, SNR and bitrate tracking

## [1.0.1] - 2024-12-20

### Added
- Station map with Leaflet.js, callsign lookup via callook.info

## [1.0.0] - 2024-12-15

### Initial Release
- RF Connections, System Logs, Traffic, and Email Monitor dashboards
- Deployment scripts for Linux and Windows
- VARA logger service and analysis tools

## v1.5.2 — 2026-03-11

### Added
- `scripts/wp_manager.py` — Interactive Winlink White Pages scanner/cleaner
  - `--scan` scans WP.cfg and writes wp_review.txt with flagged entries
  - `--apply` surgically removes REMOVE-flagged entries, preserving all R numbers
  - Automatically restarts BPQ via `systemctl restart bpq` after changes
  - `--diff` detects CMS re-injection of previously removed entries
  - `--blacklist-add` for permanently flagging persistent bogus callsigns
  - Whitelist prevents re-flagging of reviewed/approved entries
  - Timestamped backup created before every apply operation
  - Full audit log written to wp_manager.log
  - Default WP path: /path/to/linbpq/WP.cfg
- `scripts/wp_scanner.py` — Standalone batch scanner for audit/reporting
  - Read-only analysis mode, safe to run at any time
  - Produces wp_scan_report.txt with full suspect breakdown
  - Callsign validation covering all ITU prefix allocations
