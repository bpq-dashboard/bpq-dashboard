#!/bin/bash
# ═══════════════════════════════════════════════════════════════════════
#  BPQ Dashboard — support report
#
#  sudo bash support-report.sh [--web-root DIR]
#
#  Collects what's needed to help with a problem into ONE text file you
#  can attach to an email: versions, patches, the system check, the
#  failing and warning lines of Install Check / Health Check, the state of
#  the dashboard's services and their recent log lines, the web server's
#  recent errors, and LinBPQ's port summary.
#
#  It changes nothing. Passwords, passcodes, keys and tokens are masked,
#  and config.php itself is NOT included. Read the file before sending it.
#  Works on any 1.5.x / 1.6.x install.
# ═══════════════════════════════════════════════════════════════════════
set -u
WEB_ROOT=""
while (( $# )); do
    case "$1" in
        --web-root) shift; WEB_ROOT="${1:-}" ;;
        -h|--help) sed -n 2,16p "$0"; exit 0 ;;
    esac; shift
done
[[ $EUID -eq 0 ]] || { echo "Run with sudo: sudo bash $0"; exit 1; }

if [[ -z "$WEB_ROOT" ]]; then
    for d in /var/www/*/; do d=${d%/}
        case "${d##*/}" in *.backup-*|*.bak|*.bak-*|*.old|*.orig) continue ;; esac
        [[ -f "$d/VERSION" && -f "$d/config.php" ]] && WEB_ROOT=$d && break; done
fi
[[ -n "$WEB_ROOT" && -f "$WEB_ROOT/config.php" ]] || { echo "Dashboard folder not found; use --web-root DIR"; exit 1; }

OUT=/tmp/bpq-support-$(hostname -s)-$(date -u +%Y%m%d-%H%M).txt
LINES=${SUPPORT_LINES:-60}

# Mask anything that looks like a secret, in every line written to the report.
mask() {
    sed -E \
      -e 's/((pass(word|code)?|pwd|secret|token|api[_-]?key|carto_key|key|auth)[^=:>]{0,20}[=:>]+[[:space:]]*["'"'"']?)[^"'"'"'[:space:],;]+/\1****/Ig' \
      -e 's/^([[:space:]]*(USER|PASSWORD|CMSPASS|BBSPASS)[[:space:]]*=).*/\1****/I' \
      -e 's/(pass )[^ ]+( vers)/\1****\2/I' \
      -e 's#(https?://)[^/@[:space:]]+:[^/@[:space:]]+@#\1****:****@#g'
}
sec() { printf '\n\n===== %s =====\n' "$1"; }

{
echo "BPQ Dashboard support report — $(date -u '+%Y-%m-%d %H:%MZ')"
echo "Host: $(hostname)   Dashboard: $WEB_ROOT"

sec "Versions"
echo "Dashboard: $(cat "$WEB_ROOT/VERSION" 2>/dev/null)"
echo "OS: $(. /etc/os-release 2>/dev/null; echo "${PRETTY_NAME:-unknown}")  ($(uname -m), kernel $(uname -r))"
for c in php python3 nginx apache2 mariadb mysql dovecot; do
    command -v "$c" >/dev/null 2>&1 || continue
    case $c in
        php) v=$(php -r 'echo PHP_VERSION;' 2>/dev/null) ;;
        nginx) v=$(nginx -v 2>&1) ;;
        apache2) v=$(apache2 -v 2>/dev/null | head -1) ;;
        dovecot) v=$(dovecot --version 2>/dev/null) ;;
        *) v=$($c --version 2>&1 | head -1) ;;
    esac
    echo "$c: $v"
done
LB=$(pgrep -a linbpq 2>/dev/null | head -1); echo "LinBPQ process: ${LB:-not running}"

sec "Patches applied"
cat /etc/bpq-dashboard/patches.log 2>/dev/null || echo "(none)"

sec "System check"
if [[ -f "$WEB_ROOT/tools/system-check.sh" ]]; then
    bash "$WEB_ROOT/tools/system-check.sh" 2>&1 | sed 's/\x1b\[[0-9;]*m//g' | tail -40
else
    echo "(not in this version)"
fi

sec "Disk and memory"
df -h / "$WEB_ROOT" /var 2>/dev/null | awk '!seen[$0]++'
free -m 2>/dev/null

# v1.6.1-p28: a damaged file system (KE4QCM's SD card: "Structure needs
# cleaning") shows first as odd errors in the services; say it plainly
sec "File system errors (last 7 days)"
FSE=$( { journalctl -k --since "7 days ago" --no-pager 2>/dev/null; journalctl --since "7 days ago" --no-pager 2>/dev/null | grep -i "Structure needs cleaning"; } \
      | grep -iE "EXT4-fs (error|warning)|Structure needs cleaning|Buffer I/O error|blk_update_request: I/O error|mmcblk[0-9].*(error|timeout)|Remounting filesystem read-only" | tail -n 20)
if [[ -n "$FSE" ]]; then
    echo "!! File system errors found: the disk or SD card may be damaged or failing."
    echo "!! Back up, then have the computer check and repair it on the next start (fsck), and consider replacing an SD card."
    echo "$FSE"
else
    echo "(none found)"
fi
mount | awk '$3 == "/" && $6 ~ /(^|[(,])ro([,)]|$)/ {print "!! / is mounted READ-ONLY: the system found a file system error"}'

for page in install-check.php health-check.php; do
    sec "$page — problems only"
    if [[ -f "$WEB_ROOT/$page" ]]; then
        ( cd "$WEB_ROOT" && sudo -u "$(stat -c %U "$WEB_ROOT/config.php")" php -d display_errors=0 -r '
            $_SERVER["REQUEST_METHOD"]="GET"; $_SERVER["REMOTE_ADDR"]="127.0.0.1"; $_SERVER["HTTP_HOST"]="localhost";
            ob_start(); include "'"$page"'"; $h=ob_get_clean();
            $h=preg_replace("~<(script|style)[^>]*>.*?</\\1>~si","",$h);
            $h=preg_replace("~<(br|/div|/tr|/li|/p|/h[1-6])[^>]*>~i","\n",$h);
            $t=html_entity_decode(strip_tags($h)); $out=[];
            foreach (preg_split("/\n+/",$t) as $l) { $l=trim(preg_replace("/\s+/"," ",$l)); if ($l!=="") $out[]=$l; }
            for ($i=0;$i<count($out);$i++) if (preg_match("/\b(FAIL|FAILED|WARN|WARNING)\b|[✗⚠]/u",$out[$i]))
                echo ($out[$i-2]??"")." | ".($out[$i-1]??"")." | ".$out[$i],"\n";
        ' 2>/dev/null | awk '!seen[$0]++' | head -80 ) || echo "(could not run $page from the command line)"
    else
        echo "(not in this version)"
    fi
done

sec "Dashboard services"
for u in bpq-aprs bpq-telnet bpq-vara bpq-chat bpq-modem-relay bbs-mail-sync message-bodies nws-auto-post \
         rig-history-poller vara-logger vara-remote vara-validator bpq-backup bulletin-retention linbpq bpq; do
    systemctl list-unit-files "$u.service" "$u.socket" 2>/dev/null | grep -q "^$u\." || continue
    printf '%-20s enabled=%-9s active=%s\n' "$u" "$(systemctl is-enabled $u 2>/dev/null)" "$(systemctl is-active $u 2>/dev/null)"
done
echo; echo "Failed units:"; systemctl --failed --no-legend 2>/dev/null || true

sec "Recent service log lines (warnings and errors, last 2 days)"
for u in bpq-aprs bpq-telnet bpq-vara bpq-chat bbs-mail-sync message-bodies nws-auto-post vara-logger linbpq bpq; do
    systemctl list-unit-files "$u.service" 2>/dev/null | grep -q "^$u\." || continue
    l=$(journalctl -u "$u" --since "-2 days" --no-pager -o short-iso 2>/dev/null | grep -iE "warn|error|fail|traceback|exception" | tail -15)
    [[ -n "$l" ]] && { echo "--- $u"; echo "$l"; }
done

sec "Dashboard logs (/var/log/bpq-dashboard, last lines)"
for f in /var/log/bpq-dashboard/*.log; do
    [[ -f "$f" ]] || continue
    echo "--- $(basename "$f")  ($(stat -c '%y' "$f" | cut -d. -f1))"
    tail -n 15 "$f"
done

sec "Web server errors (last $LINES)"
for f in /var/log/nginx/error.log /var/log/apache2/error.log; do
    [[ -f "$f" ]] && { echo "--- $f"; tail -n "$LINES" "$f"; }
done
for f in /var/log/php*-fpm.log; do [[ -f "$f" ]] && { echo "--- $f"; tail -n 20 "$f"; }; done

sec "Cron jobs for the dashboard"
grep -rh "bpq\|$WEB_ROOT" /etc/cron.d/ 2>/dev/null | grep -v '^#' | head -30
crontab -l -u "$(stat -c %U "$WEB_ROOT/config.php")" 2>/dev/null | grep -v '^#' | head -30

sec "LinBPQ ports (bpq32.cfg summary, no passwords)"
CFG=$(php -r '$c=@include "'"$WEB_ROOT"'/config.php"; echo $c["bbs"]["cfg_path"] ?? $c["bpq"]["cfg"] ?? "";' 2>/dev/null)
[[ -f "$CFG" ]] || CFG=$(ls /home/*/linbpq/bpq32.cfg /opt/linbpq/bpq32.cfg 2>/dev/null | head -1)
if [[ -f "$CFG" ]]; then
    echo "File: $CFG"
    grep -inE "^[[:space:]]*(NODECALL|NODEALIAS|LOCATOR|PORTNUM|ID=|DRIVER|TYPE=|INTERLOCK|SESSIONTIMELIMIT|RIGCONTROL|RADIO|APPLICATION|TCPPORT|HTTPPORT|FBBPORT|CMS=|LINMAIL|LINCHAT|LOGALLCONNECTS)" "$CFG" | head -80
else
    echo "(bpq32.cfg not found)"
fi

sec "Listening ports"
ss -ltnup 2>/dev/null | awk 'NR==1 || /linbpq|nginx|apache|php|python|mariadb|mysql|dovecot/' | head -40
} 2>&1 | mask > "$OUT"

chmod 600 "$OUT"
echo
echo "Support report written to: $OUT  ($(wc -l < "$OUT") lines)"
echo "Please read it before sending: secrets are masked, but it's your station."
echo "To copy it to your home folder for emailing:"
echo "  sudo cp $OUT ~$(logname 2>/dev/null || echo "${SUDO_USER:-root}")/ && sudo chown $(logname 2>/dev/null || echo "${SUDO_USER:-root}") ~$(logname 2>/dev/null || echo "${SUDO_USER:-root}")/$(basename "$OUT")"
