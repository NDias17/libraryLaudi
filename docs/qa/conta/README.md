# A minha conta — evidência de QA

Capturas da implementação do #118, a partir da rota real `/dashboard`, com o
build de produção e dados reais da base SQLite local.

| Ficheiro | Ecrã |
| --- | --- |
| `01-leitora-mobile.png` | Leitora com ritmo, biblioteca, medalhas, notas e perfil (390×844) |
| `02-leitora-desktop.png` | A mesma página em desktop (1280×1000) |
| `03-staff-desktop.png` | Admin: só perfil e painel, sem ritmo, biblioteca ou notas |
| `04-vazia-mobile.png` | Leitora sem favoritos, notas nem medalhas |

## Dados de QA

- `leitor@laudi.test`: 7 dias de sequência, 23 de maior, 4/10 medalhas, um
  favorito publicado e uma nota; «Continuar a ler» aponta para o progresso real
  do livro `demo-m2`.
- `admin@laudi.test`: papel `admin`; recebe `rhythm`, `library` e `notes_count`
  a `null`.
- `qa-conta-vazia@laudi.test`: leitora criada para a captura, sem favoritos,
  notas, páginas lidas ou medalhas. Removida depois da captura.

## O que as capturas mostram

- O placeholder «A tua área de leitura será construída nos próximos marcos»
  desapareceu; a página tem saudação, ritmo e blocos com ligações reais.
- A biblioteca mostra o livro em curso com percentagem e contagem de favoritos
  publicados (rascunhos não entram na contagem).
- Sem dados, os blocos dizem «Ainda não tens favoritos», «Ainda sem medalhas» e
  «Ainda sem notas», com a ação seguinte.
- Staff não vê ritmo, biblioteca, medalhas nem notas — só perfil e painel.
- Estados vazios e indisponíveis usam a mesma moldura, para a página não mudar
  de estrutura quando um bloco falha.
- Sem scroll horizontal em 390 px (`scrollWidth` = 390) nem em 1280 px.

## Como foram geradas

- Chrome 158 headless via CDP; viewport 390×844 DPR 2 (mobile) e 1280×1000
  (desktop).
- `prefers-reduced-motion: reduce` emulado; a página não anima.
- Login pela interface real e sessões separadas por limpeza de cookies entre
  papéis.
- Captura de página inteira com `captureBeyondViewport`.
