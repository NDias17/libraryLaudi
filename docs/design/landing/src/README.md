# Fonte visual da landing — M7

Este diretório guarda as composições da landing definidas em [`../../landing.md`](../../landing.md).

- `mobile.html` — landing mobile.
- `desktop.html` — landing desktop.
- `images/` — imagens AI geradas no Stitch, usadas como placeholders até a Laura fornecer as definitivas.
- `screens.html` — galeria local com as duas versões.

## Stitch

- Projeto: «Laudi Maison Product Design» (`2045192411684559382`).
- Design system: «Haute Editorial Beauty» (`assets/c874ec95abc9442093a92d9602e2a1d2`).
- Ecrãs gerados para esta issue: «Landing Page Pública» mobile e desktop.

O HTML exportado do Stitch foi normalizado para os quatro tokens oficiais da Laudi Maison: marfim `#F9F5E9`, areia `#EFDFC6`, cacau `#513B2D` e escuro `#2A1C13`. Os tokens Material 3 extra do Stitch não entram na implementação.

As imagens são placeholders gerados. Não são fotografias reais, capas finais, logótipo ou tipografia aprovada pela Laura.

## Regenerar os PNGs

Requer Chrome. A partir da raiz do repositório:

```bash
chrome --headless=new --hide-scrollbars \
  --force-device-scale-factor=2 --window-size=390,7100 \
  --screenshot=docs/design/landing/01-landing-mobile.png \
  "file:///…/docs/design/landing/src/mobile.html"

chrome --headless=new --hide-scrollbars \
  --force-device-scale-factor=2 --window-size=1280,4870 \
  --screenshot=docs/design/landing/02-landing-desktop.png \
  "file:///…/docs/design/landing/src/desktop.html"
```

## Mapa das imagens

| Ficheiro | Uso no desenho | Estado |
| --- | --- | --- |
| `image-01.jpg` a `image-08.jpg` | Hero, capas e mockup do leitor | Placeholder AI; substituir por Laura |
| `01-landing-mobile.png` | Ecrã mobile completo | Referência de layout, não final |
| `02-landing-desktop.png` | Ecrã desktop completo | Referência de layout, não final |

## Notas

- Os ecrãs mostram o estado sem inputs da Laura: preço numérico oculto, «Contacto em preparação» e sem links sociais. O estado com dados reais está descrito em `landing.md`.
- O mockup do leitor mostra apenas funcionalidades reais: página a página, contínua e zoom.
- O HTML usa Tailwind via CDN e Google Fonts apenas para visualização do desenho.
- A implementação deve usar os componentes React, o CSS e os tokens do projeto; não copiar o HTML para produção.
- Textos e imagens marcados como «A CONFIRMAR» não podem ser publicados como finais.
