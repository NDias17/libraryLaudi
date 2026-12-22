# Laudi Maison — Biblioteca de Ebooks · Plano de implementação

> Versão 0.1 (rascunho) · 2026-11-26
> Documento vivo: muda por PR, como o código. Serve para trabalharmos com direcção e consistência, sem burocracia a mais.

**Legenda das decisões**
- **[Decidido]** acordado com o Marcilio.
- **[Assumido]** decidido por Claude com justificação; reversível, confirmar na revisão.
- **[Aberto]** falta informação; está listado na secção 10.

---

## 1. Visão e âmbito

**O que é.** Uma plataforma onde a Laura (marca Laudi Maison) vende Ebooks de maquilhagem, já escritos, e as leitoras os lêem **directamente no site**. Ninguém recebe o PDF: só consome o que pagou.

**Para quem.** Pessoas interessadas em maquilhagem, na maioria a ler **no telemóvel**.

**Princípios**
1. A experiência de leitura é o produto: imersiva, rápida e agradável no telemóvel.
2. O acesso ao conteúdo é decidido **no servidor**, nunca no cliente.
3. Leve e directo: só se constrói o que a v1 precisa.
4. A stack é consequência do que o projecto exige, não de moda.

### v1 (dentro)
Landing pública, conta obrigatória, catálogo, degustação, compra com validação manual, leitor, progresso, notas privadas, favoritos, avaliações, streak e medalhas, cupões por progresso, painel admin, gestão do conteúdo do site, emails, SEO.

### Depois da v1 (fora, por decisão)
Audiobooks · capítulos/índice · exportar notas · pagamento automático por gateway · lembretes e partilha de medalhas por email/redes · multi-moeda · app instalável (PWA) · marca de água por leitora.

### Língua e moeda
Só português. Só Kwanzas (Kz). **[Decidido]**

---

## 2. Papéis e permissões

| Papel | Pode | Não pode |
|---|---|---|
| **Leitor** | Gerir a conta, comprar, ler o que comprou e as amostras, notas, favoritos, avaliações, ver o seu streak, medalhas e cupões | Aceder a conteúdo não pago, ver dados de outros |
| **Admin** | Gerir Ebooks, aprovar/rejeitar compras e ver comprovativos, gerir utilizadores, conteúdo do site, ocultar avaliações, regras de cupões | **Ver notas dos leitores** |
| **Developer** | Área técnica do painel (registos, filas, estado do sistema, versão) | Receber emails de compras, ver comprovativos, ver notas |

- Todos os utilizadores com papel `admin` recebem notificação no painel e email de cada novo comprovativo. **[Decidido]**
- Privacidade das notas por **controlo de acesso**: nenhum endpoint nem ecrã do painel as expõe a ninguém além do dono. Quem administra a base de dados consegue lê-las, e isso é aceite. **[Decidido]**
- Developer: **[Assumido]** só acesso técnico, porque quem desenvolve não precisa de dados de clientes para trabalhar.

---

## 3. Features e módulos

### 3.1 Contas
- Registo com nome, email e palavra-passe; **email confirmado antes de comprar**. **[Decidido]**
- Recuperação de palavra-passe por email. Conta obrigatória antes de comprar. **[Decidido]**

### 3.2 Catálogo e páginas públicas
- **Landing** (única): proposta de valor, como funciona (3 passos), livros em destaque com estrelas, degustação, avaliações, FAQ, contacto (WhatsApp), ligações legais. Conteúdo dinâmico via painel.
- **Página pública por livro** (`/livros/{slug}`): capa, descrição, preço, estrelas, "Ler amostra", "Comprar". **[Assumido]** — o pedido era "talvez só uma página"; proponho esta página mínima porque cada livro precisa de um endereço próprio para ser partilhado (WhatsApp, Instagram) e indexado, e para o fluxo de compra. Se a Laura preferir, a landing pode abrir o livro numa vista sobreposta, com custo em SEO e partilha.
- Termos e política de privacidade tratados na landing. **[Decidido]**

### 3.3 Compra manual
1. Leitor clica **Comprar** → é criada uma compra com **código de referência** (ex.: `LM-000123`) e vê as instruções de pagamento.
2. Paga fora do site e **submete o comprovativo** (imagem ou PDF).
3. Admins recebem notificação (painel + email).
4. Admin **aprova** ou **rejeita** (com motivo). O leitor recebe email; se aprovada, o livro fica liberto.
5. Em caso de rejeição, o leitor pode submeter novo comprovativo.

Compra **definitiva** (acesso vitalício). **[Decidido]**

### 3.4 Leitor
- **Servir página a página**: no upload, o servidor divide o PDF em páginas individuais guardadas em armazenamento **privado**. O leitor pede cada página a uma rota que valida o direito de acesso. A degustação (primeiras N páginas, definidas por livro no painel) é imposta **no servidor**. **[Assumido]** — porque servir o PDF inteiro ao navegador permitiria descarregá-lo pelo separador de rede, contradizendo o requisito central.
- Motor PDF.js usado como biblioteca, com **interface própria**. **[Assumido]** — o viewer pronto não foi desenhado para telemóvel.
- Duas vistas: **Página a página** (por defeito no telemóvel, ajustada à largura, com swipe) e **Contínua** (scroll). Zoom por pinça e toque duplo, com deslocamento. **[Decidido]**
- Os 3 tipos de design de PDF não exigem código distinto: cada página traz as suas dimensões. **[Decidido no ADR 0001]** — validado com um PDF real representativo (22 páginas A2, rotação 0) e com fixtures sintéticas de dimensões/rotação variadas; novos tipos, se existirem, serão testados sem alterar o código.
- Continuar onde parou, saltar para página, favoritar.
- Captura de ecrã não é uma preocupação. **[Decidido]** O objectivo é impedir a partilha casual de ficheiros, não a cópia determinada.

### 3.5 Notas
- Modo **Notas** dedicado: seleccionar texto → barra flutuante → escolher cor e escrever a nota; ou nota da página inteira. Swipe, pinça, duplo toque e pan ficam suspensos enquanto o modo está activo.
- Ícone sobre o trecho indica que ali há uma nota; clicar abre-a.
- Lista "As minhas notas": texto seleccionado (se houver), página, cor, data; filtros por livro e cor.
- 4 cores na v1, todas da paleta oficial. Exportação fica para depois.
- A nota guarda página + posição **relativa** à página, para sobreviver a qualquer zoom.

### 3.6 Progresso, streak e medalhas
- **Progresso:** última página e, na M4, percentagem linear (`last_page / page_count`) por livro. A percentagem por páginas distintas (`PageRead`) fica para a M5 (#80).
- **Dia lido:** pelo menos **N páginas distintas** lidas nesse dia (N configurável no painel, por defeito 5). Uma página só conta se ficou visível um mínimo de segundos (por defeito 5) e se passou esse tempo desde o registo anterior, verificado no servidor. **[Assumido]** — o pedido era "X páginas por dia"; estes limites evitam que folhear conte como ler.
- **Dia** segundo o fuso de Luanda. **[Assumido]** (um único fuso, sem horário de verão).
- **Folga:** 1 dia de graça automático por semana (de segunda a domingo) que não quebra a sequência. **[Assumido]** — investigação citada pelo Duolingo indica que alguma folga motiva mais do que regras rígidas; sem moeda nem compra.
- **Medalhas de sequência:** 5, 10, 20, 30, 60 e 100 dias. **Medalhas de volume:** primeira página, primeiro livro concluído, 100 e 500 páginas. **[Assumido]**
- Celebração animada nos marcos, sem tom de culpa ao perder sequência.
- Só progresso e streak na v1; sem classificações, sem audiobooks. **[Decidido]**

### 3.7 Avaliações
- Estrelas de 1 a 5, uma por leitor e livro, de quem **comprou ou fez degustação**. Visíveis na landing e na biblioteca. **[Decidido]**
- Comentário opcional; selo "Compra verificada"; o admin pode ocultar. **[Assumido]** — o pedido dizia "avaliação e estrelas": interpretei como estrelas com comentário opcional.

### 3.8 Cupões por progresso
- **Quando um novo Ebook é publicado**, o sistema emite cupões aos leitores elegíveis, consoante o nível de medalha de sequência que já têm nesse momento; cada cupão vale **N dias a partir da publicação**. **[Assumido]** — o pedido dizia que a duração conta "a partir do momento em que outro Ebook está disponível"; escolhi esta leitura por ser a mais simples e por dar à Laura um motivo claro para anunciar cada lançamento.
- Baseado em **medalhas** e não na sequência actual: medalhas são permanentes, e a sequência actual puniria quem a quebrou na véspera do lançamento. **[Assumido]**
- Aplica-se só a um Ebook que o leitor ainda não tem; uso único; não acumula nem combina.
- Regras (medalha → percentagem → dias de validade) **editáveis pela Laura no painel**.
- O cupão fica **reservado** ao criar a compra, **consumido** quando a compra é aprovada e **libertado** se for rejeitada ou cancelada, para que um atraso do admin não faça o leitor perder o cupão.
- O preço final fica gravado na compra, para o admin conferir o valor certo ao validar.

### 3.9 Favoritos
Marcar e desmarcar Ebooks; lista na biblioteca.

### 3.10 Painel admin
Ebooks (upload de capa e de PDF, estado do processamento, páginas de degustação, preço, publicar), compras e comprovativos, utilizadores, avaliações, regras de cupões, conteúdo do site, regras de streak. Área técnica para developers.

### 3.11 Emails
Confirmação de email, recuperação de palavra-passe, compra criada, comprovativo recebido (admins), compra aprovada ou rejeitada, novo cupão.

### 3.12 SEO e desempenho
Landing e páginas de livro renderizadas no servidor, com meta tags, Open Graph, sitemap e dados estruturados; a área do leitor não é indexada. Mobile-first, imagens leves, poucas dependências.

### 3.13 Animações
Imersivas, nunca exageradas. CSS e entrada por scroll por defeito; só entra uma biblioteca de animação se o ganho justificar o peso. Respeitam `prefers-reduced-motion`. Orçamento: telemóveis Android de gama baixa e ligações lentas. **[Decidido]**

---

## 4. Modelo de objectos

```mermaid
erDiagram
  USER ||--o{ PURCHASE : faz
  EBOOK ||--o{ PURCHASE : "é comprado em"
  PURCHASE ||--o{ PAYMENT_PROOF : tem
  EBOOK ||--o{ EBOOK_PAGE : tem
  USER ||--o{ NOTE : escreve
  EBOOK ||--o{ NOTE : "tem notas em"
  USER ||--o{ FAVORITE : marca
  EBOOK ||--o{ FAVORITE : "é marcado em"
  USER ||--o{ REVIEW : avalia
  EBOOK ||--o{ REVIEW : recebe
  USER ||--o{ READING_PROGRESS : tem
  EBOOK ||--o{ READING_PROGRESS : "é lido em"
  USER ||--o{ PAGE_READ : regista
  USER ||--|| STREAK : tem
  USER ||--o{ USER_MEDAL : ganha
  MEDAL ||--o{ USER_MEDAL : "é atribuída em"
  COUPON_RULE ||--o{ COUPON : gera
  USER ||--o{ COUPON : recebe
  EBOOK ||--o{ COUPON : "é alvo de"
  COUPON |o--o| PURCHASE : "é usado em"
```

| Entidade | Campos principais e regras |
|---|---|
| **User** | nome, email, email confirmado em, palavra-passe, papel (`leitor`, `admin`, `developer`) |
| **Ebook** | slug, título, descrição, capa, preço em Kz (inteiro), nº de páginas, `preview_pages`, estado (`rascunho`, `a_processar`, `falhou`, `publicado`), erro de processamento, publicado em, ficheiro original (privado) |
| **EbookPage** | ebook, número, largura, altura, rotação, ficheiro da página (privado). A camada de texto fica no próprio ficheiro da página |
| **Purchase** | leitor, ebook, código de referência, preço original, desconto, preço final, cupão, estado (`aguarda_comprovativo`, `em_validacao`, `aprovada`, `rejeitada`, `cancelada`), motivo de rejeição, revisto por, revisto em |
| **PaymentProof** | compra, ficheiro (privado), tipo, tamanho, data. Uma compra pode ter vários |
| **Note** | leitor, ebook, página, cor, texto seleccionado (opcional), posição relativa (opcional; vazia = nota de página), texto da nota |
| **Favorite** | leitor, ebook |
| **Review** | leitor, ebook, estrelas, comentário, oculta em. Única por leitor e ebook. Elegível quem tem compra aprovada ou progresso nesse ebook |
| **ReadingProgress** | leitor, ebook, última página, concluído em |
| **PageRead** | leitor, ebook, página, dia. Única por (leitor, ebook, página, dia). Base do progresso, dias lidos e volume |
| **Streak** | leitor, sequência actual, maior sequência, último dia lido, semana da última folga usada |
| **Medal / UserMedal** | código, nome, tipo (`sequencia`, `volume`, `marco`), limiar, ícone; quando o leitor a ganhou |
| **CouponRule** | medalha mínima, percentagem, dias de validade, activa |
| **Coupon** | regra, leitor, ebook alvo, código, percentagem, válido de/até, estado (`reservado`, `usado`), compra |
| **SiteContent** | chave, valor (texto/JSON), editado por. Textos da landing, contactos, instruções de pagamento |

Regra de acesso a uma página **n** de um livro: `compra aprovada` **ou** `n ≤ preview_pages`.

---

## 5. Arquitectura e infra

### 5.1 Stack **[Decidido]**
**Laravel 13 (monolito) + Inertia/React 3 com React 19 e TypeScript para o leitor e as áreas interactivas + Filament 5 para o painel admin.** Frontend com Vite 8 e Tailwind 4; versões exactas em `composer.json` e `package.json`.

Porquê, a partir do que o projecto exige:
- Autenticação, recuperação de palavra-passe, emails, filas, discos privados e *policies* de acesso já existem no Laravel, e este projecto é sobretudo regras de acesso.
- O painel (upload, utilizadores, validação de compras) é código de rotina; o Filament poupa esse tempo para o leitor.
- O leitor (PDF.js, selecção, notas flutuantes) é a parte mais interactiva; React numa ilha dentro do Inertia resolve-a sem separar front e back.
- A landing é renderizada no servidor, para SEO, sem segundo projecto.

Alternativa considerada: Next.js com Nest/Node. Funciona, mas obriga a manter dois projectos e a reimplementar autenticação e painel; com duas pessoas, pesa mais. Usar versões estáveis actuais no arranque.

### 5.2 Peças
- **Base de dados:** MySQL/MariaDB por defeito (ampla disponibilidade em hospedagens). **[Assumido]**, reavaliar quando houver hospedagem.
- **Filas e tarefas agendadas:** driver de base de dados + cron, sem Redis na v1.
- **Armazenamento:** disco **privado**, nunca público; ficheiros servidos só por rotas autorizadas. Pronto para migrar para armazenamento compatível com S3.
- **Processamento de PDF:** tarefa em fila que divide o PDF em páginas e regista dimensões. **Decidido no ADR 0001:** qpdf 12.4.2 + `pdfinfo`, com FPDI como alternativa se a hospedagem não permitir instalar o binário. Validado com um PDF real representativo; se o tamanho das páginas penalizar o leitor móvel, avaliar Ghostscript como optimização na validação #30.
- **Rota de página:** `GET /leitor/{livro}/paginas/{n}` valida o acesso; resposta com cache apenas privado (`private`), nunca partilhado; limite de pedidos por minuto contra extracção em massa.
- **Emails:** SMTP configurável; fornecedor a decidir com a hospedagem; envio sempre por fila.
- **Hospedagem e domínio:** adiado. **[Decidido]** Requisitos mínimos para quando escolhermos: executar comandos e processos em fila, cron, armazenamento privado com espaço para PDFs, envio de emails, HTTPS, cópias de segurança automáticas.
- **Ambientes:** local e produção; ambiente de teste (staging) só se a hospedagem escolhida o tornar barato. **[Aberto]**
- **Ambiente local:** Docker Compose com aplicação (PHP 8.5 + Node 24) e MySQL 8, mantendo instruções nativas no README. **[Decidido]**

### 5.3 Segurança e dados
- Comprovativos são dados sensíveis: armazenamento privado, validação do tipo pelo conteúdo, tamanho máximo, acesso só a admins por rota autorizada.
- Limite de tentativas no início de sessão; palavras-passe com *hash*; confirmação de email.
- Notas fora de logs, relatórios e qualquer exportação a terceiros.
- Cópias de segurança da base de dados **e** do armazenamento privado (originais e comprovativos); testar o restauro antes do lançamento.
- Registos sem dados pessoais desnecessários.

---

## 6. Fluxos

### 6.1 Leitor (visitante → leitura)
Landing → (opcional) **Ler amostra** → criar conta e confirmar email → **Comprar** → pagar e submeter comprovativo → aguardar validação → email de aprovação → ler → notas, progresso, streak, medalhas, avaliação.

Estados da compra:

```mermaid
stateDiagram-v2
  [*] --> aguarda_comprovativo: clica em comprar
  aguarda_comprovativo --> em_validacao: submete comprovativo
  aguarda_comprovativo --> cancelada: cancela ou expira
  em_validacao --> aprovada: admin aprova
  em_validacao --> rejeitada: admin rejeita com motivo
  rejeitada --> em_validacao: nova submissão
  aprovada --> [*]
  cancelada --> [*]
```

### 6.2 Admin
Notificação (painel + email) → abrir compra → ver comprovativo e conferir valor e referência → aprovar ou rejeitar → o leitor é avisado. Fluxo paralelo: carregar livro (capa + PDF) → acompanhar processamento → definir páginas de degustação e preço → publicar (emite cupões).

### 6.3 Desenvolvimento (GitHub)

**Ramos**
- `prod`: sempre implementável. `dev`: integração.
- Um ramo por issue, curto e apagado após o merge: `tipo/N-descricao` (ex.: `feat/12-zoom-no-leitor`).
- `feat/*`, `fix/*`, `chore/*` → PR para `dev` (merge *squash*). `dev` → `prod` por PR com **merge commit**, para os históricos não divergirem.
- Correcções urgentes: `fix/*` a partir de `prod`, PR para `prod`, depois reintegrar em `dev`.

**Commits convencionais:** `feat(leitor): adicionar zoom por pinça`. Tipos: `feat`, `fix`, `docs`, `test`, `refactor`, `chore`, `ci`. Âmbito = módulo (`leitor`, `compras`, `painel`, `notas`, `streak`, `cupoes`, `landing`).

**Issues e marcos:** um marco por fase; cada tarefa é uma issue (templates: funcionalidade, defeito, tarefa técnica/spike). Etiquetas mínimas: `tipo:*` e `area:*`.

**PR:** descrição com `Closes #N`, o quê e porquê, como testar, capturas em ecrã de telemóvel quando houver interface, e lista de verificação:
- [ ] Testes para o que é de risco (secção 8)
- [ ] Li e compreendo todo o código, incluindo o gerado por IA
- [ ] Sem segredos nem dados reais

**CI (rápido, alvo ≤ 5 min)**
- Bloqueantes: formatação/lint, testes, *build* do front, título do PR em formato convencional, ramo de destino correcto (só `dev` → `prod` entra em `prod`).
- Informativo no início: desempenho móvel da landing (Lighthouse); passa a bloqueante perto do lançamento.
- Regra de ouro: um controlo que atrasa sem proteger nada, remove-se.

**Revisão:** merge só após aprovação e CI verde, com revisão do Marcilio. Quem revê os PRs do próprio Marcilio? **[Aberto]** — proposta: revisão cruzada.

**Versões:** *tag* `vMAJOR.MINOR.PATCH` no fim de cada marco, com notas de lançamento.

**Funcionalidades do GitHub a experimentar:** marcos, formulários de issues, quadro de Projects, Actions, regras de protecção de ramos, CODEOWNERS, Dependabot, releases e tags, ambientes para aprovação de deploy.

---

## 7. Marcos e issues iniciais

Cada marco termina com uma entrega verificável. O leitor vem cedo por ser o maior risco.

**M0 · Fundação**
- Esqueleto Laravel + Inertia/React + Filament; ambiente local reproduzível
- `README`, `CONTRIBUTING`, templates de issue e PR, CODEOWNERS
- CI mínimo e regras de protecção de `dev` e `prod`
- Autenticação base e papéis
- *Entrega:* um PR passa pelo fluxo completo (issue → ramo → PR → CI → revisão → merge)

**M1 · Leitor (teste de risco + MVP)**
- Dividir PDFs de amostra em páginas; comparar ferramentas
- Rota de página com validação de acesso; degustação no servidor
- Leitor: ajustar à largura, vistas página/contínua, zoom e deslocamento
- Verificar a camada de texto e a selecção por toque em telemóveis reais, incluindo gama baixa
- *Entrega:* ler um PDF de amostra no telemóvel sem saltos, com acesso verificado por testes

**M2 · Catálogo e painel**
- Recursos do Filament para Ebooks: upload de capa e PDF, estado do processamento, preço, páginas de degustação, publicar
- Biblioteca e páginas públicas de livros
- *Entrega:* a Laura publica um livro sozinha

**M3 · Contas e compras manuais**
- Confirmação de email e recuperação de palavra-passe
- Compra com código de referência; submeter comprovativo
- Painel de compras: aprovar e rejeitar; notificações (painel e email); emails ao leitor
- *Entrega:* compra de ponta a ponta com acesso libertado por aprovação

**M4 · Notas, progresso e favoritos**
- Notas por selecção e por página, cores, ícones, lista filtrável
- Progresso, continuar onde parou, favoritos
- *Entrega:* notas privadas verificadas por testes de permissão

**M5 · Streak e medalhas**
- Registo de páginas lidas, dias lidos, folga, medalhas, celebração animada
- Regras configuráveis no painel

**M6 · Avaliações e cupões**
- Estrelas e comentário, selo de compra verificada, ocultar
- Regras de cupões, emissão na publicação, reserva e consumo na compra

**M7 · Landing, animações e SEO**
- Conteúdo dinâmico, identidade visual, animações, meta tags, sitemap, dados estruturados
- Orçamento de desempenho verificado no CI

**M8 · Lançamento**
- Hospedagem e domínio, cópias de segurança com restauro testado, termos e privacidade, carga dos livros reais, aceitação com a Laura

---

## 8. Estratégia de testes

Rigor onde o risco é real; nada que atrase sem proteger.

| Área | O que garantir |
|---|---|
| **Acesso ao conteúdo** | Sem compra aprovada, nenhuma página além da degustação é servida; páginas de outros livros também não |
| **Compras** | Transições de estado válidas; cupão reservado, consumido e libertado como definido; preço final gravado |
| **Notas** | Um leitor nunca lê notas de outro; o admin e o developer não têm rota para notas |
| **Streak e medalhas** | Cálculo isolado e testado: fronteira de dia em Luanda, folga semanal, medalhas atribuídas uma só vez |
| **Cupões** | Elegibilidade, validade, uso único, só para livros que o leitor não tem |
| **Processamento de PDF** | Divisão correcta, dimensões, camada de texto mantida, falha tratada |
| **Comprovativos** | Tipo e tamanho validados; acesso só a admins |
| **Fluxo principal** | Um teste ponta a ponta com ecrã de telemóvel: entrar → ler → anotar |

---

## 9. Riscos

1. **Selecção de texto por toque no telemóvel** pode colidir com a selecção nativa. Mitigação: teste cedo em M1; alternativa de pressão longa com barra própria.
2. **PDFs sem camada de texto** (só imagens): não há selecção de texto, só notas de página. Verificar os PDFs reais cedo.
3. **Rede lenta:** páginas pesadas atrasam a leitura. Mitigação: tamanho das páginas e pré-carregamento da seguinte, medidos em M1.
4. **Hospedagem sem execução de comandos:** inviabiliza a divisão de PDFs. Mitigação: requisitos registados na secção 5.2.
5. **Validação manual lenta:** frustra o leitor. Mitigação: notificação imediata aos admins, estado visível na conta do leitor.
6. **Abuso de cupões ou de streak:** mitigado com cupões por medalhas, limites de tempo por página e uso único.
7. **Crescimento do âmbito** (gamificação, animações): cada ideia nova entra no marco seguinte, não no actual.

---

## 10. Decisões em aberto

1. **Hospedagem e orçamento:** adiado; requisitos na secção 5.2.
2. **Revisão dos PRs do Marcilio:** revisão cruzada ou fusão após CI verde e lista de verificação?
3. **Dados de pagamento a mostrar** (IBAN, número Multicaixa Express, etc.): vêm da Laura; ficam no conteúdo do site.
4. **Retenção de comprovativos:** durante quanto tempo guardar o ficheiro (a Laura pode precisar deles para contabilidade)?
5. **PDFs de amostra** (2 ou 3, dos 3 tipos de design): necessários para o M1; os PDFs reais têm texto seleccionável?
6. **Cupões:** confirmar a leitura da secção 3.8, e a tabela inicial de medalha → desconto.
7. **Valores por defeito do streak:** páginas por dia (5), segundos por página (5), 1 folga por semana.
8. **Página pública por livro:** confirmar a secção 3.2.
9. **Ambiente de teste (staging)** e **fornecedor de emails:** decidir com a hospedagem.
10. **Identidade visual:** nome da marca, cores existentes; falta logótipo e tipografia.
11. **Textos legais** (termos, privacidade): a Laura fornece ou escrevemos um rascunho?
12. **Lista de preços** dos Ebooks em Kz.
