#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
dockerbin=$(command -v docker || echo /Applications/Docker.app/Contents/Resources/bin/docker)
"$dockerbin" info >/dev/null
git -C kanboard rev-parse --verify HEAD
test -f kanboard/composer.lock
if [[ ! -f tools/composer.phar ]]; then
  curl -fsSL https://getcomposer.org/download/2.11.4/composer.phar -o tools/composer.phar
fi
python3 - <<'PY'
import hashlib, pathlib
if hashlib.sha256(pathlib.Path('tools/composer.phar').read_bytes()).hexdigest() != '564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de':
    raise SystemExit('Nesutampa Composer SHA-256.')
PY
"$dockerbin" build -t psk-nd:kb154 .
