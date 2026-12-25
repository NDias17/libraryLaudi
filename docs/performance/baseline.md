# Baseline de desempenho — produção de testes (#186)

> Medição: **2026-12-25, 01:17–01:35 UTC** · Ambiente: produção de testes
> `https://lib.laudimaison.app` · Commit em produção: `1493095`
> Release: `v0.20261223-1` · Scripts: [`scripts/loadtest/`](../../scripts/loadtest/README.md)

Este documento regista a primeira medição reproduzível de capacidade antes de
optimizações. Os números são de uma rampa curta (≈5 min por execução completa),
com carga gerada a partir do PC do operador por HTTPS público. O tempo de rede
do cliente (≈200 ms de TTFB mínimo observado) está incluído nas latências; a
leitura deve ser usada como **linha de base relativa** e não como orçamento
absoluto de servidor.

## 1. Ambiente e limites

| Componente | Configuração |
| --- | --- |
| VM | Azure `laudi-app-1`, Standard_B2ats_v2, **2 vCPU**, **1 GB RAM**, swap 2 GB |
| App | PHP 8.5 FPM (6 workers, `pm = dynamic`), Caddy, Inertia SSR (Node 24) |
| Base de dados | Azure MySQL Flexível `laudi-mysql-prod-2026` (B1ms, 1 vCPU) |
| Fila | Contentor `queue` (database), `failed_jobs = 0` durante o teste |
| Carga | k6 v2.4.0 local, HTTPS público; user-agent `LaudiLoadTest/1.0` |
| Limites de proteção | 100 ebooks, 2.000 páginas, 500 leitoras, rampa máx. 80 VUs (público), 40 VUs (conta/leitora/compra), 20 VUs (login/admin) |
| Janela | 01:17–01:35 UTC; a ronda final comparável decorreu 01:29:55–01:35:05 UTC |

### SLOs iniciais

| Classe | Erro HTTP | p95 TTFB (`http_req_waiting`, cliente) | p95 total |
| --- | --- | --- | --- |
| Público anónimo (`public`) | < 1% | < 0,8 s | < 1,5 s |
| Autenticação (`auth`) | < 1% | — | < 1,5 s |
| Conta/leitora (`account`, `reader`) | < 1% | < 1,0 s | < 2,0 s |
| Compra/comprovativo (`purchase`) | < 1% | < 1,0 s | < 2,0 s |
| Painel (`admin`) | < 1% | < 1,5 s | < 3,0 s |

Estes SLOs são iniciais e incluem a latência do cliente externo. Capacidade
sustentável = maior patamar sem violar os SLOs; degradação = p95 acima do alvo
ou erros > 1%.

## 2. Backup, dataset e limpeza

### Backup e restauro

- Backup cifrado criado antes de semear:
  `/var/backups/laudi/local/librarylaudi-20261225-011140.tar.gz.gpg`.
- Restauro de ensaio em diretório isolado: **PASS** — 26 tabelas verificadas,
  15 ficheiros privados verificados.
- Backups diários anteriores (até 25/12 01:00) mantêm-se disponíveis.

### Dataset sintético

Criado com `scripts/loadtest/dataset.php` (prefixos `loadtest-*`, `LT-*`):

| Entidade | Quantidade |
| --- | ---: |
| Leitoras | 500 |
| Admin / developer | 1 / 1 |
| Ebooks publicados | 100 |
| Páginas de Ebook | 2.000 (20 por Ebook, PDF sintético de 49 KB partilhado) |
| Compras aprovadas | 500 |
| Compras `aguarda_comprovativo` | 25 |
| Compras `em_validacao` + comprovativos | 25 + 25 (ficheiro sintético de 49 KB) |
| Avaliações | 200 |
| Notas | 500 |
| Favoritos | 250 |
| Progresso de leitura | 300 |
| Páginas lidas | 1.000 |
| Sequências (`streaks`) | 500 |
| Cupões / regra / medalha sintética | 100 / 1 / 1 |

Os cenários k6 não fizeram upload de comprovativo nem criaram compras para não
dispararem notificações/emails reais; testaram o detalhe da compra e o download
do comprovativo privado. Foram usadas contas e dados exclusivamente sintéticos.

### Limpeza e estado final

Depois dos testes, `LOADTEST_ACTION=cleanup` removeu 502 contas, 100 Ebooks,
550 compras e 25 comprovativos, ficheiros `loadtest/`, sessões com user-agent
`LaudiLoadTest` e o cache volátil. Contagens antes/depois:

| Tabela | Antes | Depois |
| --- | ---: | ---: |
| `users` | 2 | 2 |
| `ebooks` | 1 | 1 |
| `ebook_pages` | 10 | 10 |
| `purchases` | 0 | 0 |
| `payment_proofs` | 0 | 0 |
| `reviews` | 0 | 0 |
| `notes` | 1 | 1 |
| `favorites` | 0 | 0 |
| `reading_progress` | 1 | 1 |
| `page_reads` | 2 | 2 |
| `streaks` | 0 | 0 |
| `user_medals` | 1 | 1 |
| `coupons` | 0 | 0 |
| `coupon_rules` | 0 | 0 |
| `medals` | 10 | 10 |
| `notifications` | 1 | 1 |
| `jobs` / `failed_jobs` | 0 / 0 | 0 / 0 |
| `sessions` | 86 | 27 (GC normal durante o tráfego; 0 sessões `LaudiLoadTest`) |
| `cache` | 33 | 0 (cache volátil limpo) |

Smoke público pós-limpeza: `/up`, `/`, `/biblioteca`, `/login`,
`/painel/login` → **200**. Não ficaram linhas `loadtest-*` nem ficheiros
sintéticos no storage.

## 3. Resultados

Ronda final (k6 com `--summary-trend-stats` incluindo p99; agregado de todos os
patamares da rampa):

| Cenário | VUs máx. | Pedidos | Taxa média | Erros HTTP | p50 | p95 | p99 | TTFB p95 | TTFB p99 | SLO |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | --- |
| `public` | 80 | 998 | 17,45/s | 0% | 932 ms | 2.206 ms | 2.500 ms | 1.772 ms | 2.036 ms | ❌ p95 total e TTFB acima do alvo |
| `auth` | 20 | 291 | 6,65/s | 0% | 575 ms | 1.111 ms | 1.405 ms | 1.038 ms | 1.173 ms | ✅ |
| `account` | 40 | 735 | 16,91/s | 0% | 569 ms | 943 ms | 1.404 ms | 781 ms | 1.161 ms | ✅ |
| `reader` | 40 | 917 | 14,65/s | 0% | 324 ms | 716 ms | 882 ms | 530 ms | 817 ms | ✅ |
| `purchase` | 40 | 619 | 14,09/s | 0% | 610 ms | 2.118 ms | 2.605 ms | 1.803 ms | 2.291 ms | ❌ p95 total e TTFB acima do alvo |
| `admin` | 20 | 243 | 5,79/s | 0% | 692 ms | 1.096 ms | 1.166 ms | 505 ms | 621 ms | ✅ |

Notas:

- `reader` faz por iteração: ecrã do leitor, download do PDF, `visivel`,
  `progresso`, espera de 5,2 s e `lida` (5 pedidos + login inicial por VU).
- `purchase` cobre detalhe do Ebook, detalhe da compra e download do
  comprovativo para 25 compras `em_validacao` e 25 `aguarda_comprovativo`.
- Em todos os cenários o resultado foi **0% de erros HTTP**; o limite observado
  é de latência/CPU, não de erros.
- `public` e `purchase` excederam os SLOs no topo da rampa; os restantes
  cumpriram no máximo testado.

### Processamento de PDF

`ProcessEbookPdf` síncrono com o fixture sintético de 3 páginas, executado no
contentor `app` fora de carga concorrente:

- 3 páginas processadas;
- **294 ms** de parede (261–294 ms em duas amostras);
- pico de memória do processo PHP: **39.424 KB (~38,5 MiB)**;
- Ebook/ficheiros temporários removidos no fim.

Não foi medido em simultâneo com a carga de leitores; a fila ficou vazia
(`jobs = 0`, `failed_jobs = 0`).

### Recursos (amostras de 2 s durante a ronda final)

| Recurso | Mínimo | Máximo / pico |
| --- | ---: | ---: |
| Load average (1 min) | 1,51 | **3,55** (2 vCPU) |
| RAM usada / disponível | 433 / 453 MB | **599 MB usados / 287 MB disponíveis** |
| Swap usado | 774 MB | **809 MB** |
| Workers PHP-FPM | 2 | **6** |
| RSS agregado PHP-FPM | 18 MB | **276 MB** |
| CPU contentor `app` | 0% | **188,7%** |
| Memória `app` / `web` / `ssr` | — | **107,9 / 47,9 / 76,7 MiB** |
| CPU contentor `queue` | 0% | 0,21% |
| MySQL ligações / em execução | 6 / 1 | **12 / 4** |
| Disco `/` | — | 33% |
| `jobs` / `failed_jobs` | 0 / 0 | 0 / 0 |

Picos por cenário (amostras de 2 s, janelas aproximadas):

| Cenário | CPU `app` pico | RAM host pico | Swap pico | FPM workers pico | RSS FPM pico |
| --- | ---: | ---: | ---: | ---: | ---: |
| `public` | 170% | 562 MB | 809 MB | 6 | 260 MiB |
| `auth` | 189% | 534 MB | 801 MB | 5 | 207 MiB |
| `account` | 164% | 564 MB | 802 MB | 6 | 270 MiB |
| `reader` | 161% | 541 MB | 802 MB | 6 | 261 MiB |
| `purchase` | 171% | 535 MB | 804 MB | 6 | 276 MiB |
| `admin` | 103% | 542 MB | 802 MB | 5 | 265 MiB |

Não houve OOM, erros 5xx, reinícios de contentores ou crescimento de fila. O
swap já estava em ≈610 MB antes dos testes e subiu até ≈809 MB; a RAM disponível
desceu a 287 MB, o que exige cuidado antes de aumentar `pm.max_children`.

## 4. Gargalos priorizados

1. **CPU da app / 6 workers PHP-FPM (principal).** `app` satura perto de
   170–189% de 2 vCPU; `public` a 80 VUs e `purchase` a 40 VUs falham o SLO de
   latência apesar de 0% de erros. `account`, `reader` e `admin` também usam
   todos os 6 workers nos picos. É o primeiro alvo de optimização/capacidade.
2. **Página pública e SSR.** O contentor SSR chega a ≈77 MiB e contribui para a
   CPU/RAM; a landing/catálogo são renderizados por PHP + SSR em cada pedido.
   Cache de página/SSR, redução de trabalho por pedido ou escala horizontal
   (com custo) são candidatos.
3. **Compra/comprovativo.** O cenário `purchase` tem a pior cauda (p95 ≈2,1 s)
   apesar do PDF de 49 KB; revê-se o custo de queries/render do detalhe e do
   download de ficheiros privados (possível entrega direta pelo Caddy após
   autorização, sem libertar acesso).
4. **Swap e margem de memória.** Swap ~0,8 GB e mínimo de 287 MB livres; não
   aumentar workers sem mais RAM. Monitorizar swap/OOM em testes de maior
   duração.
5. **MySQL não é ainda o gargalo.** Máximo observado: 12 ligações e 4 queries em
   execução; B1ms aguentou o dataset. Repetir quando o dataset/load crescerem e
   medir latência das queries lentas.
6. **Login (bcrypt) e limites por utilizador.** 20 VUs de login geraram o pico
   de CPU (189%) e ≈6,6 pedidos/s; o custo de bcrypt é relevante num login
   concorrente. O rate limit de `leitor-pagina`/`leitor-progresso` é 60/min por
   utilizador/IP; com 3 chamadas por página, um leitor muito rápido ou NAT
   partilhado pode aproximar-se do limite (não foi atingido nos cenários
   finais; as primeiras execuções exploratórias foram excluídas).
7. **PDF/fila.** O processamento de 3 páginas custa ≈0,3 s e ≈39 MiB; ainda não
   foi medido em simultâneo com carga de leitores. O pico de CPU em `queue` foi
   desprezável porque a fila esteve vazia.

## 5. Capacidade estimada e próximos testes

- Capacidade sem erros HTTP observada: **80 VUs público**, **40 VUs
  conta/leitora/compra**, **20 VUs login/admin**. O sistema não devolve erros
  até esses valores, mas o SLO de latência já é violado em `public` (80 VUs) e
  `purchase` (40 VUs).
- Capacidade sustentável estimada com os SLOs atuais: **inferior a 80 VUs no
  público e a 40 VUs em compra**; `account` e `reader` cumpriram os SLOs pelo
  menos até 40 VUs, e `auth` e `admin` até 20 VUs — a capacidade sustentável
  destes não fica delimitada acima desses valores testados. Ritmo agregado
  observado: **≈14–17 req/s** nas misturas pesadas e **≈5,8 req/s** no painel,
  limitado por 6 workers/2 vCPU.
- Próxima iteração (#187): medir patamares fixos (ex.: 10/20/30/40/60 VUs) para
  isolar o ponto exacto de degradação, testar o cenário combinado de
  processamento de PDF + leitores, soak >10 min, cache/SSR e entrega de páginas.

## 6. Limitações da medição

- Carga gerada externamente; o TTFB inclui a latência do PC→VM (mínimo
  observado ≈200 ms). Não houve medição separada server-side.
- Rampa curta (≈5 min no total), uma execução final por cenário; não é teste de
  soak nem de resistência a picos súbitos.
- `public`/`purchase` não têm resultados por patamar; a estimativa de capacidade
  sustentável é conservadora e será refinada na #187.
- Não foram testados uploads de comprovativo, envio de emails nem carga real na
  fila; foram usados dados e ficheiros sintéticos.
- O rate limit por utilizador/IP e o comportamento de cache de sessão podem
  variar com utilizadores reais e NAT.
