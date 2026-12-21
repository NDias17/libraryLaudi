#!/usr/bin/env bash

set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."

ENV_FILE="${ENV_FILE:-.env.production}"
COMPOSE_FILE="${COMPOSE_FILE:-compose.prod.yaml}"
TARGET="${1:-}"

if [ -z "$TARGET" ]; then
    echo "Uso: $0 <commit-ou-tag-anterior>" >&2
    echo "Escolhe um commit já publicado com 'git log --oneline'." >&2
    exit 1
fi

if [ ! -f "$ENV_FILE" ]; then
    echo "Falta $ENV_FILE." >&2
    exit 1
fi

if ! git diff --quiet || ! git diff --cached --quiet; then
    echo "O repositório tem alterações locais; limpa ou faz commit antes do rollback." >&2
    exit 1
fi

git fetch --prune origin
git checkout --detach "$TARGET"

compose=(docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE")
"${compose[@]}" build
"${compose[@]}" up -d --remove-orphans
"${compose[@]}" ps

echo "Rollback concluído: $(git rev-parse --short HEAD)"
echo "Se a versão anterior não for compatível com o esquema actual, restaurar primeiro o backup da base (ver docs/m8-deploy.md)."
