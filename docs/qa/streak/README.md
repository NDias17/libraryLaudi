# Sequência, medalhas e celebração — evidência de QA

Capturas e registos das implementações da #108 (UI de sequência e medalhas) e da
#109 (validação da M5), a partir das rotas reais da aplicação
(`/minha-biblioteca`, `/dashboard`, `/biblioteca/medalhas`, `/leitor/...` e
`/painel/...`), com uma base SQLite de QA e o build de produção.

## Capturas da validação da M5 (#109)

| Ficheiro | Ecrã |
| --- | --- |
| `01-biblioteca-mobile.png` | Biblioteca com o cartão «O meu ritmo» em mobile (4 dias, folga usada, 6 medalhas) |
| `02-biblioteca-desktop.png` | Biblioteca com o cartão «O meu ritmo» em desktop |
| `03-dashboard-mobile.png` | Dashboard com resumo do ritmo em mobile |
| `04-dashboard-desktop.png` | Dashboard com resumo do ritmo em desktop |
| `05-medalhas-mobile.png` | Estante de medalhas em mobile (6 de 10) |
| `06-medalhas-desktop.png` | Estante de medalhas em desktop |
| `07-leitor-streak-mobile.png` | Chip de sequência no leitor depois da celebração (mobile) |
| `08-leitor-streak-desktop.png` | Chip de sequência no leitor depois da celebração (desktop) |
| `09-celebracao-mobile.png` | Celebração «Cinco dias» disparada pela resposta real de `/lida` (mobile) |
| `10-celebracao-desktop.png` | Celebração «Cinco dias» em desktop |
| `12-painel-admin.png` | Painel de controlo aberto pelo `admin` |
| `13-painel-regras-admin.png` | Regras de leitura editáveis pelo `admin` |
| `14-painel-regras-developer.png` | Regras de leitura em leitura simples pelo `developer` |
| `15-folga-oculta-pelo-painel.png` | Biblioteca da leitora com `show_grace = false`, sem a linha «Folga desta semana» |
| `16-sem-acesso-pagina-4.png` | Página 4 sem compra (`preview_pages = 3`): «Acesso não autorizado» |
| `17-celebracao-movimento-reduzido.png` | Celebração com `prefers-reduced-motion: reduce` (selo e confetti estáticos) |
| `18-leitor-movimento-reduzido.png` | Leitor em movimento reduzido depois de fechar a celebração |
| `19-outra-leitora-sem-sequencia.png` | Outra leitora («Ainda sem sequência», sem os dados da principal) |

Registos da mesma execução:

- `cenario.json` — utilizadores, ebook, sequência, páginas e medalhas do cenário.
- `resultados-browser.json` — 12 cenários, todos `PASS`, com o detalhe observado.

## Evidência anterior

| Ficheiro | Origem | Conteúdo |
| --- | --- | --- |
| `01-endpoint-real.json` | #106 | `/visivel` e `/lida` reais: página repetida e tempo insuficiente não contam; a 5.ª página distinta activa `today_counts` e a sequência. |
| `02-medalha-real.json` | #107 | Primeira página entrega «Primeira página» e «Primeiro livro»; a repetição devolve `new_medals: []`. |
| `11-dashboard-sem-sequencia.png` | #108 | Dashboard sem sequência: «Ainda sem sequência». |
| `02-painel-contagem-desktop.png` | #108 | Painel: contagem diária. |
| `03-painel-sequencia-desktop.png` | #108 | Painel: limiares das medalhas de sequência. |
| `04-painel-volume-desktop.png` | #108 | Painel: limiares das medalhas de volume. |
| `05-painel-guardado-desktop.png` | #108 | Painel: confirmação «Regras guardadas». |
| `06-painel-developer-leitura-desktop.png` | #108 | Painel: `developer` em modo de leitura. |

## Capturas em telemóvel físico

| Ficheiro | Ecrã |
| --- | --- |
| `fisico/01-biblioteca-android.jpeg` | Biblioteca em Android: 4 dias, «5+ de 5 páginas», folga usada e faixa de medalhas |
| `fisico/02-medalhas-android.jpeg` | Estante de medalhas no telemóvel: 6 de 10, com 136 páginas e folga «Usada» |
| `fisico/03-celebracao-android.jpeg` | Celebração «Cinco dias» depois de `/lida` na página 5, com o chip «5 dias» |

Capturas tiradas no Chrome Android, com o telemóvel ligado ao mesmo Wi-Fi e a
aplicação em `http://192.168.0.114:8001`. As imagens foram comprimidas pelo
WhatsApp.

## Dados de QA

- Leitora com sequência actual de 4 dias, maior de 23, 6 páginas lidas hoje
  (alvo de 5) e folga usada na segunda-feira.
- Seis medalhas conquistadas: primeira página, cinco dias, dez dias, vinte dias,
  primeiro livro e 100 páginas.
- Leitoras de celebração com 4 dias de sequência e 4 páginas lidas hoje; ao ler a
  quinta página, `/lida` devolve `new_medals` com «Cinco dias» e «Primeira
  página», e a folha aparece no leitor.
- As datas mostradas nas medalhas foram geradas a partir de `earned_at` real.
- O cenário é recriado com `migrate:fresh` antes de cada execução porque cada
  medalha só é celebrada uma vez.

## O que foi validado e vê-se nas capturas

- O cartão mostra «5+ de 5 páginas» em vez de «6 de 5» quando o alvo é
  ultrapassado.
- Sem sequência, o cartão mostra «Ainda sem sequência» e «—» para a maior
  sequência, em vez de «0 dias seguidos».
- A folga usada mostra o dia da semana («Usada na segunda-feira»), não «Usada
  esta semana».
- A faixa de medalhas mantém a ordem do desenho: primeira página, cinco dias,
  dez dias, vinte dias, trinta dias, sessenta dias, cem dias, primeiro livro,
  100 páginas e 500 páginas.
- A celebração prende o foco no diálogo, começa no título e devolve o foco ao
  leitor ao fechar; com movimento reduzido, as animações ficam em `none`.
- A regra `show_grace` do painel controla apenas a apresentação da folga na
  biblioteca; o cálculo da sequência não muda.
- O `developer` não tem botão «Guardar regras» e os campos estão desactivados.

## Como foram geradas

- Chrome 1255 via Playwright; viewport 390×844 DPR 2 (mobile) e 1280×1000
  (desktop).
- `prefers-reduced-motion: reduce` foi emulado numa das passagens para provar que
  a folha continua visível e o foco continua correto sem animação.
- O login foi feito pela interface real; nenhuma captura usa um componente
  isolado ou uma medalha de exemplo.
- O guião `scripts/qa/streak-browser.cjs` cria o cenário com
  `scripts/qa/streak-seed.php` e escreve `resultados-browser.json`.
