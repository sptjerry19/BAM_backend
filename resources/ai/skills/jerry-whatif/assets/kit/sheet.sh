#!/bin/sh
# Look at the film.   sh sheet.sh a 0.5 1.2 3 …  → out/a.jpg, stills drawn from the code (no build needed)
#                     sh sheet.sh strip 26 2     → out/strip_26.jpg, every second frame of the finished file from 26 s, 2 s long
#                     COLS=6 WD=320 change the grid
set -e
export LIB=${LIB:-$HOME/lemo-opuscar} PYTHONUTF8=1; P=$(cd "$(dirname "$0")" && { pwd -W 2>/dev/null || pwd; }); n=$1; shift; case "$n" in ''|*[!a-zA-Z0-9_-]*) echo 'Invalid sheet name' >&2; exit 1;; esac; mkdir -p "$P/out"
HERE=$P; SIZE=$(sed -n 's/.*<canvas[^>]*width="\([0-9]*\)" height="\([0-9]*\)".*/\1x\2/p' "$HERE/index.html")   # the canvas sets the format
PY="$LIB/.venv/Scripts/python"; [ -x "$PY" ] || PY="$LIB/.venv/bin/python"
if [ "$n" = strip ]; then ffmpeg -v error -y -ss "$1" -t "$2" -i "$P/$(basename "$P").mp4" -vf "fps=12,scale=$([ "${SIZE%x*}" -gt "${SIZE#*x}" ] && echo 320 || echo 200):-1,tile=12x$(( ($2 * 12 + 11) / 12 ))" -frames:v 1 "$P/out/strip_$1.jpg"; echo "$P/out/strip_$1.jpg"; exit; fi
D="$P/out/stills_$n"; rm -rf "$D"; cd "$LIB"; node core/render/still.mjs "$P" "$@" --size "$SIZE" --out "$D" > "$P/out/still.log" 2>&1 || { tail -20 "$P/out/still.log"; exit 1; }
cd "$D"; "$PY" "$LIB/core/render/sheet.py" "$P/out/$n.jpg" $(ls | sort -t_ -k2 -n) --cols "${COLS:-6}" --w "${WD:-320}"
