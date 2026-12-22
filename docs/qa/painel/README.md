# Painel de administração — evidência de QA

Issue [#120](https://github.com/NDias17/libraryLaudi/issues/120).
Desenho em [`docs/design/painel.md`](../../design/painel.md).

Capturas feitas em Chrome headless contra a aplicação local, autenticadas com
contas de QA. A conta de developer usada nas capturas é temporária e foi
removida depois.

## Capturas

| Ficheiro | Papel | Largura | O que mostra |
| --- | --- | --- | --- |
| [`01-admin-desktop.png`](01-admin-desktop.png) | admin | 1440 | Compras por validar, Ebooks com falha/processamento, notificações e atalhos em duas colunas |
| [`02-admin-tablet.png`](02-admin-tablet.png) | admin | 1024 | Uma coluna, sem texto cortado nas tabelas |
| [`03-developer-desktop.png`](03-developer-desktop.png) | developer | 1440 | Fila, falhas, armazenamento e versões, sem widgets de compras ou notificações |
| [`04-admin-mobile.png`](04-admin-mobile.png) | admin | 390 | Tabelas empilhadas em etiqueta/valor, atalhos em marfim e sem scroll horizontal |
| [`05-admin-vazio-desktop.png`](05-admin-vazio-desktop.png) | admin | 1440 | Estados vazios das compras, Ebooks e notificações |

## Verificações

- Cabeçalho por papel: «Olá, <nome>» para admin e «Estado do sistema» para
  developer.
- `document.documentElement.scrollWidth === window.innerWidth` em 390, 1024 e
  1440 px; as tabelas também não têm scroll horizontal interno depois de
  empilhadas em mobile.
- Cartões de atalho com fundo marfim `#F9F5E9`, contorno areia `#EFDFC6`, ícone
  cacau `#513B2D` e texto escuro `#2A1C13`.
- Nenhuma captura contém o email da leitora usada para criar a compra.
- Nenhum placeholder «Loading…» visível nas capturas finais.
- Sem dados de leitoras nos widgets técnicos.

## Reproduzir

1. `php artisan migrate --seed` e `npm run build`.
2. Criar uma compra em `em_validacao` e Ebooks em `a_processar` e `falhou`.
3. Entrar em `/painel` com uma conta de cada papel e percorrer a página para os
   widgets lazy carregarem.
