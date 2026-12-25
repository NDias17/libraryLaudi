#!/usr/bin/env node

/**
 * Evidência de browser da #194 — onboarding, breadcrumbs, motion e estados.
 *
 * Preparação:
 *   touch database/qa-onboarding.sqlite
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-onboarding.sqlite \
 *     php artisan migrate:fresh --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-onboarding.sqlite \
 *     php scripts/qa/onboarding-breadcrumbs-seed.php
 *   npm run build
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-onboarding.sqlite \
 *     APP_URL=http://127.0.0.1:8144 SESSION_DRIVER=file \
 *     php -S 127.0.0.1:8144 -t public scripts/evidence-router.php
 *
 * Execução:
 *   QA_BASE_URL=http://127.0.0.1:8144 node scripts/qa/onboarding-breadcrumbs-browser.cjs
 */

'use strict';

const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const ROOT = path.resolve(__dirname, '../..');
const OUT = path.join(ROOT, 'docs/qa/onboarding-breadcrumbs');
const BASE = (process.env.QA_BASE_URL ?? 'http://127.0.0.1:8144').replace(/\/$/, '');
const SCENARIO = JSON.parse(
    fs.readFileSync(path.join(ROOT, 'storage/app/qa-onboarding-scenario.json'), 'utf8'),
);
const PASSWORD = SCENARIO.palavra_passe;

const results = [];
const screenshots = [];

const MOBILE = {
    viewport: { width: 390, height: 844 },
    deviceScaleFactor: 2,
    isMobile: true,
    hasTouch: true,
};
const DESKTOP = {
    viewport: { width: 1280, height: 1000 },
    deviceScaleFactor: 1,
};

function assert(condition, message) {
    if (!condition) {
        throw new Error(message);
    }
}

async function check(name, fn) {
    try {
        const detail = await fn();
        results.push({ name, status: 'PASS', detail: detail ?? null });
        console.log(`PASS ${name}${detail ? ` — ${detail}` : ''}`);
    } catch (error) {
        results.push({ name, status: 'FAIL', detail: error.message });
        console.error(`FAIL ${name} — ${error.message}`);
    }
}

function chromePath() {
    if (process.env.CHROME_PATH) {
        return process.env.CHROME_PATH;
    }

    const cache = path.join(process.env.HOME ?? '', '.cache/ms-playwright');

    if (!fs.existsSync(cache)) {
        return undefined;
    }

    const candidates = fs
        .readdirSync(cache)
        .filter((name) => /^chromium-\d+$/.test(name))
        .sort()
        .reverse()
        .map((name) => path.join(cache, name, 'chrome-linux64', 'chrome'))
        .concat(
            fs
                .readdirSync(cache)
                .filter((name) => /^chromium-\d+$/.test(name))
                .sort()
                .reverse()
                .map((name) => path.join(cache, name, 'chrome-linux', 'chrome')),
        );

    return candidates.find((candidate) => fs.existsSync(candidate));
}

async function shot(page, file, fullPage = true) {
    await page.screenshot({ path: path.join(OUT, file), fullPage });
    screenshots.push(file);
}

async function login(page, email) {
    await page.context().clearCookies();
    await page.goto(`${BASE}/login`, {
        waitUntil: 'domcontentloaded',
        timeout: 120000,
    });
    await page.waitForSelector('#email', { state: 'visible' });
    await page.fill('#email', email);
    await page.fill('#password', PASSWORD);
    await page.waitForTimeout(300);
    await Promise.all([
        page.waitForURL(/\/dashboard/, { timeout: 30000 }),
        page.getByRole('button', { name: /^Entrar$/i }).click(),
    ]);
    await page.waitForLoadState('networkidle').catch(() => {});
}

async function openApp(page, url, text) {
    await page.goto(`${BASE}${url}`, {
        waitUntil: 'domcontentloaded',
        timeout: 120000,
    });

    if (text) {
        await page.waitForFunction(
            (needle) => document.body?.innerText?.toLowerCase().includes(needle.toLowerCase()),
            text,
            { timeout: 120000 },
        );
    }

    await page.waitForTimeout(500);
}

async function breadcrumbLabels(page, selector = 'nav[aria-label="Navegação estrutural"]') {
    const nav = page.locator(selector).first();
    await nav.waitFor({ state: 'visible', timeout: 30000 });

    return nav.locator('li').evaluateAll((items) =>
        items.map((item) => item.textContent.replace(/\s+/g, ' ').replace(/^\/\s*/, '').trim()),
    );
}

async function targetBox(locator, label) {
    const box = await locator.boundingBox();
    assert(box !== null, `${label}: alvo sem caixa visível`);

    const width = Math.round(box.width);
    const height = Math.round(box.height);

    assert(width >= 44 && height >= 44, `${label}: alvo ${width}×${height} px (mínimo 44×44)`);

    return `${label} ${width}×${height} px`;
}

(async () => {
    fs.mkdirSync(OUT, { recursive: true });

    const browser = await chromium.launch({
        headless: true,
        executablePath: chromePath(),
        args: ['--disable-dev-shm-usage'],
    });

    const readerContext = await browser.newContext(MOBILE);
    const reader = await readerContext.newPage();
    await login(reader, SCENARIO.contas.leitora);

    await check('Onboarding de leitora visível no dashboard', async () => {
        await openApp(reader, '/dashboard', 'Começa por aqui');

        const heading = await reader.getByRole('heading', { name: 'Começa por aqui' }).isVisible();
        const steps = await reader.locator('section[aria-labelledby] ol li').count();
        const dismiss = await reader
            .getByRole('button', { name: 'Fechar e não voltar a mostrar' })
            .isVisible();

        assert(heading, 'Título do onboarding não está visível');
        assert(steps === 4, `Passos esperados: 4; encontrados: ${steps}`);
        assert(dismiss, 'Botão de fechar não está visível');

        await shot(reader, '01-dashboard-onboarding-mobile.png');

        return '4 passos reais, botão acessível e ligação ao catálogo';
    });

    await check('Saltar para o conteúdo é o primeiro alvo de teclado', async () => {
        await reader.goto(`${BASE}/dashboard`, { waitUntil: 'domcontentloaded' });
        await reader.waitForSelector('h1');
        await reader.keyboard.press('Tab');

        const active = await reader.evaluate(() => ({
            text: document.activeElement?.textContent?.trim() ?? '',
            href: document.activeElement?.getAttribute('href') ?? '',
        }));

        assert(
            active.text === 'Saltar para o conteúdo' && active.href === '#conteudo',
            `Primeiro foco inesperado: ${JSON.stringify(active)}`,
        );

        await reader.keyboard.press('Enter');
        await reader.waitForTimeout(200);

        const hash = await reader.evaluate(() => window.location.hash);
        assert(hash === '#conteudo', `Hash inesperado: ${hash}`);

        return 'Tab foca «Saltar para o conteúdo» e Enter salta para #conteudo';
    });

    await check('Fechar onboarding de leitora persiste depois de recarregar', async () => {
        await openApp(reader, '/dashboard', 'Começa por aqui');

        const close = reader.getByRole('button', { name: 'Fechar e não voltar a mostrar' });
        await close.focus();
        const dismissed = reader.waitForResponse(
            (response) =>
                response.url().includes('/onboarding/reader-dashboard/dismiss') &&
                response.request().method() === 'POST',
        );
        await reader.keyboard.press('Enter');
        const response = await dismissed;
        assert(response.ok(), `Pedido de fecho falhou: ${response.status()}`);
        await reader
            .getByRole('heading', { name: 'Começa por aqui' })
            .waitFor({ state: 'hidden', timeout: 10000 });

        await reader.reload({ waitUntil: 'domcontentloaded' });
        await reader.waitForSelector('h1');
        await reader.waitForTimeout(400);

        const stillHidden = !(await reader
            .getByRole('heading', { name: 'Começa por aqui' })
            .isVisible()
            .catch(() => false));
        assert(stillHidden, 'Onboarding voltou a aparecer depois de recarregar');

        return 'Botão accionado com Enter; estado guardado no servidor';
    });

    await check('Breadcrumbs consistentes na área da conta', async () => {
        await openApp(reader, '/minha-biblioteca', 'A minha biblioteca');
        let labels = await breadcrumbLabels(reader);
        assert(
            JSON.stringify(labels) === JSON.stringify(['A minha conta', 'A minha biblioteca']),
            `Biblioteca: ${JSON.stringify(labels)}`,
        );

        const current = await reader
            .locator('nav[aria-label="Navegação estrutural"] [aria-current="page"]')
            .innerText();
        assert(current === 'A minha biblioteca', `aria-current inesperado: ${current}`);

        await shot(reader, '03-conta-biblioteca-breadcrumbs.png');

        await openApp(reader, '/notas', 'As minhas notas');
        labels = await breadcrumbLabels(reader);
        assert(
            JSON.stringify(labels) === JSON.stringify(['A minha conta', 'As minhas notas']),
            `Notas: ${JSON.stringify(labels)}`,
        );

        await openApp(reader, `/cupoes`);
        labels = await breadcrumbLabels(reader);
        assert(
            JSON.stringify(labels) === JSON.stringify(['A minha conta', 'Os meus cupões']),
            `Cupões: ${JSON.stringify(labels)}`,
        );

        await openApp(reader, '/profile');
        labels = await breadcrumbLabels(reader);
        assert(
            JSON.stringify(labels) === JSON.stringify(['A minha conta', 'Perfil']),
            `Perfil: ${JSON.stringify(labels)}`,
        );

        return 'Biblioteca, notas, cupões e perfil com item actual e ligação à conta';
    });

    await check('Alvos de toque têm pelo menos 44 px', async () => {
        await openApp(reader, '/minha-biblioteca', 'A minha biblioteca');
        const breadcrumbTarget = await targetBox(
            reader.locator('nav[aria-label="Navegação estrutural"] a').first(),
            'breadcrumb',
        );

        await openApp(reader, `/leitor/${SCENARIO.ebook.slug}/1`, 'Manual de QA');
        const tip = reader.locator('aside[aria-label="Dica do leitor"]');
        await tip.waitFor({ state: 'visible', timeout: 60000 });
        const tipCloseTarget = await targetBox(
            tip.getByRole('button', { name: 'Fechar dica do leitor' }),
            'fechar dica',
        );

        await openApp(reader, `/biblioteca/${SCENARIO.ebook.slug}`, 'Manual de QA');
        await reader
            .locator(
                'button[aria-label="Adicionar aos favoritos"], button[aria-label="Remover dos favoritos"]',
            )
            .first()
            .click();
        const toastClose = reader.getByRole('button', { name: 'Fechar aviso' });
        await toastClose.waitFor({ state: 'visible', timeout: 30000 });
        const toastTarget = await targetBox(toastClose, 'fechar aviso');
        await toastClose.click();
        await toastClose.waitFor({ state: 'hidden', timeout: 10000 });

        return `${breadcrumbTarget}; ${tipCloseTarget}; ${toastTarget}`;
    });

    await check('Dica contextual do leitor aparece e fecha-se ao interagir', async () => {
        await openApp(reader, `/leitor/${SCENARIO.ebook.slug}/1`, 'Manual de QA');
        const tip = reader.locator('aside[aria-label="Dica do leitor"]');
        await tip.waitFor({ state: 'visible', timeout: 60000 });
        await shot(reader, '04-leitor-dica.png');

        await reader.keyboard.press('ArrowRight');
        await reader.waitForFunction(() => window.location.pathname.endsWith('/2'), null, {
            timeout: 30000,
        });
        await reader.waitForTimeout(300);

        const hidden = !(await tip.isVisible().catch(() => false));
        assert(hidden, 'Dica continua visível depois de virar a página');

        await reader.keyboard.press('ArrowLeft');
        await reader.waitForFunction(() => window.location.pathname.endsWith('/1'), null, {
            timeout: 30000,
        });

        return 'Setas do teclado viram a página e escondem a dica';
    });

    await check('Fecho explícito da dica do leitor persiste', async () => {
        await reader.reload({ waitUntil: 'domcontentloaded' });
        const tip = reader.locator('aside[aria-label="Dica do leitor"]');
        await tip.waitFor({ state: 'visible', timeout: 60000 });

        const dismissed = reader.waitForResponse(
            (response) =>
                response.url().includes('/onboarding/reader-tips/dismiss') &&
                response.request().method() === 'POST',
        );
        await tip.getByRole('button', { name: 'Fechar dica do leitor' }).click();
        const response = await dismissed;
        assert(response.ok(), `Pedido de fecho da dica falhou: ${response.status()}`);
        await tip.waitFor({ state: 'hidden', timeout: 10000 });

        await reader.reload({ waitUntil: 'domcontentloaded' });
        await reader.waitForSelector('.reader-root');
        await reader.waitForTimeout(600);
        assert(
            !(await tip.isVisible().catch(() => false)),
            'Dica voltou a aparecer depois de recarregar',
        );

        return 'Dica fechada com botão e persistida no servidor';
    });

    await check('Movimento reduzido desliga animações e transições', async () => {
        const reducedContext = await browser.newContext({
            ...MOBILE,
            reducedMotion: 'reduce',
        });
        const reducedPage = await reducedContext.newPage();
        await login(reducedPage, SCENARIO.contas.leitora_movimento_reduzido);
        await openApp(reducedPage, '/dashboard', 'Começa por aqui');

        const motion = await reducedPage.evaluate(() => {
            const enter = document.querySelector('.lm-enter');
            const onboarding = document.querySelector('section[aria-labelledby]');
            const button = document.querySelector('button');
            return {
                enterAnimation: enter ? getComputedStyle(enter).animationName : null,
                onboardingAnimation: onboarding ? getComputedStyle(onboarding).animationName : null,
                buttonTransition: button ? getComputedStyle(button).transitionDuration : null,
            };
        });

        assert(motion.enterAnimation === 'none', `lm-enter anima: ${motion.enterAnimation}`);
        assert(
            motion.onboardingAnimation === 'none',
            `onboarding anima: ${motion.onboardingAnimation}`,
        );
        assert(
            motion.buttonTransition === '0s',
            `transição do botão: ${motion.buttonTransition}`,
        );

        await shot(reducedPage, '08-reduced-motion.png');
        await reducedContext.close();

        return JSON.stringify(motion);
    });

    await readerContext.close();

    const adminContext = await browser.newContext(DESKTOP);
    const admin = await adminContext.newPage();
    await login(admin, SCENARIO.contas.admin);

    await check('Onboarding de admin mostra upload → publicar → compras', async () => {
        await openApp(admin, '/painel', 'Primeiros passos no painel');
        const text = await admin.locator('section[aria-labelledby="staff-onboarding-title"]').innerText();

        assert(text.includes('Carregar um Ebook'), 'Passo de upload ausente');
        assert(text.includes('Publicar'), 'Passo de publicação ausente');
        assert(text.includes('Validar compras'), 'Passo de validação de compras ausente');
        await shot(admin, '05-painel-onboarding-admin.png');

        return 'Três passos reais visíveis no painel';
    });

    await check('Onboarding de admin fecha e persiste', async () => {
        const section = admin.locator('section[aria-labelledby="staff-onboarding-title"]');
        const close = admin.getByRole('button', { name: 'Fechar e não voltar a mostrar' });
        await close.focus();
        await admin.keyboard.press('Enter');
        await section.waitFor({ state: 'hidden', timeout: 10000 });

        await openApp(admin, '/painel', 'Laudi Maison');
        await admin.waitForTimeout(500);
        await section.waitFor({ state: 'hidden', timeout: 10000 });

        return 'Fechado com teclado e persistido no servidor';
    });

    await check('Breadcrumbs do painel nas páginas aninhadas e escondidos nas listas', async () => {
        await openApp(admin, '/painel/ebooks', 'Ebooks');
        let breadcrumbs = await admin.locator('nav.fi-breadcrumbs').count();
        assert(breadcrumbs === 0, 'A lista de Ebooks mostra breadcrumbs');

        await openApp(admin, '/painel/ebooks/create', 'Novo Ebook');
        let text = await admin.locator('nav.fi-breadcrumbs').innerText();
        assert(
            /Painel[\s\S]*Ebooks[\s\S]*Novo Ebook/.test(text),
            `Breadcrumb de criação inesperado: ${text}`,
        );
        await shot(admin, '06-painel-breadcrumbs-novo-ebook.png');

        await openApp(admin, `/painel/ebooks/${SCENARIO.ebook.slug}/edit`, 'Editar Ebook');
        text = await admin.locator('nav.fi-breadcrumbs').innerText();
        assert(
            text.includes('Painel') &&
                text.includes('Ebooks') &&
                text.includes(SCENARIO.ebook.titulo) &&
                text.includes('Editar Ebook'),
            `Breadcrumb de edição inesperado: ${text}`,
        );

        await openApp(admin, '/painel/purchases', 'Compras');
        breadcrumbs = await admin.locator('nav.fi-breadcrumbs').count();
        assert(breadcrumbs === 0, 'A lista de Compras mostra breadcrumbs');

        await openApp(
            admin,
            `/painel/purchases/${SCENARIO.compra_detalhe.id}`,
            SCENARIO.compra_detalhe.referencia,
        );
        text = await admin.locator('nav.fi-breadcrumbs').innerText();
        assert(
            text.includes('Painel') &&
                text.includes('Compras') &&
                text.includes(SCENARIO.compra_detalhe.referencia),
            `Breadcrumb de compra inesperado: ${text}`,
        );
        await shot(admin, '07-painel-breadcrumbs-compra.png');

        return 'Criar/editar Ebook e detalhe de compra com trilho; listas limpas';
    });

    await check('Dica do leitor persiste para staff', async () => {
        await openApp(admin, `/leitor/${SCENARIO.ebook.slug}/1`, 'Manual de QA');
        const tip = admin.locator('aside[aria-label="Dica do leitor"]');
        await tip.waitFor({ state: 'visible', timeout: 60000 });

        const dismissed = admin.waitForResponse(
            (response) =>
                response.url().includes('/onboarding/reader-tips/dismiss') &&
                response.request().method() === 'POST',
        );
        await tip.getByRole('button', { name: 'Fechar dica do leitor' }).click();
        const response = await dismissed;
        assert(response.ok(), `Pedido de fecho da dica falhou: ${response.status()}`);
        await tip.waitFor({ state: 'hidden', timeout: 10000 });

        await admin.reload({ waitUntil: 'domcontentloaded' });
        await admin.waitForSelector('.reader-root');
        await admin.waitForTimeout(600);
        assert(
            !(await tip.isVisible().catch(() => false)),
            'Dica voltou a aparecer para staff depois de recarregar',
        );

        return 'Admin fechou a dica e o estado persistiu no servidor';
    });

    await adminContext.close();

    const devContext = await browser.newContext(DESKTOP);
    const dev = await devContext.newPage();
    await login(dev, SCENARIO.contas.developer);

    await check('Onboarding do developer não menciona nem liga a compras', async () => {
        await openApp(dev, '/painel', 'Primeiros passos técnicos');
        const section = dev.locator('section[aria-labelledby="staff-onboarding-title"]');
        const text = await section.innerText();
        const hrefs = await section.locator('a').evaluateAll((links) =>
            links.map((link) => link.getAttribute('href') ?? ''),
        );

        assert(!/compra/i.test(text), `Texto do developer menciona compras: ${text}`);
        assert(
            hrefs.every((href) => !/purchases|compras/i.test(href)),
            `Ligação a compras no onboarding do developer: ${JSON.stringify(hrefs)}`,
        );
        await shot(dev, '09-painel-onboarding-developer.png');

        return 'Só passos de PDF/publicação; sem texto nem ligações de compras';
    });

    await devContext.close();
    await browser.close();

    const failures = results.filter((item) => item.status === 'FAIL').length;
    const report = {
        gerado_em: new Date().toISOString(),
        base: BASE,
        cenarios: results,
        capturas: screenshots,
        resumo: { total: results.length, falhas: failures },
    };

    fs.writeFileSync(
        path.join(OUT, 'resultados-browser.json'),
        `${JSON.stringify(report, null, 2)}\n`,
    );

    console.log(`\n${results.length - failures}/${results.length} cenários PASS`);
    if (failures > 0) {
        process.exit(1);
    }
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
