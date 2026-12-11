# Landing e páginas públicas — especificação de design

> Issue: [#110](https://github.com/NDias17/libraryLaudi/issues/110) · Marco: M7 · Estado: pronto para revisão
> Fonte visual: composições em [`landing/src/`](landing/src/) e exportações em [`landing/`](landing/).
> Tokens: [`leitor-mobile-tokens.md`](leitor-mobile-tokens.md). Stitch: projeto «Laudi Maison Product Design», design system «Haute Editorial Beauty».
> A landing actual em `resources/js/Pages/Welcome.tsx` é apenas o ponto de partida; este documento define a versão a implementar na [#112](https://github.com/NDias17/libraryLaudi/issues/112).

## 1. Objectivo

Definir a identidade, estrutura, conteúdo e comportamento da landing pública e das páginas públicas de livro antes da implementação da M7. O documento fecha o que pode ser feito sem a Laura e o que fica bloqueado até aos inputs dela.

A implementação, SEO técnico, animações e validação ficam nas issues [#111](https://github.com/NDias17/libraryLaudi/issues/111), [#112](https://github.com/NDias17/libraryLaudi/issues/112), [#113](https://github.com/NDias17/libraryLaudi/issues/113), [#114](https://github.com/NDias17/libraryLaudi/issues/114) e [#115](https://github.com/NDias17/libraryLaudi/issues/115).

## 2. Princípios

1. **Editorial, não aplicacional.** A landing é uma página de revista: tipografia, pausa e curadoria. Não usa a barra inferior da área autenticada.
2. **A biblioteca é o produto.** O hero e os CTAs conduzem ao catálogo, à amostra e à compra; não prometem funcionalidades que ainda não existem.
3. **Quatro cores, uma identidade.** Apenas marfim, areia, cacau e escuro, com opacidades derivadas. O Stitch gerou tokens Material 3 adicionais; são exploração e não entram na implementação.
4. **Placeholder explícito.** Tudo o que depende da Laura fica marcado como provisório; nada é apresentado como final.
5. **Mobile-first, sem peso desnecessário.** A landing tem de ser lida e percorrida num Android de gama baixa; animações e imagens entram com orçamento.
6. **Privacidade e confiança.** A landing não mostra notas, progresso, favoritos nem dados de outra leitora. O painel e a área autenticada não são indexados.

## 3. Âmbito e fora do âmbito

**Entra:** estrutura mobile/desktop, copy provisória, inventário de conteúdo, chaves de `SiteContent`, direcção de animações, acessibilidade, intenção de SEO, inputs externos e riscos.

**Fica fora:** implementação, SEO técnico, animações finais, avaliações/cupões (M6), lançamento (M8) e textos legais finais.

## 4. Identidade visual

A paleta e a tipografia oficiais continuam a ser as do leitor. A landing não introduz uma segunda identidade.

| Elemento | Valor |
| --- | --- |
| Fundo / marfim | `#F9F5E9` |
| Superfícies / areia | `#EFDFC6` |
| Acção / cacau | `#513B2D` |
| Texto / escuro | `#2A1C13` |
| Títulos | Playfair Display |
| Corpo editorial | EB Garamond |
| Interface / labels | Plus Jakarta Sans |
| Raios | 2 px, 4 px, 8 px e 12 px |
| Sombra de cartão | `0 12px 40px rgba(42, 28, 19, 0.10)` |

O HTML em `landing/src/` foi normalizado para estes valores. No Stitch, o design system «Haute Editorial Beauty» acrescenta tokens Material 3 fora da paleta; não são fonte de verdade.

### 4.1 Ecrãs

| Ecrã | Ficheiro | Cobre |
| --- | --- | --- |
| Mobile completo | [`landing/01-landing-mobile.png`](landing/01-landing-mobile.png) | Header, hero, como funciona, livros, amostra, FAQ, concierge, CTA final e footer. |
| Desktop completo | [`landing/02-landing-desktop.png`](landing/02-landing-desktop.png) | A mesma estrutura em grelha editorial de 1280 px. |

As imagens completas são a referência visual; os recortes de implementação devem seguir a secção correspondente em `landing/src/mobile.html` e `landing/src/desktop.html`.

## 5. Estrutura e conteúdo

### 5.1 Header

- Wordmark textual «Laudi Maison»; o logótipo final substitui-o quando a Laura o fornecer.
- Mobile: menu compacto (Biblioteca, Como funciona, Contacto) e «Entrar».
- Desktop: navegação centrada e CTAs «Entrar» e «Criar conta».
- Sticky, fundo marfim translúcido, sem pesquisa, notificações ou avatar.
- O header não usa a barra inferior da área autenticada.

### 5.2 Hero

- Eyebrow: «Biblioteca digital de beleza».
- Título: «Beleza que se lê, página a página.»
- Corpo: edições digitais de estética, cuidados de pele e automaquilhagem para leitura no telemóvel.
- CTA primário: «Explorar biblioteca» → `/biblioteca`.
- CTA secundário: «Criar conta» → `/register`; para leitor autenticado pode passar a «A minha biblioteca».
- Linha de confiança: «Compra validada em até 24 horas · Leitura no telemóvel».
- Imagem editorial e capa: **IMAGEM A CONFIRMAR — LAURA**. Não usar a imagem AI como definitiva.

### 5.3 Como funciona

Três passos, sem promessas de pagamento automático:

1. **Escolhe e degusta** — pré-visualização antes da compra.
2. **Compra e envia comprovativo** — Multicaixa Express ou transferência, validada pelo concierge.
3. **Lê no telemóvel** — acesso ao Ebook completo no leitor web, sem instalar aplicações.

### 5.4 Livros em destaque

- Três cartões com capa, categoria, título, descrição curta e ligação «Ver livro».
- Cartões alimentados pelo catálogo publicado; os três títulos do desenho são placeholders.
- Sem estrelas, avaliações ou testemunhos até a M6 estar fechada.
- **Preço em dois estados, nunca em simultâneo.** Enquanto a Laura não validar a lista, o valor numérico em Kz não é renderizado; cada cartão mostra apenas **«Preço a confirmar»**. Quando a lista estiver validada, mostra-se o preço do catálogo e a nota desaparece. O desenho representa o estado por validar.
- Estado vazio: mensagem editorial e CTA para `/biblioteca`; nunca um bloco em branco.

### 5.5 Amostra do leitor

- Bloco editorial com um mockup do leitor e a mensagem «Lê uma amostra antes de comprar».
- Explica tipografia, leitura **página a página ou contínua** e **zoom** — as funcionalidades que o leitor já tem. Não promete temas de leitura, tamanho de letra, leitura offline nem outras funcionalidades inexistentes.
- CTA «Ler amostra» aponta para a página pública do primeiro livro em destaque ou para `/biblioteca` se não houver livro.

### 5.6 FAQ

Quatro perguntas em acordeão:

1. Como recebo o Ebook depois da compra?
2. Posso ler no telemóvel?
3. Que formas de pagamento aceitam?
4. O acesso ao Ebook expira?

Cada linha é um `button` com `aria-expanded`; o conteúdo responde em português europeu e não inventa políticas. As respostas finais dependem da Laura.

### 5.7 Concierge / contacto

- Título «Concierge Laudi Maison».
- Texto sobre escolha de edição e validação de pagamento.
- Horário e localização: Luanda · WAT.
- Número e link de WhatsApp: **CONTACTO A CONFIRMAR — LAURA**.
- **Estado sem número:** o botão «Falar no WhatsApp» não é renderizado e mostra-se apenas «Contacto em preparação». Não se mostra um botão inactivo nem um número de demonstração. O desenho representa este estado.
- **Estado com número:** quando a Laura confirmar o número, o botão «Falar no WhatsApp» substitui «Contacto em preparação»; os dois nunca aparecem juntos.

### 5.8 CTA final

«Começa pela biblioteca», com «Explorar biblioteca» e «Criar conta» / «A minha biblioteca» conforme a sessão.

### 5.9 Footer

- Wordmark e descrição curta.
- Colunas: Biblioteca, Ajuda, Legal.
- Termos e condições; Política de privacidade.
- Copyright «© 2026 Laudi Maison. Todos os direitos reservados.».
- Instagram e WhatsApp só aparecem quando a Laura confirmar os URLs; até lá, os links não são renderizados.
- Nota de conteúdo provisório fora da versão de produção.

## 6. Inventário de conteúdo e inputs da Laura

| Input | Estado actual | O que falta | Pode avançar sem? |
| --- | --- | --- | --- |
| Paleta | Aprovada nos tokens do leitor | — | Sim |
| Tipografia | Playfair, EB Garamond, Plus Jakarta nos tokens | Confirmação final da Laura | Sim, com a fonte actual |
| Logótipo | Não existe; favicon vazio | SVG/PNG, monograma e área de respiro | Sim, wordmark textual |
| Copy | Copy provisória no Stitch | Aprovação editorial | Sim, marcada como provisória |
| Contactos | `config/purchases.php` tem campos opcionais | WhatsApp, email, horário e morada | Sim, CTA oculto se vazio |
| Legal | Sem páginas finais | Termos e privacidade fornecidos ou aprovados | Sim, links marcados |
| Preços | Preços existem na base de dados | Lista final em Kz confirmada | Sim, escondendo o valor e mostrando «Preço a confirmar» |
| Imagens | Placeholders gerados no Stitch | Fotografia/capas com direitos | Sim, com marca de placeholder |
| Redes | Nenhum link confirmado | Instagram/WhatsApp finais | Sim, ocultar se vazio |
| Avaliações | M6 não implementada | Estrelas/comentários | Sim, não mostrar |

## 7. Contrato de `SiteContent`

A implementação pertence à [#111](https://github.com/NDias17/libraryLaudi/issues/111). As chaves são únicas, versionadas e editáveis no painel. Tipos: `text`, `textarea`, `url`, `image`, `json` e `boolean`. Todas têm fallback no código e validação no painel.

### 7.1 Marca e SEO base

| Chave | Tipo | Fallback | Notas |
| --- | --- | --- | --- |
| `site.name` | text | `Laudi Maison` | Aprovado |
| `site.logo_path` | image | `null` | Usa wordmark se vazio |
| `site.logo_alt` | text | `Laudi Maison` | — |
| `site.default_meta_title` | text | `Laudi Maison — Biblioteca digital de beleza` | SEO #113 |
| `site.default_meta_description` | textarea | `Ebooks de estética, cuidados de pele e automaquilhagem para ler no telemóvel.` | SEO #113 |
| `site.og_image_path` | image | `null` | Fallback para capa em páginas de livro |

### 7.2 Hero

| Chave | Tipo | Fallback | Notas |
| --- | --- | --- | --- |
| `landing.hero.eyebrow` | text | `Biblioteca digital de beleza` | — |
| `landing.hero.title` | text | `Beleza que se lê, página a página.` | Copy provisória |
| `landing.hero.body` | textarea | `Edições digitais de estética, cuidados de pele e automaquilhagem para uma leitura serena no telemóvel.` | Copy provisória |
| `landing.hero.primary_label` | text | `Explorar biblioteca` | — |
| `landing.hero.primary_url` | url | `/biblioteca` | Rota interna |
| `landing.hero.secondary_label` | text | `Criar conta` | Para sessão autenticada: «A minha biblioteca» |
| `landing.hero.secondary_url` | url | `/register` | Para sessão autenticada: `/minha-biblioteca` |
| `landing.hero.trust_line` | text | `Compra validada em até 24 horas · Leitura no telemóvel` | — |
| `landing.hero.image_path` | image | `null` | Placeholder até Laura |
| `landing.hero.image_alt` | text | `Ebook da Laudi Maison junto a um telemóvel com o leitor aberto` | — |

### 7.3 Como funciona

| Chave | Tipo | Fallback | Notas |
| --- | --- | --- | --- |
| `landing.how.title` | text | `Como funciona` | — |
| `landing.how.steps` | json | três passos do desenho | Array `{title, body}`; máximo 6 |
| `landing.how.cta_label` | text | `Ver o catálogo` | Opcional |
| `landing.how.cta_url` | url | `/biblioteca` | Opcional |

### 7.4 Livros em destaque

| Chave | Tipo | Fallback | Notas |
| --- | --- | --- | --- |
| `landing.books.title` | text | `Livros em destaque` | — |
| `landing.books.intro` | textarea | `Edições digitais disponíveis para leitura imediata após validação.` | — |
| `landing.books.featured_slugs` | json | `[]` | Slugs de Ebooks publicados; se vazio, usa os mais recentes |
| `landing.books.empty_message` | text | `A biblioteca está a ser preparada.` | Estado vazio |
| `landing.books.cta_label` | text | `Ver livro` | — |
| `landing.books.prices_validated` | boolean | `false` | `false`: esconde o preço e mostra `price_note`; `true`: mostra o preço do catálogo e esconde a nota |
| `landing.books.price_note` | text | `Preço a confirmar` | Só visível enquanto `prices_validated` for `false` |

### 7.5 Amostra

| Chave | Tipo | Fallback | Notas |
| --- | --- | --- | --- |
| `landing.sample.eyebrow` | text | `Leitor Laudi Maison` | — |
| `landing.sample.title` | text | `Lê uma amostra antes de comprar` | — |
| `landing.sample.body` | textarea | `Conhece a tipografia, a leitura página a página ou contínua e o zoom antes de decidir.` | Copy provisória |
| `landing.sample.cta_label` | text | `Ler amostra` | — |
| `landing.sample.image_path` | image | `null` | Mockup/recorte do leitor |
| `landing.sample.image_alt` | text | `Leitor Laudi Maison num telemóvel` | — |

### 7.6 FAQ

| Chave | Tipo | Fallback | Notas |
| --- | --- | --- | --- |
| `landing.faq.title` | text | `Perguntas frequentes` | — |
| `landing.faq.intro` | textarea | `Respostas sobre compra, validação manual e leitura no telemóvel.` | — |
| `landing.faq.items` | json | quatro perguntas do desenho | Array `{question, answer}`; máximo 10 |

### 7.7 Concierge / contacto

| Chave | Tipo | Fallback | Notas |
| --- | --- | --- | --- |
| `landing.contact.eyebrow` | text | `Concierge Laudi Maison` | — |
| `landing.contact.title` | text | `Falar com o concierge` | — |
| `landing.contact.body` | textarea | `Apoio na escolha do livro e na validação do comprovativo. A validação demora até 24 horas.` | Copy provisória |
| `landing.contact.whatsapp_label` | text | `Falar no WhatsApp` | — |
| `landing.contact.whatsapp_number` | text | `+244 924 619 310` | Se vazio, esconde o CTA |
| `landing.contact.hours` | text | `Atendimento em Luanda · WAT` | Horário a confirmar com a Laura |
| `landing.contact.location` | text | `Luanda, Angola` | Confirmar |
| `landing.contact.pending_label` | text | `Contacto em preparação` | Visível só sem número |

### 7.8 CTA final e footer

| Chave | Tipo | Fallback | Notas |
| --- | --- | --- | --- |
| `landing.final_cta.title` | text | `Começa pela biblioteca` | — |
| `landing.final_cta.primary_label` | text | `Explorar biblioteca` | — |
| `landing.final_cta.primary_url` | url | `/biblioteca` | — |
| `landing.final_cta.secondary_label` | text | `Criar conta` | Sessão autenticada: `A minha biblioteca` |
| `landing.final_cta.secondary_url` | url | `/register` | Sessão autenticada: `/minha-biblioteca` |
| `landing.footer.description` | textarea | `Biblioteca digital de beleza e automaquilhagem pensada para leitura no telemóvel.` | Copy provisória |
| `landing.footer.legal_label` | text | `Termos e condições` | — |
| `landing.footer.legal_url` | url | `/termos` | Página a criar/aprovar |
| `landing.footer.privacy_label` | text | `Privacidade` | — |
| `landing.footer.privacy_url` | url | `/privacidade` | Página a criar/aprovar |
| `landing.footer.copyright` | text | `© 2026 Laudi Maison. Todos os direitos reservados.` | Ano dinâmico no código |
| `landing.footer.instagram_url` | url | `https://www.instagram.com/laudimaison_makeup` | Ocultar se vazio |
| `landing.footer.tiktok_url` | url | `https://www.tiktok.com/@laudimaison_makeup` | Ocultar se vazio |
| `landing.footer.whatsapp_url` | url | `https://wa.me/244924619310` | Ocultar se vazio |

### 7.9 Regras de conteúdo

- O painel valida URLs internas e imagens; campos vazios usam fallback.
- Chaves de imagem vazias escondem a imagem ou usam o placeholder de desenvolvimento.
- O conteúdo é cacheado e invalidado ao guardar; detalhes na #111.
- Textos legais, contactos e preços não podem ser inventados no código.
- Preço numérico e «Preço a confirmar» são mutuamente exclusivos; a regra é controlada por `landing.books.prices_validated`.
- Links de contacto e redes sociais vazios não são renderizados; não se usam URLs de demonstração.
- Nenhuma chave expõe notas, progresso, favoritos ou dados de leitoras.

### 7.10 Páginas legais

| Chave | Tipo | Fallback | Notas |
| --- | --- | --- | --- |
| `legal.terms.title` | text | `Termos e condições` | Título da página `/termos` |
| `legal.terms.body` | textarea | Texto provisório | Texto aprovado pela Laura; parágrafos, `##`, `**negrito**` e links |
| `legal.privacy.title` | text | `Privacidade` | Título da página `/privacidade` |
| `legal.privacy.body` | textarea | Texto provisório | Texto aprovado pela Laura; parágrafos, `##`, `**negrito**` e links |

Os textos legais só são considerados finais depois da aprovação da Laura. Até lá,
as páginas mantêm o aviso de conteúdo provisório no footer.

## 8. Animações e acessibilidade

- Entradas suaves por CSS/scroll, sem biblioteca pesada e sem parallax em mobile.
- `prefers-reduced-motion` remove transições, animações de entrada e scroll suave.
- FAQ com `aria-expanded`; botões, links e cards com foco visível e alvos de 44×44 px.
- Um único `h1` por página; secções com headings hierárquicos; skip link para o conteúdo.
- Imagens com `alt` descritivo; imagens decorativas com `alt=""`; galeria de capas com texto alternativo.
- Contraste: escuro sobre marfim/areia e marfim sobre cacau. O realce de estado não é a única indicação.
- O hero não deve bloquear a leitura em ecrãs pequenos; texto e CTAs acima da dobra.

## 9. Breakpoints e desempenho

| Breakpoint | Comportamento |
| --- | --- |
| `< 640px` | Uma coluna, header compacto, hero vertical, cartões de livro empilhados. |
| `640–1023px` | Grelha de 2 colunas para passos e livros; hero ainda vertical ou 2 colunas. |
| `>= 1024px` | Header completo, hero em 2 colunas, 3 passos e 3 livros em linha, FAQ em 2 colunas. |
| `>= 1280px` | Largura máxima 1200–1280 px; margens editoriais maiores. |

- Imagem do hero com prioridade; restantes com `loading="lazy"` e dimensões reservadas.
- Sem carrossel automático; sem vídeo de fundo; sem fontes extra.
- Orçamento inicial da M7: Lighthouse mobile ≥ 90 em desempenho e acessibilidade; LCP do hero a medir na #114. Ajustar na validação, não inventar números finais.

## 10. Intenção de SEO

- `/`, `/biblioteca` e `/biblioteca/{slug}` indexáveis; título, descrição, canonical e Open Graph.
- Área do leitor, notas, favoritos, progresso, compras, conta e painel com `noindex`.
- `sitemap.xml` com páginas públicas e `robots.txt` a apontar para ele.
- Dados estruturados `Organization` na landing e `Book` nas páginas de livro.
- Sem texto escondido, sem keyword stuffing e sem reviews fictícias.

### 10.1 Decisão de renderização

As páginas públicas — `/`, `/biblioteca` e `/biblioteca/{slug}` — usam **Inertia SSR**, reaproveitando as páginas React existentes. A área autenticada continua a ser renderizada no cliente.

- O SSR entrega o HTML, o `<head>` e os dados estruturados no primeiro pedido, sem depender de JavaScript para o conteúdo crítico.
- A aplicação Laravel arranca um processo Node de SSR; em produção e no `compose.yaml` existe um serviço dedicado. Se o processo estiver indisponível, o Inertia cai para render no cliente, sem bloquear a resposta.
- A [#112](https://github.com/NDias17/libraryLaudi/issues/112) implementa `resources/js/ssr.tsx`, o entrypoint SSR no Vite e o arranque do serviço; a [#113](https://github.com/NDias17/libraryLaudi/issues/113) valida o HTML servido, meta tags, canonical, sitemap e dados estruturados.
- A decisão evita manter duas árvores de componentes (Blade e React) e mantém uma única fonte de verdade visual.

A implementação detalhada fica na [#113](https://github.com/NDias17/libraryLaudi/issues/113).

## 11. Riscos e decisões em aberto

1. **Identidade final** — sem logo, tipografia confirmada e imagens, a landing não é final. Usar placeholders explícitos.
2. **Legal** — termos e privacidade têm de ser fornecidos ou aprovados; os links não podem apontar para páginas inexistentes em produção.
3. **Preços** — a lista em Kz tem de ser confirmada; enquanto não for, o valor numérico fica oculto e mostra-se apenas «Preço a confirmar».
4. **Contactos** — WhatsApp/email/horário têm de ser reais; sem número, o botão não é renderizado e mostra-se «Contacto em preparação».
5. **SSR** — decidido Inertia SSR para as páginas públicas. O risco passa a ser operacional: o processo Node tem de estar monitorizado e o fallback client-side testado.
6. **Stitch** — os ecrãs são exploração. O HTML normalizado em `landing/src/` usa os quatro tokens oficiais; as imagens geradas são placeholders.

## 12. Handoff

- **#111** — criar `SiteContent` e o editor do painel com as chaves acima.
- **#112** — implementar a landing e as páginas públicas com os componentes existentes, incluindo o entrypoint Inertia SSR.
- **#113** — aplicar meta tags, canonical, sitemap, robots e dados estruturados sobre o HTML servido pelo SSR.
- **#114** — animações, acessibilidade e orçamento de desempenho.
- **#115** — validar a M7 em desktop/mobile e registar `docs/m7-validation.md` e capturas.

## 13. Como reproduzir o desenho

A fonte visual está em [`landing/src/`](landing/src/README.md). As imagens foram exportadas do Stitch e depois redesenhadas com os tokens oficiais. Para regenerar:

```bash
chrome --headless=new --hide-scrollbars \
  --force-device-scale-factor=2 --window-size=390,7100 \
  --screenshot=docs/design/landing/01-landing-mobile.png \
  "file:///…/docs/design/landing/src/mobile.html"

chrome --headless=new --hide-scrollbars \
  --force-device-scale-factor=2 --window-size=1280,4870 \
  --screenshot=docs/design/landing/02-landing-desktop.png \
  "file:///…/docs/design/landing/src/desktop.html"
```

O HTML usa Tailwind via CDN e Google Fonts; é uma fonte de design, não uma dependência de produção. A implementação deve reutilizar os componentes e o CSS do projeto, sem importar este HTML para a aplicação.
