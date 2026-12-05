# Evidências da selecção e nota no leitor — #78/#95

Validação visual feita em 2026-12-05, no ambiente local da M4.

## Actualização #95

A experiência foi simplificada depois da validação: o modo Notas dedicado foi removido. O texto é seleccionável na leitura normal e o editor passou a ser flutuante com foco automático na textarea: cartão centrado sem overlay em mobile e painel lateral sem overlay em desktop. A página e os controlos do leitor ficam visíveis. As capturas 01–07 são a referência histórica do modo anterior; as capturas 08–09 mostram a nova experiência.

## Cenário

- Leitor de teste autenticado no Ebook `spike-laudi-maison`, página 1 (degustação).
- Modo Notas activado pela barra inferior; selecção feita sobre o título da página.
- Nota criada pela própria UI, com cor cacau e texto, guardada e recarregada.
- Outro leitor abriu o mesmo Ebook em Modo Notas e não recebeu o marcador privado.
- Browser: Chrome 158 headless via CDP; mobile 390×844 DPR 2.
- Os dados são fictícios e pertencem a uma conta QA local; não há dados reais.

## Correcção encontrada durante a validação

A classe `reader-notes-mode` não estava separada da classe anterior no root do leitor (`overflow-hiddenreader-notes-mode`). Sem essa separação, a camada de texto continuava com `pointer-events: none` e a selecção não funcionava. A correcção adiciona o espaço entre as classes em `resources/js/Pages/Reader/Show.tsx`; as capturas 02–07 foram tiradas depois da correcção.

## Capturas

| Ficheiro | Evidência |
| --- | --- |
| `01-modo-notas-mobile.png` | Leitor em Modo Notas com a instrução «Toque e arraste para seleccionar um trecho». |
| `02-selecao-barra-mobile.png` | Trecho seleccionado com realce visível (cor cacau como pré-visualização) e barra flutuante com as quatro cores, «Escrever nota», marcador e cancelar. |
| `03-editor-nota-selecao-mobile.png` | Editor de nota de selecção com trecho citado, cor cacau e texto preenchido. |
| `04-nota-guardada-mobile.png` | Nota guardada: realce no trecho e marcador no fim da selecção. |
| `05-editar-nota-mobile.png` | Abertura do marcador para editar a nota, com acção de apagar. |
| `06-nota-recarregada-mobile.png` | Depois de recarregar a página, o realce e o marcador continuam na posição correcta. |
| `07-outro-leitor-sem-notas-mobile.png` | Outro leitor no mesmo Ebook em Modo Notas, sem marcadores privados. |
| `08-selecao-direta-mobile.png` | Selecção directa, sem botão «Anotar»; barra flutuante visível. |
| `09-editor-flutuante-mobile.png` | Editor flutuante em mobile, centrado, sem overlay, com `textarea` focada. |
| `08-selecao-direta-desktop.png` | Selecção directa em desktop. |
| `09-editor-flutuante-desktop.png` | Editor lateral em desktop, sem overlay e com a página visível. |

## Como reproduzir

```bash
php artisan serve --host=127.0.0.1 --port=8001
npm run build
```

As capturas foram tiradas com uma conta QA local. A nota do ecrã 04 foi criada pela UI, com `selected_text` e posição normalizada; o ecrã 06 confirma a reposição depois de `Page.reload`.

Nas capturas 08–09, o browser confirmou `document.activeElement.id === "note-body"` ao abrir o editor; o teclado virtual não é visível em Chrome headless, pelo que a abertura do teclado em telemóvel físico fica para a confirmação da #82.

## Testes automatizados

```text
php artisan test tests/Feature/Reader
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G
npm run typecheck
npm run lint
npm run format:check
npm run build
```

Todos verdes, incluindo o `build` depois da correcção da classe `reader-notes-mode`.

## Notas

- As capturas são da aplicação real, com sessão de leitor, não são mockups.
- A selecção foi feita com o rato no Chrome headless sobre a camada de texto real da página.
- A captura 02 usa a cor cacau como pré-visualização para o realce da selecção ficar visível sobre o fundo da página.
- Não foram usados dados reais, comprovativos reais ou credenciais de produção.
