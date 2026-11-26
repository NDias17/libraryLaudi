# Configuração do GitHub

Este guia reúne os passos que exigem permissões de **administrador** do repositório ou o âmbito `project` do GitHub. O token actual (`Marcilio11-du`) tem permissão de escrita, mas não de administração, nem acesso a Projects.

A execução destes passos é acompanhada na issue #8.

Estado à data do M0:

- `main` existe e é o ramo por defeito.
- `dev` foi criado a partir de `main`.
- `prod` ainda não existe: será criado ao renomear `main` para `prod`.
- Marcos M0–M8, etiquetas `tipo:*`/`area:*` e issues do M0 já foram criados.

## 1. Renomear `main` para `prod` e tornar `prod` o ramo por defeito

Executar com uma conta administradora (`NDias17`):

```bash
gh api --method POST repos/NDias17/libraryLaudi/branches/main/rename \
  -f new_name=prod

gh api --method PATCH repos/NDias17/libraryLaudi \
  -f default_branch=prod
```

Alternativa pela interface: **Settings → Branches → Rename branch**, renomear `main` para `prod`, e depois **Settings → General → Default branch**.

O ramo `dev` já existe. Se for necessário recriá-lo:

```bash
git fetch origin
git branch -f dev origin/prod
git push -u origin dev
```

## 2. Estratégia de merge

- PRs de trabalho → `dev`: **squash**.
- `dev` → `prod`: **merge commit**.
- Apagar o ramo depois do merge.

Configuração sugerida:

```bash
gh api --method PATCH repos/NDias17/libraryLaudi \
  -F allow_squash_merge=true \
  -F allow_merge_commit=true \
  -F allow_rebase_merge=false \
  -F delete_branch_on_merge=true
```

## 3. Protecção de `dev` e `prod`

Os nomes das verificações têm de coincidir exactamente com os nomes dos jobs do CI:

- `PHP · qualidade e testes`
- `Frontend · lint e build`
- `PR · título convencional`
- `PR · ramo de destino`

Aplicar a `dev`:

```bash
gh api --method PUT repos/NDias17/libraryLaudi/branches/dev/protection \
  --input - <<'JSON'
{
  "required_status_checks": {
    "strict": true,
    "contexts": [
      "PHP · qualidade e testes",
      "Frontend · lint e build",
      "PR · título convencional",
      "PR · ramo de destino"
    ]
  },
  "enforce_admins": true,
  "required_pull_request_reviews": {
    "required_approving_review_count": 1,
    "dismiss_stale_reviews": true,
    "require_code_owner_reviews": true
  },
  "restrictions": null,
  "required_conversation_resolution": true,
  "allow_force_pushes": false,
  "allow_deletions": false
}
JSON
```

Aplicar a `prod`:

```bash
gh api --method PUT repos/NDias17/libraryLaudi/branches/prod/protection \
  --input - <<'JSON'
{
  "required_status_checks": {
    "strict": true,
    "contexts": [
      "PHP · qualidade e testes",
      "Frontend · lint e build",
      "PR · título convencional",
      "PR · ramo de destino"
    ]
  },
  "enforce_admins": true,
  "required_pull_request_reviews": {
    "required_approving_review_count": 1,
    "dismiss_stale_reviews": true,
    "require_code_owner_reviews": true
  },
  "restrictions": null,
  "required_conversation_resolution": true,
  "allow_force_pushes": false,
  "allow_deletions": false
}
JSON
```

Nota sobre revisão: o `CODEOWNERS` aponta para `@Marcilio11-du`. Um PR aberto por essa conta não pode ser aprovado por ela própria no GitHub. Para os PRs do Marcilio, o Neil (`@NDias17`) tem de aprovar, ou a regra de revisão da secção 10 do plano tem de ser fechada de outra forma.

Nota sobre correcções urgentes: o plano (secção 6.3) prevê `fix/*` a partir de `prod` com PR para `prod`, mas a verificação de CI implementada aceita apenas `dev` → `prod`, conforme a instrução do M0. Enquanto a regra não for revista, um PR `fix/*` para `prod` falha no controlo `PR · ramo de destino`.

## 4. Project board

O token actual não tem o âmbito `project`. Para criar o quadro:

```bash
gh auth refresh -s project
gh project create --owner NDias17 --title "Laudi Maison · v1"
gh project link <numero-do-projecto> --owner NDias17 --repo NDias17/libraryLaudi
```

## 5. Verificação

```bash
gh api repos/NDias17/libraryLaudi --jq '.default_branch'
gh api repos/NDias17/libraryLaudi/branches/dev/protection
gh api repos/NDias17/libraryLaudi/branches/prod/protection
gh api repos/NDias17/libraryLaudi/rulesets
```

## 6. Limpeza do bootstrap

Depois de `prod` existir e de `dev` estar estável:

```bash
git push origin --delete du
git branch -D du
```

O placeholder `new/index.html` foi removido no PR do M0.
