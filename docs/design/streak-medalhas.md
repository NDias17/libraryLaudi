# Streak, medalhas e celebração — especificação de design

> Issue: [#104](https://github.com/NDias17/libraryLaudi/issues/104) · Marco: M5 · Estado: pronto para revisão
> Fonte visual: composições HTML em [`streak-medalhas/src/screens.html`](streak-medalhas/src/screens.html) e exportações em [`streak-medalhas/`](streak-medalhas/).
> Tokens: [`streak-medalhas-tokens.md`](streak-medalhas-tokens.md), extensão de [`leitor-mobile-tokens.md`](leitor-mobile-tokens.md).
> Regras de produto: [`PLANO.md`](../../PLANO.md), secções 3.6, 3.10 e 4.

## 1. Objetivo

Definir a experiência de sequência de leitura, folga semanal, medalhas e celebração antes da implementação da M5. O documento fecha as decisões de interacção, os estados, a copy, a configuração do painel e a fronteira de privacidade que faltavam às regras do `PLANO.md`.

A implementação, os modelos, os endpoints e os testes ficam nas issues #105–#109. Cupões (M6), avaliações (M6) e partilha pública de medalhas estão fora do âmbito.

## 2. Princípios

1. **O ritmo serve a leitura, não o contrário.** A interface mostra o ritmo sem competir com o livro.
2. **Sem culpa.** Perder uma sequência não é uma falha pessoal. Nunca usar «perdeste», «falhaste», «não quebres» ou contagens decrescentes em tom de aviso.
3. **Privacidade por desenho.** Páginas, sequências e medalhas são dados pessoais. Não há ranking, comparação, partilha pública nem listagem no painel.
4. **Discreto no leitor.** O leitor mostra um chip e uma confirmação breve; o detalhe vive na biblioteca e no painel de controlos.
5. **Quatro cores.** Marfim, areia, cacau e escuro. Nenhum dourado, vermelho, verde ou cinzento.
6. **Explicável.** O leitor consegue responder a «porque é que hoje conta?», «porque é que a folga foi usada?» e «o que falta para a próxima medalha?».
7. **Mobile-first e telemóvel de gama baixa.** Sem biblioteca de animação, sem imagens pesadas, sem polling.
8. **Movimento opcional.** `prefers-reduced-motion` remove animações e mantém toda a informação.

## 3. Âmbito aprovado

- Registo de páginas lidas com tempo mínimo visível, páginas distintas por dia e protecção contra folhear.
- Dia segundo `Africa/Luanda`; semana de segunda a domingo.
- Sequência actual, maior sequência e folga automática semanal.
- Medalhas de sequência (5, 10, 20, 30, 60 e 100 dias) e de volume (primeira página, primeiro livro, 100 e 500 páginas).
- Ritmo na biblioteca, no leitor, no dashboard e numa página própria de medalhas.
- Celebração de medalha em folha compacta, sem tom de culpa e com movimento reduzido.
- Painel de regras com páginas por dia, segundos por página, folga e limiares das medalhas.
- Estados vazio, activo, folga usada, medalha ganha, erro e carregamento.
- Acessibilidade, copy e privacidade.

Fora do âmbito: implementação, modelos, endpoints, cupões, avaliações, ranking, partilha por email/redes, notificações push, moeda virtual, compra de folgas e personalização de ícones por parte da Laura.

## 4. Regras de contagem

### 4.1 O que conta como página lida

Uma página conta quando:

1. O leitor está autenticado.
2. Tem direito à página: compra aprovada ou página dentro de `preview_pages`.
3. A página fica visível, pelo menos, `seconds_per_page` segundos (por omissão 5), com pelo menos 60% da área da página no ecrã.
4. O servidor aceita o registo: deduplica `(leitor, ebook, página, dia)` e aplica o intervalo mínimo entre registos.

Decisões:

- **Páginas de degustação contam** para o dia, a sequência e o volume. A conclusão de um livro só conta quando o livro completo é concluído.
- **A mesma página só conta uma vez por dia.** Noutro dia, conta novamente para o volume (ver 4.4).
- **O contador começa quando a página fica visível.** Mudar de página antes do limiar reinicia o contador; a página anterior não conta.
- **Segundo plano não conta.** `visibilitychange` e perda de foco pausam o contador.
- **O cliente não inventa o progresso.** O número mostrado vem da resposta do servidor; não há incremento optimista.
- **Throttling:** o servidor aceita no máximo um `PageRead` por leitor em cada `seconds_per_page` segundos, independentemente do livro ou do separador. Pedidos demasiado próximos são ignorados sem erro visível. Isto protege contra folhear, múltiplos separadores e pedidos em paralelo.
- **O servidor não prova biometricamente a visibilidade.** O cliente envia o sinal depois do tempo visível; o servidor impõe deduplicação, intervalo mínimo e limite de pedidos. O risco residual está registado na secção 13.
- **Falha de rede não bloqueia a leitura.** O leitor continua a ler; se o registo falhar, o cliente pode tentar novamente enquanto a página estiver visível. Não há fila offline na v1.
- **Sem contagem retroactiva.** Abrir uma página antiga não cria registos de dias anteriores.

Contrato de resposta (para #106):

```json
{
  "pages_today": 3,
  "pages_target": 5,
  "today_counts": false,
  "current_streak": 7,
  "longest_streak": 23,
  "grace": { "available": true, "used_week": null },
  "new_medals": []
}
```

Campos:

- `pages_today`: páginas distintas contadas hoje.
- `pages_target`: valor actual de `pages_per_day`.
- `today_counts`: `true` quando `pages_today >= pages_target`, ou seja, quando o dia de hoje já conta para a sequência. É um booleano de apresentação: não substitui `current_streak` nem indica que a sequência foi recalculada.
- `current_streak` / `longest_streak`: sequência actual e máxima, já calculadas no servidor.
- `grace`: estado da folga da semana; `used_week` é `null` ou o dia em que foi consumida.
- `new_medals`: medalhas atribuídas nesta resposta; vazio quando não há nenhuma.

Quando `current_streak` é `0`, a UI mostra a folga como «Guardada», mesmo que `grace.available` seja `true`: não há sequência para proteger.

### 4.2 Dia de Luanda

- O dia é calculado no servidor com o fuso `Africa/Luanda` (UTC+1, sem horário de verão).
- O dia vai das 00:00:00 às 23:59:59 de Luanda.
- A semana da folga é a semana ISO: segunda 00:00 a domingo 23:59:59 de Luanda.
- O cliente não calcula o dia com o relógio local; mostra o resultado do servidor.
- Uma página aceite depois da meia-noite conta para o novo dia, mesmo que o contador tenha começado antes.
- À meia-noite, o progresso de «hoje» reinicia sem toast nem interrupção da leitura.

### 4.3 Dia lido e sequência

- **Dia lido:** dia com pelo menos `pages_per_day` páginas distintas (por omissão 5).
- **Sequência actual:** número de dias lidos consecutivos que terminam no último dia lido. A folga pode cobrir um dia sem leitura, mas **não acrescenta um dia à contagem**.
- **Maior sequência:** máximo histórico. Nunca diminui.
- **Hoje ainda não conta:** a sequência mostrada é a do último dia lido; o dia de hoje só entra quando atinge o limiar.
- **Sequência interrompida:** quando um dia sem leitura não pode ser coberto pela folga, a sequência recomeça no próximo dia lido. A maior sequência mantém-se.

Algoritmo de referência para #106:

```text
ao registar um novo dia lido:
  gap = dias entre last_read_day e o novo dia (exclusivo)

  se gap == 0:
      current_streak += 1
  se gap == 1 e grace_available(dia em falta):
      usar folga dessa semana
      current_streak += 1
  caso contrário:
      current_streak = 1

  longest_streak = max(longest_streak, current_streak)
```

Regras:

- A folga só é consumida quando um novo dia lido a usa para salvar a sequência. Uma falha de dois dias não consome a folga, porque não a consegue salvar.
- Se a folga já foi usada na semana do dia em falta, o dia seguinte sem leitura quebra a sequência.
- Se a folga estiver desactivada no painel, não há cobertura.
- O dia de hoje sem leitura não consome a folga enquanto o dia não terminar; a UI pode mostrar a folga como disponível ou como «pode cobrir ontem», sem a marcar como usada.
- O texto da UI não promete que a folga será usada; diz que está disponível.

Exemplos:

| Cenário | Resultado |
|---|---|
| Leu segunda, terça e quarta | 3 dias; folga disponível |
| Leu segunda; não leu terça; leu quarta | Terça coberta pela folga; 2 dias (segunda e quarta); folga usada |
| Leu segunda; não leu terça nem quarta; leu quinta | Quarta quebra; nova sequência de 1; folga não é desperdiçada |
| Leu de segunda a domingo | 7 dias; folga não usada |
| Leu segunda a sábado; não leu domingo; leu segunda seguinte | Domingo coberto pela folga da semana anterior; sequência continua; a nova semana começa com folga disponível |
| Última leitura há dois dias, folga disponível, hoje ainda sem ler | A sequência continua viva; a folga cobre o dia em falta se o próximo dia lido acontecer |
| Última leitura há três dias, folga disponível, hoje ainda sem ler | Sequência actual 0; a maior mantém-se; a folga não foi consumida |

### 4.4 Folga semanal

- **Uma folga automática por semana**, de segunda a domingo, por omissão activa.
- Não é moeda, não se compra, não se acumula e não se transfere para a semana seguinte.
- Não precisa de ser marcada pelo leitor.
- O painel pode desactivar a folga; a alteração aplica-se a partir do dia seguinte.
- A UI mostra «Disponível», «Usada esta semana» ou «Guardada» (antes do primeiro dia lido) e, quando usada, o dia da semana.
- Antes do primeiro dia lido não há sequência para proteger: a folga aparece como «Guardada» e não como «Disponível».
- Na segunda seguinte, a folga volta a estar disponível.
- A folga não altera a data de `last_read_day` nem cria um `PageRead`.

### 4.5 Volume e medalhas

**Volume** é o total de registos `PageRead` do leitor. A mesma página conta novamente noutro dia; dentro do mesmo dia, só uma vez. Páginas de degustação contam.

| Código | Nome | Tipo | Condição | Limiar por omissão |
|---|---|---|---|---|
| `streak_5` | Cinco dias | `sequencia` | Sequência actual | 5 |
| `streak_10` | Dez dias | `sequencia` | Sequência actual | 10 |
| `streak_20` | Vinte dias | `sequencia` | Sequência actual | 20 |
| `streak_30` | Trinta dias | `sequencia` | Sequência actual | 30 |
| `streak_60` | Sessenta dias | `sequencia` | Sequência actual | 60 |
| `streak_100` | Cem dias | `sequencia` | Sequência actual | 100 |
| `volume_first_page` | Primeira página | `volume` | Primeiro `PageRead` | Automática |
| `volume_first_book` | Primeiro livro | `volume` | Primeiro `ReadingProgress.completed_at` de um livro completo | Automática |
| `volume_100_pages` | 100 páginas | `volume` | Total de páginas lidas | 100 |
| `volume_500_pages` | 500 páginas | `volume` | Total de páginas lidas | 500 |

Regras:

- **Atribuição única e idempotente.** `UserMedal` é único por `(leitor, medalha)`. Reprocessar o mesmo pedido não duplica a medalha.
- **Ordem de avaliação:** registar `PageRead` → actualizar dia/sequência → avaliar medalhas de sequência → avaliar medalhas de volume → devolver `new_medals`.
- **Uma resposta pode trazer mais de uma medalha.** A celebração agrega até três; acima disso mostra «Ganhaste N medalhas» e a lista.
- **Alterar limiares não reatribui nem remove medalhas antigas.** A medalha é permanente; o novo limiar só afecta atribuições futuras.
- **O tipo `marco` existe no modelo, mas não é usado na v1.** Fica reservado para o futuro.
- **Sem medalhas por avaliações, cupões ou compras.** Isso pertence à M6.
- **A medalha não expira.**
- **A estante mostra progresso apenas quando é útil.** Para a primeira página e o primeiro livro, mostra o estado; para as restantes, mostra `actual / alvo`.

## 5. Onde aparece

### 5.1 «A minha biblioteca» — principal

O cartão **«O meu ritmo»** aparece no topo, antes de «Continuar a ler»:

- etiqueta «O meu ritmo» e ligação «Ver medalhas»;
- número da sequência e «dias seguidos»;
- «Maior» com a maior sequência;
- «Hoje» com `3 de 5 páginas` e barra de 3px;
- nota «Faltam 2 páginas para o dia contar.»;
- folga da semana com pill «Disponível»/«Usada»/«Guardada»;
- faixa com cinco medalhas: ganhas, a próxima e as seguintes.

Em ecrãs maiores, o cartão mantém a mesma hierarquia e pode ocupar a coluna principal; a estante de medalhas passa para uma página própria.

### 5.2 Leitor — discreto

- **Chip no topo:** `7 dias`, com chama e rótulo acessível. Aparece depois do primeiro dia lido; se não houver sequência, não aparece.
- **Toast:** «Página contada · 3 de 5 hoje» durante 2,5s, no máximo uma vez por página. Quando o dia passa a contar, a mensagem é «Hoje conta para a sequência.».
- **Painel «Controlos»:** linha «Hoje 3 de 5 páginas», folga e ligação «Ver medalhas». O detalhe não abre uma sobreposição a partir do chip; o chip é informativo.
- **Erro:** o chip desaparece e a leitura continua. O painel mostra uma linha discreta «Ritmo indisponível» com «Tentar novamente»; nunca bloqueia a página.
- **Celebração:** folha compacta após a confirmação que atribui a medalha. Não há celebração repetida em visitas posteriores; a medalha fica na estante.

### 5.3 Dashboard

- Cartão resumo «O meu ritmo» com sequência, hoje, folga e três medalhas.
- Ligações para «A minha biblioteca» e «As minhas medalhas».
- Não duplica a estante completa nem mostra dados de outras leitoras.

### 5.4 «As minhas medalhas»

- Página privada em `/biblioteca/medalhas` (nome de rota a confirmar na #108), com `noindex`.
- Cabeçalho com contagem `4/10`.
- Resumo: sequência actual, maior sequência, total de páginas e folga.
- Grelha de 10 medalhas, duas colunas em telemóvel, cinco em desktop.
- Cada cartão: disco, nome, data de conquista ou progresso; a próxima medalha tem «A seguir».
- Sem filtros na v1; dez medalhas cabem numa vista.

### 5.5 Painel

- Apenas **regras globais**: páginas por dia, segundos por página, folga e limiares.
- **Nenhuma listagem de leitores, sequências, páginas ou medalhas.**
- Não há pesquisa, contadores, exportação ou detalhe por leitor.
- A configuração é global e não identifica quem a usou.

## 6. Celebração

### 6.1 Quando aparece

- A resposta do registo de página inclui `new_medals`.
- Se a lista não estiver vazia, o leitor mostra **uma** celebração agregada.
- Se a resposta se perder, a medalha continua na estante; a celebração não é repetida. Não existe estado «nova» persistido na v1.
- A celebração só aparece no leitor, onde o registo acontece. A biblioteca e o dashboard mostram a medalha na estante, sem replay.
- A celebração acontece no momento em que o limiar é cruzado: o chip do leitor mostra a sequência desse momento (ex.: «5 dias» para `streak_5`), não um valor posterior. Voltar a abrir o livro mais tarde não repete a celebração.

### 6.2 Forma

- **Telemóvel:** folha inferior de 400px, raio 18px no topo, overlay a 50% de escuro.
- **Desktop:** diálogo centrado com largura máxima de 460px; a mesma folha, sem encostar ao fundo.
- Conteúdo: selo de 76px, kicker «Medalha conquistada», nome da medalha, uma frase, acção primária «Continuar a ler», acção secundária «Ver as minhas medalhas» e nota «Sem pressa. Amanhã é um novo dia.».
- **Várias medalhas:** até três selos lado a lado; acima de três, título «Ganhaste N medalhas» e lista de nomes.
- **Fecho:** botão «Continuar a ler», X ou `Escape`. Sem fecho automático; o foco fica preso no diálogo e volta ao leitor.
- **Som e háptica:** nenhum som; háptica não é necessária.
- **Movimento:** selo entra em 320ms; papelinhos em areia/cacau durante 900ms, uma vez. Em `prefers-reduced-motion`, tudo estático.

### 6.3 Copy

- «Medalha conquistada»
- «Cinco dias de sequência»
- «O teu ritmo está a crescer. A medalha fica guardada em «As minhas medalhas».»
- «Continuar a ler»
- «Ver as minhas medalhas»
- «Sem pressa. Amanhã é um novo dia.»

Não usar «Não quebres a sequência», «Perdeste», «Falhaste», «Última chance» ou contagens decrescentes em destaque.

## 7. Estados

| Estado | Quando | Visual | Copy principal |
|---|---|---|---|
| **Sem sequência** | Ainda não há dia lido | Emblema de selo tracejado; «—» para maior; 0 de N | «Ainda sem sequência»; «Lê 5 páginas num dia para começar a sequência.» |
| **Sequência activa** | Há dias lidos | Número grande; barra de hoje; folga; medalhas | «7 dias seguidos»; «Faltam 2 páginas para o dia contar.» |
| **Hoje conta** | Limiar de hoje atingido | Barra cheia; nota de dia contado | «Hoje já conta para a sequência.» |
| **Folga disponível** | Semana sem folga usada | Pill cacau | «Disponível»; «Um dia de pausa não quebra a sequência.» |
| **Folga guardada** | Ainda sem primeiro dia lido | Pill areia sem contorno | «Guardada»; «Quando a sequência começar, há um dia de pausa por semana.» |
| **Folga usada** | Semana com folga consumida | Pill areia; dia da semana na tira | «Usada»; «Usada na terça-feira. A sequência continua.» |
| **Sequência interrompida** | Gap não coberto | Número 0 ou «Nova sequência»; maior mantido | «O próximo dia lido começa outra.»; «A tua maior sequência foi 23 dias.» |
| **Medalha ganha** | `new_medals` não vazio | Folha de celebração | «Medalha conquistada»; nome da medalha |
| **Medalha bloqueada** | Ainda sem limiar | Disco tracejado; progresso | «7 de 10 dias»; «A seguir» na próxima |
| **Erro** | Falha ao carregar ritmo | Cartão areia com ícone; leitura disponível | «Não foi possível carregar o teu ritmo»; «Tentar novamente» |
| **Carregamento** | Ritmo a caminho | Esqueleto com a altura do cartão | «A carregar o teu ritmo…» |
| **Movimento reduzido** | `prefers-reduced-motion` | Sem transições, papelinhos ou pulsos | A mesma informação, estática |

Regras de estado:

- O erro do ritmo nunca esconde «Continuar a ler».
- O carregamento não usa cinzento; usa areia/marfim.
- O estado vazio não usa «0» em tom de falha; usa o emblema e uma frase de começo.
- A sequência interrompida não usa vermelho, ícone de erro ou exclamação.
- A medalha bloqueada não é apresentada como dívida; é uma próxima etapa.

## 8. Copy

| Chave | Texto | Notas |
|---|---|---|
| `rhythm.kicker` | O meu ritmo | Etiqueta de secção |
| `rhythm.streak` | {n} dias seguidos | n = 0 usa o estado vazio |
| `rhythm.empty` | Ainda sem sequência | Sem «0» de falha |
| `rhythm.best` | Maior | Seguido de `{n} dias` ou «—» |
| `rhythm.today` | Hoje | |
| `rhythm.today.progress` | {lidas} de {alvo} páginas | Sempre visível |
| `rhythm.today.remaining` | Faltam {n} páginas para o dia contar. | n = 1 → «Falta 1 página…» |
| `rhythm.today.done` | Hoje já conta para a sequência. | |
| `rhythm.grace.available` | Disponível | Pill |
| `rhythm.grace.saved` | Guardada | Pill, antes do primeiro dia lido |
| `rhythm.grace.used` | Usada | Pill |
| `rhythm.grace.copy.available` | Um dia de pausa não quebra a sequência. | |
| `rhythm.grace.copy.saved` | Quando a sequência começar, há um dia de pausa por semana. | |
| `rhythm.grace.copy.used` | Usada na {dia}. A sequência continua. | Dia por extenso |
| `rhythm.broken` | O próximo dia lido começa outra. | Sem culpa |
| `rhythm.broken.best` | A tua maior sequência foi {n} dias. | |
| `reader.chip` | {n} dias | Rótulo acessível: «Sequência de {n} dias» |
| `reader.toast.page` | Página contada · {lidas} de {alvo} hoje | 2,5s, uma vez por página |
| `reader.toast.day` | Hoje conta para a sequência. | Uma vez por dia |
| `reader.controls.today` | Hoje {lidas} de {alvo} páginas | Painel Controlos |
| `medal.celebration.kicker` | Medalha conquistada | |
| `medal.celebration.title` | {nome da medalha} | Ex.: «Cinco dias de sequência» |
| `medal.celebration.copy` | O teu ritmo está a crescer. A medalha fica guardada em «As minhas medalhas». | |
| `medal.celebration.primary` | Continuar a ler | |
| `medal.celebration.secondary` | Ver as minhas medalhas | |
| `medal.celebration.foot` | Sem pressa. Amanhã é um novo dia. | |
| `medal.shelf.title` | As minhas medalhas | |
| `medal.shelf.count` | {ganhas}/{total} | Ex.: 4/10 |
| `medal.shelf.next` | A seguir | |
| `medal.shelf.earned` | Ganha a {data} | Formato curto: «2 dez» |
| `medal.shelf.locked` | {actual} de {alvo} {unidade} | Ex.: «7 de 10 dias» |
| `medal.shelf.empty` | As medalhas aparecem aqui à medida que lês. | Estado sem medalhas |
| `state.error.title` | Não foi possível carregar o teu ritmo | |
| `state.error.copy` | A leitura continua. Tenta atualizar esta parte quando tiveres ligação. | |
| `state.error.action` | Tentar novamente | |
| `state.loading` | A carregar o teu ritmo… | `aria-live="polite"` |
| `panel.title` | Regras de leitura | |
| `panel.note` | Este painel não lista streaks, páginas ou medalhas de leitores. Só as regras são editáveis. | Privacidade |

Notas de copy:

- A UI diz **sequência**, não «streak». «Streak» fica para o código e para a documentação.
- «Folga» é a palavra da marca para o dia de pausa; não usar «congelamento», «escudo» ou «vida».
- «Medalha» e «conquista» são preferíveis a «prémio» ou «recompensa», que sugerem compra.
- Os títulos de livro e o nome da autora nas imagens são exemplos visuais; os dados reais vêm da base de dados.

## 9. Painel de regras

### 9.1 Localização

- Filament, grupo **Leitura**, página **Regras de leitura**.
- Apenas `admin` edita. `developer` não recebe dados de leitores; se precisar de consultar a configuração, é só leitura.
- A página não lista leitores, não pesquisa por leitor e não mostra contadores individuais.

### 9.2 Campos

| Chave | Tipo | Omissão | Validação |
|---|---|---|---|
| `reading.pages_per_day` | inteiro | 5 | 1–50 |
| `reading.seconds_per_page` | inteiro | 5 | 1–60 |
| `reading.weekly_grace_enabled` | booleano | activo | — |
| `reading.show_grace` | booleano | activo | — |
| `medals.sequence.streak_5` | inteiro | 5 | > 0 e crescente |
| `medals.sequence.streak_10` | inteiro | 10 | > anterior |
| `medals.sequence.streak_20` | inteiro | 20 | > anterior |
| `medals.sequence.streak_30` | inteiro | 30 | > anterior |
| `medals.sequence.streak_60` | inteiro | 60 | > anterior |
| `medals.sequence.streak_100` | inteiro | 100 | > anterior |
| `medals.volume.pages_100` | inteiro | 100 | 1–100000 |
| `medals.volume.pages_500` | inteiro | 500 | > `pages_100` |

`volume_first_page` e `volume_first_book` são automáticas e não têm limiar.

### 9.3 Quando aplicam

- **Páginas por dia e folga:** a partir do dia seguinte em Luanda (00:00). Evita mudar o alvo a meio do dia e criar dias que contam ou deixam de contar sem o leitor perceber.
- **Segundos por página:** imediato para os novos contadores; não reavalia páginas antigas.
- **Limiares das medalhas:** apenas para atribuições futuras. Medalhas já ganhas mantêm-se; não há reavaliação retroactiva nem remoção.
- **Desactivar a folga:** a partir do dia seguinte; a sequência pode quebrar se houver um dia sem leitura.
- **Alterar um limiar para baixo:** não atribui medalhas em massa; a próxima avaliação de cada leitor pode conceder a medalha se o valor actual já cumprir o novo limiar. A medalha continua a ser única.
- **Alterar um limiar para cima:** não remove medalhas já ganhas; apenas torna a próxima atribuição mais exigente.

### 9.4 Validação e mensagens

- Limiares de sequência estritamente crescentes; sem duplicados.
- `pages_100 < pages_500`.
- Valores inteiros, sem decimais, sem negativos.
- Erro inline no campo, com texto em português e sem códigos técnicos.
- Aviso no topo: «As alterações a páginas por dia e folga aplicam-se a partir do dia seguinte, em Luanda. Os limiares das medalhas só afectam medalhas futuras; as já ganhas mantêm-se.»
- Guardar mantém a página e mostra confirmação discreta.

### 9.5 Privacidade

- Não existe recurso Filament para `PageRead`, `Streak` ou `UserMedal`.
- Não há relação, tabela, widget ou contador com dados de leitores.
- A página de regras é global; não permite filtrar por leitor.
- `admin` e `developer` não têm rota para ver sequências ou medalhas de outra pessoa.
- Logs de aplicação não devem incluir páginas lidas, sequências ou medalhas.

## 10. Acessibilidade

- **Contraste:** texto escuro sobre marfim/areia; marfim sobre cacau. Texto secundário nunca abaixo de 56% de escuro.
- **Toque:** 44×44px para chip, botões, cartões de medalha e fecho da celebração.
- **Foco:** anel de 2px cacau com offset 2px; visível em todos os controlos.
- **Leitor de ecrã:** o chip tem rótulo «Sequência de 7 dias. Hoje: 3 de 5 páginas.»; a barra tem `role="progressbar"` com `aria-valuenow`, `aria-valuemin`, `aria-valuemax` e texto.
- **Actualizações:** o contador e o toast usam `aria-live="polite"`; não anunciar cada página, só a mudança relevante.
- **Celebração:** `role="dialog"`, `aria-modal="true"`, `aria-labelledby` no título; foco no título; `Escape` fecha; foco volta ao leitor; sem fecho automático.
- **Medalhas:** cada cartão é uma lista com nome, estado («ganha»/«bloqueada») e progresso; a cor não é o único sinal.
- **Movimento:** `prefers-reduced-motion` remove papelinhos, deslize e pulso; a folha aparece instantaneamente.
- **Zoom:** suporta 200% de texto e 320px de largura sem scroll horizontal; o cartão cresce em altura.
- **Teclado:** todos os controlos são alcançáveis; a grelha de medalhas não prende o foco.

## 11. Privacidade e segurança

- `PageRead`, `Streak` e `UserMedal` são dados pessoais. A API devolve apenas os dados do leitor autenticado.
- Outro leitor não vê nem altera a sequência; a policy verifica `user_id`.
- `admin` e `developer` não têm rota, resource, widget ou exportação com estes dados.
- Não há ranking, percentil, comparação com outras leitoras ou listagem pública.
- Não há partilha de medalhas por email/redes na v1; isso está fora do `PLANO.md`.
- O painel de regras não mostra contagens de leitores por medalha.
- A página de medalhas é privada e `noindex`.
- O leitor pode continuar a ler mesmo que o ritmo falhe; o erro não expõe detalhes técnicos.
- Cupões da M6 podem usar medalhas como elegibilidade, mas não expõem a sequência nem o histórico de páginas.

## 12. Ecrãs de referência

| # | Ficheiro | Cobre |
|---|---|---|
| 1 | [`streak-medalhas/01-biblioteca-streak-ativa.png`](streak-medalhas/01-biblioteca-streak-ativa.png) | Biblioteca com sequência activa, hoje 3/5, folga disponível e medalhas |
| 2 | [`streak-medalhas/02-biblioteca-sem-streak.png`](streak-medalhas/02-biblioteca-sem-streak.png) | Estado inicial sem sequência, com caminho para começar |
| 3 | [`streak-medalhas/03-biblioteca-folga-usada.png`](streak-medalhas/03-biblioteca-folga-usada.png) | Folga usada, tira da semana e sequência que continua |
| 4 | [`streak-medalhas/04-leitor-chip-streak.png`](streak-medalhas/04-leitor-chip-streak.png) | Leitor com chip discreto e toast de página contada |
| 5 | [`streak-medalhas/05-celebracao-medalha.png`](streak-medalhas/05-celebracao-medalha.png) | Celebração de medalha em folha compacta |
| 6 | [`streak-medalhas/06-medalhas-estante.png`](streak-medalhas/06-medalhas-estante.png) | Estante completa, medalhas ganhas, próxima e bloqueadas |
| 7 | [`streak-medalhas/07-estado-erro.png`](streak-medalhas/07-estado-erro.png) | Erro do ritmo sem bloquear a leitura |
| 8 | [`streak-medalhas/08-estado-carregamento.png`](streak-medalhas/08-estado-carregamento.png) | Esqueleto do ritmo com a leitura disponível |
| 9 | [`streak-medalhas/09-painel-regras.png`](streak-medalhas/09-painel-regras.png) | Painel de regras, sem dados de leitores |
| 10 | [`streak-medalhas/10-dashboard-resumo.png`](streak-medalhas/10-dashboard-resumo.png) | Resumo no dashboard e ligações |

Os ecrãs 1–8 e 10 usam 390×844 (2×); o painel usa 1280×1100 (1×). A fonte é o HTML; o README em [`streak-medalhas/src/README.md`](streak-medalhas/src/README.md) tem o mapa e os comandos de regeneração.

## 13. Riscos e decisões em aberto

| Risco | Mitigação / decisão |
|---|---|
| Folhear pode inflacionar páginas | Tempo mínimo visível, 60% da página, intervalo mínimo no servidor e deduplicação por dia |
| O servidor não prova visibilidade | O cliente envia o sinal; o servidor impõe throttle/dedup. Risco aceite e testado em #106 |
| Mesma página em dias diferentes conta para volume | Decisão explícita: volume é total de `PageRead`, não páginas únicas na vida. Testar em #107 |
| Folga em fronteira de semana | A semana é a do dia em falta (ISO, Luanda). Testar domingo/segunda em #106 |
| Alterar regras a meio do dia | Páginas/dia e folga aplicam-se no dia seguinte; segundos são imediatos |
| Celebração interrompe a leitura | Folha compacta, sem fecho automático, uma vez por medalha; `prefers-reduced-motion` |
| Muitas medalhas numa resposta | Celebração agregada até três; acima disso, lista |
| Medalha ganha mas celebração perdida | Fica na estante; não há replay nem estado «nova» na v1 |
| Painel pode expor dados | Não existe listagem de leitores; só regras globais |
| Copy pode soar a culpa | Revisão de copy na secção 8; proibidas expressões de falha |
| Ícones dependem de biblioteca externa | SVG inline; sem dependência de icon fonts |
| Medalhas antigas após mudar limiares | Permanecem; nenhuma remoção ou reatribuição |

## 14. Handoff

- **#105:** criar `PageRead`, `Streak`, `Medal` e `UserMedal` com os campos e índices das secções 4.3–4.5; `UserMedal` único por leitor/medalha; policy de dados pessoais.
- **#106:** implementar o endpoint de página lida, o dia de Luanda, a deduplicação, o throttle, a sequência e a folga com os exemplos da secção 4.3.
- **#107:** atribuir medalhas uma única vez, configurar os campos da secção 9 e garantir que staff não vê dados de leitores.
- **#108:** implementar o cartão, o chip, o toast, a estante, a celebração e os estados das secções 5–7, com os tokens de [`streak-medalhas-tokens.md`](streak-medalhas-tokens.md).
- **#109:** validar com dias reais, páginas repetidas, tempo insuficiente, folga usada, fronteira de semana, movimento reduzido e isolamento entre leitoras.

## 15. Mapa ecrã → critério de aceitação (#104)

| Critério | Coberto por |
|---|---|
| Regras de contagem e folga definidas | Secções 4.1–4.4 + exemplos |
| Medalhas e celebração definidas | Secções 4.5, 5 e 6 + ecrãs 5 e 6 |
| Configuração do painel definida | Secção 9 + ecrã 9 |
| Estados vazios/erro/carregamento e acessibilidade | Secções 7, 8, 10 e 11 + ecrãs 2, 7 e 8 |
| Documento versionado e ligado ao repositório | Este documento + imagens + tokens + README da fonte |

## 16. Referências

- [`PLANO.md`](../../PLANO.md) — 3.6 (progresso, streak e medalhas), 3.10 (painel), 3.13 (animações), 4 (modelo) e 8 (testes).
- [`docs/quality.md`](../quality.md) — Definition of Done.
- [`docs/design/leitor-mobile.md`](leitor-mobile.md) — leitor, HUD e estados.
- [`docs/design/notas-mobile.md`](notas-mobile.md) — progresso e biblioteca da M4.
- [`docs/design/leitor-mobile-tokens.md`](leitor-mobile-tokens.md) — paleta e componentes base.
- [`docs/design/streak-medalhas-tokens.md`](streak-medalhas-tokens.md) — tokens desta extensão.
- Issues #105, #106, #107, #108 e #109 — implementação e validação.
