# Evidências do progresso — #80

Validação visual feita em 2026-12-05, no ambiente local da M4.

## Cenário

- Leitor de teste com uma compra aprovada do Ebook `demo-m2` (3 páginas).
- Progresso guardado na página 2 e, depois, na página 3 para confirmar a conclusão.
- `demo-m2` favoritado para ver o progresso também no cartão da biblioteca.
- Browser: Chrome 158 via Playwright; mobile 390×844 DPR 2 e desktop 1440×1000.

## Capturas

| Ficheiro | Evidência |
| --- | --- |
| `01-leitor-progresso-mobile.png` | Leitor na página 2 de 3, barra de progresso e etiqueta `67% · 2/3`. |
| `02-livro-continuar-mobile.png` | Página do livro com progresso `67% · p. 2 de 3` e CTA «Continuar a ler». |
| `03-biblioteca-continuar-mobile.png` | «A minha biblioteca» com «Continuar a ler» e progresso no favorito. |
| `04-leitor-concluido-mobile.png` | Última página, `100% · 3/3` e folha «Parabéns, concluiu a leitura!». |
| `05-biblioteca-concluido-mobile.png` | Biblioteca com estado «Concluído» e CTA «Reler». |
| `06-livro-reler-mobile.png` | Página do livro com estado concluído e CTA «Reler». |
| `07-biblioteca-concluido-desktop.png` | A mesma biblioteca em desktop. |
| `08-livro-reler-desktop.png` | A mesma página de livro em desktop. |
| `09-leitor-reler-mobile.png` | «Reler» abre a página 1 e o progresso regressa a `33% · 1/3`. |
| `10-biblioteca-reler-mobile.png` | Biblioteca depois de «Reler»: `33% · p. 1 de 3` e «Continuar», sem estado «Concluído». |
| `11-livro-reler-progresso-mobile.png` | Página do livro depois de «Reler»: `33% · p. 1 de 3` e «Continuar a ler». |

As capturas 09–11 confirmam que iniciar uma releitura limpa `completed_at` e não deixa o livro com 100% concluído na página 1.

## Testes automatizados

```text
php artisan test
265 testes, 251 passaram, 14 skipped

vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G
npm run typecheck
npm run lint
npm run format:check
npm run build
```

Todos verdes.

## Notas

- As capturas foram tiradas contra a aplicação em execução, com sessão real de leitor e a compra aprovada.
- O progresso de teste foi criado pela própria UI/endpoint; a base local ficou com o livro concluído para demonstração.
- Não são usados dados reais; o Ebook e o pagamento são fictícios.
