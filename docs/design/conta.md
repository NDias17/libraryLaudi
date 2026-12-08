# A minha conta — desenho e especificação

Extensão do documento da #104 (`docs/design/streak-medalhas.md`) para a página
completa do #118. O cartão «O meu ritmo» continua a ser o especificado na #104;
esta página acrescenta os restantes blocos e os estados.

## 1. Princípios

1. **Uma página, seis blocos.** Ritmo, biblioteca, medalhas, notas, perfil e
   painel (staff). Nada duplica o leitor.
2. **Só os dados de quem está autenticado.** Todas as contagens partem da
   relação do utilizador; não há números globais.
3. **Nunca bloquear a página toda.** Um bloco que falhe fica indisponível e os
   restantes continuam a funcionar.
4. **Copy sem culpa.** «Ainda não tens favoritos», «Ainda sem notas», «Ainda sem
   medalhas». Nunca «não leste», «falhaste» ou contagens decrescentes.
5. **Quatro cores.** Marfim `#F9F5E9`, areia `#EFDFC6`, cacau `#513B2D`,
   escuro `#2A1C13`. Sem novas cores.

## 2. Estrutura

| Ordem | Bloco | Conteúdo | Ação principal |
| --- | --- | --- | --- |
| 1 | Cabeçalho | «Olá, {primeiro nome}», título «A minha conta» e uma linha de contexto | — |
| 2 | O meu ritmo | Cartão completo da #104 | Ver medalhas |
| 3 | A minha biblioteca | «Continuar a ler» com progresso e contagem de favoritos publicados | Continuar / Ver biblioteca |
| 4 | As minhas medalhas | `{ganhas} de {total}` e a próxima medalha | Ver medalhas |
| 5 | As minhas notas | Total de notas e explicação | Ver notas |
| 6 | Perfil | Nome, email e ligação | Editar perfil |
| 7 | Painel | Só `admin` e `developer` | Abrir painel |

A biblioteca ocupa a largura toda porque é o bloco com mais conteúdo
(progresso + capa). Em `lg` os restantes cartões alinham em três colunas.

### 2.1 Navegação

- Cabeçalho mínimo: marca, «Catálogo» e, só para leitoras, «A minha
  biblioteca». O perfil e o painel vivem nos cartões, não na barra.
- Staff não vê ligações de leitura (biblioteca, notas, medalhas).

## 3. Estados

| Bloco | Vazio | Indisponível |
| --- | --- | --- |
| Ritmo | «Ainda sem sequência», maior «—» e folga «Guardada» | «O ritmo indisponível agora. O resto da página continua a funcionar.» |
| Biblioteca | «Ainda não tens favoritos…» + «Explorar catálogo» | Texto de indisponível + «Abrir biblioteca» |
| Medalhas | «Ainda sem medalhas» + primeira medalha | Texto de indisponível + «Ver medalhas» |
| Notas | «Ainda sem notas» + como criar | Texto de indisponível + «Ver notas» |
| Perfil | Nunca vazio (nome e email existem) | — |
| Painel | Só aparece a staff | — |

### 3.1 Carregamento e erro

- A página é servida numa única resposta Inertia; o carregamento visível é a
  barra de progresso global do Inertia, sem blocos a chegar fora de ordem.
- Cada bloco é preparado em separado no servidor (`rescue`). Uma falha numa
  contagem não impede a resposta: o bloco degrada para «indisponível» e é
  registada no log, em vez de mostrar 500 na página toda.
- Não há pedidos por bloco, por isso não há spinners independentes nem
  esqueletos que mudem de altura depois do primeiro render.

## 4. Acessibilidade

- Um `h1` («A minha conta») e um `h2` por bloco, ligados por
  `aria-labelledby`.
- Alvos de toque com pelo menos 44 px (`min-h-11`).
- Foco visível com contorno cacau em todas as ligações e botões.
- Texto de apoio a 70% e nunca abaixo de 60% de opacidade sobre marfim.
- Sem animações de entrada; a página respeita `prefers-reduced-motion` por não
  animar.
- Página privada com `noindex, nofollow`.

## 5. Dados do servidor

`DashboardController` devolve:

- `rhythm` — estado da #104, só para leitoras.
- `library.favorites_count` — favoritos com Ebook publicado.
- `library.continue_reading` — último progresso em Ebook publicado, com capa e
  percentagem.
- `notes_count` — notas da própria leitora.
- `urls` — biblioteca, catálogo, notas, medalhas, perfil e painel.

Staff recebe `rhythm`, `library` e `notes_count` a `null`, e só vê perfil e
painel. Nenhum campo expõe dados de outra conta.

## 6. Fora do âmbito

Listagem de compras (não há rota de índice), reestruturação do leitor, landing,
avaliações e cupões.

## 7. Evidência

Capturas reais em `docs/qa/conta/`:

| Ficheiro | Ecrã |
| --- | --- |
| `01-leitora-mobile.png` | Leitora com ritmo, biblioteca, medalhas, notas e perfil em mobile |
| `02-leitora-desktop.png` | A mesma página em desktop |
| `03-staff-desktop.png` | Admin: só perfil e painel, sem dados de leitora |
| `04-vazia-mobile.png` | Leitora sem favoritos, notas ou medalhas |
