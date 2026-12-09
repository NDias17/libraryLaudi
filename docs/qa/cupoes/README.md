# Cupões — evidência de QA da #138

> Issue: [#138](https://github.com/NDias17/libraryLaudi/issues/138) · Data: 2026-12-09
> Aplicação real, build de produção, SQLite de QA e browser Chromium.

Evidência da emissão de cupões, das regras no painel, da carteira do leitor e da
notificação. Os dados são fictícios e dizem «QA» no título ou na capa; não há
preços, contactos ou copy da Laura inventados.

## Capturas

| Ficheiro | Ecrã / estado |
| --- | --- |
| `01-regras-admin-desktop.png` | `admin` edita as regras de 5, 10 e 20 dias; 30/60/100 vazias e inactivas |
| `02-regras-admin-mobile.png` | A mesma página a 390 px, sem scroll horizontal |
| `03-regras-developer-desktop.png` | `developer` vê os valores, campos desactivados e sem «Guardar regras» |
| `04-carteira-mobile.png` | Carteira a 390 px: novidade, disponível, reservado e histórico |
| `05-carteira-desktop.png` | A mesma carteira a 1280 px |
| `06-dashboard-cupoes-mobile.png` | Cartão «Os meus cupões» em «A minha conta» |
| `07-dashboard-cupoes-desktop.png` | O mesmo cartão em desktop |
| `08-email-cupao.png` | Email real renderizado pelo `CouponIssued` |
| `09-ebook-legado-por-classificar.png` | Ebooks: rascunho legado com o estado «Por classificar» |
| `10-classificar-legado.png` | Acção «Classificar para cupões» com as duas opções |

A carteira mostra os códigos e os estados `Disponível`, `Reservado`, `Usado`,
`Expirado` e «Já tens este Ebook». A notificação in-app aparece no máximo cinco de cada vez e só as notificações
apresentadas são marcadas como lidas; as restantes ficam para a visita
seguinte. O email é independente.

A emissão é uma fotografia da publicação: regras, medalhas e compras ficam no
`coupon_snapshot` e o job usa esse snapshot, não o estado no momento em que a
fila corre. Republicar retoma uma emissão pendente; despublicar antes do worker
executar não a perde.

Os Ebooks publicados antes da M6 ficam já processados (sem cupões
retroactivos). Os rascunhos legados ficam «Por classificar»: sem histórico não
se distingue um rascunho nunca publicado de um Ebook publicado e despublicado
antes da M6.

O admin decide no painel:

- **Já foi publicado antes da M6** → não emite cupões;
- **Nunca foi publicado** → emite na primeira publicação.

A publicação fica bloqueada enquanto o Ebook legado estiver «Por classificar».

## Resultados

| Verificação | Resultado |
| --- | --- |
| Matriz de browser | **8/8 PASS** — [`resultados-browser.json`](resultados-browser.json) |
| Testes de cupões | **24 testes, 200 asserções** |
| Suite completa | **488 testes, 474 passados, 14 skipped** |
| Pint / PHPStan / ESLint / Prettier / TypeScript / build | Verdes |

Os testes cobrem, além da UI: elegibilidade pela medalha mais alta, exclusão de
quem já tem o Ebook, idempotência, regras inactivas e medalhas de volume,
validade a partir da primeira publicação, regras admin/developer, estados da
carteira, isolamento entre leitoras, inbox e email.

## Como foi gerado

```bash
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa.sqlite \
  php artisan migrate --force
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa.sqlite \
  APP_URL=http://127.0.0.1:8127 php scripts/qa/coupons-seed.php

APP_URL=http://127.0.0.1:8127 DB_CONNECTION=sqlite \
  DB_DATABASE=database/qa.sqlite \
  php -S 127.0.0.1:8127 -t public scripts/evidence-router.php

M6_BASE_URL=http://127.0.0.1:8127 node scripts/qa/coupons-browser.cjs
```

O `coupons-seed.php` é fail-closed e usa o mesmo `QaDatabaseGuard` do cenário da
M7: só escreve em `database/qa*.sqlite`, em `local`/`testing`, e recusa
symlinks. As capas são geradas localmente com GD.

O email foi renderizado a partir da classe real `CouponIssued` para
`leitor@laudi.test` e capturado com Chromium; não é um mockup.

## Limitações

- Capturas mobile em Chromium headless a 390 px, não em telemóvel físico.
- O trabalho da aplicação de cupões à compra fica na #139; a carteira mostra
  «Ver Ebook» e, para reservados, «Ver compra».
- O painel usa a identidade neutra do Filament; a carteira e o dashboard usam os
  tokens do leitor.
- A entrega da notificação em produção depende da fila (`QUEUE_CONNECTION`);
  o seed usa `notifyNow` para a evidência.
