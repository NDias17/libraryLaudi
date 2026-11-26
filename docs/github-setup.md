# Configuração do GitHub

Este guia reúne os passos que exigem permissões de **administrador** do repositório ou o âmbito `project` do GitHub. O token actual (`Marcilio11-du`) tem permissão de escrita, mas não de administração, nem acesso a Projects.

A execução destes passos é acompanhada na issue #8.

Estado à data do M0:

- `main` existe e é o ramo por defeito.
- `dev` é o ramo de integração e já tem os PRs #9, #10, #12, #13, #15 e #16 merged.
- `prod` ainda não existe: será criado ao renomear `main` para `prod`.
- Marcos M0–M8, etiquetas `tipo:*`, `area:*` e `estado:*`, e issues do M0 já foram criados.
- A automação de issues está em `.github/workflows/issue-automation.yml`.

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
- `Segurança · segredos`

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
      "PR · ramo de destino",
      "Segurança · segredos"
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
      "PR · ramo de destino",
      "Segurança · segredos"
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

Nota sobre revisão: o `CODEOWNERS` aponta para `@Marcilio11-du` e `@NDias17`. Um PR aberto por uma dessas contas não pode ser aprovado por ela própria. O Neil (`@NDias17`) aprova os PRs do Marcilio; o Marcilio pode aprovar os PRs do Neil.

Correcções urgentes: um PR de um ramo `fix/*` a partir de `prod` pode entrar em `prod`. Depois do merge, a correcção tem de ser reintegrada em `dev`.

## 4. Project board

O token actual não tem o âmbito `project`. Para criar o quadro:

```bash
gh auth refresh -s project,read:project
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

## 7. Dependências e fecho automático

As dependências entre issues e os avisos automáticos estão descritos em [`issue-dependencies.md`](issue-dependencies.md).

## 7.1 Fecho automático de issues

O GitHub só fecha issues automaticamente quando o PR é merged no **ramo por defeito**. Como `dev` não é o ramo por defeito, o workflow `.github/workflows/issue-automation.yml` faz o fecho e o aviso de dependências.

O workflow corre:

- quando um PR é merged em `dev` — fecha as issues com `Closes #N` e avisa as dependentes;
- quando uma issue é fechada como concluída — apenas se o workflow estiver no ramo por defeito;
- manualmente:

  ```bash
  gh workflow run issue-automation.yml --ref dev -f issue_number=3
  ```

Se o workflow não correr no próprio PR que o introduz, fecha a issue desse PR manualmente. A partir do PR seguinte, o fecho é automático.
