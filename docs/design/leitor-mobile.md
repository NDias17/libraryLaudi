# Leitor móvel — especificação de design

> Issue: [#27](https://github.com/NDias17/libraryLaudi/issues/27) · Marco: M1 · Estado: pronto para revisão final
> Fonte visual: projeto Stitch «Mobile Ebook Reader Design» (ID `17285962212582240978`), com seis ecrãs de referência.
> Paleta de referência: [`leitor-mobile-tokens.md`](leitor-mobile-tokens.md) — fonte de verdade para a identidade visual.
> Ecrãs exportados em [`leitor-mobile/`](leitor-mobile/) para revisão sem depender do acesso ao Stitch.
> Extensão M4: [`notas-mobile.md`](notas-mobile.md) — notas, marcadores, progresso e favoritos.

## 1. Objetivo

Definir a experiência de leitura no telemóvel antes da implementação do leitor MVP (#29): duas vistas de leitura, gestos, controlos e estados. O conteúdo é um **PDF renderizado página a página**; não há reflow de texto nem controlos de leitor de texto corrido.

## 2. Princípios

1. **A leitura é o produto.** O conteúdo ocupa o ecrã; a interface recolhe-se.
2. **Mobile-first.** Concebido para uma mão, com áreas de toque generosas e o quadro de referência 390×844.
3. **Sem surpresas.** Gestos previsíveis, estados explícitos e nada de movimento que distraia.
4. **Acesso decidido no servidor.** O leitor nunca recebe o PDF inteiro; pede páginas a uma rota autorizada (`PLANO.md`, secção 3.4).
5. **Desempenho em Android de gama baixa.** Pré-carregamento discreto, sem bloquear a leitura.

## 3. Âmbito aprovado (M1)

- Vista **página a página** (predefinida) e vista **contínua**.
- **Ajuste à largura** do ecrã como base da leitura.
- **Swipe horizontal** para página seguinte/anterior na vista página a página.
- **Controlos de navegação anterior e seguinte**, além do gesto.
- **Indicador de página** (`14 / 64`) e **navegação directa** para uma página.
- **Pinça** para zoom contínuo.
- **Duplo toque** para alternar entre ajuste à largura e zoom ampliado (sem factor fixo de 2×).
- **Arrastar (pan)** quando a página está ampliada, sem navegação acidental.
- **Repor zoom** para voltar ao ajuste à largura.
- **Sem limite máximo arbitrário de zoom**: o limite é o que o conteúdo e o desempenho permitirem.
- **Alternância de vistas** entre página a página e contínua.
- **Regresso à biblioteca** a partir do leitor, dos estados de erro e do fim do livro.
- **Estados obrigatórios:** carregamento inicial, carregamento de nova página, carregamento individual na vista contínua, erro de ligação, falha ao carregar página, acesso não autorizado, Ebook indisponível e fim do livro.
- **Fim do livro:** indicar a última página (`64 / 64`), permitir **rever páginas anteriores** e voltar à biblioteca.
- **`prefers-reduced-motion`** respeitado em todas as transições.
- **Sem leitura offline**, sem progresso persistente e sem funcionalidades de M3/M4/M5/M6.

## 4. Decisões visuais

### 4.1 Paleta oficial

Usar exclusivamente estes quatro valores, sem branco puro, cinzas, vermelhos, verdes ou rosas:

| Papel | Valor |
|---|---|
| Marfim / fundo do leitor | `#F9F5E9` |
| Bege areia / superfícies, cartões, painéis | `#EFDFC6` |
| Castanho cacau / acção, botões, ícones activos | `#513B2D` |
| Castanho escuro / texto e ícones em repouso | `#2A1C13` |

A paleta completa, tipografia, espaçamento, forma e elevação estão em [`leitor-mobile-tokens.md`](leitor-mobile-tokens.md). No Stitch, o asset «Leitor Mobile» (`assets/ebe96504dd0344489a6ce521acb15e73`) contém as quatro cores oficiais com os valores exactos, mas o servidor acrescenta automaticamente 47 tokens Material 3 fora da paleta e a API MCP não permite editá-los nem removê-los. O design system **não está aplicado** ao projeto (`designSystemRef` nulo), pelo que os ecrãs E1–E6 mantêm o HTML actual. As exportações em [`leitor-mobile/`](leitor-mobile/) usam a paleta oficial; a limitação e a via manual de correcção estão descritas em [`leitor-mobile-tokens.md`](leitor-mobile-tokens.md).

### 4.2 Enquadramento

- Referência de composição: **390×844** (telemóvel), com margens laterais de 20px.
- Barra superior e barra inferior discretas, em marfim translúcido com desfoque.
- A página é apresentada como folha editorial, com sombra suave; não há imagens de chrome a competir com o conteúdo.

### 4.3 Ecrãs de referência

| Ecrã | Ficheiro | Cobre |
|---|---|---|
| Ecrã 1 — Leitura Página a Página | [`leitor-mobile/01-pagina-a-pagina.png`](leitor-mobile/01-pagina-a-pagina.png) | Vista principal, página 14/64, navegação anterior/seguinte, zoom a 100% (ajuste à largura) |
| Ecrã 2 — Leitura Contínua | [`leitor-mobile/02-continua.png`](leitor-mobile/02-continua.png) | Scroll contínuo, página 15/64; página 16 com carregamento individual |
| Ecrã 3 — Controlos e Navegação | [`leitor-mobile/03-controlos-navegacao.png`](leitor-mobile/03-controlos-navegacao.png) | Painel de leitura: modalidade, salto directo (início/actual/fim + miniaturas), zoom e regresso |
| Ecrã 4 — Estados de Carregamento | [`leitor-mobile/04-carregamento.png`](leitor-mobile/04-carregamento.png) | Mensagem «A preparar a página para o seu ecrã.» e pré-carregamento da página seguinte |
| Ecrã 5 — Estados de Erro | [`leitor-mobile/05-erro.png`](leitor-mobile/05-erro.png) | Quatro cenários: falha de ligação, falha ao carregar a página, acesso não autorizado e ebook indisponível; variantes em `05-erro-02-carregar-pagina.png`, `05-erro-03-acesso-nao-autorizado.png` e `05-erro-04-ebook-indisponivel.png` |
| Ecrã 6 — Fim do Livro | [`leitor-mobile/06-fim-do-livro.png`](leitor-mobile/06-fim-do-livro.png) | Conclusão a 64/64, «Rever páginas anteriores» e regresso à biblioteca |

## 5. Duas vistas de leitura

### 5.1 Página a página (predefinida no telemóvel)

- Uma página de cada vez, **ajustada à largura** do ecrã.
- Navegação por **swipe horizontal** e pelos **controlos anterior/seguinte**.
- Indicador de página no HUD inferior (`14 / 64`); não existe barra nem percentagem de progresso de leitura nesta fase.
- A página seguinte é pré-carregada em segundo plano.
- As dimensões vêm do servidor (`EbookPage.width/height`), pelo que os diferentes designs de PDF não exigem código distinto.

### 5.2 Contínua

- Scroll vertical contínuo entre páginas.
- O HUD inferior mostra a página que está maioritariamente visível (`15 / 64`).
- As páginas são carregadas à medida que entram na viewport, com pré-carregamento da seguinte.
- **Cada página tem o seu próprio indicador de carregamento** (esqueleto no espaço reservado); uma página lenta não bloqueia as restantes.
- A alternância entre vistas está disponível na barra inferior e no painel de controlos; é imediata e não há persistência por utilizador nesta fase.

### 5.3 Regra de transição

A alternância de vista mantém a página actual e não altera o progresso. A retoma automática de progresso entre sessões não faz parte deste âmbito (M4).

## 6. Gestos

| Gesto | Vista | Acção | Notas |
|---|---|---|---|
| Swipe horizontal | Página a página | Página seguinte / anterior | Limiar de ~20% da largura; animação curta |
| Scroll vertical | Contínua | Avançar / recuar no livro | Scroll nativo, sem bloquear |
| Pinça | Ambas | Zoom contínuo | Centro no ponto médio dos dedos; sem máximo arbitrário |
| Duplo toque | Ambas | Alternar ajustar à largura ↔ zoom ampliado | Sem factor fixo de 2×; centro no ponto tocado |
| Arrastar (pan) | Ambas, com zoom | Mover a página ampliada | Limites nas bordas da página; não navega |
| Repor zoom | Ambas | Voltar ao ajuste à largura | Também disponível no painel de controlos |

Regras:

- O swipe horizontal **não** navega quando a página está ampliada; nesse caso faz pan.
- Arrastar uma página ampliada **não pode** provocar navegação acidental.
- O zoom nunca reduz abaixo do ajuste à largura.
- Não é imposto um limite máximo arbitrário de zoom.
- Gestos respeitam `prefers-reduced-motion`: sem animações de transição, mudança instantânea.

## 7. Controlos e HUD

### 7.1 Barra superior

- Voltar à biblioteca.
- Identificação discreta do leitor («Leitor Ativo») e avatar.
- O título do livro e os títulos de capítulo pertencem ao conteúdo da página, não ao HUD.
- Os capítulos visíveis nas páginas são **conteúdo do PDF**; não constituem índice nem navegação por capítulos nesta fase.
- Fundo marfim translúcido com desfoque; permanece visível nesta fase.

### 7.2 Barra inferior

- Alternância de modalidade de leitura (página a página ↔ contínua).
- Indicador de página (`14 / 64`).
- Acesso ao painel «Controlos».
- Fundo marfim translúcido com desfoque.
- **M4:** separador «Notas» para entrar no modo de selecção; ver [`notas-mobile.md`](notas-mobile.md).

### 7.3 Painel «Controlos» (gaveta inferior)

- **Modalidade de apresentação:** página a página ou fluxo contínuo.
- **Saltar para página:** início (01), posição actual e fim (64), com miniaturas das páginas próximas e indicador `Pág. 14 / 64`.
- **Escala óptica:** repor zoom (ajustar 100%), reduzir e ampliar; 100% corresponde ao ajuste à largura, não a um máximo.
- **Nota de gesto:** «Duplo toque alterna ajustar à largura e zoom ampliado».
- **Regressar à biblioteca de volumes.**

Não existem, neste âmbito, índice por capítulos, barra ou percentagem de progresso, marcadores, tamanho de letra, espaçamento entre linhas ou temas de leitura.

## 8. Estados

| Estado | Quando | Comportamento visual |
|---|---|---|
| Carregamento inicial | A abrir o livro | Ecrã 4: esqueleto discreto sobre o fundo marfim; espaço reservado, sem saltos de layout |
| Carregamento de nova página | Navegação para página ainda não carregada | Ecrã 4: esqueleto no lugar da página; a seguinte é pré-carregada |
| Carregamento individual (contínua) | Página entra na viewport | Ecrã 2: esqueleto próprio da página 16; as páginas já carregadas continuam legíveis |
| Pré-carregamento | Página seguinte a caminho | Silencioso; se falhar, mantém a página actual e tenta de novo |
| Erro de ligação | Página não carrega por rede | Ecrã 5: mensagem clara + «Tentar novamente» + «Regressar à Biblioteca» |
| Falha ao carregar página | A página específica falha | Mesmo padrão do Ecrã 5, com texto próprio; tentar novamente a página |
| Acesso não autorizado | O servidor nega o acesso | Mensagem própria, sem códigos técnicos; regressar à biblioteca; sem compra |
| Ebook indisponível | Ebook retirado ou indisponível | Mensagem própria; tentar novamente ou regressar à biblioteca |
| Fim do livro | Última página | Ecrã 6: 64/64, «Rever páginas anteriores» e «Regressar à Biblioteca» |
| Movimento reduzido | `prefers-reduced-motion` | Sem animações; transições instantâneas |

Regras:

- Nenhum estado de erro expõe detalhes técnicos.
- O acesso é sempre decidido no servidor; o cliente apenas apresenta o resultado.
- O carregamento nunca mostra a página seguinte antes de estar pronta (evita páginas em branco).
- Só se oferece «Tentar novamente» quando a falha é recuperável.
- O estado de acesso não autorizado não inclui chamada comercial de compra; essa decisão pertence a M3.
- Não há leitura offline; cada página exige autorização.

## 9. Acessibilidade

- Áreas de toque mínimas de **44×44 px**.
- Contraste de texto testado com a paleta oficial (castanho escuro sobre marfim; marfim sobre castanho cacau).
- Todos os controlos com rótulo acessível (não depender só de ícone).
- Foco visível para navegação por teclado em ecrãs maiores.
- Respeito por `prefers-reduced-motion`.

## 10. Comportamento e limites

- O servidor decide o direito de acesso a cada página e impõe a degustação (`preview_pages`).
- O leitor pede páginas individualmente; não recebe o PDF completo.
- Respostas de página com cache apenas privada, nunca partilhada.
- Limite de pedidos por minuto contra extracção em massa.
- As dimensões da página vêm do servidor; o cliente não assume um formato fixo.
- Ligações lentas: carregamento por página, com espaço reservado e indicadores individuais; sem «modo baixa velocidade».

## 11. Mapa ecrã → critério de aceitação (#27)

| Critério | Coberto por |
|---|---|
| Ecrãs para as duas vistas | Ecrãs 1 e 2 |
| Gestos aprovados | Secção 6 |
| Controlos, navegação directa e zoom | Secção 7 + Ecrã 3 |
| Estados exigidos | Secção 8 + Ecrãs 4, 5 e 6 |
| Paleta oficial documentada e usada nas exportações | Secção 4 + [`leitor-mobile-tokens.md`](leitor-mobile-tokens.md) + PNGs |
| Design revisto pela Laudi/Marcilio | Revisão do PR |
| Aprovado, versionado e ligado no repositório | Este documento + PNGs + projeto Stitch |

## 12. Fora do âmbito / futuro

- **M4:** progresso persistente (`ReadingProgress`), retoma da última página, barra/percentagem de progresso, favoritos/marcadores, notas e selecção de texto. Especificado em [`notas-mobile.md`](notas-mobile.md).
- **M5:** sequência de leitura, medalhas e recompensas.
- **M6:** avaliações e cupões.
- **M3:** chamada comercial de compra a partir do estado de acesso não autorizado.
- **Após v1:** índice e navegação por capítulos na UI; os títulos de capítulo visíveis no PDF são conteúdo.
- **Excluído do M1:** tamanho de letra, espaçamento entre linhas, temas de leitura, leitura offline, tempo estimado, «modo baixa velocidade», «registo cromático» e variantes internas de erro.

## 13. Referências

- [`PLANO.md`](../../PLANO.md) — secções 3.4 (Leitor), 3.13 (Animações) e 6.3 (Desenvolvimento).
- [`docs/quality.md`](../quality.md) — Definition of Done.
- Tokens visuais: [`leitor-mobile-tokens.md`](leitor-mobile-tokens.md).
