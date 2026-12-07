# M5 — evidência do registo de páginas

`01-endpoint-real.json` é um traço real de dois endpoints, capturado a partir
do ambiente de testes com `leitor@laudi.test`:

- `POST /leitor/{ebook:slug}/paginas/{number}/visivel` — o cliente avisa que a
  página ficou visível; devolve `204`.
- `POST /leitor/{ebook:slug}/paginas/{number}/lida` — o cliente regista a
  página depois de `seconds_per_page`; devolve o estado do ritmo.

O que o ficheiro mostra, por ordem:

1. Página 1 de `demo-m2` marcada visível, espera 6s e conta: `pages_today=1`.
2. Repetição da mesma página no mesmo dia: continua `pages_today=1`.
3. Depois de o intervalo global ter passado, a página 2 é lida **sem**
   marcador de visibilidade: continua `pages_today=1`.
4. A página 2 é marcada visível, espera 6s e conta: `pages_today=2`.
5. Mais três páginas distintas, somando `demo-m2` e `demo-sem-capa`: a quinta
   página activa `today_counts=true` e `current_streak=1`.
6. O bloco `database` lista os cinco `page_reads` reais e o `streak` criado.

O `demo-m2` tem três páginas; as outras duas vieram do `demo-sem-capa`, porque
o alvo diário por omissão é cinco páginas distintas, independentemente do
Ebook. A compra temporária usada para abrir as páginas pagas foi removida
depois da captura.

O ambiente estava em `http://192.168.18.3:8001`, com as migrações da M5
aplicadas e as dez medalhas semeadas.

## Painel e medalhas (#107)

- `02-painel-contagem-desktop.png` — regras de contagem, segundos e folga.
- `03-painel-sequencia-desktop.png` — limiares das medalhas de sequência.
- `04-painel-volume-desktop.png` — limiares das medalhas de volume.
- `05-painel-guardado-desktop.png` — confirmação de gravação.
- `06-painel-developer-leitura-desktop.png` — developer em modo de leitura, sem botão de guardar.
- `02-medalha-real.json` — pedido real que devolve `new_medals` com a primeira página e o primeiro livro; o pedido repetido devolve a lista vazia.

O painel foi capturado em `http://192.168.18.3:8001`, com as dez medalhas
semeadas e sessão `admin@laudi.test`. O developer foi capturado com
`developer@laudi.test`.
