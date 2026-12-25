# Painel de administração — especificação de design

> Nota: o tema visual do painel foi actualizado na [#193](https://github.com/NDias17/libraryLaudi/issues/193)
> para a paleta da ronda 1 do redesign. Ver [`design-system.md`](design-system.md) e a
> evidência em [`docs/qa/painel-redesign/`](../qa/painel-redesign/README.md).
>
> Issue: [#120](https://github.com/NDias17/libraryLaudi/issues/120) · Estado: pronto para revisão
> Evidência visual: [`docs/qa/painel/`](../qa/painel/README.md)
> Regras de produto: [`PLANO.md`](../../PLANO.md)

## 1. Objetivo

Transformar a página inicial do painel Filament (`/painel`) num ponto de partida
por papel. A administração vê o que precisa de decisão editorial; o developer vê
o estado técnico. Quem chega ao painel não deve ter de procurar a tarefa do dia
no menu.

A implementação vive em `app/Filament/Pages/Dashboard.php` e nos widgets de
`app/Filament/Widgets/`. A visibilidade é decidida por `canView()` em cada
widget, não por condicionais na view.

## 2. Papéis

| Papel | O que vê no painel | O que não vê |
| --- | --- | --- |
| Administração | Compras por validar, Ebooks a processar ou com falha, notificações recentes, atalhos editoriais | Estado técnico (fila, armazenamento, versões) |
| Developer | Estado do sistema (fila, falhas, armazenamento, versões), Ebooks a processar ou com falha, atalhos técnicos | Compras por validar e notificações da conta de administração |
| Leitora | Nada — o painel exige um papel com acesso | — |

O developer continua com acesso ao recurso de Compras definido nas issues
anteriores; esta página não expõe dados de leitoras nem duplica essa lista.

## 3. Widgets

| Widget | Papel | Conteúdo | Vazio |
| --- | --- | --- | --- |
| `PendingPurchases` | admin | Código, Ebook, quando foi enviada e acção para abrir a compra | «Sem compras por validar» |
| `EbooksNeedingAttention` | admin, developer | Ebooks em processamento ou com falha, com estado e última actualização | «Nada à espera» |
| `RecentNotifications` | admin | Últimas cinco notificações da própria conta | «Ainda sem notificações» |
| `AdminShortcuts` | admin | Ebooks, Compras, Conteúdo do site, Regras de leitura | — |
| `SystemStatus` | developer | Fila, falhas na fila, espaço livre no disco, versões de PHP e Laravel | Valores a zero ou «Indisponível» |
| `DeveloperShortcuts` | developer | Ebooks, Conteúdo do site, Regras de leitura | — |

Cada linha das tabelas abre o registo existente; os atalhos apontam apenas para
páginas que existem no painel. Não há atalho para Utilizadores, porque esse
recurso não existe.

## 4. Privacidade

- O widget de notificações consulta só a conta autenticada.
- O estado técnico conta linhas de `jobs` e `failed_jobs` e lê o disco; não toca
  em tabelas de leitoras.
- Os widgets de compras e Ebooks mostram o código de referência e o título, não
  nome, email ou telefone. Esses dados ficam na página da compra, com o acesso
  já definido no recurso.

## 5. Cores e tema

Actualizado com a entrega final do designer (#188): a cor primária do painel
passa de cacau (`#513B2D`) para **Framboesa** (`#C2185B`), com texto branco. O
item activo da navegação usa fundo **Rubor** (`#FFE4EC`) e o texto principal é
**Ameixa** (`#2E0F33`). Superfícies brancas, texto secundário `#6B4A6E` e
linhas `#E7E0E6`.

O tema próprio (`resources/css/filament/admin/theme.css`) importa o tema do
Filament e declara os tokens `laudi-*`; os nomes antigos ficam como aliases até
à reestruturação da #193.

Aplicação directa dos tokens:

- **Atalhos:** cartões brancos, contorno em linha, ícone em framboesa e texto
  em ameixa (com variantes mais claras para descrição e estados).
- **Notificações:** separadores em linha, título em ameixa e texto secundário
  em `#6B4A6E`.
- **Tabelas e restantes componentes Filament:** mantêm as superfícies neutras
  do Filament, para não perder contraste em linhas, badges e estados de foco.
  A identidade vem dos cartões, ícones e da primária em framboesa.

## 6. Estados e layout

- Estados vazios com uma frase que explica o que vai aparecer ali, sem tom de
  culpa.
- Uma coluna até `xl` e duas colunas a partir daí: em tablet a largura da barra
  lateral deixa as tabelas demasiado estreitas para duas colunas.
- Tabelas empilhadas em mobile (`stackedOnMobile`): cada linha vira etiqueta e
  valor dentro do cartão, sem colunas fora do ecrã nem scroll horizontal.
- Acções de linha em botão de ícone com tooltip, para o texto não ser cortado.
- Sem scroll horizontal em 390, 1024 e 1440 px.

## 7. Fora do âmbito

- Novos recursos de painel (por exemplo, gestão de utilizadores).
- Métricas de leitura agregadas ou listagens de leitoras.
- Alterações ao fluxo de validação de compras, que continua no recurso próprio.
