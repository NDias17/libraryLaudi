# Como contribuir

Este documento segue a secção 6.3 do [`PLANO.md`](PLANO.md). Em caso de dúvida, o plano manda.

## Ramos

- `prod`: sempre implementável. Só recebe PRs de `dev` (merge commit).
- `dev`: integração. Recebe PRs de ramos de trabalho (merge squash).
- Ramos de trabalho: `tipo/N-descricao`, por exemplo `feat/12-zoom-no-leitor`. São curtos e apagados depois do merge.
- Correcções urgentes: `fix/*` a partir de `prod`, PR para `prod` e reintegração em `dev`. O CI aceita `dev` e `fix/*` como origem de um PR para `prod`.

Tipos aceites nos ramos: `feat`, `fix`, `docs`, `test`, `refactor`, `chore`, `ci`.

Nunca fazer push directo para `dev` ou `prod`. A única excepção é o bootstrap inicial de um repositório vazio, já realizado.

## Commits

Formato convencional: `tipo(âmbito): descrição`.

```text
feat(leitor): adicionar zoom por pinça
fix(compras): libertar cupão quando a compra é rejeitada
ci: verificar o ramo de destino
docs: actualizar o guia de arranque
```

Tipos: `feat`, `fix`, `docs`, `test`, `refactor`, `chore`, `ci`.

Âmbitos habituais: `leitor`, `compras`, `painel`, `notas`, `streak`, `cupoes`, `landing`, `auth`, `infra`.

## Issues

- As dependências entre issues usam a relação nativa **blocked by** do GitHub. Ver [`docs/issue-dependencies.md`](docs/issue-dependencies.md).
- As issues usam também labels `estado:*` para mostrar bloqueio, disponibilidade, trabalho em curso, revisão e conclusão.

- Cada tarefa é uma issue, com critérios de aceitação verificáveis.
- Usa os templates de funcionalidade, defeito, tarefa técnica ou spike.
- Associa a issue ao marco correspondente (M0 a M8).
- Etiquetas mínimas: uma `tipo:*` e, quando aplicável, uma `area:*`.

## Pull requests

- Um PR por issue, para `dev`, com `Closes #N` na descrição.
- PR pequeno e focado. Não misturar refactorização não relacionada.
- Preencher o template: o quê, porquê, como testar e capturas em ecrã de telemóvel quando houver interface.
- O título do PR tem de estar em formato convencional; o CI bloqueia títulos inválidos.
- Merge só depois de revisão aprovada e CI verde. O agente não faz merges.

### Revisão

- Os revisores configurados no `CODEOWNERS` são `@Marcilio11-du` e `@NDias17` (proprietário do projecto).
- O agente faz uma revisão técnica de todos os PRs (do Marcilio e do Neil) antes da aprovação humana.
- Um PR do próprio `@Marcilio11-du` não pode ser aprovado por si mesmo no GitHub. Enquanto a secção 10 do plano não fechar a regra de revisão cruzada, o Neil (`@NDias17`) aprova esses PRs.
- O CI tem de estar verde antes do merge.

## Qualidade

Os gates de CI, cobertura e Definition of Done estão em [`docs/quality.md`](docs/quality.md).

## Testes

- Testes obrigatórios para as áreas de risco da secção 8 do plano: acesso ao conteúdo, compras, notas, streak/medalhas, cupões, processamento de PDF e comprovativos.
- Os testes gerados por IA são revistos com mais rigor do que o código; ver [`docs/quality.md`](docs/quality.md).
- Neste momento, os testes cobrem a autenticação e o ambiente base. Os papéis, o seeder do administrador e os testes de acesso ao painel entram na issue #4.
- Comandos locais:

```bash
composer validate --strict
composer audit
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G --no-progress
php artisan test
npm run lint
npm run format:check
npm run typecheck
npm run build
npm audit --audit-level=high
```

## Segurança e privacidade

- Nunca versionar `.env`, chaves, credenciais, dados reais ou comprovativos.
- Usar `.env.example` para documentar variáveis.
- Não colocar dados pessoais em logs, relatórios ou exports.
- Notas de leitores são privadas: nenhum ecrã ou endpoint do painel as pode expor.
- Ficheiros de Ebooks e comprovativos ficam em armazenamento privado.

## Plano

O `PLANO.md` é um documento vivo. Se uma decisão mudar, actualiza-o no mesmo PR que introduz a mudança.

## GitHub

Os passos que exigem permissões de administrador (renomear `main` para `prod`, ramo por defeito, protecções e Project board) estão em [`docs/github-setup.md`](docs/github-setup.md). A execução é acompanhada na issue #8.
