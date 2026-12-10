#!/usr/bin/env node

/**
 * Evidência de browser da #139 — aplicação de cupões à compra.
 *
 * Pré-requisitos:
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-cupoes-compra.sqlite \
 *     php artisan migrate:fresh --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-cupoes-compra.sqlite \
 *     php scripts/qa/coupon-purchase-seed.php
 *   APP_URL=http://127.0.0.1:8128 DB_DATABASE=database/qa-cupoes-compra.sqlite \
 *     php artisan serve --host=127.0.0.1 --port=8128
 *
 * Uso:
 *   M6_BASE_URL=http://127.0.0.1:8128 node scripts/qa/coupon-purchase-browser.cjs
 */

'use strict';

const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const ROOT = path.resolve(__dirname, '../..');
const OUT = path.join(ROOT, 'docs/qa/cupoes-compra');
const BASE = (process.env.M6_BASE_URL ?? 'http://127.0.0.1:8128').replace(
    /\/$/,
    '',
);
const PASSWORD = 'qa-password';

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

async function login(page, email) {
    await page.goto(`${BASE}/login`, { waitUntil: 'domcontentloaded' });
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', PASSWORD);
    await Promise.all([
        page.waitForURL((url) => !url.pathname.startsWith('/login'), {
            waitUntil: 'domcontentloaded',
        }),
        page.locator('form button').last().click(),
    ]);
}

async function newPage(browser, viewport, mobile) {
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

async function capture(page, name, { fullPage = true } = {}) {
    await page.screenshot({ path: path.join(OUT, name), fullPage });
    screenshots.push(name);
}

async function noOverflow(page) {
    return page.evaluate(
        () => document.documentElement.scrollWidth <= window.innerWidth + 1,
    );
}

function compact(value) {
    return value.replace(/[\s\u00a0\u202f]/g, '');
}

(async () => {
    fs.mkdirSync(OUT, { recursive: true });

    const browser = await chromium.launch({
        headless: true,
    });

    try {
        const reader = await newPage(
            browser,
            { width: 1280, height: 1000 },
            false,
        );
        await login(reader.page, 'leitor@laudi.test');
        await reader.page.goto(`${BASE}/biblioteca/qa-compra-checkout`, {
            waitUntil: 'domcontentloaded',
        });
        await reader.page.waitForSelector('h1');

        await check('livro: aviso do cupão com desconto e total', async () => {
            const text = await reader.page.locator('body').innerText();
            const prices = compact(text);
            assert(
                text.includes('Aplicar cupão de 20%'),
                'aviso do cupão ausente',
            );
            assert(
                prices.includes('Poupas4000Kz'),
                'desconto do cupão ausente',
            );
            assert(
                prices.includes('Total16000Kz'),
                'total com desconto ausente',
            );
            assert(
                await noOverflow(reader.page),
                'scroll horizontal a 1280 px',
            );
            assert(
                reader.pageErrors.length === 0,
                reader.pageErrors.join(' | '),
            );
            return '20%, 4.000 Kz de desconto, total 16.000 Kz';
        });

        await capture(reader.page, '01-livro-cupao-desktop.png');

        const couponToggle = reader.page
            .locator('input[type="checkbox"]')
            .first();

        await check('livro: desmarcar o cupão repõe o total', async () => {
            assert(
                await couponToggle.isChecked(),
                'cupão não vem marcado por defeito',
            );
            await couponToggle.uncheck();
            assert(!(await couponToggle.isChecked()), 'cupão continua marcado');

            const text = await reader.page.locator('body').innerText();
            const prices = compact(text);
            assert(text.includes('Sem cupão'), 'estado sem cupão ausente');
            assert(prices.includes('Total20000Kz'), 'total sem cupão ausente');
            return 'total sem cupão: 20.000 Kz';
        });

        await capture(reader.page, '02-livro-cupao-desmarcado.png');

        await couponToggle.check();

        await check('checkout: compra com o cupão cria o resumo', async () => {
            await Promise.all([
                reader.page.waitForURL(
                    (url) => url.pathname.startsWith('/compras/'),
                    {
                        waitUntil: 'domcontentloaded',
                    },
                ),
                reader.page
                    .getByRole('button', { name: 'Comprar' })
                    .first()
                    .click(),
            ]);

            await reader.page.waitForSelector('h1');

            const text = await reader.page.locator('body').innerText();
            const prices = compact(text);
            assert(
                text.includes('Desconto (cupão 20%)'),
                'desconto do cupão ausente na compra',
            );
            assert(prices.includes('−4000Kz'), 'valor do desconto ausente');
            assert(prices.includes('16000Kz'), 'preço final ausente');
            assert(
                text.includes('Submete o comprovativo até'),
                'prazo para o comprovativo ausente',
            );

            return 'desconto, preço final e prazo do comprovativo persistidos';
        });

        const purchaseUrl = new URL(reader.page.url()).pathname;
        await capture(reader.page, '03-compra-resumo-desktop.png');

        await reader.page.goto(`${BASE}/cupoes`, {
            waitUntil: 'domcontentloaded',
        });
        await reader.page.waitForSelector('h1');

        await check(
            'carteira: disponível, reservado, usado e expirado',
            async () => {
                const text = await reader.page.locator('body').innerText();
                for (const value of [
                    'Disponíveis',
                    'Reservados',
                    'Histórico',
                    'LM-QA-CARTEIRA-DISPONIVEL',
                    'LM-QA-CARTEIRA-RESERVADO',
                    'LM-QA-CARTEIRA-USADO',
                    'LM-QA-CARTEIRA-EXPIRADO',
                    'LM-QA-COMPRA-25',
                    'Disponível',
                    'Reservado',
                    'Usado',
                    'Expirado',
                    'Já tens este Ebook',
                ]) {
                    assert(text.includes(value), `texto em falta: ${value}`);
                }

                assert(
                    await noOverflow(reader.page),
                    'scroll horizontal a 1280 px',
                );
                return 'estados e códigos completos após a compra';
            },
        );

        await capture(reader.page, '04-carteira-desktop.png');
        await reader.context.close();

        const readerMobile = await newPage(
            browser,
            { width: 390, height: 844 },
            true,
        );
        await login(readerMobile.page, 'leitor@laudi.test');
        await readerMobile.page.goto(`${BASE}/cupoes`, {
            waitUntil: 'domcontentloaded',
        });
        await readerMobile.page.waitForSelector('h1');

        await check('carteira mobile: sem overflow', async () => {
            assert(
                await noOverflow(readerMobile.page),
                'scroll horizontal a 390 px',
            );
            return '390 px sem overflow';
        });

        await capture(readerMobile.page, '05-carteira-mobile.png');
        await readerMobile.context.close();

        const admin = await newPage(
            browser,
            { width: 1440, height: 1000 },
            false,
        );
        await login(admin.page, 'admin@laudi.test');

        const purchaseId = purchaseUrl.split('/').filter(Boolean).pop();
        await admin.page.goto(`${BASE}/painel/purchases/${purchaseId}`, {
            waitUntil: 'domcontentloaded',
        });
        await admin.page.waitForSelector('h1');

        await check('painel: percentagem e desconto sem código', async () => {
            const text = await admin.page.locator('body').innerText();
            assert(text.includes('Cupão aplicado'), 'campo do cupão ausente');
            assert(text.includes('20%'), 'percentagem do cupão ausente');
            assert(text.includes('4.000 Kz'), 'desconto ausente no painel');
            assert(
                text.includes('Comprovativo até'),
                'prazo do comprovativo ausente no painel',
            );
            assert(
                !text.includes('LM-QA-COMPRA-25'),
                'código do cupão exposto no painel',
            );
            return '20%, 4.000 Kz e prazo visíveis, código oculto';
        });

        await capture(admin.page, '06-painel-compra-desktop.png');
        await admin.context.close();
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
