# Fonte das imagens — M5

`screens.html` contém os dez ecrãs da especificação [`../../streak-medalhas.md`](../../streak-medalhas.md). Cada ecrã é apresentado individualmente com `?screen=N` (1 a 10) e exportado para `../N-*.png`.

Os ecrãs 1–8 e 10 usam 390×844 a 2×; o painel (9) usa 1280×1100 a 1×.

## Regenerar

Requer Chrome. A partir da raiz do repositório:

```bash
chrome --headless=new --hide-scrollbars \
  --force-device-scale-factor=2 --window-size=390,844 \
  --virtual-time-budget=6000 \
  --screenshot=docs/design/streak-medalhas/01-biblioteca-streak-ativa.png \
  "file:///<caminho-do-repo>/docs/design/streak-medalhas/src/screens.html?screen=1"
```

Repetir com `screen=2` a `screen=10` e o nome de ficheiro correspondente. Para o painel, usar `--force-device-scale-factor=1 --window-size=1280,1100`.

## Mapa

| `screen` | Ficheiro                          | Ecrã                                              |
| -------- | --------------------------------- | ------------------------------------------------- |
| 1        | `01-biblioteca-streak-ativa.png`  | Biblioteca com sequência activa e folga disponível |
| 2        | `02-biblioteca-sem-streak.png`    | Biblioteca sem sequência                          |
| 3        | `03-biblioteca-folga-usada.png`   | Biblioteca com folga usada                        |
| 4        | `04-leitor-chip-streak.png`       | Leitor com chip e toast de página contada         |
| 5        | `05-celebracao-medalha.png`       | Celebração de medalha                             |
| 6        | `06-medalhas-estante.png`         | Estante de medalhas                               |
| 7        | `07-estado-erro.png`              | Erro ao carregar o ritmo                          |
| 8        | `08-estado-carregamento.png`      | Carregamento do ritmo                             |
| 9        | `09-painel-regras.png`            | Painel de regras de leitura                       |
| 10       | `10-dashboard-resumo.png`         | Dashboard com resumo do ritmo                     |

As cores e os componentes estão fixados em `screens.html`; o Stitch serve apenas de apoio à exploração e não é a fonte dos valores finais. As Google Fonts são usadas apenas para visualização; a implementação usa os tokens de [`../../streak-medalhas-tokens.md`](../../streak-medalhas-tokens.md).
