# M5 — evidência do registo de páginas

`01-endpoint-real.json` é um traço real do endpoint
`POST /leitor/{ebook:slug}/paginas/{number}/lida`, capturado a partir do
ambiente de testes com `leitor@laudi.test`.

O que o ficheiro mostra, por ordem:

1. Primeira leitura de `demo-m2`, página 1: `pages_today=1`.
2. Repetição da mesma página no mesmo dia: continua `pages_today=1` (deduplicação).
3. Pedido imediato à página 2: continua `pages_today=1` (intervalo mínimo).
4. Passados 6 segundos, a página 2 conta: `pages_today=2`.
5. Mais três páginas distintas, somando `demo-m2` e `demo-sem-capa`: a quinta
   página activa `today_counts=true` e `current_streak=1`.
6. O bloco `database` lista os cinco `page_reads` reais e o `streak` criado.

O `demo-m2` tem três páginas; as outras duas vieram do `demo-sem-capa`, porque
o alvo diário por omissão é cinco páginas distintas, independentemente do
Ebook. A compra temporária usada para abrir as páginas pagas foi removida
depois da captura.

O ambiente estava em `http://192.168.18.3:8001`, com as migrações da M5
aplicadas e as dez medalhas semeadas.
