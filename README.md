# Laudi Maison · Biblioteca de Ebooks

Plataforma da Laudi Maison para vender e ler Ebooks de maquilhagem directamente no site, em português e em Kwanzas. O acesso ao conteúdo pago é decidido no servidor; ninguém recebe o PDF.

> **Estado actual: M0 · Fundação.** A aplicação base existe, mas o produto ainda não começou. Ver [`PLANO.md`](PLANO.md).

## Stack

- **Laravel 13** (PHP 8.3+; localmente usamos PHP 8.5)
- **Inertia + React 19 + TypeScript**, com Vite 8 e Tailwind 4
- **Filament 5** para o painel em `/painel`
- **MySQL 8** (base de dados), filas e cache na base de dados na v1
- **PHPUnit** para testes

As versões exactas estão em `composer.json` e `package.json`. As decisões e o âmbito estão no [`PLANO.md`](PLANO.md); o processo de trabalho está no [`CONTRIBUTING.md`](CONTRIBUTING.md).

## Requisitos

### Com Docker (recomendado)

- Docker 29+ com Docker Compose v2

### Sem Docker

- PHP 8.3+ com as extensões `bcmath`, `gd`, `intl`, `mbstring`, `pdo_mysql`, `zip`
- Composer 2
- Node.js 22.12+ (recomendado 24 LTS)
- MySQL 8

## Arranque com Docker

```bash
cp .env.example .env
docker compose up --build
```

Se o teu utilizador Linux não for `1000:1000`, actualiza `LOCAL_UID` e `LOCAL_GID` no `.env` (`id -u` e `id -g`). Isto evita ficheiros criados pelo root dentro do projecto.

O arranque demora alguns minutos na primeira vez. O serviço `app` instala as dependências PHP, gera a chave da aplicação e corre as migrações. O serviço `vite` instala as dependências Node e serve o frontend.

- Aplicação: <http://localhost:8000>
- Painel: <http://localhost:8000/painel>
- Vite: <http://localhost:5173>
- MySQL no anfitrião: `127.0.0.1:3307` (utilizador `laudi`, palavra-passe `secret`)

Para criar o primeiro administrador, define `ADMIN_NAME`, `ADMIN_EMAIL` e `ADMIN_PASSWORD` no `.env` e corre:

```bash
docker compose exec app php artisan db:seed --class=AdminUserSeeder
```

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
npm ci
```

3. Cria o administrador (opcional nesta fase):

```bash
# Define ADMIN_NAME, ADMIN_EMAIL e ADMIN_PASSWORD no .env
php artisan db:seed --class=AdminUserSeeder
```

4. Arranca o servidor e o Vite em terminais separados:

```bash
php artisan serve
npm run dev
```

Se quiseres usar apenas o MySQL do Docker com a aplicação nativa, sobe `docker compose up -d mysql` e define `DB_HOST=127.0.0.1`, `DB_PORT=3307`, `DB_PASSWORD=secret` no `.env`.

## Testes e qualidade

```bash
php artisan test          # testes PHP (SQLite em memória localmente)
npm run lint              # ESLint
npm run format:check      # Prettier
npm run build             # TypeScript + Vite
```

O CI usa **MySQL 8** e **Node 24**. Os testes locais usam SQLite em memória por rapidez; o comportamento crítico é coberto pelos testes e o CI valida também em MySQL.

## Papéis

| Papel | Acesso |
|---|---|
| `leitor` | Conta, leitura do que comprou, notas, progresso, etc. É o papel por defeito no registo. |
| `admin` | Painel de gestão. Não vê notas de leitores. |
| `developer` | Área técnica do painel. Não vê dados de clientes nem notas. |

O painel Filament só é acessível a `admin` e `developer`; um `leitor` recebe `403`.

O seeder do administrador não contém credenciais: só corre se `ADMIN_EMAIL` e `ADMIN_PASSWORD` estiverem definidos no ambiente.

## Estrutura

```text
app/
  Enums/                 Papéis e outros enums de domínio
  Filament/              Recursos e páginas do painel (a crescer a partir do M2)
  Http/                  Controllers e middleware
  Models/                Modelos Eloquent
database/
  migrations/            Esquema
  seeders/               Dados iniciais e primeiro administrador
docker/php/              Imagem PHP/Node para o ambiente local
docs/                    Guias operacionais (GitHub, protecções, etc.)
resources/js/            Inertia/React (páginas, componentes, layouts)
routes/                  Rotas web e de autenticação
tests/                   Testes PHPUnit
compose.yaml             Aplicação, Vite e MySQL
PLANO.md                 Plano de implementação (fonte de verdade)
```

## Segurança e dados

- Nenhum segredo, chave ou dado real entra no repositório. Usa `.env` local e `.env.example` como modelo.
- Comprovativos e ficheiros de Ebooks ficarão em armazenamento privado; nunca em `public/`.
- Notas de leitores não podem ser expostas no painel nem em logs.
- O painel e as rotas de conteúdo serão sempre validados no servidor.

## Próximos passos

O M0 fecha quando o primeiro PR passar por issue → ramo → PR → CI → revisão → merge. O M1 é o leitor (divisão de PDFs, rota de página e leitor móvel). Ver [`PLANO.md`](PLANO.md).
