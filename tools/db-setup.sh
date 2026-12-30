#!/bin/bash
# ============================================================================
#  tools/db-setup.sh — BPQ Dashboard: set up or repair the dashboard's database
#  (v1.6.1-p75, 2026-12-27, asked by K1AJD for painless installs)
#
#  The database step of install.sh on its own, for a station where it was
#  skipped or broke later:
#    - the installer could not log in to MariaDB / MySQL as root (a server first
#      set up for something else, with a root password);
#    - the dashboard's database user went missing (ALTER USER error 1396);
#    - tables are missing (Install Check says so).
#  It creates the database and user if they are not there, sets the user's
#  password to the one in config.php (or a new random one, saved to config.php
#  after a copy of it is kept in /etc/bpq-dashboard), loads every table file in
#  sql/migrations.list (all safe to run again) and checks the login.
#  Data already in the database is never removed.
#
#    sudo bash tools/db-setup.sh                   # finds the dashboard folder
#    sudo bash tools/db-setup.sh --web-root /var/www/bpq-dashboard
#
#  The database root password, if one is asked for, is used for this run only:
#  it is not saved, logged or shown. Passwords are passed to mysql through its
#  environment, never on the command line.
# ============================================================================
set -u
if [[ -t 1 ]]; then RED=$'\e[31m'; GRN=$'\e[32m'; YLW=$'\e[33m'; BLD=$'\e[1m'; NC=$'\e[0m'; else RED=; GRN=; YLW=; BLD=; NC=; fi
ok()   { echo "  ${GRN}✓${NC} $*"; }
warn() { echo "  ${YLW}⚠${NC} $*"; }
err()  { echo "  ${RED}✗${NC} $*"; }
die()  { echo; echo "${RED}${BLD}$*${NC}"; exit 1; }

WEB_ROOT=""
while [[ $# -gt 0 ]]; do
    case "$1" in
        --web-root) shift; WEB_ROOT="${1:-}" ;;
        -h|--help) sed -n '2,24p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
        *) die "Unknown option: $1 (see --help)" ;;
    esac
    shift
done
[[ $EUID -eq 0 ]] || die "Run it as root: sudo bash $0"
command -v mysql >/dev/null 2>&1 || die "No database client here. Install the server first: sudo apt install mariadb-server"
command -v php >/dev/null 2>&1 || die "PHP is not installed here, so config.php can't be read."

# ── The dashboard folder (as update.sh finds it) ──
is_dash() { [[ -f "$1/bpq-nav-loader.js" && -f "$1/config.php" ]]; }
if [[ -z "$WEB_ROOT" ]]; then
    CANDS=()
    is_dash /var/www/bpq-dashboard && CANDS+=(/var/www/bpq-dashboard)
    for d in $(grep -rhoE '^[[:space:]]*(root|DocumentRoot)[[:space:]]+[^;[:space:]]+' \
                 /etc/nginx/sites-enabled /etc/nginx/conf.d /etc/apache2/sites-enabled 2>/dev/null \
               | awk '{print $2}' | tr -d '"' | sed 's|/$||' | sort -u); do
        is_dash "$d" && [[ " ${CANDS[*]:-} " != *" $d "* ]] && CANDS+=("$d")
    done
    (( ${#CANDS[@]} == 1 )) || die "Found ${#CANDS[@]} dashboard folders (${CANDS[*]:-none}); say which: --web-root DIR"
    WEB_ROOT="${CANDS[0]}"
fi
WEB_ROOT="${WEB_ROOT%/}"
is_dash "$WEB_ROOT" || die "$WEB_ROOT doesn't look like a dashboard folder (no config.php / bpq-nav-loader.js)."
CFG="$WEB_ROOT/config.php"
echo "${BLD}BPQ Dashboard database setup${NC} — $WEB_ROOT"

# ── What config.php says ──
read_db() { php -r '$c = @include $argv[1]; $d = is_array($c) ? (array)($c["db"] ?? []) : [];
    echo ($d["host"] ?? "localhost"), "\n", ($d["name"] ?? "bpqdash"), "\n", ($d["user"] ?? "bpqdash"), "\n", ($d["pass"] ?? ""), "\n";' "$CFG"; }
mapfile -t DBC < <(read_db)
DB_HOST="${DBC[0]:-localhost}"; DB_NAME="${DBC[1]:-bpqdash}"; DB_USER="${DBC[2]:-bpqdash}"; DB_PASS="${DBC[3]:-}"
case "$DB_HOST" in localhost|127.0.0.1|::1) ;; *) die "config.php's database is on another computer ($DB_HOST). Set it up there by hand (User Manual §4, Part B, step 2)." ;; esac
[[ "$DB_NAME" =~ ^[A-Za-z0-9_]+$ && "$DB_USER" =~ ^[A-Za-z0-9_]+$ ]] || die "Unusual database or user name in config.php ($DB_NAME / $DB_USER); set it up by hand."
ok "config.php: database '$DB_NAME', user '$DB_USER'"

NEW_PASS=n
if [[ -z "$DB_PASS" || "$DB_PASS" == "CHANGE_THIS_DB_PASSWORD" || "$DB_PASS" == *"'"* || "$DB_PASS" == *\\* ]]; then
    DB_PASS=$(head -c 16 /dev/urandom | base64 | tr -d '+/=' | head -c 20)
    NEW_PASS=y
    ok "A new random password will be set for '$DB_USER' and saved to config.php"
else
    ok "Keeping the password already in config.php for '$DB_USER'"
fi

# ── The server running ──
SVC=""
for s in mariadb mysql mysqld; do systemctl list-unit-files "$s.service" 2>/dev/null | grep -q "^$s.service" && { SVC="$s"; break; }; done
[[ -n "$SVC" ]] || die "Only the database client is installed, not the server: sudo apt install mariadb-server, then run this again."
if ! systemctl is-active --quiet "$SVC"; then
    systemctl enable --now "$SVC" >/dev/null 2>&1 && systemctl is-active --quiet "$SVC" && ok "Started $SVC" \
        || die "$SVC would not start: sudo systemctl status $SVC"
fi

# ── Database, user, password, rights ──
SQLCMD=(mysql)
setup_sql() {
    "${SQLCMD[@]}" "$@" 2>/dev/null <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4;
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
ALTER USER '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON \`$DB_NAME\`.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
SQL
}
DONE=n
if setup_sql --protocol=socket -u root; then
    DONE=y
# 1.6.2-p7 (KE4QCM): root has a password, but MariaDB 10.4+ also lets its own
# system user 'mysql' in through the socket without one (Debian, Raspberry Pi OS)
elif id mysql >/dev/null 2>&1 && SQLCMD=(runuser -u mysql -- mysql) && setup_sql --protocol=socket; then
    DONE=y; ok "Logged in as the database's own system user (mysql); no root password needed"
else
    SQLCMD=(mysql)
    warn "The database didn't let this script in as root without a password."
    echo "      It was probably set up earlier with a root password. Type it to continue;"
    echo "      it is used for this run only and not saved. (Enter alone = stop.)"
    for t in 1 2 3; do
        read -r -s -p "  Database root password (attempt $t of 3): " ROOTPW; echo
        [[ -z "$ROOTPW" ]] && break
        if MYSQL_PWD="$ROOTPW" setup_sql -u root; then DONE=y; break; fi
        err "That password didn't work."
    done
    unset ROOTPW
fi
[[ "$DONE" == y ]] || die "Nothing was changed. Run this again with the database's root password to hand."
ok "Database '$DB_NAME' and user '$DB_USER' ready (password set)"

# ── Save a new password in config.php (copy kept first) ──
if [[ "$NEW_PASS" == y ]]; then
    install -d -m 700 /etc/bpq-dashboard
    KEEP="/etc/bpq-dashboard/config.php.before-db-setup-$(date +%Y%m%d-%H%M%S)"
    install -m 600 -o root -g root "$CFG" "$KEEP"
    if DB_PASS="$DB_PASS" python3 - "$CFG" <<'PYEOF'
import os, re, sys
p = sys.argv[1]; s = open(p).read(); pw = os.environ['DB_PASS']
m = re.search(r"(['\"])db\1\s*=>\s*\[", s)
if not m: sys.exit(2)
seg_end = s.find(']', m.end())
seg = s[m.end():seg_end]
if re.search(r"(['\"])pass\1\s*=>", seg):
    seg2 = re.sub(r"((['\"])pass\2\s*=>\s*)(['\"]).*?\3", lambda x: x.group(1) + "'" + pw + "'", seg, count=1)
else:
    seg2 = seg.rstrip() + "\n        'pass' => '" + pw + "',\n    "
s = s[:m.end()] + seg2 + s[seg_end:]
st = os.stat(p); open(p, 'w').write(s); os.chown(p, st.st_uid, st.st_gid); os.chmod(p, st.st_mode & 0o7777)
PYEOF
    then
        php -l "$CFG" >/dev/null 2>&1 || { install -m "$(stat -c %a "$KEEP")" "$KEEP" "$CFG"; die "config.php didn't check out after the change; the copy was put back. Set 'db' => 'pass' by hand."; }
        ok "Saved the new password in config.php (copy of the old one: $KEEP)"
    else
        die "Couldn't find the 'db' section in config.php. Put this password there by hand under 'db' => 'pass' (the database already uses it). Copy of config.php: $KEEP"
    fi
fi

# ── Tables ──
LIST="$WEB_ROOT/sql/migrations.list"
[[ -f "$LIST" ]] || die "$LIST is missing; update the dashboard first (sudo bash update.sh)."
N=0; OKN=0
while read -r f; do
    [[ -z "$f" || "$f" == \#* ]] && continue
    [[ -f "$WEB_ROOT/$f" ]] || continue
    N=$((N + 1))
    if MYSQL_PWD="$DB_PASS" mysql -u "$DB_USER" "$DB_NAME" < "$WEB_ROOT/$f" >/dev/null 2>&1; then OKN=$((OKN + 1)); else warn "$(basename "$f") didn't load cleanly"; fi
done < "$LIST"
ok "Table files loaded: $OKN of $N"

# ── Check the login the dashboard will use ──
TABLES=$(MYSQL_PWD="$DB_PASS" mysql -u "$DB_USER" -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$DB_NAME'" 2>/dev/null)
[[ -n "$TABLES" ]] || die "The dashboard's login still fails. Look at: sudo systemctl status $SVC"
ok "The dashboard can log in: $TABLES tables in '$DB_NAME'"

# The services that use the database read config.php when they start
for s in bbs-mail-sync bpq-aprs; do systemctl is-active --quiet "$s" 2>/dev/null && systemctl restart "$s" && ok "Restarted $s"; done
echo
echo "  Done. Open Install Check (http://YOUR_SERVER/install-check.php) to confirm."
