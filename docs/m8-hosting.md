# M8 — Hospedagem, domínio, SMTP e ambientes

> Issue: [#150](https://github.com/NDias17/libraryLaudi/issues/150) · Data: 2026-12-10
> Estado: **recomendação para decisão**; nada foi contratado ou provisionado.

Este documento compara as opções para o lançamento. Os preços foram consultados
a 10 de dezembro de 2026 nas páginas indicadas em baixo; são valores sem IVA e
têm de ser confirmados no checkout antes de contratar. Não há credenciais nem
dados reais neste documento.

## 1. Requisitos

| Requisito | Porquê |
| --- | --- |
| PHP 8.5 + MySQL 8 + Node 24 | Stack actual do projecto; build de assets e SSR |
| Queue worker + scheduler | Emails, cupões, processamento de PDF e expiração de compras |
| Armazenamento privado | PDFs originais, páginas divididas e comprovativos; nunca públicos |
| `qpdf` + `poppler-utils` | Divisão de PDFs e dimensões (ADR 0001) |
| HTTPS + domínio | Landing, catálogo, leitor e painel |
| SMTP com SPF/DKIM/DMARC | Verificação de conta, compras, cupões e notificações |
| Backups da base **e** do storage | Requisito do `PLANO.md` §5.2 |
| Região próxima de Angola | Latência aceitável; preferir UE |
| Orçamento previsível | Projecto pequeno, compras manuais e tráfego inicial baixo |

O `PLANO.md` §5.2 já fixa estes requisitos; a decisão de fornecedor ficou
adiada.

## 2. Opções

### A. VPS + Ploi Pro — **recomendada**

Um VPS na Hetzner (Alemanha/Finlândia) com Ubuntu 24.04, PHP 8.5, MySQL 8,
Nginx, worker e scheduler geridos pelo Ploi. O storage privado fica no disco do
servidor; o Ploi Pro faz backups de base e ficheiros e permite zero-downtime.

- **Ponto forte:** menos alterações ao código; os discos `ebooks`/`proofs` e o
  `qpdf`/`poppler` funcionam como no ambiente local. Custo baixo.
- **Ponto fraco:** continuamos responsáveis por actualizações, firewall,
  monitorização e pelo ensaio de restauro; servidor único.
- **Adequação:** alta. É o caminho com menos risco de refactor e menor custo.

### B. VPS + Docker Compose + Caddy

O repositório já tem `compose.yaml` e uma imagem PHP 8.5 com `qpdf` e
`poppler-utils`. Em produção, um Compose próprio (sem Vite/bind mounts) com
Caddy à frente, volumes para `storage/app/private` e MySQL no host ou em
container.

- **Ponto forte:** máxima reprodutibilidade e controlo; a imagem já existe.
- **Ponto fraco:** backups, deploy, TLS, worker e scheduler são scriptados por
  nós; mais superfície para erro operacional. Menos “botões” para a Laura.
- **Adequação:** boa alternativa técnica; exige mais disciplina de ops.

### C. Laravel Cloud

Plataforma gerida, com MySQL/Valkey geridos, workers, scheduler, object storage e
build add-ons. O plano Growth inclui o add-on `qpdf`; **`pdfinfo`/`poppler-utils`
não está na lista de add-ons**, e o pipeline usa os dois (`qpdf` + `pdfinfo`).
Sem `pdfinfo`, seria preciso um binário próprio ou outro workaround. Planos:
Starter 5 USD/mês + uso, Growth 20 USD/mês + uso, Business 200 USD/mês + uso. O
exemplo “SaaS MVP” da própria página ronda 46 USD/mês; uma app de produção sempre
ligada com worker e MySQL pode chegar a 100–230 USD/mês.

- **Ponto forte:** zero servidores para administrar; backups e escala geridos;
  região UE (Frankfurt/Irlanda/Londres).
- **Ponto fraco:** o filesystem é efémero; os discos locais `ebooks`/`proofs`
  teriam de passar para object storage. Falta `pdfinfo` nos add-ons. O custo é
  mais alto e menos previsível.
- **Adequação:** boa se o prior for “não gerir servidor” e houver orçamento para
  o refactor de storage **e** para resolver o `pdfinfo`.

### D. Shared hosting / cPanel — rejeitada

Planos baratos raramente garantem PHP 8.5, workers de fila, scheduler,
`qpdf`/`poppler`, storage privado e backups com restauro. O risco de bloquear o
processamento de PDFs e a fila é alto. Não recomendo para este produto.

### 2.1 Tier gratuito — para o arranque sem orçamento

O GitHub Student Developer Pack actual (consultado hoje) **não lista crédito
DigitalOcean na lista pública**. Lista Azure for Students ($100, sem cartão),
Heroku ($13/mês durante 24 meses), domínios Name.com/Namecheap/.TECH, Sentry e
Datadog. Nenhum
destes dá, sozinho, um servidor com RAM suficiente para MySQL + SSR + worker +
`qpdf`; o Heroku não tem filesystem persistente e o crédito não cobre web +
worker + base.

A opção gratuita mais completa é o **Oracle Cloud Always Free**:

- 2 OCPU Ampere A1 + 12 GB RAM + 200 GB de block storage na região home;
- 10 TB de tráfego de saída por mês; 20 GB de Object Storage; MySQL HeatWave
  Always Free com 50 GB; Email Delivery com 3.000 emails/mês;
- root/SSH: instalar Ubuntu 24.04, Docker/PHP, MySQL, `qpdf`/`poppler`, Caddy ou
  Nginx, worker e scheduler;
- riscos: normalmente pede cartão para verificação; a capacidade A1 pode faltar
  na região; instâncias Always Free **podem ser recuperadas pela Oracle se
  ficarem idle** (CPU e rede <20% e memória <20% durante 7 dias); não há SLA e
  os ops são nossos. Alocar ~6 GB em vez dos 12 GB ajuda a manter a memória
  acima de 20%, e monitorização/backups mitigam — mas não eliminam o risco.
  Região: Johannesburg (`af-johannesburg-1`) para menor latência, se houver
  capacidade; caso contrário, UE.

**Azure for Students** ($100, 12 meses, sem cartão) é o melhor plano B: 750
horas/mês de B1s/B2ats v2/B2pts v2 (1 GB RAM, insuficiente para o stack
completo) e $100 para uma VM maior durante poucos meses. Serve de ponte ou
staging, não de produção duradoura.

**Heroku** ($13/mês × 24) não é adequado: filesystem efémero, precisa de storage
externo e o crédito não cobre web + worker + base. As opções gratuitas de
**Render/Koyeb/Fly** que vimos dormem ou não dão disco persistente + worker +
RAM suficiente; **shared hosting** raramente tem PHP 8.5/`qpdf`/fila.
**Contabo** é pago (não é opção gratuita), mas fica como alternativa de VPS
barata para quando houver receita.

## 3. Comparação

Para o arranque sem orçamento, a comparação relevante é Oracle Always Free vs
Azure $100; o Oracle é a única opção gratuita que aguenta o stack completo por
tempo indeterminado. A tabela abaixo mantém as opções pagas para quando houver
receita.

| Critério | A. VPS + Ploi | B. VPS + Docker | C. Laravel Cloud | D. Shared |
| --- | --- | --- | --- | --- |
| Custo base | €17–30 + $16/mês | €17–30/mês | $20 + uso (≈$46–230) | $5–15/mês |
| PHP 8.5 / MySQL 8 | Sim | Sim | Sim | Depende |
| Worker + scheduler | Sim | Sim (script) | Sim | Limitado |
| `qpdf`/`poppler` | Sim (SSH) | Sim (imagem) | `qpdf` sim; `pdfinfo` não | Improvável |
| Storage privado local | Sim | Sim | Object storage + refactor | Depende |
| Backups + restauro | Ploi Pro + teste | Script + teste | Gerido | Depende |
| Ops | Média | Alta | Baixa | Baixa |
| Região UE | Sim (DE/FI) | Sim | Sim | Variável |
| Risco de refactor | Baixo | Baixo | Médio/alto | Alto |

## 4. Custos

### Fase 0 — arranque sem orçamento

| Item | Opção | Custo |
| --- | --- | --- |
| Servidor | Oracle Cloud Always Free, 2 OCPU / 12 GB / 200 GB (Johannesburg ou UE) | €0 |
| Domínio | Name.com `.app`/`.dev`, Namecheap `.me` ou `.TECH` via Pack | €0 no 1.º ano; renovação paga |
| Email | Resend Free, 3.000 emails/mês (100/dia) | €0 |
| Backups | OCI Object Storage 20 GB / Cloudflare R2 10 GB / Backblaze B2 10 GB | €0 |
| Monitorização | UptimeRobot + Sentry do Pack | €0 |
| **Total** | | **€0/mês no 1.º ano**, com os riscos do tier gratuito |

O domínio é gratuito no primeiro ano; a renovação é paga e deve ser confirmada
no registrar. O cartão de verificação da Oracle, se for exigido, não é uma
mensalidade.

### Fase 1 — quando houver receita

Valores mensais, sem IVA, consultados a 2026-12-10:

| Item | Opção | Custo |
| --- | --- | --- |
| Servidor | Hetzner CPX32, 4 vCPU / 8 GB / 160 GB NVMe, HEL1 ou FSN1 | €30,49/mês |
| Servidor (mínimo) | Hetzner CPX22, 2 vCPU / 4 GB / 80 GB NVMe | €16,99/mês |
| Gestão + backups | Ploi Pro (base/ficheiros, zero-downtime, monitorização) | $16/mês |
| Backup offsite | Hetzner Object Storage, 1 TB incluído | €6,49/mês |
| Email transaccional | Postmark Basic, 10.000 emails/mês | $15/mês |
| Email alternativo | Resend Pro, 50.000 emails/mês | $20/mês |
| Domínio `.com` | Registrar à escolha (Cloudflare/Namecheap) | ≈$10–15/ano |
| Domínio `.ao` | Registrar angolano; exige BI/passaporte e documento da empresa | ≈24.900–40.000 Kz/ano |

**Recomendação paga, quando houver receita:** CPX32 + Ploi Pro + Object Storage
+ Postmark Basic → **≈ €37 + US$31/mês**, mais domínio. O CPX22 baixa para
≈ €23 + US$31, mas o SSR, MySQL, worker e `qpdf` no mesmo servidor deixam pouca
folga; o CPX32 é mais seguro para a carga de PDFs e para os primeiros meses.
**Contabo** é uma alternativa de VPS mais barata a comparar nessa fase; não é
gratuita.

O backup automático da Hetzner (7 slots; a partir de ≈€1,10/mês por servidor) não
substitui o Object Storage: é cópia do disco do servidor e fica ligado ao
servidor. O Object Storage é o destino offsite do Ploi/script de backup.

## 5. Domínio

- **Grátis via GitHub Student Pack**: Name.com oferece um domínio em extensões
  como `.app`, `.dev`, `.live`, `.studio` e `.software`; Namecheap oferece um
  `.me` por um ano; `.TECH` oferece um `.TECH` por um ano. Confirmar
  elegibilidade, disponibilidade e **preço de renovação** antes de escolher.
  `.app` e `.dev` são HSTS (exigem HTTPS), o que é adequado a este produto.
- **`.com`** (ex.: `laudimaison.com`): registo simples, ≈$10–15/ano, DNS na
  Cloudflare. Não exige documentos angolanos; fica para quando houver receita.
- **`.ao`**: mais local, mas o registo é feito por registars angolanos e exige
  BI/passaporte (e documento da empresa, se aplicável); preços entre ≈24.900 e
  40.000 Kz/ano. Pode ficar como redireccionamento para o domínio principal, se
  a Laura quiser a marca angolana.
- DNS gratuito na Cloudflare (ou no registrar); configurar SPF, DKIM e DMARC
  para o email transaccional. Verificar disponibilidade e evitar nomes que
  colidam com a marca; não registar sem aprovação da Laura.

## 6. SMTP

| Fornecedor | Plano de arranque | Custo | Nota |
| --- | --- | --- | --- |
| Resend | Free, 3.000 emails/mês (100/dia) | €0 | Melhor opção gratuita para o arranque; SMTP, domínio, SPF/DKIM/DMARC |
| Resend | Pro, 50.000 emails/mês | $20/mês | Quando o volume ou a retenção crescerem |
| Postmark | Free, 100 emails/mês | €0 | Demasiado baixo para produção; útil para testes |
| Postmark | Basic, 10.000 emails/mês | $15/mês | Alternativa paga com boa entregabilidade |
| MailerSend | Free, 500 emails/mês (100/dia) | €0 | Limite mensal demasiado baixo para o lançamento |
| OCI Email Delivery | 3.000 emails/mês | €0 | Incluído no Oracle Always Free; setup adicional |
| Amazon SES | Pay-as-you-go | Muito baixo | Mais setup IAM/sandbox; menos simples |

Recomendação **gratuita**: **Resend Free** (3.000/mês) no arranque; se o volume
ultrapassar 100/dia, Resend Pro ou Postmark Basic. MailerSend Free (500/mês) não
chega para produção. Configurar SPF, DKIM e DMARC no domínio escolhido. Todos os
envios continuam por fila.

## 7. Ambientes

- **Produção (arranque sem orçamento):** Oracle Always Free, base e storage
  reais; domínio do Pack e Resend Free.
- **Produção (com receita):** Hetzner + Ploi, mantendo o mesmo storage/backups.
- **QA/local:** mantém-se o SQLite/MySQL local e os scripts de evidência.
- **Staging:** não abrir um segundo servidor no arranque. Se for necessário, um
  CPX12 (€9,99/mês) ou um subdomínio com base/storage separados; decidir depois
  de medir a necessidade. O `PLANO.md` só prevê staging se for barato.

## 8. Riscos e decisões em aberto

- Servidor único: indisponibilidade ou corrupção só se resolvem com backup
  offsite e restauro testado; ver #152.
- Tier gratuito: a Oracle pode pedir cartão para verificação, a capacidade A1
  pode faltar na região e instâncias idle podem ser recuperadas; não há SLA. A
  memória alocada (~6 GB) e a monitorização reduzem, mas não eliminam, o risco
  de reclaim. O domínio é grátis só no 1.º ano e o Resend Free tem 100/dia.
  Azure $100 expira em 12 meses; Heroku não cobre web + worker + base.
- `qpdf` com PDFs grandes (o PDF real da Laura tem 37 MB/22 páginas A2) pode
  consumir CPU/memória; validar no servidor escolhido antes do lançamento.
- Latência de Angola para a região escolhida: medir no deploy; Cloudflare pode
  cachear assets estáticos.
- Oracle/Ploi/Hetzner podem exigir cartão internacional; confirmar quem paga.
- `.ao` exige documentos e pode demorar; o domínio do Pack desbloqueia o
  arranque.
- O storage privado local obriga a backups do disco, não apenas da base.
- Não foi contratado nada; a decisão final é da Laura/utilizador.

## 9. Recomendação

**Arranque sem orçamento (€0/mês):** Oracle Cloud Always Free (2 OCPU / 12 GB /
200 GB, Johannesburg ou UE) + domínio grátis do GitHub Pack (`.app`/`.dev` ou
`.me`/`.TECH`) + Resend Free (3.000 emails/mês) + Object Storage grátis para
backups + UptimeRobot/Sentry. É a única combinação gratuita que aguenta o stack
completo (MySQL, SSR, worker, `qpdf`/`pdfinfo` e storage privado local), com os
riscos de capacidade/reclaim da Oracle.

**Quando houver receita:** migrar para Hetzner CPX32 + Ploi Pro + Object Storage
+ Postmark Basic, mantendo o domínio e os backups. **Contabo** é a alternativa
de VPS barata a comparar nessa fase.

Se o objectivo for eliminar ops e o orçamento permitir, a alternativa é Laravel
Cloud Growth, mas implica passar os discos privados para object storage e
resolver a ausência de `pdfinfo` nos add-ons.

## 10. Próximos passos

1. Aprovar a fase gratuita (Oracle Always Free, domínio do Pack, Resend Free) e
   confirmar se há cartão para a verificação da Oracle.
2. Criar a conta Oracle na região home (Johannesburg se houver capacidade A1;
   caso contrário, UE) e provisionar a instância.
3. Registar o domínio do Pack, configurar DNS/Cloudflare e SPF/DKIM/DMARC no
   Resend.
4. Executar #151 (deploy) e #152 (backups/restauro); validar `qpdf`/`pdfinfo` e
   o reclaim/uptime.
5. Só depois seguir para conteúdo final (#153), livros reais (#154) e aceitação
   (#155); a migração para Hetzner+Ploi fica para quando houver receita.

## 11. Fontes

Consultadas a 2026-12-10:

- Hetzner Cloud, preços e regiões: <https://www.hetzner.com/cloud/regular-performance/>
- Hetzner Object Storage: <https://www.hetzner.com/storage/object-storage/>
- Oracle Cloud Always Free: <https://docs.oracle.com/iaas/Content/FreeTier/freetier_topic-Always_Free_Resources.htm>
- GitHub Student Developer Pack: <https://education.github.com/pack>
- Azure for Students: <https://azure.microsoft.com/en-us/free/students>
- Laravel Forge, preços: <https://laravel.com/forge/pricing>
- Ploi, preços: <https://ploi.io/pricing>
- Laravel Cloud, preços: <https://laravel.com/cloud/pricing>
- Laravel Cloud, build add-ons (qpdf): <https://laravel.com/cloud/docs/build-add-ons>
- Postmark, preços: <https://postmarkapp.com/pricing>
- Resend, preços: <https://resend.com/pricing>
- MailerSend, limites do plano gratuito: <https://mailersend.com/help/plans-features-and-limits>
- Cloudflare R2, preços: <https://developers.cloudflare.com/r2/pricing/>
- Backblaze B2, preços: <https://www.backblaze.com/cloud-storage/pricing>
- Name.com (Pack), Namecheap, .TECH: <https://education.github.com/pack>
- Registo `.ao`: <https://angoweb.ao/dominios.php>, <https://www.registar.ao/domain/pricing>, <https://site.co.ao/registro-dom%C3%ADnio>
