# Validação do M0

Este documento regista o que foi verificado no M0 e o que o CI não consegue provar sozinho.

## Verificações automáticas

O CI corre em cada PR para `dev` e em cada push para `dev`/`prod`:

- **PHP · qualidade e testes**: lockfile, Pint, PHPStan, PHPUnit em MySQL 8 com cobertura mínima de 70% e auditoria Composer.
- **Frontend · lint e build**: npm ci, ESLint, Prettier, `tsc --noEmit`, build e auditoria npm.
- **PR · título convencional**: o título do PR tem de seguir `tipo(âmbito): descrição`.
- **PR · ramo de destino**: `dev` e `fix/*` podem entrar em `prod`.
- **Segurança · segredos**: Gitleaks.
- **Automação de issues**: o workflow `issue-automation.yml` fecha as issues referenciadas com `Closes #N` no merge para `dev` e avisa as issues dependentes quando todas as dependências fecham.
- **Menções do aviso**: se a issue tiver assignees, menciona só os assignees; se não tiver, menciona o proprietário e o autor.

Verificações locais adicionais:

- `composer validate` e `composer audit`.
- `npm audit`.
- `php artisan test` em SQLite e em MySQL 8.
- `docker compose build app` e arranque de app + Vite + MySQL.

## O que o CI não consegue provar

O CI não substitui estes controlos:

- **Protecções de ramos e ramo por defeito**: dependem de permissões de administrador do GitHub. A execução está na issue #8.
- **Project board**: depende do âmbito `project` do token.
- **Aprovação humana**: o CI não aprova PRs nem revê decisões de produto.
- **Docker em execução**: o build da imagem e o arranque foram testados localmente, mas o CI não sobe a stack Docker completa.
- **Interface em telemóvel real**: a partir do M1, as capturas e os testes em telemóvel passam a ser obrigatórios.
- **Segredos e dados reais**: o CI não consegue garantir que ninguém colou um segredo novo num ficheiro. A lista de verificação do PR e a revisão humana continuam necessárias.
- **Fecho nativo de issues**: o GitHub só fecha no ramo por defeito. O fecho em `dev` é feito pelo `issue-automation.yml`, que corre no merge do PR; o evento `issues` fica como reforço quando o workflow estiver no ramo por defeito.
- **Comportamento de produção**: SMTP, HTTPS, armazenamento privado e cópias de segurança só se validam no M8.

## Estado dos PRs do M0

Já merged em `dev`: #9, #10, #12, #13, #15, #16 and #17. Este documento entra pelo PR #18.

## Antes de fechar o M0

- [x] PRs de código e documentação do M0 abertos e revistos.
- [x] Issue #1 fechada (manual, porque o PR #9 foi o primeiro merge).
- [ ] PR #18 merged em `dev`.
- [ ] CI verde em `dev`.
- [ ] Protecções e ramo por defeito aplicados (issue #8).
- [ ] Tag `v0.1.0` criada com notas de lançamento.
- [ ] `du` removido.

## Notas de lançamento v0.1.0

- Laravel 13 + Inertia/React 3 + Filament 5.
- Autenticação base e papéis `leitor`, `admin`, `developer`.
- Painel `/painel` restrito a `admin`/`developer`.
- Seeder do primeiro administrador por variáveis de ambiente.
- Ambiente local com Docker Compose e instruções nativas.
- CI completo: Pint, PHPUnit em MySQL 8, ESLint/Prettier, build, título do PR e ramo de destino.
- Automação de fecho de issues, dependências, labels `estado:*` e avisos com menções.
