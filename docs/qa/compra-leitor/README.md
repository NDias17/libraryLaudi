# Página de compra e leitor — evidência da #192

Aplicação real com build de produção, SQLite dedicado de QA e Chromium headless.
Contas, livros, compras, cupões, notas e dados de pagamento são fictícios.

O resultado de cada verificação está em [`resultados-browser.json`](resultados-browser.json),
escrito por [`scripts/qa/purchase-reader-browser.cjs`](../../../scripts/qa/purchase-reader-browser.cjs).

## Capturas

Cada ecrã existe em `-mobile` (390×844) e `-desktop` (1280×900).

| Ficheiros | Ecrã |
| --- | --- |
| `compra-aguarda`, `compra-em-validacao`, `compra-aprovada`, `compra-rejeitada`, `compra-cancelada` | Um por estado da compra |
| `compra-upload-escolhido`, `compra-upload-erro`, `compra-upload-sucesso` | Envio do comprovativo |
| `compra-cancelar`, `compra-cancelar-cupao` | Aviso de cancelamento, sem e com cupão |
| `leitor-hud` | Título do Ebook e sequência no HUD |
| `leitor-notas-realces`, `leitor-notas-lista` | As quatro cores de nota na página e na lista |
| `leitor-seleccao`, `leitor-nota-editor` | Selecção de texto e editor de nota |
| `leitor-controlos` | Controlos do leitor |
| `leitor-celebracao`, `leitor-fim` | Medalha conquistada e fim do livro |
| `leitor-amostra`, `leitor-sem-acesso`, `leitor-erro` | Fim da amostra, página sem acesso e falha de carregamento |

## O que o script verifica

- **Estados da compra:** upload só em «Aguarda comprovativo» e «Rejeitada»; cancelar só antes da decisão final; «Ler Ebook» só na compra aprovada.
- **Upload:** clicar na zona de envio abre o selector; um ficheiro inválido mostra o erro junto do campo; um PDF passa a compra para validação.
- **Cancelamento:** `alertdialog` com os textos do desenho, foco inicial em «Manter compra», Escape devolve o foco, aviso de perda do cupão e cancelamento efectivo.
- **Leitor:** título no HUD, cores Rosa, Pêssego, Framboesa e Ameixa, criação de nota a partir da selecção, celebração disparada por leitura real, fim do livro e bloqueio (403) fora da amostra.
- **Acessibilidade e layout:** axe-core (WCAG 2.0/2.1 A e AA) e ausência de overflow horizontal em todos os ecrãs capturados, excepto `leitor-notas-realces` e `compra-upload-escolhido`, que são só imagem.

O axe não substitui uma revisão com leitor de ecrã nem testes em dispositivos físicos.

## Como repetir

`playwright` e `axe-core` não são dependências do projecto; o segundo comando instala-os sem alterar o `package.json`.

```bash
npm run build
npm install --no-save playwright axe-core

export APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-compra.sqlite
export APP_URL=http://127.0.0.1:8192 SESSION_DRIVER=file CACHE_STORE=file
export QUEUE_CONNECTION=sync MAIL_MAILER=array
export PURCHASE_PAYMENT_BANK_NAME="Banco QA" PURCHASE_PAYMENT_ACCOUNT_NAME="Conta fictícia QA"
export PURCHASE_PAYMENT_IBAN="AO06 0000 0000 0000 0000 0000 0" PURCHASE_PAYMENT_PHONE="900 000 000"
touch database/qa-compra.sqlite
php artisan migrate:fresh --force
php scripts/qa/purchase-reader-seed.php

# Noutro terminal, com as mesmas variáveis e o caminho absoluto da base:
DB_DATABASE="$PWD/database/qa-compra.sqlite" PHP_CLI_SERVER_WORKERS=6 \
  php -S 127.0.0.1:8192 -t public scripts/evidence-router.php

node scripts/qa/purchase-reader-browser.cjs
```

O script altera compras, notas e progresso; volta a correr `migrate:fresh` e o seed antes de repetir.
