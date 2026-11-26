# Changelog

## v0.1.0 — M0 · Fundação (a publicar após o merge do PR #18)

- Base Laravel 13 + Inertia/React 3 + Filament 5.
- Autenticação base e papéis `leitor`, `admin`, `developer`.
- Painel `/painel` restrito a `admin`/`developer`.
- Seeder do primeiro administrador sem credenciais no repositório.
- Ambiente local reproduzível com Docker Compose e instruções nativas.
- CI completo: Pint, PHPUnit em MySQL 8, ESLint/Prettier, build, título do PR e ramo de destino.
- Documentação de processo, templates, CODEOWNERS e governação do GitHub.
- Automação de fecho de issues e avisos de dependências, com labels `estado:*`.
