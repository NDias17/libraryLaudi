# Laudi Maison — Mapa de Produto, Páginas e UI/UX para Redesign

> Issue: [#185](https://github.com/NDias17/libraryLaudi/issues/185) · Milestone: **M9 · Performance, UI/UX e testes**
> Data de referência: 2026-12-22 · Estado: produção em fase de testes (não é lançamento público)
>
> **Para quem é este documento:** designer UI/UX / Design Gráfico responsável pelo redesign da aplicação. Lê-o como contrato de produto: o que existe, para quem, com que dados, acções, estados e restrições. O redesign pode mudar a apresentação visual, componentes, animações, onboarding e organização visual — **não pode inventar conteúdo, preços, contactos, obrigações legais, funcionalidades ou permissões** que não estejam aqui.

## 0. Regras para o designer

1. **Preservar fluxos e permissões.** O mapa descreve o comportamento actual; qualquer alteração de fluxo, rota, regra de negócio ou permissão precisa de issue própria e aprovação.
2. **Não inventar conteúdo da Laura.** Copy editorial, preços finais, dados bancários, WhatsApp, Instagram, termos e privacidade aguardam validação (`#153`, `#154`, `#155`). Usar os estados/placeholders indicados neste documento.
3. **Não prometer funcionalidades inexistentes.** Não há pagamento automático, download de PDF, leitura offline, audiobook, índice/capítulos, fontes/tamanho de texto no leitor, exportação de notas, pesquisa no catálogo, login social, modo escuro alternável no frontend nem multi-moeda.
4. **Idioma:** português europeu (`pt-PT`), com tratamento por «tu» nas áreas de leitora e linguagem de marca editorial. Há hoje inconsistências de tom (ex.: página de compra usa «o seu/Carregue») — o designer deve propor uma voz única, sem alterar promessas.
5. **Mobile-first**, telemóvel Android de gama baixa; alvos de toque ≥ 44 px; foco visível; `prefers-reduced-motion`.
6. **Filament fica.** O painel de staff (`/painel`) continua Filament; o designer define tokens/tema/estrutura visual e pode desenhar soluções para as limitações actuais, mas não se reescreve o painel em React nesta fase.
7. **`/dashboard` fica.** O nome do URL da área de conta mantém-se. `/painel` é o painel de staff. São dois contextos diferentes e não devem ser confundidos nem ligados por `Inertia <Link>` (ver secção 4.1).
8. **Admin e developer partilham o acesso ao painel.** Não introduzir separação estrita nova; respeitar as diferenças de UI/permissão que existem na secção 2.
9. **Sem dados reais de leitoras.** Exemplos e mockups não podem incluir nomes/emails/comprovativos reais.
10. **Rever com o produto.** Onboarding, breadcrumbs e animações são bem-vindos, mas contagem de passos, copy e prioridades devem ser validados antes de implementar.

---

## 1. Contexto do produto

### 1.1 O que é

Laudi Maison é uma plataforma de venda e leitura de **Ebooks de maquilhagem, estética e cuidados de pele** da marca Laudi Maison, em português, com preços em **Kwanza (Kz)** e fuso de referência **África/Luanda (UTC+1)**.

Principais características:

- O PDF **nunca é descarregado** pela leitora: cada página é servida individualmente por rota autorizada, após validação de compra/degustação.
- Compra **manual**: a leitora cria a compra, paga por **Multicaixa Express** ou **transferência bancária (IBAN)** e submete comprovativo; a equipa valida no painel (`/painel`).
- A leitura pode ser **página a página** ou **contínua**, com zoom e **degustação** (primeiras N páginas definidas por Ebook).
- A leitora tem área própria: biblioteca/continuação, notas privadas (com selecção de texto e marcadores), progresso, streak, medalhas, favoritos, cupões e avaliações.
- O staff (`admin` e `developer`) usa o painel Filament para gerir catálogo, compras, avaliações, regras de leitura/cupões e conteúdo do site.
- Há envio de emails transaccionais (verificação de conta, compra, comprovativo, decisão, cupão).

### 1.2 Estado actual (importante para os placeholders)

- Produção: `https://lib.laudimaison.app` (fase de testes/desenvolvimento; ainda não pública).
- Ainda **não há livros reais da Laura** carregados; pode existir conteúdo de teste no catálogo.
- **Preços:** o conteúdo tem `landing.books.prices_validated = false` por omissão. Nesse estado, a UI pública mostra **«Preço a confirmar»** em vez do valor numérico. Quando validado, mostra o valor em Kz (ex.: `9.000 Kz`). A página de compra mostra sempre os valores gravados na compra.
- **Pagamento:** os campos `PURCHASE_PAYMENT_*` podem estar vazios. Se não houver IBAN/telefone, a UI mostra o fallback «Os dados de pagamento são confirmados pelo concierge antes da transferência.» e não inventa números.
- **Contacto/WhatsApp:** o botão de WhatsApp só aparece se existir número configurado; caso contrário mostra «Contacto em preparação».
- **FAQ:** respostas vazias aparecem como «Resposta em preparação.».
- **Legal:** `/termos` e `/privacidade` mostram texto provisório até aprovação da Laura; estão `noindex`.
- **Imagens:** hero e amostra da landing têm fallback ilustrativo; quando não há imagem, aparece a referência «Imagem a confirmar — Laura». Logótipo textual «Laudi Maison» se não houver `site.logo_path`.
- **Provisório:** a nota de rodapé «Conteúdo provisório…» aparece fora de produção (`APP_ENV != production`); em produção não aparece, mas os estados acima mantêm-se.
- **Favicon/app icons:** finais entregues pelo designer (`laudi-maison-icones.zip`) e aplicados em `public/` (ver `docs/design/design-system.md`).

### 1.3 Decisões fechadas para o redesign

- **Filament** mantém-se para `/painel`.
- **`/dashboard`** mantém-se como URL da área de conta.
- **Admin e developer partilham acesso** ao painel; diferenças actuais de operações estão na secção 2 e devem ser preservadas (ex.: developer sem edição nas páginas de regras/conteúdo).
- Ligação de `/dashboard` (e navbar) para `/painel` tem de ser **navegação de página inteira (`<a>`)**, nunca um `<Link>` do Inertia. Um `<Link>` fazia o HTML do Filament abrir num `<iframe sandbox>` do diálogo de erro do Inertia, bloqueando o Livewire — correção em curso no PR #184.
- O redesenho não deve alterar as regras de acesso, privacidade, estados de compra ou regras de streak/medalhas/cupões.

### 1.4 O que não existe (não desenhar como se existisse)

- Checkout/pagamento automático; gateway; cartão; facturação.
- Download do PDF, impressão, partilha de ficheiros, DRM, leitura offline.
- Audiobooks, índice/capítulos, mudança de fonte/tamanho/tema no leitor.
- Pesquisa no catálogo, filtros/ordenação no catálogo, wishlist além de favoritos.
- Página de contacto dedicada; blog; newsletter; login social.
- Gestão de notas por staff; exportação de notas; envio de notas.
- Notificações push, chat, comentários além de avaliações, partilha social de medalhas.
- Modo escuro alternável no frontend Inertia (o Filament tem o seu próprio dark mode automático; o frontend é claro).

---

## 2. Papéis e permissões

Papéis em `UserRole`: **Leitor** (`leitor`), **Administrador** (`admin`), **Developer** (`developer`). O registo público cria sempre `leitor`.

### 2.1 Matriz resumida

| Módulo / Operação | Visitante | Leitor | Admin | Developer |
| --- | --- | --- | --- | --- |
| Landing, catálogo, detalhe, legal, sitemap/robots | Sim | Sim | Sim | Sim |
| Degustação (páginas até `preview_pages`) | Sim | Sim | Sim | Sim |
| Criar conta, login, recuperar palavra-passe, verificar email | Sim | — | — | — |
| Comprar Ebook / criar compra / cancelar | Não (redirecciona para login) | Sim (se publicado; regras de compra) | Não é o fluxo de staff | Não é o fluxo de staff |
| Submeter comprovativo | Não | Sim (compra própria, estados `aguarda_comprovativo`/`rejeitada`) | — | — |
| /dashboard (área de conta) | Não | Sim | Não (redirecciona a `/painel`) | Não (redirecciona a `/painel`) |
| Minha biblioteca, favoritos, progresso, medalhas, notas, cupões | Não | Sim | 403 | 403 |
| Leitor (páginas e ecrã de leitura) | Só degustação | Sim (degustação + compradas) | Só degustação/lectura pública (sem notas/progresso/streak) | Idem |
| Comentário/avaliação | Não | Sim, se elegível: compra aprovada OU pelo menos uma `PageRead` aceite | — | — |
| Perfil (dados, password, eliminar conta) | Não | Sim | Sim | Sim |
| Aceder a `/painel` | Não (login Filament) | Não (403) | Sim | Sim |
| Ebooks no painel: listar, ver, criar, editar, upload PDF/capa, reprocessar, classificar cupões, publicar/despublicar | — | — | Sim | Sim |
| Compras no painel: listar, ver, abrir comprovativo, aprovar/rejeitar | — | — | Sim | Sim |
| Avaliações no painel | — | — | Vê todas (inclui ocultas), nome completo, filtra por estado, oculta/repõe | Vê só visíveis, nome público abreviado; sem acções |
| Regras de leitura, regras de cupões, conteúdo do site | — | — | Vê e edita | Vê em modo leitura (formulários desactivados, sem acções de guardar) |
| Widgets do dashboard do painel | — | — | Compras por validar, Ebooks a processar/falha, Notificações recentes, Atalhos editoriais | Estado do sistema (fila, falhas, disco, versões), Ebooks a processar/falha, Atalhos técnicos |

### 2.2 Operações subtis a preservar

- **Admin e developer partilham** o acesso a Ebooks, Compras e Avaliações. O developer **pode** abrir Compras e ver dados de compradoras, embora os atalhos/atalhos técnicos não apontem para Compras e o widget de compras por validar seja só admin.
- **Developer** é somente-leitura nas três páginas de configuração (`Regras de leitura`, `Regras de cupões`, `Conteúdo do site`); os inputs aparecem desactivados e não há botão Guardar. O backend também faz `abort_unless(isAdmin, 403)`.
- **Avaliações:** developer só vê avaliações visíveis e vê apenas o primeiro nome; admin vê nome completo, estado (Visível/Oculta), motivo e pode ocultar/repor.
- **Staff não vê notas, favoritos, progresso, streaks ou medalhas de leitoras** — não há bypass de policy nem rota no painel. Não desenhar ecrãs de staff para estas áreas.
- **Leitor não acede ao painel:** `/painel` devolve 403. O erro 403 actual usa uma mensagem genérica de compra/comprovativo (ver secção 7) — corrigir copy/visual no redesign.
- **Ebooks publicados:** só livros com `status = publicado` aparecem em landing, catálogo, sitemap e detalhe; rascunho/falhou/a processar dão 404 em rotas públicas.
- **Preços:** a UI pública só mostra o número quando `landing.books.prices_validated` estiver activo; caso contrário «Preço a confirmar». A compra usa sempre `price_kz`.
- **Elegibilidade para avaliação:** compra aprovada ou existência de `PageRead` aceite (ler páginas com o tempo mínimo). O link para login na secção de avaliações preserva o retorno ao livro (`?redirect=/biblioteca/{slug}`).
- **Conta de staff na área de leitora:** biblioteca, notas e cupões exigem papel `leitor` (403 para admin/developer). O painel é a área de staff; o login, `/dashboard` e `/profile` de staff redireccionam para `/painel` (`/painel/profile` no caso do perfil). O `/profile` do frontend fica reservado à leitora.
- **Verificação de email:** existe fluxo e emails; o registo autentica de imediato e não bloqueia a navegação global com middleware `verified`. O aviso de email não confirmado aparece no Perfil.
- **Contas:** o formulário de perfil permite eliminar a conta (com password) para leitoras; staff elimina a própria conta no Perfil do painel (`/painel/profile`), também com confirmação da palavra-passe (a última conta admin é protegida).

---

## 3. Sitemap e inventário de rotas

### 3.1 Público (visitante e autenticado)

| URL | Método | Nome | Ecrã / notas |
| --- | --- | --- | --- |
| `/` | GET | `home` | Landing (SSR; `PublicLayout`; conteúdo editável via `SiteContent`) |
| `/biblioteca` | GET | `biblioteca.index` | Catálogo público (SSR; 12 por página) |
| `/biblioteca/{slug}` | GET | `biblioteca.show` | Detalhe público do Ebook (SSR; 404 se não publicado) |
| `/termos` | GET | `legal.terms` | Página legal (provisória, `noindex`) |
| `/privacidade` | GET | `legal.privacy` | Página legal (provisória, `noindex`) |
| `/sitemap.xml` | GET | `sitemap` | XML com home, catálogo e livros publicados |
| `/robots.txt` | GET | `robots` | Disallows de áreas privadas; Sitemap |
| `/leitor/{ebook}/{number?}` | GET | `leitor.show` | Leitor; visitante só vê degustação; autenticado vê progresso/notas se leitor |
| `/leitor/{ebook}/paginas/{number}` | GET | `leitor.pagina` | Stream privado do PDF da página; exige degustação ou compra aprovada; throttle 60/min |

### 3.2 Autenticação

| URL | Método | Nome | Ecrã / notas |
| --- | --- | --- | --- |
| `/login` | GET/POST | `login` | Login (guests); aceita `?redirect=` interno seguro |
| `/register` | GET/POST | `register` | Criar conta (guests); aceita `?redirect=` |
| `/forgot-password` | GET/POST | `password.request` / `password.email` | Pedir ligação de recuperação |
| `/reset-password/{token}` | GET/POST | `password.reset` / `password.store` | Definir nova palavra-passe (email vem no link) |
| `/verify-email` | GET | `verification.notice` | Aviso para confirmar email; auth |
| `/verify-email/{id}/{hash}` | GET | `verification.verify` | Link assinado de confirmação |
| `/confirm-password` | GET/POST | `password.confirm` | Confirmação de password (área segura) |
| `/profile` | GET/PATCH/DELETE | `profile.edit` / `profile.update` / `profile.destroy` | Perfil (auth, qualquer papel) |
| `/logout` | POST | `logout` | Terminar sessão |

### 3.3 Área de leitora (auth; policies exigem `leitor` excepto dashboard)

| URL | Método | Nome | Ecrã / notas |
| --- | --- | --- | --- |
| `/dashboard` | GET | `dashboard` | A minha conta (só leitora; staff redirecciona para `/painel`) |
| `/minha-biblioteca` | GET | `library.index` | Favoritos + leitura em curso + ritmo (só leitor) |
| `/biblioteca/medalhas` | GET | `library.medals` | Estante de medalhas (só leitor) |
| `/notas` | GET | `notes.index` | Lista de notas (filtros `?book=` e `?color=`) |
| `/notas` | POST | `notes.store` | Criar nota de página inteira (usado pelo leitor / API) |
| `/notas/{note}` | PATCH/DELETE | `notes.update` / `notes.destroy` | Editar/apagar nota da lista |
| `/cupoes` | GET | `coupons.index` | Carteira de cupões + novidades (só leitor) |
| `/favoritos/{ebook:slug}` | POST / DELETE | `favorites.store` / `favorites.destroy` | Alternar favorito (optimista na UI) |
| `/biblioteca/{ebook:slug}/avaliacao` | POST | `reviews.store` | Criar/actualizar a própria avaliação |
| `/avaliacoes/{review}` | PATCH / DELETE | `reviews.update` / `reviews.destroy` | Editar/remover a própria avaliação |
| `/leitor/{ebook:slug}/progresso` | POST | `leitor.progresso` | Guardar última página (throttle 60/min) |
| `/leitor/{ebook:slug}/paginas/{number}/visivel` | POST | `leitor.paginas.visivel` | Sessão de leitura/visibilidade (throttle) |
| `/leitor/{ebook:slug}/paginas/{number}/lida` | POST | `leitor.paginas.lida` | Registar página lida; devolve estado do ritmo (pode celebrar medalha) |
| `/leitor/{ebook}/notas` | POST | `leitor.notas.store` | Criar nota de selecção/marcador (JSON) |
| `/leitor/{ebook}/notas/{note}` | PATCH / DELETE | `leitor.notas.update` / `leitor.notas.destroy` | Editar/apagar nota de selecção (JSON) |
| `/compras/{ebook:slug}` | POST | `purchases.store` | Criar compra (redirecciona para detalhe ou compra existente) |
| `/compras/{purchase}` | GET | `purchases.show` | Detalhe da compra/comprovativo (dono; staff também pode ver via policy) |
| `/compras/{purchase}/comprovativo` | POST | `purchases.proofs.store` | Upload de comprovativo (PDF/JPG/PNG; máx. 5 MB) |
| `/compras/{purchase}/cancelar` | POST | `purchases.cancel` | Cancelar compra (estados `aguarda_comprovativo`, `em_validacao`, `rejeitada`) |
| `/compras/{purchase}/comprovativos/{proof}` | GET | `purchases.proof` | Abrir comprovativo privado (dono/staff) |
| `/profile` | GET | `profile.edit` | Perfil (qualquer autenticado) |
| `/spike/pdf/{ebook}/{page}` | GET | `spike.pdf` | Debug local/testing apenas; **não existe em produção** |

### 3.4 Painel de staff (Filament, prefixo `/painel`)

| URL | Ecrã | Acesso |
| --- | --- | --- |
| `/painel/login` | Login Filament (página de login separada do `/login` Inertia) | Guest; utilizador autenticado é redireccionado para `/painel` |
| `/painel` | Dashboard por papel (widgets) | Admin, Developer |
| `/painel/ebooks` | Lista de Ebooks (acções de linha) | Admin, Developer |
| `/painel/ebooks/create` | Criar Ebook (upload capa/PDF) | Admin, Developer |
| `/painel/ebooks/{id}` | Ver Ebook (infolist) | Admin, Developer |
| `/painel/ebooks/{id}/edit` | Editar Ebook | Admin, Developer |
| `/painel/purchases` | Lista de compras | Admin, Developer |
| `/painel/purchases/{id}` | Detalhe de compra + comprovativos | Admin, Developer |
| `/painel/reviews` | Lista de avaliações | Admin, Developer (ver diferenças §2.2) |
| `/painel/reading-rules-settings` | Regras de leitura e limiares de medalhas | Admin edita; Developer só leitura |
| `/painel/coupon-rules-settings` | Regras de cupões por medalha | Admin edita; Developer só leitura |
| `/painel/site-content-settings` | Conteúdo do site (landing/SEO/footer) | Admin edita; Developer só leitura |
| `/painel/logout` | Logout Filament (POST) | Staff |

### 3.5 Endpoints internos que não são ecrãs

- `/livewire-.../update` (Livewire/Filament): pedidos AJAX de componentes, lazy widgets, polling da tabela de Ebooks (`10s`) e sino de notificações. Devem manter-se same-origin, sem iframes/sandbox.
- Streaming privado de páginas (`/leitor/.../paginas/{n}`) e comprovativos (`/compras/.../comprovativos/{n}`): respostas binárias, `Cache-Control: private, no-store`.

---

## 4. Ecrãs, conteúdo e fluxos

### 4.1 Shells e navegação actuais (problema central do redesign)

Existem **vários shells visuais diferentes** na mesma aplicação:

| Contexto | Shell actual | Problemas visíveis |
| --- | --- | --- |
| Público (`/`, `/biblioteca`, detalhe, legal) | `PublicLayout`: header sticky marfim, menu mobile, footer areia; paleta marfim/areia/cacau/escuro | Identidade mais desenvolvida, mas depende de placeholders |
| Autenticação (`/login`, `/register`, etc.) | `GuestLayout`: fundo `gray-100`, cartão branco, botões `bg-gray-800`/indigo, sem footer/nav | Totalmente fora da identidade; parece Breeze por omissão |
| Conta (`/dashboard`, `/cupoes`, `/profile`) | `AuthenticatedLayout`: navbar branca Breeze com links duplicados (A minha conta, A minha biblioteca, Notas, Cupões, Painel + dropdown), header branco/cinza, `bg-gray-100`, foco indigo | Mistura Breeze com cartões marfim; barra superior sobrecarregada e sem hierarquia |
| Minha biblioteca (`/minha-biblioteca`) | Header próprio marfim simples + footer mínimo; sem `AuthenticatedLayout`; usa fonte sans por omissão em vários títulos | Shell inconsistente com `/dashboard` |
| Medalhas (`/biblioteca/medalhas`) | Header próprio com «← A minha biblioteca» e contador; sem footer; títulos `font-serif` por omissão | Shell inconsistente; aspecto “morto”/sem navegação global |
| Notas (`/notas`) | `reader-root` + HUD sticky tipo leitor, variáveis `--reader-*`, máximo 2xl | Shell de leitor aplicado a uma página de conta; diferente das restantes |
| Compra (`/compras/{id}`) | Header próprio, fundo `#FFF8F5`, paleta creme/rosa/dourado/verde/vermelho (`#392519`, `#E8D8CE`, `#B08D45`, `#FEE3D4`, etc.), tipografia `font-serif` por omissão | **Paleta e linguagem visual completamente diferentes do resto** (parece outro produto) |
| Leitor (`/leitor/...`) | Ecrã imersivo `reader-root`, HUD translúcido, barras superior/inferior, gavetas | Identidade própria boa, mas isolada |
| Erros 403/404 | Blade estático marfim com Georgia/Segoe UI | Fora do React/Inertia; texto de 403 inadequado |
| Painel (`/painel`) | Filament 5, tema base escuro/claro do sistema com primária cacau; widgets com cartões marfim/areia | Dark mode automático contrasta com o resto (sempre claro); login Filament separado |

**Decisão de redesign:** unificar a experiência com uma arquitectura de shells clara, por exemplo (proposta a validar com o designer):

- **Shell público** (landing, catálogo, detalhe, legal, auth): header/footer de marca; auth pode partilhar header/footer ou usar layout centrado com marca.
- **Shell de conta/leitora** (`/dashboard`, biblioteca, medalhas, notas, cupões, compras, perfil): navegação consistente (lateral no desktop / bottom bar ou tabs no mobile), papel do utilizador, sem duplicar links. O leitor imersivo pode manter HUD próprio.
- **Shell de staff** (`/painel` Filament): tema alinhado (ver §8), mantendo a estrutura e componentes Filament.
- **Shell de erro** coerente para 403/404 (e mensagens correctas por contexto).

**Bugs/limitações de navegação já identificados (corrigir/considerar):**

- «Abrir painel» no `/dashboard` e links «Painel» da navbar usavam Inertia `<Link>` para `/painel` (Filament fora do Inertia), abrindo o HTML num `<iframe sandbox>` de erro com `Origin: null` e Livewire bloqueado. Devem ser `<a>` nativos (PR #184).
- O link «Painel» aparece na navbar mesmo quando já se está no painel? O Inertia layout não é usado no painel; o problema é a barra de conta ter muitos links e o menu mobile duplicar perfil/sessão.
- Não há breadcrumbs nas páginas Inertia; só o painel Filament tem breadcrumb nativo. O designer deve propor breadcrumbs onde façam sentido (ex.: conta → notas; catálogo → livro), sem os usar na landing/leitor.
- A barra de navegação pública tem «Biblioteca / Como funciona / Contacto» e «Entrar / Criar conta»; quando autenticado mostra «Painel» (staff, âncora nativa) ou «A minha biblioteca» (leitor). Não há menu de conta/avatar no header público; o utilizador tem de entrar em `/dashboard` (leitora) ou `/painel` (staff) para sair.
- O `robots.txt` bloqueia `/dashboard`, `/painel`, `/minha-biblioteca`, `/biblioteca/medalhas`, `/notas`, `/compras`, `/leitor`, `/profile`, `/login`, `/register`, etc.; as páginas privadas são `noindex, nofollow`.

---

### 4.2 Landing `/`

**Papel:** apresentar a marca, explicar o modelo (compra manual + leitura no browser), mostrar livros publicados, avaliações, amostra, FAQ e concierge; encaminhar para catálogo/registo/login.

**Shell:** `PublicLayout` (header sticky com wordmark/logo e menu; footer areia); `Seo` injecta title/meta/OG/JSON-LD Organization + SSR.

**Secções/ordem actual:**

1. **Hero**: eyebrow (`landing.hero.eyebrow`), título (`landing.hero.title`), corpo (`landing.hero.body`), CTA primário (label/url configuráveis; default «Explorar biblioteca» → `/biblioteca`), CTA secundário (label/url; para autenticado passa a `navigation.account_label`/conta), linha de confiança; imagem grande (`media.hero`) ou painel decorativo com livro e etiqueta «Imagem a confirmar — Laura».
2. **Como funciona** (`#como-funciona`, fundo areia): título, passos numerados (`landing.how.steps`, 3 por omissão, até 6), CTA.
3. **Livros em destaque** (`#biblioteca`): título/intro; 3 cartões (capa ou placeholder; `Ebook · N páginas`; título; estrelas/resumo de avaliações ou «Ainda sem avaliações»; descrição curta; preço ou «Preço a confirmar»; «Ver livro»). Estado vazio com mensagem configurável + «Ver o catálogo». Vêm dos 3 publicados mais recentes ou dos slugs configurados em `landing.books.featured_slugs`.
4. **Avaliações das leitoras** (condicional, só se houver avaliações visíveis com comentário): 3 cartões com estrelas, comentário, nome público abreviado, «· Compra verificada» se aplicável, link para o livro e título.
5. **Amostra do leitor** (fundo areia): imagem/mockup (ou mockup ilustrativo com «Capítulo I», «Amostra ilustrativa», texto, chips «Página a página/Contínua», «Zoom − 100% +», nota «Mockup ilustrativo…»); texto editorial; CTA «Ler amostra» (`sampleUrl` = primeiro destaque ou catálogo).
6. **FAQ**: perguntas em acordeão (4 por omissão, até 10); resposta vazia → «Resposta em preparação.»; usa `aria-expanded` e região.
7. **Concierge / Contacto** (`#contacto`, fundo areia): eyebrow, título, texto, botão WhatsApp (se configurado) ou estado «Contacto em preparação», horário · localização.
8. **CTA final**: título e dois botões (principal/secundário; autenticado vê conta/biblioteca).
9. **Footer**: colunas Biblioteca (Livros em destaque, Catálogo, Como funciona), Ajuda (Contacto, Painel/A minha biblioteca/Entrar), Legal (Termos, Privacidade); descrição; copyright; Instagram/WhatsApp condicionais; nota de conteúdo provisório se `provisional`.

**Estados:** conteúdo provisório/configurável; sem livros; sem avaliações (secção omitida); sem imagem; sem WhatsApp; FAQ sem resposta; preços por validar; flash não existe na landing.

**Animações actuais:** `.landing-reveal` com scroll-driven `landing-rise` (view timeline), `content-visibility: auto`; `book-spine-*` sombras/edge; hover em cartões; `motion-reduce` remove animações. **Oportunidade:** onboarding/entrada editorial com propósito, evitar excesso e manter performance.

---

### 4.3 Catálogo `/biblioteca`

- `PublicLayout` + `Seo`; SSR.
- Cabeçalho editorial: eyebrow «Catálogo», `h1` «Biblioteca», descrição.
- Linha meta: total de livros (`N livro(s)`) e, se houver páginas, `Página X de Y`.
- Grelha de cartões (1 col mobile / 2 sm / 3 lg): capa (placeholder com ícone de livro e wordmark; hover zoom 1.03), título, resumo de estrelas, descrição truncada, preço (ou «Preço a confirmar»), nº páginas, link «Ver livro →».
- **Estado vazio:** ícone, «Ainda não há livros publicados», texto e botão «Voltar ao início».
- **Paginação:** Anterior/Seguinte (desactivados quando não há), indicador de página; 12 por página.
- **Sem** busca, filtros, ordenação ou favoritos na listagem pública.
- SEO: `Biblioteca — {siteName}`, description configurável; canonical `/biblioteca`.

---

### 4.4 Detalhe do Ebook `/biblioteca/{slug}`

- `PublicLayout` com barra fixa inferior em mobile (`hasMobileBar`): acções de compra/degustação fixas no fundo; `Seo` com JSON-LD Book + AggregateRating/Review quando visíveis; SSR.
- Cabeçalho: link «← Biblioteca»; banners flash success/error.
- Coluna esquerda: capa (ou placeholder) com sombra de livro.
- Coluna principal:
  - Eyebrow «Ebook», `h1` título; botão favorito (coração) só para leitor autenticado (optimistic toggle; aria-label «Adicionar/Remover dos favoritos»).
  - Chips: nº páginas, `X páginas de degustação` / `Sem degustação`.
  - Preço (ou «Preço a confirmar»).
  - Se leitor tem progresso neste livro: barra de 3 px e texto «Concluído» ou `X% · p. Y de Z`.
  - Descrição (ou «Este Ebook ainda não tem descrição.»).
  - **Acções de compra** (desktop inline; mobile barra inferior):
    - «Ler degustação» (se `preview_pages > 0` e compra não aprovada) → `/leitor/{slug}/1`.
    - CTA principal conforme estado:
      - Visitante: «Comprar» → redirecciona para `/login?redirect=/biblioteca/{slug}` (link GET).
      - Leitor sem compra activa/aprovada: «Comprar» (POST); se tiver cupão disponível para o livro, mostra checkbox «Aplicar cupão de X%», economia/total e validade; botão processa «A processar…».
      - Compra activa/aguarda/em validação: «Ver estado» → detalhe da compra.
      - Compra rejeitada: «Completar» → detalhe da compra.
      - Compra aprovada: «Ler Ebook» / «Continuar a ler» / «Reler» → leitor.
    - Texto de estado para compra não aprovada (`status_label`; se rejeitada «— vê o motivo na compra.»).
  - **Avaliações** (`ReviewSection` no fim da página): título «Avaliações das leitoras», média/contagem, lista (estrelas, nome público, data, selo «Compra verificada», comentário), «Carregar mais avaliações» (`?reviews_page=`), aviso se a própria avaliação está oculta («Oculta pelo painel» + motivo), e zona de acção:
    - Visitante: «Inicia sessão para avaliares este Ebook.» (link login com redirect).
    - Autenticado não elegível e sem avaliação: «Lê uma amostra ou compra este Ebook para poderes avaliar.»
    - Elegível: botão «Avaliar este Ebook»/«Editar avaliação»; formulário com 5 estrelas (radio 1–5), textarea comentário (máx. 1000, sem links), contador, erros, «Publicar avaliação»/«Guardar alterações», «Remover avaliação» (confirm nativo), «Cancelar».
- **Estados:** sem capa; sem descrição; sem avaliações; próprio oculto; formulário aberto/fechado; favorito busy/rollback; cupão aplicado/não aplicado; compra aprovada vs rejeitada/cancelada (compra cancelada permite nova compra).
- **Nota UX actual:** não há pré-visualização das páginas no detalhe; o CTA «Ler degustação» leva ao leitor; avaliações e compra variam conforme papel; texto do botão de compra é condicional e deve ser mantido.

---

### 4.5 Páginas legais `/termos`, `/privacidade`

- `PublicLayout`; `Seo` com `noindex, follow`; título e corpo provisórios (até conteúdo da Laura). Eyebrow «Informação legal», `h1`, parágrafo. Sem índice, sem data de actualização, sem tabelas.

---

### 4.6 Autenticação (Inertia + `GuestLayout`)

Todas usam `GuestLayout` (actualmente cinza/indigo, sem marca além do wordmark), `Head` próprio, sem SSR (`withoutSsr` inclui login/register/forgot/reset/verify/confirm).

- **Login `/login`:** email, palavra-passe, checkbox «Lembrar-me», link «Esqueceste-te da palavra-passe?», botão «Entrar», link «Criar conta» (preserva `redirect`), mensagem de estado (ex.: password redefinida) e erros por campo. Login bem-sucedido vai para `redirect` interno ou `/dashboard` (leitora); `admin`/`developer` entram directamente em `/painel` (preservando `url.intended` quando não é `/dashboard`).
- **Criar conta `/register`:** nome, email, palavra-passe, confirmação; link «Já tens conta?»; botão «Criar conta»; validação de email único e password; após registo é autenticado, evento `Registered` envia email de verificação (fila) e segue para dashboard/redirect.
- **Recuperar password `/forgot-password`:** email, botão «Enviar ligação de recuperação», mensagem de estado, erros.
- **Redefinir password `/reset-password/{token}`:** email (pré-preenchido), nova password + confirmação, botão «Redefinir palavra-passe».
- **Verificar email `/verify-email`:** texto explicativo, estado se reenviou, botão «Reenviar email de confirmação», link «Terminar sessão».
- **Confirmar password `/confirm-password`:** texto «Esta é uma área segura…», campo palavra-passe, botão «Confirmar».
- **Registo de confirmação:** o `ui`-signin tem estados de erro de validação; não há botão “mostrar password” actualmente nestas páginas (o login do painel Filament já tem).
- **Painel `/painel/login`:** página Filament separada (email, password, lembrar, login; sem recuperação de password própria; link de recuperação é `/forgot-password`). Visitante que tente `/painel` é encaminhado para aqui; utilizador autenticado `leitor` que abra `/painel` recebe 403.

---

### 4.7 Perfil `/profile`

- `AuthenticatedLayout` (título «Perfil»); 3 cartões brancos Breeze:
  1. **Informação do perfil:** Nome, Email, botão «Guardar», feedback «Guardado.»; se email não verificado mostra aviso e link «Reenviar o email de confirmação» (POST) + estado.
  2. **Alterar palavra-passe:** palavra-passe actual, nova, confirmação, «Guardar», «Guardado.», erros por campo.
  3. **Eliminar conta:** aviso de eliminação permanente, botão de perigo «Eliminar conta», modal de confirmação com password, «Cancelar» / «Eliminar conta».
- Visível para qualquer autenticado; usa classes `dark:` do Breeze (não há dark mode controlado no frontend).

---

### 4.8 Dashboard `/dashboard` (A minha conta)

- `AuthenticatedLayout` + header «A minha conta»; `Head title="A minha conta"`; saudação `Olá, {primeiro nome}.` e subtítulo `O teu ritmo e a tua biblioteca.` (`h1`).
- **Leitor** vê:
  - `RhythmCard` compacto («O meu ritmo», streak actual/maior, páginas hoje vs meta, barra de progresso, folga semanal, mini-medalhas, link «Ver medalhas →»); se `rhythm === null`, cartão de erro «Não foi possível carregar o teu ritmo…».
  - **A minha biblioteca** (badge de contagem de favoritos): se há leitura em curso mostra «Continuar a ler», título, «Página X de Y», botão «Retomar leitura»; senão texto «Ainda não tens um livro em curso. Explorar o catálogo.»; botão «Abrir biblioteca».
  - Grid 2 col: **As minhas notas** (badge contagem; texto vazio/descrição; «Abrir notas») e **As minhas medalhas** (badge `X de Y`; texto; «Ver medalhas»).
  - **Os meus cupões** (badge contagem; texto; «Ver cupões»).
- **Admin/Developer** não veem `/dashboard`: são redireccionados directamente para `/painel` (Filament); o link de conta do site aponta para `/painel` e o perfil de staff vive em `/painel/profile`.
- Componente `AccountCard` prevê estados `loading` (esqueleto), `error` (mensagem) e pronto; actualmente os dados chegam no servidor. `CardLink` é `<Link>` Inertia excepto `native` para o painel.
- **Problemas/oportunidades:** barra de conta Breeze; cartões marfim dentro de fundo cinza; falta de contexto visual do ritmo/“dashboard” como página central; botões agrupados em cartões; textos repetitivos de estados vazios.

---

### 4.9 Minha biblioteca `/minha-biblioteca`

- Ecrã só para leitor, com shell próprio (header marfim «Laudi Maison», links «Catálogo» e «A minha conta»; footer mínimo).
- Cabeçalho editorial: eyebrow «A minha leitura», `h1` «A minha biblioteca», descrição; contagem de favoritos.
- `RhythmCard` completo (mesmo cartão do ritmo, mas sem `compact`).
- Banners flash success/error.
- **Continuar a ler** (se existir progresso mais recente): cartão com capa, título, progresso, link «Continuar» ou «Reler»; capa opcional.
- **Favoritos**: grelha de cartões (capa + botão coração no canto, título, resumo, progresso se existir, páginas, «Ver livro →»); estado vazio com ícone de coração, «Ainda não tens favoritos», texto e botão «Explorar catálogo».
- **Notas actuais:** este ecrã não tem filtros, pesquisa, ordenação nem lista de livros comprados que não sejam favoritos/progresso; o termo «biblioteca» aqui significa favoritos + leitura em curso, não todos os Ebooks comprados. Confirmar com produto se o redesign deve clarificar/expandir, sem inventar dados que a API não envia actualmente.

---

### 4.10 Medalhas `/biblioteca/medalhas`

- Só leitor; shell próprio: header com «← A minha biblioteca» e contador `X/Y`; sem footer.
- Título «As minhas medalhas», eyebrow «A minha leitura», descrição.
- Resumo do ritmo: streak actual (ou «— ainda sem sequência»), Maior, Páginas, Folga (Guardada/Disponível/Usada).
- Grelha 2/3/5 colunas de 10 medalhas (dados de `MedalSeeder`):
  - Sequência (`flame`): Cinco dias (5), Dez (10), Vinte (20), Trinta (30), Sessenta (60), Cem (100).
  - Volume: Primeira página (automática, sem limiar), Primeiro livro (automática), 100 páginas (`award`, 100), 500 páginas (`award`, 500).
- Cada cartão: ícone `MedalIcon` (`flame|page|book|award|seal`), nome, estado ganha (data `Ganha a dd mmm`) / bloqueada («Ainda por conquistar» ou `X de Y dias/páginas`), barra de progresso se tiver limiar, etiqueta «A seguir» na próxima medalha não ganha; fundo/contorno conforme estado; estado vazio («As medalhas aparecem aqui à medida que lês.»).
- **Nota:** ícones/selos são placeholders SVG lineares que o designer deve desenhar/evoluir como assets de marca (medalhas, chama, página, livro, prémio).

---

### 4.11 Notas `/notas`

- Só leitor; shell `reader-root` (HUD sticky): voltar à conta (seta), eyebrow «A minha leitura», título «As minhas notas», contagem total.
- **Filtros:** select «Todos os livros»/livro (com contagem por livro); chips de cor `Todas`, `Marfim`, `Areia`, `Cacau`, `Escuro`; filtros preservam estado/scroll, URL query (`?book=`, `?color=`); loading skeleton; erro de carregamento com «Tentar novamente»; contagem com filtros e «Limpar filtros».
- **Estados vazios:** sem notas («Ainda não tens notas.» + «Explorar biblioteca»), filtro sem resultados («Sem notas para estes filtros.» + limpar).
- **Lista agrupada por livro:** cabeçalho com ícone de livro, título, contagem; cartões com barra de cor 3 px, rótulo (texto selecionado “…” / «Nota da página N» / «Marcador da página N»), corpo truncado, p. N · data · nome da cor; botão «Mais opções» abre menu com Abrir, Editar, Apagar; abrir leva ao leitor na página (`reader_url`).
- **Diálogo Editar nota:** página, trecho citado (se selecção), selector de cor (4 opções), textarea (máx. 2000), erros, Guardar/Cancelar, fecha com Escape.
- **Diálogo Apagar:** confirmação «Apagar esta nota?», texto irreversível, Cancelar/Apagar.
- Rodapé: «As notas são privadas e só aparecem na tua conta.»
- **Notas actuais:** não há criação directa nesta página (criação no leitor), os rótulos e cores seguem `NotePalette`/`NotePresenter`; design de “marcador” ≠ “nota de selecção” ≠ “nota de página” deve ser explicado visualmente.

---

### 4.12 Cupões `/cupoes`

- Só leitor; `AuthenticatedLayout` + header «Os meus cupões».
- Topo: `h1` «Os meus cupões», texto «Benefícios emitidos quando um novo Ebook é publicado. Só tu vês os teus códigos.»
- **Novidades** (se `inbox.unread_count > 0`): bloco areia com itens (título, corpo, «Ver cupão») — as notificações de cupão são marcadas como lidas ao abrir a página.
- **Estado vazio** (sem cupões): «Ainda não tens cupões.» + «Continua a ler para desbloquear benefícios em novos lançamentos.» + «Explorar o catálogo».
- **Secções** (com contagem): **Disponíveis** (prontos a usar), **Reservados** (associados a compra em curso), **Histórico** (usados, expirados, «Já tens este Ebook»).
- **Cartão de cupão:** capa pequena (72×96), badge de estado (`Disponível`, `Reservado`, `Usado`, `Expirado`, `Já tens este Ebook`), percentagem grande em serif, título do Ebook, validade (texto varia por estado; formato `dd/mm/aaaa` em Luanda), textos de estado; código em monospace; botão «Copiar código» (estado Copiado/Não foi possível copiar, clipboard) quando disponível; acções «Ver Ebook» (disponível/owned/used com URL público) e «Ver compra» (reservado com URL da compra).
- Links finais: «Voltar à conta» e «A minha biblioteca».

---

### 4.13 Compra `/compras/{purchase}`

**Ecrã actual tem identidade visual própria (creme/rosa/dourado/verde/vermelho) e linguagem formal («o seu», «Carregue») — a unificar no redesign.**

- Ecrã standalone (sem `PublicLayout`/`AuthenticatedLayout`): header com wordmark e «A minha conta»; `<main>` max-w-3xl; links «← Voltar ao livro» e «Biblioteca»; eyebrow «Laudi Maison • Atelier Digital»; `h1` «Aquisição do Compêndio»; subtítulo editorial formal.
- Banners flash success/error.
- **Resumo da compra:** badge «Acesso vitalício», código de referência monospace, capa (ou placeholder), título, `N páginas`, «Edição digital», data do pedido, prazo para comprovativo quando `aguarda_comprovativo`; linhas Valor do catálogo, Desconto (com percentagem do cupão quando >0), Total a liquidar em destaque.
- **Instruções de Pagamento:** título, chip «Fuso Luanda (WAT)»; texto `payment.instructions` ou fallback «Os dados de pagamento são confirmados pelo concierge antes da transferência.»; opções numeradas:
  - Opção 1: **Multicaixa Express** (número de telefone, com botão Copiar);
  - Opção 2: **Transferência Bancária (IBAN)** (banco/titular como detalhe, IBAN, botão Copiar);
  - Se não houver dados: caixa tracejada com «Os dados de pagamento são confirmados pelo concierge antes da transferência.»
  - Botão «Falar com o concierge» (WhatsApp) se configurado; horário de atendimento se configurado.
- **Submissão do Comprovativo:** se já existe comprovativo, linha «Comprovativo enviado em {data}» + link «Ver comprovativo»; se `can_submit_proof` (`aguarda_comprovativo` ou `rejeitada`): dropzone/input file estilizado com «Carregar comprovativo» ou nome do ficheiro, formatos JPG/PNG/PDF e limite (5 MB por omissão), erro, botão «Submeter comprovativo para validação» desactivado sem ficheiro, «A submeter…» enquanto processa; se não pode submeter: texto consoante estado («O comprovativo já foi aprovado.» / «O comprovativo está em análise…» / «Esta compra não está a aceitar novos comprovativos.», ou «O comprovativo já foi aprovado.» para aprovada).
- **Acompanhamento do Pedido:** badge de estado; `StatusFlow` com 3 passos «Submissão / Em análise / Decisão» (cada passo com número, ✓ ou !; cores/fundo variam por estado aguarda/em_validação/aprovada/rejeitada/cancelada); caixa de estado com título/mensagem por estado; motivo de rejeição se existir; botão «Ler Ebook» se aprovada; link de cancelamento **actualmente só é apresentado quando `rejeitada`** (texto «Cancelar compra e comprar sem cupão» se havia cupão, senão «Cancelar compra»), embora o backend permita cancelar também em `aguarda_comprovativo` e `em_validacao`; links «Voltar ao livro» para cancelada/rejeitada.
- **Estados de compra:** `aguarda_comprovativo` («Aguarda comprovativo» / «Falta submeter o comprovativo para a equipa validar o pagamento.»), `em_validacao` («Comprovativo em análise» / «A equipa está a confirmar o pagamento. O estado actualiza nesta página.»), `aprovada` («Compra aprovada» / «O pagamento foi confirmado. Já podes ler o Ebook completo.»), `rejeitada` («Comprovativo rejeitado» / «Vê o motivo abaixo e submete um novo comprovativo.»), `cancelada` («Compra cancelada» / «Esta compra foi cancelada. Podes iniciar uma nova na página do livro.»).
- **Prazo:** `expires_at` = criação + 48 h por omissão; compras não submetidas são canceladas pelo scheduler (`purchases:expire`, a cada minuto) e libertam o cupão reservado.
- **Regras:** uma compra aprovada bloqueia nova compra; compra activa redirecciona para a existente; compra rejeitada é reutilizada para novo comprovativo (mantém código/preço/cupão); cupão reservado à criação, consumido na aprovação, libertado em rejeição/cancelamento.
- **Nota:** a página actual tem rodapé «Laudi Maison • Edições Raras & Compêndios Estéticos».

---

### 4.14 Leitor `/leitor/{ebook}/{number?}`

- Ecrã imersivo fullscreen (`100dvh`, `reader-root`, fundo marfim, HUD com `backdrop-filter`), sem `PublicLayout`/`AuthenticatedLayout`.
- **Topo (HUD):** seta «Biblioteca» (leitor autenticado → `/minha-biblioteca`; visitante/staff → `/biblioteca`); centro: chip de streak (chama + `N dias`) se leitor com streak >0, senão eyebrow «Leitor Ativo»; direita: avatar circular com iniciais do utilizador (ou «LM»/fallback; aria-label «Sessão de …»/«Leitor»).
- **Área de leitura:** duas vistas:
  - **Página a página** (predefinida): canvas PDF.js da página, swipe/click nas laterais, setas anterior/seguinte (quando zoom=1), indicadores, seta de navegação; suporte a zoom (1×–4×, double-tap 2.5×? ver `types.ts`: `MIN_ZOOM=1`, `MAX_ZOOM=4`, `DOUBLE_TAP_ZOOM=2.5`), pan/offset, texto seleccionável para notas, marcadores/realces.
  - **Contínua:** scroll de páginas com lazy loading; indicador de página actual; mesma selecção/notas/zoom.
  - **Estados:** página a carregar (skeleton com dimensões reais e label «A carregar página N»), erro de página (`PageErrorCard`: acesso negado / página indisponível / falha de rede com «Tentar novamente» e «Regressar à Biblioteca»), `AccessPanel` (acesso não autorizado / pré-visualização terminada com «Leitor até à página X de Y» + «Rever páginas anteriores»/«Regressar à Biblioteca»), `BookEnd` (fim: «Parabéns, concluiu a leitura!», «Última página — N/N», Rever/Regressar), avisos/toasts de ritmo e erro de nota.
- **Barra de progresso:** 3 px no topo da zona inferior (percentagem `current/pageCount`), `aria-valuenow`.
- **Rodapé (HUD):** toggle vista «Página» / «Contínua»; navegação anterior/seguinte com indicador central `X% · página/total`; botão «Notas» (só leitor; badge de contagem total) e «Controlos»; desactivados durante selecção/edição.
- **Gaveta Controlos:** título, fechar; modo «Página a página»/«Contínua»; selector de página (01, actual, última acessível), zoom reduzir/aumentar (100% = ajustar à largura; sem máximo arbitrário na intenção de design; implementação 1–4), botão repor? (ver `ReaderControls.tsx`), instruções/limites.
- **Gaveta Notas do livro:** lista de notas do livro (página, cor, excerto/texto, editar, apagar, nova nota de página?), filtros? (ver `ReaderNotes.tsx`/design docs), estado vazio; edição inline/diálogo com cores e textarea; erros.
- **Selecção de texto (só leitor):** ao seleccionar texto aparece `NoteToolbar` flutuante com 4 cores (`Marfim`, `Areia`, `Cacau`, `Escuro`), «Escrever nota», «Marcador», «Cancelar»; realce imediato; drag handles nativos; notas guardadas ficam com realce/sublineado e marcador clicável (`NoteLayer`); tocar abre popover para ler/editar/mudar cor/apagar (conforme design docs).
- **Nota de página:** criação pelo menu de notas/controlos? (ver `ReaderNotes`; existe `notes.store` com ebook/page/color/body para nota de página); editor com texto opcional, cores.
- **Celebração de medalha:** `MedalCelebration` (sheet inferior, selo 76 px, confetti estático, título «Medalha conquistada», nome(s), texto, botões «Continuar a ler» / «Ver as minhas medalhas», «Sem pressa. Amanhã é um novo dia.»; foco preso/restaurado, Escape fecha; `prefers-reduced-motion` remove animações).
- **Progresso/streak:** o leitor envia página visível/lida e progresso (debounce); página lida pode atualizar streak e devolver medalhas; apenas leitor autenticado; visitante vê degustação sem notas/streak.
- **Acessibilidade:** teclado/ARIA nos controlos, `aria-live` para toasts/anúncios, foco visível, áreas de toque 44 px, `prefers-reduced-motion`; ver `docs/design/leitor-mobile.md`, `notas-mobile.md` e `leitor-mobile-tokens.md`.
- **Título da página:** `{ebook.title} — Leitor`; `noindex`.

### 4.15 Estados de erro globais 403/404

- Views Blade estáticas (`resources/views/errors/403.blade.php`, `404.blade.php`, partial `state.blade.php`) fora do Inertia. Fundo marfim, cartão centrado, brand, código grande `403`/`404`, título, mensagem, botão «Voltar à biblioteca».
- **Problema actual:** a mensagem de 403 é específica de compras/comprovativos («Não tem acesso a esta compra ou comprovativo…») mas é usada para qualquer 403, incluindo `/painel` de um leitor. O redesign deve criar estados de erro contextuais (ex.: sem acesso ao painel vs compra/comprovativo) ou mensagens neutras correctas.

---

## 5. Painel de staff (Filament `/painel`)

### 5.1 Estrutura global

- Filament 5, login próprio em `/painel/login`; brand «Laudi Maison»; `databaseNotifications()` activa sino de notificações no topo; pesquisa global; rodapé de conta (nome, papel, Perfil, terminar sessão); sidebar com grupos (Administração → Utilizadores só para admin, Perfil em `/painel/profile`):
  - **Painel** (`/painel`)
  - **Catálogo:** Ebooks, Avaliações
  - **Compras:** Compras
  - **Leitura:** Regras de leitura, Regras de cupões
  - **Conteúdo:** Conteúdo do site
- Tema actual: Filament base em modo claro/escuro do sistema, primária cacau `#513B2D`; tokens `laudi-ivory/sand/cocoa/dark` no CSS do tema e usados nos widgets; os restantes componentes usam superfícies neutras Filament. **O designer deve definir um tema Filament coerente com a nova identidade (claro e escuro, tabelas, badges, formulários, modais, notificações, navegação).**
- Acessos: admin e developer; developer vê páginas de configuração em modo leitura.

### 5.2 Dashboard `/painel`

- Título/heading condicional:
  - Admin: heading `Olá, {primeiroNome}`, subheading `As compras por validar e o que precisa da tua atenção, num só lugar.`
  - Developer: heading `Estado do sistema`, subheading `Fila, processamento de PDFs e armazenamento, sem dados de leitoras.`
- Grid até `xl` 1 coluna, `xl` 2 colunas.
- **Widgets Admin:**
  - `PendingPurchases` (TableWidget): «Compras por validar»; colunas Código, Ebook, Enviada (tempo relativo), acção Abrir compra; vazio «Sem compras por validar» + explicação; só compras `em_validacao`; botão «Ver todas» → Compras.
  - `EbooksNeedingAttention` (TableWidget; também developer): «Ebooks a processar ou com falha»; colunas Ebook, Estado (badge), Actualizado; vazio «Nada à espera»; acção Abrir edição; botão «Ver Ebooks».
  - `RecentNotifications` (Widget): «Notificações recentes», últimas 5 da conta autenticada (título, corpo, data relativa), vazio «Ainda sem notificações…».
  - `AdminShortcuts`: «Atalhos», 4 cartões (Ebooks, Compras, Conteúdo do site, Regras de leitura) com ícone, título, descrição.
- **Widgets Developer:**
  - `SystemStatus` (StatsOverviewWidget): 4 estatísticas — Fila (trabalhos em `jobs`; descrição/cor), Falhas na fila (`failed_jobs`), Armazenamento (GB livres no disco do storage), Versões (PHP X.Y + Laravel); valores indisponíveis quando query falha.
  - `EbooksNeedingAttention`.
  - `DeveloperShortcuts`: «Atalhos técnicos», cartões Ebooks e PDFs, Conteúdo do site, Regras de leitura.
- Widgets actualmente lazy no Filament (placeholder «Loading...» + pedidos Livewire); PR #184 remove lazy loading para render imediato no HTML inicial. O designer deve desenhar estados de loading/erro reais, não apenas placeholders genéricos.

### 5.3 Ebooks — lista `/painel/ebooks`

- Tabela com polling `10s`; colunas: Capa (thumb 60 px), Título (bold, searchable/sortable), Slug (toggle), Estado (badge com cores de `EbookStatus`), Cupões (badge `LegacyPublicationStatus`: Por classificar/amber, Já publicado antes da M6/gray, Nunca publicado/success; toggle), Preço (`N.000 Kz`, sortable), Páginas (numeric), Degustação (numeric), Actualizado em (`d/m/Y H:i`).
- Filtro por Estado; acções de topo «Criar Ebook».
- **Acções por linha:** Visualizar; Editar; **Reprocessar** (visível se tem `original_path` e estado Rascunho/Falhou; confirmação «Reprocessar o PDF?» — páginas antigas só substituídas quando novo conjunto pronto); **Classificar para cupões** (visível se `legacy_publication_status = unclassified`; modal select: «Já foi publicado antes da M6» / «Nunca foi publicado»; explicação de cupões retroactivos); **Publicar** (visível se não publicado; desactivado se `!canBePublished()` com tooltip: por classificar / precisa páginas processadas e degustação válida; confirmação «Publicar este Ebook?»; ao publicar emite cupões); **Despublicar** (visível se publicado; confirmação «Despublicar este Ebook?»).
- `canBePublished()`: legado classificado, não `AProcessar`, `page_count > 0`, `preview_pages <= page_count`, `pages()->count() === page_count`.
- **Problemas/UX:** acções Publicar/Classificar só existem na lista, não na página de edição/view (após criar/editar o utilizador fica na edição sem acção de publicar); não há validação no formulário para `preview_pages <= page_count` (permite gravar 36 para livro de 10 páginas e depois Publicar fica desactivado sem explicação visível excepto tooltip); slug permite espaços/maiúsculas actualmente (ex. `Teste 123`); não há acção para eliminar Ebook; upload de PDF em edição dispara reprocessamento e substitui páginas só no fim com sucesso.
- **Estados:** rascunho, a_processar, falhou (com `processing_error`), publicado; badge de cupões por classificar/nunca/já publicado; estados vazios das tabelas (Filament).

### 5.4 Ebook — criar/editar (`/painel/ebooks/create`, `/painel/ebooks/{id}/edit`)

- Formulário (ordem):
  1. Título (obrigatório, max 255; gera slug automaticamente no blur se slug vazio ou igual ao slug do título antigo);
  2. Slug (obrigatório, único, max 255; editável; helper «Gerado a partir do título. Pode ser editado.»);
  3. Capa (FileUpload imagem JPG/PNG/WebP, disco público `capas`, max `EBOOK_COVER_MAX_KB`=5 MB; preview; não deletável; helper; validações; capa anterior apagada ao substituir);
  4. PDF do Ebook (FileUpload PDF, disco privado `originals`, max `EBOOK_PDF_MAX_KB`=100 MB; helper «O processamento começa depois de gravar o Ebook.»);
  5. Descrição (textarea 5 linhas);
  6. Preço (Kz) (obrigatório, inteiro, min 0, default 0);
  7. Páginas de degustação (obrigatório, inteiro, min 0, default 0);
  8. Páginas processadas (disabled, dehydrated false; helper preenchido pelo processamento);
  9. Estado (Select disabled, default Rascunho; helper «Gerido pelo upload e pela publicação.»);
  10. Publicado em (DateTimePicker disabled);
  11. Erro de processamento (textarea disabled, truncado, placeholder «—», helper «Visível apenas no painel; o texto é truncado.»).
- Botões: Guardar/Criar (Filament), Cancelar? (padrão), e na edição header só «Visualizar»; na criação não há acções extra. Após gravar: sincroniza capa, despacha `ProcessEbookPdf` em fila; o `page_count` só muda quando o job termina com sucesso; erro fica em `processing_error`.
- **Oportunidades de UX:** guia visual do fluxo (Upload → Processamento → Degustação/Preço → Publicar), estado do processamento em tempo real, acção Publicar na própria página, validação cruzada `preview_pages <= page_count`, confirmação de substituição de PDF/capa, preview da capa/PDF.

### 5.5 Ebook — ver `/painel/ebooks/{id}`

- Infolist: Capa (160 px), Título, Slug, Descrição (placeholder «—»), Preço (`Kz`), Estado (badge), Páginas, Páginas de degustação, Erro de processamento (truncado 500, placeholder «—»), Publicado em (`d/m/Y H:i` ou «Ainda não publicado»), Actualizado em; acção de topo «Editar».

### 5.6 Compras — lista `/painel/purchases`

- Tabela: Código (bold, copyable, searchable), Leitor (searchable/sortable), Email (toggle, searchable), Ebook, Preço, Desconto (toggle; `−N Kz`), Cupão (toggle; `N%` ou `N% (libertado)` em rejeitada/cancelada), Estado (badge), Criada em, Revista em (toggle, sortable).
- Filtro por Estado.
- **Acções por linha/detalhe:** Visualizar; **Aprovar** (só `em_validacao`; confirmação «Aprovar esta compra?» — «O leitor passa a ter acesso às páginas do Ebook.»); **Rejeitar** (só `em_validacao`; formulário com «Motivo da rejeição» obrigatório, máx? textarea 4 rows; modal «Rejeitar esta compra?»). Sem criar/editar/apagar.
- Notificação automática ao leitor (email) em aprovação/rejeição; ao aprovar, cupão é consumido; ao rejeitar, libertado.

### 5.7 Compra — detalhe `/painel/purchases/{id}`

- Infolist: Código, Leitor, Email, Ebook, Preço original, Cupão aplicado (`—`/`N%`/`N% (libertado)`), Preço final, Desconto, Estado, Motivo da rejeição, Revista por, Revista em, Comprovativo até, Criada em.
- **Comprovativos** (RepeatableEntry): Enviado em, Tipo (mime), Tamanho (KB), Ficheiro com link «Abrir comprovativo» (abre rota privada em nova janela).
- Header actions: Aprovar/Rejeitar quando `em_validacao`.

### 5.8 Avaliações `/painel/reviews`

- Tabela: Ebook (searchable), Leitora (admin: nome completo; developer: primeiro nome; searchable), Estrelas (`★★★★★`), Comentário (truncado 50, toggle), Estado badge Visível/Oculta (só admin), Motivo (só admin, toggle oculto por defeito), Data.
- Admin: vê todas e ocultas; filtro Estado (Visível/Oculta); acções **Ocultar** (visível; modal motivo obrigatório, máx 1000; guarda `hidden_at` + `hidden_reason`; notifica sucesso) e **Repor** (oculta; limpa motivo; notifica).
- Developer: query exclui ocultas; só vê avaliações visíveis com nome abreviado; sem acções ocultar/repor.
- Ocultar uma avaliação retira-a de landing/catálogo/resumo; o autor vê aviso «Oculta pelo painel» + motivo no detalhe do livro.

### 5.9 Regras de leitura `/painel/reading-rules-settings`

- Título «Regras de leitura»; aviso de agendamento quando existem alterações pendentes para o dia seguinte em Luanda (mostra data).
- Abas:
  - **Contagem diária:** Páginas por dia (1–50, aplica-se a partir do dia seguinte em Luanda), Segundos por página (1–60, aplica-se a novos registos imediatamente), Toggle «Folga automática semanal» (aplica-se no dia seguinte), Toggle «Mostrar folga na biblioteca» (só apresentação, imediato).
  - **Medalhas de sequência:** 6 campos numéricos (Cinco/Dez/Vinte/Trinta/Sessenta/Cem dias), 1–100000.
  - **Medalhas de volume:** 100 páginas, 500 páginas (1–100000).
- Admin: «Guardar regras» (validação de limiares monotónicos?), notificação «Regras guardadas.»; Developer: inputs desactivados, sem acções; nota de que alterações de páginas/folga ficam pendentes.
- Valores por omissão: 5 páginas/dia, 5 s/página, folga semanal activa, mostrar folga activa; medalhas 5/10/20/30/60/100 dias e 100/500 páginas (além das automáticas primeira página/primeiro livro).

### 5.10 Regras de cupões `/painel/coupon-rules-settings`

- Título «Regras de cupões»; aviso «Alterações só afectam novas emissões. Cupões já emitidos conservam a percentagem e a validade originais.»; placeholder «Ainda não existem regras activas. Os valores dependem da confirmação da Laura.» quando aplicável.
- Secções por medalha de sequência (Cinco dias, Dez dias, Vinte dias, Trinta dias, Sessenta dias, Cem dias), cada uma com descrição «Aplica-se apenas a novas emissões.» e campos: Percentagem (1–100 %, inteiro), Dias de validade (1–3650 dias, inteiro), Toggle «Activa» (helper: regra activa exige percentagem e dias).
- Admin: «Guardar regras», notificação; Developer: modo leitura.
- Regras de negócio: cupão por leitor/Ebook, percentagem/validade congeladas na publicação; apenas para novas emissões; não acumula; cupão reservado/consumido/libertado; só leitores com medalha de sequência elegível.

### 5.11 Conteúdo do site `/painel/site-content-settings`

- Título «Conteúdo do site»; abas por secção de `SiteContentSchema`:
  - **Marca e SEO:** nome do site, logótipo (imagem, helper wordmark se vazio), alt do logótipo, título SEO por omissão, descrição SEO por omissão, descrição SEO do catálogo, imagem Open Graph.
  - **Hero:** eyebrow, título, texto, labels/URLs dos 2 CTAs, linha de confiança, imagem do hero, alt.
  - **Como funciona:** título, passos (repeater título/texto, máx 6), label/URL CTA.
  - **Livros em destaque:** título, introdução, slugs em destaque (select múltiplo de Ebooks; vazio = mais recentes), mensagem sem livros, label CTA, toggle «Preços validados pela Laura» (off mostra «Preço a confirmar»), nota de preço.
  - **Amostra do leitor:** eyebrow, título, texto, label CTA, imagem, alt.
  - **Perguntas frequentes:** título, introdução, itens pergunta/resposta (repeater, máx 10; resposta vazia fica «Resposta em preparação.»).
  - **Concierge:** eyebrow, título, texto, label/número WhatsApp, horário, localização, label pendente.
  - **CTA final e footer:** título, labels/URLs dos CTAs, descrição do footer, labels/URLs legal e privacidade, copyright, Instagram URL, WhatsApp URL.
- Admin: campos editáveis, botão «Guardar conteúdo» (atalho Ctrl/Cmd+S), notificação «Conteúdo guardado. — A landing usa estes valores no próximo carregamento.»; Developer: modo leitura; valores vazios usam fallback do código; URLs internas (`/…`) ou completas validadas.

### 5.12 Componentes Filament/estados a redesenhar

- Login de painel; sidebar + grupos; topbar/pesquisa global; sino de notificações (database notifications); menu do utilizador; breadcrumbs; tabelas (cabeçalhos, filtros, paginação, badges, acções em ícone+tooltip, estados vazios); formulários (inputs, uploads com preview, selects, toggles, textareas, helper texts, erros, abas); modais de confirmação e formulários em modal; notificações toast; badges de estado; widgets de estatísticas; páginas de erro/403.
- Actualmente o painel usa o modo escuro do sistema; é necessário desenhar ambos os temas ou decidir um tema fixo coerente com o resto do produto (o frontend Inertia não tem dark mode).

---

## 6. Emails e notificações

Templates actuais em `resources/views/notifications/**` (Markdown Laravel Mail, layout base `resources/views/vendor/mail/html/message.blade.php`; sem identidade visual completa; remetente `nao-responder@laudimaison.app`, nome Laudi Maison). Todos os envios são por fila.

| Notificação | Canal | Destinatário | Conteúdo/links |
| --- | --- | --- | --- |
| `VerifyEmail` | Email | Novo registo | «Confirma o teu endereço de email», botão «Confirmar endereço de email» |
| `PurchaseCreated` | Email | Leitora | «A tua compra foi criada — {código}», ebook, instruções de pagamento, botão «Ver a compra» |
| `PurchaseProofSubmitted` | Email + notificação no painel (Filament) | Admin e Developer | «Novo comprovativo para revisão», código, ebook, botão «Rever compra» (link direto ao detalhe no painel) |
| `PurchaseApproved` | Email | Leitora | «Compra aprovada — {código}», ebook, «Já podes ler o livro», botão «Ver a compra» |
| `PurchaseRejected` | Email | Leitora | «Compra rejeitada — {código}», motivo, «Podes submeter um novo comprovativo sem criar outra compra», botão «Ver a compra» |
| `CouponIssued` | Email + base de dados | Leitora elegível | «Tens um novo cupão Laudi Maison», percentagem, ebook, validade, botão «Ver os meus cupões»; na app aparece na caixa «Novidades» de `/cupoes` (marcada como lida ao abrir) |

- O painel Filament tem sino de notificações (database notifications); a leitora não tem centro de notificações global persistente (apenas a caixa de novidades de cupões).
- O designer deve entregar conceito de email transaccional (cabeçalho/rodapé de marca, botões, estados) e/ou especificar tokens/tipografia para os templates, mantendo os links e textos funcionais.

---

## 7. Inventário de estados e copy existente

### 7.1 Enums e estados

- **EbookStatus:** `rascunho` («Rascunho»), `a_processar` («A processar»), `falhou` («Falhou»), `publicado` («Publicado»).
- **LegacyPublicationStatus:** `unclassified` («Por classificar»), `previously_published` («Já publicado antes da M6»), `never_published` («Nunca publicado»).
- **PurchaseStatus:** `aguarda_comprovativo` («Aguarda comprovativo»), `em_validacao` («Em validação»), `aprovada` («Aprovada»), `rejeitada` («Rejeitada»), `cancelada` («Cancelada»).
- **Coupon state (UI):** `available` («Disponível»), `reserved` («Reservado»), `used` («Usado»), `expired` («Expirado»), `owned` («Já tens este Ebook»).
- **Notas:** cores `ivory` Marfim, `sand` Areia (por omissão), `cocoa` Cacau, `espresso` Escuro.

### 7.2 Mensagens e estados-chave

- **Flash/feedback:** «Livro adicionado aos favoritos.», «Livro removido dos favoritos.», «Compra criada. Submete o comprovativo para validação.», «Comprovativo submetido. A compra está em validação.», «Compra cancelada. Podes iniciar uma nova compra sem o cupão.», «Nota guardada.», «Nota actualizada.», «Nota apagada.», «A tua avaliação foi guardada.», «A tua avaliação foi actualizada.», «A tua avaliação foi removida.», «Guardado.» (perfil), «Regras guardadas.», «Regras de cupões guardadas.», «Conteúdo guardado.», «Ebook publicado», «Ebook despublicado», «Compra aprovada», «Compra rejeitada», «Processamento em fila», «Avaliação oculta», «Avaliação reposta».
- **Validações principais:** login/registo (email, password), compra (comprovativo obrigatório, PDF/JPG/PNG, tamanho), avaliação (1–5 estrelas, comentário até 1000 sem links), notas (cores/limites), upload de ebook (PDF/capa), slug único, preço/páginas inteiros ≥0, motivo de rejeição obrigatório, motivo de ocultar avaliação obrigatório, `preview_pages` sem validação cruzada actualmente (ver §5.3).
- **Estados de página:** skeletons (notas, leitor), spinners/“A processar…” (botões), loading de Filament, placeholders de imagens/capas, empty states (catálogo, biblioteca, notas, cupões, avaliações, compras, ebooks, notificações), mensagens de erro de rede/HTTP, blocos de indisponibilidade (SystemStatus), bloqueio de interacção durante `processing`.
- **Mensagens de erro/403/404:** ver §4.15; erros de leitor (acesso, página indisponível, rede, render), erro de compra (motivo de rejeição), erro de sistema (não foi possível carregar notas/ritmo).

---

## 8. Sistema visual actual — auditoria resumida

### 8.1 Paleta e tipografia existentes

- **Paleta oficial em `docs/design/leitor-mobile-tokens.md` / `streak-medalhas-tokens.md` / `landing.md`:** marfim `#F9F5E9`, areia `#EFDFC6`, cacau `#513B2D`, escuro `#2A1C13`; derivados por opacidade. Sem branco puro, cinza, vermelho/verde/rosa na identidade oficial. (Na prática, a página de compra e o Breeze usam cores fora desta paleta.)
- **Tipografia:** Playfair Display (`font-landing-display` / `font-reader-display`, títulos), EB Garamond (`font-landing-editorial` / `font-reader-body`, corpo editorial/leitura), Plus Jakarta Sans (`font-landing-ui` / `font-reader-*`, UI); importadas de `fonts.bunny.net` (CSS `landing.css`/`reader.css` e links no `app.blade.php`). O `app.css` define `--font-sans: Figtree`; Breeze/áreas antigas usam Figtree/`font-serif` por omissão (Georgia), não as fontes editoriais.
- **Tokens de forma:** raios 2/4/8/12 px; botões/chips 12 px ou full; cartões 12–24 px; sombras suaves; HUD translúcido com blur 16 px; foco 2 px cacau offset 2 px.
- **Breakpoints:** mobile-first; `<640` uma coluna; `640–1023` 2 colunas; `>=1024` 3 colunas/header completo; `>=1280` largura 1200–1280 px.

### 8.2 Movimento actuais

- Landing: reveal por scroll (`animation-timeline: view()`), hover cartões, transição de imagens, `prefers-reduced-motion` desliga.
- Leitor: skeleton pulse, sheet in 180 ms, progresso 300 ms, swipe/zoom/pan, toast/celebração.
- Medalhas: sheet/seal 320 ms, confetti 900 ms uma vez, `prefers-reduced-motion` desliga.
- Notas: skeleton, sheet enter, pequenas transições; maioria das páginas (auth, dashboard, cupões, compras, perfil) praticamente sem movimento.
- **Oportunidade:** criar sistema de movimento com durações/easing consistentes, micro-interacções com propósito (botões, estados, tabs, modais, listas), feedback de carregamento optimista, sem loops nem animações pesadas; respeitar sempre `prefers-reduced-motion`.

### 8.3 Acessibilidade actual

- Pontos positivos: foco visível em grande parte dos componentes landing/leitor, `aria-label`/`aria-expanded`/`aria-current`/roles, skip link público, alvos 44 px no leitor/notas, foco preso em celebração, `aria-live` em toasts, `prefers-reduced-motion`, texto alternativo nas imagens.
- Lacunas: contraste de textos secundários pequenos (muitos `text-[9px]`/`[10px]`), 403 com mensagem errada, links de navegação Breeze sem foco consistente, estados de erro em algumas páginas só por cor, ausência de instruções de onboarding, tabelas Filament em mobile a validar, língua/idioma misto em pontos, falta de favicon/logótipo.

---

## 9. Requisitos para o redesign

### 9.1 Entregáveis do designer

1. **Direcção visual e sistema:** conceito/moodboard, paleta (clara e, se aplicável, escura para Filament), tipografia, escala, espaçamento, raios, sombras, iconografia, ilustrações/gráficos (medalhas, selos, capas placeholder, pattern do hero, estados vazios/erro).
2. **Componentes:** botões (primário/secundário/ghost/perigo), inputs/selects/textareas/checkboxes/radios, uploads com preview, chips/badges, cartões, tabs, accordions, tabelas/listas, modais/drawers/sheets, notificações/toasts, progresso, skeletons, estados vazios/erro/sucesso, paginação, breadcrumbs.
3. **Ecrãs** (desktop + mobile; estados relevantes):
   - Público: Landing (secções e estados), Catálogo (grelha/vazio/paginação), Detalhe do Ebook (guest/leitor/states de compra, avaliações, cupão, mobile sticky bar), Termos/Privacidade, 403/404.
   - Auth: Login, Registo, Recuperar, Redefinir, Verificar email, Confirmar password, Login do painel; estados de erro/sucesso.
   - Conta/leitora: Dashboard (leitor/admin/developer), Minha biblioteca (vazio/com dados/continuar), Medalhas (ganhas/bloqueadas/próxima/vazio), Notas (lista/filtros/vazio/loading/erro/edição/apagar), Cupões (vazio/novidades/seções/cartões/estados), Perfil (3 secções + modal eliminar), Compra (todos os estados e comprovativo), Leitor (HUD, vista página/contínua, selecção/notas/editor, controlos, estados de erro/fim/degustação, celebração).
   - Painel Filament: tema e ecrãs das 5 secções + widgets do dashboard (admin e developer), criando coerência com a marca sem perder a produtividade.
   - Emails/notificações e favicon/app icons.
4. **UX/Interacção:** fluxos, navegação, breadcrumbs, onboarding (ver §10), microcopy de estados (pt-PT), animações/transições com especificações de duração/easing e fallback reduzido, regras responsivas e de acessibilidade.
5. **Handoff:** ficheiros/figma com tokens exportáveis, assets (SVG/PNG/WebP, tamanhos/alt), especificações de layout/spacing/motion, estados documentados e checklist de QA visual.

### 9.2 Restrições de conteúdo e produto (repetir)

- Usar apenas dados/campos existentes; estados vazios devem explicar o que aparece ali e oferecer acção real.
- Não inventar números de telefone, IBAN, preços, promoções, testemunhos, nomes de livros ou textos legais.
- Manter acessibilidade: contraste AA, foco, teclado, leitores de ecrã, 44 px, `prefers-reduced-motion`.
- Performance: imagens optimizadas (WebP/AVIF quando possível), sem bibliotecas pesadas, fonts já existentes ou reduzir pesos; não bloquear conteúdo; manter SSR das páginas públicas.
- Não alterar permissões nem lógica; sinalizar ao produto qualquer ecrã que pareça faltar ou fluxo que pareça errado.

---

## 10. Onboarding, navegação e orientação

Não existe onboarding actualmente. É bem-vindo, desde que ensine **funcionalidades reais** e não bloqueie:

- **Leitora (primeiro acesso):** tour curto pós-registo ou dica contextual em `/dashboard`: explicar leitura página a página/contínua, zoom, degustação, compra manual/comprovativo, notas/marcadores, progresso/streak/medalhas, cupões, favoritos. 3–5 passos, dismissível, não repetir sempre; opção “Ver mais tarde”.
- **Leitor (primeira abertura):** hint no leitor para «Toca nas laterais/desliza para mudar de página» e «Selecciona texto para criar notas ou marcador»; desaparece após primeira interacção; respeitar `reduced motion`.
- **Staff (primeiro acesso ao painel):** explicar o fluxo editorial (carregar Ebook → aguardar processamento → definir degustação/preço → classificar cupões → publicar) e validação de compras; atalhos e estados vazios claros.
- **Navegação:** header público simples; shell de conta com secções claras (Início, Biblioteca, Notas, Medalhas, Cupões, Perfil; painel só staff); breadcrumbs em áreas profundas (Ebook → Avaliações/Compras; Conta → Notas; Painel → Ebook → Editar) sem poluir landing/leitor; menu mobile com logout e identidade da conta.
- **Ajuda contextual:** tooltips/estados explicativos para campos complexos (regras de leitura/cupões, classificação legado, degustação vs total de páginas).

---

## 11. Referências úteis (código, docs e imagens actuais)

- **Código principal:** `routes/web.php`, `routes/auth.php`, `app/Http/Controllers/**`, `resources/js/Pages/**`, `resources/js/Layouts/**`, `resources/js/Components/**`, `resources/js/reader/**`, `app/Filament/**`, `resources/css/**`, `resources/views/**`.
- **Especificações de design existentes:** `docs/design/landing.md`, `docs/design/leitor-mobile.md`, `docs/design/leitor-mobile-tokens.md`, `docs/design/notas-mobile.md`, `docs/design/streak-medalhas.md`, `docs/design/streak-medalhas-tokens.md`, `docs/design/minha-conta.md`, `docs/design/painel.md`, `docs/design/avaliacoes-cupoes.md`.
- **Imagens de referência actuais:** `docs/design/landing/*.png`, `docs/design/leitor-mobile/*.png`, `docs/design/notas-mobile/*.png`, `docs/design/streak-medalhas/*.png`; artefactos finais do designer em `docs/design/redesign-ronda-1/`; QA: `docs/qa/m6/*.png`, `docs/qa/dashboard/*.png`, `docs/qa/painel/*.png`, `docs/qa/emails/README.md`, `docs/qa/landing/README.md`, `docs/qa/notas-selecao/README.md`.
- **Regras de produto:** `PLANO.md` (§3 papéis/funcionalidades, §3.5–3.10, §5.2).
- **Conteúdo editável:** `app/Support/SiteContent/SiteContentSchema.php` e ecrã `/painel/site-content-settings`.
- **Traduções/erros:** `lang/pt.json`, mensagens de validação nos controllers e `resources/views/errors/`.

---

## 12. Checklist rápido de handoff

- [ ] Tokens de cor/tipografia/espaço/raio/sombra/motion (claro + escuro Filament) documentados.
- [ ] Todos os ecrãs da §4/§5 desenhados em mobile e desktop, incluindo estados vazios/loading/erro/sucesso/disabled.
- [ ] Fluxos de auth, compra/comprovativo, leitor/notas, cupões, biblioteca e painel revistos sem alterar regras.
- [ ] Onboarding/microcopy propostos e marcados para revisão de produto.
- [ ] Acessibilidade (contraste, foco, teclado, ARIA, 44 px, reduced motion) verificada.
- [ ] Assets/ícones/medalhas/favicon/placeholders de capa e hero entregues.
- [ ] Nenhum conteúdo inventado (preços, contactos, dados bancários, legal, funcionalidades).
