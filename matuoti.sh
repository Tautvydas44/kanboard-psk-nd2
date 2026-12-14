#!/usr/bin/env bash
# Paleidimas iš projekto šaknies. Istorinės versijos išskleidžiamos atskirai.
set -euo pipefail
cd "$(dirname "$0")"
dockerbin=$(command -v docker || echo /Applications/Docker.app/Contents/Resources/bin/docker)
mode=${1:-dabar}
case "$mode" in
  originalas) ref=kanboard-v1.2.54 ;;
  pries) ref=nd2-pries ;;
  po) ref=nd2-po ;;
  dabar) ref=HEAD ;;
  *) echo "Naudojimas: bash matuoti.sh [originalas|pries|po|dabar]" >&2; exit 2 ;;
esac
sha=$(git rev-parse --verify "$ref^{commit}")
mkdir -p rezultatai
tmp=$(mktemp -d "$PWD/rezultatai/.matavimas.XXXXXXXX")
trap 'python3 -c "import shutil,sys; shutil.rmtree(sys.argv[1])" "$tmp"' EXIT
src="$PWD/kanboard"
if [[ $mode != dabar ]]; then
  GIT_INDEX_FILE="$tmp/index" git read-tree "$sha"
  GIT_INDEX_FILE="$tmp/index" git checkout-index --all --prefix="$tmp/snapshot/"
  src="$tmp/snapshot/kanboard"
fi
out="$tmp/out"
mkdir "$out"
echo "$sha" | tee "$out/revision.txt"
if [[ $mode == dabar ]]; then git status --short -- kanboard >> "$out/revision.txt"; fi
python3 - "$src" "$out" <<'PYTHON'
import hashlib, sys
from pathlib import Path
src, out = map(Path, sys.argv[1:])
with (out/'sha256.txt').open('w') as f:
    for name in ('app/Core/DateParser.php','app/Helper/DateHelper.php','tests/units/Core/DateParserTest.php','tests/units/Helper/DatetimeHelperTest.php','tests/units/Core/DateBoundaryTest.php'):
        file = src/name
        if file.is_file():
            print(hashlib.sha256(file.read_bytes()).hexdigest(), name, file=f)
PYTHON
"$dockerbin" run --rm --network none -v "$src:/src:ro" -v "$PWD/tools:/cfg:ro" -v "$out:/out" psk-nd:kb154 sh /cfg/measure.sh 2>&1 | tee "$out/run.txt"
python3 tools/results.py "$out" | tee "$out/santrauka.txt"
mkdir -p "rezultatai/$mode"
cp "$out/"* "rezultatai/$mode/"
echo "Rezultatai: rezultatai/$mode/"
