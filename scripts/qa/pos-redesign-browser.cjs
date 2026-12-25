#!/usr/bin/env node
'use strict';

/**
 * Validação de browser da #196 — regressão funcional, acessibilidade e visual pós-redesign.
 *
 * Pré-requisitos, na raiz do repositório:
 *   npm run build
 *   npm install --no-save playwright axe-core
 *   node bootstrap/ssr/ssr.js
 *   APP_ENV=local APP_URL=http://127.0.0.1:8196 \
 *     DB_CONNECTION=sqlite DB_DATABASE="$PWD/database/qa-pos-redesign.sqlite" \
 *     CACHE_STORE=file SESSION_DRIVER=file \
 *     php -S 127.0.0.1:8196 -t public scripts/evidence-router.php
 *
 * Uso:
 *   node scripts/qa/pos-redesign-browser.cjs
 */

const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const ROOT = path.resolve(__dirname, '../..');
const BASE = (process.env.QA_BASE_URL ?? 'http://127.0.0.1:8196').replace(/\/$/, '');
const DB = process.env.QA_DB ?? path.join(ROOT, 'database/qa-pos-redesign.sqlite');
const OUT = path.join(ROOT, 'docs/qa/pos-redesign');
const PASSWORD = 'qa-password';
const EXECUTABLE = process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE;

fs.mkdirSync(OUT, { recursive: true });

const axePath = path.join(ROOT, 'node_modules/axe-core/axe.min.js');
const axeSource = fs.existsSync(axePath) ? fs.readFileSync(axePath, 'utf8') : null;

const checks = [];
const screenshots = [];
const axeSummary = [];

function normalise(value) {
    return value.replace(/\u00a0/g, ' ');
}

function check(name, condition, detail = '') {
    const status = condition ? 'PASS' : 'FAIL';
    checks.push({ name, status, detail });
    const suffix = detail ? ' — ' + detail : '';
    if (condition) {
        console.log('PASS ' + name + suffix);
    } else {
        console.error('FAIL ' + name + suffix);
    }
}

function seed(state) {
    const raw = execFileSync('php', ['scripts/qa/pos-redesign-seed.php', state], {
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
        stdio: ['ignore', 'pipe', 'pipe'],
    }).toString('utf8').trim();
    return JSON.parse(raw);
}

async function openContext(browser, device, options = {}) {
    const viewport = device === 'mobile'
        ? { width: 390, height: 844 }
        : { width: 1280, height: 900 };
    return browser.newContext({
        viewport,
        deviceScaleFactor: 1,
        locale: 'pt-PT',
        reducedMotion: options.reducedMotion ?? 'reduce',
    });
}

async function go(page, url) {
    const response = await page.goto(BASE + url, { waitUntil: 'networkidle' });
    await page.waitForTimeout(150);
    return response;
}

async function bodyText(page) {
    return normalise(await page.locator('body').innerText());
}

async function capture(page, name, options = {}) {
    const fullPage = options.fullPage ?? true;
    await page.screenshot({ path: path.join(OUT, name), fullPage });
    screenshots.push(name);
}

async function checkNoOverflow(page, label) {
    const metrics = await page.evaluate(() => ({
        scrollWidth: document.documentElement.scrollWidth,
        innerWidth: window.innerWidth,
    }));
    check(
        'overflow ' + label + ': sem scroll horizontal em ' + metrics.innerWidth + 'px',
        metrics.scrollWidth <= metrics.innerWidth + 1,
        'scrollWidth=' + metrics.scrollWidth + ', innerWidth=' + metrics.innerWidth,
    );
}

async function runAxe(page, label) {
    if (axeSource === null) {
        check('axe ' + label + ': axe-core disponível', false);
        return;
    }
    await page.addScriptTag({ content: axeSource });
    const result = await page.evaluate(async () => {
        const axeResult = await window.axe.run(document, {
            runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] },
        });
        return axeResult.violations.map((v) => ({
            id: v.id,
            impact: v.impact,
            help: v.help,
            nodes: v.nodes.map((n) => ({ target: n.target, summary: n.failureSummary })),
        }));
    });
    axeSummary.push({ page: label, violations: result });
    check(
        'axe ' + label + ': sem violações WCAG A/AA',
        result.length === 0,
        result.map((item) => item.id + ' (' + item.impact + ')').join(', '),
    );
}

async function loginFrontend(page, email) {
    await go(page, '/login');
    await page.locator('input[type="email"], input[name="email"]').first().fill(email);
    await page.locator('input[type="password"], input[name="password"]').first().fill(PASSWORD);
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        page.locator('form button').last().click(),
    ]);
    await page.waitForTimeout(150);
}

async function loginFilament(page, email) {
    await go(page, '/painel/login');
    await page.locator('input[type="email"]').first().fill(email);
    await page.locator('input[type="password"]').first().fill(PASSWORD);
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle' }),
        page.locator('button[type="submit"]').first().click(),
    ]);
    await page.waitForTimeout(250);
}

async function main() {
    const seeded = seed('base');
    const launchOptions = EXECUTABLE
        ? { executablePath: EXECUTABLE, args: ['--no-sandbox'] }
        : { args: ['--no-sandbox'] };
    const browser = await chromium.launch(launchOptions);

    try {
        // 1. VISITANTE — Páginas públicas, degustação, legais, 404/403, auth
        {
            const ctxDesktop = await openContext(browser, 'desktop');
            const page = await ctxDesktop.newPage();

            const homeRes = await go(page, '/');
            check('visitante: landing desktop 200', homeRes && homeRes.status() === 200);
            const homeText = await bodyText(page);
            check('visitante: landing mostra livro publicado', homeText.includes('A Luz Antes do Espelho'));
            check('visitante: landing oculta rascunho', !homeText.includes('Rascunho Interno QA'));

            await capture(page, '01-landing-desktop.png');

            await page.keyboard.press('Tab');
            const activeInfo = await page.evaluate(() => {
                const el = document.activeElement;
                return el ? { tag: el.tagName, href: el.getAttribute('href'), text: el.textContent ? el.textContent.trim() : '' } : null;
            });
            check(
                'a11y: skip link focado no primeiro Tab',
                Boolean(activeInfo && activeInfo.href && activeInfo.href.startsWith('#')),
                JSON.stringify(activeInfo),
            );

            await runAxe(page, 'landing-desktop');

            const catRes = await go(page, '/biblioteca');
            check('visitante: catálogo 200', catRes && catRes.status() === 200);
            const catText = await bodyText(page);
            check('visitante: catálogo lista publicados e oculta rascunho',
                catText.includes('A Luz Antes do Espelho') && !catText.includes('Rascunho Interno QA'));
            await runAxe(page, 'catalogo-desktop');

            const showRes = await go(page, '/biblioteca/' + seeded.ebook1_slug);
            check('visitante: detalhe do livro 200', showRes && showRes.status() === 200);
            await runAxe(page, 'livro-detalhe-desktop');

            const previewRes = await go(page, '/leitor/' + seeded.ebook1_slug + '/1');
            check('visitante: degustação página 1 devolve 200', previewRes && previewRes.status() === 200);

            const lockedRes = await go(page, '/leitor/' + seeded.ebook1_slug + '/paginas/5');
            check('visitante: página fora da degustação devolve 403', lockedRes && lockedRes.status() === 403);
            await runAxe(page, '403-degustacao-desktop');

            const termsRes = await go(page, '/termos');
            const privRes = await go(page, '/privacidade');
            check('visitante: termos e privacidade devolvem 200',
                Boolean(termsRes && termsRes.status() === 200 && privRes && privRes.status() === 200));

            const notFoundRes = await go(page, '/pagina-inexistente-qa-196');
            check('visitante: rota inexistente devolve 404', notFoundRes && notFoundRes.status() === 404);
            await runAxe(page, '404-desktop');

            for (const route of ['/dashboard', '/minha-biblioteca', '/notas', '/cupoes', '/painel']) {
                await go(page, route);
                const finalPath = new URL(page.url()).pathname;
                check('visitante: ' + route + ' redireciona para login', finalPath.includes('login'), finalPath);
            }

            await go(page, '/login');
            await runAxe(page, 'login-desktop');
            await page.locator('input[type="email"]').first().fill('leitor@qa.test');
            await page.locator('input[type="password"]').first().fill('senha-errada');
            await page.locator('form button').last().click();
            await page.waitForTimeout(500);
            const loginErrText = await bodyText(page);
            check('visitante: erro de login apresentado',
                loginErrText.includes('não estão') || loginErrText.includes('credenciais'),
                loginErrText.slice(0, 120));

            await ctxDesktop.close();
        }

        // Visitante mobile (390x844) + reduced motion + touch targets
        {
            const ctxMobile = await openContext(browser, 'mobile', { reducedMotion: 'reduce' });
            const page = await ctxMobile.newPage();

            await go(page, '/');
            await checkNoOverflow(page, 'landing-mobile');
            await runAxe(page, 'landing-mobile');

            const reducedMotionActive = await page.evaluate(() =>
                window.matchMedia('(prefers-reduced-motion: reduce)').matches,
            );
            check('a11y: prefers-reduced-motion: reduce detetado', reducedMotionActive);

            const motionUnderReduce = await page.evaluate(() => {
                const toSeconds = (value) =>
                    String(value)
                        .split(',')
                        .map((part) => {
                            const text = part.trim();
                            if (text.endsWith('ms')) return parseFloat(text) / 1000;
                            if (text.endsWith('s')) return parseFloat(text);
                            return 0;
                        })
                        .reduce((max, n) => Math.max(max, Number.isFinite(n) ? n : 0), 0);

                const long = [];
                for (const el of document.querySelectorAll('*')) {
                    const style = getComputedStyle(el);
                    const animation = toSeconds(style.animationDuration);
                    const transition = toSeconds(style.transitionDuration);
                    if (animation > 0.01 || transition > 0.01) {
                        long.push({
                            tag: el.tagName,
                            className: String(el.className || '').slice(0, 80),
                            animationDuration: style.animationDuration,
                            transitionDuration: style.transitionDuration,
                        });
                    }
                }
                return { sampled: document.querySelectorAll('*').length, long: long.slice(0, 8), longCount: long.length };
            });
            check(
                'a11y: animationDuration e transitionDuration <= 0.01s com reduced motion',
                motionUnderReduce.longCount === 0,
                'amostra=' + motionUnderReduce.sampled + ', longos=' + motionUnderReduce.longCount + ' ' + JSON.stringify(motionUnderReduce.long),
            );

            const motionCtx = await browser.newContext({
                viewport: { width: 390, height: 844 },
                deviceScaleFactor: 1,
                locale: 'pt-PT',
                reducedMotion: 'no-preference',
            });
            const motionPage = await motionCtx.newPage();
            await go(motionPage, '/');
            const motionDefault = await motionPage.evaluate(() => {
                const toSeconds = (value) =>
                    String(value)
                        .split(',')
                        .map((part) => {
                            const text = part.trim();
                            if (text.endsWith('ms')) return parseFloat(text) / 1000;
                            if (text.endsWith('s')) return parseFloat(text);
                            return 0;
                        })
                        .reduce((max, n) => Math.max(max, Number.isFinite(n) ? n : 0), 0);
                let moving = 0;
                for (const el of document.querySelectorAll('*')) {
                    const style = getComputedStyle(el);
                    if (toSeconds(style.animationDuration) > 0.01 || toSeconds(style.transitionDuration) > 0.01) {
                        moving += 1;
                    }
                }
                return moving;
            });
            await motionCtx.close();
            check(
                'a11y: sem reduced motion há animações/transições > 0.01s na landing',
                motionDefault > 0,
                'elementos=' + motionDefault,
            );

            const smallTargets = await page.evaluate(() => {
                const selector = [
                    'header a',
                    'header button',
                    'nav a',
                    'nav button',
                    '.lm-btn',
                    '.lm-icon-btn',
                    'main a[href="/biblioteca"]',
                ].join(', ');
                const els = Array.from(document.querySelectorAll(selector));
                return els
                    .map((el) => {
                        const r = el.getBoundingClientRect();
                        return { text: el.textContent ? el.textContent.trim() : '', w: Math.round(r.width), h: Math.round(r.height) };
                    })
                    .filter((item) => item.w > 0 && item.h > 0 && (item.w < 44 || item.h < 44));
            });
            check('a11y mobile: links/botões de navegação e CTA (.lm-btn, .lm-icon-btn, header, nav) >= 44px', smallTargets.length === 0, JSON.stringify(smallTargets));

            await capture(page, '02-landing-mobile.png');

            await go(page, '/biblioteca/' + seeded.ebook1_slug);
            await checkNoOverflow(page, 'livro-detalhe-mobile');
            await runAxe(page, 'livro-detalhe-mobile');
            await capture(page, '03-livro-detalhe-mobile.png');

            await ctxMobile.close();
        }

        // 2. LEITOR — Área de conta, compra, leitor completo, bloqueio /painel
        {
            const ctxMobile = await openContext(browser, 'mobile');
            const page = await ctxMobile.newPage();

            await loginFrontend(page, 'leitor@qa.test');
            check('leitor: login redireciona para /dashboard', new URL(page.url()).pathname === '/dashboard', page.url());
            await checkNoOverflow(page, 'dashboard-mobile');
            await runAxe(page, 'dashboard-mobile');
            await capture(page, '04-conta-dashboard-mobile.png', { fullPage: false });

            const accountRoutes = [
                ['/minha-biblioteca', 'A Luz Antes do Espelho'],
                ['/biblioteca/medalhas', 'medalha'],
                ['/notas', 'Nota de QA'],
                ['/cupoes', 'QA196-BEMVINDA'],
                ['/profile', 'Perfil'],
                ['/compras/' + seeded.pending_purchase_id, 'QA196-PEN-02'],
            ];

            for (const [route, expectedText] of accountRoutes) {
                const res = await go(page, route);
                const text = await bodyText(page);
                check('leitor: ' + route + ' devolve 200 e mostra conteúdo esperado',
                    Boolean(res && res.status() === 200 && text.toLowerCase().includes(expectedText.toLowerCase())),
                    'status=' + (res ? res.status() : 'null'));
                const slug = 'leitor' + route.replace(/\//g, '-');
                await checkNoOverflow(page, slug);
                await runAxe(page, slug);
            }

            const readerRes = await go(page, '/leitor/' + seeded.ebook1_slug + '/4');
            check('leitor: acesso à página 4 do livro comprado devolve 200', Boolean(readerRes && readerRes.status() === 200));
            await page.waitForTimeout(400);
            await checkNoOverflow(page, 'leitor-mobile');
            await runAxe(page, 'leitor-mobile');
            await capture(page, '05-leitor-mobile.png', { fullPage: false });

            const painelRes = await go(page, '/painel');
            check('leitor: acesso a /painel devolve 403', Boolean(painelRes && painelRes.status() === 403), 'status=' + (painelRes ? painelRes.status() : 'null'));

            await ctxMobile.close();
        }

        // 3. ADMIN — Painel Filament e permissões
        {
            const ctxDesktop = await openContext(browser, 'desktop');
            const page = await ctxDesktop.newPage();

            await loginFilament(page, 'admin@qa.test');
            check('admin: login Filament abre /painel', new URL(page.url()).pathname === '/painel', page.url());
            await capture(page, '06-painel-admin-desktop.png');

            for (const route of ['/painel/ebooks', '/painel/purchases', '/painel/reviews', '/painel/site-content-settings']) {
                const res = await go(page, route);
                check('admin: ' + route + ' devolve 200', Boolean(res && res.status() === 200), 'status=' + (res ? res.status() : 'null'));
            }

            await ctxDesktop.close();
        }

        // 4. DEVELOPER — Painel Filament completo incluindo regras
        {
            const ctxDesktop = await openContext(browser, 'desktop');
            const page = await ctxDesktop.newPage();

            await loginFilament(page, 'developer@qa.test');
            check('developer: login Filament abre /painel', new URL(page.url()).pathname === '/painel', page.url());

            for (const route of [
                '/painel/ebooks',
                '/painel/purchases',
                '/painel/reading-rules-settings',
                '/painel/coupon-rules-settings',
                '/painel/site-content-settings',
            ]) {
                const res = await go(page, route);
                check('developer: ' + route + ' devolve 200', Boolean(res && res.status() === 200), 'status=' + (res ? res.status() : 'null'));
            }

            await ctxDesktop.close();
        }

        // 5. ESTADO VAZIO — Landing e catálogo sem livros publicados
        {
            seed('empty');
            const ctxMobile = await openContext(browser, 'mobile');
            const page = await ctxMobile.newPage();

            const emptyHomeRes = await go(page, '/');
            const emptyHomeText = await bodyText(page);
            check('estado vazio: landing 200 sem placeholder de teste',
                Boolean(emptyHomeRes && emptyHomeRes.status() === 200)
                && emptyHomeText.includes('A biblioteca está a ser preparada')
                && !emptyHomeText.includes('Título de Teste'));
            await checkNoOverflow(page, 'landing-vazio-mobile');
            await runAxe(page, 'landing-vazio-mobile');
            await capture(page, '07-estado-vazio-mobile.png');

            const emptyCatRes = await go(page, '/biblioteca');
            check('estado vazio: catálogo 200', Boolean(emptyCatRes && emptyCatRes.status() === 200));
            await runAxe(page, 'catalogo-vazio-mobile');

            await ctxMobile.close();
        }
    } finally {
        await browser.close();
    }

    const passed = checks.filter((c) => c.status === 'PASS').length;
    const failed = checks.filter((c) => c.status === 'FAIL').length;

    const report = {
        issue: 196,
        generated_at: new Date().toISOString(),
        base_url: BASE,
        summary: {
            total: checks.length,
            passed,
            failed,
            axe_pages: axeSummary.length,
            axe_violations: axeSummary.reduce((acc, p) => acc + p.violations.length, 0),
            screenshots: screenshots.length,
        },
        screenshots,
        axe: axeSummary,
        checks,
    };

    fs.writeFileSync(
        path.join(OUT, 'resultados-browser.json'),
        JSON.stringify(report, null, 2) + '\n',
    );

    console.log('\nResumo QA #196: ' + passed + '/' + checks.length + ' PASS, ' + failed + ' FAIL, ' + axeSummary.length + ' páginas axe (' + report.summary.axe_violations + ' violações), ' + screenshots.length + ' capturas.');

    if (failed > 0) {
        process.exit(1);
    }
}

main().catch((error) => {
    console.error(error);
    process.exit(1);
});
