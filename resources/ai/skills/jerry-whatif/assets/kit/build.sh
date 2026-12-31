#!/bin/sh
set -eu
export LIB=${LIB:-$HOME/lemo-opuscar} PYTHONUTF8=1
cd "$(dirname "$0")"
PY="$LIB/.venv/Scripts/python"; [ -x "$PY" ] || PY="$LIB/.venv/bin/python"
command -v ffmpeg >/dev/null || { FF=$(ls -d "$LOCALAPPDATA"/Microsoft/WinGet/Packages/Gyan.FFmpeg*/ffmpeg-*/bin 2>/dev/null | head -1); PATH="$(cygpath -u "$FF"):$PATH"; }
exec "$PY" build.py "$@"
