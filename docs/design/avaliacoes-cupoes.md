# Avaliações e cupões — especificação de design

> Issue: [#134](https://github.com/NDias17/libraryLaudi/issues/134) · Marco: M6  
> Estado: especificação para revisão; decisões provisórias identificadas  
> Regras de produto: [PLANO.md](../../PLANO.md), secções 2, 3.7, 3.8, 3.10, 3.11, 4 e 6  
> Referências: [A minha conta](minha-conta.md), [Landing](landing.md) e [Streak e medalhas](streak-medalhas.md)

## 1. Objectivo e âmbito

Definir a experiência de avaliações e cupões antes da implementação da M6: fluxos, ecrãs mobile/desktop, estados, permissões, privacidade e contratos de dados.

**Inclui:** avaliações nos cartões da landing/catálogo, página do Ebook, «A minha conta» e painel; formulário, elegibilidade, edição, remoção e moderação; emissão, carteira, aplicação e notificação de cupões; configuração de regras e leitura técnica pelo Developer.

**Fora do âmbito:** implementação, migrações, endpoints, emails finais, campanhas, gateway de pagamento, M8 e alterações ao leitor/notas.

Não são inventados nomes, imagens, preços, percentagens, contactos ou textos legais da Laura. Os conteúdos que dependem dela ficam identificados como tal.

## 2. Princípios

1. **Privacidade:** avaliações públicas mostram apenas o primeiro nome assumido; nunca email, progresso, compras, medalhas ou dados de conta.
2. **Uma avaliação por leitor/Ebook:** editar a existente, nunca duplicar.
3. **Média transparente:** apenas avaliações activas e visíveis entram na média e contagem.
4. **Servidor como autoridade:** elegibilidade, cupões, descontos, validade e preço final são sempre validados/calculados no servidor.
5. **Cupão individual:** associado a um leitor e a um Ebook, não transferível, uso único e sem acumulação.
6. **Mobile-first:** coluna única em ecrãs pequenos; desktop aproveita largura sem alterar regras.
7. **Identidade existente:** marfim #F9F5E9, areia #EFDFC6, cacau #513B2D e escuro #2A1C13. Não introduzir cores novas para estados.
8. **Acessibilidade:** informação não depende apenas de cor ou animação; respeitar movimento reduzido.

## 3. Decisões de produto

| Tema | Decisão proposta para v1 | Estado |
|---|---|---|
| Elegibilidade de avaliação | Compra aprovada **ou** pelo menos um PageRead aceite nesse Ebook. | [Assumido] |
| Degustação válida | Elegibilidade por `PageRead` aceite numa página dentro de `preview_pages`. O cliente da M5 tenta exigir 60% da página visível durante o tempo configurado (5 s por omissão), mas o servidor só valida o registo recebido, o intervalo temporal e as regras de deduplicação/throttle; não mede nem comprova a área realmente visível. Abrir a amostra, sem `PageRead` aceite, não basta. | [Assumido] — limitação técnica explícita |
| Progresso | Usar PageRead aceite, não apenas a existência de ReadingProgress, que pode ser criado ao abrir o leitor. | [Assumido] |
| Quantidade e estrelas | Uma avaliação por leitor/Ebook; estrelas inteiras obrigatórias de 1 a 5; comentário opcional. | [Decidido] |
| Selo | «Compra verificada» apenas com compra aprovada. Degustação não atribui o selo. | [Assumido] |
| Nome público | Derivar do campo `name` do perfil: remover espaços exteriores e apresentar apenas o primeiro segmento separado por espaço; se houver uma única palavra, apresentar essa palavra. Não inferir partículas nem expor o nome completo. Sem campo para escolher outro nome público na v1. | [Assumido] · Laura confirma |
| Comentário | Texto simples, sem HTML, links ou anexos; máximo 1 000 caracteres. | [Assumido] |
| Edição | Autor pode editar estrelas/comentário; a edição substitui a versão anterior. Sem histórico público. | [Assumido] |
| Remoção | Autor pode remover; sai da média e das listas. Pode voltar a avaliar se continuar elegível. Sem reversão pela interface. | [Assumido] |
| Moderação | Apenas Admin oculta/restaura. A ocultação exige um motivo que fica visível à autora; não existe nota interna nem histórico append-only na v1. | [Decidido] quanto ao papel e ao motivo na #136; [Assumido] quanto à visibilidade |
| Média | Excluir avaliações ocultas e removidas. | [Assumido] — proposta do PLANO.md |
| Apresentação | Média com uma casa decimal; mais recentes primeiro; sem ordenação por classificação. | [Assumido] |
| Emissão | Um cupão por leitor/Ebook, uma única vez, na primeira publicação efectiva do Ebook. A elegibilidade é avaliada nesse instante; republicações, activação posterior de regras e leitores que só se tornam elegíveis depois não geram emissões retroactivas. | [Assumido] |
| Elegibilidade de cupão | Medalha permanente de **sequência** igual ou superior à regra activa no instante da publicação e sem compra aprovada desse Ebook. Medalhas de volume não contam. | [Assumido] |
| Regra aplicável | Se várias regras forem elegíveis, usar a medalha mínima mais alta já alcançada. Um cupão por leitor/Ebook. | [Assumido] |
| Percentagem e dias | Sem defaults numéricos. Laura fornece/aprova a tabela medalha → percentagem → dias; regras ficam inactivas até então. | [Dependente da Laura] |
| Validade | Começa no instante da publicação; valid_until = published_at + N dias; apresentar no fuso Africa/Luanda. | [Assumido] |
| Acumulação/uso | Um cupão por compra; não combina com outro desconto; uso único e não transferível. | [Decidido] |
| Reserva | Reservado ao criar compra; consumido ao aprovar; libertado ao rejeitar/cancelar. | [Decidido] |
| Reserva e expiração | Reserva numa compra activa suspende a expiração para proteger o leitor de atrasos administrativos. Ao libertar, reavaliar validade. | [Assumido] |
| Rejeição e reenvio | Após rejeição, libertar. Ao reenviar comprovativo na mesma compra, tentar reservar de novo; se expirou ou foi reservado por outra compra, bloquear o preço antigo e exigir nova compra. | [Assumido] — concilia o PLANO.md com o reenvio previsto no fluxo de compras |
| Notificação | Email e notificação na área autenticada do leitor. | [Assumido] — PLANO.md já prevê email |
| Permissões de regras | Admin cria/edita/activa; Developer consulta apenas a configuração global, sem códigos, destinatários ou carteira individual. | [Assumido] |
| Alteração de regra | Só afecta emissões futuras; cupões existentes conservam percentagem e validade originais. | [Assumido] |

### 3.1 Confirmações necessárias da Laura

- Tabela de medalha mínima → percentagem → dias de validade.
- Confirmação da regra de nome público (primeiro segmento do campo `name`, sem escolha de nome alternativo na v1).
- Confirmação de que a validade começa no instante da primeira publicação.
- Nome público preferido.
- Aprovação do limite de comentário e da política de edição/remoção.
- Copy comercial final de email/notificação e eventuais condições.
- Confirmação de que a validade começa no instante da publicação.

Não preencher valores comerciais fictícios. Sem tabela aprovada, nenhuma regra pode ser activada nem cupão emitido.

## 4. Avaliações

### 4.1 Elegibilidade e fluxo

Elegível se existir uma compra aprovada para o Ebook ou pelo menos um `PageRead` aceite para esse leitor/Ebook. O servidor revalida a existência do registo ao criar e editar. Na degustação, os 60% de visibilidade são uma intenção/observação do cliente M5, não uma medição independente do servidor: o servidor valida apenas o sinal recebido, o tempo decorrido e as regras de deduplicação/throttle. Um `PageRead` aceite não prova, por si só, que 60% da página esteve visível. Visitantes têm de iniciar sessão e regressar ao livro. Quem ainda não tem compra aprovada nem `PageRead` aceite vê CTA para degustar ou comprar.

~~~mermaid
flowchart TD
 A[Abre a página do Ebook] --> B{Autenticado?}
 B -- Não --> C[Iniciar sessão e regressar]
 B -- Sim --> D{Compra aprovada?}
 D -- Sim --> F[Formulário]
 D -- Não --> E{PageRead aceite?}
 E -- Sim --> F
 E -- Não --> G[Explicar como ficar elegível]
 F --> H[Estrelas e comentário opcional]
 H --> I{Servidor valida}
 I -- Não --> J[Erros no formulário]
 I -- Sim --> K[Criar ou actualizar avaliação]
~~~

### 4.2 Formulário

- Título «Avaliar este Ebook».
- Estrelas obrigatórias de 1 a 5, num grupo de opções acessível por teclado; cada opção tem rótulo textual («3 estrelas»).
- Comentário opcional: «O que achaste deste Ebook?»; contador até 1 000 caracteres.
- Mostrar previamente o nome público: «Aparecerá como {primeiro_nome}.»
- Botões «Publicar avaliação» e «Guardar alterações».
- Texto simples; escapar na apresentação; não aceitar HTML, anexos ou links.
- Erros junto aos campos; preservar texto em falha de rede; impedir duplo envio.

### 4.3 Apresentação

**Cartões da landing/catálogo**
- Média, estrelas e contagem numa linha: «4,8 · 12 avaliações».
- Não mostrar comentários no cartão do catálogo.
- Sem avaliações: «Ainda sem avaliações», sem estrelas vazias ou média zero.

**Página pública do Ebook**
- Secção «Avaliações das leitoras», depois da descrição/benefícios e antes do rodapé.
- Média e contagem no topo; cartões em ordem cronológica descendente.
- Cada cartão mostra estrelas, primeiro nome, data, comentário (se existir) e selo «Compra verificada» quando aplicável.
- Paginação progressiva; [Assumido] 10 por página; sem filtros por estrela na v1.
- Avaliações sem comentário contam para a média e aparecem sem bloco de texto vazio.

**Landing**
- [Assumido] Secção de testemunhos só aparece se houver comentários visíveis.
- [Assumido] Mostrar até três comentários recentes, sem reescrita editorial; a #137 exige avaliações visíveis e proíbe testemunhos fictícios, mas não fixa este limite.
- Sem comentários elegíveis: omitir a secção; nunca criar testemunhos fictícios.

**Dados estruturados (SEO)**
- [Decisão proposta para a #137] O JSON-LD `Book` inclui `aggregateRating` e `review` apenas quando existirem avaliações públicas visíveis.
- A média e a contagem consideram apenas avaliações activas e visíveis; `review` contém apenas conteúdo efectivamente publicado. Avaliações ocultas/removidas nunca entram nos dados estruturados.
- Sem avaliações visíveis, omitir `aggregateRating` e `review` em vez de emitir média zero, contagem fictícia ou conteúdo de exemplo.

### 4.4 Edição, remoção e moderação

**Autor**
- «A minha conta» → «As minhas avaliações».
- Pode editar estrelas/comentário e remover a própria avaliação.
- Confirmação: «Remover a tua avaliação? Deixará de aparecer e de contar para a classificação.»
- Remoção é definitiva (*hard delete*): liberta a unicidade (leitor, Ebook), elimina o comentário e retira imediatamente a avaliação das listas e agregados. Se continuar elegível, a leitora pode criar uma nova avaliação; não há histórico nem recuperação da avaliação removida.
- Edição substitui estrelas/comentário. Se a avaliação estiver oculta pelo Admin, continua oculta após a edição; só o Admin a pode restaurar.

**Admin**
- Pode ocultar e restaurar; não pode alterar estrelas/comentário em nome da leitora.
- Ocultação exige um motivo em texto simples, guardado em `hidden_reason` e mostrado à autora na sua conta. O campo é, por definição, visível à autora; não deve ser usado para notas internas. Se for necessária uma nota privada, isso exige um campo e um fluxo separados, fora da v1.
- Ao ocultar, retirar imediatamente das páginas públicas, da média e dos dados estruturados.
- Ao restaurar, repor conteúdo e agregação se a autora não tiver removido a avaliação.
- A v1 não cria histórico append-only nem regista `hidden_by`; a auditoria detalhada fica fora do âmbito actual.

### 4.5 Ecrãs mobile e desktop

| Ecrã | Mobile (≤ 640 px) | Desktop (> 640 px) |
|---|---|---|
| A1 — Cartão de catálogo | Classificação numa linha abaixo do título; manter cartão vertical. | Junto ao título/metadados; alinhada entre cartões. |
| A2 — Página do Ebook | Média no topo e lista numa coluna; formulário compacto junto da secção. | Coluna de leitura com média, lista e formulário; não alargar demasiado o texto. |
| A3 — As minhas avaliações | Cartões empilhados com capa pequena, estado, estrelas, comentário e acções. | Lista larga ou grelha de duas colunas; acções sempre visíveis, nunca só em hover. |
| A4 — Moderação | Cartões e filtros expansíveis; detalhe em página/painel; ocultar abre confirmação com motivo. | Tabela com Ebook, nome público, estrelas, data e estado; filtros por Ebook/estado/período; histórico no detalhe. |

Botões de editar/remover/restaurar têm alvos mínimos de 44 px. O estado oculto apresenta «Oculta pelo painel» e o motivo, sem parecer um erro.

### 4.6 Estados de avaliação

| Estado | Comportamento |
|---|---|
| Carregamento | Skeleton e anúncio acessível «A carregar avaliações». |
| Vazio | «Ainda não há avaliações para este Ebook.» Sem média zero. |
| Sem comentário | Mostrar estrelas, nome e data; omitir texto. |
| Não autenticado | CTA para iniciar sessão e regressar ao Ebook. |
| Não elegível | «Lê uma amostra ou compra este Ebook para poderes avaliar.» |
| Formulário inválido | Erros junto aos campos e foco no primeiro erro. |
| A enviar | Botão desactivado, feedback textual e sem duplo envio. |
| Erro de rede/servidor | «Não foi possível guardar a avaliação. Tenta novamente.» Preservar preenchimento. |
| Já avaliado | Abrir edição, nunca um segundo formulário. |
| Oculto | Não aparece publicamente; autor vê motivo e estado na conta. |
| Removido | Sai das listas e agregados; autor pode criar outra se continuar elegível. |
| Erro ao carregar | Mensagem localizada e «Tentar novamente», sem bloquear o resto da página. |

## 5. Cupões

### 5.1 Emissão e elegibilidade

Na primeira publicação efectiva de um Ebook:
1. Registar um instante imutável de primeira publicação (`first_published_at`, ou mecanismo equivalente); não reutilizar um `published_at` que possa ser actualizado em republicações.
2. Ler as medalhas permanentes do leitor nesse instante.
3. Considerar apenas medalhas do tipo sequência.
4. Encontrar a regra activa elegível com o mínimo mais alto.
5. Excluir quem já tem compra aprovada desse Ebook.
6. Emitir um cupão único por leitor/Ebook.
7. Tornar o processo idempotente: repetir o evento não duplica cupões.

A elegibilidade é uma fotografia do momento da primeira publicação. Republicar, corrigir metadados ou voltar a processar o Ebook não altera `first_published_at`, não volta a emitir cupões e não reinicia a validade. Leitores que ganhem uma medalha ou deixem de ter uma compra elegível depois desse instante não recebem cupão retroactivo.

Não há emissão retroactiva para Ebooks já publicados antes da activação da M6, nem quando uma regra é activada depois da primeira publicação. Se não houver regra activa elegível no instante da primeira publicação, a emissão não fica pendente para uma activação futura. A sequência actual não substitui a medalha permanente.

### 5.2 Regras de desconto

O painel apresenta uma regra por medalha mínima de sequência. Opções existentes na M5: 5, 10, 20, 30, 60 e 100 dias.

Campos: medalha mínima, percentagem, validade em dias e activa/inactiva.

- Percentagens e dias não têm valores por omissão nesta especificação.
- Até confirmação da Laura, regras incompletas ficam inactivas e mostram «Valores por confirmar pela Laura».
- A percentagem tem de ser um inteiro entre 1 e 100, inclusive. Os dias de validade têm de ser inteiros positivos; os valores comerciais concretos dependem da Laura.
- O desconto em Kz é arredondado ao inteiro mais próximo, com metades arredondadas para cima (`ROUND_HALF_UP`). `desconto = min(preço_original, round(preço_original × percentagem / 100))`; `preço_final = max(0, preço_original − desconto)`. O preço final nunca pode ser negativo.
- Medalha mínima tem de ser do tipo sequência.
- Não permitir regras activas duplicadas para a mesma medalha.
- Desactivar/editar uma regra não altera cupões já emitidos.

### 5.3 Carteira

Entrada: «A minha conta» → «Os meus cupões», também acessível pela notificação.

Cada cartão mostra Ebook/capa, percentagem real, código, «Copiar código», validade no fuso Africa/Luanda e estado: «Disponível», «Reservado», «Usado» ou «Expirado». CTA «Ver Ebook»/«Usar cupão» só quando disponível.

Ordenação: disponíveis por expiração mais próxima; depois reservados; usados/expirados numa secção «Histórico». Só o dono vê os seus cupões. Não há pesquisa pública nem partilha.

### 5.4 Aplicação à compra

- Na página do Ebook, avisar se existe cupão disponível para aquele livro.
- Ao criar a compra, o servidor valida dono, Ebook, validade, estado, ausência de compra aprovada e não acumulação.
- Mostrar preço original, desconto e preço final recebidos do servidor.
- O leitor pode retirar o cupão antes de criar a compra.
- Ao criar, reservar cupão e gravar preço original/desconto/preço final na Purchase.
- Não alterar cupão nem preço de uma compra já criada.
- Conhecer o código não permite usar cupão de outra conta.

~~~mermaid
stateDiagram-v2
 [*] --> disponível
 disponível --> reservado: compra criada
 reservado --> usado: compra aprovada
 reservado --> disponível: rejeitada/cancelada e ainda válido
 reservado --> expirado: rejeitada/cancelada após validade
 disponível --> expirado: validade terminou
~~~

Ao rejeitar uma compra, libertar o cupão. Se o leitor reenviar comprovativo na mesma compra, tentar reservá-lo novamente de forma atómica. Se já expirou ou foi reservado por outra compra, bloquear o preço antigo e exigir nova compra.

### 5.5 Validade e concorrência

- A validade começa na primeira publicação efectiva, não na republicação nem na abertura do email.
- Servidor calcula `valid_from`/`valid_until` a partir de `first_published_at`; cliente só formata a data em Africa/Luanda.
- Disponível expira quando now >= valid_until.
- Reservado mantém-se reservado enquanto a compra estiver activa, mesmo depois de `valid_until`; ao libertar, passa a disponível se ainda válido, caso contrário expirado.
- A reserva termina quando a compra associada é aprovada, rejeitada ou cancelada, incluindo cancelamento por expiração da compra. Não existe TTL independente do cupão: a reserva tem de acompanhar o ciclo de vida da `Purchase`.
- O fluxo de compras tem de garantir que `aguarda_comprovativo` não fica activo indefinidamente: a duração/prazo de expiração da compra deve ser definido no domínio de compras e produzir a transição para `cancelada`. Até existir essa expiração automática, a emissão/aplicação de cupões com reserva não deve ser considerada completa; não inventar aqui um prazo comercial.
- Reserva, libertação e consumo são transaccionais e impedem dupla utilização.
- Se o leitor comprar o Ebook por outra via, o cupão deixa de ser aplicável; mostrar «Já tens este Ebook» no histórico.

### 5.6 Notificações

[Assumido] Email e notificação na área autenticada, apenas para o leitor elegível.

Copy provisória:
- Assunto: «Tens um novo cupão Laudi Maison».
- Título: «Um benefício para a tua próxima leitura».
- Corpo: «Foi emitido um cupão para {ebook}. Podes utilizá-lo até {data}. Consulta os detalhes na tua carteira.»
- CTA: «Ver os meus cupões».

Percentagem/data vêm do cupão real. Sem regra activa, não emitir nem notificar. Não enviar emails de cupões individuais a Admin/Developer.

### 5.7 Painel

**Admin:** gerir regras; tabela de medalha mínima, percentagem, dias, estado e última actualização; criar/editar/activar/desactivar. Aviso de que alterações só afectam novas emissões. Estado inicial: «Ainda não existem regras activas. Os valores dependem da confirmação da Laura.» Sem dados pessoais nesta área.

**Developer:** consulta só de leitura à configuração global (medalha, percentagem, dias, estado). Sem botões de escrita e sem acesso a códigos, destinatários, carteiras, emails ou compras individuais.

### 5.8 Ecrãs mobile e desktop

| Ecrã | Mobile | Desktop |
|---|---|---|
| C1 — Carteira | Cartões empilhados; capa pequena, Ebook, percentagem, código e validade; botões largos. | Grelha de duas colunas; separadores «Disponíveis» e «Histórico»; acções alinhadas. |
| C2 — Compra | Aviso junto ao preço/CTA; resumo do desconto no fluxo de confirmação. | Resumo ao lado do formulário; preço original, desconto e final sempre visíveis. |
| C3 — Regras | Cartões de regra; edição em página/painel, sem tabela horizontal. | Tabela de regras e formulário lateral/página dedicada. Admin edita; Developer consulta. |

### 5.9 Estados de cupões

| Estado | Comportamento |
|---|---|
| Carteira vazia | «Ainda não tens cupões. Continua a ler para desbloquear benefícios em novos lançamentos.» Sem códigos de exemplo. |
| Carregamento/erro | Skeleton; em erro, «Não foi possível carregar os teus cupões.» e tentar novamente. |
| Disponível | Mostrar Ebook, percentagem real, código, validade e CTA. |
| Reservado | «Este cupão está associado a uma compra em curso.» Sem reutilização; link para a compra do próprio leitor. |
| Usado | «Este cupão já foi utilizado.» Referência/data só para o dono. |
| Expirado | «Este cupão terminou a validade.» Sem CTA. |
| Não aplicável | «Já tens este Ebook.» Manter no histórico; não aplicar. |
| Regra não configurada | Não emitir; painel explica que aguarda confirmação da Laura. |
| Aplicação recusada | Mensagem específica: expirado, reservado/usado, Ebook diferente ou compra já aprovada. |
| Falha de notificação | Cupão e carteira continuam válidos; registar falha e permitir reprocessar sem duplicar emissão. |

## 6. Contratos de dados

Contratos conceptuais, não migrações nem nomes obrigatórios de colunas. A implementação deve preservar os invariantes e compatibilidade com modelos existentes.

### 6.1 Review

| Campo | Regra |
|---|---|
| id | Identificador |
| user_id | Dono; nunca expor publicamente |
| ebook_id | Ebook avaliado |
| rating | Inteiro obrigatório 1–5 |
| comment | Texto simples opcional, máximo 1 000 caracteres |
| hidden_at | Nulo quando visível; data/hora quando oculto |
| hidden_reason | Motivo obrigatório da ocultação; visível à autora na conta. Exige acrescentar este campo à migração descrita na #135 antes da implementação. |
| created_at / updated_at | Datas |

Invariantes: unicidade (user_id, ebook_id); comentário vazio após trim passa a null; só dono edita/remove; só Admin modera; ocultas não entram em agregados nem respostas públicas; removidas saem das listas e agregados.

### 6.2 Moderação na v1

A #136 exige motivo ao ocultar; por isso, `hidden_reason` pertence à avaliação e é sempre visível à autora. Não existe `hidden_by`, tabela de eventos append-only nem nota interna na v1. A migração/modelo da #135 deve ser alinhada para incluir `hidden_reason`; esta alteração não deve ser implementada silenciosamente fora do escopo acordado.

### 6.3 Agregado público

~~~json
{
  "average": 4.8,
  "count": 12,
  "items": [
    {
      "rating": 5,
      "comment": "Comentário publicado pela leitora.",
      "display_name": "{primeiro_nome}",
      "verified_purchase": true,
      "created_at": "2026-12-01T10:00:00+01:00"
    }
  ]
}
~~~

average considera apenas avaliações activas/visíveis e é arredondada a uma casa decimal. count inclui avaliações sem comentário. Se count = 0, average = null. items não inclui email, user_id, progresso, medalhas, cupões ou informação de compra; display_name contém apenas o primeiro nome assumido.

### 6.4 CouponRule

Campos: id, minimum_medal_id (medalha de sequência), percentage (inteiro confirmado pela Laura), valid_days (inteiro confirmado pela Laura), active (false até aprovação), created_at, updated_at. Regra activa exige campos preenchidos/validados. Alterações não reescrevem cupões existentes.

### 6.5 Coupon

Campos: id, coupon_rule_id, user_id, ebook_id, code (único, aleatório e não previsível), percentage (snapshot), valid_from, valid_until, status persistido (reserved/used; available/expired derivados), purchase_id (no máximo uma compra), reserved_at, used_at, created_at, updated_at.

Invariantes: unicidade (user_id, ebook_id) e code; um cupão pertence a uma pessoa/Ebook; uma compra usa zero ou um cupão; uma reserva/consumo é atómica; Purchase guarda preço original, desconto em Kz e preço final; servidor valida tudo e nunca confia em valores do browser.

### 6.6 Estados derivados

| Estado | Condição |
|---|---|
| available | Não reservado/usado e dentro da validade |
| reserved | Associado a compra activa; validade suspensa enquanto reservado |
| used | Compra associada aprovada |
| expired | Não reservado/usado e now >= valid_until |
| Não aplicável | Dono já tem o Ebook; estado de apresentação, não novo estado persistido |

## 7. Permissões e privacidade

| Acção/dado | Leitor | Admin | Developer |
|---|---|---|---|
| Ver avaliações públicas/média | Sim | Sim | Sim, apenas público |
| Criar/editar/remover própria avaliação | Sim, se elegível | Não no contexto administrativo | Não |
| Ver avaliações ocultas próprias/motivo | Sim | Sim | Não |
| Ocultar/restaurar e ver auditoria | Não | Sim | Não |
| Ver carteira/códigos próprios | Sim | Não | Não |
| Aplicar próprio cupão | Sim | Não | Não |
| Criar/editar/activar regras | Não | Sim | Não |
| Consultar regras globais | Não | Sim | Sim, só leitura |
| Ver carteira e códigos | Só os próprios | Não |
| Rever compra com cupão | Não | Sim: preço original, percentagem aplicada, desconto em Kz, preço final e indicador de cupão aplicado; nunca o código nem a carteira | Não |
| Ver destinatários/códigos/compras individuais | Só os próprios | Apenas os dados da compra que já administra | Não |

Regras adicionais:
- Admin não ganha acesso às notas; Developer continua sem comprovativos, emails de compras ou dados individuais.
- Nenhuma resposta pública inclui email, identificador, progresso, medalhas ou cupão.
- Carteira privada e não indexável; códigos nunca aparecem em páginas públicas, logs ou notificações a terceiros.
- Comentários são texto não confiável, nunca HTML.

## 8. Acessibilidade e responsividade

- Grupo de estrelas operável por teclado, com fieldset/legend ou equivalente e rótulo para cada valor.
- Média/contagem anunciadas como texto, não só ícones.
- Estados identificados por rótulo e texto, não apenas cor.
- Alvos de toque ≥ 44 × 44 px; foco visível cacau e ordem de tabulação lógica.
- Confirmações mantêm foco, permitem Escape antes de submeter e devolvem foco ao controlo de origem.
- Erros ligados por aria-describedby; carregamento/sucesso com role=status; erro crítico com role=alert.
- Contador não anuncia cada tecla; datas e Kz formatados em português.
- prefers-reduced-motion remove transições decorativas sem retirar feedback/informação.

## 9. Copy provisória

| Contexto | Texto |
|---|---|
| Sem avaliações | «Ainda não há avaliações para este Ebook.» |
| CTA | «Avaliar este Ebook» |
| Formulário | «O que achaste deste Ebook?» |
| Nome | «Aparecerá como {primeiro_nome}.» |
| Selo | «Compra verificada» |
| Oculta | «Esta avaliação está temporariamente oculta.» |
| Carteira vazia | «Ainda não tens cupões. Continua a ler para desbloquear benefícios em novos lançamentos.» |
| Disponível | «Tens um cupão disponível para este Ebook.» |
| Reservado | «Este cupão está associado a uma compra em curso.» |
| Usado | «Este cupão já foi utilizado.» |
| Expirado | «Este cupão terminou a validade.» |
| Valores em falta | «Os benefícios serão apresentados quando as condições forem confirmadas.» |

Copy funcional e provisória. A Laura valida tom comercial, termos e condições. Não prometer percentagens, datas, contactos, pagamentos ou políticas legais não fornecidos.

## 10. Critérios de aceitação e passagem à implementação

- [x] Fluxos de avaliação e cupões descritos.
- [x] Ecrãs mobile/desktop definidos para cartões, Ebook, conta, carteira, compra e painel.
- [x] Estados de carregamento, vazio, erro, inelegibilidade, ocultação, reserva, uso e expiração descritos.
- [x] Decisões fechadas ou marcadas [Assumido]/[Dependente da Laura].
- [x] Contratos de dados e estados descritos sem migrações.
- [x] Permissões de Admin/Developer delimitadas.
- [x] Nenhum preço, percentagem, contacto, nome completo ou texto legal da Laura inventado.
- [ ] Laura confirma a secção 3.1 antes de activar regras e publicar copy comercial final.

### Sequência sugerida para implementação

1. Modelo, elegibilidade, agregados e formulário de avaliações.
2. Moderação no painel.
3. Regras/cupões, emissão idempotente e estados.
4. Carteira, aplicação à compra e transições transaccionais.
5. Notificações por email e área autenticada.
6. Testes de permissões, privacidade, concorrência, expiração e acessibilidade.

A implementação mantém o escopo M6: sem gateway de pagamento, partilha pública de medalhas ou alterações ao leitor/notas.
