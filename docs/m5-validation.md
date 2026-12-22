# Validação da M5 — sequência, folga, medalhas e celebração

> Issue: [#109](https://github.com/NDias17/libraryLaudi/issues/109) · Marco: M5 · Data: 2026-12-08
> Base de código: `dev` em `e405b49` (depois de #125, #126 e #127).

## 1. Objectivo

Validar a M5 ponta a ponta: dias lidos, sequência, folga semanal, medalhas e
celebração no leitor móvel, regras configuradas no painel e isolamento entre
leitoras. Toda a evidência foi gerada pela aplicação real — rotas, serviços e
base de dados reais —, com um cenário determinístico criado por
`scripts/qa/streak-seed.php`.

## 2. Ambiente

| Item | Valor |
| --- | --- |
| Servidor | `http://192.168.0.114:8001` (servidor embutido do PHP, `max_execution_time=0`) |
| Rede | Wi-Fi local, acesso ao mesmo router |
| Base | `dev` em `e405b49` |
| Base de dados | SQLite `database/qa.sqlite` (worktree isolado) |
| Build | `npm run build` (assets de produção) |
| Browser | Chromium 1255 via Playwright; viewport 390×844 DPR 2 e 1280×1000 |
| Telemóvel | Android com Chrome, ligado ao mesmo Wi-Fi (capturas comprimidas pelo WhatsApp) |
| Relógio | Congelado em `2026-12-08 08:38 +01:00` durante a criação do cenário |
| Fuso horário | `Africa/Luanda` (`PageRead::TIMEZONE`) |
| Conta principal | `leitor@laudi.test` |
| Contas de celebração | `leitor3@`, `leitor4@` e `leitor5@laudi.test` |
| Staff | `admin@laudi.test`, `developer@laudi.test` |
| Ebook | `demo-streak`, 12 páginas, `preview_pages = 3` |
| Palavra-passe | `qa-password` |

Os dados são fictícios e a base é recriada com `migrate:fresh` antes de cada
execução, porque cada medalha só é celebrada uma vez.

## 3. Cenário de QA

O cenário é gerado pelos serviços reais (`ReadingSession`,
`PageReadRecorder` e `MedalAwarder`), com o relógio congelado, e fica registado
em [`qa/streak/cenario.json`](qa/streak/cenario.json).

| Leitora | Sequência | Páginas hoje | Páginas totais | Medalhas |
| --- | --- | --- | --- | --- |
| `leitor` | 4 (maior: 23) | 6 de 5 | 136 | `streak_5`, `streak_10`, `streak_20`, `volume_first_page`, `volume_first_book`, `volume_100_pages` |
| `leitor3` | 4 | 4 de 5 | 24 | `volume_first_page` |
| `leitor4` | 4 | 4 de 5 | 24 | `volume_first_page` |
| `leitor5` | 4 | 4 de 5 | 24 | `volume_first_page` |

- Dia de Luanda: `2026-12-08`; a folga foi usada em `2026-12-07`.
- A `leitor` já ultrapassou o alvo diário: o cartão mostra «5+ de 5 páginas».
- As leitoras de celebração têm 4 páginas contadas hoje. Ao ler a quinta página
  distinta, `/lida` devolve `new_medals` com «Cinco dias» e «Primeira página».
- A sequência só avança no momento em que o dia conta (`today_counts = true`,
  ou seja, na quinta página distinta do dia).

## 4. Matriz de validação

Todos os cenários abaixo foram executados no browser sobre a aplicação real,
com login pela interface. O resultado completo está em
[`qa/streak/resultados-browser.json`](qa/streak/resultados-browser.json).

| Cenário | Resultado | Evidência | Observações |
| --- | --- | --- | --- |
| Biblioteca com sequência activa (mobile) | **PASS** | [`01-biblioteca-mobile.png`](qa/streak/01-biblioteca-mobile.png) | Cartão «O meu ritmo» com 4 dias, maior de 23, «5+ de 5 páginas» e a folga usada. |
| Resumo do ritmo no dashboard (mobile) | **PASS** | [`03-dashboard-mobile.png`](qa/streak/03-dashboard-mobile.png) | Mesmos valores do cartão, sem duplicar dados pessoais de outra conta. |
| Estante de medalhas (mobile) | **PASS** | [`05-medalhas-mobile.png`](qa/streak/05-medalhas-mobile.png) | 6 de 10 medalhas conquistadas, com datas reais de `earned_at`; «A seguir» mostra o progresso para 30 dias. |
| Biblioteca, dashboard e estante (desktop) | **PASS** | [`02-biblioteca-desktop.png`](qa/streak/02-biblioteca-desktop.png), [`04-dashboard-desktop.png`](qa/streak/04-dashboard-desktop.png), [`06-medalhas-desktop.png`](qa/streak/06-medalhas-desktop.png) | O mesmo estado em 1280×1000. |
| Celebração disparada por `/lida` real (mobile) | **PASS** | [`09-celebracao-mobile.png`](qa/streak/09-celebracao-mobile.png), [`07-leitor-streak-mobile.png`](qa/streak/07-leitor-streak-mobile.png) | Título «Cinco dias»; foco inicial no `#medal-celebration-title`; `streak-seal-in` e `streak-confetti`. |
| Celebração disparada por `/lida` real (desktop) | **PASS** | [`10-celebracao-desktop.png`](qa/streak/10-celebracao-desktop.png), [`08-leitor-streak-desktop.png`](qa/streak/08-leitor-streak-desktop.png) | Mesma folha em desktop; depois de Escape o diálogo fecha e o foco volta ao leitor. |
| Celebração com `prefers-reduced-motion` | **PASS** | [`17-celebracao-movimento-reduzido.png`](qa/streak/17-celebracao-movimento-reduzido.png), [`18-leitor-movimento-reduzido.png`](qa/streak/18-leitor-movimento-reduzido.png) | `animation-name: none` no selo e no confetti; a folha continua legível e estática. |
| Isolamento: outra leitora sem sequência | **PASS** | [`19-outra-leitora-sem-sequencia.png`](qa/streak/19-outra-leitora-sem-sequencia.png) | `leitor2` vê «Ainda sem sequência» e «—» na maior sequência; não vê os 4 dias da principal. |
| Página fora da degustação sem compra | **PASS** | [`16-sem-acesso-pagina-4.png`](qa/streak/16-sem-acesso-pagina-4.png) | Com `preview_pages = 3`, a página 4 devolve 403 e a folha «Acesso não autorizado», sem conteúdo. |
| Regra do painel aplicada: `show_grace = false` | **PASS** | [`13-painel-regras-admin.png`](qa/streak/13-painel-regras-admin.png), [`15-folga-oculta-pelo-painel.png`](qa/streak/15-folga-oculta-pelo-painel.png) | O `admin` desliga o interruptor e guarda; a linha «Folga desta semana» desaparece da biblioteca da leitora. |
| Regra reposta: `show_grace = true` | **PASS** | — | Depois de repor e guardar, a linha volta a aparecer; nenhum dado de sequência é alterado. |
| Developer só consulta, sem dados de leitoras | **PASS** | [`12-painel-admin.png`](qa/streak/12-painel-admin.png), [`14-painel-regras-developer.png`](qa/streak/14-painel-regras-developer.png) | `developer` vê «Regras de leitura» com os campos desactivados e sem «Guardar regras»; o painel não lista leitoras nem sequências. |

### 4.1 Casos de erro e regras

| Caso | Resultado | Evidência | Observações |
| --- | --- | --- | --- |
| Página repetida no mesmo dia | **PASS** | [`qa/streak/02-medalha-real.json`](qa/streak/02-medalha-real.json), `PageReadTest` | A segunda chamada a `/lida` para a mesma página devolve `new_medals: []`; `user_medals` não duplica. |
| Tempo insuficiente / página sem `visivel` | **PASS** | [`qa/streak/01-endpoint-real.json`](qa/streak/01-endpoint-real.json), `PageReadTest` | Sem `/visivel` ou antes de `seconds_per_page`, `pages_today` não avança. |
| Dia de Luanda e viragem de dia | **PASS** | `StreakDataModelTest` | `last_read_day` é gravado em `Africa/Luanda`; o cenário usa `2026-12-07` como ontem e `2026-12-08` como hoje. |
| Folga semanal | **PASS** | `cenario.json`, `StreakDataModelTest`, `ReadingRulesTest` | A folga de segunda-feira não quebra a sequência e é apresentada como «Usada na segunda-feira». |
| Medalhas celebradas uma só vez | **PASS** | `cenario.json`, `MedalAwardTest` | `user_medals` é idempotente; o cenário é recriado antes de cada execução. |
| Limiares e regras do painel | **PASS** | `ReadingRulesTest`, `Filament/ReadingRulesSettingsTest` | `pages_per_day`, `seconds_per_page`, `weekly_grace_enabled` e `show_grace` são lidos pela aplicação. |

## 5. Privacidade e staff

- Cada leitora só vê a sua sequência, as suas páginas e as suas medalhas; a
  conta `leitor2` não recebe os valores da principal.
- O cartão e a estante não expõem e-mails, IDs ou histórico de outra pessoa.
- `admin` edita apenas regras globais e limiares; não tem rota para a
  biblioteca de leitura (responde 403) nem listagem de leitoras no painel.
- `developer` consulta as regras com os campos desactivados e sem acção de
  guardar; não tem acesso a dados de leitoras.

## 6. Capturas em telemóvel físico

| Captura | Estado | Ficheiro |
| --- | --- | --- |
| Biblioteca com sequência, folga e medalhas | **PASS** | [`fisico/01-biblioteca-android.jpeg`](qa/streak/fisico/01-biblioteca-android.jpeg) |
| Estante de medalhas | **PASS** | [`fisico/02-medalhas-android.jpeg`](qa/streak/fisico/02-medalhas-android.jpeg) |
| Celebração «Cinco dias» disparada pela leitura da 5.ª página | **PASS** | [`fisico/03-celebracao-android.jpeg`](qa/streak/fisico/03-celebracao-android.jpeg) |

As três capturas foram tiradas no telemóvel físico, ligado ao mesmo Wi-Fi, com a
aplicação servida em `http://192.168.0.114:8001`. A barra de endereço do Chrome
Android confirma a mesma instância usada na matriz automatizada; na terceira
captura vê-se o chip «5 dias» depois de `/lida` contar a página 5.

## 7. Tempos, bloqueios e limitações

### Tempos observados

| Operação | Tempo |
| --- | --- |
| `/login` e `/dashboard` | ~2–4 s |
| `/minha-biblioteca`, `/dashboard`, `/biblioteca/medalhas` | ~2–3 s |
| `/leitor/demo-streak/5` e `/lida` (celebração) | ~2–5 s |
| Primeiro render autenticado de `/painel` | ~44 s |
| Renders seguintes de `/painel` e `/painel/reading-rules-settings` | ~16–31 s |

Os tempos do painel não são representativos de produção: o servidor embutido é
single-threaded, compila as views do Filament no primeiro acesso e o `vendor`
está no OneDrive. Não foi observado qualquer bloqueio funcional; só latência.

### Bloqueios encontrados e corrigidos na validação

- O `vendor` por junction fazia o autoload carregar classes do checkout
  principal (com `viteTheme`), o que impedia o painel de abrir. O worktree passou
  a ter um `vendor` próprio e `composer dump-autoload` foi repetido.
- Os assets do Filament não estavam publicados no worktree: CSS e JS davam 404 e
  a página ficava `inert`. Corrigido com `php artisan filament:assets`.
- O seed falhava porque `User` só tem `name`, `email` e `password` fillable;
  `role` e `email_verified_at` passaram a ser definidos com `forceFill`.
- O servidor single-threaded provocava logins intermitentes; o guião limpa a
  sessão e tenta de novo, e o clique em «Entrar» espera pela hidratação.
- A biblioteca de leitura responde 403 ao `admin`, por isso a regra
  `show_grace` é verificada numa sessão de leitora depois de o `admin` guardar.
- O interruptor do painel é Alpine/Livewire: um clique antes da hidratação
  perde-se. O guião espera pelo `x-data` e confirma `aria-checked` antes de
  guardar.

Nenhum defeito de produto foi encontrado; não foi aberta issue de defeito.

### Limitações

- Existem capturas automatizadas (Chromium headless, viewport móvel) e capturas
  no telemóvel físico; as físicas foram comprimidas pelo WhatsApp.
- O cenário congela o relógio na geração; a aplicação em si usa o relógio real.
- A base SQLite e o servidor embutido são de QA, não uma configuração de
  produção.

## 8. Reprodução

```bash
# no worktree de QA
php artisan migrate:fresh --force
php artisan db:seed --class=MedalSeeder
php scripts/qa/streak-seed.php
npm run build
php artisan filament:assets
php -d max_execution_time=0 artisan serve --host=0.0.0.0 --port=8001

# noutra consola, com o Playwright disponível
node scripts/qa/streak-browser.cjs
```

Para as capturas físicas, abrir no telemóvel (mesma rede Wi-Fi):

1. `http://192.168.0.114:8001/minha-biblioteca` com `leitor@laudi.test` —
   cartão «O meu ritmo» com 4 dias, folga e medalhas.
2. `http://192.168.0.114:8001/biblioteca/medalhas` — estante com 6 de 10.
3. Com `leitor3@laudi.test`, abrir
   `http://192.168.0.114:8001/leitor/demo-streak/5` e capturar a folha
   «Medalha conquistada — Cinco dias» (aparece depois de `/lida`).

As capturas desta validação estão em `docs/qa/streak/fisico/` (ver secção 6).
Numa repetição, guardar as novas imagens no mesmo local.

## 9. Testes automatizados

Executados no worktree de QA:

```bash
php artisan test \
  tests/Feature/Reader/PageReadTest.php \
  tests/Feature/Reading/MedalAwardTest.php \
  tests/Feature/Reading/ReadingRulesTest.php \
  tests/Feature/StreakDataModelTest.php \
  tests/Feature/StreakDataPolicyTest.php \
  tests/Feature/Filament/ReadingRulesSettingsTest.php
```

Resultado: **60 testes, 282 asserções, todos verdes**.

O CI do PR repete os gates em Ubuntu/MySQL (`pint`, `phpstan`, testes, lint,
`typecheck` e `build`).

## 10. Critérios de aceitação

- [x] Streak, folga e medalhas funcionam no viewport móvel e no desktop.
- [x] As regras configuradas no painel são respeitadas pela biblioteca.
- [x] Isolamento entre leitoras e staff sem dados pessoais.
- [x] Existem registo e capturas em `docs/m5-validation.md` e `docs/qa/streak/`.
- [x] Bloqueios da validação corrigidos ou registados.
- [x] Capturas em telemóvel físico anexadas em `docs/qa/streak/fisico/`.
