#!/usr/bin/env bash
# Roda a suíte duas vezes: SQLite (rápido) e Postgres descartável (o banco de
# produção). Precisa só de Docker.
#
# MIDIA_LOCAL=../midia testa contra a pasta do `midia` (antes de publicar a
# versão dele): gera um composer.dev.json, fora do git.
set -euo pipefail
cd "$(dirname "$0")/.."
U="$(id -u):$(id -g)"
IMG="${IMAGEM_PHP:-sail-8.4/app:latest}"
EXTRA=()

if [ -n "${MIDIA_LOCAL:-}" ]; then
  python3 - <<'PY'
import json
c = json.load(open('composer.json'))
c['repositories'] = [{"type": "path", "url": "/midia", "options": {"symlink": False, "versions": {"urbanodev/midia": "0.2.4"}}}]
json.dump(c, open('composer.dev.json', 'w'), indent=4)
PY
  EXTRA=(-e COMPOSER=composer.dev.json -v "$(realpath "$MIDIA_LOCAL")":/midia:ro)
  rm -rf vendor
fi

docker run --rm -u "$U" -e COMPOSER_HOME=/tmp/c "${EXTRA[@]}" -v "$PWD":/app -w /app --entrypoint sh "$IMG" \
  -c '[ -d vendor ] || composer install -q --no-interaction || composer update -q --no-interaction; vendor/bin/phpunit'

docker network create aviso-teste >/dev/null
trap 'docker rm -f aviso-pg >/dev/null 2>&1; docker network rm aviso-teste >/dev/null 2>&1' EXIT
docker run -d --rm --name aviso-pg --network aviso-teste \
  -e POSTGRES_PASSWORD=teste -e POSTGRES_DB=aviso postgres:16-alpine >/dev/null
until docker exec aviso-pg pg_isready -U postgres -q; do sleep 1; done

docker run --rm --network aviso-teste -u "$U" -e DB_HOST=aviso-pg -e DB_PASSWORD=teste \
  -v "$PWD":/app -w /app --entrypoint php "$IMG" \
  vendor/bin/phpunit -c tests/phpunit.pgsql.xml
