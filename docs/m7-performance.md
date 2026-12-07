# Orçamento de desempenho da landing

> Issue #114. Medido em mobile, com Lighthouse e throttling por omissão.

## Limites

| Métrica | Limite |
| --- | --- |
| Performance | ≥ 90 |
| Acessibilidade | ≥ 95 |
| LCP | ≤ 2,5 s |
| CLS | ≤ 0,1 |
| TBT | ≤ 200 ms |

O orçamento aplica-se à landing `/` em mobile. As páginas de catálogo e livro devem ficar acima de 85 em performance; a acessibilidade mantém o limite de 95.

## Como medir

Com a aplicação a servir a landing e o bundle compilado:

```bash
npm run build
php artisan serve --host=0.0.0.0 --port=8000
npx --yes lighthouse http://127.0.0.1:8000/ \
  --only-categories=performance,accessibility \
  --chrome-flags="--headless" \
  --output=json \
  --output-path=storage/app/lighthouse-landing.json
```

O relatório fica em `storage/app/lighthouse-landing.json` e não é versionado.

## Decisões de desempenho

- Sem biblioteca de animação: apenas CSS, com animações de entrada por `view()` e fallback estático quando o browser não as suporta.
- `prefers-reduced-motion` remove todas as animações da landing.
- Imagem do hero com `fetchpriority="high"` e `decoding="async"`; imagens abaixo da dobra com `loading="lazy"`.
- Capas e mockups usam as dimensões do contentor para evitar saltos de layout.
- Sem vídeo de fundo, carrossel automático, fontes extra, polling ou JavaScript de terceiros.
- O bundle SSR é separado do bundle cliente; a landing não depende de JavaScript para o conteúdo crítico.

## Resultado local

A primeira medição foi feita contra o HTML SSR servido estaticamente, em mobile e com o throttling por omissão do Lighthouse:

| Métrica | Resultado |
| --- | --- |
| Performance | 63 |
| Acessibilidade | 96 |
| LCP | 6,1 s |
| CLS | 0 |
| TBT | 230 ms |

O TBT e o CLS cumprem o orçamento; o LCP e a pontuação de performance não cumprem o limite de 90. O ambiente de desenvolvimento corre sobre OneDrive/Windows, onde a primeira resposta é lenta e não representa produção; o custo identificado é o arranque do bundle cliente e o carregamento das fontes, não as imagens (o hero é CSS). A medição de aceitação deve ser repetida no staging da #115, com compressão e cache do servidor; o script e os limites ficam fixados aqui para essa validação.

