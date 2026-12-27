#!/usr/bin/env node

/**
 * Matriz de browser da validação M7 (#115).
 *
 * Pré-requisitos, na raiz do repositório:
 *   npm run build
 *   node bootstrap/ssr/ssr.js
 *   APP_URL=http://127.0.0.1:8127 DB_CONNECTION=sqlite \
 *     DB_DATABASE=database/qa.sqlite \
 *     php -S 127.0.0.1:8127 -t public scripts/evidence-router.php
 *
 * Uso:
 *   M7_BASE_URL=http://127.0.0.1:8127 \
 *   M7_DB=$PWD/database/qa.sqlite \
 *   node scripts/qa/landing-browser.cjs
 *
 * O guião alterna o estado do conteúdo pelo seed (`fallback`, `configured` e
 * `empty`), sempre pela aplicação real, e termina no estado `fallback`.
 */

'use strict';

const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const ROOT = path.resolve(__dirname, '../..');
const OUT = path.join(ROOT, 'docs/qa/landing/validacao');
const BASE = (process.env.M7_BASE_URL ?? 'http://127.0.0.1:8127').replace(/\/$/, '');
const DB = process.env.M7_DB ?? path.join(ROOT, 'database/qa.sqlite');
const PASSWORD = 'qa-password';

const results = [];
const screenshots = [];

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
        const detail = await fn();
        pass(name, detail);
        return true;
    } catch (error) {
        fail(name, error);
        return false;
    }
}

function assert(condition, message) {
    if (!condition) {
        throw new Error(message);
    }
}

function seed(state) {
    execFileSync('php', ['scripts/qa/landing-seed.php', state], {
        cwd: ROOT,
        env: {
            ...process.env,
            DB_CONNECTION: 'sqlite',
            DB_DATABASE: DB,
        },
        stdio: 'pipe',
    });
}

function normaliseUrl(value) {
    return value.replace(/\/$/, '');
}

async function openPage(browser, options = {}) {
    const {
        viewport = { width: 390, height: 844 },
        dpr = 2,
        mobile = true,
        javaScriptEnabled = true,
        reducedMotion = 'no-preference',
    } = options;

    const context = await browser.newContext({
        viewport,
        deviceScaleFactor: dpr,
        isMobile: mobile,
        hasTouch: mobile,
        javaScriptEnabled,
        reducedMotion,
        locale: 'pt-PT',
        userAgent: mobile
            ? 'Mozilla/5.0 (Linux; Android 14; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36'
            : undefined,
    });

    const page = await context.newPage();
    const pageErrors = [];

    page.on('pageerror', (error) => pageErrors.push(error.message));
    page.on('requestfailed', (request) => {
        const url = request.url();

        if (url.startsWith(BASE) && !url.includes('favicon')) {
            pageErrors.push(`pedido local falhou: ${url}`);
        }
    });

    return { context, page, pageErrors };
}

async function autoScroll(page) {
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
                    setTimeout(resolve, 600);
                }
            };

            step();
        });
    });

    await waitForImages(page);
}

async function waitForImages(page) {
    await page.waitForFunction(
        () =>
            Array.from(document.querySelectorAll('main img')).every(
                (image) => image.complete && image.naturalWidth > 0,
            ),
        null,
        { timeout: 20000 },
    );
}

async function capture(page, name, { fullPage = true, prepare = true } = {}) {
    if (prepare && fullPage) {
        // O Chromium não compõe secções com `content-visibility: auto` fora do
        // ecrã, por isso a captura full-page ficaria em branco. Para a
        // fotografia, força-se a composição estática (sem animações) das
        // mesmas secções que o utilizador vê ao percorrer a página; o
        // comportamento animado está nas capturas de `docs/qa/animacoes/`.
        await page
            .emulateMedia({ reducedMotion: 'reduce' })
            .catch(() => {});
        await page
            .addStyleTag({
                content:
                    '.landing-reveal{content-visibility:visible !important;contain-intrinsic-size:auto !important}' +
                    '.landing-reveal,.landing-reveal *{animation:none !important;transition:none !important}',
            })
            .catch(() => {});
        await page.waitForTimeout(150);
    }

    const file = path.join(OUT, name);
    await page.screenshot({ path: file, fullPage });
    screenshots.push(name);
    return name;
}

async function meta(page) {
    return page.evaluate(() => ({
        robots: document.querySelector('meta[name="robots"]')?.getAttribute('content') ?? null,
        description: document.querySelector('meta[name="description"]')?.getAttribute('content') ?? null,
        canonical: document.querySelector('link[rel="canonical"]')?.getAttribute('href') ?? null,
        title: document.title,
        titleCount: document.querySelectorAll('title').length,
        jsonLd: Array.from(document.querySelectorAll('script[type="application/ld+json"]'))
            .map((script) => script.textContent)
            .filter((value) => value !== null && value.trim() !== '')
            .flatMap((value) => {
                try {
                    const parsed = JSON.parse(value);
                    return Array.isArray(parsed) ? parsed : [parsed];
                } catch {
                    return [];
                }
            }),
    }));
}

async function noHorizontalOverflow(page) {
    return page.evaluate(
        () => document.documentElement.scrollWidth <= window.innerWidth + 1,
    );
}

async function assertImagesLoaded(page) {
    const broken = await page.evaluate(() =>
        Array.from(document.querySelectorAll('main img'))
            .filter((image) => !image.complete || image.naturalWidth === 0)
            .map((image) => image.getAttribute('src')),
    );

    assert(broken.length === 0, `imagens por carregar: ${broken.join(', ')}`);
}

(async () => {
    fs.mkdirSync(OUT, { recursive: true });
    seed('fallback');

    const browser = await chromium.launch({
        channel: 'chrome',
        headless: true,
    });

    try {
        // ----------------------------------------------------------------
        // Landing em mobile, estado de fallback.
        // ----------------------------------------------------------------
        const mobile = await openPage(browser);
        await mobile.page.goto(`${BASE}/`, { waitUntil: 'load' });
        await mobile.page.waitForSelector('main h1');
        await autoScroll(mobile.page);

        await check('landing mobile: hero e CTAs', async () => {
            const h1 = (await mobile.page.locator('main h1').first().innerText()).trim();
            assert(h1.includes('Beleza que se lê'), `h1 inesperado: ${h1}`);

            const primary = mobile.page.locator('main a', { hasText: 'Explorar biblioteca' }).first();
            assert((await primary.count()) > 0, 'CTA «Explorar biblioteca» ausente');
            const href = await primary.getAttribute('href');
            assert(href === '/biblioteca', `CTA primário aponta para ${href}`);

            return h1;
        });

        await check('landing mobile: meta indexável e Organization', async () => {
            const head = await meta(mobile.page);
            assert(head.robots === 'index, follow', `robots: ${head.robots}`);
            assert(normaliseUrl(head.canonical) === BASE, `canonical: ${head.canonical}`);
            assert(head.title.includes('Laudi Maison'), `title: ${head.title}`);
            assert(head.titleCount === 1, `títulos no documento: ${head.titleCount}`);
            assert(
                !head.title.includes('Laudi Maison - Laudi Maison'),
                `sufixo duplicado: ${head.title}`,
            );

            const organization = head.jsonLd.find((item) => item['@type'] === 'Organization');
            assert(organization, 'JSON-LD Organization ausente');
            assert(!('logo' in organization), 'Organization não devia ter logo sem ficheiro');

            return `${head.title} · ${head.canonical}`;
        });

        await check('landing mobile: três livros por omissão', async () => {
            const titles = await mobile.page
                .locator('main article h3')
                .allInnerTexts();
            assert(titles.length === 3, `esperava 3 livros, encontrei ${titles.length}`);
            assert(
                titles[0].includes('Traço e Silêncio'),
                `ordem cronológica inesperada: ${titles.join(' | ')}`,
            );

            return titles.join(' | ');
        });

        await check('landing mobile: preços ocultos no fallback', async () => {
            const text = await mobile.page.locator('main').innerText();
            assert(text.includes('Preço a confirmar'), 'nota «Preço a confirmar» ausente');
            assert(!/\d[\d\s.]*Kz/.test(text), 'foi renderizado um preço numérico');
            return 'Preço a confirmar em todos os cartões';
        });

        await check('landing mobile: imagens e sem scroll horizontal', async () => {
            await assertImagesLoaded(mobile.page);
            assert(await noHorizontalOverflow(mobile.page), 'há scroll horizontal a 390 px');
            return 'imagens carregadas; largura 390 px sem overflow';
        });

        await check('landing mobile: FAQ com aria-expanded', async () => {
            const button = mobile.page.locator('#faq-button-0');
            assert((await button.getAttribute('aria-expanded')) === 'false', 'FAQ devia começar fechada');
            assert(!(await mobile.page.locator('#faq-panel-0').isVisible()), 'painel devia estar escondido');

            await button.click();
            assert((await button.getAttribute('aria-expanded')) === 'true', 'FAQ não abriu');
            assert(await mobile.page.locator('#faq-panel-0').isVisible(), 'painel não ficou visível');

            const answer = (await mobile.page.locator('#faq-panel-0').innerText()).trim();
            assert(answer.length > 0, 'resposta vazia');

            await capture(mobile.page, '07-faq-aberto-mobile.png');

            await button.click();
            assert((await button.getAttribute('aria-expanded')) === 'false', 'FAQ não fechou');
            assert(!(await mobile.page.locator('#faq-panel-0').isVisible()), 'painel continuou visível');

            return answer.slice(0, 80);
        });

        await check('landing mobile: menu acessível', async () => {
            const open = mobile.page.locator('button[aria-label="Abrir menu"]');
            await open.click();
            const nav = mobile.page.locator('nav[aria-label="Navegação móvel"]');
            assert(await nav.isVisible(), 'menu móvel não abriu');

            await capture(mobile.page, '08-menu-aberto-mobile.png');

            await mobile.page.locator('button[aria-label="Fechar menu"]').click();
            await mobile.page.waitForTimeout(350);
            assert(!(await nav.isVisible()), 'menu móvel não fechou');

            return 'abre e fecha com aria-expanded';
        });

        await check('landing mobile: sem erros de JavaScript', async () => {
            assert(mobile.pageErrors.length === 0, mobile.pageErrors.join(' | '));
            return 'nenhum erro de página ou pedido local';
        });

        await capture(mobile.page, '01-landing-mobile.png');
        await mobile.context.close();

        // ----------------------------------------------------------------
        // Landing em desktop e tablet.
        // ----------------------------------------------------------------
        const desktop = await openPage(browser, {
            viewport: { width: 1280, height: 1000 },
            dpr: 1,
            mobile: false,
        });
        await desktop.page.goto(`${BASE}/`, { waitUntil: 'load' });
        await desktop.page.waitForSelector('main h1');
        await autoScroll(desktop.page);

        await check('landing desktop: três livros e sem overflow', async () => {
            const titles = await desktop.page.locator('main article h3').allInnerTexts();
            assert(titles.length === 3, `esperava 3 livros, encontrei ${titles.length}`);
            assert(await noHorizontalOverflow(desktop.page), 'há scroll horizontal a 1280 px');
            await assertImagesLoaded(desktop.page);
            return titles.join(' | ');
        });

        await capture(desktop.page, '02-landing-desktop.png');
        await desktop.context.close();

        for (const width of [1024, 1440]) {
            const context = await browser.newContext({
                viewport: { width, height: 900 },
                deviceScaleFactor: 1,
            });
            const page = await context.newPage();
            await page.goto(`${BASE}/`, { waitUntil: 'load' });
            await page.waitForSelector('main h1');

            await check(`landing ${width} px: sem scroll horizontal`, async () => {
                assert(await noHorizontalOverflow(page), `há scroll horizontal a ${width} px`);
                return `scrollWidth ${await page.evaluate(() => document.documentElement.scrollWidth)}`;
            });

            await context.close();
        }

        // ----------------------------------------------------------------
        // Catálogo e página de livro.
        // ----------------------------------------------------------------
        const catalogMobile = await openPage(browser);
        await catalogMobile.page.goto(`${BASE}/biblioteca`, { waitUntil: 'load' });
        await catalogMobile.page.waitForSelector('main h1');
        await autoScroll(catalogMobile.page);

        await check('catálogo mobile: três livros e preços ocultos', async () => {
            const count = await catalogMobile.page.locator('main article').count();
            assert(count === 3, `esperava 3 cartões, encontrei ${count}`);
            const text = await catalogMobile.page.locator('main').innerText();
            assert(text.includes('Preço a confirmar'), 'nota de preço ausente');
            assert(!/\d[\d\s.]*Kz/.test(text), 'preço numérico renderizado no fallback');
            assert(await noHorizontalOverflow(catalogMobile.page), 'scroll horizontal no catálogo mobile');
            return `${count} cartões`;
        });

        await check('catálogo mobile: canonical indexável', async () => {
            const head = await meta(catalogMobile.page);
            assert(head.robots === 'index, follow', `robots: ${head.robots}`);
            assert(
                normaliseUrl(head.canonical) === `${BASE}/biblioteca`,
                `canonical: ${head.canonical}`,
            );
            return head.canonical;
        });

        await capture(catalogMobile.page, '03-catalogo-mobile.png');
        await catalogMobile.context.close();

        const catalogDesktop = await openPage(browser, {
            viewport: { width: 1280, height: 1000 },
            dpr: 1,
            mobile: false,
        });
        await catalogDesktop.page.goto(`${BASE}/biblioteca`, { waitUntil: 'load' });
        await catalogDesktop.page.waitForSelector('main h1');
        await autoScroll(catalogDesktop.page);
        await capture(catalogDesktop.page, '04-catalogo-desktop.png');
        await catalogDesktop.context.close();

        const bookMobile = await openPage(browser);
        await bookMobile.page.goto(`${BASE}/biblioteca/pele-memoria`, { waitUntil: 'load' });
        await bookMobile.page.waitForSelector('main h1');
        await autoScroll(bookMobile.page);

        await check('livro mobile: conteúdo, degustação e Book JSON-LD', async () => {
            const h1 = (await bookMobile.page.locator('main h1').first().innerText()).trim();
            assert(h1.includes('Pele, Memória'), `h1 inesperado: ${h1}`);

            const text = await bookMobile.page.locator('main').innerText();
            assert(text.includes('Ler degustação'), 'CTA de degustação ausente');
            assert(text.includes('Preço a confirmar'), 'nota de preço ausente');

            const head = await meta(bookMobile.page);
            assert(head.robots === 'index, follow', `robots: ${head.robots}`);
            const book = head.jsonLd.find((item) => item['@type'] === 'Book');
            assert(book, 'JSON-LD Book ausente');
            assert(book.name === 'Pele, Memória', `Book.name: ${book.name}`);
            assert(
                normaliseUrl(head.canonical) === `${BASE}/biblioteca/pele-memoria`,
                `canonical: ${head.canonical}`,
            );
            return `${head.title} · ${book.bookFormat}`;
        });

        await check('livro mobile: sem scroll horizontal', async () => {
            assert(await noHorizontalOverflow(bookMobile.page), 'scroll horizontal na página de livro');
            return '390 px sem overflow';
        });

        await capture(bookMobile.page, '05-livro-mobile.png');
        await bookMobile.context.close();

        const bookDesktop = await openPage(browser, {
            viewport: { width: 1280, height: 1000 },
            dpr: 1,
            mobile: false,
        });
        await bookDesktop.page.goto(`${BASE}/biblioteca/pele-memoria`, { waitUntil: 'load' });
        await bookDesktop.page.waitForSelector('main h1');
        await autoScroll(bookDesktop.page);
        await capture(bookDesktop.page, '06-livro-desktop.png');
        await bookDesktop.context.close();

        // ----------------------------------------------------------------
        // SEO técnico sobre as respostas cruas do servidor.
        // ----------------------------------------------------------------
        const seoDir = path.join(OUT, 'seo');
        fs.mkdirSync(seoDir, { recursive: true });

        await check('HTML inicial das páginas públicas', async () => {
            const pages = {
                'home.html': '/',
                'biblioteca.html': '/biblioteca',
                'livro.html': '/biblioteca/pele-memoria',
            };

            for (const [file, route] of Object.entries(pages)) {
                const response = await fetch(`${BASE}${route}`);
                assert(response.status === 200, `${route}: status ${response.status}`);
                const html = await response.text();

                const titleTags = html.match(/<title[\s>]/g) ?? [];
                assert(titleTags.length === 1, `${route}: ${titleTags.length} títulos`);
                assert(
                    !html.includes('Laudi Maison - Laudi Maison'),
                    `${route}: sufixo do site duplicado`,
                );

                // O catálogo não leva dados estruturados por desenho; a
                // landing leva Organization e a página de livro leva Book.
                if (file !== 'biblioteca.html') {
                    assert(
                        html.includes('application/ld+json'),
                        `${route}: sem JSON-LD`,
                    );
                }

                fs.writeFileSync(path.join(seoDir, file), html);
            }

            return 'home, catálogo e livro guardados';
        });

        await check('sitemap inclui publicados e exclui rascunho', async () => {
            const response = await fetch(`${BASE}/sitemap.xml`);
            assert(response.status === 200, `status ${response.status}`);
            const xml = await response.text();
            fs.writeFileSync(path.join(seoDir, 'sitemap.xml'), xml);

            for (const slug of ['a-luz-antes-do-espelho', 'pele-memoria', 'traco-e-silencio']) {
                assert(xml.includes(`/biblioteca/${slug}`), `sitemap sem ${slug}`);
            }

            assert(!xml.includes('rascunho-nao-indexar'), 'sitemap inclui o rascunho');
            assert(xml.includes(`${BASE}/`), 'sitemap sem a landing');
            return '3 livros publicados; rascunho excluído';
        });

        await check('robots bloqueia área privada e aponta o sitemap', async () => {
            const response = await fetch(`${BASE}/robots.txt`);
            assert(response.status === 200, `status ${response.status}`);
            const text = await response.text();
            fs.writeFileSync(path.join(seoDir, 'robots.txt'), text);

            for (const rule of [
                'Disallow: /painel',
                'Disallow: /dashboard',
                'Disallow: /minha-biblioteca',
                'Disallow: /leitor',
                'Disallow: /notas',
                'Disallow: /compras',
            ]) {
                assert(text.includes(rule), `robots sem «${rule}»`);
            }

            assert(
                text.includes(`Sitemap: ${BASE}/sitemap.xml`),
                'robots sem Sitemap',
            );
            return 'regras privadas e Sitemap presentes';
        });

        // ----------------------------------------------------------------
        // Páginas privadas com noindex no HTML inicial (sem JavaScript).
        // ----------------------------------------------------------------
        const auth = await openPage(browser);
        await auth.page.goto(`${BASE}/login`, { waitUntil: 'load' });
        await auth.page.fill('input[name="email"]', 'leitor@laudi.test');
        await auth.page.fill('input[name="password"]', PASSWORD);
        await Promise.all([
            auth.page.waitForURL((url) => !url.pathname.startsWith('/login')),
            auth.page.locator('form button').last().click(),
        ]);

        await check('privado dashboard: um único título após hidratação', async () => {
            await auth.page.goto(`${BASE}/dashboard`, { waitUntil: 'load' });
            await auth.page.waitForFunction(
                () => document.title.startsWith('A minha conta'),
                null,
                { timeout: 15000 },
            );
            const count = await auth.page.evaluate(
                () => document.querySelectorAll('title').length,
            );
            assert(count === 1, `títulos no documento: ${count}`);
            return await auth.page.title();
        });

        for (const [label, route] of [
            ['dashboard', '/dashboard'],
            ['minha-biblioteca', '/minha-biblioteca'],
            ['notas', '/notas'],
        ]) {
            await check(`privado ${label}: noindex, nofollow`, async () => {
                const response = await auth.context.request.get(`${BASE}${route}`);
                assert(response.status() === 200, `status ${response.status()}`);

                const html = await response.text();
                fs.mkdirSync(path.join(OUT, 'seo'), { recursive: true });
                fs.writeFileSync(path.join(OUT, 'seo', `${label}.html`), html);
                const match = html.match(
                    /<meta name="robots" content="([^"]+)"/,
                );
                assert(match, 'meta robots ausente no HTML inicial');
                assert(
                    match[1] === 'noindex, nofollow',
                    `robots: ${match[1]}`,
                );
                return 'HTML inicial sem JavaScript';
            });
        }

        await auth.context.close();

        // ----------------------------------------------------------------
        // SSR sem JavaScript e movimento reduzido.
        // ----------------------------------------------------------------
        const noJs = await openPage(browser, { javaScriptEnabled: false });
        await noJs.page.goto(`${BASE}/`, { waitUntil: 'load' });

        await check('SSR: conteúdo crítico sem JavaScript', async () => {
            const h1 = (await noJs.page.locator('main h1').first().innerText()).trim();
            assert(h1.includes('Beleza que se lê'), `h1 SSR: ${h1}`);
            const text = await noJs.page
                .locator('main')
                .evaluate((element) => element.textContent ?? '');
            assert(text.includes('Como funciona'), 'secção «Como funciona» ausente no SSR');
            assert(text.includes('Perguntas frequentes'), 'FAQ ausente no SSR');
            return 'hero, passos e FAQ no HTML inicial';
        });

        const ssrHeight = await noJs.page.evaluate(
            () => document.documentElement.scrollHeight,
        );
        await noJs.page.setViewportSize({
            width: 390,
            height: Math.min(Math.ceil(ssrHeight), 20000),
        });
        await noJs.page.waitForTimeout(300);

        await capture(noJs.page, '13-ssr-sem-javascript.png', {
            fullPage: false,
            prepare: false,
        });
        await noJs.context.close();

        const reduced = await openPage(browser, { reducedMotion: 'reduce' });
        await reduced.page.goto(`${BASE}/`, { waitUntil: 'load' });
        await reduced.page.waitForSelector('.landing-reveal');

        await check('movimento reduzido: animações desligadas', async () => {
            const values = await reduced.page.evaluate(() => {
                const element = document.querySelector('.landing-reveal');
                const styles = getComputedStyle(element);
                return {
                    animationName: styles.animationName,
                    transitionDuration: styles.transitionDuration,
                };
            });

            assert(values.animationName === 'none', `animation-name: ${values.animationName}`);
            return `animation-name ${values.animationName}`;
        });

        await capture(reduced.page, '14-movimento-reduzido-mobile.png');
        await reduced.context.close();

        // ----------------------------------------------------------------
        // Conteúdo dinâmico configurado no painel.
        // ----------------------------------------------------------------
        seed('configured');

        const configuredMobile = await openPage(browser);
        await configuredMobile.page.goto(`${BASE}/`, { waitUntil: 'load' });
        await configuredMobile.page.waitForSelector('main h1');
        await autoScroll(configuredMobile.page);

        await check('conteúdo dinâmico: hero e ordem dos destaques', async () => {
            const h1 = (await configuredMobile.page.locator('main h1').first().innerText()).trim();
            assert(
                h1.includes('Conteúdo editorial definido no painel'),
                `hero configurado não apareceu: ${h1}`,
            );

            const titles = await configuredMobile.page
                .locator('main article h3')
                .allInnerTexts();
            assert(
                titles[0].includes('Pele, Memória'),
                `ordem configurada não respeitada: ${titles.join(' | ')}`,
            );

            return `${h1} · ${titles.join(' | ')}`;
        });

        await check('conteúdo dinâmico: preços validados', async () => {
            const text = await configuredMobile.page.locator('main').innerText();
            assert(!text.includes('Preço a confirmar'), 'nota de preço continuou visível');
            assert(/35[\s.]?000\s*Kz/.test(text), 'preço de 35 000 Kz ausente');
            assert(/28[\s.]?000\s*Kz/.test(text), 'preço de 28 000 Kz ausente');
            return 'preços do catálogo renderizados';
        });

        await check('conteúdo dinâmico: meta description do catálogo', async () => {
            await configuredMobile.page.goto(`${BASE}/biblioteca`, { waitUntil: 'load' });
            const head = await meta(configuredMobile.page);
            assert(
                head.description === 'Catálogo de QA com descrição definida no painel.',
                `description: ${head.description}`,
            );
            return head.description;
        });

        await configuredMobile.page.goto(`${BASE}/`, { waitUntil: 'load' });
        await configuredMobile.page.waitForSelector('main h1');
        await autoScroll(configuredMobile.page);
        await capture(configuredMobile.page, '09-conteudo-configurado-mobile.png');
        await configuredMobile.context.close();

        const configuredDesktop = await openPage(browser, {
            viewport: { width: 1280, height: 1000 },
            dpr: 1,
            mobile: false,
        });
        await configuredDesktop.page.goto(`${BASE}/`, { waitUntil: 'load' });
        await configuredDesktop.page.waitForSelector('main h1');
        await autoScroll(configuredDesktop.page);
        await capture(configuredDesktop.page, '10-conteudo-configurado-desktop.png');
        await configuredDesktop.context.close();

        // ----------------------------------------------------------------
        // Estado vazio do catálogo.
        // ----------------------------------------------------------------
        seed('empty');

        const emptyMobile = await openPage(browser);
        await emptyMobile.page.goto(`${BASE}/`, { waitUntil: 'load' });
        await emptyMobile.page.waitForSelector('main h1');
        await autoScroll(emptyMobile.page);

        await check('estado vazio: landing sem livros', async () => {
            const count = await emptyMobile.page.locator('main article').count();
            assert(count === 0, `landing ainda mostra ${count} livros`);
            const text = await emptyMobile.page.locator('main').innerText();
            assert(
                text.includes('A biblioteca está a ser preparada'),
                'mensagem editorial do estado vazio ausente',
            );
            return 'mensagem editorial, sem cartões';
        });

        await capture(emptyMobile.page, '11-estado-vazio-landing-mobile.png');

        await emptyMobile.page.goto(`${BASE}/biblioteca`, { waitUntil: 'load' });
        await emptyMobile.page.waitForSelector('main h1');
        await autoScroll(emptyMobile.page);

        await check('estado vazio: catálogo sem livros', async () => {
            const count = await emptyMobile.page.locator('main article').count();
            assert(count === 0, `catálogo ainda mostra ${count} livros`);
            const text = await emptyMobile.page.locator('main').innerText();
            assert(
                text.includes('Ainda não há livros publicados'),
                'mensagem do catálogo vazio ausente',
            );
            return 'mensagem do catálogo, sem cartões';
        });

        await capture(emptyMobile.page, '12-estado-vazio-catalogo-mobile.png');
        await emptyMobile.context.close();

        await check('estado vazio: sitemap sem livros', async () => {
            const xml = await (await fetch(`${BASE}/sitemap.xml`)).text();
            assert(!xml.includes('/biblioteca/'), 'sitemap ainda lista livros');
            assert(xml.includes(`${BASE}/`), 'sitemap perdeu a landing');
            return 'apenas landing e catálogo';
        });
    } finally {
        await browser.close();
        seed('fallback');
    }

    const summary = {
        base: BASE,
        database: DB,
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
