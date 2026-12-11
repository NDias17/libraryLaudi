# Conteúdo final da Laura — recolha e validação (M8 / #153)

> Issue: [#153](https://github.com/NDias17/libraryLaudi/issues/153) · Marco: M8 · Início: 2026-12-11
> Fonte: mensagem e ficheiros enviados pela Laura por WhatsApp em 2026-12-11, guardados em `docs/m8/laura/`.
> Estado: **recolha parcial**. A issue continua bloqueada; nada foi publicado como definitivo.

## 1. Objectivo

Registar o que a Laura já confirmou, separar o que está pronto do que ainda falta e
evitar que contactos, preços, textos legais ou imagens provisórias cheguem a produção.

## 2. Dados recebidos

| Campo | Valor recebido | Normalização proposta | Estado |
| --- | --- | --- | --- |
| Contacto | `924619310` | `+244 924 619 310` | Número válido (9 dígitos, formato angolano). Confirmar se é WhatsApp. |
| Multicaixa Express | `924619310` | `+244 924 619 310` | Confirmar se é o número vinculado à conta Express. |
| IBAN | `0055…0157` (21 dígitos) | `AO06 0055 •••• •••• •••• 1015 7` | **Formato válido** (25 caracteres, mod 97 = 1). O valor completo fica apenas no `.env`/gestor de segredos. Confirmar titular e banco. O código `0055` corresponde ao BAI, a confirmar. |
| Preço | `5000Kzs` | `5 000 Kz` | Confirmar se é o preço de todos os livros, se inclui impostos e se há promoções/cupões. |
| Logótipo | `logo1.jpeg` / `logo2.jpeg` | Ver secção 3 | JPEG 1600×1600. Pedir original vetorial e versão horizontal. |

O IBAN foi validado apenas no formato: o dígito de controlo está correcto, mas o
titular, o banco e a conta ainda têm de ser confirmados pela Laura antes de aparecer
no checkout.

### Valores de pagamento (fora do `SiteContent`)

Os dados de pagamento vivem em `config/purchases.php` e nas variáveis `PURCHASE_*`.
O `.env` local já foi actualizado com o telefone, o número Express e o IBAN
(não versionado). O banco, o titular da conta e o horário continuam por confirmar;
até lá, esses campos ficam vazios e não são mostrados no checkout.

Valores a aplicar quando confirmados (o IBAN completo não é versionado; fica apenas
no `.env` ou no gestor de segredos):

```dotenv
PURCHASE_PAYMENT_PHONE="+244 924 619 310"
PURCHASE_PAYMENT_IBAN="<IBAN completo confirmado>"
PURCHASE_PAYMENT_BANK_NAME="BAI"          # confirmar
PURCHASE_PAYMENT_ACCOUNT_NAME=""          # falta o titular
PURCHASE_SUPPORT_WHATSAPP="+244924619310"
PURCHASE_SUPPORT_HOURS=""                 # falta o horário
```

## 3. Logótipo

| Ficheiro | Conteúdo | Uso proposto |
| --- | --- | --- |
| `docs/m8/laura/logo-monograma.jpeg` | Monograma LM, fundo `#F9F5E9` | Favicon, avatar, marca de água. |
| `docs/m8/laura/logo-assinatura.jpeg` | Monograma + «Laudi Maison» + «BEAUTY THAT REVELS YOU» | Assinatura completa, Open Graph, materiais de marca. |

Pontos a confirmar com a Laura:

- Qual das versões é a oficial.
- A assinatura é «BEAUTY THAT **REVELS** YOU» ou «BEAUTY THAT **REVEALS** YOU»?
  A palavra actual pode ser intencional, mas parece um erro de grafia.
- Enviar o original em SVG/PDF/PNG com transparência e uma versão horizontal para o
  cabeçalho. O JPEG do WhatsApp tem compressão e fundo sólido.
- Confirmar a área de respiro e se o monograma pode ser usado sozinho.

O cabeçalho actual usa o wordmark textual. Substituir pelo logótipo só depois de
haver uma versão horizontal legível a 32–40 px de altura.

## 4. O que já está pronto

- Contacto telefónico e número Express normalizados.
- IBAN com prefixo `AO06` e dígito de controlo validado.
- Preço base de 5 000 Kz identificado.
- Duas versões do logótipo recebidas e guardadas como evidência.
- `.env` local actualizado com telefone, Express e IBAN (sem versionar).
- WhatsApp preenchido no `SiteContent` local para pré-visualização.
- Estrutura de `SiteContent` e do checkout já preparada para receber estes dados.

## 5. O que falta

### 5.1 Textos legais

As páginas `/termos` e `/privacidade` já lêem o texto do `SiteContent`
(`legal.terms.*` e `legal.privacy.*`). Falta o conteúdo aprovado pela Laura:

- Termos e condições finais (ou minuta aprovada pela Laura).
- Política de privacidade final.
- Identificação legal: denominação social, NIF, sede/endereço e email de contacto.
- Encarregado de protecção de dados, se aplicável.
- Lei aplicável e foro.
- Regras de reembolso, cancelamento e acesso (tempo de acesso, dispositivos, cópias).
- Tratamento de dados pessoais: que dados são recolhidos, finalidade, base legal,
  conservação, partilha com subcontratantes (alojamento, email, backups) e direitos
  das titulares.
- Política de cookies/analytics, se existir.
- Idade mínima para comprar.
- Retenção de comprovativos de pagamento: **quanto tempo** e com que fundamento.
  Este dado também é necessário para a issue #152 (backups).

**Não escrever estes textos no código sem revisão jurídica e aprovação da Laura.**

### 5.2 Copy final

- Hero: sobretítulo, título e texto.
- «Como funciona»: passos finais.
- Livros em destaque: introdução e mensagem de estado vazio.
- Amostra do leitor: texto final.
- FAQ: respostas para as quatro perguntas já existentes (ou novas perguntas).
- Concierge: texto de apoio, horário e localização.
- CTA final e descrição do footer.
- Metatítulos e metadescrições de SEO.
- Texto alternativo das imagens.

### 5.3 Contactos, preços e redes

- Confirmar que `924619310` é WhatsApp e qual o horário de atendimento.
- Confirmar localização (Luanda? endereço?).
- Lista final de preços por livro (ou confirmação de preço único de 5 000 Kz).
- Confirmar se o preço inclui impostos e se há cupões/promoções.
- Instagram (URL) e email de contacto.
- Confirmar o titular e o banco do IBAN.

### 5.4 Imagens

- Fotografia/ilustração aprovada para o hero.
- Imagem da amostra do leitor.
- Imagem Open Graph.
- Capas reais dos livros (issue #154).
- Direitos de utilização e créditos, se aplicável.

### 5.5 Revisão final

- Acessibilidade: contraste, foco, textos alternativos, hierarquia de cabeçalhos,
  leitura em telemóvel.
- SEO: títulos, descrições, canonical, Open Graph, `robots`, `sitemap.xml`.
- Substituir o aviso de conteúdo provisório só depois de tudo validado.
- Registar a validação com data, responsável e ligação à evidência.

## 6. Chaves de `SiteContent` a actualizar

| Chave | Valor proposto | Estado |
| --- | --- | --- |
| `legal.terms.title` | `Termos e condições` | Campo pronto; texto pendente |
| `legal.terms.body` | Termos aprovados pela Laura | Pendente |
| `legal.privacy.title` | `Privacidade` | Campo pronto; texto pendente |
| `legal.privacy.body` | Privacidade aprovada pela Laura | Pendente |
| `site.logo_path` | Upload do logótipo aprovado | Pendente de original/aprovação |
| `site.logo_alt` | `Laudi Maison` | Pronto |
| `site.og_image_path` | Logótipo completo ou imagem aprovada | Pendente |
| `landing.hero.title` | Copy final da Laura | Pendente |
| `landing.hero.body` | Copy final da Laura | Pendente |
| `landing.hero.image_path` | Fotografia aprovada | Pendente |
| `landing.hero.image_alt` | Descrição da fotografia | Pendente |
| `landing.how.steps` | Passos finais | Pendente |
| `landing.books.prices_validated` | `true` só com a lista de preços confirmada | Pendente |
| `landing.sample.body` | Copy final | Pendente |
| `landing.sample.image_path` | Imagem aprovada | Pendente |
| `landing.faq.items` | Respostas finais | Pendente |
| `landing.contact.whatsapp_number` | `+244 924 619 310` | Quase pronto; confirmar WhatsApp |
| `landing.contact.hours` | Horário real | Pendente |
| `landing.contact.location` | Localização real | Pendente |
| `landing.contact.body` | Copy final | Pendente |
| `landing.footer.description` | Copy final | Pendente |
| `landing.footer.instagram_url` | URL do Instagram | Pendente |
| `landing.footer.whatsapp_url` | `https://wa.me/244924619310` | Quase pronto; confirmar WhatsApp |
| `site.default_meta_title` | Título SEO final | Pendente |
| `site.default_meta_description` | Descrição SEO final | Pendente |
| `site.catalog_meta_description` | Descrição SEO do catálogo | Pendente |

Enquanto os preços não estiverem confirmados, `landing.books.prices_validated`
continua `false` e o site mostra «Preço a confirmar».

## 7. Mensagem para enviar à Laura

> Olá Laura! Obrigada pelos dados. Já registámos o contacto, o número Express, o
> IBAN e o preço de 5 000 Kz. Para fecharmos o site, faltam-nos estes pontos:
>
> 1. O número 924 619 310 é também o WhatsApp de atendimento? Qual é o horário?
> 2. Confirma o IBAN que enviou (o que termina em 1015 7)? Confirma o banco e o
>    titular da conta.
> 3. O preço de 5 000 Kz é igual para todos os livros? Inclui impostos? Há promoções?
> 4. Qual das duas versões do logótipo é a oficial? Pode enviar o original em SVG/PDF
>    e uma versão horizontal? A frase é «BEAUTY THAT REVELS YOU» ou «REVEALS YOU»?
> 5. Pode enviar ou aprovar os textos finais de termos e condições e privacidade?
>    Precisamos também do nome legal, NIF, endereço e email de contacto.
> 6. Durante quanto tempo devemos guardar os comprovativos de pagamento?
> 7. Pode confirmar as respostas da FAQ, o texto do hero e a descrição do footer?
> 8. Tem fotografia para o hero e para a amostra do leitor? E o Instagram oficial?

## 8. Registo de validação

| Data | Responsável | O que foi validado | Evidência |
| --- | --- | --- | --- |
| 2026-12-11 | NDias17 | Contacto, Express, IBAN (formato), preço base e logótipos recebidos | `docs/m8/laura/` |
| — | — | Textos legais | Pendente |
| — | — | Copy final e preços por livro | Pendente |
| — | — | Imagens e redes sociais | Pendente |
| — | — | Revisão de acessibilidade e SEO | Pendente |

## 9. Critérios de aceitação da #153

- [ ] Nenhum texto, contacto ou preço inventado.
- [ ] Termos e privacidade finais, aprovados pela Laura.
- [ ] Preços e contactos confirmados.
- [ ] Logótipo e imagens finais com direitos.
- [ ] `SiteContent` actualizado.
- [ ] Aviso provisório removido.
- [ ] Revisão de acessibilidade e SEO registada.
- [ ] Validação da Laura registada com data.

## 10. Próximos passos recomendados

1. Enviar a mensagem da secção 7 à Laura e recolher as respostas em falta.
2. Aplicar os dados de pagamento no `.env` do ambiente de teste (sem versionar) e
   testar o checkout com uma compra de teste.
3. Carregar o logótipo aprovado no painel e preencher `site.logo_path`.
4. Confirmar a lista de preços e só então ligar `landing.books.prices_validated`.
5. Publicar termos e privacidade finais e rever acessibilidade/SEO.
6. Remover o aviso provisório, registar a data e fechar a #153.

