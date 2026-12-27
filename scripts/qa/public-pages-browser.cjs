#!/usr/bin/env node
'use strict';

/**
 * Validação de browser da #190 — páginas públicas.
 *
 * Pré-requisitos, na raiz do repositório:
 *   npm run build
 *   npm install --no-save playwright axe-core
 *   node bootstrap/ssr/ssr.js
 *   APP_ENV=local APP_URL=http://127.0.0.1:8193 \
 *     DB_CONNECTION=sqlite DB_DATABASE="$PWD/database/qa-public.sqlite" \
 *     CACHE_STORE=file SESSION_DRIVER=file \
 *     php -S 127.0.0.1:8193 -t public scripts/evidence-router.php
 *
 * A base de QA tem de existir e ter as migrações aplicadas:
 *   touch database/qa-public.sqlite
 *   DB_DATABASE="$PWD/database/qa-public.sqlite" php artisan migrate:fresh --force
 *
 * Uso:
 *   node scripts/qa/public-pages-browser.cjs
 *
 * Variáveis opcionais:
 *   PUBLIC_QA_BASE_URL              URL da aplicação (default http://127.0.0.1:8193)
 *   PUBLIC_QA_DB                    caminho do SQLite de QA
 *   PLAYWRIGHT_CHROMIUM_EXECUTABLE  binário do Chromium, se necessário
 */

const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const ROOT = path.resolve(__dirname, '../..');
const BASE = (
    process.env.PUBLIC_QA_BASE_URL ?? 'http://127.0.0.1:8193'
).replace(/\/$/, '');
const DB =
    process.env.PUBLIC_QA_DB ?? path.join(ROOT, 'database/qa-public.sqlite');
const OUT = path.join(ROOT, 'docs/qa/public-pages');
const PASSWORD = 'qa-password';
const EXECUTABLE = process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE;

const axePath = path.join(ROOT, 'node_modules/axe-core/axe.min.js');
const axeSource = fs.existsSync(axePath)
    ? fs.readFileSync(axePath, 'utf8')
    : null;

const checks = [];
const screenshots = [];
const axeSummary = [];

function normalise(value) {
    return value.replace(/\u00a0/g, ' ');
}

function check(name, condition, detail = '') {
    const status = condition ? 'PASS' : 'FAIL';
    checks.push({ name, status, detail });

    if (condition) {
        console.log(`PASS ${name}${detail ? ` — ${detail}` : ''}`);
    } else {
        console.error(`FAIL ${name}${detail ? ` — ${detail}` : ''}`);
    }
}

function seed(state) {
    execFileSync('php', ['scripts/qa/public-pages-seed.php', state], {
        cwd: ROOT,
        env: {
            ...process.env,
            APP_ENV: 'local',
            APP_URL: BASE,
            DB_CONNECTION: 'sqlite',
            DB_DATABASE: DB,
            CACHE_STORE: 'file',
            SESSION_DRIVER: 'file',
        },
        stdio: 'pipe',
    });
}

async function openContext(browser, device, options = {}) {
    const viewport =
        device === 'mobile'
            ? { width: 390, height: 844 }
            : { width: 1280, height: 900 };

    return browser.newContext({
        viewport,
        deviceScaleFactor: 1,
        locale: 'pt-PT',
        reducedMotion: options.reducedMotion ?? 'reduce',
        javaScriptEnabled: options.javaScriptEnabled ?? true,
    });
}

async function go(page, url) {
    const response = await page.goto(`${BASE}${url}`, {
        waitUntil: 'networkidle',
    });
    await page.waitForTimeout(120);

    return response;
}

async function bodyText(page) {
    return normalise(await page.locator('body').innerText());
}

async function capture(page, name, { fullPage = true } = {}) {
    const file = path.join(OUT, name);
    await page.screenshot({ path: file, fullPage });
    screenshots.push(name);
}

async function runAxe(page, label) {
    if (axeSource === null) {
        check(`axe ${label}: axe-core disponível`, false);
        return;
    }

    await page.addScriptTag({ content: axeSource });
    const result = await page.evaluate(async () => {
        const axeResult = await window.axe.run(document, {
            runOnly: {
                type: 'tag',
                values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'],
            },
        });

        return axeResult.violations.map((violation) => ({
            id: violation.id,
            impact: violation.impact,
            help: violation.help,
            nodes: violation.nodes.map((node) => ({
                target: node.target,
                summary: node.failureSummary,
            })),
        }));
    });

    axeSummary.push({ page: label, violations: result });
    check(
        `axe ${label}: sem violações WCAG A/AA`,
        result.length === 0,
        result.map((item) => `${item.id} (${item.impact})`).join(', '),
    );
}

async function loginReader(page, email) {
    await go(page, '/login');
    await page.fill('#email', email);
    await page.fill('#password', PASSWORD);
    await page.locator('form button').click();
    await page.waitForURL('**/dashboard', { timeout: 15000 });
}

async function checkLandingInteractions(page) {
    const toneButtons = page.locator(
        'nav[aria-label="Experiência: escolhe um tom"] button',
    );
    const tones = [
        ['Notas', 'Sublinha. Anota.'],
        ['Streak', 'Cinco páginas. Todos os dias.'],
        ['Medalhas', 'Colecciona medalhas.'],
        ['Amostra', 'Lê uma amostra antes de comprar.'],
        ['Cupões', 'Quem lê, ganha.'],
        ['Início', 'Beleza que se lê, página a página.'],
    ];

    for (const [label, heading] of tones) {
        await toneButtons.filter({ hasText: label }).click();
        await page.waitForTimeout(60);
        const h1 = (
            await page.locator('#landing-tone-title').textContent()
        )?.trim();
        check(`paleta: tom ${label}`, h1 === heading, h1);
    }

    // Volta a Notas e testa marcador + cor.
    await toneButtons.filter({ hasText: 'Notas' }).click();
    await page
        .getByRole('button', { name: 'Toca nesta frase para a marcares.' })
        .click();
    await page.getByRole('button', { name: 'Framboesa', exact: true }).click();
    const noteBackground = await page
        .getByRole('button', { name: 'Toca nesta frase para a marcares.' })
        .evaluate((element) => getComputedStyle(element).backgroundColor);
    check(
        'paleta: nota muda para Framboesa',
        noteBackground === 'rgb(194, 24, 91)',
        noteBackground,
    );
    await capture(page, 'landing-paleta-notas-mobile.png', {
        fullPage: false,
    });

    // Streak.
    await toneButtons.filter({ hasText: 'Streak' }).click();
    for (let index = 0; index < 5; index++) {
        await page.getByRole('button', { name: /Ler uma página/ }).click();
    }
    const streakText = await page
        .locator('section[aria-labelledby="landing-tone-title"]')
        .innerText();
    check(
        'paleta: streak cumpre o dia',
        streakText.includes('Dia cumprido. A sequência começou.'),
    );

    // Medalhas.
    await toneButtons.filter({ hasText: 'Medalhas' }).click();
    const medal = page.getByRole('button', { name: 'Cinco dias' });
    await medal.click();
    check(
        'paleta: medalha vira',
        (await medal.getAttribute('aria-pressed')) === 'true' &&
            (await medal.textContent())?.trim() === 'Cinco dias',
    );

    // Amostra.
    await toneButtons.filter({ hasText: 'Amostra' }).click();
    await capture(page, 'landing-paleta-amostra-mobile.png', {
        fullPage: false,
    });
    await page.getByRole('button', { name: /Virar a página/ }).click();
    await page.getByRole('button', { name: /Virar a página/ }).click();
    const phoneText = await page.locator('#sample-phone').innerText();
    check(
        'paleta: fim da degustação bloqueia e recomeça',
        phoneText.includes('Fim da degustação') &&
            (await page.getByRole('button', { name: /Recomeçar/ }).isVisible()),
    );
    await page.getByRole('button', { name: /Recomeçar/ }).click();
    check(
        'paleta: amostra recomeça na página 1',
        (await page.locator('#sample-phone').innerText()).includes(
            'Página 1 da degustação',
        ),
    );

    // Cupões.
    await toneButtons.filter({ hasText: 'Cupões' }).click();
    await page.getByRole('button', { name: /Tocar para revelar/ }).click();
    check(
        'paleta: cupão revela exemplo',
        (
            await page
                .locator('section[aria-labelledby="landing-tone-title"]')
                .innerText()
        ).includes('Exemplo de cupão'),
    );
    await capture(page, 'landing-paleta-cupoes-mobile.png', {
        fullPage: false,
    });

    await toneButtons.filter({ hasText: 'Início' }).click();

    // Estante.
    await page
        .getByRole('button', { name: 'Pele, Memória', exact: true })
        .click();
    check(
        'estante: escolher lombada muda o livro',
        (await page.locator('#livros').innerText()).includes(
            'Rituais para cuidar da pele',
        ),
    );

    // Fita.
    const ribbonButton = page.locator('[data-fita] button');
    await ribbonButton.click();
    check(
        'fita: botão pausa e retoma',
        (await ribbonButton.getAttribute('aria-label')) === 'Retomar a fita' &&
            (await page
                .locator('[data-trilho]')
                .evaluate(
                    (element) => getComputedStyle(element).animationPlayState,
                )) === 'paused',
    );

    // FAQ.
    const faq = page.locator('#faq details').first();
    await faq.locator('summary').click();
    check(
        'FAQ: abre com resposta provisória',
        (await faq.evaluate((element) => element.open)) &&
            (await faq.innerText()).includes('Resposta em preparação.'),
    );

    // Menu móvel.
    await page.evaluate(() => window.scrollTo(0, 0));
    await page.getByRole('button', { name: 'Abrir menu' }).click();
    check(
        'menu móvel: abre e fecha com Escape',
        await page.locator('#menu-publico').isVisible(),
    );
    await capture(page, 'landing-menu-mobile.png', { fullPage: false });
    await page.keyboard.press('Escape');
    await page.waitForTimeout(350);
    check(
        'menu móvel: fecha com Escape',
        !(await page.locator('#menu-publico').isVisible()),
    );
}

async function runMotionFocusAndTargetChecks(browser) {
    const reducedContext = await openContext(browser, 'mobile');
    const reducedPage = await reducedContext.newPage();
    await go(reducedPage, '/');
    const reducedAnimations = await reducedPage.evaluate(() => ({
        ribbon: getComputedStyle(document.querySelector('[data-trilho]'))
            .animationName,
        smear: getComputedStyle(document.querySelector('.lm-palette-smear'))
            .animationName,
    }));
    check(
        'motion: prefers-reduced-motion desliga animações',
        reducedAnimations.ribbon === 'none' &&
            reducedAnimations.smear === 'none',
        JSON.stringify(reducedAnimations),
    );
    await reducedContext.close();

    const motionContext = await openContext(browser, 'mobile', {
        reducedMotion: 'no-preference',
    });
    const motionPage = await motionContext.newPage();
    await go(motionPage, '/');
    const activeAnimations = await motionPage.evaluate(() => ({
        ribbon: getComputedStyle(document.querySelector('[data-trilho]'))
            .animationName,
        smear: getComputedStyle(document.querySelector('.lm-palette-smear'))
            .animationName,
    }));
    check(
        'motion: animações da landing activas por omissão',
        activeAnimations.ribbon.includes('lm-tape') &&
            activeAnimations.smear.includes('lm-smear'),
        JSON.stringify(activeAnimations),
    );

    await motionPage.keyboard.press('Tab');
    const focusState = await motionPage.evaluate(() => ({
        text: document.activeElement?.textContent?.trim(),
        outlineStyle: getComputedStyle(document.activeElement).outlineStyle,
        outlineWidth: getComputedStyle(document.activeElement).outlineWidth,
    }));
    check(
        'foco: primeiro Tab mostra skip link com contorno visível',
        focusState.text === 'Saltar para o conteúdo' &&
            focusState.outlineStyle === 'solid' &&
            parseFloat(focusState.outlineWidth) >= 2,
        JSON.stringify(focusState),
    );

    const landingTargets = await motionPage.evaluate(() => {
        const hidden = (el) =>
            el.closest('.sr-only') !== null ||
            el.getClientRects().length === 0 ||
            el.closest('[aria-hidden="true"]') !== null;

        return Array.from(document.querySelectorAll('button, a'))
            .filter((el) => !hidden(el))
            .map((el) => {
                const rect = el.getBoundingClientRect();

                return {
                    label: (
                        el.textContent ||
                        el.getAttribute('aria-label') ||
                        ''
                    )
                        .trim()
                        .slice(0, 30),
                    width: Math.round(rect.width),
                    height: Math.round(rect.height),
                };
            })
            .filter((item) => item.width < 44 || item.height < 44);
    });
    check(
        'alvos: landing mobile ≥44 px',
        landingTargets.length === 0,
        JSON.stringify(landingTargets.slice(0, 8)),
    );

    await go(motionPage, '/biblioteca');
    const catalogTargets = await motionPage.evaluate(() => {
        const hidden = (el) =>
            el.closest('.sr-only') !== null ||
            el.getClientRects().length === 0 ||
            el.closest('[aria-hidden="true"]') !== null;

        return Array.from(document.querySelectorAll('button, a'))
            .filter((el) => !hidden(el))
            .map((el) => {
                const rect = el.getBoundingClientRect();

                return {
                    label: (
                        el.textContent ||
                        el.getAttribute('aria-label') ||
                        ''
                    )
                        .trim()
                        .slice(0, 30),
                    width: Math.round(rect.width),
                    height: Math.round(rect.height),
                };
            })
            .filter((item) => item.width < 44 || item.height < 44);
    });
    check(
        'alvos: catálogo mobile ≥44 px',
        catalogTargets.length === 0,
        JSON.stringify(catalogTargets.slice(0, 8)),
    );

    await motionContext.close();
}

async function runBaseState(browser) {
    seed('base');

    for (const device of ['mobile', 'desktop']) {
        const context = await openContext(browser, device);
        const page = await context.newPage();

        // Landing.
        await go(page, '/');
        let text = await bodyText(page);
        check(
            `landing ${device}: título`,
            text.includes('Beleza que se lê, página a página.'),
        );
        check(
            `landing ${device}: preço por validar`,
            text.includes('Preço a confirmar'),
        );
        check(
            `landing ${device}: sem preço numérico`,
            !/\d[\d\s.]*Kz/.test(text),
        );
        check(
            `landing ${device}: avaliações visíveis`,
            text.includes('O que dizem as leitoras') &&
                text.includes('Uma leitura serena e muito bonita. Recomendo.'),
        );
        if (device === 'mobile') {
            const menuButton = page.getByRole('button', { name: 'Abrir menu' });
            check(
                'landing mobile: menu presente',
                await menuButton.isVisible(),
            );
        } else {
            check(
                'landing desktop: navegação completa',
                await page
                    .locator('nav[aria-label="Navegação principal"]')
                    .isVisible(),
            );
        }
        await capture(page, `landing-${device}.png`);
        await runAxe(page, `landing ${device}`);

        if (device === 'mobile') {
            await checkLandingInteractions(page);
        }

        // Catálogo.
        await go(page, '/biblioteca');
        text = await bodyText(page);
        check(`catálogo ${device}: total`, text.includes('13 livros'));
        check(
            `catálogo ${device}: 12 cartões na página 1`,
            (await page.locator('main article').count()) === 12,
        );
        check(`catálogo ${device}: paginação`, text.includes('Página 1 de 2'));
        await capture(page, `catalogo-${device}.png`);
        await runAxe(page, `catálogo ${device}`);

        if (device === 'desktop') {
            await Promise.all([
                page.waitForURL('**/biblioteca?page=2'),
                page.getByRole('link', { name: 'Seguinte' }).click(),
            ]);
            await page.waitForTimeout(250);
            check(
                'catálogo desktop: página 2 tem 1 cartão',
                (await page.locator('main article').count()) === 1,
            );
            await capture(page, 'catalogo-pagina-2-desktop.png');
        }

        // Detalhe público.
        await go(page, '/biblioteca/a-luz-antes-do-espelho');
        text = await bodyText(page);
        check(
            `livro ${device}: título`,
            text.includes('A Luz Antes do Espelho'),
        );
        check(
            `livro ${device}: preço por validar`,
            text.includes('Preço a confirmar'),
        );
        check(
            `livro ${device}: avaliações verificadas`,
            text.includes('Uma leitura serena e muito bonita. Recomendo.') &&
                text.includes('Compra verificada'),
        );
        check(
            `livro ${device}: CTA de visitante`,
            text.includes('Comprar') &&
                text.includes('Ler degustação') &&
                text.includes('Inicia sessão'),
        );
        if (device === 'mobile') {
            check(
                'livro mobile: barra fixa visível',
                await page.locator('.fixed.inset-x-0.bottom-0').isVisible(),
            );
        } else {
            check(
                'livro desktop: barra fixa escondida',
                !(await page.locator('.fixed.inset-x-0.bottom-0').isVisible()),
            );
        }
        await capture(page, `livro-${device}.png`, {
            fullPage: device === 'desktop',
        });
        await runAxe(page, `livro ${device}`);

        // Sem capa (placeholder da paleta).
        await go(page, '/biblioteca/caderno-qa-01');
        check(
            `livro sem capa ${device}: placeholder`,
            (await page.locator('main').innerText()).includes(
                'Caderno de QA 01',
            ),
        );

        // Legais.
        await go(page, '/termos');
        text = await bodyText(page);
        check(
            `termos ${device}: conteúdo provisório`,
            text.includes('Termos e condições') &&
                text.includes('Texto em preparação.'),
        );
        await capture(page, `termos-${device}.png`);
        await runAxe(page, `termos ${device}`);

        await go(page, '/privacidade');
        text = await bodyText(page);
        check(
            `privacidade ${device}: título e aviso`,
            text.includes('Política de privacidade') &&
                text.includes('Texto em preparação.'),
        );
        await capture(page, `privacidade-${device}.png`);

        // 404.
        let response = await go(page, '/nao-existe');
        check(`404 ${device}: status`, response.status() === 404);
        text = await bodyText(page);
        check(
            `404 ${device}: copy e acções`,
            text.includes('Não encontrámos esta página') &&
                text.includes('Explorar biblioteca') &&
                text.includes('Ir para o início'),
        );
        await capture(page, `404-${device}.png`);
        await runAxe(page, `404 ${device}`);

        // 403 sem livro (página fora da degustação, visitante).
        response = await go(page, '/leitor/a-luz-antes-do-espelho/paginas/3');
        check(`403 sem livro ${device}: status`, response.status() === 403);
        text = await bodyText(page);
        check(
            `403 sem livro ${device}: copy contextual`,
            text.includes('Ainda não tens este livro') &&
                text.includes('Ler degustação'),
        );
        await capture(page, `403-sem-livro-${device}.png`);

        // 403 de leitor no painel e estados de conta.
        await loginReader(page, 'ana@qa.test');
        response = await go(page, '/painel');
        check(`403 painel ${device}: status`, response.status() === 403);
        text = await bodyText(page);
        check(
            `403 painel ${device}: copy neutra`,
            text.includes('Não tens acesso a esta página') &&
                text.includes('Entra com outra conta ou volta ao início.'),
        );
        await capture(page, `403-${device}.png`);
        await runAxe(page, `403 ${device}`);

        if (device === 'mobile') {
            // Compra aprovada + progresso + favorito + formulário de avaliação.
            await go(page, '/biblioteca/a-luz-antes-do-espelho');
            text = await bodyText(page);
            check(
                'livro leitor: compra aprovada',
                text.includes('Continuar a ler'),
            );
            check(
                'livro leitor: favorito activo',
                (await page
                    .getByRole('button', { name: 'Remover dos favoritos' })
                    .getAttribute('aria-pressed')) === 'true',
            );
            check('livro leitor: progresso', text.includes('29% · p. 7 de 24'));
            await page
                .getByRole('button', { name: 'Avaliar este Ebook' })
                .click();
            check(
                'livro leitor: formulário de avaliação abre',
                (await page.locator('form textarea').isVisible()) &&
                    (await page.locator('form').innerText()).includes('/1000'),
            );
            await page.locator('#reviews-title').scrollIntoViewIfNeeded();
            await capture(page, 'livro-leitor-mobile.png', {
                fullPage: false,
            });

            // Cupão disponível.
            await go(page, '/biblioteca/pele-memoria');
            text = await bodyText(page);
            check(
                'livro leitor: cupão disponível',
                text.includes('Aplicar cupão de 15%') &&
                    text.includes('Poupas 4 200 Kz') &&
                    text.includes('Total 23 800 Kz'),
            );
            await page.evaluate(() => window.scrollTo(0, 0));
            await capture(page, 'livro-cupao-mobile.png', {
                fullPage: false,
            });
            await page.locator('input[type=checkbox]:visible').uncheck();
            check(
                'livro leitor: cupão pode ser retirado',
                (await bodyText(page)).includes('Sem cupão · Total 28 000 Kz'),
            );

            // Compra rejeitada + avaliação própria oculta.
            await go(page, '/biblioteca/traco-e-silencio');
            text = await bodyText(page);
            check(
                'livro leitor: compra rejeitada',
                text.includes('Completar') &&
                    text.includes('Rejeitada — vê o motivo na compra.'),
            );
            check(
                'livro leitor: avaliação própria oculta',
                text.includes('Oculta pelo painel') &&
                    text.includes('Comentário em revisão.') &&
                    (await page
                        .getByRole('button', { name: 'Editar avaliação' })
                        .isVisible()),
            );
            await page.locator('#reviews-title').scrollIntoViewIfNeeded();
            await capture(page, 'livro-rejeitada-mobile.png', {
                fullPage: false,
            });
        }

        await context.close();
    }
}

async function runConfiguredState(browser) {
    seed('configured');

    for (const device of ['mobile', 'desktop']) {
        const context = await openContext(browser, device);
        const page = await context.newPage();

        await go(page, '/');
        const text = await bodyText(page);
        check(
            `landing configurada ${device}: preços validados`,
            text.includes('32 000 Kz'),
        );
        check(
            `landing configurada ${device}: WhatsApp visível`,
            text.includes('Falar no WhatsApp') &&
                !text.includes('Contacto em preparação'),
        );
        const firstFaq = page.locator('#faq details').first();
        await firstFaq.locator('summary').click();
        check(
            `landing configurada ${device}: resposta da FAQ`,
            (await firstFaq.innerText()).includes(
                'Depois da aprovação do comprovativo',
            ),
        );
        await page.evaluate(() => window.scrollTo(0, 0));
        await capture(page, `landing-configurado-${device}.png`);

        if (device === 'desktop') {
            await go(page, '/biblioteca/a-luz-antes-do-espelho');
            check(
                'livro configurado desktop: preço numérico',
                (await bodyText(page)).includes('35 000 Kz'),
            );
            await capture(page, 'livro-preco-validado-desktop.png');
        }

        await context.close();
    }
}

async function runEmptyState(browser) {
    seed('empty');

    for (const device of ['mobile', 'desktop']) {
        const context = await openContext(browser, device);
        const page = await context.newPage();

        await go(page, '/');
        let text = await bodyText(page);
        check(
            `landing vazia ${device}: estado vazio`,
            text.includes('A biblioteca está a ser preparada.') &&
                text.includes('Ver o catálogo'),
        );
        check(
            `landing vazia ${device}: sem livros`,
            (await page.locator('#livros article').count()) === 0,
        );
        const heroText = await page.locator('main section').first().innerText();
        check(
            `landing vazia ${device}: placeholder neutro`,
            !text.includes('Título de Teste') &&
                heroText.includes('A biblioteca está a ser preparada'),
            heroText.slice(0, 120),
        );
        await capture(page, `landing-vazio-${device}.png`);

        await go(page, '/biblioteca');
        text = await bodyText(page);
        check(
            `catálogo vazio ${device}: estado vazio`,
            text.includes('Ainda não há livros publicados') &&
                text.includes('Volta em breve.'),
        );
        check(
            `catálogo vazio ${device}: sem cartões`,
            (await page.locator('main article').count()) === 0,
        );
        await capture(page, `catalogo-vazio-${device}.png`);

        await context.close();
    }

    // SSR sem JavaScript.
    const noJs = await openContext(browser, 'desktop', {
        javaScriptEnabled: false,
    });
    const page = await noJs.newPage();
    await go(page, '/');
    let text = await bodyText(page);
    check(
        'SSR sem JavaScript: landing',
        text.includes('Beleza que se lê, página a página.') &&
            text.includes('A biblioteca está a ser preparada.'),
    );
    await go(page, '/biblioteca');
    text = await bodyText(page);
    check(
        'SSR sem JavaScript: catálogo',
        text.includes('Biblioteca') &&
            text.includes('Ainda não há livros publicados'),
    );
    await noJs.close();
}

(async () => {
    fs.mkdirSync(OUT, { recursive: true });

    const launchOptions = { headless: true };

    if (EXECUTABLE) {
        launchOptions.executablePath = EXECUTABLE;
    }

    const browser = await chromium.launch(launchOptions);

    try {
        await runBaseState(browser);
        await runMotionFocusAndTargetChecks(browser);
        await runConfiguredState(browser);
        await runEmptyState(browser);
    } finally {
        await browser.close();
    }

    const failures = checks.filter((item) => item.status === 'FAIL');
    const payload = {
        generated_at: new Date().toISOString(),
        base_url: BASE,
        checks,
        screenshots,
        axe: axeSummary,
    };

    fs.writeFileSync(
        path.join(OUT, 'resultados-browser.json'),
        `${JSON.stringify(payload, null, 2)}\n`,
    );

    console.log(
        `\n${checks.length - failures.length}/${checks.length} verificações passaram; ${screenshots.length} capturas; ${axeSummary.length} páginas analisadas com axe.`,
    );

    if (failures.length > 0) {
        process.exitCode = 1;
    }
})();
