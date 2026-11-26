# Leitor móvel — especificação de design

> Issue: [#27](https://github.com/NDias17/libraryLaudi/issues/27) · Marco: M1 · Estado: proposta para revisão
> Fonte de design: projeto Stitch «Mobile Ebook Reader Design» (ID `17285962212582240978`), design system «Haute Editorial Reader».
> Os ecrãs estão exportados em [`leitor-mobile/`](leitor-mobile/) para revisão sem depender do acesso ao Stitch.

## 1. Objetivo

Definir a experiência de leitura no telemóvel antes da implementação do leitor MVP (#29): duas vistas de leitura, gestos, controlos e estados. A referência visual está nos ecrãs do Stitch; este documento fixa o comportamento e os critérios verificáveis.

## 2. Princípios

1. **A leitura é o produto.** O conteúdo ocupa o ecrã; a interface recolhe-se.
2. **Mobile-first.** Concebido para uma mão, com áreas de toque generosas.
3. **Mobile-first, não mobile-only.** Em ecrãs maiores o conteúdo mantém uma largura de leitura confortável.
4. **Sem surpresas.** Gestos previsíveis, estados explícitos e nada de movimento que distraia.
5. **Acesso decidido no servidor.** O leitor nunca recebe o PDF inteiro; pede páginas a uma rota autorizada (`PLANO.md`, secção 3.4).

## 3. Ecrãs de referência

| Ecrã | Ficheiro | Cobre |
|---|---|---|
| Ecrã 1 — Leitura Página a Página | [`leitor-mobile/01-pagina-a-pagina.png`](leitor-mobile/01-pagina-a-pagina.png) | Vista principal, HUD, progresso |
| Ecrã 2 — Leitura Contínua | [`leitor-mobile/02-continua.png`](leitor-mobile/02-continua.png) | Vista de scroll contínuo |
| Ecrã 3 — Controlos e Navegação | [`leitor-mobile/03-controlos-navegacao.png`](leitor-mobile/03-controlos-navegacao.png) | Índice, definições de leitura, marcador |
| Ecrã 4 — Estados de Carregamento | [`leitor-mobile/04-carregamento.png`](leitor-mobile/04-carregamento.png) | Carregamento inicial e pré-carregamento |
| Ecrã 5 — Estados de Erro | [`leitor-mobile/05-erro.png`](leitor-mobile/05-erro.png) | Falha de rede/página e acesso negado |
| Ecrã 6 — Fim do Livro | [`leitor-mobile/06-fim-do-livro.png`](leitor-mobile/06-fim-do-livro.png) | Fim do livro e acção seguinte |

## 4. Duas vistas de leitura

### 4.1 Página a página (por defeito no telemóvel)

- Uma página de cada vez, **ajustada à largura** do ecrã.
- Navegação por **swipe horizontal** e por toque nas margens.
- Indicador de posição sempre visível no HUD inferior (`14 / 280` + percentagem).
- A página seguinte é pré-carregada em segundo plano.
- As dimensões vêm do servidor (`EbookPage.width/height`), pelo que os três tipos de design de PDF não exigem código distinto.

### 4.2 Contínua

- Scroll vertical contínuo entre páginas.
- O HUD inferior mostra a página que está maioritariamente visível.
- As páginas são carregadas à medida que entram na viewport, com pré-carregamento da seguinte.
- Alternância entre vistas no painel de definições de leitura; a escolha é lembrada por utilizador.

### 4.3 Regra de transição

A vista escolhida persiste localmente. Ao reabrir um livro, retoma na última página lida (`ReadingProgress`), na vista preferida.

## 5. Gestos

| Gesto | Vista | Acção | Notas |
|---|---|---|---|
| Swipe horizontal | Página a página | Página seguinte / anterior | Limiar de ~20% da largura; animação curta |
| Scroll vertical | Contínua | Avançar / recuar no livro | Scroll nativo, sem bloquear |
| Pinça | Ambas | Zoom contínuo | Centro no ponto médio dos dedos |
| Duplo toque | Ambas | Alternar zoom: ajustar à largura ↔ ~2× | Centrado no ponto tocado |
| Arrastar (pan) | Ambas, com zoom | Mover a página ampliada | Limites nas bordas da página |
| Toque no centro | Ambas | Mostrar / ocultar HUD | Não interfere com selecção de texto |
| Toque na margem esquerda/direita | Página a página | Página anterior / seguinte | Zona de ~12% da largura |
| Pressão longa | Ambas | (Fora do âmbito) selecção para notas | Previsto para M4 |

Regras:

- O swipe horizontal **não** navega quando a página está ampliada; nesse caso faz pan.
- O zoom nunca reduz abaixo do ajuste à largura.
- Gestos respeitam `prefers-reduced-motion`: sem animações de transição, mudança instantânea.

## 6. Controlos e HUD

### 6.1 Barra superior (translúcida, auto-oculta)

- Voltar à biblioteca.
- Título do livro e, quando existir, capítulo.
- Marcador (favoritar página) e acesso ao índice.
- Fundo marfim translúcido com desfoque; recolhe ao tocar no centro.

### 6.2 Barra inferior (translúcida, auto-oculta)

- Régua de progresso com preenchimento.
- Número de página e percentagem (`14 / 280`, `5%`).
- Acesso às definições de leitura.

### 6.3 Painel de definições de leitura (gaveta inferior)

- Tamanho de letra.
- Espaçamento entre linhas.
- Tema de leitura: marfim (claro) e marfim escuro (noite).
- Alternância entre vista página a página e contínua.

### 6.4 Índice

- Lista de capítulos/páginas.
- Salto directo para a página escolhida.

## 7. Estados

| Estado | Quando | Comportamento visual |
|---|---|---|
| Carregamento inicial | A abrir o livro | Ecrã 4: indicador discreto sobre o fundo marfim; sem saltos de layout |
| Pré-carregamento | Página seguinte a caminho | Silencioso; se falhar, mantém a página actual e tenta de novo |
| Erro de rede | Página não carrega | Ecrã 5: mensagem clara + «Tentar novamente» |
| Acesso negado | Sem compra aprovada e fora da degustação | Ecrã 5: explica o motivo e oferece comprar/voltar |
| Fim do livro | Última página | Ecrã 6: conclusão e acção seguinte (avaliar, voltar à biblioteca) |
| Movimento reduzido | `prefers-reduced-motion` | Sem animações; transições instantâneas |

Regras:

- Nenhum estado de erro expõe detalhes técnicos.
- O erro de acesso é sempre decidido no servidor; o cliente apenas apresenta o resultado.
- O carregamento nunca mostra a página seguinte antes de estar pronta (evita páginas em branco).

## 8. Acessibilidade

- Áreas de toque mínimas de **44×44 px**.
- Contraste de texto conforme o design system (marfim/castanho), testado para leitura prolongada.
- Todos os controlos com rótulo acessível (não depender só de ícone).
- Foco visível para navegação por teclado em ecrãs maiores.
- Respeito por `prefers-reduced-motion` e por tamanhos de texto do sistema quando aplicável.

## 9. Comportamento e limites

- O servidor decide o direito de acesso a cada página e impõe a degustação (`preview_pages`).
- O leitor pede páginas individualmente; não recebe o PDF completo.
- Respostas de página com cache apenas privada, nunca partilhada.
- Limite de pedidos por minuto contra extracção em massa.
- As dimensões da página vêm do servidor; o cliente não assume um formato fixo.

## 10. Mapa ecrã → critério de aceitação (#27)

| Critério | Coberto por |
|---|---|
| Ecrãs para as duas vistas | Ecrãs 1 e 2 |
| Gestos e controlos especificados | Secções 5 e 6 + Ecrã 3 |
| Estados de erro e carregamento desenhados | Ecrãs 4, 5 e 6 + secção 7 |
| Design revisto pelo Marcilio | Revisão do PR |
| Aprovado versionado/ligado no repositório | Este documento + PNGs + projeto Stitch partilhado |

## 11. Fora do âmbito

Notas, progresso detalhado, favoritos, avaliações, medalhas e cupões. A selecção de texto para notas entra em M4.

## 12. Referências

- [`PLANO.md`](../../PLANO.md) — secções 3.4 (Leitor), 3.13 (Animações) e 6.3 (Desenvolvimento).
- [`docs/quality.md`](../quality.md) — Definition of Done.
- Tokens visuais: [`leitor-mobile-tokens.md`](leitor-mobile-tokens.md).
