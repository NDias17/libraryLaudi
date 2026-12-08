# Streak, medalhas e celebração — evidência de QA

Capturas da implementação da #108, a partir das rotas reais da aplicação
(`/minha-biblioteca`, `/dashboard`, `/biblioteca/medalhas` e `/leitor/...`) com
dados de QA numa base SQLite e o build de produção.

| Ficheiro | Ecrã |
| --- | --- |
| `01-biblioteca-mobile.png` | Biblioteca com o cartão «O meu ritmo» em mobile |
| `02-biblioteca-desktop.png` | Biblioteca com o cartão «O meu ritmo» em desktop |
| `03-dashboard-mobile.png` | Dashboard com resumo do ritmo em mobile |
| `04-dashboard-desktop.png` | Dashboard com resumo do ritmo em desktop |
| `05-medalhas-mobile.png` | Estante de medalhas em mobile |
| `06-medalhas-desktop.png` | Estante de medalhas em desktop |
| `07-leitor-streak-mobile.png` | Chip de sequência e toast de página contada no leitor |
| `08-leitor-streak-desktop.png` | Chip de sequência no leitor em desktop |
| `09-celebracao-mobile.png` | Celebração de medalha em mobile, disparada pela resposta real de `/lida` |
| `10-celebracao-desktop.png` | Celebração de medalha em desktop, disparada pela resposta real de `/lida` |
| `11-dashboard-sem-sequencia.png` | Estado sem sequência: «Ainda sem sequência» e folga «Guardada» |

## Dados de QA

- Leitora com sequência actual de 7 dias, maior de 23, 6 páginas lidas hoje e
  folga usada na segunda-feira.
- Quatro medalhas conquistadas: primeira página, cinco dias, primeiro livro e
  100 páginas.
- Leitora de celebração com 4 dias de sequência e 4 páginas lidas hoje; ao ler a
  quinta página, `/lida` devolve `new_medals` com «Cinco dias» e «Primeira
  página», e a folha aparece no leitor.
- As datas mostradas nas medalhas foram geradas a partir de `earned_at` real.

## O que foi corrigido e se vê nas capturas

- O cartão mostra «5+ de 5 páginas» em vez de «6 de 5» quando o alvo é
  ultrapassado; o `aria-valuenow` acompanha o valor limitado.
- Sem sequência, o cartão mostra «Ainda sem sequência» e «—» para a maior
  sequência, em vez de «0 dias seguidos».
- A folga usada mostra o dia da semana («Usada na segunda-feira»), não «Usada
  esta semana».
- A faixa de medalhas mantém a ordem do desenho: primeira página, cinco dias,
  dez dias (a seguir), primeiro livro e 100 páginas. «Dez dias» já não aparece
  depois das medalhas de volume.
- O toast só aparece quando `counted` é `true`; uma página ignorada não mostra
  confirmação falsa.
- O toast não se sobrepõe à folha de celebração.
- A celebração prende o foco no diálogo e devolve-o ao leitor ao fechar.

## Como foram geradas

- Chrome 158 headless via Playwright; viewport 390×844 DPR 2 (mobile) e
  1280×1000 (desktop).
- `prefers-reduced-motion: reduce` foi emulado nas capturas para evitar apanhar
  a animação de entrada a meio; a folha de celebração e o toast continuam
  visíveis.
- O login foi feito pela interface real; nenhuma captura usa um componente
  isolado ou uma medalha de exemplo.
- O chip e o toast foram capturados depois de o leitor estar visível durante
  `seconds_per_page` e de `/visivel` + `/lida` responderem.

---

## Validação da #109 (2026-12-08)

Nova execução da M5, com o build atual, SSR e dados de QA em SQLite. Mobile foi
emulado com Playwright (390×844, DPR 2); não há captura em telemóvel físico.

| Ficheiro | Ecrã / verificação |
| --- | --- |
| `12-dashboard-mobile.png` / `12-dashboard-desktop.png` | Streak 7/23, `5+ de 5`, folga usada na segunda-feira e faixa de medalhas |
| `13-biblioteca-mobile.png` / `13-biblioteca-desktop.png` | Cartão «O meu ritmo» na biblioteca |
| `14-medalhas-mobile.png` / `14-medalhas-desktop.png` | Estante de medalhas na ordem do desenho, sem erro 500 |
| `15-leitor-streak-mobile.png` / `15-leitor-streak-desktop.png` | Chip de sequência no leitor |
| `16-celebracao-mobile.png` | Celebração real ao ler a 5.ª página, sem mock |
| `17-sem-sequencia-dashboard.png` | «Ainda sem sequência», maior `—` e folga «Guardada» |
| `17-celebracao-reduced-mobile.png` | Celebração com `prefers-reduced-motion`, `animation-name: none` |
| `18-outra-leitora-dashboard.png` | Outra leitora sem acesso ao ritmo da QA Leitora |
| `19-admin-dashboard.png` | Admin sem dados pessoais de leitura |
| `20-developer-dashboard.png` | Developer sem dados pessoais de leitura |
| `acesso.json` | Preview 200, página sem compra 403, compra aprovada 200 |
| `lida.json` | `counted=true` na primeira, `false` em duplicado e sem marcador |

A matriz e os resultados completos estão em [`../../m5-validation.md`](../../m5-validation.md).