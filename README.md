# Laudi Maison · Biblioteca de Ebooks

Plataforma da Laudi Maison para vender e ler Ebooks de maquilhagem directamente no site, em português e em Kwanzas. O acesso ao conteúdo pago é decidido no servidor; ninguém recebe o PDF.

> **Estado actual: M0 · Fundação concluído.** A release `v0.1.0` fica pendente da tag e das protecções do repositório (issue #8). O produto começa no M1.

## Stack

- **Laravel 13** (PHP 8.3+; localmente usamos PHP 8.5)
- **Inertia + React 19 + TypeScript**, com Vite 8 e Tailwind 4
- **Filament 5** para o painel em `/painel`
- **MySQL 8** (base de dados), filas e cache na base de dados na v1
- **PHPUnit** para testes

As versões exactas estão em `composer.json` e `package.json`.

## Requisitos

### Com Docker (recomendado)

- Docker com Docker Compose v2

### Sem Docker

- PHP 8.3+ com as extensões `bcmath`, `gd`, `intl`, `mbstring`, `pdo_mysql`, `zip`
- `qpdf` e `poppler-utils` (o Docker já os inclui)
- Composer 2
- Node.js 22.12+ (recomendado 24 LTS)
- MySQL 8

## Arranque com Docker

```bash
cp .env.example .env
docker compose up --build
```

Se o teu utilizador Linux não for `1000:1000`, actualiza `LOCAL_UID` e `LOCAL_GID` no `.env` (`id -u` e `id -g`). Isto evita ficheiros criados pelo root dentro do projecto.

O arranque demora alguns minutos na primeira vez. O serviço `app` instala as dependências PHP, gera a chave da aplicação e corre as migrações. O serviço `vite` instala as dependências Node e serve o frontend; o serviço `ssr` compila o bundle e renderiza as páginas públicas do lado do servidor.

Depois do primeiro arranque, cria o link público das capas (necessário para ver as imagens carregadas no painel):

```bash
docker compose exec app php artisan storage:link
```

O serviço `queue` processa os PDFs carregados no painel; sobe automaticamente com `docker compose up`. Se usares um proxy inverso, configura `client_max_body_size` (Nginx) ou o equivalente para pelo menos 100 MB, senão o upload é rejeitado antes de chegar ao PHP.

- Aplicação: <http://localhost:8000>
- Painel: <http://localhost:8000/painel>
- Vite: <http://localhost:5173>
- MySQL no anfitrião: `127.0.0.1:3307` (utilizador `laudi`, palavra-passe `secret`)

Para parar:

```bash
docker compose down
```

Para apagar também a base de dados local:

```bash
docker compose down -v
```

## Arranque nativo

1. Cria uma base de dados e um utilizador MySQL e actualiza `DB_*` no `.env`.
2. Instala dependências e prepara a aplicação:

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan storage:link
npm ci
```

3. Arranca o servidor, o worker de filas e o Vite em terminais separados:

```bash
php artisan serve
php artisan queue:work --tries=1 --timeout=600
npm run dev
```

Para renderização no servidor das páginas públicas, compila o bundle e arranca o processo SSR num terminal próprio. Sem ele, o Inertia cai para render no cliente:

```bash
npm run build
php artisan inertia:start-ssr
```

Sem o worker, o PDF fica na fila e o Ebook nunca é processado. Se usares um proxy inverso, permite uploads de pelo menos 100 MB (`client_max_body_size` no Nginx).

Se quiseres usar apenas o MySQL do Docker com a aplicação nativa, sobe `docker compose up -d mysql` e define `DB_HOST=127.0.0.1`, `DB_PORT=3307`, `DB_PASSWORD=secret` no `.env`.

## Compras manuais

A página de compra mostra o código de referência, o estado e as instruções de pagamento configuradas. Preenche no `.env`:

- `PURCHASE_PAYMENT_PHONE` — número Multicaixa Express;
- `PURCHASE_PAYMENT_IBAN`, `PURCHASE_PAYMENT_BANK_NAME` e `PURCHASE_PAYMENT_ACCOUNT_NAME` — transferência bancária;
- `PURCHASE_PAYMENT_INSTRUCTIONS` — texto de instruções;
- `PURCHASE_SUPPORT_WHATSAPP` e `PURCHASE_SUPPORT_HOURS` — apoio ao leitor;
- `PURCHASE_PROOF_MAX_KB` — limite do comprovativo (5 MB por omissão).

Sem dados bancários configurados, a página não inventa valores: indica que o concierge confirma os dados antes da transferência.

## Testes e qualidade

```bash
composer validate --strict
composer audit
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G --no-progress
php artisan test          # testes PHP (SQLite em memória localmente)
                           # os testes de PDF são skipped se qpdf/poppler não estiverem no PATH
npm run lint              # ESLint
npm run format:check      # Prettier
npm run typecheck         # TypeScript
npm run build             # Vite
npm audit --audit-level=high
```

## Estrutura

```text
app/
  Enums/                 Papéis e outros enums de domínio
  Filament/              Recursos e páginas do painel (a crescer a partir do M2)
  Http/                  Controllers e middleware
  Models/                Modelos Eloquent
database/
  migrations/            Esquema
  seeders/               Dados iniciais
docker/php/              Imagem PHP/Node para o ambiente local
resources/js/            Inertia/React (páginas, componentes, layouts)
routes/                  Rotas web e de autenticação
tests/                   Testes PHPUnit
compose.yaml             Aplicação, Vite, SSR e MySQL
```

## Segurança e dados

- Nenhum segredo, chave ou dado real entra no repositório. Usa `.env` local e `.env.example` como modelo.
- Comprovativos e ficheiros de Ebooks ficarão em armazenamento privado; nunca em `public/`.
- O painel e as rotas de conteúdo serão sempre validados no servidor.

## Papéis e primeiro administrador

| Papel | Acesso |
|---|---|
| `leitor` | Conta e leitura do que comprou. É o papel por defeito no registo. |
| `admin` | Painel de gestão. Não vê notas de leitores. |
| `developer` | Área técnica do painel. Não vê dados de clientes nem notas. |

O painel Filament só é acessível a `admin` e `developer`; um `leitor` recebe `403`.

Para criar o primeiro administrador, define `ADMIN_NAME`, `ADMIN_EMAIL` e `ADMIN_PASSWORD` no `.env` e corre:

```bash
php artisan db:seed --class=AdminUserSeeder
```

Com Docker:

```bash
docker compose exec app php artisan db:seed --class=AdminUserSeeder
```

O seeder não contém credenciais: só corre se `ADMIN_EMAIL` e `ADMIN_PASSWORD` estiverem definidos no ambiente.

## Processo

- [`CONTRIBUTING.md`](CONTRIBUTING.md): ramos, commits, PRs e revisão.
- [`PLANO.md`](PLANO.md): âmbito, decisões e marcos.
- [`docs/github-setup.md`](docs/github-setup.md): ramo por defeito, protecções e Project board.

## Qualidade

Os gates de CI, a cobertura e a Definition of Done estão em [`docs/quality.md`](docs/quality.md).

## Validação

O que foi verificado no M0 e os limites do CI estão em [`docs/m0-validation.md`](docs/m0-validation.md). As notas de lançamento estão em [`CHANGELOG.md`](CHANGELOG.md).

## Próximos passos

O M1 é o leitor (divisão de PDFs, rota de página e leitor móvel).
