#!/bin/bash
# ═══════════════════════════════════════════════════════════════════════
#  BPQ Dashboard — apply a patch (a few corrected files between releases)
#
#  A patch folder holds:
#     PATCH            NAME=..., FOR=<version it applies to>, ABOUT=..., AFTER=...
#     files/...        the corrected files, at their place in the dashboard folder
#                      (JavaScript as NAME.js.txt and Windows batch files as NAME.bat.txt,
#                       so mail services accept the zip)
#     MD5SUMS          md5 of every file under files/
#     apply-patch.sh   this script
#
#  sudo bash apply-patch.sh [--web-root DIR] [--force]     apply it
#  sudo bash apply-patch.sh --undo BACKUP_DIR               put the old files back
#
#  It backs up every file it replaces, keeps owners and permissions, and
#  updates the installed MANIFEST.md5 for those files, so the next
#  update.sh treats them as the dashboard's own files (not local edits).
#  The next release carries the same corrections, so nothing else is needed.
# ═══════════════════════════════════════════════════════════════════════
set -u
HERE=$(cd "$(dirname "$0")" && pwd)
die()  { echo "FATAL: $*" >&2; exit 1; }
say()  { echo "  $*"; }

WEB_ROOT=""; FORCE=n; UNDO=""
while (( $# )); do
    case "$1" in
        --web-root) shift; WEB_ROOT="${1:-}" ;;
        --force) FORCE=y ;;
        --undo) shift; UNDO="${1:-}" ;;
        -h|--help) sed -n 2,18p "$0"; exit 0 ;;
        *) die "unknown option $1" ;;
    esac; shift
done
[[ $EUID -eq 0 ]] || die "run with sudo"

if [[ -n "$UNDO" ]]; then
    [[ -f "$UNDO/restore.sh" ]] || die "$UNDO/restore.sh not found"
    bash "$UNDO/restore.sh"; exit $?
fi

[[ -f "$HERE/PATCH" && -d "$HERE/files" && -f "$HERE/MD5SUMS" ]] || die "run this from an unzipped patch folder"
NAME=""; FOR=""; ABOUT=""; AFTER=""
# shellcheck disable=SC1091
source "$HERE/PATCH"
( cd "$HERE/files" && md5sum --quiet -c ../MD5SUMS >/dev/null 2>&1 ) || die "the patch files don't match MD5SUMS (incomplete download?). Unzip it again."

if [[ -z "$WEB_ROOT" ]]; then
    CANDS=()
    for d in /var/www/*/; do d=${d%/}
        case "${d##*/}" in *.backup-*|*.bak|*.bak-*|*.old|*.orig) continue ;; esac   # update.sh's backups
        [[ -f "$d/VERSION" && -f "$d/bpq-nav-loader.js" ]] && CANDS+=("$d"); done
    (( ${#CANDS[@]} == 1 )) || die "found ${#CANDS[@]} dashboards (${CANDS[*]:-none}); choose one with --web-root DIR"
    WEB_ROOT=${CANDS[0]}
fi
WEB_ROOT=${WEB_ROOT%/}
[[ -f "$WEB_ROOT/VERSION" ]] || die "$WEB_ROOT is not a BPQ Dashboard folder"
VER=$(tr -d ' \n' < "$WEB_ROOT/VERSION")
if [[ "$VER" != "$FOR" && $FORCE != y ]]; then
    die "this patch is for $FOR; $WEB_ROOT has $VER. (Newer releases already contain it. --force to apply anyway.)"
fi
if grep -qs "^$NAME " /etc/bpq-dashboard/patches.log && [[ $FORCE != y ]]; then
    die "$NAME is already applied here (see /etc/bpq-dashboard/patches.log). --force to apply it again."
fi
WEB_USER=$(stat -c %U "$WEB_ROOT/config.php"); WEB_GROUP=$(stat -c %G "$WEB_ROOT/config.php")

echo "BPQ Dashboard patch $NAME  →  $WEB_ROOT ($VER)"
say "$ABOUT"

TS=$(date -u +%Y%m%d-%H%M%S)
BK=/var/backups/bpq-dashboard/patch-$NAME-$TS
mkdir -p "$BK/files"
cp -p "$WEB_ROOT/MANIFEST.md5" "$BK/MANIFEST.md5" 2>/dev/null || true
{
    echo "#!/bin/bash"
    echo "# puts back what patch $NAME replaced in $WEB_ROOT"
    echo "set -u"
} > "$BK/restore.sh"

mapfile -t FILES < <(cd "$HERE/files" && find . -type f | sed 's#^\./##' | sort)
for src in "${FILES[@]}"; do
    # JavaScript travels as NAME.js.txt: Gmail refuses a .zip holding .js files
    f=${src%.js.txt}; [[ "$f" != "$src" ]] && f="$f.js"
    # likewise Windows batch files travel as NAME.bat.txt
    [[ "$f" == "$src" ]] && { f=${src%.bat.txt}; [[ "$f" != "$src" ]] && f="$f.bat"; }
    live="$WEB_ROOT/$f"
    if [[ -e "$live" ]]; then
        mkdir -p "$BK/files/$(dirname "$f")"; cp -p "$live" "$BK/files/$f"
        mode=$(stat -c %a "$live"); own=$(stat -c %U:%G "$live")
        echo "cp -p '$BK/files/$f' '$live'" >> "$BK/restore.sh"
    else
        mode=644; [[ "$f" == *.sh || "$f" == *.py ]] && mode=755; own="$WEB_USER:$WEB_GROUP"
        echo "rm -f '$live'" >> "$BK/restore.sh"
    fi
    mkdir -p "$(dirname "$live")"
    install -o "${own%%:*}" -g "${own##*:}" -m "$mode" "$HERE/files/$src" "$live" || die "could not write $live (backup: $BK)"
    say "updated $f"
    if [[ -f "$WEB_ROOT/MANIFEST.md5" ]]; then
        sum=$(md5sum < "$live" | cut -d' ' -f1)
        if grep -q "  $f\$" "$WEB_ROOT/MANIFEST.md5"; then
            sed -i "s#^[0-9a-f]\{32\}  $f\$#$sum  $f#" "$WEB_ROOT/MANIFEST.md5"
        else
            echo "$sum  $f" >> "$WEB_ROOT/MANIFEST.md5"
        fi
    fi
done
# The VarAC Gateway Windows package is not shipped inside patches (mail filters
# refuse a zip inside a zip holding .bat files); build it here from the files.
GW="$WEB_ROOT/tools/varac-gateway"
if [[ -d "$GW/gateway" && ! -f "$HERE/files/tools/varac-gateway/BPQ_VarAC-Gateway-windows.zip" ]] \
   && ls "$HERE/files/tools/varac-gateway/gateway" >/dev/null 2>&1; then
    [[ -f "$GW/BPQ_VarAC-Gateway-windows.zip" ]] || echo "rm -f '$GW/BPQ_VarAC-Gateway-windows.zip'" >> "$BK/restore.sh"
    if python3 - "$GW" <<'PYZIP'
import os, sys, zipfile
gw = sys.argv[1]; src = os.path.join(gw, "gateway"); out = os.path.join(gw, "BPQ_VarAC-Gateway-windows.zip")
names = ["setup-gateway.bat", "start-gateway.bat", "bpqvmail.py", "README.md", "gwconfig.ini",
         "setup_gui.py", "CHANGES-1.0.4.md", "LICENSE.md"]
with zipfile.ZipFile(out + ".tmp", "w", zipfile.ZIP_DEFLATED) as z:
    z.writestr("BPQ_VarAC-Gateway/", "")
    for n in names:
        p = os.path.join(src, n)
        if os.path.isfile(p):
            z.write(p, "BPQ_VarAC-Gateway/" + n)
os.replace(out + ".tmp", out)
PYZIP
    then
        chown "$WEB_USER:$WEB_GROUP" "$GW/BPQ_VarAC-Gateway-windows.zip"; chmod 644 "$GW/BPQ_VarAC-Gateway-windows.zip"
        say "built tools/varac-gateway/BPQ_VarAC-Gateway-windows.zip"
    else
        echo "  (could not build the VarAC Gateway Windows package; the rest of the patch is in place)"
    fi
fi

{
    echo "[ -f '$BK/MANIFEST.md5' ] && cp -p '$BK/MANIFEST.md5' '$WEB_ROOT/MANIFEST.md5'"
    echo "sed -i '/^$NAME /d' /etc/bpq-dashboard/patches.log 2>/dev/null"
    echo "echo 'Patch $NAME removed; the files are back as they were.'"
} >> "$BK/restore.sh"
chmod 700 "$BK/restore.sh"

mkdir -p /etc/bpq-dashboard
echo "$NAME $(date -u '+%Y-%m-%d %H:%M')Z for $FOR — $ABOUT" >> /etc/bpq-dashboard/patches.log

if [[ -n "$AFTER" ]]; then
    say "finishing: ${AFTER//\$WEB_ROOT/$WEB_ROOT}"
    WEB_ROOT="$WEB_ROOT" WEB_USER="$WEB_USER" bash -c "$AFTER" || echo "  (that step reported a problem; the files are in place — see above)"
fi

echo
echo "Done. Press Ctrl+Shift+R on the dashboard pages so the browser loads the corrected files."
echo "To undo:  sudo bash $HERE/apply-patch.sh --undo $BK"
