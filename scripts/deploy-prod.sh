#!/usr/bin/env bash

set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."

ENV_FILE="${ENV_FILE:-.env.production}"
COMPOSE_FILE="${COMPOSE_FILE:-compose.prod.yaml}"
BRANCH="${DEPLOY_BRANCH:-}"

if [ ! -f "$ENV_FILE" ]; then
    echo "Falta $ENV_FILE (copiar de .env.production.example e preencher segredos no host)." >&2
    exit 1
fi

if ! git diff --quiet || ! git diff --cached --quiet; then
    echo "O repositório tem alterações locais; limpa ou faz commit antes do deploy." >&2
    exit 1
fi

# Sem DEPLOY_BRANCH, o deploy usa exactamente o commit já checkout no host.
# Com DEPLOY_BRANCH, actualiza esse ramo a partir de origin antes de construir.
if [ -n "$BRANCH" ]; then
    git fetch --prune origin
    git checkout "$BRANCH"
    git pull --ff-only origin "$BRANCH"
fi

DEPLOY_BRANCH_NAME="$(git rev-parse --abbrev-ref HEAD)"
DEPLOY_COMMIT="$(git rev-parse --short HEAD)"

compose=(docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE")

if docker image inspect laudi-app:prod >/dev/null 2>&1; then
    docker tag laudi-app:prod laudi-app:previous
    echo "Imagem anterior guardada como laudi-app:previous."
fi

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
    echo "A aplicação não ficou saudável a tempo; últimos logs (podes fazer rollback com ./scripts/rollback-prod.sh):" >&2
    "${compose[@]}" logs --tail=80 app web >&2 || true
    exit 1
fi

"${compose[@]}" ps

if [ "${SKIP_SMOKE:-0}" != "1" ]; then
    ./scripts/smoke-prod.sh "${1:-${APP_URL:-https://lib.laudimaison.app}}"
fi

echo "Deploy concluído: ${DEPLOY_BRANCH_NAME} @ ${DEPLOY_COMMIT}"
