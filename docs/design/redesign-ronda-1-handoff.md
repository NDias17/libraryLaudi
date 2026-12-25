# Laudi Maison: passagem ao programador

Dec 23, 2026 · @Marcílio Domingos

Referência visual: [artefacto de design](https://claude.ai/artifact/PicBHRGP8JsVGXeZw95Gfe). Os valores abaixo vêm dos ecrãs desenhados. O código do repositório não foi consultado.

## Cores

| Nome | Valor | Uso |
| --- | --- | --- |
| Framboesa | #C2185B | Acção principal (texto branco, 5,9:1) |
| Ameixa | #2E0F33 | Texto e barra flutuante |
| Pêssego | #FF9A62 | Destaque (só com texto Ameixa, nunca branco) |
| Rubor | #FFE4EC | Fundos suaves |
| Branco | #FFFFFF | Superfícies |
| Texto secundário | #6B4A6E | Legendas e ajudas (7,4:1 sobre branco) |
| Linha | #E7E0E6 | Separadores e contornos |

## Tipografia e forma

- Títulos em **Bricolage Grotesque**, interface em **Instrument Sans**.
- Tamanhos mais usados: 12, 14, 16, 17 e 24 px.
- Botões com 48 px de altura. Nenhum alvo abaixo de 44 px.
- Botões e etiquetas em pílula (999 px). Cartões entre 14 e 28 px de raio.
- Capas com o lado da lombada a 4 px e o lado oposto a 12 px.
- Progresso de leitura em riscas, como o corte das páginas de um livro.
- Foco visível, contraste AA e respeito por `prefers-reduced-motion`.

## Regras que se mantêm

- Telemóvel primeiro, a pensar em Android de gama baixa.
- Português de Portugal, com tratamento por «tu».
- O painel continua em Filament e `/dashboard` mantém-se.
- A ligação para `/painel` é um `<a>` nativo, nunca um `Link` do Inertia.
- Preço não validado aparece como «Preço a confirmar».

## Issue 1: secção «Os meus livros»

**Objectivo:** a leitora encontra num só sítio os livros que já comprou.

**Critérios de aceitação**

- Lista apenas os livros com compra aprovada da conta com sessão iniciada.
- O acesso é vitalício, sem datas de expiração.
- Cada livro abre o leitor e mostra o progresso de leitura.
- Sem livros, mostra o estado vazio com ligação ao catálogo.

**A confirmar no código:** que dados o servidor já envia para a biblioteca. A secção precisa de alteração no servidor.

## Issue 2: cancelar compra por aprovar

**Objectivo:** a leitora pode cancelar uma compra enquanto não for aprovada.

**Critérios de aceitação**

- O botão «Cancelar compra» só aparece antes da aprovação.
- O servidor recusa o cancelamento de uma compra já aprovada, mesmo que o ecrã esteja desactualizado.
- Só a dona da compra a pode cancelar.
- Pede confirmação: «Cancelar esta compra?» e «Se já pagaste, fala com o concierge antes de cancelar.»

## Cores das notas

Só mudam os nomes e as cores no ecrã. Os valores guardados na base de dados ficam iguais.

| Antes | Depois | Valor |
| --- | --- | --- |
| Marfim | Rosa | #FFC2D4 |
| Areia | Pêssego | #FF9A62 |
| Cacau | Framboesa | #C2185B |
| Escuro | Ameixa | #2E0F33 |

## Por validar antes de implementar

- Os novos nomes das cores das notas.
- O botão «Ver o livro completo» no fim da degustação.
- O título do livro no lugar de «Leitor Ativo».
- O aviso de cancelamento da issue 2.
- Os textos auxiliares de «Recuperar» e «Verificar email», e «A eliminação é permanente».
- Os textos escritos para erros, diálogos e emails.
- Os textos legais e as duas respostas das perguntas frequentes que dependem da Laura.

## Ainda por desenhar

- Emails: estão desenhados os sete (confirmar email, redefinir palavra-passe, compra criada, comprovativo para revisão, compra aprovada, compra rejeitada e cupão), com os assuntos e botões da especificação. A frase de pagamento da «Compra criada» é a que a app usa hoje e trata por «você» («Liquide», «conserve»); falta decidir se passa a «tu».
- No painel, a cor primária passa de cacau (#513B2D) para Framboesa (#C2185B). A especificação do painel (#120) tem de ser actualizada.

## Painel de administração

- Segue a mesma estrutura da área da leitora: barra lateral branca, item activo em Rubor, nome e saída no fundo.
- No telemóvel, a barra lateral abre por um botão de menu e as tabelas passam a cartões.
- Breadcrumbs só nas páginas dentro de outras: criar, ver e editar Ebook, e o detalhe de uma compra.
- Os quatro contadores do topo do painel são uma proposta. Não estão na especificação e precisam de issue própria.
- Os separadores de estado nas listas (por exemplo, «Em validação») também são uma proposta.
- A implementação continua em Filament, com tema próprio. O que o tema não permitir deve ser confirmado no código.

## Página inicial

Pela ordem em que aparece:

- **Paleta de funcionalidades:** seis tons (Início, Notas, Streak, Medalhas, Amostra e Cupões), cada um com uma demonstração que se experimenta. Nada fica guardado.
- **Tira um da estante:** as lombadas escolhem o livro que aparece ao lado.
- **Fita contínua:** nomes de funcionalidades a passar, com botão para parar.
- **Comprar é simples:** três passos num talão.
- Perguntas frequentes, concierge e rodapé.

A confirmar antes de publicar: a frase sobre cupões para quem conquista medalhas, face às regras reais. Os campos do módulo de conteúdo do painel ainda seguem as secções da página antiga, por isso é preciso decidir o que passa a ser editável.

## Movimento

| Onde | Animação | Duração |
| --- | --- | --- |
| Conteúdo da página ao abrir | Surge e sobe 12 px, em sequência | 320 ms, atraso de 50 ms |
| Diálogos | Sobem e crescem; o fundo escurece | 260 ms |
| Menu lateral | Entra pela esquerda | 260 ms |
| Avisos | Entram pela direita | 300 ms |
| Barras de progresso | Enchem da esquerda para a direita | 700 ms |
| Botões e ligações | Encolhem ligeiramente ao tocar | 120 ms |
| Paleta da página inicial | Pincelada ao mudar de tom | 700 ms |
| Leitor: virar a página | A folha roda pela lombada; botões ou deslizar o dedo. As setas do teclado devem fazer o mesmo (não está no desenho) | 550 ms |
| Estante | Os livros caem um a um, levantam ao passar o rato e a capa abre ao escolher | Ao rolar; capa 550 ms |
| Fita | Corre sem parar; pára com o rato por cima ou no botão | 32 s por volta |
| Talão | Imprime-se linha a linha e o carimbo bate no fim | Ao rolar |

Com `prefers-reduced-motion` todas as animações e transições ficam desligadas. A entrada das secções ao rolar a página inicial é um extra: onde o navegador não a suporta, o conteúdo aparece normalmente.

## Conteúdo editável da landing (proposta por aprovar)

Usa só campos que o painel já tem, por isso os ecrãs de «Conteúdo do site» não mudam.

| Parte da landing nova | Campos do painel |
| --- | --- |
| Paleta, tom Início | Hero: eyebrow, título, texto, botões e linha de confiança |
| Paleta, tom Amostra | Amostra do leitor |
| Paleta, outros tons | Textos fixos no código |
| Tira um da estante | Livros em destaque: título, introdução, livros, mensagem sem livros, botão e preços validados. Mostra até 3 |
| Fita | Texto fixo no código |
| Comprar é simples | Como funciona: título, passos e botão |
| Perguntas frequentes e concierge | Os mesmos de hoje |
| Rodapé | CTA final e footer: só os campos do rodapé |

A decidir: a landing nova não tem a secção de avaliações das leitoras (que só aparece quando há avaliações) nem o CTA final, que existem hoje. A imagem do hero também deixa de ser usada.

## Especificação do painel (#120): alteração a fazer

Texto para colar na issue:

> A cor primária do painel passa de cacau (#513B2D) para Framboesa (#C2185B), com texto branco. O item activo da navegação usa fundo Rubor (#FFE4EC) e o texto principal é Ameixa (#2E0F33).

## Assets e verificação visual

Os ícones vão no ficheiro laudi-maison-icones.zip, incluindo o favicon.ico (16, 32 e 48 px) que substitui o `public/favicon.ico` vazio.

Lista a verificar em cada ecrã implementado:

- [ ] Cores e tipografia iguais às deste documento.
- [ ] Telemóvel (390 px) e computador (1280 px), sem deslocamento horizontal.
- [ ] Alvos de toque com pelo menos 44 px e foco visível com o teclado.
- [ ] Contraste AA; pêssego nunca com texto branco.
- [ ] Estados vazio, a carregar, erro e sucesso, quando o ecrã os tem.
- [ ] Animações conforme a tabela e desligadas com `prefers-reduced-motion`.
- [ ] Preços por validar mostram «Preço a confirmar»; sem dados de pagamento inventados.
