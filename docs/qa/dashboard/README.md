# «A minha conta» — evidências reais

Capturas do `/dashboard` autenticado, com build de produção e dados de teste fictícios (SQLite local, `php artisan serve`). Geradas com Playwright + Chromium headless a partir de contas reais criadas no ambiente de validação.

| Ficheiro | Estado |
| --- | --- |
| [`01-conta-mobile.png`](01-conta-mobile.png) | Leitora com 1 livro, leitura em curso na página 3 de 12 e 2 notas; 390×844, DPR 2. |
| [`02-conta-desktop.png`](02-conta-desktop.png) | A mesma leitora, 1280×1000: ritmo, biblioteca, notas, medalhas e perfil lado a lado. |
| [`03-admin-desktop.png`](03-admin-desktop.png) | Admin: sem blocos pessoais, com o cartão «Painel de administração» e sem ritmo. |

Os emails, nomes e livros são fictícios. A página privada mantém `noindex, nofollow` no HTML inicial, verificado em `tests/Feature/DashboardTest.php`.
