# Auditoria de fidelidade visual — #226

Evidência de browser da auditoria aos artboards finais da ronda 1 e ronda 2 do
redesign.

## Âmbito

- Autenticação: `Entrada`, `EntradaReg`, `Tel_login`, `Tel_registo`,
  `Tel_recuperar`, `Tel_verificar`, `Dialogos`, `Dlgconfirmar`.
- Leitor: `Leitor`, `LeitorSel`, `LeitorNota`, `LeitorVer`, `LeitorCtrl`,
  `LeitorFim` e variantes móveis (`Tel*`).
- Compra e estados: `Compra2`, `CompraTel`, comprovativo e estados da compra.
- Conta: `Inicio`, `Biblioteca`, `Notas`, `Cupoes`, `Medalhas`, `Perfil`
  (desktop e mobile), incluindo estados vazios, modais e cupões.
- Público: landing, catálogo, detalhe do Ebook, termos, privacidade e 404.

## Evidência

- `resultados-browser.json`: 72/72 verificações passaram (desktop 1280×900 e
  mobile 390×844), sem overflow horizontal, sem violações axe WCAG 2 A/AA e
  sem erros JavaScript.
- Capturas desta pasta: autenticação, público e área de conta.
- `../compra-leitor/`: compra e leitor (HUD, controlos, selecção, editor de
  nota, nota guardada, celebração, fim do livro, erro de rede, degustação e
  estados de compra), com `resultados-browser.json` 36/36 PASS.

## Fluxos verificados em browser

- Login, registo e recuperação de palavra-passe em desktop e mobile.
- Leitor: virar páginas (setas, botões e deslizar), vista contínua, controlos
  (Início/Actual/Fim, reduzir/ajustar/ampliar), notas do livro, criar/editar/
  apagar nota de página e marcador, selecção de texto e celebração de medalha.
- Compra: estados aguarda comprovativo, em validação, aprovada, rejeitada e
  cancelada; upload inválido/válido, cancelamento com confirmação e foco.
- Conta: filtros de notas, modal de editar/apagar nota, copiar código de cupão,
  estados de cupão, separadores da biblioteca e modal de eliminar conta.
- Público: landing, catálogo, detalhe do Ebook, termos, privacidade e 404.

## Comandos

```bash
npm run lint
npm run format:check
npm run typecheck
npm run build
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G --no-progress
php -d memory_limit=1G vendor/bin/phpunit
QA_BASE_URL=http://127.0.0.1:8177 node scripts/qa/purchase-reader-browser.cjs
```

## Emails

Layout de marca Laudi Maison aplicado aos sete emails transaccionais (fundo
`#F6F2F5`, cartão branco de 560 px com raio 20 px, cabeçalho `#FFE4EC` com
marca, botão pílula `#C2185B` e rodapé em português). Evidência em
`emails/`:

- `01-verificacao.png` — Confirma o teu endereço de email
- `02-redefinir.png` — Redefine a tua palavra-passe
- `03-compra-criada.png` — A tua compra foi criada — [código]
- `04-comprovativo.png` — Novo comprovativo para revisão
- `05-compra-aprovada.png` — Compra aprovada — [código]
- `06-compra-rejeitada.png` — Compra rejeitada — [código]
- `07-cupao.png` — Tens um novo cupão Laudi Maison

## Decisões de produto mantidas

- Landing mantém as secções de avaliações e CTA final e os campos editáveis do
  painel, conforme decisão pendente no handoff do designer.
- Preços não validados mostram «Preço a confirmar».
- O texto legal provisório mantém a nota de conteúdo em preparação.
