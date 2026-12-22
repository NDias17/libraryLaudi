#!/usr/bin/env node

/**
 * Evidência de browser da #137 — avaliações públicas.
 *
 * Pré-requisitos:
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-reviews.sqlite \
 *     php artisan migrate --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-reviews.sqlite \
 *     APP_URL=http://127.0.0.1:8131 php scripts/qa/reviews-public-seed.php
 *   APP_URL=http://127.0.0.1:8131 DB_DATABASE=database/qa-reviews.sqlite \
 *     php -S 127.0.0.1:8131 -t public scripts/evidence-router.php
 *
 * Uso:
 *   M6_BASE_URL=http://127.0.0.1:8131 node scripts/qa/reviews-public-browser.cjs
 */

'use strict';

const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const ROOT = path.resolve(__dirname, '../..');
const OUT = path.join(ROOT, 'docs/qa/avaliacoes-publicas');
const BASE = (process.env.M6_BASE_URL ?? 'http://127.0.0.1:8131').replace(
    /\/$/,
    '',
);

const results = [];
const screenshots = [];

function assert(condition, message) {
    if (!condition) {
        throw new Error(message);
    }
}

async function check(name, fn) {
    try {
        const detail = await fn();
        results.push({ name, status: 'PASS', detail });
        console.log(`PASS ${name}${detail ? ` — ${detail}` : ''}`);
    } catch (error) {
        results.push({ name, status: 'FAIL', detail: error.message });
        console.error(`FAIL ${name} — ${error.message}`);
    }
}

async function open(browser, viewport, mobile) {
    const context = await browser.newContext({
        viewport,
        deviceScaleFactor: mobile ? 2 : 1,
        isMobile: mobile,
        hasTouch: mobile,
        locale: 'pt-PT',
        userAgent: mobile
            ? 'Mozilla/5.0 (Linux; Android 14; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36'
            : undefined,
    });
    const page = await context.newPage();
    const pageErrors = [];

    page.on('pageerror', (error) => pageErrors.push(error.message));
    page.on('requestfailed', (request) => {
        if (
            request.url().startsWith(BASE) &&
            !request.url().includes('favicon') &&
            !request.url().includes('/build/assets/')
        ) {
            pageErrors.push(`pedido local falhou: ${request.url()}`);
        }
    });

    return { context, page, pageErrors };
}

async function prepareStatic(page) {
    await page.emulateMedia({ reducedMotion: 'reduce' }).catch(() => {});
    await page
        .addStyleTag({
            content:
                '.landing-reveal{content-visibility:visible !important;contain-intrinsic-size:auto !important}' +
                '.landing-reveal,.landing-reveal *{animation:none !important;transition:none !important}',
        })
        .catch(() => {});
    await page.waitForTimeout(200);
}

async function capture(page, name, { fullPage = true, prepare = true } = {}) {
    if (prepare) {
        await prepareStatic(page);
    }

    if (fullPage) {
        await page.evaluate(async () => {
            await new Promise((resolve) => {
                let y = 0;

                const step = () => {
                    y += 700;
                    window.scrollTo(0, y);

                    if (y < document.body.scrollHeight) {
                        setTimeout(step, 40);
                    } else {
                        window.scrollTo(0, 0);
                        setTimeout(resolve, 500);
                    }
                };

                step();
            });
        });
    }

    await page.screenshot({ path: path.join(OUT, name), fullPage });
    screenshots.push(name);
}

async function noOverflow(page) {
    return page.evaluate(
        () => document.documentElement.scrollWidth <= window.innerWidth + 1,
    );
}

(async () => {
    fs.mkdirSync(OUT, { recursive: true });

    const browser = await chromium.launch({
        channel: 'chrome',
        headless: true,
    });

    try {
        const mobile = await open(browser, { width: 390, height: 844 }, true);
        await mobile.page.goto(`${BASE}/`, { waitUntil: 'domcontentloaded' });
        await mobile.page.waitForSelector('main h1');

        await check(
            'landing mobile: médias, testemunhos e estado vazio',
            async () => {
                const text = await mobile.page
                    .locator('body')
                    .evaluate((element) => element.textContent ?? '');

                for (const value of [
                    'O que dizem as leitoras',
                    'Uma leitura serena e muito bonita.',
                    'Gostei das ideias e do ritmo do texto.',
                    'Abordagem simples, útil e cuidada.',
                    '4,5',
                    '5,0',
                    'Ainda sem avaliações',
                ]) {
                    assert(text.includes(value), `texto em falta: ${value}`);
                }

                assert(
                    !text.includes('Este comentário está oculto.'),
                    'avaliação oculta apareceu na landing',
                );
                assert(
                    await noOverflow(mobile.page),
                    'scroll horizontal a 390 px',
                );

                const fractional = mobile.page
                    .locator('[data-rating="4.5"]')
                    .first();
                assert(
                    (await fractional.count()) > 0,
                    'média 4,5 sem estrelas fraccionárias',
                );
                const fill = Number(await fractional.getAttribute('data-fill'));
                assert(
                    fill >= 89 && fill <= 91,
                    `preenchimento inesperado: ${fill}%`,
                );

                return '3 testemunhos visíveis, oculta excluída e 4,5 desenhado a 90%';
            },
        );

        await capture(mobile.page, '01-landing-mobile.png');
        await mobile.context.close();

        const desktop = await open(
            browser,
            { width: 1280, height: 1000 },
            false,
        );
        await desktop.page.goto(`${BASE}/`, { waitUntil: 'domcontentloaded' });
        await desktop.page.waitForSelector('main h1');
        await check('landing desktop: sem overflow', async () => {
            assert(
                await noOverflow(desktop.page),
                'scroll horizontal a 1280 px',
            );
            return '1280 px sem overflow';
        });
        await capture(desktop.page, '02-landing-desktop.png');
        await desktop.context.close();

        const catalogMobile = await open(
            browser,
            { width: 390, height: 844 },
            true,
        );
        await catalogMobile.page.goto(`${BASE}/biblioteca`, {
            waitUntil: 'domcontentloaded',
        });
        await catalogMobile.page.waitForSelector('main h1');

        await check(
            'catálogo mobile: média nos cartões e estado vazio',
            async () => {
                const text = await catalogMobile.page
                    .locator('body')
                    .evaluate((element) => element.textContent ?? '');

                assert(
                    text.includes('Rituais de Beleza'),
                    'livro avaliado em falta',
                );
                assert(text.includes('4,5'), 'média 4,5 em falta');
                assert(text.includes('2 avaliações'), 'contagem 2 em falta');
                assert(
                    text.includes('Ainda sem avaliações'),
                    'estado vazio em falta',
                );
                assert(
                    !text.includes('Este comentário está oculto.'),
                    'comentário oculto no catálogo',
                );
                assert(
                    await noOverflow(catalogMobile.page),
                    'scroll horizontal no catálogo',
                );

                return 'médias, contagem e estado vazio';
            },
        );

        await capture(catalogMobile.page, '03-catalogo-mobile.png');
        await catalogMobile.context.close();

        const catalogDesktop = await open(
            browser,
            { width: 1280, height: 1000 },
            false,
        );
        await catalogDesktop.page.goto(`${BASE}/biblioteca`, {
            waitUntil: 'domcontentloaded',
        });
        await catalogDesktop.page.waitForSelector('main h1');
        await capture(catalogDesktop.page, '04-catalogo-desktop.png');
        await catalogDesktop.context.close();

        const bookMobile = await open(
            browser,
            { width: 390, height: 844 },
            true,
        );
        await bookMobile.page.goto(`${BASE}/biblioteca/qa-rituais-de-beleza`, {
            waitUntil: 'domcontentloaded',
        });
        await bookMobile.page.waitForSelector('main h1');

        await check(
            'livro mobile: lista, média e compra verificada',
            async () => {
                const text = await bookMobile.page
                    .locator('body')
                    .evaluate((element) => element.textContent ?? '');

                for (const value of [
                    'Avaliações das leitoras',
                    '4,5',
                    'Uma leitura serena e muito bonita.',
                    'Compra verificada',
                ]) {
                    assert(text.includes(value), `texto em falta: ${value}`);
                }
                assert(
                    !text.includes('Este comentário está oculto.'),
                    'avaliação oculta na página do livro',
                );

                return 'média, comentário visível e selo';
            },
        );

        await capture(bookMobile.page, '05-livro-mobile.png');
        await bookMobile.context.close();

        const emptyBook = await open(
            browser,
            { width: 390, height: 844 },
            true,
        );
        await emptyBook.page.goto(`${BASE}/biblioteca/qa-traco-e-luz`, {
            waitUntil: 'domcontentloaded',
        });
        await emptyBook.page.waitForSelector('main h1');

        await check(
            'livro sem avaliações: estado vazio editorial',
            async () => {
                const text = await emptyBook.page
                    .locator('body')
                    .evaluate((element) => element.textContent ?? '');
                assert(
                    text.includes('Ainda não há avaliações para este Ebook.'),
                    'mensagem vazia ausente',
                );
                assert(
                    !text.includes('Este comentário está oculto.'),
                    'avaliação oculta visível',
                );
                return 'sem média zero nem conteúdo fictício';
            },
        );

        await capture(emptyBook.page, '06-livro-sem-avaliacoes-mobile.png');
        await emptyBook.context.close();
    } finally {
        await browser.close();
    }

    const summary = {
        base: BASE,
        ran_at: new Date().toISOString(),
        checks: results,
        screenshots,
        totals: {
            pass: results.filter((item) => item.status === 'PASS').length,
            fail: results.filter((item) => item.status === 'FAIL').length,
        },
    };

    fs.writeFileSync(
        path.join(OUT, 'resultados-browser.json'),
        `${JSON.stringify(summary, null, 4)}\n`,
    );

    console.log(
        `\n${summary.totals.pass} PASS · ${summary.totals.fail} FAIL · ${screenshots.length} capturas`,
    );

    if (summary.totals.fail > 0) {
        process.exitCode = 1;
    }
})();
