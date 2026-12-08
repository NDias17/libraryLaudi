# Validação da M5 — streak, folga e medalhas

Data: 2026-12-08. Ramo: `chore/109-validar-streak`.

## Âmbito e ambiente

Validação da M5 ponta a ponta em ambiente local, com dados de QA em SQLite e o
build de produção (`npm run build`). O servidor usa `scripts/evidence-router.php`
(gzip/cache) e o SSR foi executado em `127.0.0.1:13715`. Não há captura em
telemóvel físico disponível; mobile foi emulado com Chrome/Playwright a
390×844, DPR 2. Desktop usa 1280×1000, DPR 2. Não foram usados dados pessoais
reais.

## Matriz de validação

| Cenário | Como foi validado | Resultado |
| --- | --- | --- |
| Sequência ativa | `qa@laudi.local`: streak 7/23, 6 páginas hoje, folga usada na segunda-feira | Dashboard, biblioteca e estante mostram 7 dias, maior 23, `5+ de 5` e a folga com o dia da semana. **OK** (`12-dashboard-*`, `13-biblioteca-*`, `14-medalhas-*`) |
| Sem sequência | `qa-sem@laudi.local`, sem `PageRead` nem `Streak` | «Ainda sem sequência», maior `—`, `0 de 5`, folga «Guardada». **OK** (`17-sem-sequencia-dashboard.png`) |
| Celebração real | `qa-celebracao@laudi.local`: streak 4 e 4 páginas hoje; leitura da 5.ª | `/lida` devolveu `counted=true` e `new_medals` com «Cinco dias» e «Primeira página»; a folha abriu no leitor, com foco preso e retorno. **OK** (`16-celebracao-mobile.png`) |
| Movimento reduzido | Nova leitora com o mesmo marco, `prefers-reduced-motion: reduce` | A folha abre sem animação (`animation-name: none`). **OK** (`17-celebracao-reduced-mobile.png`) |
| Repetição/intervalo/marcador | `POST /lida` na página 7, repetida e sem marcador | Primeira: `counted=true`; repetida: `counted=false`; sem marcador: `counted=false`. Não há toast/duplicação. **OK** (`lida.json`) |
| Acesso ao conteúdo | Visitante, leitora com compra e outra leitora sem compra | Preview (página 1) devolve 200; página 3 devolve 403 sem compra e 200 com compra aprovada. **OK** (`acesso.json`) |
| Dia civil | `PageRead::dayFor` com fuso `Africa/Luanda` | O dia é calculado em Luanda, não no fuso do dispositivo. **OK** (`PageReadTest`) |
| Folga semanal | `last_grace_day` na segunda-feira da semana ISO | A folga aparece como usada com o dia; a segunda falha só usa uma folga por semana; uma falha maior reinicia a sequência. **OK** (`StreakTracker` e testes) |
| Isolamento | Outra leitora, admin e developer | Outra leitora vê o estado vazio; admin/developer recebem `rhythm = null`; ninguém vê a sequência de outro. **OK** (`18-outra-leitora-*`, `19-admin-*`, `20-developer-*`) |
| Regras do painel | `ReadingSetting` e `ReadingRules` | `pages_per_day`, `seconds_per_page`, folga e `show_grace` são lidos com fallback e aplicação pendente. **OK** (`ReadingRulesTest`) |
| Acessibilidade da celebração | Título inicial, Tab/Shift+Tab, Escape e foco de regresso | O título não escapa, `tabindex=-1` é excluído e o foco volta ao leitor. **OK** (`MedalCelebration`) |

## Verificação automática

```bash
php artisan test --filter="RhythmUiTest|ReadingRulesTest|PageReadTest|MedalAwardTest|SeoTest|RhythmPresenter|StreakTracker"
# 45 testes, 326 asserções: PASS
```

A suite completa teve 408 testes: **392 passaram**, 14 ficaram skipped e 2
falharam apenas por asserções de caminho com separador Windows (`\` vs `/`) em
`EbookModelTest` e `PurchaseModelTest`. Essas duas asserções não indicam erro de
funcionalidade nem de acesso; o CI Linux mantém a suite verde. Fica registado
como limitação da execução local em Windows, sem alteração de comportamento.

## Evidência

As capturas estão em [`qa/streak/`](qa/streak/README.md). As mais relevantes:

- `12-dashboard-mobile.png` / `12-dashboard-desktop.png`: sequência, folga e faixa de medalhas.
- `14-medalhas-mobile.png` / `14-medalhas-desktop.png`: estante completa e isolada por leitora.
- `16-celebracao-mobile.png`: celebração disparada pela resposta real de `/lida`.
- `17-sem-sequencia-dashboard.png`: estado vazio e folga guardada.
- `17-celebracao-reduced-mobile.png`: celebração com movimento reduzido.
- `18-outra-leitora-dashboard.png`, `19-admin-dashboard.png`, `20-developer-dashboard.png`: isolamento e ausência de dados pessoais de leitura.
- `acesso.json`: códigos HTTP de preview/compra/sem compra.
- `lida.json`: `counted=true`, `false` em duplicado e `false` sem marcador.

## Bloqueios e defeitos

Não foram encontrados bloqueios funcionais na M5. As duas falhas de caminho
Windows ficam registadas acima; não foram convertidas em defeito de produto,
pois são específicas das asserções locais e não ocorrem no CI Linux.
