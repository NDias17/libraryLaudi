# Laudi Maison — brief de design

## Product

Plataforma para comprar e ler Ebooks de maquilhagem, estética e cuidados de pele, em português e Kwanzas. Esta tarefa cobre a página de detalhe da compra e o leitor; não altera permissões, pagamento manual, acesso às páginas, privacidade das notas, progresso, streak ou medalhas.

## Audience and voice

Leitoras em telemóvel e desktop, com prioridade mobile-first e dispositivos Android modestos. Português europeu, tratamento por «tu», linguagem clara, acolhedora e editorial.

## Mood

Editorial imersiva: leitura calma e focada; compra clara, segura e acolhedora. A interface deve comunicar estados sem ruído visual.

## Brand

Design system source: `docs/design/design-system.md`, implementado em `resources/css/design-system.css`, `resources/css/app.css`, `resources/css/reader.css` e `resources/js/Components/ui/`.

Usar a paleta Framboesa/Ameixa/Pêssego/Rubor, Instrument Sans e Bricolage Grotesque, alvos tácteis de pelo menos 44 px, foco visível, contraste AA e respeito por `prefers-reduced-motion`. As decisões existentes do sistema prevalecem.

## References

- Amazon (referência indicada pela pessoa): considerar apenas padrões familiares de clareza de compra, indicação de estado e hierarquia da próxima acção. Não copiar a identidade visual, densidade, linguagem nem elementos comerciais que não existam no produto Laudi Maison.

## Constraints

- Fonte de verdade de produto: `docs/product/ui-ux-map.md`; regras de leitura e compra existentes não mudam.
- Preservar compra manual (Multicaixa Express/IBAN), comprovativo, cancelamento permitido e estados existentes.
- Preservar leitor página/contínuo, zoom, gestos, notas privadas, selecção, marcadores, progresso/streak e estados de degustação/acesso/fim de livro.
- Não inventar pagamento automático, download, offline, capítulos, opções de fonte ou funcionalidades/dados ausentes.
- Incluir estados e validação mobile/desktop; manter o sistema visual em código como fonte, sem introduzir tokens locais.

## Decisions log

- 2026-12-25 — Direcção editorial imersiva, conforme escolha da pessoa; manter leitura calma e compra clara.
- 2026-12-25 — Amazon serve apenas de referência para padrões familiares de compra e estado; sistema visual e regras de produto da Laudi prevalecem.
- 2026-12-25 — Estados de compra/leitor aprovados antes da implementação; manter todos os estados existentes e não inventar fluxos offline.
- 2026-12-25 — A página de compra destaca estado e próxima acção; cancelamento continua condicionado pelo servidor e pede confirmação.
- 2026-12-25 — O HUD mostra o título do Ebook e a paleta de notas passa a Rosa/Pêssego/Framboesa/Ameixa, mantendo os valores persistidos.

## Open questions

- O CTA «Ver o livro completo» no fim da degustação continua por validar no handoff; não foi acrescentado nem alterado o fluxo de acesso.
