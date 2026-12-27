#!/usr/bin/env bash
# ensure-log-parsers.sh — v1.6.1-p28
#
# Make sure the log parsers are scheduled. install.sh writes
# /etc/cron.d/bpq-dashboard (every 5 minutes: parse-vara-log, parse-traffic-
# report, parse-system-logs), but a station installed by hand, or from a
# release before that file existed, can have none, and then the RF
# Connections, Traffic and System Logs pages never update (KE4QCM, 2026-12-06).
# update.sh and patches run this; it only adds the file when it is missing and
# the dashboard has a database, and never changes an existing one.
#
#   sudo bash tools/ensure-log-parsers.sh --web-root /var/www/bpq-dashboard [--web-user www-data]
set -u
WEB_ROOT=""; WEB_USER=""
while [[ $# -gt 0 ]]; do
    case "$1" in
        --web-root) shift; WEB_ROOT="${1:-}" ;;
        --web-user) shift; WEB_USER="${1:-}" ;;
    esac
    shift
done
[[ -z "$WEB_ROOT" ]] && WEB_ROOT=$(cd "$(dirname "$0")/.." && pwd)
WEB_ROOT="${WEB_ROOT%/}"
CRON=/etc/cron.d/bpq-dashboard
[[ $EUID -eq 0 ]] || { echo "  log parsers: run as root to check the schedule"; exit 0; }
[[ -f "$WEB_ROOT/config.php" ]] || { echo "  log parsers: no config.php in $WEB_ROOT"; exit 0; }
[[ -z "$WEB_USER" ]] && WEB_USER=$(stat -c %G "$WEB_ROOT/config.php" 2>/dev/null)
{ [[ "$WEB_USER" == root ]] || ! id "$WEB_USER" >/dev/null 2>&1; } && WEB_USER=www-data      # never run the parsers as root

cfg() { php -r '$c = @include $argv[1]; $v = is_array($c) ? ($c[$argv[2]][$argv[3]] ?? "") : ""; echo is_scalar($v) ? $v : "";' -- "$WEB_ROOT/config.php" "$1" "$2" 2>/dev/null; }

if [[ -f "$CRON" ]]; then
    if grep -q "parse-system-logs.py" "$CRON" && grep -q "$WEB_ROOT/scripts/" "$CRON"; then
        echo "  log parsers: scheduled ($CRON)"
    else
        echo "  log parsers: $CRON exists but doesn't run this dashboard's parsers from $WEB_ROOT/scripts: check it (left unchanged)"
    fi
    exit 0
fi
DBN=$(cd "$WEB_ROOT/scripts" 2>/dev/null && python3 -c "import bpq_db_config as b; print(b.load_db_config({}).get('database', ''))" 2>/dev/null)
if [[ -z "$DBN" ]]; then
    echo "  log parsers: no database set up, so nothing to schedule"
    exit 0
fi
CALL=$(cfg station callsign | tr '[:lower:]' '[:upper:]' | sed 's/-[0-9]*$//')
[[ -z "$CALL" || "$CALL" == YOURCALL ]] && CALL=$(cfg aprs callsign | tr '[:lower:]' '[:upper:]' | sed 's/-[0-9]*$//')
if [[ -z "$CALL" || "$CALL" == YOURCALL ]]; then
    echo "  log parsers: NOT scheduled, and no station callsign in config.php to schedule them with."
    echo "    Set 'station' => ['callsign' => ...] in config.php, then: sudo bash $WEB_ROOT/tools/ensure-log-parsers.sh"
    exit 0
fi
mkdir -p /var/log/bpq-dashboard && chown "$WEB_USER:$WEB_USER" /var/log/bpq-dashboard 2>/dev/null
cat > "$CRON" <<CRONTAB
# BPQ Dashboard log parsers — added by tools/ensure-log-parsers.sh on $(date +%F) (none were scheduled)
*/5 * * * * $WEB_USER /usr/bin/python3 $WEB_ROOT/scripts/parse-vara-log.py --bbs-log-dir $WEB_ROOT/logs --my-callsign $CALL >> /var/log/bpq-dashboard/parse-vara-log.log 2>&1
*/5 * * * * $WEB_USER /usr/bin/python3 $WEB_ROOT/scripts/parse-traffic-report.py --days 8 >> /var/log/bpq-dashboard/parse-traffic-report.log 2>&1
*/5 * * * * $WEB_USER /usr/bin/python3 $WEB_ROOT/scripts/parse-system-logs.py >> /var/log/bpq-dashboard/parse-system-logs.log 2>&1
CRONTAB
chmod 644 "$CRON"
echo "  log parsers: were not scheduled; added $CRON (every 5 minutes, as $WEB_USER, callsign $CALL)"
if ! systemctl is-active -q cron 2>/dev/null && ! systemctl is-active -q crond 2>/dev/null; then
    echo "  log parsers: the cron service isn't running, so the schedule won't run: sudo systemctl enable --now cron"
fi
exit 0
