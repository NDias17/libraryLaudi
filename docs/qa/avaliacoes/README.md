# Avaliações — evidências reais

Capturas do fluxo de avaliações com dados de teste fictícios, servidos por build de produção e autenticados com contas reais do ambiente local (Playwright + Chromium headless).

| Ficheiro | Estado |
| --- | --- |
| `01-lista-mobile.png` | Leitora elegível, lista com média `4,5 · 2 avaliações`, selo «Compra verificada», primeiro nome público e botão de edição. |
| `02-formulario-mobile.png` | Formulário de edição com estrelas por teclado, contador de caracteres e aviso do nome público. |
| `03-inelegivel-mobile.png` | Leitora sem compra nem `PageRead`: mensagem «Lê uma amostra ou compra este Ebook para poderes avaliar.». |
| `04-oculta-motivo-mobile.png` | Autora de uma avaliação oculta: estado «Oculta pelo painel» e motivo visível; a avaliação não entra na lista pública. |
| `05-vazio-mobile.png` | Ebook sem avaliações: «Ainda não há avaliações para este Ebook.», sem média zero. |
| `06-painel-admin-desktop.png` | Painel do admin: estado (`Visível`/`Oculta`), nome completo, motivo (coluna ocultável) e acções de ocultar/repor na linha (uso interno de moderação). |
| `07-painel-developer-desktop.png` | Painel do developer: apenas avaliações públicas, primeiro nome, sem motivo, estado nem acções de moderação. |
| `08-foco-teclado-mobile.png` | Formulário com o selector de estrelas; a opção 4 está selecionada e focada por teclado, com anel de foco visível. |

O nome completo no painel é restrito à moderação administrativa; a apresentação pública usa apenas o primeiro segmento do nome.

## Acessibilidade

O guião `scripts/qa/reviews-a11y.cjs` verifica, na aplicação real, que o selector de estrelas é alcançável por Tab/Shift+Tab, que as setas movem o foco e que o indicador acompanha a opção focada (inclusive selecionada). Escreve `acessibilidade.json` e a captura `08-foco-teclado-mobile.png`.

Pré-requisitos: `npm run build` e a aplicação servida com a base das capturas (`leitora@laudi.test` / `password`).

```sh
node scripts/qa/reviews-a11y.cjs
```
