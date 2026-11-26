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

Quando uma issue é fechada como **concluída**, o workflow `dependency-ready.yml` verifica as issues que ela bloqueia.

Se todas as dependências de uma issue estiverem concluídas, o workflow:

1. deixa um comentário a mencionar o proprietário e o autor da issue;
2. adiciona o label `estado:pronta`;
3. remove o label `estado:bloqueada`.

O comentário e as menções geram notificação no GitHub. O envio de email depende das preferências de notificação de cada pessoa.

## Limitações

- Se a dependência for fechada como “não planeada”, o aviso não é enviado.
- O workflow só corre depois de estar no ramo `dev`.
- As relações têm de ser declaradas; uma dependência escrita apenas no texto da issue não é detectada.
