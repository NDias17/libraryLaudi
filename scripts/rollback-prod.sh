#!/usr/bin/env bash

set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."

ENV_FILE="${ENV_FILE:-.env.production}"
COMPOSE_FILE="${COMPOSE_FILE:-compose.prod.yaml}"
COMPOSE=(docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE")

if [ ! -f "$ENV_FILE" ]; then
    echo "Falta $ENV_FILE." >&2
    exit 1
fi

if ! docker image inspect laudi-app:previous >/dev/null 2>&1; then
    echo "Não existe imagem anterior guardada (laudi-app:previous); não é possível fazer rollback de imagem." >&2
    exit 1
fi

# Restaura a imagem da versão anterior sem depender de ficheiros de deploy
# antigos; o Compose actual continua a ser o do host.
docker tag laudi-app:previous laudi-app:prod
"${COMPOSE[@]}" up -d --force-recreate --no-build --remove-orphans

app_id="$("${COMPOSE[@]}" ps -q app)"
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
    echo "A aplicação não ficou saudável após o rollback; últimos logs:" >&2
    "${COMPOSE[@]}" logs --tail=80 app web >&2 || true
    exit 1
fi

"${COMPOSE[@]}" ps

if [ "${SKIP_SMOKE:-0}" != "1" ]; then
    ./scripts/smoke-prod.sh "${1:-${APP_URL:-https://lib.laudimaison.app}}"
fi

echo "Rollback concluído (imagem laudi-app:previous restaurada)."
echo "Se o esquema da base tiver avançado de forma incompatível, restaurar primeiro o backup (ver docs/m8-deploy.md)."
