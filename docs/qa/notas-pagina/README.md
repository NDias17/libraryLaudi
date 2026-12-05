# Evidências das notas de página — #79

Validação visual feita em 2026-12-05, no ambiente local da M4.

## Cenário

- Leitor de teste com uma compra aprovada do Ebook `validacao-m2` (3 páginas).
- Notas de página em dois livros (`validacao-m2` e `spike-reader`) para confirmar o agrupamento, os filtros e as quatro cores.
- Uma nota criada pela própria UI do leitor, com cor cacau e texto, para confirmar o fluxo completo de criação.
- Browser: Chrome 158 headless via CDP; mobile 390×844 DPR 2 e desktop 1440×1000.
- Os dados são fictícios e pertencem a uma conta QA local; não há dados reais.

## Capturas

| Ficheiro | Evidência |
| --- | --- |
| `01-lista-notas-mobile.png` | «As minhas notas» com notas agrupadas por livro, filtros por livro e cor e cartões com página, data e cor. |
| `02-lista-filtro-livro-mobile.png` | Lista filtrada pelo livro `validacao-m2`. |
| `03-lista-filtro-cor-mobile.png` | Lista filtrada por livro e pela cor areia, com o chip activo. |
| `04-lista-filtro-vazio-mobile.png` | Estado «Sem notas para estes filtros» com acção para limpar. |
| `05-nota-na-pagina-mobile.png` | Indicador «Nota» no canto da página com nota guardada. |
| `06-painel-notas-leitor-mobile.png` | Painel de notas do livro no leitor. |
| `07-editor-nota-pagina-mobile.png` | Editor de nota de página, com cor cacau seleccionada e texto preenchido. |
| `08-painel-nota-guardada-mobile.png` | Nota criada pela UI já listada no painel do leitor. |
| `09-lista-editar-nota-mobile.png` | Edição da nota a partir da lista. |
| `10-lista-apagar-nota-mobile.png` | Confirmação de remoção da nota a partir da lista. |
| `11-lista-notas-desktop.png` | A mesma lista em desktop. |
| `12-lista-vazia-mobile.png` | Estado inicial de um leitor sem notas. |

## Como reproduzir

```bash
php artisan serve --host=127.0.0.1 --port=8001
npm run build
```

As capturas foram tiradas com uma conta QA local, uma compra aprovada no Ebook `validacao-m2` e notas criadas pela UI/endpoint. O guião de captura usa Chrome headless via CDP e não faz parte do produto.

## Testes automatizados

```text
php artisan test tests/Feature/Notes
13 testes, 13 passaram, 160 asserções

php artisan test tests/Feature/Notes tests/Feature/ReadingDataModelTest.php tests/Feature/ReadingDataPolicyTest.php tests/Feature/Reader
48 testes, 48 passaram, 356 asserções

vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G
npm run typecheck
npm run lint
npm run format:check
npm run build
```

Todos verdes. No Windows local, a suite completa exige `intl` e `GD`; o CI usa Ubuntu, MySQL e as extensões necessárias.

## Notas

- As capturas são da aplicação real, com sessão de leitor e acesso ao Ebook, não são mockups.
- A nota criada no ecrã 07 foi guardada pela UI e aparece no ecrã 08.
- O leitor de teste não vê as notas de outro leitor; a lista parte sempre da relação do utilizador autenticado.
- Não foram usados dados reais, comprovativos reais ou credenciais de produção.
