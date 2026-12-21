#!/usr/bin/env bash

set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."

ENV_FILE="${ENV_FILE:-.env.production}"
COMPOSE_FILE="${COMPOSE_FILE:-compose.prod.yaml}"
BRANCH="${DEPLOY_BRANCH:-prod}"

if [ ! -f "$ENV_FILE" ]; then
    echo "Falta $ENV_FILE (copiar de .env.production.example e preencher segredos no host)." >&2
    exit 1
fi

if [ "${SKIP_GIT:-0}" != "1" ]; then
    if ! git diff --quiet || ! git diff --cached --quiet; then
        echo "O repositório tem alterações locais; limpa ou faz commit antes do deploy." >&2
        exit 1
    fi

    git fetch --prune origin
    git checkout "$BRANCH"
    git pull --ff-only origin "$BRANCH"
fi

compose=(docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE")

"${compose[@]}" build --pull
"${compose[@]}" up -d --remove-orphans

app_id="$("${compose[@]}" ps -q app)"
healthy=0
for _ in $(seq 1 60); do
    status="$(docker inspect --format '{{.State.Health.Status}}' "$app_id" 2>/dev/null || true)"
    if [ "$status" = "healthy" ]; then
        healthy=1
        break
    fi
    sleep 5
done

if [ "$healthy" != "1" ]; then
    echo "A aplicação não ficou saudável a tempo; últimos logs:" >&2
    "${compose[@]}" logs --tail=80 app web >&2 || true
    exit 1
fi

"${compose[@]}" ps

if [ "${SKIP_SMOKE:-0}" != "1" ]; then
    ./scripts/smoke-prod.sh "${1:-${APP_URL:-https://lib.laudimaison.app}}"
fi

echo "Deploy concluído: ${BRANCH} @ $(git rev-parse --short HEAD)"
