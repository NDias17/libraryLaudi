#!/usr/bin/env node

/**
 * Evidência de browser da #138 — regras, carteira e dashboard.
 *
 * Pré-requisitos:
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa.sqlite \
 *     php artisan migrate --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa.sqlite \
 *     php scripts/qa/coupons-seed.php
 *   APP_URL=http://127.0.0.1:8127 DB_DATABASE=database/qa.sqlite \
 *     php artisan serve --host=127.0.0.1 --port=8127
 *
 * Uso:
 *   M6_BASE_URL=http://127.0.0.1:8127 node scripts/qa/coupons-browser.cjs
 */

'use strict';

const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const ROOT = path.resolve(__dirname, '../..');
const OUT = path.join(ROOT, 'docs/qa/cupoes');
const BASE = (process.env.M6_BASE_URL ?? 'http://127.0.0.1:8127').replace(/\/$/, '');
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

(async () => {
    fs.mkdirSync(OUT, { recursive: true });

    const browser = await chromium.launch({ channel: 'chrome', headless: true });

    try {
        const admin = await newPage(browser, { width: 1440, height: 1000 }, false);
        await login(admin.page, 'admin@laudi.test');
        await admin.page.goto(`${BASE}/painel/coupon-rules-settings`, {
            waitUntil: 'domcontentloaded',
        });
        await admin.page.waitForSelector('h1');

        await check('regras admin: seis medalhas e valores guardados', async () => {
            const text = await admin.page.locator('body').innerText();
            for (const label of ['Cinco dias', 'Dez dias', 'Vinte dias', 'Trinta dias', 'Sessenta dias', 'Cem dias']) {
                assert(text.includes(label), `medalha em falta: ${label}`);
            }
            assert(text.includes('Guardar regras'), 'botão de guardar ausente');
            const percentage = admin.page.locator(
                'input[id="form.percentage_streak_5"]',
            );
            assert((await percentage.inputValue()) === '10', 'percentagem 5 dias não é 10');
            const days = admin.page.locator('input[id="form.valid_days_streak_5"]');
            assert((await days.inputValue()) === '30', 'dias 5 dias não são 30');

            return '6 medalhas, 10%/30 dias, guardar visível';
        });

        await check('regras admin: sem overflow e sem erros de página', async () => {
            assert(await noOverflow(admin.page), 'scroll horizontal no painel');
            assert(admin.pageErrors.length === 0, admin.pageErrors.join(' | '));
            return '1440 px sem overflow';
        });

        await capture(admin.page, '01-regras-admin-desktop.png');

        await admin.page.goto(`${BASE}/painel/ebooks`, {
            waitUntil: 'domcontentloaded',
        });
        await admin.page.waitForTimeout(800);
        await admin.page
            .locator('input[type="search"]')
            .nth(1)
            .fill('Ebook Legado por Classificar');
        await admin.page.waitForTimeout(800);

        await check('ebook legado: classificação manual no painel', async () => {
            const text = await admin.page.locator('body').innerText();
            assert(text.includes('Por classificar'), 'estado «Por classificar» ausente');
            assert(
                text.includes('Classificar para cupões'),
                'acção de classificação ausente',
            );
            return 'badge e acção visíveis';
        });

        await capture(admin.page, '09-ebook-legado-por-classificar.png');

        await admin.page.getByText('Classificar para cupões').first().click();
        await admin.page.waitForSelector('text=Classificar Ebook legado');
        await admin.page.waitForTimeout(700);
        await capture(admin.page, '10-classificar-legado.png', {
            fullPage: false,
        });
        await admin.page.getByRole('button', { name: 'Cancelar' }).click();

        await admin.context.close();

        const adminMobile = await newPage(browser, { width: 390, height: 844 }, true);
        await login(adminMobile.page, 'admin@laudi.test');
        await adminMobile.page.goto(`${BASE}/painel/coupon-rules-settings`, {
            waitUntil: 'domcontentloaded',
        });
        await adminMobile.page.waitForSelector('h1');
        await check('regras admin: mobile sem overflow', async () => {
            assert(await noOverflow(adminMobile.page), 'scroll horizontal a 390 px');
            return '390 px sem overflow';
        });
        await capture(adminMobile.page, '02-regras-admin-mobile.png');
        await adminMobile.context.close();

        const developer = await newPage(browser, { width: 1440, height: 1000 }, false);
        await login(developer.page, 'developer@laudi.test');
        await developer.page.goto(`${BASE}/painel/coupon-rules-settings`, {
            waitUntil: 'domcontentloaded',
        });
        await developer.page.waitForSelector('h1');

        await check('regras developer: só consulta', async () => {
            const text = await developer.page.locator('body').innerText();
            assert(!text.includes('Guardar regras'), 'developer vê o botão de guardar');

            const field = developer.page.locator(
                'input[id="form.percentage_streak_5"]',
            );
            assert(await field.isDisabled(), 'campo não está desactivado');
            assert(
                (await field.inputValue()) === '10',
                'valor da regra não está visível ao developer',
            );

            return 'campos desactivados, sem guardar, valores visíveis';
        });

        await capture(developer.page, '03-regras-developer-desktop.png');
        await developer.context.close();

        const reader = await newPage(browser, { width: 390, height: 844 }, true);
        await login(reader.page, 'leitor@laudi.test');
        await reader.page.goto(`${BASE}/cupoes`, { waitUntil: 'domcontentloaded' });
        await reader.page.waitForSelector('h1');

        await check('carteira mobile: estados, códigos e notificação', async () => {
            const text = (
                await reader.page.locator('body').innerText()
            ).toLowerCase();
            for (const value of [
                'Disponíveis',
                'Reservados',
                'Histórico',
                'Novidades',
                'LM-QA-DISPONIVEL',
                'LM-QA-RESERVADO',
                'LM-QA-USADO',
                'LM-QA-EXPIRADO',
                'Disponível',
                'Reservado',
                'Usado',
                'Expirado',
                'Já tens este Ebook',
            ]) {
                assert(
                    text.includes(value.toLowerCase()),
                    `texto em falta: ${value}`,
                );
            }

            assert(await noOverflow(reader.page), 'scroll horizontal na carteira');
            return 'estados completos e inbox visível';
        });

        await capture(reader.page, '04-carteira-mobile.png');
        await reader.context.close();

        const readerDesktop = await newPage(browser, { width: 1280, height: 1000 }, false);
        await login(readerDesktop.page, 'leitor@laudi.test');
        await readerDesktop.page.goto(`${BASE}/cupoes`, { waitUntil: 'domcontentloaded' });
        await readerDesktop.page.waitForSelector('h1');
        await check('carteira desktop: sem overflow', async () => {
            assert(await noOverflow(readerDesktop.page), 'scroll horizontal a 1280 px');
            return '1280 px sem overflow';
        });
        await capture(readerDesktop.page, '05-carteira-desktop.png');
        await readerDesktop.context.close();

        const dashboard = await newPage(browser, { width: 390, height: 844 }, true);
        await login(dashboard.page, 'leitor@laudi.test');
        await dashboard.page.goto(`${BASE}/dashboard`, { waitUntil: 'domcontentloaded' });
        await dashboard.page.waitForSelector('h1');

        await check('dashboard: cartão de cupões', async () => {
            const text = await dashboard.page.locator('body').innerText();
            assert(text.includes('Os meus cupões'), 'cartão de cupões ausente');
            assert(text.includes('Ver cupões'), 'CTA de cupões ausente');
            return 'cartão e CTA visíveis';
        });

        await capture(dashboard.page, '06-dashboard-cupoes-mobile.png');
        await dashboard.context.close();

        const dashboardDesktop = await newPage(browser, { width: 1280, height: 1000 }, false);
        await login(dashboardDesktop.page, 'leitor@laudi.test');
        await dashboardDesktop.page.goto(`${BASE}/dashboard`, { waitUntil: 'domcontentloaded' });
        await dashboardDesktop.page.waitForSelector('h1');
        await capture(dashboardDesktop.page, '07-dashboard-cupoes-desktop.png');
        await dashboardDesktop.context.close();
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
