# Fonte das imagens — M4

`screens.html` contém os catorze ecrãs da especificação [`../../notas-mobile.md`](../../notas-mobile.md). Cada ecrã é apresentado individualmente com `?screen=N` (1 a 14) e exportado a 2× para `../N-*.png`.

## Regenerar

Requer Chrome. A partir da raiz do repositório:

```bash
chrome --headless=new --hide-scrollbars \
  --force-device-scale-factor=2 --window-size=390,844 \
  --virtual-time-budget=4000 \
  --screenshot=docs/design/notas-mobile/01-modo-notas.png \
  "file:///…/docs/design/notas-mobile/src/screens.html?screen=1"
```

Repetir com `screen=2` a `screen=14` e o nome de ficheiro correspondente.

## Mapa

| `screen` | Ficheiro                         | Ecrã                            |
| -------- | -------------------------------- | ------------------------------- |
| 1        | `01-modo-notas.png`              | Leitor em modo Notas            |
| 2        | `02-selecao-barra.png`           | Selecção e barra flutuante      |
| 3        | `03-editor-selecao.png`          | Editor de nota de selecção      |
| 4        | `04-nota-pagina.png`             | Editor de nota de página        |
| 5        | `05-nota-guardada.png`           | Nota guardada e marcador        |
| 6        | `06-lista-notas.png`             | Lista «As minhas notas»         |
| 7        | `07-minha-biblioteca.png`        | A minha biblioteca              |
| 8        | `08-progresso-leitor.png`        | Progresso e conclusão no leitor |
| 9        | `09-favoritos.png`               | Favoritos                       |
| 10       | `10-estado-notas-vazias.png`     | Notas vazias                    |
| 11       | `11-estado-filtro-vazio.png`     | Filtro sem resultados           |
| 12       | `12-estado-erro-notas.png`       | Erro ao carregar notas          |
| 13       | `13-estado-favoritos-vazios.png` | Favoritos vazios                |
| 14       | `14-estado-carregamento.png`     | Carregamento de notas           |

As cores e os componentes estão fixados em `screens.html`; o projecto Stitch serve apenas de apoio à exploração e não é a fonte dos valores finais.
