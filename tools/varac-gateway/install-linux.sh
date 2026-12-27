#!/bin/bash
# Installs N3MEL's BPQ <-> VarAC VMail Gateway as a service on this Linux computer
# (bpq-dashboard optional add-on, patch 1.6.1-p35). Use this when VarAC's
# database is reachable from here (VarAC on this computer under Wine, or its
# folder shared from a Windows PC and mounted here). When the gateway runs on
# the Windows PC next to VarAC instead, don't run this: take the Windows
# package from Admin -> VarAC Gateway.
#   sudo bash install-linux.sh
# Re-running updates the program and keeps gwconfig.ini, the log and the
# seen/count files.
set -euo pipefail
HERE="$(cd "$(dirname "$0")" && pwd)"
DEST=/opt/varac-gateway
die() { echo "ERROR: $*" >&2; exit 1; }
[[ $EUID -eq 0 ]] || die "run with sudo"
command -v python3 >/dev/null || die "python3 is needed"
[[ -f "$HERE/gateway/bpqvmail.py" ]] || die "gateway/bpqvmail.py not found next to this script"

id varacgw >/dev/null 2>&1 || useradd --system --home-dir "$DEST" --shell /usr/sbin/nologin varacgw
getent group www-data >/dev/null || groupadd --system www-data
install -d -o varacgw -g www-data -m 0750 "$DEST"
for f in bpqvmail.py setup_gui.py README.md LICENSE.md CHANGES-1.0.4.md; do
  install -o root -g root -m 0644 "$HERE/gateway/$f" "$DEST/$f"
done
if [[ ! -f "$DEST/gwconfig.ini" ]]; then
  install -o varacgw -g varacgw -m 0600 "$HERE/gateway/gwconfig.ini" "$DEST/gwconfig.ini"
  NEW=1
else
  chown varacgw:varacgw "$DEST/gwconfig.ini"; chmod 600 "$DEST/gwconfig.ini"; NEW=0
fi
install -m 0644 "$HERE/varac-gateway.service" /etc/systemd/system/varac-gateway.service
systemctl daemon-reload
echo "Installed to $DEST (service varac-gateway, user varacgw)."
if [[ $NEW == 1 ]] || grep -q '^callsign *= *N0CALL' "$DEST/gwconfig.ini"; then
  cat <<MSG

Next:
  1. Edit the settings (callsign, VarAC.db path, BBS Telnet and POP3 logins):
       sudo nano $DEST/gwconfig.ini
     The varacgw user must be able to read and write VarAC.db (check the
     mount's uid/gid or file mode).
  2. Start it and keep it running after a reboot:
       sudo systemctl enable --now varac-gateway
  3. Watch it on Admin -> VarAC Gateway, or: journalctl -u varac-gateway -f
MSG
else
  systemctl try-restart varac-gateway && echo "Restarted varac-gateway with the new program." || true
fi
