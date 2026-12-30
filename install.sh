#!/bin/bash
# ============================================================================
#  BPQ Dashboard v1.6.3 — Guided Installer for Amateur Radio Operators
#  ────────────────────────────────────────────────────────────────────────
#  For Debian / Ubuntu / Raspberry Pi OS (apt-based systems only)
#
#  This installer is written for hams who may have never used Linux.
#  It explains what it is doing at every step and asks before making
#  changes. Press ENTER at any prompt to accept the suggested default
#  shown in [brackets].
#
#  HOW TO RUN:
#    1.  Open a terminal on your Linux server
#    2.  cd into the folder where you unzipped this archive
#    3.  Run:    sudo bash install.sh
#
#  IF SOMETHING GOES WRONG:
#    The installer writes a full log to /tmp/bpq-dashboard-install-*.log
#    Send that log if you ask for help on the BPQ mailing list.
# ============================================================================

set -u   # error on unset variables (catches typos)
# Do NOT set -e — we want to keep going through optional steps even if one
# fails, and report a summary at the end.

# ────────────────────────────────────────────────────────────────────────────
# Colour codes — make the output readable
# ────────────────────────────────────────────────────────────────────────────
if [[ -t 1 ]]; then
    RED=$'\033[0;31m'; GRN=$'\033[0;32m'; YLW=$'\033[0;33m'
    BLU=$'\033[0;34m'; CYN=$'\033[0;36m'; WHT=$'\033[1;37m'
    BOLD=$'\033[1m';   DIM=$'\033[2m';   NC=$'\033[0m'
else
    RED=''; GRN=''; YLW=''; BLU=''; CYN=''; WHT=''; BOLD=''; DIM=''; NC=''
fi

# ────────────────────────────────────────────────────────────────────────────
# Logging and counters
# ────────────────────────────────────────────────────────────────────────────
LOG="/tmp/bpq-dashboard-install-$(date +%Y%m%d-%H%M%S).log"
PASS=0; WARN=0; FAIL=0
WARNINGS=()
ERRORS=()
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

# Append every echo to the log too
exec > >(tee -a "$LOG") 2>&1

stamp()  { date '+%H:%M:%S'; }
say()    { echo "$(stamp) ${WHT}[ .. ]${NC} $*"; }
ok()     { echo "$(stamp) ${GRN}[ OK ]${NC} $*";   ((PASS++)); }
warn()   { echo "$(stamp) ${YLW}[WARN]${NC} $*";   ((WARN++)); WARNINGS+=("$*"); }
err()    { echo "$(stamp) ${RED}[FAIL]${NC} $*";   ((FAIL++)); ERRORS+=("$*"); }
hdr()    { echo; echo "${BOLD}${CYN}═══ $* ═══${NC}"; }
ask()    { echo; echo "${BOLD}${YLW}▶ $*${NC}"; }
explain(){ echo "${DIM}   $*${NC}"; }
yesno()  { local d="${2:-N}"; local p="[y/N]"; [[ "$d" == "Y" ]] && p="[Y/n]"
           read -r -p "  $1 $p: " _yn
           if [[ "$d" == "Y" ]]; then [[ ! "$_yn" =~ ^[Nn] ]]; \
                                 else [[   "$_yn" =~ ^[Yy] ]]; fi }
die()    { echo; echo "${RED}${BOLD}FATAL: $*${NC}"; echo "Log: $LOG"; exit 1; }

# ────────────────────────────────────────────────────────────────────────────
# Pre-flight checks
# ────────────────────────────────────────────────────────────────────────────
[[ $EUID -ne 0 ]] && die "This script needs to run as root. Please re-run:
   sudo bash install.sh"

# Confirm we're on a Debian-family system
if ! command -v apt-get >/dev/null 2>&1; then
    die "This installer only supports Debian / Ubuntu / Raspberry Pi OS systems
   (systems that use the 'apt' package manager).

   You appear to be on a different distribution. The dashboard itself
   will work, but you'll need to install nginx, PHP-FPM, Python 3, and
   MariaDB by hand using your distribution's package manager."
fi

# Confirm we can find the dashboard files
if [[ ! -f "$SCRIPT_DIR/config.php.example" ]] || \
   [[ ! -f "$SCRIPT_DIR/bbs-messages.html" ]]; then
    die "Could not find the dashboard files. Are you running this script
   from the folder where you unzipped BPQ-Dashboard-v1.5.26.zip?

   Current folder: $SCRIPT_DIR"
fi

# ────────────────────────────────────────────────────────────────────────────
# Welcome banner
# ────────────────────────────────────────────────────────────────────────────
clear
cat << 'BANNER'
╔══════════════════════════════════════════════════════════════════════╗
║                                                                      ║
║             BPQ Dashboard v1.6.3 — Guided Installer                  ║
║              for Amateur Radio Packet Node Operators                 ║
║                                                                      ║
╚══════════════════════════════════════════════════════════════════════╝
BANNER
cat << EOF

Welcome! This installer will set up the BPQ Dashboard on your Linux
server. It will:

  ${BOLD}0.${NC} Check this computer first: the OS release, the program versions it
       would install, memory and disk, and any updates waiting

  ${BOLD}1.${NC} Ask you a few questions about your station and node, and which
       optional features you want. Each is explained before you answer, all
       start OFF except the daily report, and any can be changed later from
       the browser (Admin > Settings):
         - automatic NWS weather bulletins to your BBS
         - phone alerts (free ntfy app) when something goes wrong
         - a daily sysop report (one private BBS message each morning)
         - a live status summary for your own web site
         - HF path tests to forwarding partners (starts watch-only)
  ${BOLD}2.${NC} Ask which web server to use (nginx or Apache) and its port.
       If this machine already serves other sites, they are left alone.
  ${BOLD}3.${NC} Install PHP and Python 3 if they aren't already present
  ${BOLD}4.${NC} Install MariaDB, the database behind the Email Client and the
       fast RF Connections / Traffic / System Logs pages (recommended —
       the Email Client does not work without it)
  ${BOLD}5.${NC} Set a login for the admin pages (firewall, logs, audit)
  ${BOLD}6.${NC} Copy the dashboard files to /var/www/bpq-dashboard/
  ${BOLD}7.${NC} Generate a config.php with your station settings
  ${BOLD}8.${NC} Configure the web server (with the private files locked away)
  ${BOLD}9.${NC} Ask which optional pages you use (Telnet, Chat, APRS, VARA, Rig)
 ${BOLD}10.${NC} Link your LinBPQ logs folder (and fix access to it if needed)
       and set up the helper services for your pages
 ${BOLD}11.${NC} Schedule the log parsers and the daily bulletin clean-up
 ${BOLD}12.${NC} Offer, each optional and explained: a basic firewall, BBS Mail (your
       BBS mail in a mail app) and nightly backups; then list what is on and
       show your dashboard's address

${BOLD}Time required:${NC} 15 to 30 minutes depending on your internet speed.

${BOLD}Before you start, have these handy:${NC}

  • Your callsign (e.g. W1AW)
  • Your BPQ node callsign with SSID (e.g. W1AW-4)
  • Your latitude / longitude  ${DIM}(Google Maps → right-click your QTH → copy)${NC}
  • Your BPQ telnet port  ${DIM}(see bpq32.cfg, look for TCPPORT under TELNET)${NC}
  • Your BPQ sysop username and password  ${DIM}(from bpq32.cfg USER= line)${NC}
  • The folder where your bpq32.cfg lives
        ${DIM}(commonly /opt/linbpq or wherever you installed LinBPQ)${NC}

  Logs of this run: ${BLU}$LOG${NC}

EOF
read -r -p "Press ENTER when ready (or Ctrl-C to quit)... "

# ============================================================================
hdr "Checking this computer"
# ============================================================================
# v1.5.102: before any question or change. Uses the OS's own packages (they get
# security fixes for the release's life), so it checks what apt would install
# rather than fetching newer versions from elsewhere. tools/system-check.sh.
if [[ -f "$SCRIPT_DIR/tools/system-check.sh" ]]; then
    # shellcheck source=tools/system-check.sh
    source "$SCRIPT_DIR/tools/system-check.sh"
    if ! system_check; then
        echo
        for _b in "${SC_BLOCK[@]}"; do echo "${RED}${BOLD}  ✗ $_b${NC}"; done
        die "This computer isn't ready for BPQ Dashboard (above). Nothing has been changed.
   Fix that first, then run sudo bash install.sh again.
   To check again on its own:  sudo bash tools/system-check.sh"
    fi
    if [[ "$SC_STATUS" == unknown ]]; then
        yesno "This OS isn't one the dashboard was tested on. Continue anyway?" Y || die "Stopped at your request. Nothing has been changed."
    else
        ok "This computer is ready ($SC_BASENAME)"
    fi
else
    warn "tools/system-check.sh is missing from this folder: skipping the system check"
fi

# ── 2026-12-27 (K1AJD): an earlier BPQ Dashboard? Updating keeps everything ──
# Found the same way update.sh finds it: /var/www/bpq-dashboard, or a folder a
# web server site points at, with config.php and bpq-nav-loader.js in it.
is_dash_dir() { [[ -f "$1/bpq-nav-loader.js" && -f "$1/config.php" ]]; }
PREV_DASH=()
is_dash_dir /var/www/bpq-dashboard && PREV_DASH+=(/var/www/bpq-dashboard)
for _d in $(grep -rhoE '^[[:space:]]*(root|DocumentRoot)[[:space:]]+[^;[:space:]]+' \
             /etc/nginx/sites-enabled /etc/nginx/conf.d /etc/apache2/sites-enabled 2>/dev/null \
           | awk '{print $2}' | tr -d '"' | sed 's|/$||' | sort -u); do
    is_dash_dir "$_d" && [[ " ${PREV_DASH[*]:-} " != *" $_d "* ]] && PREV_DASH+=("$_d")
done
if (( ${#PREV_DASH[@]} > 0 )); then
    hdr "BPQ Dashboard is already installed here"
    for _d in "${PREV_DASH[@]}"; do
        _v=$(tr -d '[:space:]' < "$_d/VERSION" 2>/dev/null)
        _p=$(awk '{print $1}' /etc/bpq-dashboard/patches.log 2>/dev/null | grep -E '^[0-9.]+-p[0-9]+$' | sort -V | tail -1)
        say "  $_d  (version ${_v:-unknown}${_p:+, patched to $_p})"
    done
    echo
    explain "To bring it up to this release, UPDATE it: your settings, passwords,"
    explain "database, mail, logs and history all stay, and nothing is asked again."
    explain "A fresh install asks every question again and starts with a new config.php"
    explain "(the old folder is moved aside and config.php kept in /etc/bpq-dashboard)."
    echo
    explain "  1 = Update the installed dashboard (recommended)"
    explain "  2 = Fresh install anyway"
    explain "  3 = Stop (nothing is changed)"
    ask "Choose 1, 2 or 3 [1]:"
    read -r _prev_choice
    case "${_prev_choice:-1}" in
        2) warn "Fresh install over an existing dashboard: your old config.php will be kept as a copy."
           if [[ "${PREV_DASH[0]}" != "/var/www/bpq-dashboard" ]]; then
               warn "The installed one is in ${PREV_DASH[0]}; this installs to /var/www/bpq-dashboard and points the"
               warn "web server's bpq-dashboard site there. The old folder is left where it is."
           fi ;;
        3) die "Stopped at your request. Nothing has been changed." ;;
        *) if [[ -f "$SCRIPT_DIR/update.sh" ]]; then
               (( ${#PREV_DASH[@]} > 1 )) && warn "Several dashboards found; updating ${PREV_DASH[0]} (run update.sh --web-root DIR for another)."
               say "Starting the updater (update.sh) for ${PREV_DASH[0]}..."
               exec bash "$SCRIPT_DIR/update.sh" --web-root "${PREV_DASH[0]}"
           fi
           die "update.sh is missing from this folder. Unzip the full release again, then run: sudo bash update.sh" ;;
    esac
fi

# ============================================================================
hdr "STEP 1 — Tell me about your station"
# ============================================================================

ask "Your station callsign (e.g. W1AW):"
explain "This is the callsign your station is licensed under."
read -r INPUT_CALL
INPUT_CALL=$(echo "${INPUT_CALL:-YOURCALL}" | tr '[:lower:]' '[:upper:]')
ok "Callsign: $INPUT_CALL"

ask "Your BPQ node callsign with SSID [${INPUT_CALL}-4]:"
explain "BPQ nodes use callsign-SSID format. SSID 4 is common for nodes."
read -r INPUT_NODE
INPUT_NODE=$(echo "${INPUT_NODE:-${INPUT_CALL}-4}" | tr '[:lower:]' '[:upper:]')
ok "Node: $INPUT_NODE"

ask "Your sysop email address [sysop@example.com]:"
explain "Shown on the dashboard's About page and station map popup."
read -r INPUT_EMAIL
INPUT_EMAIL="${INPUT_EMAIL:-sysop@example.com}"
ok "Email: $INPUT_EMAIL"

# v1.5.100: shown under the logo in the menu ("K1AJD-4 · affiliated with TPRFN")
INPUT_NETWORK=""
if yesno "Is this station affiliated with TPRFN?" N; then
    INPUT_NETWORK="TPRFN"
    ok "The menu will show: $INPUT_NODE · affiliated with TPRFN"
else
    ok "The menu will show: $INPUT_NODE"
fi

ask "Your station latitude in decimal degrees (e.g. 40.7128) [0.0]:"
explain "Positive = North, negative = South. Use Google Maps if unsure."
read -r INPUT_LAT
INPUT_LAT="${INPUT_LAT:-0.0}"
ok "Latitude: $INPUT_LAT"

ask "Your station longitude in decimal degrees (e.g. -74.0060) [0.0]:"
explain "Positive = East, negative = West. (USA is negative.)"
read -r INPUT_LON
INPUT_LON="${INPUT_LON:-0.0}"
ok "Longitude: $INPUT_LON"

ask "Your CARTO map key for the APRS map (press Enter to skip and add it later):"
explain "Free from https://www.carto.com/basemaps/apikey/ . Without it the APRS"
explain "map works but shows \"API KEY REQUIRED\" across the map. See the guide, Step 10."
read -r INPUT_CARTO_KEY
INPUT_CARTO_KEY=$(echo "$INPUT_CARTO_KEY" | tr -d '[:space:]')
if [[ -z "$INPUT_CARTO_KEY" ]]; then
    warn "No CARTO map key - the APRS map will be stamped \"API KEY REQUIRED\" until you add one to config.php ('map' => 'carto_key')"
elif [[ ! "$INPUT_CARTO_KEY" =~ ^[A-Za-z0-9_-]{8,128}$ ]]; then
    warn "That doesn't look like a CARTO key (letters, numbers, _ and - only) - skipped; add it to config.php later"
    INPUT_CARTO_KEY=""
else
    ok "CARTO map key: set"
fi

# 2026-10-26: optional automatic NWS Warning/Watch bulletins (scripts/nws-auto-post.php)
NWS_AUTO="n"; NWS_STATE=""; NWS_DEST=""; NWS_EVENTS="'Warning', 'Watch'"; NWS_TZ="America/New_York"; NWS_DIGESTS=""
# Time zone for the times printed in the bulletins: the state's main zone
# (servers usually run on UTC). Edit 'timezone' in config.php if yours differs.
nws_state_tz() {
    case "$1" in
        AL|AR|IL|IA|KS|LA|MN|MS|MO|NE|ND|OK|SD|TN|TX|WI) echo "America/Chicago" ;;
        CO|ID|MT|NM|UT|WY) echo "America/Denver" ;;
        AZ)                echo "America/Phoenix" ;;
        CA|NV|OR|WA)       echo "America/Los_Angeles" ;;
        AK)                echo "America/Anchorage" ;;
        HI)                echo "Pacific/Honolulu" ;;
        PR|VI)             echo "America/Puerto_Rico" ;;
        GU|MP)             echo "Pacific/Guam" ;;
        AS)                echo "Pacific/Pago_Pago" ;;
        *)                 echo "America/New_York" ;;
    esac
}
NWS_STATES="AL AK AZ AR CA CO CT DE DC FL GA HI ID IL IN IA KS KY LA ME MD MA MI MN MS MO MT NE NV NH NJ NM NY NC ND OH OK OR PA RI SC SD TN TX UT VT VA WA WV WI WY PR VI GU AS MP"
ask "Post NWS weather Warnings and Watches to your BBS automatically? (optional)"
explain "Every 5 minutes the server checks api.weather.gov for your state and posts"
explain "each new Warning or Watch as a bulletin (e.g. WX@GA): never the same alert"
explain "twice, nothing already expired. Tornado bulletins are withdrawn from your BBS"
explain "once NWS says they are over, so a late copy is never forwarded."
explain "Posting by call area (WX@RN4BBS), extra copies and digest times can be set"
explain "later in the dashboard: Admin > Settings > NWS weather posting."
if yesno "Turn on automatic NWS bulletins?" N; then
    while true; do
        ask "Your 2-letter state code (e.g. GA, TX, NY):"
        explain "Alerts for this state are posted. US territories: PR VI GU AS MP."
        read -r NWS_STATE
        NWS_STATE=$(echo "$NWS_STATE" | tr -d '[:space:]' | tr '[:lower:]' '[:upper:]')
        if [[ -z "$NWS_STATE" ]]; then
            NWS_AUTO="n"; warn "No state entered - automatic NWS bulletins left off (config.php 'nws' => 'auto_post' to turn on later)"; break
        elif [[ " $NWS_STATES " == *" $NWS_STATE "* ]]; then
            break
        fi
        echo "  '$NWS_STATE' is not a US state/territory code. Try again, or press ENTER to skip."
    done
    if [[ -n "$NWS_STATE" ]]; then
        NWS_AUTO="y"
        NWS_TZ=$(nws_state_tz "$NWS_STATE")
        ask "Bulletin address to post them to [WX@$NWS_STATE]:"
        explain "Use a flood area your forwarding partners carry (e.g. WX@$NWS_STATE, WX@USA)."
        read -r NWS_DEST
        NWS_DEST=$(echo "${NWS_DEST:-WX@$NWS_STATE}" | tr -d '[:space:]' | tr '[:lower:]' '[:upper:]')
        if [[ ! "$NWS_DEST" =~ ^[A-Z0-9][A-Z0-9_.#@-]{0,59}$ ]]; then
            warn "'$NWS_DEST' is not a valid BBS address - using WX@$NWS_STATE"
            NWS_DEST="WX@$NWS_STATE"
        fi
        ask "Which alerts?  1 = Warnings and Watches   2 = Warnings only   [1]:"
        explain "Watches add Tornado / Severe Thunderstorm / Hurricane Watches etc."
        read -r _nws_ev
        [[ "$_nws_ev" == "2" ]] && NWS_EVENTS="'Warning'"
        ask "When to post?  1 = urgent alerts at once, the rest in two digests a day   2 = every alert as it is issued   [1]:"
        explain "1 (recommended) keeps the network quiet: Tornado, Severe Thunderstorm, Flash"
        explain "Flood, Hurricane and similar go out at once; other alerts are gathered into"
        explain "one bulletin at 06:00 and 18:00. 2 sends one bulletin per alert, which on a"
        explain "stormy day can be dozens."
        read -r _nws_when
        if [[ "$_nws_when" == "2" ]]; then NWS_DIGESTS=""; else NWS_DIGESTS="'06:00', '18:00'"; fi
        ok "Automatic NWS bulletins: $NWS_STATE -> $NWS_DEST ($( [[ "$_nws_ev" == "2" ]] && echo "Warnings only" || echo "Warnings and Watches" ), $( [[ -n "$NWS_DIGESTS" ]] && echo "urgent at once, digests 06:00 and 18:00" || echo "each as issued" ))"
    fi
else
    ok "Automatic NWS bulletins: off (turn on later: Admin > Settings > NWS weather posting)"
fi

# v1.6.1-p22: problem alerts to the sysop's phone through the free ntfy app
NOTIFY="n"; NOTIFY_TOPIC=""
ask "Send problem alerts to your phone? (optional)"
explain "Every 2 minutes the server checks LinBPQ, its modems, the radio, forwarding"
explain "partners, disk space and the database. A problem that lasts 10 minutes sends"
explain "one message to the free ntfy app on your phone, and another when it clears."
explain "You'll get a private topic name to subscribe to in the app. Later: Maintenance >"
explain "Phone alerts, or sudo bash tools/phone-alerts-setup.sh (User Manual §10.24)."
if yesno "Turn on phone alerts with ntfy?" N; then
    NOTIFY="y"
    _nc=$(echo "$INPUT_CALL" | tr -dc 'A-Za-z0-9' | tr '[:lower:]' '[:upper:]')
    NOTIFY_TOPIC="BPQ-Dashboard-${_nc:-STATION}-$(tr -dc 'a-z0-9' </dev/urandom | head -c 10)"
    ok "Phone alerts: on, topic $NOTIFY_TOPIC (shown again at the end)"
else
    ok "Phone alerts: off (sudo bash tools/phone-alerts-setup.sh turns them on later)"
fi

# p58: the other optional features, each explained, all changeable later on
# Admin > Settings (User Manual §10.23, §10.32, §10.40).
DAILY_REPORT="y"
ask "Send yourself a daily sysop report? (recommended)"
explain "Every morning at 06:40 one private BBS message to your callsign lists only"
explain "what needs attention: System Audit warnings, LinBPQ restarts, forwarding"
explain "partners that never got through, stalled mail. Fine areas get one OK line."
yesno "Send the daily report?" Y || DAILY_REPORT="n"
ok "Daily sysop report: $( [[ "$DAILY_REPORT" == "y" ]] && echo "on (06:40, private BBS message)" || echo "off (Admin > Settings > Daily sysop report)" )"

PUBLIC_STATUS="n"
ask "Share a live status summary for your own web site? (optional)"
explain "public-status.php gives a station home page a short public summary: node on"
explain "the air, modems ready, what the radio scans, recent RF sessions, bands worked,"
explain "messages by medium and weather alerts. Counts and times only: never addresses,"
explain "ports, passwords or message contents. Answer N unless you have a web site"
explain "that will show it (User Manual §10.23)."
yesno "Turn on the live status?" N && PUBLIC_STATUS="y"
ok "Live status for your web site: $( [[ "$PUBLIC_STATUS" == "y" ]] && echo on || echo "off (Admin > Settings > Live status)" )"

HF_PATH_TEST="n"
ask "Test the HF path to your forwarding partners automatically? (optional, transmits)"
explain "Partners whose connect scripts try NET/ROM or the internet first may go days"
explain "without using the radio. This gives each partner with an HF line in its script"
explain "a short HF test connect (about a minute, no mail moved) when it has had no"
explain "successful HF session for 24-36 hours, inside its own schedule and only on"
explain "automatic-control frequencies. Y starts it in WATCH-ONLY mode: it only lists"
explain "what it would test. Turn on transmitting later in Admin > Settings > HF path"
explain "test once you have checked the plan (User Manual §10.40)."
yesno "Set up the HF path test (watch only for now)?" N && HF_PATH_TEST="y"
ok "HF path test: $( [[ "$HF_PATH_TEST" == "y" ]] && echo "on, watch only (nothing is transmitted until you switch it to live)" || echo "off (Admin > Settings > HF path test)" )"

VISITORS="y"
ask "Count visits to your web sites? (optional, Admin > Visitors)"
explain "Reads nginx's logs every 10 minutes: page views per day, which pages, the town"
explain "and country visitors are in, and where they came from. IP addresses are not"
explain "kept: the place comes from a free location database (DB-IP, about 125 MB,"
explain "downloaded once a month) and visitors get an id that changes every day."
explain "Robots, API calls and your own LAN are left out (User Manual §10.43)."
yesno "Count web site visits?" Y || VISITORS="n"
ok "Visitor counting: $( [[ "$VISITORS" == "y" ]] && echo "on (Admin > Visitors)" || echo "off (Admin > Settings > Visitors)" )"

# 2026-10-27: VARA HF's session log for RF Connections arrives as syslog
# (UDP 514). Debian 12 doesn't install rsyslog, and nothing received UDP
# syslog before this question. Installation Manual §10.11.
# v1.5.19: TPRFN stations whose VARA HF sends its syslog to the TPRFN server
# can have the dashboard download their log from there instead (vara-remote).
VARA_SYSLOG="n"; VARA_IP=""; VARA_REMOTE="n"; VARA_REMOTE_URL=""
INPUT_CALL_LC=$(echo "$INPUT_CALL" | tr '[:upper:]' '[:lower:]')
ask "Where should RF Connections get your VARA HF log?"
explain "RF Connections is built from VARA HF's session log, which the registered"
explain "VARA HF sends as syslog (VARA Settings > VARA Setup > Syslog)."
explain "  1 = VARA HF sends it to THIS server (the installer sets up the receiver)"
explain "  2 = VARA HF sends it to the TPRFN server, which keeps a copy for you"
explain "      (the dashboard downloads it every 5 minutes)"
explain "  3 = Not used (no VARA HF here; RF Connections stays empty)"
read -r -p "  Choose 1, 2 or 3 [1]: " _vsrc
case "${_vsrc:-1}" in
    2)
        VARA_REMOTE="y"
        while true; do
            ask "Web address of your VARA log on the TPRFN server:"
            explain "The TPRFN server admin sets this file up for your station and gives you the"
            explain "address; it ends in /${INPUT_CALL_LC}.vara. Check it opens in a browser first:"
            explain "it should show lines with VARAHF in them. Enter = skip (set it later in"
            explain "config.php 'vara_remote')."
            read -r VARA_REMOTE_URL || VARA_REMOTE_URL=""
            VARA_REMOTE_URL=$(echo "$VARA_REMOTE_URL" | tr -d '[:space:]')
            [[ -z "$VARA_REMOTE_URL" ]] && break
            [[ "$VARA_REMOTE_URL" =~ ^https?://[^[:space:]\'\"]+$ ]] && break
            echo "  '$VARA_REMOTE_URL' is not a web address (https://...). Try again, or press ENTER to skip."
        done
        if [[ -z "$VARA_REMOTE_URL" ]]; then
            VARA_REMOTE="n"
            warn "No TPRFN address given - VARA log download left off (config.php 'vara_remote', Installation Manual §10.11)"
        else
        ok "VARA HF log: downloaded every 5 minutes from $VARA_REMOTE_URL"
        fi
        ;;
    3)
        ok "VARA HF log: not used (Installation Manual §10.11 to set it up later)"
        ;;
    *)
        explain "In VARA HF: tick Syslog, Syslog Host = this server's IP address, port 514,"
        explain "Station Name = H-<VARA call-SSID> (e.g. H-${INPUT_CALL}-7). The installer"
        explain "sets up rsyslog on UDP 514, accepting only the VARA computer."
        while true; do
            ask "IP address of the computer running VARA HF (Enter = VARA runs on this server):"
            explain "Usually a Windows PC on your network, e.g. 192.168.1.50. Give it a fixed"
            explain "address (DHCP reservation in your router) so this stays right."
            read -r VARA_IP
            VARA_IP=$(echo "$VARA_IP" | tr -d '[:space:]')
            if [[ -z "$VARA_IP" ]]; then VARA_IP="127.0.0.1"; break; fi
            if [[ "$VARA_IP" =~ ^([0-9]{1,3})\.([0-9]{1,3})\.([0-9]{1,3})\.([0-9]{1,3})$ ]] \
               && (( BASH_REMATCH[1] <= 255 && BASH_REMATCH[2] <= 255 && BASH_REMATCH[3] <= 255 && BASH_REMATCH[4] <= 255 )); then
                break
            fi
            echo "  '$VARA_IP' is not an IPv4 address (like 192.168.1.50). Try again, or press ENTER for this server."
        done
        VARA_SYSLOG="y"
        ok "VARA HF log: received from $( [[ "$VARA_IP" == "127.0.0.1" ]] && echo "this server" || echo "$VARA_IP" ) on UDP 514"
        ;;
esac

# ============================================================================
hdr "STEP 2 — Tell me about your BPQ node"
# ============================================================================

ask "What port does your BPQ telnet listen on? [8010]:"
explain "Open your bpq32.cfg in a text editor. Look in the TELNET section"
explain "for a line like 'TCPPORT=8010'. Use that number."
read -r INPUT_BPQ_PORT
INPUT_BPQ_PORT="${INPUT_BPQ_PORT:-8010}"
ok "BPQ telnet port: $INPUT_BPQ_PORT"

ask "Your BPQ sysop username (from bpq32.cfg USER= line) [SYSOP]:"
explain "In bpq32.cfg, look for lines like:  USER=tony,mypassword,W1AW-4,..."
explain "The first field after USER= is the username."
read -r INPUT_BPQ_USER
INPUT_BPQ_USER="${INPUT_BPQ_USER:-SYSOP}"
ok "BPQ username: $INPUT_BPQ_USER"

ask "Your BPQ sysop password:"
explain "The second field on the USER= line. This is stored in config.php"
explain "with mode 0640 so only the web server can read it."
read -rs INPUT_BPQ_PASS; echo
INPUT_BPQ_PASS="${INPUT_BPQ_PASS:-CHANGE_THIS_PASSWORD}"
ok "BPQ password recorded (hidden)"

ask "Path to the folder that contains your bpq32.cfg [/opt/linbpq]:"
explain "This is the folder where LinBPQ runs. The dashboard will create"
explain "a symlink from /var/www/bpq-dashboard/logs to LinBPQ's logs folder"
explain "so the log viewer pages can read your BBS and VARA logs."
read -r INPUT_LINBPQ_DIR
INPUT_LINBPQ_DIR="${INPUT_LINBPQ_DIR:-/opt/linbpq}"
if [[ -d "$INPUT_LINBPQ_DIR" ]]; then
    ok "LinBPQ directory exists: $INPUT_LINBPQ_DIR"
else
    warn "LinBPQ directory $INPUT_LINBPQ_DIR does not exist yet."
    warn "The log-viewer pages won't have anything to read until LinBPQ is set up."
fi

# ── 2026-12-27 (K1AJD): check the answers against the real LinBPQ ─────────────
# Nothing here stops the install; it says what looks wrong while it's easy to fix.
if [[ -d "$INPUT_LINBPQ_DIR" && ! -f "$INPUT_LINBPQ_DIR/bpq32.cfg" ]]; then
    _found=$(find /opt /home /usr/local /root /srv -maxdepth 4 -name bpq32.cfg -type f 2>/dev/null | head -3 | xargs -r -n1 dirname)
    warn "There is no bpq32.cfg in $INPUT_LINBPQ_DIR."
    if [[ -n "$_found" ]]; then
        explain "bpq32.cfg was found in: $(echo $_found)"
        _first=$(echo "$_found" | head -1)
        if yesno "Use $_first instead?" Y; then INPUT_LINBPQ_DIR="$_first"; ok "LinBPQ directory: $INPUT_LINBPQ_DIR"; fi
    fi
fi
if [[ -f "$INPUT_LINBPQ_DIR/bpq32.cfg" ]]; then
    # TCPPORT in the telnet port's CONFIG block (the first one in the file)
    _cfgport=$(tr -d '\r' < "$INPUT_LINBPQ_DIR/bpq32.cfg" | grep -iE '^[[:space:]]*TCPPORT[[:space:]]*=' | head -1 | sed -E 's/.*=[[:space:]]*([0-9]+).*/\1/')
    if [[ -n "$_cfgport" && "$_cfgport" != "$INPUT_BPQ_PORT" ]]; then
        warn "bpq32.cfg says TCPPORT=$_cfgport, but you entered $INPUT_BPQ_PORT."
        if yesno "Use $_cfgport (from bpq32.cfg)?" Y; then INPUT_BPQ_PORT="$_cfgport"; ok "BPQ telnet port: $INPUT_BPQ_PORT"; fi
    fi
fi
if ss -Hltn "sport = :$INPUT_BPQ_PORT" 2>/dev/null | grep -q .; then
    _who=$(ss -Hltnp "sport = :$INPUT_BPQ_PORT" 2>/dev/null | grep -o 'users:(("[^"]*' | head -1 | cut -d'"' -f2)
    if [[ -z "$_who" || "${_who,,}" == *bpq* ]]; then
        ok "LinBPQ is answering on port $INPUT_BPQ_PORT"
    else
        warn "Port $INPUT_BPQ_PORT is used by '$_who', not LinBPQ. Check TCPPORT in bpq32.cfg."
    fi
else
    warn "Nothing is listening on port $INPUT_BPQ_PORT right now."
    explain "Either LinBPQ isn't running (start it: sudo systemctl start linbpq, or however you run it)"
    explain "or the port is different (TCPPORT in bpq32.cfg). The install carries on; until"
    explain "the dashboard can reach that port, the BBS, Chat and Telnet pages will say so."
fi

# ============================================================================
hdr "STEP 3 — System update"
# ============================================================================
# 1.6.2-p9 (KE4QCM): room to work. His Pi ran short of disk, and another
# program once took the memory MariaDB needed to start.
_free_mb() { df -Pm "$1" 2>/dev/null | awk 'NR==2 {print $4}'; }
_root_mb=$(_free_mb /); _var_mb=$(_free_mb /var)
_low_mb=$(( ${_var_mb:-${_root_mb:-0}} < ${_root_mb:-0} ? ${_var_mb:-0} : ${_root_mb:-0} ))
if [[ -n "$_root_mb" ]] && (( _low_mb < 1024 )); then
    err "Only $(( _low_mb ))MB free on the disk. The install needs about 1 GB (packages, PHP, the database)."
    explain "Make room first (for example: sudo apt clean; sudo journalctl --vacuum-size=100M),"
    explain "then run the installer again. See what is using it: sudo du -xh / --max-depth=2 | sort -h | tail"
    yesno "Continue anyway?" N || die "Stopped: not enough free disk space."
elif [[ -n "$_root_mb" ]] && (( _low_mb < 3072 )); then
    warn "$(( _low_mb ))MB free on the disk: enough to install, but the logs and database grow. 3 GB or more is better."
fi
_mem_mb=$(awk '/^MemAvailable:/ {print int($2/1024)}' /proc/meminfo 2>/dev/null)
if [[ -n "$_mem_mb" ]] && (( _mem_mb < 300 )); then
    warn "Only ${_mem_mb}MB of memory is free. The database may fail to start."
    explain "What is using most of it now:"
    ps -eo rss=,comm= --sort=-rss 2>/dev/null | head -3 | awk '{printf "      %s  %dMB\n", $2, $1/1024}'
    explain "Stop anything you don't need on this machine, or add swap, before going on."
    yesno "Continue anyway?" Y || die "Stopped: not enough free memory."
fi
say "Refreshing the package index (apt update). This downloads the list"
say "of available packages from your distribution's servers — no software"
say "is installed yet."
if apt-get update -qq; then
    ok "Package index refreshed"
else
    warn "apt-get update reported a problem. Continuing anyway."
fi
# v1.5.102: waiting updates first (with the fresh index), then automatic security updates
if declare -F sc_updates >/dev/null; then
    sc_updates
    sc_offer_updates
    sc_offer_auto
fi

# v1.5.97: Station > Modems reads modem windows with xwininfo (x11-utils) and
# xwd (x11-apps). Installed only where an X desktop runs (VARA under Wine).
x_desktop_tools() {
    pgrep -x 'Xtigervnc|Xvnc|Xorg' >/dev/null 2>&1 || return 0
    command -v xwininfo >/dev/null 2>&1 && command -v xwd >/dev/null 2>&1 && return 0
    apt-get install -y -q x11-utils x11-apps >/dev/null 2>&1 \
        && ok "x11-utils and x11-apps installed (Station → Modems takes pictures of the modem windows)" \
        || warn "Couldn't install x11-utils x11-apps: Station → Modems can't show modem windows until they are (sudo apt install x11-utils x11-apps)"
}

# ============================================================================
hdr "STEP 4 — Detect or install a web server"
# ============================================================================

WEBSERVER=""
WEB_USER="www-data"
# v1.5.19 (K5DAT): the sysop chooses the web server and port. When the
# machine already serves other sites (e.g. nginx as a reverse proxy), the
# installer adds the dashboard as its own site on its own port and leaves
# every existing site, default site and port alone.
WEB_PORT="80"; WEB_BIND=""; WEB_SERVER_NAME="_"; WEB_SHARED="n"; APACHE_FRESH="n"; NGINX_FRESH="n"

nginx_present()  { systemctl is-active --quiet nginx 2>/dev/null || command -v nginx >/dev/null 2>&1; }
apache_present() { systemctl is-active --quiet apache2 2>/dev/null || command -v apache2 >/dev/null 2>&1; }
# Sites other than the stock default and an earlier bpq-dashboard
nginx_other_sites() {
    local f out=()
    for f in /etc/nginx/sites-enabled/* /etc/nginx/conf.d/*.conf; do
        [[ -e "$f" ]] || continue
        case "$(basename "$f")" in default|bpq-dashboard|bpq-dashboard.conf) continue ;; esac
        grep -qs 'server[[:space:]]*{' "$f" && out+=("$(basename "$f")")
    done
    echo "${out[*]:-}"
}
apache_other_sites() {
    local f out=()
    for f in /etc/apache2/sites-enabled/*.conf; do
        [[ -e "$f" ]] || continue
        case "$(basename "$f")" in 000-default.conf|bpq-dashboard.conf) continue ;; esac
        out+=("$(basename "$f")")
    done
    echo "${out[*]:-}"
}
port_in_use() { ss -Hltn "sport = :$1" 2>/dev/null | grep -q .; }
# 1.6.2-p8 (WA5GM): a web server with nothing of the owner's on it: no sites
# but its stock default, and /var/www/html holding only the stock welcome page.
# (A failed earlier install can leave one running on port 80.)
webroot_stock() {
    local f
    [[ -d /var/www/html ]] || return 0
    for f in /var/www/html/* /var/www/html/.[!.]*; do
        [[ -e "$f" ]] || continue
        case "$(basename "$f")" in index.html|index.nginx-debian.html) ;; *) return 1 ;; esac
    done
    return 0
}
OTHER_OFF=""   # the other web server, if switched off below

DEF_WS="1"
# Apache becomes the suggestion only when it serves something of yours (1.6.2-p8:
# an Apache with only its welcome page made WA5GM's first install pick Apache)
if ! nginx_present && apache_present && { [[ -n "$(apache_other_sites)" ]] || ! webroot_stock; }; then DEF_WS="2"; fi
HAVE_NGINX=$(nginx_present && echo y || echo n); HAVE_APACHE=$(apache_present && echo y || echo n)
NGINX_OTHERS=$( [[ "$HAVE_NGINX" == "y" ]] && nginx_other_sites ); APACHE_OTHERS=$( [[ "$HAVE_APACHE" == "y" ]] && apache_other_sites )
say "Found: nginx $( [[ "$HAVE_NGINX" == "y" ]] && echo "installed${NGINX_OTHERS:+ (other sites: $NGINX_OTHERS)}" || echo "not installed" );" \
    "Apache $( [[ "$HAVE_APACHE" == "y" ]] && echo "installed${APACHE_OTHERS:+ (other sites: $APACHE_OTHERS)}" || echo "not installed" )"
ask "Which web server should run the dashboard?"
explain "  1 = nginx (recommended; installed if it isn't here)"
explain "  2 = Apache (installed if it isn't here)"
explain "If this machine already uses one of them for other sites (for example nginx"
explain "as a reverse proxy), the installer adds the dashboard as a separate site and"
explain "does not change your existing sites."
read -r -p "  Choose 1 or 2 [$DEF_WS]: " _ws
[[ "${_ws:-$DEF_WS}" == "2" ]] && WEBSERVER="apache2" || WEBSERVER="nginx"

# 1.6.2-p8 (WA5GM): the other web server is running but serves nothing of
# yours: offer to switch it off so the dashboard can have port 80, instead of
# moving the dashboard to 8080 beside a web server doing nothing.
if [[ "$WEBSERVER" == "nginx" ]]; then OTHER_SVC=apache2; OTHER_NAME=Apache; OTHER_SITES="$APACHE_OTHERS"
else OTHER_SVC=nginx; OTHER_NAME=nginx; OTHER_SITES="$NGINX_OTHERS"; fi
if systemctl is-active --quiet "$OTHER_SVC" 2>/dev/null && [[ -z "$OTHER_SITES" ]] && webroot_stock; then
    explain "$OTHER_NAME is running here but only shows its own welcome page: no web sites"
    explain "of yours (perhaps left from an earlier install attempt). The dashboard can"
    explain "have port 80 if $OTHER_NAME is switched off. Nothing of yours is removed;"
    explain "to bring it back later: sudo systemctl enable --now $OTHER_SVC"
    if yesno "Switch $OTHER_NAME off and give the dashboard port 80?" Y; then
        systemctl disable --now "$OTHER_SVC" >/dev/null 2>&1 \
            && { OTHER_OFF="$OTHER_SVC"; ok "$OTHER_NAME switched off (sudo systemctl enable --now $OTHER_SVC brings it back)"; } \
            || warn "Couldn't switch $OTHER_NAME off; the dashboard gets its own port instead."
    fi
fi

# Shared machine: the chosen server has other sites, or the other server runs
if [[ "$WEBSERVER" == "nginx" ]]; then
    [[ -n "$NGINX_OTHERS" ]] || systemctl is-active --quiet apache2 2>/dev/null && WEB_SHARED="y"
else
    [[ -n "$APACHE_OTHERS" ]] || systemctl is-active --quiet nginx 2>/dev/null && WEB_SHARED="y"
fi
if [[ "$WEB_SHARED" == "y" ]]; then
    explain "This machine already serves other sites, so the dashboard gets its own port"
    explain "and nothing that is there now is changed (no default site removed, port 80"
    explain "left to what uses it). Your reverse proxy can then forward to it."
    DEF_PORT="8080"
else
    DEF_PORT="80"
fi
while true; do
    ask "Port for the dashboard [$DEF_PORT]:"
    read -r WEB_PORT || die "No answer (input closed) at the port question."
    WEB_PORT="${WEB_PORT:-$DEF_PORT}"
    if [[ ! "$WEB_PORT" =~ ^[0-9]+$ ]] || (( WEB_PORT < 1 || WEB_PORT > 65535 )); then
        echo "  '$WEB_PORT' is not a port number."; continue
    fi
    # In use by something other than the server we're about to configure on 80
    if port_in_use "$WEB_PORT" && ! { [[ "$WEB_SHARED" == "n" ]] && [[ "$WEB_PORT" == "80" ]]; }; then
        echo "  Port $WEB_PORT is already in use on this machine: $(ss -Hltnp "sport = :$WEB_PORT" 2>/dev/null | grep -o 'users:(("[^"]*' | head -1 | cut -d'"' -f2)"
        echo "  Choose another (e.g. 8080, 8081)."; continue
    fi
    break
done
[[ "$WEB_PORT" != "80" ]] && WEB_SHARED="y"
# 1.6.2-p8 (WA5GM): asked only when this machine really serves other sites
# (a reverse proxy is one of them), in plain words, and a Yes is confirmed:
# it makes the dashboard unreachable from every other computer.
if [[ "$WEB_SHARED" == "y" && -n "$NGINX_OTHERS$APACHE_OTHERS" ]]; then
    ask "Do you run a reverse proxy on this machine (one of your existing sites forwarding a host name to the dashboard)?"
    explain "Answer Yes ONLY if so: the dashboard then listens on 127.0.0.1 and other"
    explain "computers on your network can NOT open it directly, only through that proxy."
    explain "Not sure? Answer No: the dashboard is then reachable at this machine's address."
    if yesno "Reverse proxy only (listen on 127.0.0.1)?" N; then
        if yesno "Sure? Other computers will not be able to open http://$(hostname -I 2>/dev/null | awk '{print $1}'):$WEB_PORT" N; then
            WEB_BIND="127.0.0.1"
        else
            ok "Listening on all addresses: other computers on your network can open it"
        fi
    fi
elif [[ "$WEB_SHARED" == "y" ]]; then
    explain "No other sites here, so no reverse proxy: the dashboard listens on all addresses."
fi
ok "Web server: $WEBSERVER, port $WEB_PORT$( [[ -n "$WEB_BIND" ]] && echo " on 127.0.0.1 only" )$( [[ "$WEB_SHARED" == "y" ]] && echo "; existing sites left as they are" )"

if [[ "$WEBSERVER" == "nginx" ]]; then
    if ! command -v nginx >/dev/null 2>&1; then
        say "Installing nginx..."
        NGINX_FRESH="y"
        POLICY_RCD=""   # don't start it on port 80 while another server holds it
        if port_in_use 80 && [[ ! -e /usr/sbin/policy-rc.d ]]; then
            printf '#!/bin/sh\nexit 101\n' > /usr/sbin/policy-rc.d && chmod 755 /usr/sbin/policy-rc.d && POLICY_RCD=y
        fi
        apt-get install -y -qq nginx; _rc=$?
        [[ -n "$POLICY_RCD" ]] && rm -f /usr/sbin/policy-rc.d
        (( _rc == 0 )) && ok "Installed nginx" || die "Failed to install nginx. Check the log."
    else
        ok "nginx is installed"
    fi
else
    if ! command -v apache2 >/dev/null 2>&1; then
        say "Installing Apache..."
        APACHE_FRESH="y"
        # Don't let the package start Apache on port 80 while another server
        # holds it (the start would fail and leave apt in an error state).
        POLICY_RCD=""
        if port_in_use 80 && [[ ! -e /usr/sbin/policy-rc.d ]]; then
            printf '#!/bin/sh\nexit 101\n' > /usr/sbin/policy-rc.d && chmod 755 /usr/sbin/policy-rc.d && POLICY_RCD=y
        fi
        apt-get install -y -qq apache2; _rc=$?
        [[ -n "$POLICY_RCD" ]] && rm -f /usr/sbin/policy-rc.d
        (( _rc == 0 )) && ok "Installed Apache" || die "Failed to install Apache. Check the log."
    else
        ok "Apache is installed"
    fi
    # Apache on another port: Listen there and stop listening on 80 only if
    # the installer just put Apache here (an existing Apache keeps its ports).
    if [[ "$WEB_PORT" != "80" || -n "$WEB_BIND" ]]; then
        LISTEN_LINE="Listen ${WEB_BIND:+$WEB_BIND:}$WEB_PORT"
        if [[ "$APACHE_FRESH" == "y" ]]; then
            sed -i -E 's/^([[:space:]]*Listen[[:space:]]+80)[[:space:]]*$/# \1   # BPQ Dashboard install.sh: port 80 belongs to another web server/' /etc/apache2/ports.conf
            a2dissite 000-default >/dev/null 2>&1 || true
        fi
        grep -qxF "$LISTEN_LINE" /etc/apache2/ports.conf || echo "$LISTEN_LINE   # BPQ Dashboard (install.sh)" >> /etc/apache2/ports.conf
        ok "Apache listens on ${WEB_BIND:+$WEB_BIND:}$WEB_PORT (/etc/apache2/ports.conf)"
    fi
fi

# A just-installed nginx's stock site listens on 80; with another server on
# 80 it would stop nginx starting at all. It is ours to remove.
if [[ "$WEBSERVER" == "nginx" && "$NGINX_FRESH" == "y" && "$WEB_SHARED" == "y" ]]; then
    rm -f /etc/nginx/sites-enabled/default
fi

# Make sure it's running and enabled
systemctl enable --now "$WEBSERVER" >/dev/null 2>&1 || \
    warn "Could not enable/start $WEBSERVER — please check 'systemctl status $WEBSERVER'"

# ============================================================================
hdr "STEP 5 — Install PHP and Python"
# ============================================================================

# PHP-FPM (with sensible extensions for the dashboard's needs)
PHP_PKGS=(php-fpm php-cli php-curl php-json php-mbstring php-xml php-mysql php-sqlite3 php-gd)
say "Installing PHP and the extensions the dashboard needs..."
if apt-get install -y -qq "${PHP_PKGS[@]}"; then
    ok "PHP installed"
else
    err "Failed to install PHP packages"
    die "Cannot continue without PHP. Check the log, fix the issue (often a bad" \
        "package name for your distro version), and re-run this script."
fi

# Detect the PHP-FPM version (e.g. php8.3-fpm, php8.5-fpm).
# 2026-10-30 (KG9NI's Ubuntu / PHP 8.5 report): the old code took the first
# '*fpm.sock' that `find` listed and fell back to /run/php/php-fpm.sock. That
# name is only a generic alias link (or missing), so nginx was written with a
# socket that didn't exist and every PHP page failed. Now the version comes
# from the CLI PHP that apt just installed (the php-fpm meta-package pulls the
# same version), the socket is read from that version's pool file, and the
# nginx config always gets the real, versioned path.
PHP_VER=$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;' 2>/dev/null)
PHP_FPM_SVC=""
if [[ -n "$PHP_VER" ]] && systemctl list-unit-files "php${PHP_VER}-fpm.service" 2>/dev/null | grep -q "php${PHP_VER}-fpm"; then
    PHP_FPM_SVC="php${PHP_VER}-fpm"
fi
if [[ -z "$PHP_FPM_SVC" ]]; then
    # CLI and FPM versions differ, or no CLI: take the newest FPM unit installed
    PHP_FPM_SVC=$(systemctl list-unit-files --type=service 2>/dev/null | \
                  awk '$1 ~ /^php[0-9]+\.[0-9]+-fpm\.service$/ {sub(/\.service$/,"",$1); print $1}' | \
                  sort -V | tail -1)
    [[ -n "$PHP_FPM_SVC" ]] && PHP_VER="${PHP_FPM_SVC#php}" && PHP_VER="${PHP_VER%-fpm}"
fi
if [[ -n "$PHP_FPM_SVC" ]]; then
    systemctl enable --now "$PHP_FPM_SVC" >/dev/null 2>&1
    if systemctl is-active --quiet "$PHP_FPM_SVC"; then
        ok "PHP-FPM running: $PHP_FPM_SVC"
    else
        warn "$PHP_FPM_SVC is installed but did not start. Check: sudo systemctl status $PHP_FPM_SVC"
    fi
else
    warn "Could not detect a PHP-FPM service. PHP pages may not work."
fi

# Find the FPM socket. The pool file's 'listen =' line is the truth; the
# default is /run/php/php<ver>-fpm.sock.
PHP_FPM_SOCK=""
PHP_POOL="/etc/php/${PHP_VER}/fpm/pool.d/www.conf"
if [[ -n "$PHP_VER" && -f "$PHP_POOL" ]]; then
    PHP_FPM_SOCK=$(awk -F= '/^[[:space:]]*listen[[:space:]]*=/ {gsub(/[[:space:]]/,"",$2); print $2; exit}' "$PHP_POOL")
    [[ "$PHP_FPM_SOCK" == /* ]] || PHP_FPM_SOCK=""   # a TCP listen (127.0.0.1:9000) isn't a socket path
fi
[[ -z "$PHP_FPM_SOCK" && -n "$PHP_VER" ]] && PHP_FPM_SOCK="/run/php/php${PHP_VER}-fpm.sock"
if [[ -z "$PHP_FPM_SOCK" ]]; then
    # Last resort: a real versioned socket that exists (never the generic alias)
    PHP_FPM_SOCK=$(find /run/php /var/run/php -maxdepth 1 -name 'php*.*-fpm.sock' -type s 2>/dev/null | sort -V | tail -1)
fi
# The socket appears a moment after the service starts — wait up to 10 s.
for _ in $(seq 1 10); do [[ -n "$PHP_FPM_SOCK" && -S "$PHP_FPM_SOCK" ]] && break; sleep 1; done
if [[ -n "$PHP_FPM_SOCK" && -S "$PHP_FPM_SOCK" ]]; then
    ok "PHP-FPM socket: $PHP_FPM_SOCK"
else
    warn "PHP-FPM socket ${PHP_FPM_SOCK:-(unknown)} not found — PHP pages will show 502 Bad Gateway."
    warn "Check: ls -l /run/php/ ; sudo systemctl status ${PHP_FPM_SVC:-'php*-fpm'}"
    [[ -z "$PHP_FPM_SOCK" ]] && PHP_FPM_SOCK="/run/php/php-fpm.sock"
fi

# Python 3 plus pip and the libraries the daemon scripts need
PY_PKGS=(python3 python3-pip python3-requests python3-pexpect python3-serial python3-pymysql python3-reportlab python3-websockets)
say "Installing Python 3 and the libraries the dashboard daemons use..."
if apt-get install -y -qq "${PY_PKGS[@]}"; then
    ok "Python 3 installed"
else
    warn "Some Python packages failed to install — daemons may need manual fixup"
fi

# Useful utilities
say "Installing a few small utilities (curl, jq, sudo, rsyslog)..."
# rsyslog writes /var/log/syslog, which vara-logger reads (Debian 12 no longer
# installs it by default).
apt-get install -y -qq curl jq sudo rsync rsyslog >/dev/null 2>&1 && ok "Utilities installed"

# ============================================================================
# Give long-running pages (log parsing, reports) enough time: PHP's
# default 30 s limit is too short for some dashboard requests.
for d in /etc/php/*/fpm/conf.d /etc/php/*/apache2/conf.d; do
    [[ -d "$d" ]] && printf '; BPQ Dashboard (install.sh)\nmax_execution_time = 90\n' > "$d/99-bpq-dashboard.ini"
done
[[ -n "$PHP_FPM_SVC" ]] && systemctl restart "$PHP_FPM_SVC" >/dev/null 2>&1
ok "PHP time limit set to 90 seconds"

# ============================================================================
hdr "STEP 6 — Database (required for the Email Client)"
# ============================================================================

INSTALL_DB="n"
DB_NAME="bpqdash"
DB_USER="bpqdash"
DB_PASS=""

echo
echo "${BOLD}About the database:${NC}"
echo "The dashboard stores BBS messages, folders, and rules (Email Client),"
echo "RF connection history (RF Connections page), and propagation session"
echo "history/heatmaps in a small MariaDB database."
echo
echo "The Email Client will NOT work without this — message storage has no"
echo "fallback (the old JSON-file storage was fully replaced). RF Connections"
echo "degrades gracefully (falls back to slower log parsing) if skipped, but"
echo "the Email Client simply won't function at all."
echo
echo "Install it unless you have a specific reason not to."
echo

if command -v mysql >/dev/null 2>&1 || command -v mariadb >/dev/null 2>&1; then
    ok "MariaDB / MySQL is already installed"
    if yesno "Use it for the dashboard?" Y; then
        INSTALL_DB="y"
        # 2026-12-27: the client alone may be here, or the server stopped
        _dbsvc=""
        for _s in mariadb mysql mysqld; do
            systemctl list-unit-files "$_s.service" 2>/dev/null | grep -q "^$_s.service" && { _dbsvc="$_s"; break; }
        done
        if [[ -z "$_dbsvc" ]]; then
            warn "The database program is here but not its server (only the client was installed)."
            if yesno "Install the MariaDB server now?" Y && apt-get install -y -qq mariadb-server; then
                systemctl enable --now mariadb >/dev/null 2>&1; ok "MariaDB server installed and running"
            else
                err "No database server: continuing without the database."; INSTALL_DB="n"
            fi
        elif ! systemctl is-active --quiet "$_dbsvc"; then
            say "The database server ($_dbsvc) is stopped; starting it..."
            if systemctl enable --now "$_dbsvc" >/dev/null 2>&1 && systemctl is-active --quiet "$_dbsvc"; then
                ok "$_dbsvc started"
            else
                err "$_dbsvc would not start. Continuing without the database. Its last words:"
                journalctl -u "$_dbsvc" -n 6 --no-pager -o cat 2>/dev/null | sed 's/^/      /'
                explain "Often it is short of memory (another program using it: ps -eo rss,comm --sort=-rss | head)"
                explain "or of disk (df -h /var). Once it starts: sudo bash /var/www/bpq-dashboard/tools/db-setup.sh"
                INSTALL_DB="n"
            fi
        fi
    fi
else
    if yesno "Install MariaDB now?" Y; then
        say "Installing MariaDB..."
        if apt-get install -y -qq mariadb-server; then
            systemctl enable --now mariadb >/dev/null 2>&1
            ok "MariaDB installed and running"
            INSTALL_DB="y"
        else
            err "MariaDB install failed — continuing without database"
            INSTALL_DB="n"
        fi
    fi
fi

if [[ "$INSTALL_DB" == "y" ]]; then
    ask "Set a password for the dashboard's database user '$DB_USER':"
    explain "This is a brand-new password for a new MariaDB user that only"
    explain "the dashboard PHP code will use. It's NOT your BPQ sysop password."
    read -rs DB_PASS; echo
    # 2026-12-27: a ' or \ would break the SQL below and config.php
    while [[ "$DB_PASS" == *"'"* || "$DB_PASS" == *\\* ]]; do
        err "Please don't use ' (apostrophe) or \\ (backslash) in this password."
        ask "Database password (Enter for a random one):"
        read -rs DB_PASS; echo
    done
    if [[ -z "$DB_PASS" ]]; then
        # Generate a random password since user didn't pick one
        DB_PASS=$(head -c 16 /dev/urandom | base64 | tr -d '+/=' | head -c 20)
        say "No password entered — generated a random one and saved it to config.php"
    fi

    say "Creating database '$DB_NAME' and user '$DB_USER'..."
    db_setup_sql() {   # "$@" = how to log in as the database's root
        mysql "$@" <<-SQL 2>/dev/null
        CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4;
        CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
        ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
        GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
        FLUSH PRIVILEGES;
SQL
    }
    db_setup_sql_as_mysql() {   # the same, as the database's own system user
        runuser -u mysql -- mysql --protocol=socket <<-SQL 2>/dev/null
        CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4;
        CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
        ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
        GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
        FLUSH PRIVILEGES;
SQL
    }
    DB_OK=n
    if db_setup_sql --protocol=socket -u root; then
        DB_OK=y
    # 1.6.2-p9 (KE4QCM): root has a password, but MariaDB 10.4+ also lets its own
    # system user 'mysql' in through the socket without one (Debian, Raspberry Pi OS)
    elif id mysql >/dev/null 2>&1 && db_setup_sql_as_mysql; then
        DB_OK=y; ok "Logged in as the database's own system user (mysql); no root password needed"
    else
        # 2026-12-27: a database first installed for something else often has a
        # root password instead of the usual Debian socket login. Ask for it once;
        # it is used for this step only and never saved or shown.
        warn "The database didn't let this installer in as its administrator (root)."
        explain "That usually means MariaDB / MySQL was set up earlier with a root password."
        explain "Type that password to let the installer create the dashboard's own database"
        explain "and user. It is used for this step only and is not saved anywhere."
        explain "(Press Enter to skip: the dashboard installs without the Email Client's database.)"
        for _try in 1 2 3; do
            ask "Database root password (attempt $_try of 3):"
            read -rs _DBROOT; echo
            [[ -z "$_DBROOT" ]] && break
            if MYSQL_PWD="$_DBROOT" db_setup_sql -u root; then DB_OK=y; break; fi
            err "That password didn't work."
        done
        unset _DBROOT
    fi
    if [[ "$DB_OK" == y ]]; then
        ok "Database and user created"

        # Load every base schema (2026-09-26: was only 3 of the 6, which
        # left Traffic, System Logs and the network sessions/stations
        # tables missing on a fresh install). All are safe to re-run.
        # The sql/2026-09-* files are UPGRADE migrations: no-ops on a fresh
        # database, but they add new columns when re-run over an older one.
        say "Loading database schemas..."
        SCHEMA_OK=0
        SCHEMA_TOTAL=0
        # v1.5.19: the list lives in sql/migrations.list (update.sh uses it too)
        for SCHEMA_FILE in $(grep -vE '^[[:space:]]*(#|$)' "$SCRIPT_DIR/sql/migrations.list" | sed "s|^|$SCRIPT_DIR/|")
        do
            [[ -f "$SCHEMA_FILE" ]] || continue
            SCHEMA_TOTAL=$((SCHEMA_TOTAL + 1))
            if MYSQL_PWD="$DB_PASS" mysql -u "$DB_USER" "$DB_NAME" < "$SCHEMA_FILE" >/dev/null 2>&1; then
                ok "Loaded $(basename "$SCHEMA_FILE")"
                SCHEMA_OK=$((SCHEMA_OK + 1))
            else
                warn "$(basename "$SCHEMA_FILE") didn't load cleanly — re-run manually: mysql -u $DB_USER -p $DB_NAME < $SCHEMA_FILE"
            fi
        done
        if [[ "$SCHEMA_OK" -lt "$SCHEMA_TOTAL" ]]; then
            warn "$((SCHEMA_TOTAL - SCHEMA_OK)) of $SCHEMA_TOTAL schema file(s) failed to load — run install-check.php after setup to confirm which tables are missing"
        fi
        # 1.6.2-p9 (KE4QCM): his first install left an empty database and every
        # service that stores data kept failing. Check, as the dashboard will log in.
        _tables=$(MYSQL_PWD="$DB_PASS" mysql -u "$DB_USER" -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$DB_NAME'" 2>/dev/null)
        if [[ "${_tables:-0}" =~ ^[0-9]+$ ]] && (( _tables >= 20 )); then
            ok "The dashboard can log in to its database: $_tables tables"
        else
            err "The dashboard's database has ${_tables:-no} tables (expected 20 or more), so mail sync and"
            err "the other services that store data will fail. After the install, run:"
            err "   sudo bash /var/www/bpq-dashboard/tools/db-setup.sh"
        fi
    else
        err "Could not create the dashboard's database, so it installs without it."
        err "To add it later, with the database's root password to hand:"
        err "   sudo bash /var/www/bpq-dashboard/tools/db-setup.sh"
        INSTALL_DB="n"
    fi
fi

# ============================================================================
hdr "STEP 7 — Admin page authentication"
# ============================================================================

echo
echo "${BOLD}About this:${NC}"
echo "Five pages — Maintenance, Firewall Status, Log Viewer, System Audit,"
echo "and Install Check — expose sensitive system info (firewall rules,"
echo "live logs, audit results) and are password-protected with a separate"
echo "login, independent of your BPQ sysop password."
echo

ADMIN_HTPASSWD="/etc/nginx/.bpq-mgmt-auth"
ADMIN_REALM="${INPUT_CALL} Admin"

# htpasswd (from apache2-utils) is needed regardless of which web server
# ends up serving the site — it's just the tool that writes the password
# file, not tied to Apache specifically.
if ! command -v htpasswd >/dev/null 2>&1; then
    say "Installing apache2-utils (provides the htpasswd tool)..."
    if apt-get install -y -qq apache2-utils; then
        ok "htpasswd tool installed"
    else
        err "Failed to install apache2-utils"
        die "Cannot set up admin authentication without htpasswd. Install" \
            "apache2-utils manually and re-run this script."
    fi
fi

ask "Admin username for these pages [admin]:"
explain "This is separate from your BPQ sysop login — it's HTTP Basic Auth"
explain "for the dashboard's own admin pages."
read -r ADMIN_USER
ADMIN_USER="${ADMIN_USER:-admin}"
# 2026-12-26 (WA5GM): htpasswd refuses a ':' in the name; ask again rather than stop later
while [[ "$ADMIN_USER" == *:* || ${#ADMIN_USER} -gt 64 ]]; do
    err "The username can't contain ':' and must be 64 characters or fewer."
    ask "Admin username for these pages [admin]:"
    read -r ADMIN_USER
    ADMIN_USER="${ADMIN_USER:-admin}"
done

ask "Admin password for these pages:"
explain "Leave blank to generate a random one (shown once, and saved to"
explain "the install log at $LOG)."
read -rs ADMIN_PASS; echo
if [[ -z "$ADMIN_PASS" ]]; then
    ADMIN_PASS=$(head -c 16 /dev/urandom | base64 | tr -d '+/=' | head -c 20)
    say "Generated admin password: $ADMIN_PASS"
    say "Write this down now — it won't be shown again after this install finishes."
fi

# -c creates a fresh file (this is the only place that writes it during
# install, so always safe to use -c here); -B uses bcrypt, the stronger
# hash bpq-maintenance.html's own docs recommend over MD5-APR1 for new
# entries.
if (( ${#ADMIN_PASS} > 255 )); then
    die "That password is longer than 255 characters; htpasswd won't take it. Re-run with a shorter one."
fi
mkdir -p "$(dirname "$ADMIN_HTPASSWD")"   # /etc/nginx doesn't exist on an Apache-only server
# 2026-12-26 (WA5GM): show htpasswd's own reason instead of hiding it
if HTP_ERR=$(htpasswd -cbB "$ADMIN_HTPASSWD" "$ADMIN_USER" "$ADMIN_PASS" 2>&1); then
    ok "Admin credentials saved to $ADMIN_HTPASSWD"
else
    err "Failed to write $ADMIN_HTPASSWD: ${HTP_ERR:-no reason given}"
    DF_LINE=$(df -h "$(dirname "$ADMIN_HTPASSWD")" 2>/dev/null | awk 'NR==2 {print $4 " free of " $2 " (" $5 " used)"}')
    [[ -n "$DF_LINE" ]] && err "Disk where it goes: $DF_LINE"
    die "Cannot continue without admin auth configured. Fix the reason above" \
        "(a full disk, or a read-only $(dirname "$ADMIN_HTPASSWD")) and re-run this script."
fi
# The web server's worker processes read this file on every login, and they
# don't run as root. 2026-10-30 (KG9NI): htpasswd -c creates it root:root, and
# chmod 640 alone left www-data unable to read it, so nginx answered 500
# ("open() ... failed (13: Permission denied)") on every admin page.
# root:<worker group> 640 = the workers can read it, other accounts can't.
AUTH_READER="$WEB_USER"
if [[ "$WEBSERVER" == "nginx" && -f /etc/nginx/nginx.conf ]]; then
    NGINX_WORKER=$(awk '$1=="user" {gsub(/;/,"",$2); print $2; exit}' /etc/nginx/nginx.conf)
    [[ -n "$NGINX_WORKER" ]] && id "$NGINX_WORKER" >/dev/null 2>&1 && AUTH_READER="$NGINX_WORKER"
fi
AUTH_GROUP=$(id -gn "$AUTH_READER" 2>/dev/null || echo "$WEB_USER")
chown "root:$AUTH_GROUP" "$ADMIN_HTPASSWD"
chmod 640 "$ADMIN_HTPASSWD"
if sudo -u "$AUTH_READER" test -r "$ADMIN_HTPASSWD" 2>/dev/null; then
    ok "$ADMIN_HTPASSWD is root:$AUTH_GROUP 640 (web server can read it, other accounts can't)"
else
    warn "$AUTH_READER can't read $ADMIN_HTPASSWD — admin pages will answer 500."
    warn "Fix: sudo chown root:$AUTH_GROUP $ADMIN_HTPASSWD && sudo chmod 640 $ADMIN_HTPASSWD"
fi

# ============================================================================
hdr "STEP 8 — Copy dashboard files"
# ============================================================================

WEB_ROOT="/var/www/bpq-dashboard"

if [[ -d "$WEB_ROOT" ]]; then
    warn "$WEB_ROOT already exists from a previous install."
    BACKUP="${WEB_ROOT}.backup-$(date +%Y%m%d-%H%M%S)"
    if yesno "Back it up to $BACKUP and reinstall fresh?" Y; then
        mv "$WEB_ROOT" "$BACKUP" && ok "Backed up existing install to $BACKUP"
    fi
fi

say "Creating $WEB_ROOT..."
mkdir -p "$WEB_ROOT" && ok "Created $WEB_ROOT" || err "mkdir failed"

say "Copying dashboard files (this is the biggest step — may take 10 seconds)..."
# Copy everything except the installer itself and these utility scripts
rsync -a --exclude='install.sh' --exclude='update.sh' \
         --exclude='*.log' \
         --exclude='.git' --exclude='private' \
         --exclude='docs/SESSION-JOURNAL.md' \
         "$SCRIPT_DIR/"  "$WEB_ROOT/" \
    && ok "Files copied" || err "rsync failed"

# Make sure cache and logs subdirs exist (some are empty in the archive)
mkdir -p "$WEB_ROOT/cache" "$WEB_ROOT/logs" "$WEB_ROOT/data/backups" \
         "$WEB_ROOT/cache/aprs" "$WEB_ROOT/cache/chat-sessions" "$WEB_ROOT/cache/network"
# v1.5.19: the dashboard's own logs (daemons, Email Client, message-text job,
# NWS posting) go here, not into LinBPQ's logs folder (which the web user may
# only be allowed to read). Rotated weekly (/etc/logrotate.d/bpq-dashboard).
mkdir -p /var/log/bpq-dashboard && chown "$WEB_USER:$WEB_USER" /var/log/bpq-dashboard && chmod 750 /var/log/bpq-dashboard \
    && ok "Dashboard log folder: /var/log/bpq-dashboard"
# Kept copies the web user makes (the PKTNET forms replaced by an update, for
# Undo) live outside the web folder (v1.5.19)
mkdir -p /var/lib/bpq-dashboard && chown "$WEB_USER:$WEB_USER" /var/lib/bpq-dashboard && chmod 750 /var/lib/bpq-dashboard
cat > /etc/logrotate.d/bpq-dashboard <<'LOGROTATE'
# BPQ Dashboard's own logs (install.sh). Not LinBPQ's logs, and not the .vara
# file (the RF Connections parser reads it by position).
/var/log/bpq-dashboard/*.log {
    weekly
    rotate 8
    compress
    delaycompress
    missingok
    notifempty
    copytruncate
}
LOGROTATE
# Partners list used by the admin Partners editor (starts empty)
[[ -f "$WEB_ROOT/data/partners.json" ]] || echo '{"partners":[]}' > "$WEB_ROOT/data/partners.json"

# APRS map symbols (standard set by OH7LZB, CC-licensed — downloaded here
# rather than bundled; see github.com/hessu/aprs-symbols for credits)
mkdir -p "$WEB_ROOT/img"
for n in 0 1; do
    [[ $n == 0 ]] && f=pri || f=alt
    if curl -fsSL -o "$WEB_ROOT/img/aprs-symbols-$f.png" \
         "https://raw.githubusercontent.com/hessu/aprs-symbols/master/png/aprs-symbols-24-$n.png"; then
        ok "Downloaded APRS symbols ($f)"
    else
        warn "Could not download APRS symbols ($f) — the APRS map will show plain dots. Retry later with install-check.php's fix command."
    fi
done

# Message forms for the Email Client's "PKTNET Forms" button (TPRFN Forms
# Suite by N3MEL and contributors). Maintained in the authors' own
# repository, so downloaded here rather than bundled. Kept if already there.
if [[ -f "$WEB_ROOT/pktnet-forms/index.html" ]]; then
    ok "Message forms already present (pktnet-forms/)"
elif bash "$WEB_ROOT/scripts/fetch-forms.sh" "$WEB_ROOT" >/dev/null; then
    ok "Downloaded the message forms suite (pktnet-forms/)"
else
    warn "Could not download the message forms suite — the Email Client's 'PKTNET Forms' button will show a 404. Retry later: sudo bash $WEB_ROOT/scripts/fetch-forms.sh"
fi

# Ownership
chown -R "$WEB_USER:$WEB_USER" "$WEB_ROOT" && ok "Set ownership to $WEB_USER"

# Tighten permissions
find "$WEB_ROOT" -type d -exec chmod 755 {} \;
find "$WEB_ROOT" -type f -exec chmod 644 {} \;
# Shell / Python scripts stay executable
find "$WEB_ROOT" -name "*.sh" -exec chmod 755 {} \;
find "$WEB_ROOT" -name "*.py" -exec chmod 755 {} \;

# ============================================================================
hdr "STEP 9 — Choose your pages (and flrig for the Rig pages)"
# ============================================================================

# v1.5.19 (N3MEL): only the pages the station uses get their helper service,
# and the menu hides the others (config.php 'pages'). The files stay, so a
# page can be switched on later: Maintenance > Optional pages.
echo
echo "${BOLD}About this:${NC}"
echo "Most pages need nothing extra. A few need a small helper program (a"
echo "systemd service) and something on your station. Answer N for a page you"
echo "don't use: its helper isn't installed and the page is hidden from the menu."
echo "You can switch any of them on later (Maintenance > Optional pages)."
echo
PAGE_TELNET="n"; PAGE_CHAT="n"; PAGE_APRS="n"; PAGE_VARA="n"; PAGE_VALIDATOR="n"
BPQCFG_FILE="$INPUT_LINBPQ_DIR/bpq32.cfg"
bpqcfg_has() { [[ -r "$BPQCFG_FILE" ]] && grep -qiE "$1" "$BPQCFG_FILE"; }

explain "Telnet Client: the node, BBS and Chat in your browser, with YAPP file transfer."
yesno "Use the Telnet Client page?" Y && PAGE_TELNET="y"

DEF_CHAT="N"
{ [[ -f "$INPUT_LINBPQ_DIR/chatconfig.cfg" ]] || bpqcfg_has '^[[:space:]]*(LINCHAT|APPLICATION.*CHAT)'; } && DEF_CHAT="Y"
explain "Chat: BPQ Chat in your browser. Needs BPQ's own Chat server in this LinBPQ"
explain "$( [[ "$DEF_CHAT" == "Y" ]] && echo "(found in $INPUT_LINBPQ_DIR)." || echo "(not found in $INPUT_LINBPQ_DIR: answer N if you use another chat hub).")"
yesno "Use the Chat page?" "$DEF_CHAT" && PAGE_CHAT="y"

explain "APRS map: stations around you from APRS-IS (receive-only until you add a"
explain "passcode). Answer N if you run APRS with another program and don't want it here."
yesno "Use the APRS map page?" Y && PAGE_APRS="y"

DEF_VARA="N"
bpqcfg_has '^[[:space:]]*(DRIVER|DLLNAME)[[:space:]]*=[[:space:]]*VARA' && DEF_VARA="Y"
[[ -r "$BPQCFG_FILE" ]] || DEF_VARA="Y"
explain "VARA HF Terminal: keyboard-to-keyboard VARA HF sessions through your BPQ"
explain "VARA port (needs VARA HF and a DRIVER=VARA port in bpq32.cfg)."
yesno "Use the VARA HF Terminal page?" "$DEF_VARA" && PAGE_VARA="y"

explain "VARA callsign check (advanced): a small proxy between BPQ and VARA HF that"
explain "drops incoming calls with an invalid callsign. Needs a change to your VARA"
explain "port in bpq32.cfg (shown at the end). Most stations answer N."
yesno "Use the VARA callsign check?" N && PAGE_VALIDATOR="y"
ok "Pages: Telnet $PAGE_TELNET, Chat $PAGE_CHAT, APRS $PAGE_APRS, VARA HF Terminal $PAGE_VARA, callsign check $PAGE_VALIDATOR"

echo
echo "${BOLD}Rig Status and RF Power Monitor:${NC}"
echo "Both read live frequency/power/SWR from your radio via flrig, not directly"
echo "— flrig acts as the bridge between the dashboard and whatever radio you have."
echo "Not using flrig? Answer N: only these two pages are left out. Everything"
echo "else works without it, including BPQ's own CAT control of the radio."
echo

FLRIG_HOST="127.0.0.1"
FLRIG_PORT="12345"
FLRIG_MODE="skip"

if yesno "Set up flrig now (for Rig Status / RF Power Monitor)?" Y; then

    if yesno "Does flrig run on THIS server (radio physically connected here)?" Y; then
        FLRIG_MODE="local"

        if command -v flrig >/dev/null 2>&1; then
            ok "flrig is already installed"
        else
            say "Installing flrig and Xvfb..."
            explain "flrig is a GUI application with no native headless mode — Xvfb"
            explain "gives it a virtual display so it can run unattended on a server"
            explain "with no monitor. This is the standard approach the ham radio"
            explain "community uses for exactly this situation."
            if apt-get install -y -qq flrig xvfb; then
                ok "flrig and Xvfb installed"
            else
                err "Failed to install flrig/xvfb"
                warn "Continuing without flrig — Rig Status and RF Power Monitor"
                warn "won't show live data until this is resolved manually."
                FLRIG_MODE="skip"
            fi
        fi

        if [[ "$FLRIG_MODE" == "local" ]]; then
            ask "Which serial/USB port is your radio connected to? [/dev/ttyUSB0]:"
            explain "Just for your reference during the manual setup step below —"
            explain "this script doesn't need it for anything itself."
            read -r INPUT_RADIO_PORT
            INPUT_RADIO_PORT="${INPUT_RADIO_PORT:-/dev/ttyUSB0}"

            say "Writing /etc/systemd/system/flrig.service ..."
            cat > /etc/systemd/system/flrig.service <<FLRIGSVC
[Unit]
Description=flrig rig control (headless via Xvfb)
After=network.target

[Service]
User=$WEB_USER
Environment=DISPLAY=:99
ExecStartPre=/usr/bin/Xvfb :99 -screen 0 800x600x24
ExecStart=/usr/bin/flrig
Restart=on-failure
RestartSec=5

[Install]
WantedBy=multi-user.target
FLRIGSVC
            systemctl daemon-reload
            ok "flrig.service created (not started yet — see below)"

            echo
            echo "${BOLD}One-time manual step required before starting the service:${NC}"
            echo "flrig needs you to pick your radio model and confirm it connects"
            echo "before it can run unattended — Xvfb has no screen for you to see,"
            echo "so this has to be done with a real display first. From your own"
            echo "computer:"
            echo "    ssh -X $(whoami)@$(hostname -I | awk '{print $1}')"
            echo "    flrig"
            echo "Select your radio model and serial port ($INPUT_RADIO_PORT), confirm"
            echo "it's reading frequency, then close flrig normally (it saves your"
            echo "settings). After that, start the service:"
            echo "    sudo systemctl enable --now flrig"
            echo
        fi

    else
        FLRIG_MODE="remote"
        ask "IP address or hostname of the machine running flrig:"
        read -r INPUT_FLRIG_HOST
        FLRIG_HOST="${INPUT_FLRIG_HOST:-127.0.0.1}"

        ask "flrig's XML-RPC port [12345]:"
        explain "This is flrig's own setting (Config > Setup > XML-RPC Server in its"
        explain "GUI) — 12345 is the default and rarely changed."
        read -r INPUT_FLRIG_PORT
        FLRIG_PORT="${INPUT_FLRIG_PORT:-12345}"

        if command -v nc >/dev/null 2>&1; then
            if nc -zw3 "$FLRIG_HOST" "$FLRIG_PORT" 2>/dev/null; then
                ok "Reached $FLRIG_HOST:$FLRIG_PORT"
            else
                warn "Couldn't reach $FLRIG_HOST:$FLRIG_PORT right now — that's fine if"
                warn "flrig isn't running yet, but worth checking once it is: nc -zv $FLRIG_HOST $FLRIG_PORT"
            fi
        fi
    fi
else
    ok "No flrig — Rig Status and RF Power Monitor are hidden from the menu"
    say "(config.php 'radio' => 'enabled' => false). To add them later: Maintenance > Optional pages."
fi
# v1.5.19: the Rig pages are no longer deleted when flrig is skipped (that
# made adding a radio later need a reinstall); radio.enabled = false hides
# them and rig-history-poller is simply not installed.

# ============================================================================
hdr "STEP 10 — Generate config.php"
# ============================================================================

CFG="$WEB_ROOT/config.php"
# Maidenhead grid square from lat/lon. Public pages show only the
# centre of this square, never the exact coordinates.
INPUT_GRID=$(python3 -c '
import sys
lat, lon = float(sys.argv[1]) + 90, float(sys.argv[2]) + 180
if not (0 <= lat < 180 and 0 <= lon < 360) or (lat == 90 and lon == 180):
    print(""); sys.exit()
A = "ABCDEFGHIJKLMNOPQRSTUVWX"
print(A[int(lon // 20)] + A[int(lat // 10)] + str(int(lon % 20 // 2)) + str(int(lat % 10))
      + A[int(lon % 2 * 12)] + A[int(lat % 1 * 24)])' "$INPUT_LAT" "$INPUT_LON" 2>/dev/null)
INPUT_CALL_LC=$(echo "$INPUT_CALL" | tr '[:upper:]' '[:lower:]')
# 2026-12-27 (K1AJD): never write over an existing config.php without a copy;
# it holds the station's passwords. Kept outside the web folder, root only.
for _old in "$CFG" ${BACKUP:+"$BACKUP/config.php"}; do
    if [[ -f "$_old" ]]; then
        install -d -m 700 /etc/bpq-dashboard
        _keep="/etc/bpq-dashboard/config.php.before-install-$(date +%Y%m%d-%H%M%S)"
        install -m 600 -o root -g root "$_old" "$_keep" && ok "Kept a copy of the earlier config.php: $_keep"
        break
    fi
done
say "Writing $CFG with your settings..."
cat > "$CFG" <<EOF
<?php
/**
 * BPQ Dashboard Configuration — generated by install.sh on $(date)
 */
return [
    'station' => [
        'callsign' => '$INPUT_CALL',
        'node'     => '$INPUT_NODE',
        'email'    => '$INPUT_EMAIL',
        'lat'      => $INPUT_LAT,
        'lon'      => $INPUT_LON,
        'grid'     => '$INPUT_GRID',   // public pages show the centre of this square only
        'hub'      => '',              // optional: your VARA HF hub SSID, e.g. $INPUT_CALL-7
        'network'  => '$INPUT_NETWORK',   // network shown under the menu logo ("affiliated with ..."); '' = none
    ],
    'aprs' => [
        'callsign' => '$INPUT_CALL-1', // APRS-IS login
        'passcode' => '-1',            // your APRS-IS passcode; -1 = receive-only
        'filter'   => '',              // empty = 80 km around your station
    ],
    'map' => [
        'carto_key' => '$INPUT_CARTO_KEY', // APRS map tiles; free key: https://www.carto.com/basemaps/apikey/
    ],
    'bbs' => [
        'host'    => 'localhost',
        'port'    => $INPUT_BPQ_PORT,
        'user'    => '$INPUT_BPQ_USER',
        'pass'    => '$(echo "$INPUT_BPQ_PASS" | sed "s/'/\\\\'/g")',
        'alias'   => 'bbs',
        'timeout' => 30,
    ],
    'db' => [
        'host' => 'localhost',
        'name' => '$DB_NAME',
        'user' => '$DB_USER',
        'pass' => '$(echo "$DB_PASS" | sed "s/'/\\\\'/g")',
        'enabled' => $( [[ "$INSTALL_DB" == "y" ]] && echo "true" || echo "false" ),
    ],
    'security_mode' => 'local',
    'features'      => ['bbs_read' => true, 'bbs_write' => true, 'nws_post' => true],
    'nws' => [                  // NWS alerts; auto_post = scripts/nws-auto-post.php (nws-auto-post.timer)
        'post_destination' => 'WX@ALLUS',   // default address for the NWS page's Post buttons
        'auto_post' => [
            'enabled'            => $( [[ "$NWS_AUTO" == "y" ]] && echo "true" || echo "false" ),
            'area'               => '$NWS_STATE',      // 2-letter state code
            'destination'        => '$NWS_DEST',       // empty = WX@<area>
            'events'             => [$NWS_EVENTS],     // ['Warning'] = warnings only
            'exclude'            => [],             // exact names never posted, e.g. 'Red Flag Warning'
            'watch_hold_minutes' => 10,             // wait for other NWS offices' pieces of a watch
            'max_per_run'        => 10,
            'timezone'           => '$NWS_TZ',   // times shown in the bulletins
            'digest_times'       => [$NWS_DIGESTS],   // [] = each alert as issued; else urgent ones at once, the rest in a digest at these times
        ],
    ],
    'rate_limit'    => ['enabled' => false],
    'cors'          => ['allow_all' => false, 'allowed_origins' => []],   // same-origin only
    // phone alerts through ntfy (v1.6.1-p22 install question; User Manual §10.24).
    // The topic works like a password: keep it private.
    'notify'        => ['enabled' => $( [[ "$NOTIFY" == "y" ]] && echo "true" || echo "false" ), 'ntfy_topic' => '$NOTIFY_TOPIC'],
    // p58 install questions; all of these can also be changed on Admin > Settings
    'daily_report'  => ['enabled' => $( [[ "$DAILY_REPORT" == "y" ]] && echo true || echo false )],   // 06:40 private BBS message (§10.32)
    'public_status' => ['enabled' => $( [[ "$PUBLIC_STATUS" == "y" ]] && echo true || echo false ), 'sessions' => 6],   // public-status.php (§10.23)
    'hf_path_test'  => ['enabled' => $( [[ "$HF_PATH_TEST" == "y" ]] && echo true || echo false ), 'live' => false],   // live => true transmits (§10.40)
    'visitor_stats' => ['enabled' => $( [[ "$VISITORS" == "y" ]] && echo true || echo false ), 'keep_days' => 90],   // Admin > Visitors, no IPs kept (§10.43)
    'logging'       => ['enabled' => false],
    'paths'         => [
        'logs'    => '$WEB_ROOT/logs/',
        'scripts' => '$WEB_ROOT/scripts/',
        'datalog' => '$WEB_ROOT/logs/',
        'linbpq'  => '$INPUT_LINBPQ_DIR',
        'app_logs' => '/var/log/bpq-dashboard',   // the dashboard's own logs (not LinBPQ's folder)
    ],
    'logs' => [
        'vara_file' => '$( [[ "$VARA_REMOTE" == "y" ]] && echo "/var/log/bpq-dashboard/$INPUT_CALL_LC.vara" || echo "$INPUT_CALL_LC.vara" )',
    ],
    // Optional pages (install.sh step 9). false = helper not installed, page
    // hidden from the menu. Switch on later: Maintenance > Optional pages.
    'pages' => [
        'telnet'         => $( [[ "$PAGE_TELNET" == "y" ]] && echo true || echo false ),
        'chat'           => $( [[ "$PAGE_CHAT" == "y" ]] && echo true || echo false ),
        'aprs'           => $( [[ "$PAGE_APRS" == "y" ]] && echo true || echo false ),
        'vara'           => $( [[ "$PAGE_VARA" == "y" ]] && echo true || echo false ),
        'vara_validator' => $( [[ "$PAGE_VALIDATOR" == "y" ]] && echo true || echo false ),
        'varac_gateway'  => false,  // Admin > VarAC Gateway (N3MEL's BPQ <-> VarAC add-on, tools/varac-gateway): true to show it
    ],
    // VARA HF log downloaded from the TPRFN server (vara-remote.timer, every
    // 5 minutes) into logs.vara_file above, instead of vara-logger.
    'vara_remote' => [
        'enabled' => $( [[ "$VARA_REMOTE" == "y" ]] && echo true || echo false ),
        'url'     => '$VARA_REMOTE_URL',
    ],
    // VARA callsign check (vara-validator): BPQ's VARA port connects to
    // listen_host:listen_cmd_port/+1; it forwards to VARA HF at vara_host.
    'vara_validator' => [
        'vara_host'        => '127.0.0.1',
        'vara_cmd_port'    => 8300,      // VARA HF's own command port (data = +1)
        'listen_host'      => '127.0.0.1',
        'listen_cmd_port'  => 9025,      // point bpq32.cfg's VARA port ADDR here
        'allow'            => [],        // callsigns always accepted
        'deny'             => ['NOCALL', 'TEST', 'N0CALL', 'INVALID'],
    ],
    'vara' => [                 // VARA HF Terminal (bpq-vara service)
        'bpq_port' => 0,        // BPQ port number of your VARA HF port; 0 = found in bpq32.cfg
        // 'user' => '', 'pass' => '',   // BPQ login for it, if not the 'bbs' one above
    ],
    'radio' => [
        'enabled'    => $( [[ "$FLRIG_MODE" == "skip" ]] && echo "false" || echo "true" ),   // false = no flrig: Rig pages hidden, no history poller
        'flrig_host' => '$FLRIG_HOST',
        'flrig_port' => $FLRIG_PORT,
        'bpq_radio'  => 0,      // bpq32.cfg RADIO number for the Rig page scan list; 0 = the FLRIG block
        'max_power'  => 0,      // highest TX power (W) the Rig page may set; 0 = the radio's maximum
    ],
];
EOF
chmod 640 "$CFG"
chown "$WEB_USER:$WEB_USER" "$CFG"
ok "config.php generated (mode 640, owner $WEB_USER)"

# ============================================================================
hdr "STEP 11 — Configure the web server"
# ============================================================================

if [[ "$WEBSERVER" == "nginx" ]]; then
    # v1.5.19: default_server only when the dashboard has nginx (port 80) to
    # itself; on a shared machine its own port, no default_server.
    if [[ "$WEB_SHARED" == "y" ]]; then
        NGINX_LISTEN="${WEB_BIND:+$WEB_BIND:}$WEB_PORT"
    else
        NGINX_LISTEN="$WEB_PORT default_server"
    fi
    if [[ "$WEB_SHARED" == "y" && -d /etc/nginx ]]; then
        NGINX_BK="/root/nginx-before-bpq-dashboard-$(date +%Y%m%d-%H%M%S).tgz"
        tar czf "$NGINX_BK" -C /etc nginx 2>/dev/null && ok "Backed up /etc/nginx to $NGINX_BK"
    fi
    say "Writing nginx site config to /etc/nginx/sites-available/bpq-dashboard ..."
    cat > /etc/nginx/sites-available/bpq-dashboard <<NGINX
# v1.5.79: pages (HTML) are re-checked on every visit, so a browser shows the
# new version straight after an update instead of a stored copy. Scripts and
# styles keep their 1-day caching: pages load them as name.js?v=<version>.
map \$sent_http_content_type \$bpq_page_cache {
    ~^text/html  "no-cache";
    default      "";
}
server {
    listen $NGINX_LISTEN;
    server_name $WEB_SERVER_NAME;
    root $WEB_ROOT;
    add_header Cache-Control           \$bpq_page_cache always;   # v1.5.79: pages re-checked each visit
    index bpq-rf-connections.html index.html index.php;

    # Logs
    access_log /var/log/nginx/bpq-dashboard.access.log;
    error_log  /var/log/nginx/bpq-dashboard.error.log;

    # Admin pages — HTTP Basic Auth (credentials set during install,
    # Step 7). These 5 pages expose firewall rules, live logs, and
    # audit results, so they're gated separately from the rest of the
    # site rather than relying on network placement alone.
    # (2026-09-26: the admin pages live in /admin/ — the old rule only
    # matched top-level names, so /admin/* was left unprotected.)
    location ^~ /admin/ {
        auth_basic "$ADMIN_REALM";
        auth_basic_user_file $ADMIN_HTPASSWD;
        location ~ \.php\$ {
            fastcgi_param BPQ_WEB_LOGIN \$remote_user;   # tells the PHP the login was checked
            include snippets/fastcgi-php.conf;
            fastcgi_pass unix:$PHP_FPM_SOCK;
        }
        try_files \$uri =404;
    }
    # Old top-level admin URLs -> /admin/
    location ~ ^/(bpq-maintenance|firewall-status|log-viewer|system-audit)\.html\$ {
        return 301 /admin/\$1.html;
    }

    # ── Never serve code, data, config or backups ──────────────────────
    location ~* /(config|bbs-config|nws-config|db-config)\.php\$ { return 403; }
    location ^~ /includes/ { return 403; }
    location ^~ /scripts/  { return 403; }
    location ^~ /data/     { return 403; }
    location ^~ /cache/    { return 403; }
    location ^~ /archives/ { return 403; }
    location ^~ /sql/      { return 403; }
    location ^~ /tools/    { return 403; }
    location ~* \.(php\.example|example|bak|old|tmp|swp|orig|dist|md|sh|bat|yml|yaml|py|cfg|conf|service|timer|sudoers|sql)\$ { return 403; }
    # 2026-10-10: also a digit straight after the suffix (.bak3, .old2) — a .json.bak3 was served
    location ~* \.(bak|old|orig|save|tmp|swp)[-._0-9][^/]*\$ { return 403; }
    # 2026-10-19: work/editor copies, archives, build files, download duplicates, QRZ lookup data
    location ~* \.(ps1|pl|exp|jsx|ajd|wrk[0-9]*|html[0-9]+|save|docx?|xlsx?|zip|tar|gz|tgz|xz|o|ko|mod|c|h)\$ { return 403; }
    location ~* \.before-[^/]*\$ { return 403; }
    location ~* \([0-9]+\)\.[^/]*\$ { return 403; }
    location ~* ^/(callsign-cache|manual-locations)\.json\$ { return 403; }
    location ~* /SESSION-JOURNAL[^/]*\$ { return 403; }
    # App logs hold BBS session traces: never serve them (2026-10-03)
    location = /logs/bbs-messages.log { return 403; }
    location = /logs/dashboard.log    { return 403; }

    # BPQ logs: only log/text formats, never anything else in that folder
    location ^~ /logs/ {
        # Pages only read ConnectLog_/CMSAccess_ .log files; Telnet, daemon and
        # app logs record logins incl. passwords (2026-10-03)
        location ~* /(?!(ConnectLog|CMSAccess)_)[^/]*\.log\$ { return 403; }
        location ~* \.(txt|log|csv|vara|js)\$ {
            add_header Cache-Control "no-cache, no-store, must-revalidate";
            try_files \$uri =404;
        }
        return 403;
    }
    # YAPP files received by the Telnet Client (2026-10-04): sent by another
    # station, so untrusted. Admin login, never run as PHP (^~ stops the
    # .php regex), always a download, never rendered as a page here.
    location ^~ /yapp-files/ {
        auth_basic "$ADMIN_REALM";
        auth_basic_user_file $ADMIN_HTPASSWD;
        types { }
        default_type application/octet-stream;
        add_header Content-Disposition     "attachment" always;
        add_header X-Content-Type-Options  "nosniff" always;
        add_header Content-Security-Policy "sandbox; default-src 'none'" always;
        add_header X-Frame-Options         "DENY" always;
        add_header X-Robots-Tag            "noindex, nofollow" always;
        add_header Cache-Control           "private, no-store" always;
        try_files \$uri =404;
    }
    # Everything that reads your mail or acts as the station (2026-10-04):
    # Email Client, NWS posting, Chat, APRS sending, map saves. Same login as
    # /admin/; the PHP also refuses unless nginx passes BPQ_WEB_LOGIN.
    location ~ ^/(bbs-messages|bpq-chat)\.html\$ {
        auth_basic "$ADMIN_REALM";
        auth_basic_user_file $ADMIN_HTPASSWD;
        try_files \$uri =404;
    }
    location = /bbs-messages.php {
        auth_basic "$ADMIN_REALM";
        auth_basic_user_file $ADMIN_HTPASSWD;
        fastcgi_read_timeout 120s;
        fastcgi_send_timeout 120s;
        fastcgi_buffering off;
        fastcgi_param BPQ_WEB_LOGIN \$remote_user;   # tells the PHP the login was checked
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:$PHP_FPM_SOCK;
    }
    location ~ ^/(message-storage|nws-bbs-post|bpq-chat|nts-forwarding-report)\.php\$ {
        auth_basic "$ADMIN_REALM";
        auth_basic_user_file $ADMIN_HTPASSWD;
        fastcgi_read_timeout 90s;
        fastcgi_send_timeout 90s;
        fastcgi_param BPQ_WEB_LOGIN \$remote_user;   # tells the PHP the login was checked
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:$PHP_FPM_SOCK;
    }
    location ~ ^/(station-storage|bpq-aprs|callsign-lookup)\.php\$ {
        limit_except GET {   # writes need the login; reads stay public for the maps
            auth_basic "$ADMIN_REALM";
            auth_basic_user_file $ADMIN_HTPASSWD;
        }
        fastcgi_read_timeout 60s;
        fastcgi_send_timeout 60s;
        fastcgi_param BPQ_WEB_LOGIN \$remote_user;   # tells the PHP the login was checked
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:$PHP_FPM_SOCK;
    }
    location ~ ^/(install-check|health-check)\.php\$ {   # health-check: 2026-10-20
        auth_basic "$ADMIN_REALM";
        auth_basic_user_file $ADMIN_HTPASSWD;
        fastcgi_param BPQ_WEB_LOGIN \$remote_user;   # tells the PHP the login was checked
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:$PHP_FPM_SOCK;
    }

    # Telnet Client and VARA HF Terminal (2026-10-25): the pages, their live
    # connections and the NetROM list, behind the admin login. The VARA
    # bridge has no login of its own — without this, anyone who could reach
    # it could transmit as your station. Services listen on 127.0.0.1 only:
    # bpq-telnet 8765, bpq-vara 8767.
    location ~ ^/(bpq-telnet|bpq-vara)\.html\$ {
        auth_basic "$ADMIN_REALM";
        auth_basic_user_file $ADMIN_HTPASSWD;
        try_files \$uri =404;
    }
    location = /bpq-nodes-api.php {
        auth_basic "$ADMIN_REALM";
        auth_basic_user_file $ADMIN_HTPASSWD;
        fastcgi_read_timeout 30s;
        fastcgi_send_timeout 30s;
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:$PHP_FPM_SOCK;
    }
    location ^~ /ws/telnet {
        auth_basic "$ADMIN_REALM";
        auth_basic_user_file $ADMIN_HTPASSWD;
        proxy_pass         http://127.0.0.1:8765;
        proxy_http_version 1.1;
        proxy_set_header   Upgrade \$http_upgrade;
        proxy_set_header   Connection "upgrade";
        proxy_set_header   Host \$host;
        proxy_set_header   X-Real-IP \$remote_addr;
        proxy_read_timeout 3600s;
        proxy_send_timeout 3600s;
    }
    location ^~ /ws/vara {
        auth_basic "$ADMIN_REALM";
        auth_basic_user_file $ADMIN_HTPASSWD;
        proxy_pass         http://127.0.0.1:8767;
        proxy_http_version 1.1;
        proxy_set_header   Upgrade \$http_upgrade;
        proxy_set_header   Connection "upgrade";
        proxy_set_header   Host \$host;
        proxy_set_header   X-Real-IP \$remote_addr;
        proxy_read_timeout 7200s;
        proxy_send_timeout 7200s;
    }

    # Default: try files, then PHP, then 404
    location / {
        try_files \$uri \$uri/ =404;
    }

    # PHP handler
    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:$PHP_FPM_SOCK;
    }

    # Block hidden files (.env, .git, etc.) — security hardening
    location ~ /\. {
        deny all;
        return 404;
    }

    client_max_body_size 10M;
}
NGINX

    # Disable nginx's stock default site — only when the dashboard has nginx
    # to itself (v1.5.19: never on a machine that serves other sites)
    if [[ "$WEB_SHARED" != "y" && -e /etc/nginx/sites-enabled/default ]]; then
        rm -f /etc/nginx/sites-enabled/default && say "Removed default nginx site"
    fi

    # 1.6.2-p9 (KE4QCM): an older dashboard site file (another name, same folder)
    # left enabled serves the same pages twice, and can stop nginx's config test.
    _dups=()
    for _f in /etc/nginx/sites-enabled/* /etc/nginx/conf.d/*.conf; do
        [[ -e "$_f" ]] || continue
        case "$(basename "$_f")" in bpq-dashboard) continue ;; esac
        grep -qE "^[[:space:]]*root[[:space:]]+$WEB_ROOT/?;" "$_f" 2>/dev/null && _dups+=("$_f")
    done
    if (( ${#_dups[@]} )); then
        warn "Another nginx site already serves $WEB_ROOT: ${_dups[*]}"
        explain "Probably left from an earlier install. Two sites for the same pages can clash"
        explain "(same port, same name), and nginx then refuses to load either."
        explain "Nothing is deleted: a link in sites-enabled is removed (its file stays in"
        explain "sites-available); a file is renamed .disabled-by-bpq-install."
        if yesno "Switch the older one(s) off?" Y; then
            for _f in "${_dups[@]}"; do
                if [[ -L "$_f" ]]; then rm -f "$_f"; else mv "$_f" "$_f.disabled-by-bpq-install"; fi
                ok "Switched off $_f"
            done
        fi
    fi

    # Enable our site
    ln -sf /etc/nginx/sites-available/bpq-dashboard \
           /etc/nginx/sites-enabled/bpq-dashboard

    if _ngt=$(nginx -t 2>&1); then
        systemctl reload nginx && ok "nginx configured and reloaded (dashboard on port $WEB_PORT)"
    else
        err "nginx config test failed — the dashboard site was taken out again so your other sites keep working."
        err "nginx said:"
        grep -E "emerg|error|warn" <<<"$_ngt" | head -4 | sed 's/^/      /'   # 1.6.2-p9: the reason, not just "failed"
        err "See: sudo nginx -t   (the site file stays in /etc/nginx/sites-available/bpq-dashboard)"
        rm -f /etc/nginx/sites-enabled/bpq-dashboard
    fi

elif [[ "$WEBSERVER" == "apache2" ]]; then
    say "Writing Apache site config to /etc/apache2/sites-available/bpq-dashboard.conf ..."
    cat > /etc/apache2/sites-available/bpq-dashboard.conf <<APACHE
<VirtualHost ${WEB_BIND:-*}:$WEB_PORT>
    DocumentRoot $WEB_ROOT
    DirectoryIndex bpq-rf-connections.html index.html index.php

    <Directory $WEB_ROOT>
        AllowOverride All
        Require all granted
    </Directory>

    # Admin pages — HTTP Basic Auth (credentials set during install,
    # Step 7). These 5 pages expose firewall rules, live logs, and
    # audit results, so they're gated separately from the rest of the
    # site rather than relying on network placement alone.
    <FilesMatch "^(install-check|health-check)\.php\$">
        AuthType Basic
        AuthName "$ADMIN_REALM"
        AuthUserFile $ADMIN_HTPASSWD
        Require valid-user
    </FilesMatch>
    # Everything that reads your mail or acts as the station (2026-10-04):
    # Email Client, NWS posting, Chat, NTS report — whole file behind the login.
    <FilesMatch "^(bbs-messages\.(php|html)|message-storage\.php|nws-bbs-post\.php|bpq-chat\.(php|html)|nts-forwarding-report\.php)\$">
        AuthType Basic
        AuthName "$ADMIN_REALM"
        AuthUserFile $ADMIN_HTPASSWD
        Require valid-user
    </FilesMatch>
    # APRS sending and map saves: writes behind the login, reads stay public.
    <FilesMatch "^(station-storage|bpq-aprs|callsign-lookup)\.php\$">
        AuthType Basic
        AuthName "$ADMIN_REALM"
        AuthUserFile $ADMIN_HTPASSWD
        <LimitExcept GET HEAD>
            Require valid-user
        </LimitExcept>
    </FilesMatch>
    # Telnet Client and VARA HF Terminal (2026-10-25): pages, NetROM list and
    # live connections behind the admin login. The VARA bridge has no login
    # of its own. Services listen on 127.0.0.1 only (bpq-telnet 8765,
    # bpq-vara 8767); mod_proxy_wstunnel carries the WebSocket.
    <FilesMatch "^(bpq-telnet\.html|bpq-vara\.html|bpq-nodes-api\.php)\$">
        AuthType Basic
        AuthName "$ADMIN_REALM"
        AuthUserFile $ADMIN_HTPASSWD
        Require valid-user
    </FilesMatch>
    ProxyRequests  Off
    ProxyTimeout   7200
    ProxyPass        /ws/telnet ws://127.0.0.1:8765/ws/telnet
    ProxyPassReverse /ws/telnet ws://127.0.0.1:8765/ws/telnet
    ProxyPass        /ws/vara   ws://127.0.0.1:8767/ws/vara
    ProxyPassReverse /ws/vara   ws://127.0.0.1:8767/ws/vara
    <Location /ws/>
        AuthType Basic
        AuthName "$ADMIN_REALM"
        AuthUserFile $ADMIN_HTPASSWD
        Require valid-user
    </Location>
    # (2026-09-26: admin pages live in /admin/ — protect the whole folder)
    <Directory $WEB_ROOT/admin>
        AuthType Basic
        AuthName "$ADMIN_REALM"
        AuthUserFile $ADMIN_HTPASSWD
        Require valid-user
    </Directory>
    # Never serve code, data, config or backups
    <DirectoryMatch "^$WEB_ROOT/(includes|scripts|data|cache|archives|sql|tools)(/|\$)">
        Require all denied
    </DirectoryMatch>
    <FilesMatch "(^(config|bbs-config|nws-config|db-config)\.php|\.(example|bak|old|tmp|swp|orig|dist|md|sh|bat|yml|yaml|py|cfg|conf|service|timer|sudoers|sql)|\.(bak|old|orig|save|tmp|swp)[-._].*|^SESSION-JOURNAL.*)\$">
        Require all denied
    </FilesMatch>
    <Directory $WEB_ROOT/logs>
        Require all denied
        <FilesMatch "\.(txt|log|csv|vara|js)\$">
            Require all granted
        </FilesMatch>
        # App logs hold BBS session traces: never serve them (2026-10-03)
        <FilesMatch "^(?!(ConnectLog|CMSAccess)_).*\.log\$">
            Require all denied
        </FilesMatch>
    </Directory>

    # YAPP files received by the Telnet Client (2026-10-04): sent by another
    # station, so untrusted. Admin login, nothing in there is ever run
    # (PHP/CGI refused outright), always a download.
    <Directory $WEB_ROOT/yapp-files>
        AllowOverride None
        Options -ExecCGI -Includes -Indexes
        AuthType Basic
        AuthName "$ADMIN_REALM"
        AuthUserFile $ADMIN_HTPASSWD
        Require valid-user
        RemoveHandler .php .phtml .phar .pht .cgi .pl .py .shtml
        RemoveType .php .phtml .phar .pht
        <FilesMatch "\.(php[0-9]?|phtml|phar|pht|phps|cgi|pl|py|sh|shtml)(\.|\$)">
            Require all denied
        </FilesMatch>
        ForceType application/octet-stream
        Header always set Content-Disposition "attachment"
        Header always set X-Content-Type-Options "nosniff"
        Header always set Content-Security-Policy "sandbox; default-src 'none'"
        Header always set Cache-Control "private, no-store"
    </Directory>

    # Block hidden files
    <FilesMatch "^\.">
        Require all denied
    </FilesMatch>

    ErrorLog \${APACHE_LOG_DIR}/bpq-dashboard.error.log
    CustomLog \${APACHE_LOG_DIR}/bpq-dashboard.access.log combined
</VirtualHost>
APACHE

    a2enmod php* >/dev/null 2>&1   # only if mod_php happens to be installed
    # PHP through PHP-FPM (installed in Step 5). 2026-10-25: nothing hooked
    # FPM into Apache, so every .php page was sent as source and no API worked.
    a2enmod proxy_fcgi setenvif >/dev/null 2>&1
    PHP_FPM_CONF=$(ls /etc/apache2/conf-available/ 2>/dev/null | grep -m1 -E '^php[0-9.]+-fpm\.conf$')
    if [[ -n "$PHP_FPM_CONF" ]]; then
        a2enconf "${PHP_FPM_CONF%.conf}" >/dev/null 2>&1 && ok "Apache runs PHP through ${PHP_FPM_CONF%.conf}"
    else
        warn "No php*-fpm.conf in /etc/apache2/conf-available — PHP pages won't run."
        warn "Fix: sudo apt-get install php-fpm && sudo a2enconf php*-fpm && sudo systemctl reload apache2"
    fi
    a2enmod rewrite >/dev/null 2>&1
    a2enmod auth_basic authn_file authz_user headers >/dev/null 2>&1
    a2enmod proxy proxy_http proxy_wstunnel >/dev/null 2>&1   # /ws/telnet, /ws/vara (2026-10-25)
    # The stock site only goes when the dashboard has Apache on port 80 to
    # itself (v1.5.19: an Apache that serves other sites keeps them all)
    if [[ "$WEB_SHARED" != "y" ]]; then a2dissite 000-default >/dev/null 2>&1 || true; fi
    a2ensite bpq-dashboard >/dev/null 2>&1

    if apache2ctl configtest 2>/dev/null; then
        systemctl reload apache2 2>/dev/null || systemctl restart apache2
        systemctl is-active --quiet apache2 && ok "Apache configured and running (dashboard on port $WEB_PORT)" \
            || err "Apache did not start. See: sudo systemctl status apache2"
    else
        err "Apache config test failed — the dashboard site was taken out again. See: sudo apache2ctl configtest"
        a2dissite bpq-dashboard >/dev/null 2>&1
    fi
fi

# Smoke test (2026-10-30): a config test can pass while PHP or the admin
# login is still broken (wrong FPM socket -> 502, unreadable login file ->
# 500), so ask the web server the way a browser would.
sleep 2   # the reload finishes a moment after systemctl returns
http_code() { curl -s -o /dev/null -m 15 -w '%{http_code}' -A 'Mozilla/5.0 (install.sh)' "$@" 2>/dev/null; }
if command -v curl >/dev/null 2>&1; then
    WEB_TEST="http://${WEB_BIND:-127.0.0.1}:$WEB_PORT"
    # station-info.php: a public PHP page. (Not api/config.php: the web-server
    # rule that guards config.php answers 403 for it too, on purpose. v1.5.64)
    CODE=$(http_code $WEB_TEST/station-info.php)
    case "$CODE" in
        200) ok "PHP answers through the web server (station-info.php → 200)" ;;
        502|504) err "PHP pages answer $CODE — the web server can't reach PHP-FPM at $PHP_FPM_SOCK."
             err "Check: ls -l /run/php/ ; then fix fastcgi_pass in /etc/nginx/sites-available/bpq-dashboard" ;;
        *)   warn "station-info.php answered ${CODE:-nothing} (expected 200). See the web server error log." ;;
    esac
    CODE=$(http_code $WEB_TEST/admin/bpq-maintenance.html)
    case "$CODE" in
        401) ok "Admin pages ask for the login (no login → 401)" ;;
        500) err "Admin pages answer 500 — the web server can't read $ADMIN_HTPASSWD."
             err "Fix: sudo chown root:${AUTH_GROUP:-$WEB_USER} $ADMIN_HTPASSWD && sudo chmod 640 $ADMIN_HTPASSWD" ;;
        200) err "Admin pages open WITHOUT a login — check the /admin/ block of the site config." ;;
        *)   warn "Admin page answered ${CODE:-nothing} with no login (expected 401)." ;;
    esac
    # Same page with the login. The password goes to curl on stdin, not the
    # command line, so it never shows in the process list.
    ESC_PASS=${ADMIN_PASS//\\/\\\\}; ESC_PASS=${ESC_PASS//\"/\\\"}
    ESC_USER=${ADMIN_USER//\\/\\\\}; ESC_USER=${ESC_USER//\"/\\\"}
    CODE=$(printf 'user = "%s:%s"\n' "$ESC_USER" "$ESC_PASS" | http_code -K - $WEB_TEST/admin/bpq-maintenance.html)
    unset ESC_PASS ESC_USER
    if [[ "$CODE" == "200" ]]; then
        ok "Admin login works (user $ADMIN_USER → 200)"
    else
        warn "Admin page answered ${CODE:-nothing} with the login (expected 200)."
    fi
else
    warn "curl not installed — skipped the web smoke test. Open /admin/bpq-maintenance.html in a browser."
fi

# v1.5.19 (K5DAT): dashboard on its own port next to other sites — write the
# reverse-proxy block for the sysop's own nginx (not applied: their config).
if [[ "$WEB_SHARED" == "y" ]]; then
    PROXY_TXT=/root/bpq-dashboard-reverse-proxy.txt
    cat > "$PROXY_TXT" <<PROXY
# BPQ Dashboard behind your own reverse proxy (install.sh, $(date +%F)).
# The dashboard runs on $WEBSERVER at ${WEB_BIND:-127.0.0.1}:$WEB_PORT. Give it its OWN host name
# (e.g. dashboard.example.org) or port: its pages use absolute links (/_nav.html,
# /admin/...), so a sub-path like /dashboard/ does not work.
# nginx example (put inside the server { } block for that host name):

    location / {
        proxy_pass         http://${WEB_BIND:-127.0.0.1}:$WEB_PORT;
        proxy_set_header   Host              \$host;
        proxy_set_header   X-Real-IP         \$remote_addr;
        proxy_set_header   X-Forwarded-For   \$proxy_add_x_forwarded_for;
        proxy_set_header   X-Forwarded-Proto \$scheme;
        proxy_read_timeout 120s;          # Email Client fetches can take a while
        client_max_body_size 10M;
    }
    # Telnet Client and VARA HF Terminal (WebSocket)
    location /ws/ {
        proxy_pass         http://${WEB_BIND:-127.0.0.1}:$WEB_PORT;
        proxy_http_version 1.1;
        proxy_set_header   Upgrade    \$http_upgrade;
        proxy_set_header   Connection "upgrade";
        proxy_set_header   Host       \$host;
        proxy_read_timeout 7200s;
        proxy_send_timeout 7200s;
    }

# The admin login (Basic Auth) is checked by the dashboard's $WEBSERVER, so the
# proxy just passes it through. Then: sudo nginx -t && sudo systemctl reload nginx
PROXY
    chmod 600 "$PROXY_TXT"
    ok "Reverse-proxy example for your nginx written to $PROXY_TXT (not applied)"
fi

# ============================================================================
hdr "STEP 12 — Link LinBPQ logs (so the log viewer can see them)"
# ============================================================================

# 2026-09-26: link LinBPQ's *logs* subfolder. Linking the whole LinBPQ
# folder (as before) made bpq32.cfg — which holds your passwords —
# reachable through the web server.
BPQ_LOGS_DIR="$INPUT_LINBPQ_DIR/logs"
if [[ -d "$BPQ_LOGS_DIR" ]]; then
    if [[ -L "$WEB_ROOT/logs" ]]; then
        rm -f "$WEB_ROOT/logs"
    elif [[ -d "$WEB_ROOT/logs" ]] && [[ -z "$(ls -A "$WEB_ROOT/logs" | grep -v '^\.gitkeep$')" ]]; then
        rm -rf "$WEB_ROOT/logs"
    fi
    if ln -s "$BPQ_LOGS_DIR" "$WEB_ROOT/logs" 2>/dev/null; then
        ok "Symlinked $WEB_ROOT/logs -> $BPQ_LOGS_DIR"
    else
        warn "Could not create symlink; created plain directory instead"
        mkdir -p "$WEB_ROOT/logs"
    fi
else
    warn "No logs folder at $BPQ_LOGS_DIR yet — skipping the link."
    say "Once LinBPQ has written its first logs, run:"
    say "  sudo rm -rf $WEB_ROOT/logs && sudo ln -s $BPQ_LOGS_DIR $WEB_ROOT/logs"
    mkdir -p "$WEB_ROOT/logs"
fi

# v1.5.19 (N3MEL, Linux Mint): a LinBPQ folder inside a private home folder
# (Ubuntu 21.04+, Mint 21+ make /home/<user> 750) is invisible to the web
# user: every log page stays empty. Check it the way the web server sees it,
# and offer the narrow fix: pass-through (x) on each parent folder, list +
# read on the LinBPQ folder (BPQ writes Traffic_*.txt there) and its logs.
# bpq32.cfg itself stays closed (it holds the BPQ passwords).
if [[ -d "$INPUT_LINBPQ_DIR" ]]; then
    as_web() { sudo -u "$WEB_USER" "$@" 2>/dev/null; }
    NEED_ACL="n"
    as_web test -x "$INPUT_LINBPQ_DIR" && as_web test -r "$INPUT_LINBPQ_DIR" || NEED_ACL="y"
    [[ -d "$BPQ_LOGS_DIR" ]] && { as_web test -r "$BPQ_LOGS_DIR" && as_web test -x "$BPQ_LOGS_DIR" || NEED_ACL="y"; }
    if [[ "$NEED_ACL" == "n" ]]; then
        ok "The web server can reach $INPUT_LINBPQ_DIR and its logs"
    else
        warn "The web server ($WEB_USER) can't reach $INPUT_LINBPQ_DIR or its logs folder — the log pages would stay empty."
        explain "Usual cause: LinBPQ is inside a private home folder (Ubuntu 21.04+, Linux Mint 21+)."
        explain "The fix gives $WEB_USER only: pass-through on the folders above LinBPQ, read on"
        explain "the LinBPQ folder list and its logs. It can't read the rest of your home folder,"
        explain "and bpq32.cfg (your BPQ passwords) stays closed."
        if yesno "Apply that fix now (setfacl)?" Y; then
            command -v setfacl >/dev/null 2>&1 || apt-get install -y -qq acl >/dev/null 2>&1
            ACL_OK=y
            _d="$INPUT_LINBPQ_DIR"
            while [[ "$_d" != "/" && -n "$_d" ]]; do
                _d=$(dirname "$_d")
                [[ "$_d" == "/" ]] && break
                as_web test -x "$_d" || setfacl -m "u:$WEB_USER:x" "$_d" || ACL_OK=n
            done
            setfacl -m "u:$WEB_USER:rx" "$INPUT_LINBPQ_DIR" || ACL_OK=n
            if [[ -d "$BPQ_LOGS_DIR" ]]; then
                setfacl -R -m "u:$WEB_USER:rX" "$BPQ_LOGS_DIR" || ACL_OK=n
                setfacl -d -m "u:$WEB_USER:rX" "$BPQ_LOGS_DIR" || ACL_OK=n   # files LinBPQ writes later
            fi
            # Weekly Traffic reports (Traffic_*.txt) live in the LinBPQ folder itself
            for _t in "$INPUT_LINBPQ_DIR"/Traffic_*.txt; do
                [[ -e "$_t" ]] && { as_web test -r "$_t" || setfacl -m "u:$WEB_USER:r" "$_t"; }
            done
            if [[ "$ACL_OK" == "y" ]] && as_web test -r "$INPUT_LINBPQ_DIR" && { [[ ! -d "$BPQ_LOGS_DIR" ]] || as_web test -r "$BPQ_LOGS_DIR"; }; then
                ok "Web server can now read $INPUT_LINBPQ_DIR and its logs (ACLs; undo: sudo setfacl -b <folder>)"
            else
                err "The access fix didn't work everywhere. Install Check shows which folder; see the User Guide, Troubleshooting."
            fi
        else
            say "Skipped. Later: Maintenance page > 'LinBPQ in a home folder', or the Installation Manual."
        fi
    fi
fi

# v1.5.95: Admin → Node Debug reads LinBPQ's NodeDebuglog_YYMMDD.log from its logs folder
NDL_NEW=$(ls -1t "$BPQ_LOGS_DIR"/NodeDebuglog_[0-9][0-9][0-9][0-9][0-9][0-9].log 2>/dev/null | head -1)
if [[ -z "$NDL_NEW" ]]; then
    say "No NodeDebuglog_YYMMDD.log in $BPQ_LOGS_DIR yet: Admin → Node Debug stays empty until LinBPQ writes one (nothing else depends on it)."
    # v1.6.1-p28: LinBPQ writes this file only from 6.0.25.40 (Sept 2026); older
    # versions send the same messages to the system log (ident LINBPQ) (N3MEL)
    if command -v journalctl >/dev/null 2>&1 && journalctl -q -t LINBPQ -n 1 --no-pager 2>/dev/null | grep -q .; then
        say "LinBPQ is writing to the system log (journalctl -t LINBPQ). LinBPQ before 6.0.25.40 puts its debug messages there"
        say "instead of NodeDebuglog_YYMMDD.log; from 6.0.25.40 on it writes the file that Admin → Node Debug reads."
    fi
elif sudo -u "$WEB_USER" test -r "$NDL_NEW" 2>/dev/null; then
    ok "Node debug log found ($(basename "$NDL_NEW")): see Admin → Node Debug"
else
    warn "Node debug log found ($(basename "$NDL_NEW")) but $WEB_USER can't read it yet: Install Check shows the folder fix."
fi

# ============================================================================
hdr "STEP 13 — Helper services for the pages you chose"
# ============================================================================
# 2026-12-27 (K1AJD): the helpers listen on fixed local ports. If another program
# already holds one, say so now (a page would otherwise just fail to connect).
helper_port_free() {   # $1 port, $2 what needs it
    local line pid who
    line=$(ss -Hltnp "sport = :$1" 2>/dev/null | head -1)
    [[ -z "$line" ]] && return 0
    pid=$(grep -o 'pid=[0-9]*' <<<"$line" | head -1 | cut -d= -f2)
    who=$(grep -o 'users:(("[^"]*' <<<"$line" | head -1 | cut -d'"' -f2)
    # the dashboard's own service from an earlier install is fine
    [[ -n "$pid" ]] && grep -qE 'bpq-(telnet|vara|modem-relay)' "/proc/$pid/cgroup" 2>/dev/null && return 0
    warn "Port $1 (needed by $2) is already used by '${who:-another program}'${pid:+ (process $pid)}."
    explain "Until that program moves or stops, $2 won't work. See: sudo ss -ltnp 'sport = :$1'"
}
[[ "${PAGE_TELNET:-n}" == "y" ]] && helper_port_free 8765 "the Telnet page"
[[ "${PAGE_VARA:-n}" == "y" ]] && helper_port_free 8767 "the VARA HF Terminal"
helper_port_free 8769 "Station → Modems (modem relay)"
# ============================================================================
# ============================================================================

echo
echo "Helper services for the pages you chose in step 9 (small programs that run"
echo "in the background as $WEB_USER):"
echo
DAEMONS=""
[[ "$PAGE_TELNET" == "y" ]]    && DAEMONS="$DAEMONS bpq-telnet"    && echo "  • bpq-telnet  — Telnet Client page (connects to BPQ for you)"
[[ "$PAGE_CHAT" == "y" ]]      && DAEMONS="$DAEMONS bpq-chat"      && echo "  • bpq-chat    — Chat page (bridges BPQ Chat to the browser)"
[[ "$PAGE_APRS" == "y" ]]      && DAEMONS="$DAEMONS bpq-aprs"      && echo "  • bpq-aprs    — APRS map (APRS-IS feed)"
[[ "$PAGE_VARA" == "y" ]]      && DAEMONS="$DAEMONS bpq-vara"      && echo "  • bpq-vara    — VARA HF Terminal page"
[[ -z "$DAEMONS" ]] && echo "  (none — you chose no page that needs one)"
EXTRA=""
[[ "$VARA_SYSLOG" == "y" ]]    && EXTRA="$EXTRA vara-logger"        && echo "  • vara-logger — writes VARA HF's log for RF Connections (started below)"
[[ "$PAGE_VALIDATOR" == "y" ]] && EXTRA="$EXTRA vara-validator"     && echo "  • vara-validator — VARA callsign check (installed, started after your bpq32.cfg change)"
[[ "$FLRIG_MODE" != "skip" ]]  && EXTRA="$EXTRA rig-history-poller" && echo "  • rig-history-poller — TX power / SWR history (started once flrig works)"
echo

# vara-logger.sh writes the VARA log the RF Connections parser reads
sed -i "s|/var/www/bpq-dashboard|$WEB_ROOT|g; s|yourcall\.vara|$INPUT_CALL_LC.vara|g" \
    "$WEB_ROOT/vara-logger.sh" 2>/dev/null
for svc in $DAEMONS $EXTRA; do
    UNIT="$WEB_ROOT/${svc}.service"
    if [[ -f "$UNIT" ]]; then
        sed "s|/var/www/bpq-dashboard|$WEB_ROOT|g; s|^User=www-data|User=$WEB_USER|" "$UNIT" > "/etc/systemd/system/${svc}.service"
        ok "Installed ${svc}.service"
    else
        warn "$UNIT not found — ${svc} not installed"
    fi
done
systemctl daemon-reload
if [[ -n "$DAEMONS" ]]; then
    explain "They need LinBPQ running; until it is, they retry by themselves."
    if yesno "Start the page helpers now (and at every boot)?" Y; then
        for svc in $DAEMONS; do
            systemctl enable --now "$svc" >/dev/null 2>&1 && ok "$svc started" || warn "$svc didn't start — check: sudo journalctl -u $svc -n 20"
        done
    else
        say "Not started. Later, e.g.:    sudo systemctl enable --now bpq-telnet"
    fi
fi
# Helpers of pages switched off: if an earlier install left them running, stop them
for svc in bpq-telnet bpq-chat bpq-aprs bpq-vara vara-validator; do
    [[ " $DAEMONS $EXTRA " == *" $svc "* ]] && continue
    if systemctl is-enabled --quiet "$svc" 2>/dev/null; then
        systemctl disable --now "$svc" >/dev/null 2>&1 && say "Switched off $svc (its page is not chosen)"
    fi
done

# v1.5.97/98: Station > Modems' watch-only relay for the Mercury and Data2G
# monitors. systemd listens on 127.0.0.1:8769 and starts it only when the
# page asks; it exits after 10 idle minutes.
if [[ -f "$WEB_ROOT/bpq-modem-relay.service" && -f "$WEB_ROOT/bpq-modem-relay.socket" ]]; then
    sed "s|/var/www/bpq-dashboard|$WEB_ROOT|g; s|^User=www-data|User=$WEB_USER|; s|^Group=www-data|Group=$(id -gn "$WEB_USER" 2>/dev/null || echo www-data)|" \
        "$WEB_ROOT/bpq-modem-relay.service" > /etc/systemd/system/bpq-modem-relay.service
    cp "$WEB_ROOT/bpq-modem-relay.socket" /etc/systemd/system/bpq-modem-relay.socket
    systemctl daemon-reload
    systemctl enable --now bpq-modem-relay.socket >/dev/null 2>&1 \
        && ok "bpq-modem-relay.socket listening (Station → Modems: Mercury and Data2G monitors, watch-only, started on request)" \
        || warn "bpq-modem-relay.socket didn't start — check: sudo journalctl -u bpq-modem-relay.socket -n 20"
fi

# VARA callsign check: installed, not started — BPQ's VARA port must point at it first
if [[ "$PAGE_VALIDATOR" == "y" ]]; then
    say "VARA callsign check: change the VARA HF port in bpq32.cfg so BPQ connects to the"
    say "check instead of VARA HF (ADDR 127.0.0.1 9025 — the check forwards to VARA HF on"
    say "127.0.0.1:8300; both are config.php 'vara_validator'). Then restart LinBPQ and:"
    say "    sudo systemctl enable --now vara-validator"
fi

# v1.5.19: VARA HF log downloaded from the TPRFN server (step 1, option 2)
for unit in vara-remote.service vara-remote.timer; do
    [[ -f "$WEB_ROOT/$unit" ]] && sed "s|/var/www/bpq-dashboard|$WEB_ROOT|g; s|^User=www-data|User=$WEB_USER|" "$WEB_ROOT/$unit" > "/etc/systemd/system/$unit"
done
systemctl daemon-reload
if [[ "$VARA_REMOTE" == "y" ]]; then
    if sudo -u "$WEB_USER" /usr/bin/python3 "$WEB_ROOT/scripts/fetch-vara-remote.py" --verbose; then
        ok "Downloaded your VARA log from $VARA_REMOTE_URL"
    else
        warn "Couldn't download $VARA_REMOTE_URL yet — the timer keeps trying every 5 minutes (Log Viewer → VARA download)"
    fi
    systemctl enable --now vara-remote.timer >/dev/null 2>&1 \
        && ok "VARA log download every 5 minutes (vara-remote.timer)" \
        || warn "Could not enable vara-remote.timer — run: sudo systemctl enable --now vara-remote.timer"
fi

# ============================================================================
hdr "STEP 14 — Schedule the log parsers and bulletin clean-up"
# ============================================================================

if [[ "$INSTALL_DB" == "y" ]]; then
    explain "Every 5 minutes, three small programs read the BPQ logs into the"
    explain "database so the RF Connections, Traffic and System Logs pages load"
    explain "fast. Once a day, bulletins older than 14 days are cleaned up. Every"
    explain "5 minutes the text of new BBS messages is saved to the database."
    mkdir -p /var/log/bpq-dashboard && chown "$WEB_USER:$WEB_USER" /var/log/bpq-dashboard
    cat > /etc/cron.d/bpq-dashboard <<CRON
# BPQ Dashboard log parsers — installed by install.sh on $(date +%F)
*/5 * * * * $WEB_USER /usr/bin/python3 $WEB_ROOT/scripts/parse-vara-log.py --bbs-log-dir $WEB_ROOT/logs --my-callsign $INPUT_CALL >> /var/log/bpq-dashboard/parse-vara-log.log 2>&1
*/5 * * * * $WEB_USER /usr/bin/python3 $WEB_ROOT/scripts/parse-traffic-report.py --days 8 >> /var/log/bpq-dashboard/parse-traffic-report.log 2>&1
*/5 * * * * $WEB_USER /usr/bin/python3 $WEB_ROOT/scripts/parse-system-logs.py >> /var/log/bpq-dashboard/parse-system-logs.log 2>&1
CRON
    chmod 644 /etc/cron.d/bpq-dashboard && ok "Log parsers scheduled (/etc/cron.d/bpq-dashboard)"
    # v1.5.19: load the Traffic reports BPQ has already written (weekly
    # Traffic_*.txt, usually in the LinBPQ folder), so the page isn't empty
    # until next week.
    say "Loading the BPQ Traffic reports already on this machine (one-off)..."
    TRAFFIC_OUT=$(sudo -u "$WEB_USER" /usr/bin/python3 "$WEB_ROOT/scripts/parse-traffic-report.py" --backfill 2>&1 | tail -3)
    echo "$TRAFFIC_OUT" | sed 's/^/     /'
    if echo "$TRAFFIC_OUT" | grep -q 'Processed [1-9]'; then
        ok "Traffic reports loaded"
    else
        warn "No Traffic reports loaded yet — BPQ writes one a week (Traffic_*.txt). The Traffic page explains where it looked."
    fi
    for unit in bulletin-retention.service bulletin-retention.timer message-bodies.service message-bodies.timer forwarding-review.service forwarding-review.timer station-watch.service station-watch.timer stalled-mail.service stalled-mail.timer daily-report.service daily-report.timer hf-path-test.service hf-path-test.timer network-snapshot.service network-snapshot.timer visitor-stats.service visitor-stats.timer netrom-history.service netrom-history.timer wp-guard.service wp-guard.timer; do
        if [[ -f "$WEB_ROOT/$unit" ]]; then
            sed "s|/var/www/bpq-dashboard|$WEB_ROOT|g; s|^User=www-data$|User=$WEB_USER|; s|^Group=www-data$|Group=$WEB_USER|" "$WEB_ROOT/$unit" > "/etc/systemd/system/$unit"
        fi
    done
    systemctl daemon-reload >/dev/null 2>&1
    if systemctl enable --now bulletin-retention.timer >/dev/null 2>&1; then
        ok "Daily bulletin clean-up enabled (bulletin-retention.timer)"
    else
        warn "Could not enable bulletin-retention.timer — run: sudo systemctl enable --now bulletin-retention.timer"
    fi
    if systemctl enable --now forwarding-review.timer >/dev/null 2>&1; then   # v1.6.1-p15
        ok "Forwarding Review made daily (forwarding-review.timer, Admin > Forwarding Review)"
        systemctl start --no-block forwarding-review.service >/dev/null 2>&1
    else
        warn "Could not enable forwarding-review.timer — run: sudo systemctl enable --now forwarding-review.timer"
    fi
    if systemctl enable --now stalled-mail.timer >/dev/null 2>&1; then   # v1.6.1-p36
        ok "Stalled Mail summary made daily (stalled-mail.timer, Admin > Stalled Mail)"
    else
        warn "Could not enable stalled-mail.timer — run: sudo systemctl enable --now stalled-mail.timer"
    fi
    if systemctl enable --now daily-report.timer >/dev/null 2>&1; then   # v1.6.1-p45
        ok "Daily sysop report made daily (daily-report.timer: a private BBS message at 06:40)"
    else
        warn "Could not enable daily-report.timer — run: sudo systemctl enable --now daily-report.timer"
    fi
    systemctl enable --now visitor-stats.timer >/dev/null 2>&1 && ok "Visitor counting timer ready (visitor-stats.timer, every 10 minutes; $( [[ "$VISITORS" == "y" ]] && echo "results on Admin > Visitors" || echo "does nothing until switched on in Admin > Settings" ))"   # p61
    systemctl enable --now wp-guard.timer >/dev/null 2>&1 && ok "White Pages guard timer ready (wp-guard.timer; off until switched on in Admin > Settings)"   # 1.6.2-p6
    systemctl enable --now netrom-history.timer >/dev/null 2>&1 && ok "NET/ROM history timer ready (netrom-history.timer, every 10 minutes; Admin > NET/ROM)"   # 1.6.2-p3
    mkdir -p "$WEB_ROOT/img" && chown "$WEB_USER" "$WEB_ROOT/img"   # p60: network-snapshot.webp is written there
    systemctl enable --now network-snapshot.timer >/dev/null 2>&1 && ok "Network map picture timer ready (network-snapshot.timer; only draws where the TPRFN network map runs)"
    if systemctl enable --now hf-path-test.timer >/dev/null 2>&1; then   # p55 (runs as root: reads linmail.cfg)
        ok "HF path test timer ready (hf-path-test.timer; $( [[ "$HF_PATH_TEST" == "y" ]] && echo "watch only until you switch it to live" || echo "does nothing until switched on in Admin > Settings" ))"
    else
        warn "Could not enable hf-path-test.timer — run: sudo systemctl enable --now hf-path-test.timer"
    fi
    if systemctl enable --now station-watch.timer >/dev/null 2>&1; then   # v1.6.1-p21
        ok "Phone alerts ready (station-watch.timer; off until config.php 'notify' has an ntfy topic, Manual §10.24)"
    else
        warn "Could not enable station-watch.timer — run: sudo systemctl enable --now station-watch.timer"
    fi
    if [[ "$NOTIFY" == "y" ]]; then   # v1.6.1-p22
        if sudo -u "$WEB_USER" php "$WEB_ROOT/scripts/station-watch.php" --test >/dev/null 2>&1; then
            ok "Phone alerts: test message sent to $NOTIFY_TOPIC"
        else
            warn "Phone alerts: test not sent (no internet yet?). Later: Maintenance > Phone alerts > Send a test message"
        fi
    fi
    if systemctl enable --now message-bodies.timer >/dev/null 2>&1; then
        ok "Message text saved every 5 minutes (message-bodies.timer)"
    else
        warn "Could not enable message-bodies.timer — run: sudo systemctl enable --now message-bodies.timer"
    fi
else
    say "Skipping — the parsers and bulletin clean-up need the database."
fi

# NWS automatic bulletins (no database needed). The units are always
# installed so the feature can be switched on later; the timer is only
# enabled when it was chosen in Step 1.
for unit in nws-auto-post.service nws-auto-post.timer; do
    if [[ -f "$WEB_ROOT/$unit" ]]; then
        sed "s|/var/www/bpq-dashboard|$WEB_ROOT|g" "$WEB_ROOT/$unit" > "/etc/systemd/system/$unit"
    fi
done
systemctl daemon-reload >/dev/null 2>&1
if [[ "$NWS_AUTO" == "y" ]]; then
    if systemctl enable --now nws-auto-post.timer >/dev/null 2>&1; then
        ok "NWS Warnings/Watches for $NWS_STATE posted to $NWS_DEST every 5 minutes (nws-auto-post.timer)"
    else
        warn "Could not enable nws-auto-post.timer — run: sudo systemctl enable --now nws-auto-post.timer"
    fi
else
    say "Automatic NWS bulletins off. To turn on later: set 'nws' => 'auto_post' in config.php"
    say "('enabled' => true, 'area' => 'XX'), then: sudo systemctl enable --now nws-auto-post.timer"
fi

# VARA HF log receiver (Step 1 question; Installation Manual §10.11)
if [[ "$VARA_SYSLOG" == "y" ]]; then
    RSYS_CONF=/etc/rsyslog.d/10-bpq-dashboard-vara.conf
    if grep -qsE '^[[:space:]]*(module\(load="imudp"|\$ModLoad[[:space:]]+imudp|\$UDPServerRun)' \
            /etc/rsyslog.conf /etc/rsyslog.d/*.conf && [[ ! -f "$RSYS_CONF" ]]; then
        warn "rsyslog already receives UDP syslog (another config loads imudp) - left as it is."
        warn "Make sure it accepts $VARA_IP on port 514 (Installation Manual §10.11)."
    else
        cat > "$RSYS_CONF" <<RSYS
# BPQ Dashboard (install.sh, $(date +%F)): receive VARA HF's syslog on UDP 514.
# Only these senders are accepted (add another with a comma). VARA HF:
# Settings > VARA Setup > Syslog, Host = this server, port 514,
# Station Name = H-<call-SSID>. Installation Manual §10.11.
\$AllowedSender UDP, 127.0.0.1, $VARA_IP
module(load="imudp")
input(type="imudp" port="514")
RSYS
        if rsyslogd -N1 >/dev/null 2>&1; then
            systemctl enable rsyslog >/dev/null 2>&1
            if systemctl restart rsyslog >/dev/null 2>&1; then
                ok "rsyslog receives VARA HF's log on UDP 514 from $VARA_IP ($RSYS_CONF)"
            else
                warn "rsyslog didn't restart - check: sudo systemctl status rsyslog"
            fi
        else
            rm -f "$RSYS_CONF"
            warn "rsyslog rejected the receiver config - removed it. See Installation Manual §10.11."
        fi
    fi
    if [[ "$VARA_IP" != "127.0.0.1" ]] && command -v ufw >/dev/null 2>&1 \
            && ufw status 2>/dev/null | grep -q "Status: active"; then
        ufw allow from "$VARA_IP" to any port 514 proto udp comment 'VARA HF syslog' >/dev/null 2>&1 \
            && ok "Firewall (ufw): UDP 514 open to $VARA_IP only"
    elif [[ "$VARA_IP" != "127.0.0.1" ]]; then
        say "If this server runs a firewall, allow UDP 514 from $VARA_IP only."
    fi
    if [[ -f /etc/systemd/system/vara-logger.service ]]; then
        systemctl enable --now vara-logger >/dev/null 2>&1 \
            && ok "vara-logger started: VARA lines go to $WEB_ROOT/logs/$INPUT_CALL_LC.vara"
    fi
    say "In VARA HF: Settings > VARA Setup > tick Syslog; Syslog Host = $( [[ "$VARA_IP" == "127.0.0.1" ]] && echo "localhost" || echo "this server's IP" ),"
    say "port 514; Station Name = H-<your VARA call-SSID>, e.g. H-${INPUT_CALL}-7."
fi

# ============================================================================
hdr "STEP 15 — Final permissions sweep"
# ============================================================================

chown -R "$WEB_USER:$WEB_USER" "$WEB_ROOT/cache" "$WEB_ROOT/data" 2>/dev/null
chmod 750 "$WEB_ROOT/cache" "$WEB_ROOT/data" 2>/dev/null
chmod 640 "$CFG"
# 2026-10-05: older installs (upgrades) may still have per-feature config
# files holding passwords; keep them out of reach of other local accounts.
for f in db-config.php bbs-config.php nws-config.php tprfn-config.php bpqdash-config.php; do
    if [[ -f "$WEB_ROOT/$f" ]]; then
        chown "$WEB_USER:$WEB_USER" "$WEB_ROOT/$f"
        chmod 640 "$WEB_ROOT/$f"
    fi
done
ok "Permissions tightened"

# 2026-10-25: read-only sudo rules for the Firewall Status and System Audit
# pages (iptables/ip6tables -L, fail2ban-client status, ss -tlnp, nginx -t).
# Without them those pages say which rows they couldn't check.
if [[ -f "$WEB_ROOT/www-data-tools.sudoers" ]]; then
    explain "The Firewall Status and System Audit admin pages read the firewall,"
    explain "fail2ban and listening ports through a few read-only sudo rules"
    explain "(listed in www-data-tools.sudoers). They can't change anything."
    explain "One more rule (v1.5.19) lets the Maintenance page change the admin"
    explain "login's password, through a small root-owned helper in /usr/local/sbin,"
    explain "and one (v1.5.57) lets Admin > Audio Map see which programs use the sound cards,"
    explain "and one (v1.5.94) lets Admin > LinBPQ Status read LinBPQ's crashes, restarts and console,"
    explain "and two (v1.5.97) let Station > Modems take pictures of the modem windows (VARA HF, flrig)"
    explain "on the station's desktop. They only look: no clicks, no keys."
    if yesno "Install those sudo rules (/etc/sudoers.d/www-data-tools)?" Y; then
        # The helper must be root-owned and outside the web folder (the web
        # user can write there, so a sudo rule pointing into it = root).
        if [[ -f "$WEB_ROOT/tools/set-admin-password" ]]; then
            install -o root -g root -m 755 "$WEB_ROOT/tools/set-admin-password" /usr/local/sbin/bpq-dashboard-set-admin-password \
                && ok "Admin-password helper: /usr/local/sbin/bpq-dashboard-set-admin-password"
        fi
        if [[ -f "$WEB_ROOT/tools/audio-map-helper" ]]; then      # v1.5.57: Admin > Audio Map (read-only)
            install -o root -g root -m 755 "$WEB_ROOT/tools/audio-map-helper" /usr/local/sbin/bpq-dashboard-audio-map \
                && ok "Audio Map helper: /usr/local/sbin/bpq-dashboard-audio-map"
        fi
        if [[ -f "$WEB_ROOT/tools/linbpq-status-helper" ]]; then  # v1.5.94: Admin > LinBPQ Status (read-only)
            install -o root -g root -m 755 "$WEB_ROOT/tools/linbpq-status-helper" /usr/local/sbin/bpq-dashboard-linbpq-status \
                && ok "LinBPQ Status helper: /usr/local/sbin/bpq-dashboard-linbpq-status"
        fi
        if [[ -f "$WEB_ROOT/tools/modem-view-helper" ]]; then     # v1.5.97: Station > Modems (window pictures, watch-only)
            install -o root -g root -m 755 "$WEB_ROOT/tools/modem-view-helper" /usr/local/sbin/bpq-dashboard-modem-view \
                && ok "Modems helper: /usr/local/sbin/bpq-dashboard-modem-view"
            x_desktop_tools
        fi
        TMP_SUDO=$(mktemp)
        sed "s/^www-data /$WEB_USER /" "$WEB_ROOT/www-data-tools.sudoers" > "$TMP_SUDO"
        if visudo -cf "$TMP_SUDO" >/dev/null 2>&1; then
            install -m 440 -o root -g root "$TMP_SUDO" /etc/sudoers.d/www-data-tools \
                && ok "Admin-page sudo rules installed (/etc/sudoers.d/www-data-tools)"
        else
            warn "www-data-tools.sudoers did not pass visudo -c — not installed"
        fi
        rm -f "$TMP_SUDO"
    else
        say "Skipped. Later: sudo cp $WEB_ROOT/www-data-tools.sudoers /etc/sudoers.d/www-data-tools && sudo chmod 440 /etc/sudoers.d/www-data-tools"
    fi
fi

# ============================================================================
hdr "STEP 16 — Firewall (optional)"
# ============================================================================
# v1.5.19: never required. tools/setup-firewall.sh asks about each port,
# shows every rule and asks again before switching ufw on; it always keeps
# the SSH session you are using open. It can be run any time later.
FW_DONE="n"
if command -v ufw >/dev/null 2>&1 && ufw status 2>/dev/null | grep -q "Status: active"; then
    ok "A firewall (ufw) is already on — left as it is. To check the dashboard's ports: sudo bash $WEB_ROOT/tools/setup-firewall.sh --dry-run"
    FW_DONE="y"
else
    explain "BPQ's telnet and FBB ports send passwords in clear text, and the dashboard"
    explain "can send mail and transmit as your station. A basic firewall keeps those"
    explain "to your home network unless you choose otherwise. You can do this later."
    if yesno "Set up a basic firewall (ufw) now?" N; then
        bash "$WEB_ROOT/tools/setup-firewall.sh" && FW_DONE="y"
    else
        say "Skipped. Later: sudo bash $WEB_ROOT/tools/setup-firewall.sh  (Maintenance > Firewall)"
    fi
fi

# ============================================================================
hdr "STEP 17 — BBS Mail (optional)"
# ============================================================================
# v1.5.76: never required, default No. tools/bbs-mail-setup.sh installs
# Dovecot, copies the BBS mail into it, opens IMAP 993 to the home network
# and asks for a mail password at the terminal. It can be run any time later
# (Installation Manual §10.19). Without it, Email is the older Email Client.
MAIL_DONE="n"
if [[ -f /etc/bpq-dashboard/bbs-mail.php ]]; then
    ok "BBS Mail is already set up (/etc/bpq-dashboard/bbs-mail.php)."
    MAIL_DONE="y"
elif [[ ! -t 0 ]]; then
    say "BBS Mail not set up (no terminal to type its password). Later: sudo bash $WEB_ROOT/tools/bbs-mail-setup.sh"
else
    explain "OPTIONAL: BBS Mail is the newer Email page, laid out like Thunderbird (folders,"
    explain "message filters, an address book, Quick Check-In), and the same mail in"
    explain "Thunderbird or a phone's mail app on your home network. It needs a small mail"
    explain "server on this computer: this installs Dovecot (IMAP), copies your BBS mail"
    explain "into it every 2 minutes, opens port 993 (encrypted) to your home network only"
    explain "(nothing to the internet, no port 25, no outgoing mail) and asks you to type a"
    explain "mail password. Without it, Email is the older Email Client."
    if yesno "Set up BBS Mail now?" N; then
        if bash "$WEB_ROOT/tools/bbs-mail-setup.sh" && [[ -f /etc/bpq-dashboard/bbs-mail.php ]]; then
            MAIL_DONE="y"
        else
            warn "BBS Mail setup stopped (messages above). Later: sudo bash $WEB_ROOT/tools/bbs-mail-setup.sh"
        fi
    else
        install -d -m 755 /etc/bpq-dashboard
        echo "declined $(date -Is) at install" > /etc/bpq-dashboard/bbs-mail-declined
        say "Skipped (updates won't ask again). Later: sudo bash $WEB_ROOT/tools/bbs-mail-setup.sh  (Manual §10.19)"
    fi
fi

# ============================================================================
hdr "STEP 18 — Nightly backups (optional, recommended)"
# ============================================================================
# v1.5.42: never required, and never formats a drive. scripts/bpq-backup-setup.sh
# asks for a mounted backup folder, makes the password, creates the store and
# the nightly timer. It can be run any time later (Installation Manual §10.16).
BK_DONE="n"
if [[ -r /etc/bpq-dashboard/backup.conf ]]; then
    ok "Nightly backups are already set up (/etc/bpq-dashboard/backup.conf)."
    BK_DONE="y"
else
    explain "OPTIONAL, but strongly recommended: a dead disk loses LinBPQ's configuration"
    explain "and BBS mail, the dashboard's database and settings, and your system set-up."
    explain "This sets up a nightly encrypted backup to a separate drive (usually a USB"
    explain "drive left plugged in). It needs that drive formatted and mounted first —"
    explain "if it isn't yet, say N now and run the setup later (Manual §10.16)."
    if yesno "Set up nightly backups now?" N; then
        bash "$WEB_ROOT/scripts/bpq-backup-setup.sh" && [[ -r /etc/bpq-dashboard/backup.conf ]] && BK_DONE="y"
    else
        say "Skipped. Later: sudo bash $WEB_ROOT/scripts/bpq-backup-setup.sh  (Maintenance > Backups)"
    fi
fi

# ============================================================================
hdr "DONE — Summary"
# ============================================================================

# v1.5.102: what this station now runs (also on Install Check)
if declare -F system_check >/dev/null; then
    say "What this station runs now:"
    system_check >/dev/null 2>&1 || true
    sc_summary
    sc_record && ok "Recorded in /etc/bpq-dashboard/system.json (shown on Install Check)"
fi

# Get the server's primary IP for the "open this URL" message
SERVER_IP=$(hostname -I 2>/dev/null | awk '{print $1}')
[[ -z "$SERVER_IP" ]] && SERVER_IP="<your-server-ip>"

echo
echo "${GRN}${BOLD}Installation finished.${NC}"
echo
echo "${BOLD}Results:${NC}"
echo "  ${GRN}✓${NC} $PASS steps succeeded"
echo "  ${YLW}⚠${NC} $WARN warnings"
echo "  ${RED}✗${NC} $FAIL errors"
echo

if (( WARN > 0 )); then
    echo "${YLW}${BOLD}Warnings:${NC}"
    for w in "${WARNINGS[@]}"; do echo "  - $w"; done
    echo
fi
if (( FAIL > 0 )); then
    echo "${RED}${BOLD}Errors:${NC}"
    for e in "${ERRORS[@]}"; do echo "  - $e"; done
    echo
fi

# Pages left out, and how to add them later (v1.5.19)
LEFT_OUT=()
[[ "$PAGE_TELNET" == "y" ]] || LEFT_OUT+=("Telnet Client")
[[ "$PAGE_CHAT" == "y" ]]   || LEFT_OUT+=("Chat")
[[ "$PAGE_APRS" == "y" ]]   || LEFT_OUT+=("APRS map")
[[ "$PAGE_VARA" == "y" ]]   || LEFT_OUT+=("VARA HF Terminal")
[[ "$FLRIG_MODE" != "skip" ]] || LEFT_OUT+=("Rig Status" "RF Power Monitor")
if (( ${#LEFT_OUT[@]} )); then
    echo "${BOLD}Pages left out:${NC} $(IFS=,; echo "${LEFT_OUT[*]}" | sed 's/,/, /g')"
    echo "   ${DIM}Hidden from the menu. To add one later: Maintenance > Optional pages.${NC}"
    echo
fi
if [[ "$WEB_SHARED" == "y" ]]; then
    echo "${BOLD}Other sites on this machine:${NC} left as they were. The dashboard is on port $WEB_PORT$( [[ -n "$WEB_BIND" ]] && echo " (127.0.0.1 only)" )."
    echo "   ${DIM}Reverse-proxy example for your nginx: /root/bpq-dashboard-reverse-proxy.txt${NC}"
    echo
fi
# p58: every optional feature and where to change it
_onoff() { [[ "$1" == "y" ]] && echo "${GRN}on${NC}" || echo "${DIM}off${NC}"; }
echo "${BOLD}Optional features${NC} ${DIM}(change any of them later in Admin > Settings, no SSH needed):${NC}"
echo "   NWS weather bulletins ...... $(_onoff "$NWS_AUTO")$( [[ "$NWS_AUTO" == "y" ]] && echo " ($NWS_STATE -> $NWS_DEST)" )"
echo "   Phone alerts (ntfy) ........ $(_onoff "$NOTIFY")"
echo "   Daily sysop report ......... $(_onoff "$DAILY_REPORT")"
echo "   Live status for a web site . $(_onoff "$PUBLIC_STATUS")"
echo "   HF path test ............... $( [[ "$HF_PATH_TEST" == "y" ]] && echo "${YLW}watch only${NC} (switch to live after: sudo python3 $WEB_ROOT/scripts/hf-path-test.py --list)" || echo "${DIM}off${NC}" )"
echo "   Visitor counting ........... $(_onoff "$VISITORS")$( [[ "$VISITORS" == "y" ]] && echo " (Admin > Visitors)" )"
echo "   VarAC Gateway page ......... ${DIM}off${NC} (for N3MEL's BPQ-VarAC gateway: Admin > Settings > Pages)"
echo "   BBS Mail ................... $(_onoff "$MAIL_DONE")    Nightly backups ... $(_onoff "$BK_DONE")    Firewall ... $(_onoff "$FW_DONE")"
echo
[[ "$FW_DONE" == "y" ]] || { echo "${BOLD}Firewall:${NC} not set up. When you're ready: sudo bash $WEB_ROOT/tools/setup-firewall.sh"; echo; }
[[ "$MAIL_DONE" == "y" ]] || { echo "${BOLD}BBS Mail (optional):${NC} not set up; Email is the older Email Client. For the Thunderbird-style page:"; echo "   sudo bash $WEB_ROOT/tools/bbs-mail-setup.sh   ${DIM}(Installation Manual §10.19)${NC}"; echo; }
[[ "$BK_DONE" == "y" ]] || { echo "${BOLD}Backups (optional, recommended):${NC} not set up. When you have a backup drive mounted:"; echo "   sudo bash $WEB_ROOT/scripts/bpq-backup-setup.sh   ${DIM}(Installation Manual §10.16)${NC}"; echo; }
WEB_URL="http://$SERVER_IP$( [[ "$WEB_PORT" != "80" ]] && echo ":$WEB_PORT" )"
[[ -n "$WEB_BIND" ]] && WEB_URL="http://127.0.0.1:$WEB_PORT  (this machine only: you chose a reverse proxy)"

# 1.6.2-p8 (WA5GM): check the address printed below really answers, and say
# plainly why not when it doesn't (local-only, or a firewall that was already on).
REACH_NOTE=""
# 1.6.2-p9 (KE4QCM): his chat page failed for days on a wrong BPQ password, and
# services that needed the database failed quietly. Check both before saying done.
_bpq_login=$(cd "$WEB_ROOT" && timeout 40 php -r 'require "includes/netrom.php"; $r = nr_session(["PAGE 0"]); echo $r["ok"] ? "OK" : $r["error"];' 2>/dev/null)
if [[ "$_bpq_login" == "OK" ]]; then
    ok "The dashboard logs in to BPQ (telnet port $INPUT_BPQ_PORT) with the sysop login in config.php"
else
    warn "The dashboard could not log in to BPQ: ${_bpq_login:-no answer}"
    explain "Pages that use the node (Telnet, Chat, NET/ROM) need it. Check bbs 'user' and 'pass' in"
    explain "$WEB_ROOT/config.php against a sysop user in bpq32.cfg (USER= lines), and that LinBPQ runs."
fi
_failed=()
while read -r _u _; do
    [[ -n "$_u" ]] || continue
    systemctl cat "$_u" 2>/dev/null | grep -q "$WEB_ROOT" && _failed+=("$_u")
done < <(systemctl list-units --all --failed --plain --no-legend --type=service 2>/dev/null)
if (( ${#_failed[@]} )); then
    warn "These dashboard services failed to start: ${_failed[*]}"
    explain "Why: sudo journalctl -u ${_failed[0]} -n 20 --no-pager   (then: sudo systemctl restart ${_failed[0]})"
    explain "If they store data and the database step above reported a problem: sudo bash $WEB_ROOT/tools/db-setup.sh"
fi

[[ -n "$OTHER_OFF" ]] && REACH_NOTE="${DIM}$OTHER_OFF was switched off for this (it only showed its welcome page). To bring it back: sudo systemctl enable --now $OTHER_OFF${NC}"
if [[ -n "$WEB_BIND" ]]; then
    if [[ "$WEBSERVER" == "nginx" ]]; then
        _open="sudo sed -i -E 's/^(\\s*)listen 127\\.0\\.0\\.1:${WEB_PORT};/\\1listen ${WEB_PORT};/' /etc/nginx/sites-available/bpq-dashboard && sudo nginx -t && sudo systemctl reload nginx"
    else
        _open="sudo sed -i -E 's/^Listen 127\\.0\\.0\\.1:${WEB_PORT}/Listen ${WEB_PORT}/' /etc/apache2/ports.conf && sudo sed -i 's/<VirtualHost 127\\.0\\.0\\.1:${WEB_PORT}>/<VirtualHost *:${WEB_PORT}>/' /etc/apache2/sites-available/bpq-dashboard.conf && sudo apachectl configtest && sudo systemctl restart apache2"
    fi
    REACH_NOTE="${REACH_NOTE:+$REACH_NOTE
}${YLW}${BOLD}Note:${NC} other computers can NOT open the dashboard directly (127.0.0.1 only, for
   a reverse proxy). If that wasn't what you meant, this opens it to your network:
   ${CYN}${_open}${NC}"
elif [[ "$SERVER_IP" != "<your-server-ip>" ]] && command -v curl >/dev/null 2>&1; then
    _lan=$(curl -s -o /dev/null -m 10 -w '%{http_code}' "$WEB_URL/station-info.php" 2>/dev/null)
    if [[ "$_lan" != "200" ]]; then
        REACH_NOTE="${REACH_NOTE:+$REACH_NOTE
}${YLW}${BOLD}Note:${NC} $WEB_URL didn't answer from this machine (got ${_lan:-nothing}).
   Check: sudo ss -ltnp | grep ':$WEB_PORT'   (it should show 0.0.0.0:$WEB_PORT or *:$WEB_PORT)"
    fi
    if command -v ufw >/dev/null 2>&1 && ufw status 2>/dev/null | grep -q "^Status: active" \
       && ! ufw status 2>/dev/null | grep -qE "^$WEB_PORT(/tcp)?[[:space:]].*ALLOW|^$WEB_PORT,|^Anywhere.*ALLOW"; then
        _net=$(ip -o -4 addr show 2>/dev/null | awk -v ip="$SERVER_IP" '{split($4,a,"/"); if (a[1]==ip) print $4}' | head -1)
        _net=$(python3 -c "import ipaddress,sys; print(ipaddress.ip_interface(sys.argv[1]).network)" "$_net" 2>/dev/null)
        REACH_NOTE="${REACH_NOTE:+$REACH_NOTE
}${YLW}${BOLD}Note:${NC} the firewall (ufw) is on and doesn't list port $WEB_PORT, so other computers may be
   refused. To let your home network in:
   ${CYN}sudo ufw allow from ${_net:-192.168.1.0/24} to any port $WEB_PORT proto tcp${NC}"
    fi
fi

cat <<EOF
${BOLD}Open your dashboard:${NC}

   ${CYN}$WEB_URL${NC}${REACH_NOTE:+
   $REACH_NOTE
}
   ${DIM}Then add these to the address:${NC}
   ${CYN}/${NC}                           ← home (RF Connections page)
   ${CYN}/bpq-system-logs.html${NC}       ← live BPQ logs
   ${CYN}/nws-dashboard.html${NC}         ← NWS weather alerts$( [[ "$NWS_AUTO" == "y" ]] && echo " (auto-posting $NWS_STATE to $NWS_DEST)" )
   ${CYN}$( [[ "$MAIL_DONE" == "y" ]] && echo "/admin/bbs-mail.html${NC}        ← Email (BBS Mail, admin login)" || echo "/bbs-messages.html${NC}          ← Email (BBS messages)" )
   ${CYN}/admin/bpq-maintenance.html${NC} ← Maintenance: every admin tool (Audit, LinBPQ Status,
                                  Node Debug, Modems, Logs, Firewall, Audio Map, backups) (admin login)
   ${CYN}/admin/modems.html${NC}          ← Modems: VARA HF, Mercury, Data2G, sound modems, watch-only (admin login)
   ${CYN}/admin/settings.php${NC}         ← Settings: change options without editing config.php (admin login)
   ${CYN}/admin/link-health.php${NC}      ← Partner Link Health: forwarding links day by day, HF path tests (admin login)
   ${CYN}/admin/system-audit.html${NC}    ← server health check (admin login)
   ${CYN}/install-check.php${NC}          ← installation self-test (admin login)

${BOLD}Configuration file:${NC}
   $CFG
   ${DIM}Holds the passwords and addresses. Most other options are easier to
   change on Admin > Settings (saved in data/settings-overrides.json, which
   takes priority over this file; config.php itself is never written).
   After editing either, no restart is needed.${NC}

${BOLD}Web root:${NC}
   $WEB_ROOT
   ${DIM}This is where all the HTML / PHP / Python files live.${NC}

${BOLD}Install log:${NC}
   $LOG
   ${DIM}If something doesn't work, this log has the full record of what
   the installer did. Send it if you ask for help.${NC}

${BOLD}Next steps:${NC}
$( [[ "$NOTIFY" == "y" ]] && printf '%s\n' "  ${BOLD}Phone alerts:${NC} install the free ntfy app, tap + and subscribe to" "     ${BOLD}$NOTIFY_TOPIC${NC}   (exactly as written; keep it private)" "     or open https://ntfy.sh/$NOTIFY_TOPIC on the phone. A test message is waiting there." )
   1. Open the home URL above in your browser
   2. If pages load but charts are empty, give it 5 minutes for the
      helper daemons to gather data
   3. Open install-check.php (above) — every red line shows how to fix it
   4. See the Manual (USER-MANUAL.md / the Manual PDF), section 4 Part A,
      Steps 7-10, for VARA HF, APRS and the optional pages

73 and good luck with the dashboard!
EOF
