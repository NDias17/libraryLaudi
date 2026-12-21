#!/usr/bin/env bash

set -euo pipefail

BASE_URL="${1:-https://lib.laudimaison.app}"
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

paths=(/up / /biblioteca /login /painel/login /sitemap.xml /robots.txt)
failed=0

for path in "${paths[@]}"; do
    code="$(curl -sS -o "$TMP_DIR/body" -w '%{http_code}' --max-time 20 "$BASE_URL$path")"
    printf '%s %s\n' "$code" "$path"
    if [ "$code" != "200" ]; then
        failed=1
    fi
done

login_html="$(curl -sS --max-time 20 "$BASE_URL/login")"
if ! printf '%s' "$login_html" | grep -q 'data-page'; then
    echo "A página de login não devolveu o payload Inertia esperado." >&2
    failed=1
fi

if [ "$failed" != "0" ]; then
    echo "Smoke test falhou." >&2
    exit 1
fi

echo "Smoke test público OK: $BASE_URL"
