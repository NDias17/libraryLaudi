# Qualidade e Definition of Done

## Princípio

Rigor onde o risco é real. Um controlo que atrasa sem proteger nada deve ser removido. O CI é uma rede de segurança; não substitui revisão humana, testes bem desenhados nem validação em telemóvel real.

## Gates bloqueantes em cada PR

- **Lockfiles:** `composer validate --strict` e `npm ci`.
- **Formatação:** Pint, ESLint e Prettier.
- **Tipos:** Larastan/PHPStan nível 6 e `tsc --noEmit`.
- **Testes:** PHPUnit com MySQL 8 e cobertura global mínima de 70%.
- **Dependências:** `composer audit` e `npm audit --audit-level=high`.
- **Segredos:** Gitleaks.
- **PR:** título convencional e ramo de destino correcto.

## Verificação local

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

## Cobertura

- O gate global actual é **70%**.
- A meta para os módulos críticos é **85%**: acesso ao conteúdo, compras, notas, streak/medalhas e cupões.
- A meta de 85% passa a ser medida e bloqueante quando esses módulos existirem. Até lá, a revisão e os testes de risco prevalecem.

## Fora do CI nesta fase

- **CodeQL para PHP:** não suportado.
- **Semgrep, SonarQube, Trivy, Checkov/tfsec:** adiados. Não há imagem pública nem infraestrutura como código; o risco actual é coberto por PHPStan, auditorias, Gitleaks e revisão.
- **E2E/Playwright:** entra quando existir front e fluxos críticos.
- **Duplicação e complexidade:** primeiro como aviso, depois como bloqueio quando houver baseline.

## Definition of Ready

Uma issue só está pronta para começar quando:

- tem contexto, âmbito e critérios de aceitação verificáveis;
- as dependências estão fechadas;
- tem responsável, marco e labels;
- a interface está definida, quando aplicável;
- as decisões em aberto estão identificadas.

## Definition of Done

Uma issue só está concluída quando:

- o código e os testes estão feitos;
- os testes de risco cobrem o comportamento novo;
- Pint, PHPStan, ESLint, Prettier, TypeScript, build, testes e auditorias passam;
- a cobertura não desce abaixo do gate;
- a revisão foi aprovada e o CI está verde;
- a documentação foi actualizada, incluindo `PLANO.md` se uma decisão mudou;
- não há segredos, dados reais ou dependências não verificadas;
- as migrações são reversíveis;
- há capturas reais da UI em `docs/qa/<área>/` e embutidas no PR, com mobile e desktop quando aplicável; não são mockups.

## Código e testes gerados por IA

Os testes escritos pela IA para o código da IA podem validar o mesmo erro. Por isso:

- os testes são revistos com mais rigor do que o código;
- cada teste tem de provar um comportamento, não apenas executar linhas;
- casos de erro, permissões e limites são obrigatórios;
- a revisão humana confirma que o teste falharia se a implementação estivesse errada.

## Dependências novas

Antes de adicionar um pacote:

- confirmar que o nome existe e é legítimo;
- verificar manutenção, downloads e repositório;
- confirmar que não é um typo de um pacote popular (slopsquatting);
- rever o diff do lockfile;
- preferir o que já existe na stack.

## Dependências entre issues

As dependências, labels `estado:*` e avisos automáticos estão em [`issue-dependencies.md`](issue-dependencies.md).
