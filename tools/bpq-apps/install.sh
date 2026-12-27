#!/bin/bash
# Installs bpq-apps (PROP HUBS WX HEARD TODAY). Touches nothing of LinBPQ's:
# bpq32.cfg is edited separately. Creates a SELECT-only database login for
# HEARD and TODAY the first time (password kept in /etc/bpq-apps/db.conf, root only).
#   sudo bash bpq-apps/install.sh [--web-root /var/www/bpq-dashboard]
# The station callsign and location (rounded to about 1 km) come from config.php 'station'.
set -e
cd "$(dirname "$0")"
[[ $EUID -eq 0 ]] || { echo "run with sudo"; exit 1; }
WEB_ROOT=/var/www/bpq-dashboard
[[ "$1" == --web-root ]] && WEB_ROOT="$2"

if ! systemctl is-active -q bpq-apps; then
  for p in 63001 63002 63003 63004 63005; do
    ss -tln | grep -q ":$p " && { echo "port $p is already in use; stopping"; exit 1; }
  done
fi

install -d /usr/local/lib/bpq-apps /etc/bpq-apps
install -m 755 bpq-apps.py /usr/local/lib/bpq-apps/bpq-apps.py
install -m 644 hubs.txt /usr/local/lib/bpq-apps/hubs.txt
[[ -f /etc/bpq-apps/hubs.txt ]] && echo "kept your /etc/bpq-apps/hubs.txt" || install -m 644 hubs.txt /etc/bpq-apps/hubs.txt

# read-only database login for HEARD and TODAY
if grep -q "^user=" /etc/bpq-apps/db.conf 2>/dev/null; then
  echo "kept /etc/bpq-apps/db.conf"
else
  DBNAME=$(python3 -c "import sys; sys.path.insert(0, '$WEB_ROOT/scripts'); import bpq_db_config as b; print(b.load_db_config()['database'])" 2>/dev/null || true)
  PW=$(python3 -c "import secrets; print(secrets.token_urlsafe(24))")
  if [[ -n "$DBNAME" ]] && mysql <<SQL 2>/dev/null
CREATE USER IF NOT EXISTS 'bpqapps_ro'@'localhost' IDENTIFIED BY '$PW';
ALTER USER 'bpqapps_ro'@'localhost' IDENTIFIED BY '$PW';
GRANT SELECT ON \`$DBNAME\`.rf_connections TO 'bpqapps_ro'@'localhost';
GRANT SELECT ON \`$DBNAME\`.rf_messages TO 'bpqapps_ro'@'localhost';
SQL
  then
    ( umask 077; printf 'host=localhost\nport=3306\nuser=bpqapps_ro\npassword=%s\ndatabase=%s\n' "$PW" "$DBNAME" > /etc/bpq-apps/db.conf )
    echo "created read-only login bpqapps_ro (SELECT on rf_connections, rf_messages of $DBNAME)"
  else
    echo "NOTE: could not create the database login (database '${DBNAME:-?}'); HEARD and TODAY will say 'Not available'."
    ( umask 077; printf '# not set up yet\n' > /etc/bpq-apps/db.conf )
  fi
  unset PW
fi

# station callsign and location from config.php (location rounded to 2 decimals, about 1 km)
cfgv() { php -r '$c = @include $argv[1]; $v = is_array($c) ? ($c["station"][$argv[2]] ?? "") : ""; echo is_scalar($v) ? $v : "";' -- "$WEB_ROOT/config.php" "$1" 2>/dev/null; }
CALL=$(cfgv callsign | tr -cd 'A-Za-z0-9-' | tr a-z A-Z); CALL=${CALL%%-*}
LAT=$(cfgv lat); LON=$(cfgv lon)
LATLON=$(python3 -c "import sys
try:
    a, b = float(sys.argv[1]), float(sys.argv[2])
    print(f'{a:.2f},{b:.2f}' if (a or b) else '')
except Exception: print('')" "$LAT" "$LON")
[[ -z "$CALL" || "$CALL" == YOURCALL ]] && echo "NOTE: no station callsign in $WEB_ROOT/config.php; the commands will show NODE"
[[ -z "$LATLON" ]] && echo "NOTE: no station lat/lon in $WEB_ROOT/config.php; WX will say the location isn't set"
sed -e "s|^Environment=BPQAPPS_STATION=.*|Environment=BPQAPPS_STATION=${CALL:-NODE}|" \
    -e "s|^Environment=BPQAPPS_LATLON=.*|Environment=BPQAPPS_LATLON=${LATLON}|" bpq-apps.service > /etc/systemd/system/bpq-apps.service
chmod 644 /etc/systemd/system/bpq-apps.service
systemctl daemon-reload
systemctl enable -q bpq-apps
systemctl restart bpq-apps
sleep 2
systemctl is-active bpq-apps

ask() { python3 -c "import socket,sys,time;s=socket.create_connection(('127.0.0.1',$1));s.sendall(b'TEST\r');time.sleep(${2:-4});s.settimeout(1)
b=b''
try:
  while 1:
    d=s.recv(4096)
    if not d: break
    b+=d
except Exception: pass
sys.stdout.write(b.decode().replace(chr(13),chr(10)))"; }
echo "--- PROP";  ask 63001 6 | head -3
echo "--- WX";    ask 63003 8 | head -8
echo "--- HEARD"; ask 63004 4 | head -6
echo "--- TODAY"; ask 63005 4
ss -tln | grep -E ':6300[1-5] '
