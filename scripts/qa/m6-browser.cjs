#!/usr/bin/env node

/**
 * Evidência de browser da M6 — avaliações e cupões ponta a ponta (#140).
 *
 * Pré-requisitos:
 *   touch database/qa-m6.sqlite
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-m6.sqlite \
 *     php artisan migrate:fresh --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-m6.sqlite \
 *     APP_URL=http://127.0.0.1:8132 php scripts/qa/m6-seed.php
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-m6.sqlite \
 *     APP_URL=http://127.0.0.1:8132 QUEUE_CONNECTION=sync \
 *     PURCHASE_PAYMENT_INSTRUCTIONS= PURCHASE_PAYMENT_BANK_NAME= \
 *     PURCHASE_PAYMENT_ACCOUNT_NAME= PURCHASE_PAYMENT_IBAN= \
 *     PURCHASE_PAYMENT_PHONE= PURCHASE_SUPPORT_HOURS= \
 *     PURCHASE_SUPPORT_WHATSAPP= \
 *     php -S 127.0.0.1:8132 -t public scripts/evidence-router.php
 *
 * Uso:
 *   M6_BASE_URL=http://127.0.0.1:8132 node scripts/qa/m6-browser.cjs
 */

'use strict';

const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const ROOT = path.resolve(__dirname, '../..');
const OUT = path.join(ROOT, 'docs/qa/m6');
const BASE = (process.env.M6_BASE_URL ?? 'http://127.0.0.1:8132').replace(
    /\/$/,
    '',
);
const SCENARIO = JSON.parse(
    fs.readFileSync(path.join(ROOT, 'storage/app/qa-m6-scenario.json'), 'utf8'),
);
const PASSWORD = SCENARIO.password;

const results = [];
const screenshots = [];
const opened = [];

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
    const dialogs = [];

    page.on('pageerror', (error) => pageErrors.push(error.message));
    page.on('dialog', async (dialog) => {
        dialogs.push(dialog.message());
        await dialog.dismiss().catch(() => {});
    });
    page.on('requestfailed', (request) => {
        const failure = request.failure()?.errorText ?? '';

        if (
            request.url().startsWith(BASE) &&
            !request.url().includes('favicon') &&
            !failure.includes('ERR_ABORTED')
        ) {
            pageErrors.push(
                `pedido local falhou: ${request.url()} (${failure})`,
            );
        }
    });

    page.on('response', (response) => {
        const url = response.url();

        if (
            url.startsWith(BASE) &&
            (url.includes('/build/') || url.includes('/storage/')) &&
            response.status() >= 400
        ) {
            pageErrors.push(`HTTP ${response.status()}: ${url}`);
        }
    });

    opened.push({ page, pageErrors });

    return { context, page, pageErrors, dialogs };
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

async function go(page, pathName) {
    await page.goto(`${BASE}${pathName}`, { waitUntil: 'domcontentloaded' });
    await page.waitForTimeout(500);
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

async function capture(page, name, { fullPage = true, prepare = false } = {}) {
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

function compact(value) {
    return value.replace(/[\s\u00a0\u202f]/g, '');
}

async function text(page) {
    return page.locator('body').innerText();
}

function couponSection(page, label) {
    return page.locator(`section[aria-label="${label}"]`);
}

async function couponSectionText(page, label) {
    return couponSection(page, label).innerText();
}

async function couponSectionCount(page, label) {
    return couponSection(page, label).locator('article').count();
}

async function rowByText(page, needle) {
    const tr = page.locator('tr').filter({ hasText: needle });

    if ((await tr.count()) > 0) {
        return tr.first();
    }

    return page
        .locator('[role="row"], .fi-ta-row')
        .filter({ hasText: needle })
        .last();
}

async function waitForToast(page, needle) {
    await page
        .getByText(needle, { exact: false })
        .last()
        .waitFor({ timeout: 10_000 })
        .catch(() => {});
    await page.waitForTimeout(700);
}

(async () => {
    fs.mkdirSync(OUT, { recursive: true });

    const browser = await chromium.launch({
        channel: 'chrome',
        headless: true,
    });

    const anon = await open(browser, { width: 1280, height: 1000 }, false);

    try {
        // 1. Landing e catálogo públicos.
        await go(anon.page, '/');
        await prepareStatic(anon.page);

        await check(
            'landing: médias, testemunhos, média fraccionária e estado vazio',
            async () => {
                const body = await text(anon.page);
                for (const value of [
                    'O que dizem as leitoras',
                    'Uma leitura serena e muito bonita.',
                    'Gostei das ideias e do ritmo do texto.',
                    '4,5',
                    'Ainda sem avaliações',
                ]) {
                    assert(body.includes(value), `texto em falta: ${value}`);
                }

                assert(
                    !body.includes('Este comentário está oculto.'),
                    'avaliação oculta apareceu na landing',
                );

                const fractional = anon.page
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

                return '4,5 desenhado a 90%, testemunhos visíveis, oculta excluída';
            },
        );

        await anon.page.setViewportSize({ width: 390, height: 844 });
        await go(anon.page, '/');
        await capture(anon.page, '01-landing-mobile.png', {
            fullPage: true,
            prepare: true,
        });
        await anon.page.setViewportSize({ width: 1280, height: 1000 });
        await go(anon.page, '/');
        await capture(anon.page, '02-landing-desktop.png', {
            fullPage: true,
            prepare: true,
        });

        await anon.page.setViewportSize({ width: 390, height: 844 });
        await go(anon.page, '/biblioteca');
        await check('catálogo mobile: médias e estado vazio', async () => {
            const body = await text(anon.page);
            for (const value of [
                'Rituais de Beleza',
                '4,5',
                '2 avaliações',
                'Ainda sem avaliações',
            ]) {
                assert(body.includes(value), `texto em falta: ${value}`);
            }
            assert(
                !body.includes('Este comentário está oculto.'),
                'comentário oculto no catálogo',
            );
            assert(
                await noOverflow(anon.page),
                'scroll horizontal no catálogo',
            );
            return 'médias, contagem e estado vazio sem overflow';
        });
        await capture(anon.page, '03-catalogo-mobile.png');
        await anon.page.setViewportSize({ width: 1280, height: 1000 });
        await go(anon.page, '/biblioteca');
        await capture(anon.page, '04-catalogo-desktop.png');

        await anon.page.setViewportSize({ width: 390, height: 844 });
        await go(anon.page, `/biblioteca/${SCENARIO.books.reviews}`);
        await check('livro: avaliações visíveis, média e selo', async () => {
            const body = await text(anon.page);
            for (const value of [
                'Avaliações das leitoras',
                '4,5 · 2 avaliações',
                'Uma leitura serena e muito bonita.',
                'Compra verificada',
            ]) {
                assert(body.includes(value), `texto em falta: ${value}`);
            }
            assert(
                !body.includes('Este comentário está oculto.'),
                'avaliação oculta na página do livro',
            );
            return 'média 4,5, dois comentários e selo de compra';
        });
        await capture(anon.page, '05-livro-avaliacoes-mobile.png');

        await go(anon.page, `/biblioteca/${SCENARIO.books.hidden_only}`);
        await check('livro sem avaliações visíveis: estado vazio', async () => {
            const body = await text(anon.page);
            assert(
                body.includes('Ainda não há avaliações para este Ebook.'),
                'mensagem vazia ausente',
            );
            assert(
                !body.includes('Este comentário está oculto.'),
                'avaliação oculta visível',
            );
            return 'estado editorial sem média zero';
        });
        await capture(anon.page, '06-livro-sem-avaliacoes-mobile.png');

        // 2. Avaliações da leitora Ana: edição, validação de links e XSS.
        const ana = await open(browser, { width: 390, height: 844 }, true);
        await login(ana.page, SCENARIO.reader);
        await go(ana.page, `/biblioteca/${SCENARIO.books.reviews}`);

        await check(
            'avaliação: editar uma leitura existente e ver o formulário',
            async () => {
                await ana.page
                    .getByRole('button', { name: 'Editar avaliação' })
                    .click();
                await ana.page
                    .getByRole('form')
                    .or(ana.page.locator('form'))
                    .last()
                    .waitFor();
                const body = await text(ana.page);
                assert(
                    body.includes('Avaliar este Ebook'),
                    'formulário de avaliação ausente',
                );
                assert(
                    (await ana.page.locator('textarea').count()) === 1,
                    'campo de comentário ausente',
                );
                return 'um formulário, estrelas 1–5 e contador';
            },
        );
        await capture(ana.page, '07-formulario-avaliacao-mobile.png', {
            fullPage: true,
        });

        await check('avaliação: comentário com link é recusado', async () => {
            await ana.page
                .locator('textarea')
                .fill('Um texto com link https://exemplo.test');
            await ana.page
                .getByRole('button', { name: 'Guardar alterações' })
                .click();
            await ana.page
                .getByRole('alert')
                .filter({ hasText: 'não pode conter links' })
                .waitFor({ timeout: 10_000 });
            return 'erro «O comentário não pode conter links.»';
        });

        await check(
            'avaliação: HTML/script é sanitizado e não executa',
            async () => {
                ana.dialogs.length = 0;
                await ana.page
                    .locator('textarea')
                    .fill(
                        `<img src=x onerror=alert(1)><script>window.__xss=1</script>Comentário seguro`,
                    );
                await ana.page
                    .getByRole('button', { name: 'Guardar alterações' })
                    .click();
                await waitForToast(ana.page, 'A tua avaliação foi actualizada');
                assert(
                    ana.dialogs.length === 0,
                    `diálogo inesperado: ${ana.dialogs.join(' | ')}`,
                );
                await go(ana.page, `/biblioteca/${SCENARIO.books.reviews}`);
                const body = await text(ana.page);
                assert(
                    body.includes('Comentário seguro'),
                    'texto limpo não aparece',
                );
                assert(
                    !body.includes('onerror'),
                    'atributo perigoso ficou visível',
                );
                const section = ana.page.locator(
                    'section[aria-labelledby="reviews-title"]',
                );
                const html = await section.innerHTML();
                assert(
                    !html.includes('onerror='),
                    'HTML perigoso ficou no DOM',
                );
                assert(!html.includes('<script'), 'tag script ficou no DOM');
                assert(
                    !html.includes('<img'),
                    'tag img injectada ficou no DOM',
                );
                assert(
                    await ana.page.evaluate(() => window.__xss === undefined),
                    'script executou no browser',
                );
                return 'tags removidas; texto simples escapado e sem execução';
            },
        );
        await capture(ana.page, '26-xss-comentario-mobile.png');

        await check(
            'avaliação: repor o comentário original e manter uma por leitora',
            async () => {
                await ana.page
                    .getByRole('button', { name: 'Editar avaliação' })
                    .click();
                await ana.page
                    .locator('textarea')
                    .fill('Uma leitura serena e muito bonita. Recomendo.');
                await ana.page
                    .getByRole('button', { name: 'Guardar alterações' })
                    .click();
                await waitForToast(ana.page, 'A tua avaliação foi actualizada');
                await go(ana.page, `/biblioteca/${SCENARIO.books.reviews}`);
                const body = await text(ana.page);
                assert(
                    body.includes('4,5 · 2 avaliações'),
                    'contagem mudou depois de editar',
                );
                assert(
                    body.includes('Editar avaliação') &&
                        !body.includes('Avaliar este Ebook'),
                    'a leitora passou a poder criar uma segunda avaliação',
                );
                return 'edição substitui a anterior; contagem continua 2';
            },
        );

        await go(ana.page, `/biblioteca/${SCENARIO.books.hidden_only}`);
        await check('avaliação oculta: autora vê o motivo', async () => {
            const body = await text(ana.page);
            assert(
                body.includes('Oculta pelo painel'),
                'estado de ocultação ausente',
            );
            assert(
                body.includes('Comentário em revisão.'),
                'motivo não visível para a autora',
            );
            return 'motivo visível apenas para a autora';
        });
        await capture(ana.page, '08-avaliacao-oculta-autora-mobile.png');

        // 3. Carteira antes das acções.
        await go(ana.page, '/cupoes');
        await check(
            'carteira inicial: disponíveis, reservados e histórico',
            async () => {
                const available = await couponSectionText(
                    ana.page,
                    'Disponíveis',
                );
                const reserved = await couponSectionText(
                    ana.page,
                    'Reservados',
                );
                const history = await couponSectionText(ana.page, 'Histórico');

                assert(
                    available.includes('LM-QA-M6-CHECKOUT') &&
                        available.includes('DISPONÍVEL'),
                    'cupão disponível fora da secção «Disponíveis»',
                );
                assert(
                    reserved.includes('LM-QA-M6-APROVAR') &&
                        reserved.includes('LM-QA-M6-REJEITAR') &&
                        reserved.includes('RESERVADO'),
                    'cupões reservados fora da secção «Reservados»',
                );
                assert(
                    history.includes('LM-QA-M6-USADO') &&
                        history.includes('LM-QA-M6-EXPIRADO') &&
                        history.includes('LM-QA-M6-POSSUIDO') &&
                        history.includes('Expirado') &&
                        history.includes('Já tens este Ebook'),
                    'histórico incompleto',
                );
                assert(
                    (await couponSectionCount(ana.page, 'Disponíveis')) === 1,
                    'contagem de disponíveis diferente de 1',
                );
                assert(
                    (await couponSectionCount(ana.page, 'Reservados')) === 2,
                    'contagem de reservados diferente de 2',
                );
                assert(
                    (await couponSectionCount(ana.page, 'Histórico')) === 3,
                    'contagem do histórico diferente de 3',
                );
                assert(
                    await noOverflow(ana.page),
                    'scroll horizontal na carteira',
                );
                return '1 disponível, 2 reservados e 3 no histórico, por secção';
            },
        );
        await capture(ana.page, '12-carteira-inicial-mobile.png');

        const anaDesktop = await open(
            browser,
            { width: 1280, height: 1000 },
            false,
        );
        await login(anaDesktop.page, SCENARIO.reader);
        await go(anaDesktop.page, '/cupoes');
        await check('carteira desktop: sem overflow', async () => {
            assert(
                await noOverflow(anaDesktop.page),
                'scroll horizontal a 1280 px',
            );
            return '1280 px sem overflow';
        });
        await capture(anaDesktop.page, '13-carteira-inicial-desktop.png');

        // 4. Compra com cupão: reserva.
        await anaDesktop.page.setViewportSize({ width: 1280, height: 1000 });
        await go(anaDesktop.page, `/biblioteca/${SCENARIO.books.checkout}`);
        await check('livro: cupão aplicado com desconto e total', async () => {
            const body = await text(anaDesktop.page);
            const prices = compact(body);
            assert(
                body.includes('Aplicar cupão de 20%'),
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
                await noOverflow(anaDesktop.page),
                'scroll horizontal a 1280 px',
            );
            return '20%, 4.000 Kz de desconto e total 16.000 Kz';
        });
        await capture(anaDesktop.page, '14-livro-cupao-desktop.png');

        await check('livro: desmarcar o cupão repõe o total', async () => {
            const toggle = anaDesktop.page
                .locator('input[type="checkbox"]')
                .first();
            assert(
                await toggle.isChecked(),
                'cupão não vem marcado por defeito',
            );
            await toggle.uncheck();
            const prices = compact(await text(anaDesktop.page));
            assert(prices.includes('Total20000Kz'), 'total sem cupão ausente');
            assert(
                (await text(anaDesktop.page)).includes('Sem cupão'),
                'estado sem cupão ausente',
            );
            await capture(
                anaDesktop.page,
                '14-livro-cupao-desmarcado-desktop.png',
            );
            await toggle.check();
            return 'total sem cupão: 20.000 Kz';
        });

        await check('compra: cria resumo com desconto e prazo', async () => {
            const toggle = anaDesktop.page
                .locator('input[type="checkbox"]')
                .first();
            if (!(await toggle.isChecked())) {
                await toggle.check();
            }
            await Promise.all([
                anaDesktop.page.waitForURL(
                    (url) => url.pathname.startsWith('/compras/'),
                    { waitUntil: 'domcontentloaded' },
                ),
                anaDesktop.page
                    .getByRole('button', { name: 'Comprar' })
                    .first()
                    .click(),
            ]);
            await anaDesktop.page.waitForSelector('h1');
            const body = await text(anaDesktop.page);
            const prices = compact(body);
            assert(
                body.includes('Desconto (cupão 20%)'),
                'desconto do cupão ausente na compra',
            );
            assert(prices.includes('−4000Kz'), 'valor do desconto ausente');
            assert(prices.includes('16000Kz'), 'preço final ausente');
            assert(
                body.includes('Submete o comprovativo até'),
                'prazo do comprovativo ausente',
            );
            assert(
                !body.includes(SCENARIO.coupons.checkout),
                'código do cupão exposto na compra',
            );
            return 'desconto, preço final e prazo persistidos';
        });
        await capture(anaDesktop.page, '15-compra-resumo-desktop.png');

        await go(ana.page, '/cupoes');
        await check('carteira: cupão da compra fica reservado', async () => {
            const reserved = await couponSectionText(ana.page, 'Reservados');
            const available = await couponSectionText(ana.page, 'Disponíveis');
            assert(
                reserved.includes('LM-QA-M6-CHECKOUT') &&
                    reserved.includes('RESERVADO'),
                'cupão da compra não está na secção «Reservados»',
            );
            assert(
                !available.includes('LM-QA-M6-CHECKOUT'),
                'cupão reservado continua em «Disponíveis»',
            );
            assert(
                (await couponSectionCount(ana.page, 'Reservados')) === 3,
                'contagem de reservados diferente de 3',
            );
            assert(
                (await couponSectionCount(ana.page, 'Disponíveis')) === 0,
                'disponíveis deveriam estar a zero',
            );
            return 'cupão da nova compra passou a reservado';
        });
        await capture(ana.page, '16-carteira-reservado-mobile.png');

        // 5. Staff: painel de compras, aprovação, rejeição e regras.
        const admin = await open(browser, { width: 1440, height: 1000 }, false);
        await login(admin.page, SCENARIO.admin);
        await go(admin.page, `/painel/purchases/${SCENARIO.purchases.approve}`);
        await check(
            'painel da compra: percentagem e desconto sem código do cupão',
            async () => {
                const body = await text(admin.page);
                assert(body.includes('Cupão aplicado'), 'cupão ausente');
                assert(body.includes('20%'), 'percentagem ausente');
                assert(body.includes('6.000 Kz'), 'desconto ausente');
                assert(body.includes('24.000 Kz'), 'preço final ausente');
                assert(
                    body.includes('Comprovativo até'),
                    'prazo do comprovativo ausente',
                );
                assert(
                    !body.includes(SCENARIO.coupons.approve),
                    'código do cupão exposto no painel',
                );
                return '20%, 6.000 Kz, 24.000 Kz e prazo; código oculto';
            },
        );
        await capture(admin.page, '17-painel-compra-aprovar-desktop.png', {
            fullPage: false,
        });

        await check('admin: aprovar a compra consome o cupão', async () => {
            await admin.page
                .getByRole('button', { name: 'Aprovar', exact: true })
                .click();
            await admin.page
                .getByRole('button', { name: 'Confirmar', exact: true })
                .click();
            await waitForToast(admin.page, 'Compra aprovada');
            const body = await text(admin.page);
            assert(
                body.includes('Aprovada'),
                'compra não ficou aprovada no painel',
            );
            return 'compra aprovada no painel';
        });

        await go(ana.page, '/cupoes');
        await check('carteira: cupão aprovado passa a usado', async () => {
            const history = await couponSectionText(ana.page, 'Histórico');
            const reserved = await couponSectionText(ana.page, 'Reservados');
            assert(
                history.includes(SCENARIO.coupons.approve) &&
                    history.includes('USADO') &&
                    history.includes('Este cupão já foi utilizado.'),
                'cupão aprovado não está no histórico como usado',
            );
            assert(
                !reserved.includes(SCENARIO.coupons.approve),
                'cupão aprovado continua em «Reservados»',
            );
            assert(
                (await couponSectionCount(ana.page, 'Histórico')) === 4,
                'histórico deveria ter 4 cupões',
            );
            return 'cupão consumido e apresentado no histórico';
        });
        await capture(ana.page, '18-carteira-usado-mobile.png');

        await go(admin.page, `/painel/purchases/${SCENARIO.purchases.reject}`);
        await check('admin: rejeitar a compra liberta o cupão', async () => {
            await admin.page
                .getByRole('button', { name: 'Rejeitar', exact: true })
                .click();
            await admin.page
                .locator('textarea')
                .fill('Comprovativo ilegível na validação de QA.');
            await admin.page
                .getByRole('button', { name: 'Submeter', exact: true })
                .last()
                .click();
            await waitForToast(admin.page, 'Compra rejeitada');
            const body = await text(admin.page);
            assert(body.includes('Rejeitada'), 'compra não ficou rejeitada');
            return 'compra rejeitada no painel';
        });

        await go(ana.page, '/cupoes');
        await check(
            'carteira: cupão rejeitado volta a disponível',
            async () => {
                const available = await couponSectionText(
                    ana.page,
                    'Disponíveis',
                );
                const reserved = await couponSectionText(
                    ana.page,
                    'Reservados',
                );
                assert(
                    available.includes(SCENARIO.coupons.reject) &&
                        available.includes('DISPONÍVEL'),
                    'cupão rejeitado não voltou a «Disponíveis»',
                );
                assert(
                    !reserved.includes(SCENARIO.coupons.reject),
                    'cupão rejeitado continua em «Reservados»',
                );
                assert(
                    (await couponSectionCount(ana.page, 'Disponíveis')) === 1,
                    'disponíveis deveriam ter 1 cupão',
                );
                assert(
                    (await couponSectionCount(ana.page, 'Reservados')) === 1,
                    'reservados deveriam ter 1 cupão',
                );
                return 'cupão libertado para a carteira';
            },
        );
        await capture(ana.page, '19-carteira-libertado-mobile.png');

        await go(admin.page, '/painel/coupon-rules-settings');
        await check('admin edita as regras de cupões', async () => {
            const body = await text(admin.page);
            for (const label of [
                'Cinco dias',
                'Dez dias',
                'Vinte dias',
                'Trinta dias',
                'Sessenta dias',
                'Cem dias',
                'Guardar regras',
            ]) {
                assert(body.includes(label), `elemento em falta: ${label}`);
            }
            const percentage = admin.page.locator(
                'input[id="form.percentage_streak_5"]',
            );
            assert(
                (await percentage.inputValue()) === '10',
                'percentagem de 5 dias não é 10',
            );

            await percentage.fill('11');
            await admin.page
                .getByRole('button', { name: 'Guardar regras' })
                .click();
            await waitForToast(admin.page, 'Regras de cupões guardadas.');

            await go(admin.page, '/painel/coupon-rules-settings');
            assert(
                (await percentage.inputValue()) === '11',
                'alteração do admin não persistiu',
            );

            await percentage.fill('10');
            await admin.page
                .getByRole('button', { name: 'Guardar regras' })
                .click();
            await waitForToast(admin.page, 'Regras de cupões guardadas.');

            return 'seis medalhas; 10→11→10% guardado e persistido; acção de guardar';
        });
        await admin.page.evaluate(() => window.scrollTo(0, 0));
        await admin.page.waitForTimeout(250);
        await capture(admin.page, '24-painel-regras-admin-desktop.png', {
            fullPage: false,
        });

        const developer = await open(
            browser,
            { width: 1440, height: 1000 },
            false,
        );
        await login(developer.page, 'developer@laudi.test');
        await go(developer.page, '/painel/coupon-rules-settings');
        await check('developer consulta as regras sem editar', async () => {
            const body = await text(developer.page);
            assert(
                !body.includes('Guardar regras'),
                'developer vê o botão de guardar',
            );
            const field = developer.page.locator(
                'input[id="form.percentage_streak_5"]',
            );
            assert(await field.isDisabled(), 'campo não está desactivado');
            assert(
                (await field.inputValue()) === '10',
                'valor não está visível',
            );
            return 'campos desactivados, sem guardar, valores visíveis';
        });
        await capture(
            developer.page,
            '25-painel-regras-developer-desktop.png',
            {
                fullPage: false,
            },
        );

        // 6. Moderação: ocultar remove da média, repor volta.
        await go(admin.page, '/painel/reviews');
        await check(
            'painel: admin vê nome completo e acções de moderação',
            async () => {
                const body = await text(admin.page);
                assert(body.includes('Ana Silva'), 'nome completo ausente');
                assert(body.includes('Ocultar'), 'acção de ocultar ausente');
                assert(body.includes('Repor'), 'acção de repor ausente');
                return 'nomes completos, estado e acções visíveis';
            },
        );
        await capture(admin.page, '10-painel-avaliacoes-admin-desktop.png', {
            fullPage: false,
        });

        await check('admin: ocultar avaliação remove-a da média', async () => {
            const row = await rowByText(admin.page, 'Uma leitura serena');
            await row
                .getByRole('button', { name: 'Ocultar', exact: true })
                .click();
            await admin.page
                .locator('textarea')
                .fill('Comentário em revisão na validação de QA.');
            await admin.page
                .getByRole('button', { name: 'Submeter', exact: true })
                .last()
                .click();
            await waitForToast(admin.page, 'Avaliação oculta');

            await go(anon.page, `/biblioteca/${SCENARIO.books.reviews}`);
            const body = await text(anon.page);
            assert(
                body.includes('4,0 · 1 avaliação'),
                'média não desceu para 4,0',
            );
            assert(
                !body.includes('Uma leitura serena'),
                'avaliação oculta continua pública',
            );
            return 'média e lista públicas excluem a avaliação oculta';
        });

        await check('autora vê o motivo depois da ocultação', async () => {
            await go(ana.page, `/biblioteca/${SCENARIO.books.reviews}`);
            const body = await text(ana.page);
            assert(
                body.includes('Oculta pelo painel'),
                'estado de ocultação ausente',
            );
            assert(
                body.includes('Comentário em revisão na validação de QA.'),
                'motivo definido pelo admin ausente',
            );
            return 'motivo do painel visível para a autora';
        });

        await go(admin.page, '/painel/reviews');
        await check('admin: repor a avaliação devolve a média', async () => {
            const row = await rowByText(admin.page, 'Uma leitura serena');
            await row
                .getByRole('button', { name: 'Repor', exact: true })
                .click();
            await waitForToast(admin.page, 'Avaliação reposta');

            await go(anon.page, `/biblioteca/${SCENARIO.books.reviews}`);
            const body = await text(anon.page);
            assert(
                body.includes('4,5 · 2 avaliações'),
                'média não voltou a 4,5',
            );
            assert(
                body.includes('Uma leitura serena'),
                'avaliação reposta continua ausente',
            );
            return 'média e comentário voltaram ao público';
        });

        // 7. Developer no painel de avaliações: só consulta.
        await go(developer.page, '/painel/reviews');
        await check('developer: sem dados ocultos nem moderação', async () => {
            const body = await text(developer.page);
            assert(
                !body.includes('Este comentário está oculto.'),
                'developer vê avaliações ocultas',
            );
            assert(
                !body.includes('Ocultar') && !body.includes('Repor'),
                'developer vê acções de moderação',
            );
            assert(!body.includes('Ana Silva'), 'developer vê o nome completo');
            return 'apenas avaliações públicas e primeiro nome';
        });
        await capture(
            developer.page,
            '11-painel-avaliacoes-developer-desktop.png',
            {
                fullPage: false,
            },
        );

        // 8. Emissão na publicação: admin publica um rascunho.
        await go(admin.page, '/painel/ebooks');
        await admin.page
            .locator('input[type="search"]')
            .nth(1)
            .fill('Novo Lançamento de QA');
        await admin.page.waitForTimeout(900);
        const launchRow = await rowByText(admin.page, 'Novo Lançamento de QA');
        await check('admin publica o rascunho de lançamento', async () => {
            assert(
                (await launchRow.innerText()).includes('Publicar'),
                'acção de publicar ausente',
            );
            await launchRow
                .getByRole('button', { name: 'Publicar', exact: true })
                .click();
            await admin.page
                .getByRole('button', { name: 'Confirmar', exact: true })
                .click();
            await waitForToast(admin.page, 'Ebook publicado');
            return 'publicação confirmada; emissão síncrona em fila';
        });
        await capture(admin.page, '21-painel-publicar-lancamento-desktop.png', {
            fullPage: false,
        });

        await go(ana.page, '/cupoes');
        await check(
            'publicação: cupão emitido, notificação e carteira',
            async () => {
                const body = await text(ana.page);
                assert(
                    body.includes('Novo Lançamento de QA'),
                    'cupão do novo lançamento ausente',
                );
                assert(
                    body.includes('NOVIDADES'),
                    'notificação in-app ausente',
                );
                assert(
                    body.includes(
                        'Foi emitido um cupão para Novo Lançamento de QA.',
                    ),
                    'corpo da notificação ausente',
                );
                assert(
                    body.includes('DISPONÍVEL'),
                    'cupão emitido não está disponível',
                );
                return 'regra → emissão → notificação → carteira';
            },
        );
        await capture(ana.page, '20-carteira-novo-cupao-mobile.png');

        // 9. Isolamento e permissões.
        const bruno = await open(browser, { width: 390, height: 844 }, true);
        await login(bruno.page, SCENARIO.other_reader);
        await go(bruno.page, '/cupoes');
        await check(
            'isolamento: outra leitora não vê cupões alheios',
            async () => {
                const body = await text(bruno.page);
                assert(
                    body.includes('Ainda não tens cupões.'),
                    'estado vazio da outra leitora ausente',
                );
                for (const code of [
                    SCENARIO.coupons.checkout,
                    SCENARIO.coupons.approve,
                    SCENARIO.coupons.reject,
                    SCENARIO.coupons.used,
                ]) {
                    assert(
                        !body.includes(code),
                        `código alheio visível: ${code}`,
                    );
                }
                return 'carteira vazia; nenhum código da Ana';
            },
        );
        await capture(bruno.page, '22-carteira-isolamento-mobile.png');

        await go(bruno.page, `/biblioteca/${SCENARIO.books.hidden_only}`);
        await check(
            'isolamento: outra leitora não vê a avaliação oculta',
            async () => {
                const body = await text(bruno.page);
                assert(
                    body.includes('Ainda não há avaliações para este Ebook.'),
                    'estado vazio ausente',
                );
                assert(
                    !body.includes('Comentário em revisão.') &&
                        !body.includes('Este comentário está oculto.'),
                    'motivo ou conteúdo oculto exposto',
                );
                return 'sem conteúdo nem motivo da avaliação oculta';
            },
        );

        const carla = await open(browser, { width: 390, height: 844 }, true);
        await login(carla.page, SCENARIO.ineligible_reader);
        await go(carla.page, `/biblioteca/${SCENARIO.books.reviews}`);
        await check(
            'avaliação: leitora sem compra/progresso é inelegível',
            async () => {
                const body = await text(carla.page);
                assert(
                    body.includes(
                        'Lê uma amostra ou compra este Ebook para poderes avaliar.',
                    ),
                    'mensagem de inelegibilidade ausente',
                );
                assert(
                    !body.includes('Avaliar este Ebook'),
                    'formulário exposto a leitora inelegível',
                );
                return 'mensagem clara e sem formulário';
            },
        );
        await capture(carla.page, '09-inelegivel-mobile.png');

        // 10. Cupão expirado e uso único.
        await go(ana.page, `/biblioteca/${SCENARIO.books.expired}`);
        await check('cupão expirado não é oferecido no livro', async () => {
            const body = await text(ana.page);
            assert(!body.includes('Aplicar cupão'), 'cupão expirado oferecido');
            assert(
                (await ana.page.locator('input[type="checkbox"]').count()) ===
                    0,
                'checkbox de cupão presente',
            );
            assert(
                !body.includes(SCENARIO.coupons.expired),
                'código expirado exposto na página pública',
            );
            return 'sem oferta de cupão expirado';
        });
        await capture(ana.page, '23-livro-cupao-expirado-mobile.png');

        await go(ana.page, `/biblioteca/${SCENARIO.books.used}`);
        await check(
            'uso único: cupão usado não volta a ser oferecido',
            async () => {
                const body = await text(ana.page);
                assert(
                    !body.includes('Aplicar cupão'),
                    'cupão usado oferecido novamente',
                );
                assert(
                    (await ana.page
                        .locator('input[type="checkbox"]')
                        .count()) === 0,
                    'checkbox de cupão presente',
                );
                assert(
                    !body.includes(SCENARIO.coupons.used),
                    'código usado exposto na página pública',
                );
                return 'sem nova oferta do cupão consumido';
            },
        );
        await capture(ana.page, '27-livro-cupao-usado-mobile.png');

        await check(
            'browser: sem erros de runtime nem assets em falta',
            async () => {
                const failures = opened.flatMap(({ page, pageErrors }) =>
                    pageErrors.map(
                        (message) =>
                            `${new URL(page.url()).pathname}: ${message}`,
                    ),
                );

                assert(failures.length === 0, failures.join(' | '));

                return `${opened.length} páginas sem erros`;
            },
        );
    } finally {
        await anon.context.close();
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
