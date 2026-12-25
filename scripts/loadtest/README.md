# Testes de carga (#186)

Scripts e convenções para medir a produção de testes sem dados reais. O relatório
do baseline está em [`docs/performance/baseline.md`](../../docs/performance/baseline.md).

## Regras de segurança

- **Nunca** usar dados reais de leitoras; todos os dados sintéticos usam:
  - emails `loadtest-*@example.test`;
  - slugs `loadtest-ebook-*`;
  - códigos `LT-*`;
  - ficheiros em `storage/app/private/ebooks/loadtest/` e
    `storage/app/private/proofs/loadtest/`.
- Fazer backup/confirmar restauro antes de semear:
  `docker compose ... exec -T scheduler php artisan backup:create`.
- Os cenários k6 não fazem upload de comprovativo nem criam compras para não
  dispararem emails reais; medem a leitura do detalhe de compra e o download do
  comprovativo privado.
- Correr os scripts de seed/cleanup como `www-data` (`-u 33:33`) para os
  ficheiros gerados ficarem legíveis pelo PHP-FPM.
- Limites usados no baseline: 100 ebooks / 2.000 páginas / 500 leitoras;
  rampa máxima de 80 VUs (público), 40 VUs (conta/leitora/compra), 20 VUs
  (login/admin); duração total ~5 min. Ajustar apenas com autorização e
  monitorização.

## Preparação (uma vez)

```bash
# no PC: obter k6 (ex.: v2.4.0 linux-amd64) e guardar fora do repositório
mkdir -p /tmp/opencode/k6
curl -sSL https://github.com/grafana/k6/releases/download/v2.4.0/k6-v2.4.0-linux-amd64.tar.gz \
  | tar -xz -C /tmp/opencode/k6 --strip-components=1

# no servidor: copiar o monitor para /tmp
scp scripts/loadtest/monitor.sh laudiadmin@68.221.138.210:/tmp/laudi-loadtest-monitor.sh
```

O seed precisa de chegar ao contentor. Enquanto o script não estiver na imagem
de produção, enviar por stdin:

```bash
ssh laudiadmin@<vm> 'cd /opt/laudi/app && docker compose --env-file .env.production -f compose.prod.yaml exec -T -u 33:33 -e LOADTEST_ACTION=seed app php' \
  < scripts/loadtest/dataset.php > /tmp/loadtest-manifest.json
```

Guardar o manifest fora do repositório e passar `MANIFEST=/caminho/manifest.json`
ao cenário `purchase.js`.

## Execução

1. Confirmar backup/restauro e começar o monitor (`monitor.sh intervalo duração csv`)
   no servidor; copiar o CSV no fim.
2. Semear o dataset (`LOADTEST_ACTION=seed`) e guardar o manifest.
3. Correr os cenários (exemplo com o binário em `/tmp/opencode/k6/k6`):

```bash
STATS='avg,min,med,max,p(90),p(95),p(99)'
for s in public auth account reader purchase admin; do
  MANIFEST=/tmp/loadtest-manifest.json /tmp/opencode/k6/k6 run \
    --summary-trend-stats "$STATS" --summary-export "/tmp/${s}-summary.json" \
    "scripts/loadtest/k6/${s}.js" > "/tmp/${s}.log" 2>&1 || true
done
```

4. Medir o processamento de PDF isolado:

```bash
ssh laudiadmin@<vm> 'cd /opt/laudi/app && docker compose --env-file .env.production -f compose.prod.yaml exec -T -u 33:33 app php' \
  < scripts/loadtest/pdf-job.php
```

5. Limpar e confirmar as contagens:

```bash
ssh laudiadmin@<vm> 'cd /opt/laudi/app && docker compose --env-file .env.production -f compose.prod.yaml exec -T -u 33:33 -e LOADTEST_ACTION=cleanup -e LOADTEST_FLUSH_CACHE=1 app php' \
  < scripts/loadtest/dataset.php
```

## Cenários k6

| Ficheiro | Cobertura | Rampa |
| --- | --- | --- |
| `public.js` | `/`, `/biblioteca`, detalhe, `/termos`, `/privacidade` | 10 → 25 → 50 → 80 VUs |
| `auth.js` | `GET/POST /login` + `/dashboard` por iteração | 5 → 10 → 20 VUs |
| `account.js` | `/dashboard`, `/minha-biblioteca`, `/notas`, `/cupoes`, `/profile` | 10 → 25 → 40 VUs |
| `reader.js` | ecrã do leitor, descarga da página PDF, visível, progresso e página lida (espera 5,2 s) | 10 → 25 → 40 VUs |
| `purchase.js` | detalhe do Ebook, detalhe da compra e download do comprovativo (usando o manifest) | 10 → 25 → 40 VUs |
| `admin.js` | `/painel`, Ebooks, Compras e Avaliações | 5 → 10 → 20 VUs |
| `smoke.js` | verificação rápida de leitor/admin antes do teste | 1 VU / 1 iteração |

Os scripts guardam os cookies de sessão explicitamente porque o k6 limpa o
cookie jar entre iterações; sem isso os pedidos seguintes voltam ao estado
guest e os resultados ficam inválidos.
