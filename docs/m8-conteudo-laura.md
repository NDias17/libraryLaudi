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

Para pré-visualizar, colar o texto a partir do primeiro `##` no campo
correspondente do painel. O editor aceita `##` para subtítulos, `**negrito**`,
`[texto](url)` para links e uma linha em branco entre parágrafos.

Falta a aprovação da Laura e, quando existirem, os dados legais:

- NIF e domicílio da marca.
- Email de contacto dedicado.
- Encarregado de protecção de dados, se a lei exigir.
- Confirmação da política de reembolso e do acesso vitalício.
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
- Instagram, TikTok e WhatsApp confirmados e já configurados como valores por
  omissão no rodapé.
- Confirmar o email de contacto, quando existir.

### 5.4 Imagens

- Fotografia/ilustração aprovada para o hero.
- Imagem da amostra do leitor.
- Imagem Open Graph.
- Capa real do livro no catálogo (issue #154).
- Logótipo horizontal com transparência.
- Direitos de utilização e créditos das imagens, se aplicável.

### 5.5 Revisão final

- Acessibilidade: contraste, foco, textos alternativos, hierarquia de cabeçalhos,
  leitura em telemóvel.
- SEO: títulos, descrições, canonical, Open Graph, `robots`, `sitemap.xml`.
- Substituir o aviso de conteúdo provisório só depois de tudo validado.
- Registar a validação com data, responsável e ligação à evidência.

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
| `landing.books.prices_validated` | Ligar quando o livro real estiver publicado | Preço confirmado; catálogo pendente |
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

Enquanto o livro real não estiver no catálogo, `landing.books.prices_validated`
continua `false` e o site mostra «Preço a confirmar». O preço de 5 000 Kz já está
confirmado; o que falta é o registo do livro e da capa.

## 7. Mensagem para enviar à Laura

> Olá Laura! Já registámos o banco, o titular, o preço de 5 000 Kz, o prazo de
> 24 horas e as redes sociais. Também preparámos as minutas dos termos e da
> privacidade para aprovares.
>
> 1. Podes rever os dois textos em anexo e dizer-nos se aprovas ou queres alterar
>    alguma coisa?
> 2. Quando tiveres NIF, endereço e email, envia-nos para completarmos a
>    identificação legal.
> 3. Confirmas que o acesso ao ebook é vitalício e que os comprovativos podem ser
>    guardados pelo prazo legal, sem um limite fixo?
> 4. Qual é o horário de atendimento e a localização que devemos mostrar?
> 5. O preço de 5 000 Kz inclui impostos? Vais ter cupões ou promoções?
> 6. Podes enviar a fotografia do hero, uma imagem para a amostra e o logótipo
>    horizontal com fundo transparente?
> 7. A frase do logótipo é «BEAUTY THAT REVELS YOU» ou «REVEALS YOU»?

## 8. Registo de validação

| Data | Responsável | O que foi validado | Evidência |
| --- | --- | --- | --- |
| 2026-12-11 | NDias17 | Contacto, Express, IBAN (formato), preço base e logótipos recebidos | `docs/m8/laura/` |
| 2026-12-11 | NDias17 | Banco Millennium Atlântico, titular Laureana Cabongo, prazo de 24h, preço único de 5 000 Kz, Instagram, TikTok e capa | `docs/m8/laura/` |
| 2026-12-11 | NDias17 | Minutas de termos e privacidade redigidas para aprovação | `docs/m8/laura/termos-e-condicoes.md`, `docs/m8/laura/privacidade.md` |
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
- [ ] Livro real e capa publicados no catálogo.
- [ ] `SiteContent` actualizado.
- [ ] Aviso provisório removido.
- [ ] Revisão de acessibilidade e SEO registada.
- [ ] Validação da Laura registada com data.

## 10. Próximos passos recomendados

1. Enviar as minutas dos textos legais à Laura e recolher a aprovação.
2. Aplicar no `.env` do ambiente de teste os dados de pagamento já confirmados e
   testar o checkout com uma compra de teste.
3. Carregar a capa e o livro real no painel; só depois ligar
   `landing.books.prices_validated`.
4. Confirmar no painel do `SiteContent` os links de Instagram, TikTok e WhatsApp,
   já definidos como valores por omissão.
5. Publicar termos e privacidade finais e rever acessibilidade/SEO.
6. Remover o aviso provisório, registar a data e fechar a #153.
