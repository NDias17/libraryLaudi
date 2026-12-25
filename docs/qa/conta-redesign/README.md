# Autenticação e área de conta — evidência da #191

Aplicação real com build de produção, SQLite dedicado de QA e Chromium headless.
Todas as contas, livros, notas e cupões são fictícios.

O resultado de cada verificação está em [`resultados-browser.json`](resultados-browser.json),
escrito por [`scripts/qa/account-browser.cjs`](../../../scripts/qa/account-browser.cjs).

## Capturas

Cada ecrã existe em `-mobile` (390×844) e `-desktop` (1280×900).

| Ficheiros | Ecrã |
| --- | --- |
| `auth-entrar`, `auth-entrar-erro`, `auth-criar-conta` | Entrar (com e sem erro) e criar conta |
| `auth-recuperar`, `auth-redefinir` | Recuperar e redefinir palavra-passe |
| `auth-verificar-email`, `auth-confirmar-palavra-passe` | Verificar email e confirmar palavra-passe |
| `conta`, `biblioteca`, `medalhas`, `notas`, `cupoes`, `perfil` | Área da leitora com dados |
| `conta-vazio`, `biblioteca-vazio`, `medalhas-vazio`, `notas-vazio`, `cupoes-vazio` | Estados vazios |
| `nota-editar`, `perfil-eliminar` | Diálogos |
| `conta-admin`, `conta-developer` | Capturas históricas da conta de staff antes da entrada directa no `/painel` (o script actual captura o login directo no painel) |
| `painel-admin`, `painel-developer` | Painel aberto a partir da navegação (o redesign do painel é da #193) |

## O que o script verifica

- **Navegação:** itens e ordem por papel, item actual, sem links repetidos, alvos de pelo menos 44 px e uma só navegação visível.
- **Papéis:** admin e developer entram directamente em `/painel` a partir do login, têm Perfil próprio em `/painel/profile`, recebem 403 nas páginas de leitora e abrem o painel por âncora nativa a partir da landing.
- **Acessibilidade:** axe-core (WCAG 2.0/2.1 A e AA) em todos os ecrãs capturados, excepto o painel; skip link nas seis páginas de autenticação e na conta; Escape fecha o diálogo de eliminação.
- **Layout:** sem overflow horizontal a 390 e 1280 px, e a 320 px nas páginas da leitora.
- **Movimento:** nenhuma animação activa no `/dashboard` com `prefers-reduced-motion`.
- **Breadcrumbs:** um só trilho por página, com ligação à conta e página actual.
- **Avisos:** o aviso depois de guardar uma nota não tapa a barra inferior.
- **Fluxos:** erro de login em português, edição de nota e fim de sessão.

O axe não substitui uma revisão com leitor de ecrã nem testes com utilizadoras; ambos ficam para a #196.

## Como repetir

`playwright` e `axe-core` não são dependências do projecto; o segundo comando instala-os sem alterar o `package.json`.

```bash
npm run build
npm install --no-save playwright axe-core

export APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-conta.sqlite
export APP_URL=http://127.0.0.1:8191 SESSION_DRIVER=file CACHE_STORE=file
touch database/qa-conta.sqlite
php artisan migrate:fresh --force
php scripts/qa/account-seed.php

# Noutro terminal, com as mesmas variáveis e o caminho absoluto da base:
DB_DATABASE="$PWD/database/qa-conta.sqlite" PHP_CLI_SERVER_WORKERS=6 \
  php -S 127.0.0.1:8191 -t public scripts/evidence-router.php

node scripts/qa/account-browser.cjs
```

O script edita uma nota; volta a correr `migrate:fresh` e o seed para partir do mesmo estado.
