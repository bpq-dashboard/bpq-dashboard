#!/bin/bash
# tools/phone-alerts-setup.sh — BPQ Dashboard v1.6.1-p22
# Turns on phone alerts (ntfy) on a station that is already installed:
# makes a private topic name, writes config.php 'notify' (backup first,
# checked, put back if anything is wrong), makes sure station-watch.timer
# runs, sends a test message, and says what to do on the phone.
#
#   sudo bash tools/phone-alerts-setup.sh [--web-root DIR] [--topic NAME] [--server URL]
#   sudo bash tools/phone-alerts-setup.sh --off      # switch alerts off again
#   sudo bash tools/phone-alerts-setup.sh --show     # print the topic (to subscribe a second phone)
#
# Without --topic a new random topic is made (BPQ-Dashboard-<CALL>-<10 random>).
# User Manual §10.24.
set -u
RED=$'\e[31m'; GRN=$'\e[32m'; YLW=$'\e[33m'; BOLD=$'\e[1m'; NC=$'\e[0m'
die() { echo "${RED}✗ $*${NC}" >&2; exit 1; }
ok()  { echo "${GRN}✓${NC} $*"; }

WEB_ROOT=""; TOPIC=""; SERVER=""; MODE="on"
while [[ $# -gt 0 ]]; do
    case "$1" in
        --web-root) shift; WEB_ROOT="${1:-}" ;;
        --topic)    shift; TOPIC="${1:-}" ;;
        --server)   shift; SERVER="${1:-}" ;;
        --off)      MODE="off" ;;
        --show)     MODE="show" ;;
        -h|--help)  sed -n '2,14p' "$0"; exit 0 ;;
        *) die "unknown option: $1 (see --help)" ;;
    esac
    shift
done
[[ $EUID -eq 0 ]] || die "run with sudo"

if [[ -z "$WEB_ROOT" ]]; then
    HERE=$(cd "$(dirname "$0")/.." && pwd)
    if [[ -f "$HERE/config.php" && -f "$HERE/VERSION" ]]; then WEB_ROOT="$HERE"
    else
        CANDS=(); for d in /var/www/*/; do d=${d%/}; [[ -f "$d/VERSION" && -f "$d/config.php" && -f "$d/bpq-nav-loader.js" ]] && CANDS+=("$d"); done
        (( ${#CANDS[@]} == 1 )) || die "found ${#CANDS[@]} dashboards (${CANDS[*]:-none}); choose one with --web-root DIR"
        WEB_ROOT=${CANDS[0]}
    fi
fi
CFG="$WEB_ROOT/config.php"
[[ -f "$CFG" ]] || die "$CFG not found"
[[ -f "$WEB_ROOT/scripts/station-watch.php" ]] || die "station-watch.php is missing: apply patch 1.6.1-p21 or later first"
command -v php >/dev/null || die "php is not installed"
WEB_USER=$(stat -c %U "$CFG"); WEB_GROUP=$(stat -c %G "$CFG")

cfg_get() { php -r '$c = require $argv[1]; $n = $c["notify"] ?? []; echo is_array($n) ? json_encode($n) : "{}";' "$CFG" 2>/dev/null; }

if [[ "$MODE" == "show" ]]; then
    T=$(cfg_get | php -r '$n = json_decode(stream_get_contents(STDIN), true); echo $n["ntfy_topic"] ?? "";')
    S=$(cfg_get | php -r '$n = json_decode(stream_get_contents(STDIN), true); echo rtrim($n["ntfy_server"] ?? "https://ntfy.sh", "/");')
    [[ -n "$T" ]] || die "no ntfy topic in config.php"
    echo "Topic:  $T"; echo "Server: $S"; echo "Link:   $S/$T"
    exit 0
fi

CALL=$(php -r '$c = require $argv[1]; echo strtoupper(preg_replace("/[^A-Za-z0-9]/", "", (string)($c["station"]["callsign"] ?? "")));' "$CFG" 2>/dev/null)
[[ -z "$CALL" || "$CALL" == "YOURCALL" ]] && CALL="STATION"
if [[ "$MODE" == "on" ]]; then
    [[ -n "$TOPIC" ]] || TOPIC="BPQ-Dashboard-$CALL-$(tr -dc 'a-z0-9' </dev/urandom | head -c 10)"
    [[ "$TOPIC" =~ ^[A-Za-z0-9_-]{1,64}$ ]] || die "the topic may hold only letters, digits, - and _ (up to 64)"
    [[ ${#TOPIC} -ge 16 ]] || echo "${YLW}! '$TOPIC' is short: on a public ntfy server anyone who guesses it can read your alerts${NC}"
    [[ -z "$SERVER" || "$SERVER" =~ ^https?://[A-Za-z0-9.-]+(:[0-9]+)?(/[A-Za-z0-9._/-]*)?$ ]] || die "--server must be a web address like https://ntfy.example.org"
fi

BK="/root/config.php.bak-$(date +%Y%m%d-%H%M%S)"
cp -p "$CFG" "$BK" || die "could not back up config.php"
ok "Backup: $BK (holds passwords: delete it in a few days)"

if [[ "$MODE" == "off" ]]; then
    LINE="'notify'        => ['enabled' => false],"
else
    SRV=""; [[ -n "$SERVER" ]] && SRV=", 'ntfy_server' => '${SERVER%/}'"
    LINE="'notify'        => ['enabled' => true, 'ntfy_topic' => '$TOPIC'$SRV],"
fi

# Replace a one-line 'notify' => [...], entry; a multi-line one (from config.php.example)
# is left in place and overridden by a new line just before the closing ];
# (PHP keeps the last value of a repeated key).
if grep -qE "^[[:space:]]*'notify'[[:space:]]*=>.*\],[[:space:]]*(//.*)?$" "$CFG"; then
    sed -i -E "s#^([[:space:]]*)'notify'[[:space:]]*=>.*\],[[:space:]]*(//.*)?\$#\1$LINE#" "$CFG"
else
    L=$(grep -nE '^[[:space:]]*\];[[:space:]]*$' "$CFG" | tail -1 | cut -d: -f1)
    [[ -n "$L" ]] || { cp -p "$BK" "$CFG"; die "can't find the end of config.php's settings; nothing changed"; }
    sed -i "${L}i\\    $LINE" "$CFG"
fi

CHECK=$(php -l "$CFG" >/dev/null 2>&1 && php -r '
    $c = require $argv[1]; $n = $c["notify"] ?? null;
    if (!is_array($n)) exit(1);
    if ($argv[2] === "off") exit(empty($n["enabled"]) ? 0 : 1);
    exit(!empty($n["enabled"]) && ($n["ntfy_topic"] ?? "") === $argv[3] ? 0 : 1);' "$CFG" "$MODE" "$TOPIC" && echo good)
if [[ "$CHECK" != "good" ]]; then
    cp -p "$BK" "$CFG"
    die "config.php didn't read back as expected, so it was put back as it was. Nothing changed."
fi

if [[ "$MODE" == "off" ]]; then
    ok "Phone alerts switched off (config.php 'notify'). The timer keeps running and does nothing."
    exit 0
fi
ok "config.php: phone alerts on"

# the timer (installed by p21 / install.sh / update.sh; install it here if missing)
if [[ ! -f /etc/systemd/system/station-watch.timer ]]; then
    for u in station-watch.service station-watch.timer; do
        sed "s|/var/www/bpq-dashboard|$WEB_ROOT|g; s|^User=www-data$|User=$WEB_USER|; s|^Group=www-data$|Group=$WEB_GROUP|" "$WEB_ROOT/$u" > "/etc/systemd/system/$u"
    done
    systemctl daemon-reload
fi
systemctl enable --now station-watch.timer >/dev/null 2>&1 && ok "station-watch.timer: $(systemctl is-active station-watch.timer) (checks every 2 minutes)" \
    || echo "${YLW}! could not start station-watch.timer: sudo systemctl enable --now station-watch.timer${NC}"

SRVURL=${SERVER%/}; [[ -n "$SRVURL" ]] || SRVURL="https://ntfy.sh"
echo
echo "Sending a test message..."
sudo -u "$WEB_USER" php "$WEB_ROOT/scripts/station-watch.php" --test || echo "${YLW}! the test wasn't sent: check the internet connection, then: sudo -u $WEB_USER php $WEB_ROOT/scripts/station-watch.php --test${NC}"

cat <<EOF

${BOLD}Now on your phone:${NC}
  1. Install the free ${BOLD}ntfy${NC} app (App Store or Google Play).
  2. Tap ${BOLD}+${NC} and subscribe to this topic, exactly as written (capital letters count):

        ${BOLD}$TOPIC${NC}
$( [[ "$SRVURL" != "https://ntfy.sh" ]] && echo "     Turn on \"Use another server\" and enter: $SRVURL" )
     Or open this link on the phone and choose to subscribe in the app:
        $SRVURL/$TOPIC

  3. The test message just sent appears in the app. Later ones arrive as
     notifications (allow notifications for ntfy if the phone asks).

Keep the topic name private: on a public ntfy server it works like a password.
Another test any time: Maintenance > Phone alerts > Send a test message.
See the topic again: sudo bash $0 --show
EOF
