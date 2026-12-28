# M8 — Deploy de produção

> Issue: [#151](https://github.com/NDias17/libraryLaudi/issues/151) · Ambiente: Azure for Students (`spaincentral`)
> URL canónica: <https://lib.laudimaison.app> · Estado: em preparação

Este documento registra a arquitectura, os procedimentos repetíveis de deploy e
rollback e os cuidados de operação. Nenhum segredo, `.env` real ou dado da Laura
entra no repositório; os valores vivem apenas no servidor de produção.

## 1. Arquitectura gratuita

| Componente | Serviço | Notas |
| --- | --- | --- |
| Servidor | VM Azure `laudi-app-1` (`Standard_B2ats_v2`, 2 vCPU, 1 GB RAM, 60 GB, swap 2 GB) | `spaincentral`; Ubuntu 24.04; Docker 29 + Compose v2 |
| Base de dados | Azure Database for MySQL Flexible Server `laudi-mysql-prod-2026` (MySQL 8.4, B1ms, 32 GB) | TLS obrigatório; firewall restrito ao IP público da VM |
| DNS | Name.com (`laudimaison.app`, Pack GitHub Students) | `A lib` → IP da VM; `@` e `www` redireccionam para `lib` |
| Email transaccional | Resend Free (subdomínio `send.laudimaison.app` verificado) | SMTP `smtp.resend.com:587`; remetente `nao-responder@laudimaison.app`; `Reply-To: suporte@laudimaison.app` |
| Caixas de correio | Zoho Mail Free (domínio `laudimaison.app` verificado) | `admin@laudimaison.app` (admin/backoffice) e `suporte@laudimaison.app` (suporte); MX/SPF/DKIM/DMARC no Name.com |
| Proxy/TLS | Caddy 2 na imagem da aplicação | HTTPS automático (Let's Encrypt); HTTP → HTTPS; redirect de `@`/`www` |
| Aplicação | PHP 8.5 FPM + Caddy 2 + Node 24 (`qpdf`/`poppler-utils`) | `APP_DEBUG=false`; caches de config/rotas/views no arranque |
| Workers | Contentores `queue` e `scheduler` | fila `database`; `schedule:work` corre `purchases:expire` e backup diário |
| SSR | Contentor Node 24 (`bootstrap/ssr/ssr.js`) | `INERTIA_SSR_URL=http://ssr:13714`; fallback cliente se indisponível |
| Storage | Volume Docker `laudi-prod_storage` | `storage/app/private` (PDFs/comprovativos) e `public`; persistente |
| Backups | Volumes Docker `backup_local` e `backup_offsite` | Cifrados com GPG; offsite real num host/Object Storage separado fica pendente (ver §7) |

A imagem de produção está em `docker/prod/Dockerfile` (PHP 8.5 FPM, extensões,
`qpdf`, `poppler-utils`, `gpg`, `mysqldump`, Caddy e Node) e é partilhada pelos
serviços `app`, `web`, `queue`, `scheduler` e `ssr` através de
`compose.prod.yaml`. Só `web` publica portas (80/443); PHP-FPM e SSR ficam na
rede interna do Compose.

## 2. Preparação inicial do host

1. Criar a VM e o MySQL gerido na subscrição `Azure for Students`, na região
   `spaincentral` (política `sys.regionrestriction`). Criar a base `laudi` e o
   utilizador `laudi`, e restringir a firewall do MySQL ao IP público da VM
   (regra `vm-prod-ip`).
2. Na VM, instalar Docker/Compose, adicionar swap (2 GB) e criar o utilizador de
   deploy `laudiadmin` com acesso ao grupo `docker`.
3. Autorizar o acesso do host ao repositório privado com credenciais de leitura
   do GitHub (deploy key read-only ou credential helper apenas no host; nunca
   guardar credenciais no repositório) e clonar para `/opt/laudi/app`:
   ```bash
   sudo mkdir -p /opt/laudi && sudo chown "$USER":"$USER" /opt/laudi
   git clone git@github.com:NDias17/libraryLaudi.git /opt/laudi/app
   cd /opt/laudi/app
   ```
4. Copiar `.env.production.example` para `/opt/laudi/app/.env.production`
   (modo `600`) e preencher os segredos apenas no host:
   - `APP_KEY` (`php artisan key:generate --show` ou `openssl rand -base64 32`,
     com prefixo `base64:`);
   - `DB_HOST`, `DB_PASSWORD` do MySQL gerido;
   - `MAIL_PASSWORD` com a API key do Resend;
   - `BACKUP_ENCRYPTION_PASSPHRASE` (≥16 caracteres aleatórios) e
     `BACKUP_ALERT_EMAIL`;
   - `ADMIN_EMAIL`/`ADMIN_PASSWORD` para o seed inicial do administrador.
   Os dados de pagamento da Laura (`PURCHASE_PAYMENT_*`) ficam vazios até ela os
   fornecer.
5. Abrir 80/443 no Network Security Group da VM e confirmar que o DNS
   `lib.laudimaison.app` aponta para o IP público.
6. No primeiro arranque, semear o administrador e as medalhas:
   ```bash
   docker compose --env-file .env.production -f compose.prod.yaml exec app \
       php artisan db:seed --force
   ```
   O `AdminUserSeeder` só cria/actualiza o administrador definido no `.env`; não
   executar novamente sem necessidade.

## 3. Deploy repetível

Depois do bootstrap, o deploy corre no host e usa o commit actualmente
checkout; o script não muda de ramo por si. Para actualizar explicitamente um
ramo publicado:

```bash
cd /opt/laudi/app
DEPLOY_BRANCH=prod ./scripts/deploy-prod.sh
# Enquanto decorrem testes antes do release, pode indicar-se outro ramo:
DEPLOY_BRANCH=dev ./scripts/deploy-prod.sh
```

O script verifica o working tree, faz `git fetch` + checkout/pull apenas quando
`DEPLOY_BRANCH` é indicado, guarda a imagem actual como `laudi-app:previous`,
constrói a nova imagem (`docker compose build --pull`), sobe os serviços, espera
que `app` fique saudável e corre `scripts/smoke-prod.sh`. Sem `DEPLOY_BRANCH`,
constrói e sobe exactamente o commit já presente no host.

### 3.1 CI/CD automático a partir de `prod`

O workflow `.github/workflows/deploy-prod.yml` faz deploy automático quando o CI
(`CI`) termina com sucesso num push para `prod`; também pode ser disparado
manualmente (`workflow_dispatch`), mas apenas com `ref` = `prod`
(`refs/heads/prod`), para nunca promover um commit de `dev`. O deploy na VM
verifica ainda que o commit alvo é ancestral de `origin/prod` antes de o aplicar.
O workflow:

1. faz checkout do commit exacto que passou no CI;
2. entra por SSH na VM com uma chave dedicada, faz `git fetch` + checkout/reset
   de `prod` para esse commit e corre `scripts/deploy-prod.sh`;
3. repete um smoke test externo a `/up`, `/`, `/biblioteca`, `/login` e
   `/painel/login`;
4. cria uma GitHub Release/tag `v0.YYYYMMDD-<run_number>` apontada ao commit
   testado (as releases finais `v1.0.0` ficam para o gate #156).

Guarda contra deploys perigosos: só corre após `CI` verde de um push em `prod`,
usa `concurrency: deploy-producao` (sem deploys simultâneos), mantém
`laudi-app:previous` para rollback e falha se o healthcheck ou o smoke test não
passarem.

Secrets necessários no repositório (configurados apenas no GitHub, nunca no
código): `PROD_HOST` (IP/DNS da VM), `PROD_USER` (`laudiadmin`),
`PROD_SSH_KEY` (chave privada dedicada do runner) e `PROD_KNOWN_HOSTS` (linhas
de `ssh-keyscan` do host). A chave pública correspondente está em
`~laudiadmin/.ssh/authorized_keys` na VM.

Fluxo de arranque dos contentores:

- `app`: `php artisan migrate --force`, `php artisan optimize` (config, rotas,
  views), permissões de `storage`/`bootstrap/cache`, depois `php-fpm`;
- `queue`: espera `app` saudável, aquece caches e corre
  `queue:work --tries=1 --timeout=600 --max-time=3600`;
- `scheduler`: espera `app` saudável e corre `schedule:work`
  (`purchases:expire` por minuto e `backup:create` às 02:00);
- `web`: Caddy com HTTPS automático para `lib.laudimaison.app` e redirect
  permanente de `laudimaison.app`/`www.laudimaison.app` para `lib`;
- `ssr`: Node 24 a servir o bundle SSR em `0.0.0.0:13714`.

## 4. Smoke test

O smoke test público automatizado verifica `/up`, landing, catálogo, login,
painel, sitemap e robots:

```bash
./scripts/smoke-prod.sh https://lib.laudimaison.app
```

O ensaio manual de aceitação cobre ainda login com o administrador, compra e
leitor (ver §8 para o registo da execução).

## 5. Logs, saúde e monitorização

- Saúde: `GET https://lib.laudimaison.app/up`; o contentor `app` tem healthcheck
  TCP no PHP-FPM e os serviços esperam por `service_healthy`.
- Estado: `docker compose --env-file .env.production -f compose.prod.yaml ps`.
- Logs: `docker compose --env-file .env.production -f compose.prod.yaml logs -f
  app web queue scheduler ssr`; logs Laravel em `storage/logs` (canal `daily`).
- Monitorização externa: configurar um monitor HTTP gratuito (por exemplo
  UptimeRobot) para `/up` e alertas de falha de backup via `BACKUP_ALERT_EMAIL`.
- `APP_DEBUG=false` e `APP_ENV=production` estão fixos no `.env.production`.

## 6. Rollback

1. Antes de construir uma nova imagem, `scripts/deploy-prod.sh` guarda a imagem
   actual como `laudi-app:previous`.
2. Correr `./scripts/rollback-prod.sh`. O script restaura essa imagem
   (`laudi-app:previous` → `laudi-app:prod`), recria os contentores com o
   Compose actual do host (não faz checkout nem build de versões antigas, por
   isso não depende de ficheiros de deploy que possam não existir no commit
   anterior), espera que `app` fique saudável e corre o smoke test.
3. As migrações são só de avanço: se a versão anterior não for compatível com o
   esquema actual, restaurar primeiro um backup cifrado da base e do storage
   num ambiente limpo (ver `docs/m8-backups.md`), validar e só depois repor o
   tráfego. O script não reverte migrações automaticamente.
4. Confirmar `/up` e os fluxos principais depois do rollback; se o smoke falhar,
   o script termina com erro e mostra os logs de `app`/`web`.

## 7. Limitações conhecidas do arranque gratuito

- A VM tem 1 GB de RAM + 2 GB de swap; PHP-FPM está em `dynamic`
  (`max_children = 6`, `start_servers = 2`, `min_spare_servers = 1`,
  `max_spare_servers = 2`, `max_requests = 500`) e os workers são reiniciados a
  cada hora (`--max-time=3600`). A carga inicial é pequena, mas PDFs grandes
  podem competir por memória/CPU.

  **Medição que sustenta o limite (2026-12-22 UTC):** na VM de produção
  (887 MB RAM + 2047 MB swap, contentores `app/web/queue/scheduler/ssr`), com
  20 clientes concorrentes durante 20 s em `/`, `/biblioteca`, `/login` e
  `/painel/login` (~651 pedidos, todos 200), em paralelo com um
  `ProcessEbookPdf` síncrono de 3 páginas (0,48 s), a configuração candidata
  `dynamic` com `max_children = 6` atingiu:

  - workers activos no pico: **6**;
  - RSS máximo por worker: **68 492 KB (~67 MiB)**;
  - RSS agregado dos workers no pico: **397 844 KB (~388 MiB)**;
  - memória do contentor `app` no pico: **160,8 MiB**;
  - RAM do host no pico: **493 MB usados / 394 MB disponíveis**;
  - swap no pico: **525 MB** (sem OOM nem erros).

  `max_children = 8` foi rejeitado: com o orçamento conservador de ~67–70 MiB
  por worker, dois workers adicionais consumiriam ~134–140 MiB, deixando pouco
  mais de ~250 MB livres no mesmo cenário antes de picos de PDF. `6` mantém
  ~394 MB disponíveis no pico e absorve os picos normais; `max_spare_servers = 2`
  evita manter mais de dois workers ociosos em memória.
- O Azure for Students dá $100/12 meses; o domínio renova a $26.99/ano e o
  Resend Free tem limite de 100 emails/dia.
- O volume `backup_offsite` está no mesmo disco da VM; para offsite real é
  preciso montar/transferir para Object Storage ou outro host (a documentação de
  backups da #152 descreve o procedimento). RPO/RTO de produção continuam por
  medir depois de validar o host.
- O `laudimaison.app` redirecciona para `lib.laudimaison.app` enquanto não
  existir uma landing própria na raiz; o planner/landing actual continua no
  mesmo Laravel.

## 8. Registo do deploy

- **Data UTC:** 2026-12-21
- **Ambiente:** Azure for Students, `spaincentral`; grupo `laudi-prod-rg`; VM
  `laudi-app-1` (`68.221.138.210`); MySQL `laudi-mysql-prod-2026` (firewall
  restrito à regra `vm-prod-ip` = IP da VM); NSG `laudi-app-1NSG` com regra
  `allow-http-https` (TCP 80/443).
- **DNS:** `lib`, `@` e `www` → `68.221.138.210`; `@`/`www` redireccionam
  (301) para `https://lib.laudimaison.app`; HTTP → HTTPS (308); certificados
  automáticos do Caddy emitidos para os três nomes.
- **Serviços:** `app` saudável (PHP 8.5.14, `APP_ENV=production`,
  `APP_DEBUG=false`), `web` Caddy com HTTPS, `queue` e `scheduler` activos
  (`purchases:expire` corre a cada minuto), `ssr` Node 24 ativo na porta 13714.
- **Dados:** migrações aplicadas; `AdminUserSeeder` e `MedalSeeder` executados;
  base ficou com 1 administrador, 0 ebooks e 0 compras após a limpeza do
  fixture sintético de smoke.
- **Smoke test público:** `scripts/smoke-prod.sh` PASS — 200 em `/up`, `/`,
  `/biblioteca`, `/login`, `/painel/login`, `/sitemap.xml` e `/robots.txt`;
  landing com SSR (`<title data-inertia>`), redireccionamentos corretos.
- **Smoke autenticado:** login de leitor, compra criada (`/compras/1`),
  aprovação, leitor (`/leitor/smoke-deploy-151/1`) e descarregamento da página
  PDF (`application/pdf`, 200); login de administrador e `/painel` OK. Fixture
  PDF de teste processado pela fila `queue` (2 páginas) e removido no fim.
- **SMTP:** email de teste enviado por Resend SMTP (`smtp.resend.com:587`) para
  a conta de operação e confirmado como `Delivered` no painel Resend; domínio
  `laudimaison.app` verificado (SPF/DKIM/DMARC).
- **Backups:** `backup:create` executado no contentor `scheduler`; cópia local
  e cópia cifrada no volume `backup_offsite` criadas com o mesmo SHA-256
  (`878b24ecf88ff2a0a39c16e6499d46dde772d84053472218f0909ca73a652f04`,
  2026-12-21 22:44 UTC). `backup:restore` num directório limpo validou o
  manifesto e as 26 tabelas da base; os PDFs/comprovativos reais ainda não
  existem (0 ficheiros privados).
- **Ramo de produção:** `prod` foi recuperado para `629c2e8` (merge commit com
  os parents `2b6409e` + `8a97074`), substituindo o squash `9df2b99` do #71
  (ver #182); a árvore é equivalente à do deploy actual, a VM está em `prod`
  com `scripts/deploy-prod.sh` (`DEPLOY_BRANCH=prod`) e o smoke test passou. O
  PR #180 (`dev → prod`) irá sincronizar `dev` e `prod` com este histórico e
  activar o deploy automático de `.github/workflows/deploy-prod.yml` (#178)
  quando for integrado.
- **Rollback:** ensaiado em produção após o deploy de `4823be8`: a imagem
  anterior foi restaurada por `scripts/rollback-prod.sh` com recriação dos
  contentores, healthcheck e smoke test a passar; o commit `4823be8` foi depois
  reposto com `scripts/deploy-prod.sh`. O deploy passou a usar explicitamente o
  commit actual ou `DEPLOY_BRANCH`, sem checkout implícito de `prod`.
- **Notas de operação:** o volume `backup_offsite` continua no mesmo disco da
  VM; falta montar um destino externo (Object Storage) para offsite real. A VM
  usa temporariamente o credential helper local para `git pull` porque a conta
  de deploy não tem permissão de administrador para adicionar deploy keys ao
  repositório; substituir por uma deploy key read-only quando o owner puder.
