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

## 3. Comparação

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

## 4. Custos da recomendação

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

**Recomendação de arranque:** CPX32 + Ploi Pro + Object Storage + Postmark
Basic → **≈ €37 + US$31/mês**, mais domínio. O CPX22 baixa para ≈ €23 + US$31,
mas o SSR, MySQL, worker e `qpdf` no mesmo servidor deixam pouca folga; o CPX32 é
mais seguro para a carga de PDFs e para os primeiros meses.

O backup automático da Hetzner (7 slots; a partir de ≈€1,10/mês por servidor) não
substitui o Object Storage: é cópia do disco do servidor e fica ligado ao
servidor. O Object Storage é o destino offsite do Ploi/script de backup.

## 5. Domínio

- **`.com`** (ex.: `laudimaison.com`): registo simples, ≈$10–15/ano, DNS na
  Cloudflare. Não exige documentos angolanos. É a opção de arranque.
- **`.ao`**: mais local, mas o registo é feito por registrars angolanos e exige
  BI/passaporte (e documento da empresa, se aplicável); preços entre ≈24.900 e
  40.000 Kz/ano. Pode ficar como redireccionamento para o `.com`, se a Laura
  quiser a marca angolana.
- Verificar disponibilidade e evitar nomes que colidam com a marca; não registar
  sem aprovação da Laura.

## 6. SMTP

| Fornecedor | Plano de arranque | Custo | Nota |
| --- | --- | --- | --- |
| Postmark | Basic, 10.000 emails/mês | $15/mês | Boa entregabilidade e retenção de 45 dias |
| Resend | Pro, 50.000 emails/mês | $20/mês | Plano grátis de 3.000/mês (100/dia) para testes |
| Amazon SES | Pay-as-you-go | Muito baixo | Mais setup IAM/sandbox; menos simples |

Recomendação: **Postmark Basic** para o lançamento; Resend é a alternativa se já
houver conta. Configurar SPF, DKIM e DMARC no domínio escolhido. Todos os envios
continuam por fila.

## 7. Ambientes

- **Produção:** servidor recomendado, base e storage reais.
- **QA/local:** mantém-se o SQLite/MySQL local e os scripts de evidência.
- **Staging:** não abrir um segundo servidor no arranque. Se for necessário, um
  CPX12 (€9,99/mês) ou um subdomínio com base/storage separados; decidir depois
  de medir a necessidade. O `PLANO.md` só prevê staging se for barato.

## 8. Riscos e decisões em aberto

- Servidor único: indisponibilidade ou corrupção só se resolvem com backup
  offsite e restauro testado; ver #152.
- `qpdf` com PDFs grandes (o PDF real da Laura tem 37 MB/22 páginas A2) pode
  consumir CPU/memória; validar no servidor escolhido antes do lançamento.
- Latência de Angola para a UE: aceitável para leitura, mas medir no deploy;
  Cloudflare pode cachear assets estáticos.
- Ploi/Forge e Hetzner exigem cartão internacional; confirmar quem paga.
- `.ao` exige documentos e pode demorar; o `.com` desbloqueia o arranque.
- O storage privado local obriga a backups do disco, não apenas da base.
- Não foi contratado nada; a decisão final é da Laura/utilizador.

## 9. Recomendação

**Hetzner Cloud CPX32 (HEL1 ou FSN1) + Ploi Pro + Hetzner Object Storage +
Postmark Basic; domínio `.com` no arranque, com `.ao` opcional em
redireccionamento; sem staging dedicado no dia um.**

Se o objectivo for eliminar ops e o orçamento permitir, a alternativa é Laravel
Cloud Growth, mas implica passar os discos privados para object storage e
adaptar o código antes do deploy.

## 10. Próximos passos

1. Aprovar provider/região, domínio, SMTP e orçamento.
2. Registar o domínio e criar a conta de email; configurar SPF/DKIM/DMARC.
3. Provisionar o servidor e executar #151 (deploy).
4. Configurar backups/restauro e executar #152.
5. Só depois seguir para conteúdo final (#153), livros reais (#154) e aceitação
   (#155).

## 11. Fontes

Consultadas a 2026-12-10:

- Hetzner Cloud, preços e regiões: <https://www.hetzner.com/cloud/regular-performance/>
- Hetzner Object Storage: <https://www.hetzner.com/storage/object-storage/>
- Laravel Forge, preços: <https://laravel.com/forge/pricing>
- Ploi, preços: <https://ploi.io/pricing>
- Laravel Cloud, preços: <https://laravel.com/cloud/pricing>
- Laravel Cloud, build add-ons (qpdf): <https://laravel.com/cloud/docs/build-add-ons>
- Postmark, preços: <https://postmarkapp.com/pricing>
- Resend, preços: <https://resend.com/pricing>
- Registo `.ao`: <https://angoweb.ao/dominios.php>, <https://www.registar.ao/domain/pricing>, <https://site.co.ao/registro-dom%C3%ADnio>
