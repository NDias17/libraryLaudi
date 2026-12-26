# A minha conta — desenho da página

> **Actualizado pela #191:** a paleta, a tipografia e a navegação seguem agora [`design-system.md`](design-system.md).
> A navegação tem os cinco itens do desenho (Início, Biblioteca, Notas, Cupões e Perfil): barra inferior no telemóvel e barra lateral no desktop.
> As medalhas ficam dentro da Biblioteca; staff entra directamente no `/painel` (Filament). Evidência em [`../qa/conta-redesign/`](../qa/conta-redesign/README.md).

Extensão do ecrã 10 de [`streak-medalhas.md`](streak-medalhas.md): esse ecrã cobre apenas o cartão «O meu ritmo». Esta página define a hierarquia completa do `/dashboard`.

## Princípios

- Mobile-first: uma coluna até 640 px; duas colunas para notas/medalhas a partir de `sm`.
- Paleta do leitor: marfim `#F9F5E9`, areia `#EFDFC6`, cacau `#513B2D` e tinta `#2A1C13`.
- Cartões com raio `12px`, borda areia e sombra discreta; alvos de toque com pelo menos 44 px.
- Sem duplicar o leitor: a página apenas resume e liga às áreas reais.

## Hierarquia

1. Cabeçalho da aplicação já existente, com o título «A minha conta».
2. Saudação «Olá, {primeiro nome}.» e subtítulo «O teu ritmo e a tua biblioteca.».
3. Bloco «O meu ritmo» (slot do cartão do #108), logo abaixo da saudação.
4. Bloco «A minha biblioteca»: contagem de livros, «Continuar a ler» quando existe progresso e ligação para `/minha-biblioteca`; estado vazio com ligação para o catálogo.
5. Dois blocos lado a lado no desktop: «As minhas notas» e «As minhas medalhas», com contagens e ligações para `/notas` e `/biblioteca/medalhas`.
6. Bloco «Perfil» com ligação para `/profile`.
7. `admin`/`developer` não usam `/dashboard`: o login e qualquer acesso ao dashboard redireccionam directamente para `/painel` (Filament).

## Estados por bloco

| Estado | Comportamento |
| --- | --- |
| Vazio | Texto curto em português e acção para começar; nunca bloqueia os outros blocos. |
| Carregamento | Esqueleto com `role="status"` e altura semelhante ao cartão. |
| Erro | Mensagem com `role="alert"`, sem impedir o resto da página. |

Os dados vêm do servidor já prontos; os estados de carregamento/erro estão preparados no componente de cartão para quando um bloco passar a carregar de forma independente.

## Acessibilidade e privacidade

- `h1` para a saudação, `h2` para cada bloco e `aria-label` nos cartões.
- `:focus-visible` com contorno cacau em todas as ligações.
- Página privada com `noindex, nofollow` no HTML inicial.
- Apenas dados do leitor autenticado; nenhuma contagem ou título de outra conta.

Evidência real em [`../qa/dashboard/`](../qa/dashboard/README.md).
