# Dependências entre issues

As dependências são relações nativas do GitHub: uma issue pode estar **blocked by** outra. O GitHub mostra a relação na página da issue e permite filtrar e acompanhar o trabalho.

## Como declarar

```bash
# A issue 2 depende da issue 3
gh issue edit 2 --repo NDias17/libraryLaudi --add-blocked-by 3

# Ver as dependências
gh issue view 2 --repo NDias17/libraryLaudi --json blockedBy
```

Também se pode fazer pela interface, na secção de dependências da issue.

## Labels de estado

- `estado:bloqueada` — tem pelo menos uma dependência aberta.
- `estado:pronta` — todas as dependências estão concluídas.
- `estado:em-curso` — o trabalho começou.
- `estado:em-revisao` — existe um PR aberto.
- `estado:concluida` — a issue foi concluída.

## Avisos automáticos

O workflow `issue-automation.yml` corre em três situações:

- quando um PR é merged em `dev`;
- quando uma issue é fechada como concluída (apenas quando o workflow está no ramo por defeito);
- manualmente, por `workflow_dispatch`, com o número da issue.

Se todas as dependências de uma issue estiverem concluídas, o workflow:

1. deixa um comentário com menções:
   - se a issue tiver assignees, menciona apenas os assignees;
   - se não tiver assignees, menciona o proprietário e o autor;
2. adiciona o label `estado:pronta`;
3. remove o label `estado:bloqueada`.

O comentário e as menções geram notificação no GitHub. O envio de email depende das preferências de notificação de cada pessoa.

## Limitações

- As palavras de fecho (`Closes`, `Fixes`, `Resolves`) só contam em texto normal. Dentro de código Markdown são ignoradas: blocos cercados com três crases ou três tis, blocos indentados com quatro espaços ou um tab, código inline com uma ou várias crases e comentários HTML.
- Se a dependência for fechada como “não planeada”, o aviso não é enviado.
- O evento `issues` só corre quando o workflow está no ramo por defeito. Enquanto `dev` não for o ramo por defeito, o fecho e o aviso são feitos pelo merge do PR.
- O workflow pode ser executado manualmente:

  ```bash
  gh workflow run issue-automation.yml --ref dev -f issue_number=3
  ```
- As relações têm de ser declaradas; uma dependência escrita apenas no texto da issue não é detectada.
- A limpeza do corpo do PR está em `.github/scripts/closing-issues.cjs` e tem testes próprios (`node --test .github/scripts/closing-issues.test.cjs`).
