# Landing e páginas públicas — evidência de QA

Capturas da implementação da #112, não dos desenhos de `docs/design/landing`.
Todas foram feitas a partir da aplicação local, com dados reais do catálogo.

| Ficheiro | Ecrã / estado |
| --- | --- |
| `01-landing-mobile.png` | Landing completa em mobile, 390 px |
| `02-landing-desktop.png` | Landing completa em desktop, 1280 px |
| `03-catalogo-mobile.png` | Catálogo em mobile |
| `04-catalogo-desktop.png` | Catálogo em desktop |
| `05-livro-mobile.png` | Página de livro em mobile, com barra de compra fixa |
| `06-livro-desktop.png` | Página de livro em desktop |
| `07-whatsapp-ausente.png` | Concierge sem número: «Contacto em preparação» |
| `08-legal-termos.png` | Página placeholder de Termos e condições |
| `09-precos-validados-catalogo.png` | Catálogo com `prices_validated = true` |
| `10-precos-validados-livro.png` | Página de livro com `prices_validated = true` |
| `11-precos-validados-landing.png` | Landing com preços validados e WhatsApp preenchido |
| `12-whatsapp-presente.png` | Concierge com botão «Falar no WhatsApp» |
| `13-sem-livros-landing.png` | Estado sem livros na landing |
| `14-sem-livros-catalogo.png` | Estado sem livros no catálogo |
| `15-ssr-sem-javascript.png` | HTML inicial da landing com JavaScript desativado |

## Como foram geradas

- Mobile: viewport de 390 px, com a página carregada num iframe sem scrollbar para garantir a largura correta no Chrome headless.
- Desktop: viewport de 1280 px.
- `prices_validated` foi alternado em `SiteContent` e reposto para `false` no fim.
- `landing.contact.whatsapp_number` foi preenchido e removido no fim.
- O estado sem livros foi obtido despublicando temporariamente todos os Ebooks e repondo o estado `publicado` no fim.
- `15-ssr-sem-javascript.png` foi capturado com `--disable-javascript`; o hero e o resto do conteúdo aparecem porque o HTML foi renderizado pelo processo SSR.

As capturas não substituem os testes automatizados; acompanham o PR como evidência visual e de estados.
