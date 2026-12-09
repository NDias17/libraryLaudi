#!/usr/bin/env node

/**
 * Verificação de acessibilidade do selector de estrelas das avaliações (#136).
 *
 * Pré-requisitos, na raiz do repositório:
 *   npm run build
 *   APP_URL=http://127.0.0.1:8131 DB_CONNECTION=sqlite \
 *     DB_DATABASE=storage/app/reviews-shot.sqlite \
 *     php artisan serve --host=127.0.0.1 --port=8131
 *
 * A base de dados é a das capturas de `docs/qa/avaliacoes/` (leitora
 * `leitora@laudi.test`, palavra-passe `password`, com compra aprovada).
 *
 * Uso:
 *   node scripts/qa/reviews-a11y.cjs
 */

'use strict';

const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const ROOT = path.resolve(__dirname, '../..');
const OUT = path.join(ROOT, 'docs/qa/avaliacoes');
const BASE = (process.env.REVIEWS_BASE_URL ?? 'http://127.0.0.1:8131').replace(
    /\/$/,
    '',
);
const EBOOK = process.env.REVIEWS_EBOOK_SLUG ?? 'placeat-recusandae-sint';
const EMAIL = process.env.REVIEWS_EMAIL ?? 'leitora@laudi.test';
const PASSWORD = process.env.REVIEWS_PASSWORD ?? 'password';

const results = [];

function pass(name, detail) {
    results.push({ name, status: 'PASS', detail });
    console.log(`PASS ${name}${detail ? ` — ${detail}` : ''}`);
}

function fail(name, error) {
    results.push({ name, status: 'FAIL', detail: error.message });
    console.error(`FAIL ${name} — ${error.message}`);
}

async function check(name, fn) {
    try {
        pass(name, await fn());
    } catch (error) {
        fail(name, error);
    }
}

function assert(condition, message) {
    if (!condition) {
        throw new Error(message);
    }
}

async function active(page) {
    return page.evaluate(() => ({
        tag: document.activeElement?.tagName ?? '',
        label: document.activeElement?.getAttribute('aria-label') ?? '',
    }));
}

async function focusRing(page, stars) {
    return page
        .getByRole('radio', { name: `${stars} estrelas` })
        .evaluate(
            (input) => getComputedStyle(input.closest('label')).boxShadow,
        );
}

(async () => {
    fs.mkdirSync(OUT, { recursive: true });
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({
        viewport: { width: 390, height: 844 },
        deviceScaleFactor: 2,
    });
    const page = await context.newPage();

    try {
        await page.goto(`${BASE}/login`, { waitUntil: 'networkidle' });
        await page.locator('input[type="email"]').fill(EMAIL);
        await page.locator('input[type="password"]').fill(PASSWORD);
        await page.getByRole('button', { name: /entrar/i }).click();
        await page.waitForURL((url) => !url.pathname.includes('/login'));

        await page.goto(`${BASE}/biblioteca/${EBOOK}`, {
            waitUntil: 'networkidle',
        });
        await page.getByRole('button', { name: /editar avaliação/i }).click();
        await page
            .getByRole('radio', { name: '3 estrelas' })
            .waitFor({ state: 'visible' });

        await check('o selector é alcançável por Tab e Shift+Tab', async () => {
            const three = page.getByRole('radio', { name: '3 estrelas' });
            await three.focus();
            await page.keyboard.press('Space');

            await page.keyboard.press('Tab');
            const out = await active(page);
            assert(
                out.tag === 'TEXTAREA',
                `Tab foi para ${out.tag}, não para o comentário`,
            );

            await page.keyboard.press('Shift+Tab');
            const back = await active(page);
            assert(
                back.label === '3 estrelas',
                `Shift+Tab focou "${back.label}"`,
            );

            const ring = await focusRing(page, 3);
            assert(ring !== 'none', 'o label focado não tem indicador de foco');
            return `Tab → ${out.tag}, Shift+Tab → ${back.label}`;
        });

        await check(
            'as setas movem o foco e o indicador acompanha',
            async () => {
                await page.getByRole('radio', { name: '3 estrelas' }).focus();
                await page.keyboard.press('ArrowRight');

                const focused = await active(page);
                assert(
                    focused.label === '4 estrelas',
                    `seta direita focou "${focused.label}"`,
                );

                const focusedRing = await focusRing(page, 4);
                const idleRing = await focusRing(page, 2);
                assert(
                    focusedRing !== 'none',
                    'o label da opção focada não tem indicador',
                );
                assert(
                    focusedRing !== idleRing,
                    'o indicador não distingue a opção focada',
                );
                return `seta direita → ${focused.label}, anel presente`;
            },
        );

        await check(
            'o indicador é visível também na opção selecionada',
            async () => {
                const ring = await focusRing(page, 4);
                const checked = await page
                    .getByRole('radio', { name: '4 estrelas' })
                    .isChecked();
                assert(checked, 'a opção focada não ficou selecionada');
                assert(
                    ring.includes('rgb('),
                    `anel não tem cor explicita: ${ring}`,
                );
                return `selecionada com anel ${ring}`;
            },
        );

        await page
            .locator('#reviews-title')
            .evaluate((element) =>
                window.scrollTo(
                    0,
                    element.getBoundingClientRect().top + window.scrollY - 20,
                ),
            );
        await page.waitForTimeout(300);
        const screenshot = path.join(OUT, '08-foco-teclado-mobile.png');
        await page.screenshot({ path: screenshot });
        console.log(`captura ${path.basename(screenshot)}`);
    } finally {
        await browser.close();
    }

    const summary = {
        base: BASE,
        ran_at: new Date().toISOString(),
        checks: results,
        totals: {
            pass: results.filter((item) => item.status === 'PASS').length,
            fail: results.filter((item) => item.status === 'FAIL').length,
        },
    };

    fs.writeFileSync(
        path.join(OUT, 'acessibilidade.json'),
        `${JSON.stringify(summary, null, 4)}\n`,
    );

    console.log(`\n${summary.totals.pass} PASS · ${summary.totals.fail} FAIL`);

    if (summary.totals.fail > 0) {
        process.exitCode = 1;
    }
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
