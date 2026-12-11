# Conteúdo final da Laura — recolha e validação (M8 / #153)

> Issue: [#153](https://github.com/NDias17/libraryLaudi/issues/153) · Marco: M8 · Início: 2026-12-11
> Fonte: mensagens e ficheiros enviados pela Laura por WhatsApp em 2026-12-11, guardados em `docs/m8/laura/`.
> Estado: **recolha quase completa**. Os textos legais já foram redigidos para aprovação; a issue continua bloqueada até à validação final.

## 1. Objectivo

Registar o que a Laura já confirmou, separar o que está pronto do que ainda falta e
evitar que contactos, preços, textos legais ou imagens provisórias cheguem a produção.

## 2. Dados recebidos

| Campo | Valor recebido | Normalização proposta | Estado |
| --- | --- | --- | --- |
| Contacto | `924619310` | `+244 924 619 310` | Confirmado como WhatsApp de atendimento. |
| Multicaixa Express | `924619310` | `+244 924 619 310` | Confirmado. |
| IBAN | `0055…0157` (21 dígitos) | `AO06 0055 •••• •••• •••• 1015 7` | **Formato válido** (25 caracteres, mod 97 = 1). Banco **Millennium Atlântico**; titular **Laureana Cabongo**. O valor completo fica apenas no `.env`/gestor de segredos. |
| Validação do comprovativo | «aguardar no máximo 24h» | Até 24 horas após a submissão | Confirmado. |
| Preço | `5000Kzs` | `5 000 Kz` | Confirmado: existe apenas um livro disponível. Confirmar se inclui impostos e se haverá cupões. |
| Logótipo | `logo1.jpeg` / `logo2.jpeg` | Ver secção 3 | A versão horizontal é a oficial. O ficheiro recebido é JPEG 1600×1600 com fundo creme. |
| Redes sociais | Instagram e TikTok | URLs limpos | Confirmado. |
| Capa do livro | `capa do perfil.jpeg` | Ver secção 3.1 | Recebida em 828×1147. |

O IBAN foi validado no formato e os dados de banco e titular foram confirmados. O
valor completo não é versionado; fica apenas no `.env` ou no gestor de segredos.

### 2.1 Valores de pagamento (fora do `SiteContent`)

Os dados de pagamento vivem em `config/purchases.php` e nas variáveis `PURCHASE_*`.
O `.env` local já foi actualizado com o telefone, o número Express, o IBAN, o banco
e o titular (não versionado). O horário de atendimento continua por confirmar.

Valores aplicados localmente (o IBAN completo não é versionado):

```dotenv
PURCHASE_PAYMENT_PHONE="+244 924 619 310"
PURCHASE_PAYMENT_IBAN="<IBAN completo confirmado>"
PURCHASE_PAYMENT_BANK_NAME="Millennium Atlântico"
PURCHASE_PAYMENT_ACCOUNT_NAME="Laureana Cabongo"
PURCHASE_PAYMENT_INSTRUCTIONS="Paga por Multicaixa Express ou transferência bancária e envia o comprovativo. A validação demora até 24 horas."
PURCHASE_SUPPORT_WHATSAPP="+244924619310"
PURCHASE_SUPPORT_HOURS=""
```

## 3. Logótipo

| Ficheiro | Conteúdo | Uso proposto |
| --- | --- | --- |
| `docs/m8/laura/logo-monograma.jpeg` | Monograma LM, fundo `#F9F5E9` | Favicon, avatar, marca de água. |
| `docs/m8/laura/logo-assinatura.jpeg` | Monograma + «Laudi Maison» + «BEAUTY THAT REVELS YOU» | Versão oficial de assinatura. Usar em Open Graph e materiais de marca. |

A Laura confirmou que a versão horizontal é a oficial. O ficheiro recebido continua
a ser um JPEG quadrado com fundo creme; para o cabeçalho é preciso um original
horizontal com transparência ou uma versão recortada aprovada.

Pontos a confirmar:

- A assinatura é «BEAUTY THAT **REVELS** YOU» ou «BEAUTY THAT **REVEALS** YOU»?
  A grafia actual é a da imagem oficial, mas parece um erro. Manter até confirmação.
- Enviar o original em SVG/PDF/PNG com transparência e uma versão horizontal
  legível a 32–40 px de altura.
- Confirmar a área de respiro e se o monograma pode ser usado sozinho.

O cabeçalho actual usa o wordmark textual. Substituir pelo logótipo só depois de
haver uma versão horizontal legível e sem fundo sólido.

### 3.1 Capa do livro

| Ficheiro | Conteúdo | Dimensões | SHA-256 |
| --- | --- | --- | --- |
| `docs/m8/laura/capa-the-beauty-method.jpeg` | Capa de «The Beauty Method — The Art of Self-Makeup» | 828×1147 | `13db43a1f7ad462ae99a87b255f0ad7f37dc47a033a85c3727bb0647671ba645` |

A capa identifica a Laudi Maison, o título «THE BEAUTY METHOD», o subtítulo «THE ART
OF SELF-MAKEUP» e a frase «A beleza começa com o conhecimento. O guia completo de
auto-maquiagem».

Falta carregar a capa no ebook real através do painel (issue #154) e confirmar os
direitos de utilização da fotografia de produtos.

## 4. O que já está pronto

- Contacto telefónico, número Express e WhatsApp normalizados e confirmados.
- IBAN com prefixo `AO06` e dígito de controlo validado.
- Banco Millennium Atlântico e titular Laureana Cabongo confirmados.
- Regra de validação do comprovativo: até 24 horas.
- Preço único de 5 000 Kz confirmado para o único livro disponível.
- Instagram e TikTok confirmados, com URLs limpos.
- Capa do livro recebida e guardada como evidência.
- Duas versões do logótipo recebidas; a horizontal foi confirmada como oficial.
- `.env` local actualizado com telefone, Express, IBAN, banco e titular (sem versionar).
- WhatsApp preenchido no `SiteContent` local para pré-visualização.
- Estrutura de `SiteContent` e do checkout já preparada para receber estes dados.
- Minutas de termos e condições e de política de privacidade redigidas em
  `docs/m8/laura/termos-e-condicoes.md` e `docs/m8/laura/privacidade.md`.

## 5. O que falta

### 5.1 Textos legais

As páginas `/termos` e `/privacidade` já lêem o texto do `SiteContent`
(`legal.terms.*` e `legal.privacy.*`). As minutas estão prontas para revisão:

- [`termos-e-condicoes.md`](m8/laura/termos-e-condicoes.md)
- [`privacidade.md`](m8/laura/privacidade.md)
- [`politicas-pendentes-proposta.md`](m8/laura/politicas-pendentes-proposta.md) —
  proposta concreta para reembolsos, acesso vitalício e conservação de
  comprovativos.

Para pré-visualizar, colar o texto a partir do primeiro `##` no campo
correspondente do painel. O editor aceita `##` para subtítulos, `**negrito**`,
`[texto](url)` para links e uma linha em branco entre parágrafos.

A proposta de políticas já está integrada nas minutas. Falta a aprovação da
Laura e, quando existirem, os dados legais:

- NIF e domicílio da marca.
- Email de contacto dedicado.
- Encarregado de protecção de dados, se a lei exigir.
- Confirmação das três políticas propostas (reembolsos, acesso vitalício e
  conservação de comprovativos).
- Prazo concreto de conservação dos comprovativos de pagamento. Este dado também
  é necessário para a issue #152 (backups).

**Não publicar os textos como definitivos sem revisão e aprovação da Laura.**

### 5.2 Copy final

- Hero: sobretítulo, título e texto.
- «Como funciona»: passos finais. O passo 2 já pode mencionar a validação em 24h.
- Livros em destaque: introdução e mensagem de estado vazio.
- Amostra do leitor: texto final.
- FAQ: respostas finais. Já é possível responder a três perguntas e ao acesso
  vitalício, mas a Laura deve confirmar.
- Concierge: texto de apoio, horário e localização.
- CTA final e descrição do footer.
- Metatítulos e metadescrições de SEO.
- Texto alternativo das imagens.

### 5.3 Contactos, preços e redes

- Confirmar o horário de atendimento e a localização.
- Confirmar se o preço de 5 000 Kz inclui impostos e se haverá cupões/promoções.
  O preço de 5 000 Kz e a faixa de degustação de 5–7 páginas foram confirmados;
  falta escolher se o primeiro registo usa 5, 6 ou 7 páginas.
- Instagram, TikTok e WhatsApp confirmados e já configurados como valores por
  omissão no rodapé.
- Confirmar o email de contacto, quando existir.

### 5.4 Imagens

O guia para a Laura explica o que é cada imagem, onde aparece e as dimensões:
[`imagens-necessarias.md`](m8/laura/imagens-necessarias.md).

- **Hero:** imagem horizontal no topo da landing, 1600 × 900, JPG/PNG/WebP até
  5 MB.
- **Amostra do leitor:** imagem do ebook aberto no leitor, 1200 × 900.
- **Open Graph:** imagem de partilha em WhatsApp/redes, 1200 × 630.
- **Capa real do livro:** recebida; falta carregar no ebook (issue #154).
- **Logótipo horizontal:** falta versão transparente e legível a 32–40 px.
- Direitos de utilização e créditos das imagens, se aplicável.

### 5.5 Revisão final

- Acessibilidade: contraste, foco, textos alternativos, hierarquia de cabeçalhos,
  leitura em telemóvel.
- SEO: títulos, descrições, canonical, Open Graph, `robots`, `sitemap.xml`.
- Substituir o aviso de conteúdo provisório só depois de tudo validado.
- Registar a validação com data, responsável e ligação à evidência.

### 5.6 Registo do ebook no catálogo

O PDF foi recebido em `C:\Users\PC\Downloads\dados\Laudi Maison.pdf`. A pedido
da Laura, a inserção será feita manualmente pela equipa no painel para testar o
fluxo completo. O PDF não foi copiado para o repositório nem carregado no painel.

**Verificação técnica do ficheiro recebido:**

| Propriedade | Resultado |
| --- | --- |
| Tamanho | 37 344 041 bytes (≈ 35,6 MiB) |
| SHA-256 local | `490f5fa733ff3f5f2ff17af38fb68fdcd804ce7efe61cd89aabb7a443206c786` |
| Integridade | Não está cifrado; `qpdf` consegue ler e dividir em 22 ficheiros, mas reporta duas referências internas inválidas (`0 0 R`) e avisa que o resultado pode ter problemas. |
| Páginas | 22 |
| Dimensões | Todas A2 (1190,25 × 1683,75 pt); confirmar visualmente no telemóvel, pois é um formato invulgar para leitura digital. |
| Texto | Há texto seleccionável e o conteúdo corresponde ao guia de auto-maquiagem. |

Antes de publicar, recomendamos pedir à Laura uma nova exportação do Canva/PDF,
se possível, e confirmar que as 22 páginas (incluindo capa, índice e última
página) são legíveis. Se usarem o ficheiro actual para o teste, confiram cada
página processada e o leitor em telemóvel; não publicar se houver páginas em
falta, erros visuais ou conteúdo truncado.

**Metadados para preencher no painel** (preço e intervalo de degustação
confirmados pela Laura; a descrição abaixo é uma proposta editorial):

- Título: `The Beauty Method — The Art of Self-Makeup`
- Slug: `the-beauty-method-the-art-of-self-makeup` (gerado do título; verificar
  se já existe)
- Descrição: `Um guia prático de auto-maquiagem para compreender o formato do rosto e dos olhos, conhecer o tipo e o tom de pele, montar um kit de produtos e materiais e explorar técnicas para criar looks com confiança.`
- Preço: `5000` Kz
- Páginas de degustação: escolher `5`, `6` ou `7` no campo (é a quantidade de
  páginas iniciais abertas antes da compra; recomendação para o teste: `7`).
- Capa: `docs/m8/laura/capa-the-beauty-method.jpeg`
- PDF: seleccionar localmente `C:\Users\PC\Downloads\dados\Laudi Maison.pdf`

**Passos para a equipa inserir e testar** (issue
[#154](https://github.com/NDias17/libraryLaudi/issues/154)):

1. Abrir o painel com uma conta administradora e ir a `Ebooks` → `Criar`.
2. Preencher título, capa, PDF, descrição, preço `5000` e degustação `7`
   (ou escolher `5`/`6`, conforme a decisão da equipa).
3. Guardar e aguardar o estado `A processar` passar a `Rascunho`. O worker da
   fila tem de estar activo (`php artisan queue:work`; a fila local é `database`).
   `storage:link` e os caminhos de `qpdf`/`pdfinfo` já estão configurados neste
   ambiente.
4. No painel, confirmar `22` páginas processadas e degustação não superior a 22.
   Rever a capa, a primeira, as páginas de degustação, algumas páginas do meio e
   a última no leitor, incluindo num telemóvel.
5. Se estiver tudo correcto, usar a acção `Publicar`. O livro passa a aparecer
   em `/biblioteca`; a primeira publicação também pode emitir cupões conforme as
   regras activas e os leitores elegíveis.
6. Só depois adicionar o slug a `landing.books.featured_slugs` e ligar
   `landing.books.prices_validated`; confirmar o preço e a capa na landing.
7. Testar a compra e o envio de comprovativo em ambiente local/de teste.

O PDF e as páginas processadas ficam no armazenamento privado; nunca são
versionados no git. **Não executei a criação no painel nem publiquei o ebook.**

## 6. Chaves de `SiteContent` a actualizar

| Chave | Valor proposto | Estado |
| --- | --- | --- |
| `legal.terms.title` | `Termos e condições` | Pronto; texto em aprovação |
| `legal.terms.body` | Minuta de `docs/m8/laura/termos-e-condicoes.md` | Pronto para aprovação |
| `legal.privacy.title` | `Privacidade` | Pronto; texto em aprovação |
| `legal.privacy.body` | Minuta de `docs/m8/laura/privacidade.md` | Pronto para aprovação |
| `site.logo_path` | Logótipo horizontal aprovado | Pendente de original transparente |
| `site.logo_alt` | `Laudi Maison` | Pronto |
| `site.og_image_path` | Logótipo completo ou capa aprovada | Pendente |
| `landing.hero.title` | Copy final da Laura | Pendente |
| `landing.hero.body` | Copy final da Laura | Pendente |
| `landing.hero.image_path` | Fotografia aprovada | Pendente |
| `landing.hero.image_alt` | Descrição da fotografia | Pendente |
| `landing.how.steps` | Passos finais, com validação em 24h | Quase pronto |
| `landing.books.prices_validated` | Ligar depois de validar o ebook no catálogo | Preço confirmado; aguarda inserção e teste no painel |
| `landing.sample.body` | Copy final | Pendente |
| `landing.sample.image_path` | Imagem aprovada | Pendente |
| `landing.faq.items` | Respostas finais | Parcialmente pronto |
| `landing.contact.whatsapp_number` | `+244 924 619 310` | Confirmado |
| `landing.contact.hours` | Horário real | Pendente |
| `landing.contact.location` | Localização real | Pendente |
| `landing.contact.body` | Copy final, com validação em 24h | Quase pronto |
| `landing.footer.description` | Copy final | Pendente |
| `landing.footer.instagram_url` | `https://www.instagram.com/laudimaison_makeup` | Confirmado |
| `landing.footer.tiktok_url` | `https://www.tiktok.com/@laudimaison_makeup` | Confirmado |
| `landing.footer.whatsapp_url` | `https://wa.me/244924619310` | Confirmado |
| `site.default_meta_title` | Título SEO final | Pendente |
| `site.default_meta_description` | Descrição SEO final | Pendente |
| `site.catalog_meta_description` | Descrição SEO do catálogo | Pendente |

Enquanto o ebook não estiver inserido, processado e validado no catálogo,
`landing.books.prices_validated` continua `false` e o site mostra «Preço a
confirmar». O preço de 5 000 Kz, a faixa de degustação de 5–7 páginas e a capa
estão confirmados/recebidos; falta a equipa fazer a inserção e o teste no painel.

## 7. Mensagem para enviar à Laura

> Olá Laura! Já registámos o banco, o titular, o preço de 5 000 Kz, o prazo de
> 24 horas e as redes sociais. Preparámos também os textos legais e três
> propostas para aprovares.
>
> 1. Revê os Termos e Condições e a Política de Privacidade em anexo. Aprovam-se
>    como estão ou queres alterar alguma coisa?
> 2. A proposta de reembolsos diz: reembolso integral antes do acesso; depois do
>    acesso, só por defeito ou pagamento duplicado; defeitos reclamados em 30
>    dias; devolução até 10 dias úteis. Concordas?
> 3. A proposta de acesso vitalício diz: ligado à conta enquanto o serviço
>    existir; se o serviço encerrar, aviso de 30 dias e descarga do ebook, se for
>    possível. Concordas?
> 4. A proposta de conservação diz: comprovativos guardados 5 anos após a
>    transacção e cópias de segurança 30 dias. Concordas? Podes confirmar com o
>    teu contabilista?
> 5. Quando tiveres NIF, endereço e email, envia-nos para completarmos a
>    identificação legal.
> 6. Qual é o horário de atendimento e a localização que devemos mostrar?
> 7. O preço de 5 000 Kz inclui impostos? Vais ter cupões ou promoções?
> 8. Confirmas a descrição proposta e que usemos 7 páginas de degustação (dentro
>    das 5–7 que indicaste)?
> 9. Para as imagens, precisamos de: uma foto horizontal para o topo do site
>    (1600 × 900), uma imagem do ebook aberto no leitor (1200 × 900) e uma imagem
>    para partilhar o link no WhatsApp/redes (1200 × 630). O guia em anexo
>    explica cada uma. Podes também enviar o logótipo horizontal com fundo
>    transparente?
> 10. A frase do logótipo é «BEAUTY THAT REVELS YOU» ou «REVEALS YOU»?

## 8. Registo de validação

| Data | Responsável | O que foi validado | Evidência |
| --- | --- | --- | --- |
| 2026-12-11 | NDias17 | Contacto, Express, IBAN (formato), preço base e logótipos recebidos | `docs/m8/laura/` |
| 2026-12-11 | NDias17 | Banco Millennium Atlântico, titular Laureana Cabongo, prazo de 24h, preço único de 5 000 Kz, Instagram, TikTok e capa | `docs/m8/laura/` |
| 2026-12-11 | NDias17 | PDF recebido; 22 páginas, texto seleccionável e divisão técnica bem-sucedida com avisos de referências internas | PDF local não versionado; passos em §5.6 |
| 2026-12-11 | NDias17 | Minutas de termos e privacidade redigidas para aprovação | `docs/m8/laura/termos-e-condicoes.md`, `docs/m8/laura/privacidade.md` |
| 2026-12-11 | NDias17 | Proposta de reembolsos, acesso vitalício e conservação de comprovativos, integrada nas minutas | `docs/m8/laura/politicas-pendentes-proposta.md` |
| 2026-12-11 | NDias17 | Guia das imagens necessárias (hero, amostra, Open Graph e logótipo) | `docs/m8/laura/imagens-necessarias.md` |
| — | — | Aprovação dos textos legais | Pendente |
| — | — | Copy final e preços por livro | Pendente |
| — | — | Imagens e redes sociais | Pendente |
| — | — | Revisão de acessibilidade e SEO | Pendente |

## 9. Critérios de aceitação da #153

- [x] Contactos e preço único confirmados.
- [x] Minutas de termos e privacidade preparadas.
- [ ] Textos legais aprovados pela Laura.
- [ ] Dados legais (NIF, domicílio, email) preenchidos.
- [ ] Copy final, imagens e logótipo aprovados.
- [ ] Ebook real criado, processado, validado e publicado no catálogo (issue #154).
- [ ] `SiteContent` actualizado.
- [ ] Aviso provisório removido.
- [ ] Revisão de acessibilidade e SEO registada.
- [ ] Validação da Laura registada com data.

## 10. Próximos passos recomendados

1. Enviar as minutas dos textos legais à Laura e recolher a aprovação.
2. Aplicar no `.env` do ambiente de teste os dados de pagamento já confirmados e
   testar o checkout com uma compra de teste.
3. A equipa deve inserir o ebook no painel, validar as 22 páginas (ver §5.6) e
   só depois ligar `landing.books.prices_validated`.
4. Confirmar no painel do `SiteContent` os links de Instagram, TikTok e WhatsApp,
   já definidos como valores por omissão.
5. Publicar termos e privacidade finais e rever acessibilidade/SEO.
6. Remover o aviso provisório, registar a data e fechar a #153.
