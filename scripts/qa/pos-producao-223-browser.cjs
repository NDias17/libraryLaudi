#!/usr/bin/env node

/**
 * Evidência de browser da #223 — afinamento UX pós-produção.
 *
 * Pré-requisitos (a partir da raiz):
 *   npm run build
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-painel.sqlite \
 *     php scripts/qa/painel-redesign-seed.php
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-painel.sqlite \
 *     APP_URL=http://127.0.0.1:8155 SESSION_DRIVER=file CACHE_STORE=file \
 *     php -S 127.0.0.1:8155 -t public scripts/evidence-router.php
 *
 * Execução:
 *   QA_BASE_URL=http://127.0.0.1:8155 node scripts/qa/pos-producao-223-browser.cjs
 */

'use strict';

const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const ROOT = path.resolve(__dirname, '../..');
const OUT = path.join(ROOT, 'docs/qa/pos-producao-223');
const BASE = (process.env.QA_BASE_URL ?? 'http://127.0.0.1:8155').replace(/\/$/, '');
const SCENARIO = JSON.parse(
    fs.readFileSync(path.join(ROOT, 'storage/app/qa-painel-scenario.json'), 'utf8'),
);
const PASSWORD = SCENARIO.palavra_passe;

fs.mkdirSync(OUT, { recursive: true });

const results = [];
const screenshots = [];
const measurements = {};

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
        console.log(`FAIL ${name} — ${error.message}`);
    }
}

async function shot(page, name, fullPage = false) {
    await page.screenshot({ path: path.join(OUT, name), fullPage });
    screenshots.push(name);
}

function mobileOptions(overrides = {}) {
    return {
        viewport: { width: 390, height: 844 },
        deviceScaleFactor: 2,
        isMobile: true,
        hasTouch: true,
        locale: 'pt-PT',
        ...overrides,
    };
}

function desktopOptions(overrides = {}) {
    return {
        viewport: { width: 1440, height: 900 },
        deviceScaleFactor: 1,
        locale: 'pt-PT',
        ...overrides,
    };
}

async function waitForPanelAlpine(page) {
    await page.waitForFunction(
        () =>
            typeof window.Alpine !== 'undefined' &&
            document.querySelector('.fi-topbar-database-notifications-btn') !== null,
        undefined,
        { timeout: 20000 },
    );
    await page.waitForTimeout(250);
}

async function waitForNotifications(page) {
    await waitForPanelAlpine(page);
    await page.locator('.fi-topbar-database-notifications-btn').click();

    for (let attempt = 0; attempt < 3; attempt += 1) {
        if ((await page.locator('.fi-modal.fi-modal-open').count()) > 0) {
            break;
        }

        await page.waitForTimeout(350);
        if ((await page.locator('.fi-modal.fi-modal-open').count()) === 0) {
            await page.locator('.fi-topbar-database-notifications-btn').click();
        }
    }

    await page.waitForSelector('.fi-modal.fi-modal-open .fi-modal-window', {
        timeout: 10000,
    });
    await page.waitForTimeout(500);
}

async function closeNotificationsWithBack(page) {
    await page.goBack();
    await page.waitForTimeout(600);
}

(async () => {
    const browser = await chromium.launch({ headless: true });

    try {
        /* Landing mobile: hero, menu fullscreen e paleta no fold ---------------- */
        for (const viewport of [
            { width: 390, height: 844 },
            { width: 375, height: 812 },
        ]) {
            const context = await browser.newContext(
                mobileOptions({ viewport, deviceScaleFactor: 2 }),
            );
            const page = await context.newPage();

            await check(
                `landing ${viewport.width}×${viewport.height}: hero sem eyebrow/trust line e paleta visível`,
                async () => {
                    await page.goto(`${BASE}/`, { waitUntil: 'networkidle' });
                    await page.waitForTimeout(900);
                    if (viewport.width === 390) {
                        await shot(page, '01-landing-mobile-hero.png');
                    }
                    const data = await page.evaluate(() => {
                        const palette = document.querySelector(
                            'nav[aria-label^="Experiência"]',
                        );
                        const text = document.body.innerText;

                        return {
                            hasEyebrow: text.includes('BIBLIOTECA DIGITAL'),
                            hasTrust: text.includes(
                                'Compra validada manualmente',
                            ),
                            paletteRect: palette?.getBoundingClientRect().toJSON(),
                            viewportHeight: window.innerHeight,
                            scrollY: window.scrollY,
                            scrollWidth: document.documentElement.scrollWidth,
                            viewportWidth: window.innerWidth,
                        };
                    });
                    measurements[`landing-${viewport.width}`] = data;
                    assert(!data.hasEyebrow, 'eyebrow ainda visível');
                    assert(!data.hasTrust, 'trust line ainda visível');
                    assert(
                        data.paletteRect !== undefined &&
                            data.paletteRect.bottom <= data.viewportHeight,
                        `paleta abaixo do fold: ${data.paletteRect?.bottom} > ${data.viewportHeight}`,
                    );
                    assert(data.scrollY === 0, `scroll inesperado: ${data.scrollY}`);
                    assert(
                        data.scrollWidth <= data.viewportWidth,
                        `scroll horizontal: ${data.scrollWidth}/${data.viewportWidth}`,
                    );

                    return `paleta termina em ${Math.round(data.paletteRect.bottom)}/${data.viewportHeight}px`;
                },
            );

            if (viewport.width === 390) {
                await check('menu mobile cobre a viewport, tem X, links grandes sublinhados e fade in/out', async () => {
                    await page.locator('button[aria-label="Abrir menu"]').click();
                    await page.waitForTimeout(420);
                    await shot(page, '02-menu-mobile-aberto.png');
                    const opened = await page.evaluate(() => {
                        const menu = document.getElementById('menu-publico');
                        const close = menu.querySelector('.lm-mobile-menu-close');
                        const links = [...menu.querySelectorAll('.lm-mobile-menu-link')];
                        const rect = menu.getBoundingClientRect();

                        return {
                            rect: rect.toJSON(),
                            viewport: {
                                width: window.innerWidth,
                                height: window.innerHeight,
                            },
                            opacity: getComputedStyle(menu).opacity,
                            visibility: getComputedStyle(menu).visibility,
                            bodyOverflow: getComputedStyle(document.body).overflow,
                            closeRect: close.getBoundingClientRect().toJSON(),
                            closeDisplay: getComputedStyle(close).display,
                            links: links.map((link) => ({
                                text: link.textContent?.trim(),
                                fontSize: parseFloat(getComputedStyle(link).fontSize),
                                decoration: getComputedStyle(link).textDecorationLine,
                                offset: parseFloat(
                                    getComputedStyle(link).textUnderlineOffset,
                                ),
                            })),
                        };
                    });
                    measurements['menu-mobile'] = opened;
                    assert(opened.opacity === '1', `opacidade do menu: ${opened.opacity}`);
                    assert(opened.visibility === 'visible', 'menu invisível');
                    assert(
                        opened.rect.width === opened.viewport.width &&
                            opened.rect.height === opened.viewport.height,
                        `menu ${opened.rect.width}×${opened.rect.height}`,
                    );
                    assert(
                        opened.closeDisplay !== 'none' &&
                            opened.closeRect.width >= 44 &&
                            opened.closeRect.height >= 44,
                        `X do menu: ${JSON.stringify(opened.closeRect)}`,
                    );
                    assert(
                        opened.bodyOverflow === 'hidden',
                        `scroll do body: ${opened.bodyOverflow}`,
                    );
                    assert(
                        opened.links.length === 3 &&
                            opened.links.every(
                                (link) =>
                                    link.fontSize >= 28 &&
                                    link.decoration === 'underline' &&
                                    link.offset >= 4,
                            ),
                        `links: ${JSON.stringify(opened.links)}`,
                    );

                    await page.locator('.lm-mobile-menu-close').click();
                    await page.waitForTimeout(90);
                    const closing = await page.evaluate(() => {
                        const menu = document.getElementById('menu-publico');
                        const style = getComputedStyle(menu);

                        return {
                            opacity: parseFloat(style.opacity),
                            visibility: style.visibility,
                        };
                    });
                    assert(
                        closing.visibility === 'visible' &&
                            closing.opacity > 0 &&
                            closing.opacity < 1,
                        `sem fade-out intermédio: ${JSON.stringify(closing)}`,
                    );
                    await page.waitForTimeout(420);
                    const closed = await page.evaluate(() => {
                        const menu = document.getElementById('menu-publico');
                        const style = getComputedStyle(menu);

                        return {
                            opacity: style.opacity,
                            visibility: style.visibility,
                            pointerEvents: style.pointerEvents,
                            bodyOverflow: getComputedStyle(document.body).overflow,
                        };
                    });
                    assert(
                        closed.opacity === '0' &&
                            closed.visibility === 'hidden' &&
                            closed.pointerEvents === 'none',
                        `menu fechado: ${JSON.stringify(closed)}`,
                    );
                    assert(
                        closed.bodyOverflow === 'visible',
                        `scroll ainda bloqueado: ${closed.bodyOverflow}`,
                    );

                    await page.locator('button[aria-label="Abrir menu"]').click();
                    await page.waitForTimeout(320);
                    await page.keyboard.press('Escape');
                    await page.waitForTimeout(420);
                    const escaped = await page.evaluate(() => ({
                        open: document
                            .getElementById('menu-publico')
                            .classList.contains('is-open'),
                        focusLabel: document.activeElement?.getAttribute('aria-label'),
                    }));
                    assert(!escaped.open, 'Escape não fechou o menu');
                    assert(
                        escaped.focusLabel === 'Abrir menu',
                        `foco após Escape: ${escaped.focusLabel}`,
                    );

                    await page.locator('button[aria-label="Abrir menu"]').click();
                    await page.waitForTimeout(360);
                    await Promise.all([
                        page.waitForURL('**/biblioteca', { timeout: 30000 }),
                        page.locator('.lm-mobile-menu-link').filter({ hasText: 'Biblioteca' }).click(),
                    ]);
                    assert(
                        new URL(page.url()).pathname === '/biblioteca',
                        `navegação do menu: ${page.url()}`,
                    );

                    return `fade-out ${closing.opacity.toFixed(2)}, links ${opened.links[0].fontSize.toFixed(1)}px`;
                });
            }

            await context.close();
        }

        /* Hero da landing: entrada escalonada e movimento contínuo -------------- */
        await check('hero tem fades escalonados subtis e movimento contínuo suave', async () => {
            const context = await browser.newContext(mobileOptions());
            const page = await context.newPage();
            await page.goto(`${BASE}/`, { waitUntil: 'networkidle' });
            await page.waitForTimeout(1400);
            await shot(page, '03-hero-movimento.png');
            const data = await page.evaluate(() => {
                const hero = document.querySelector(
                    'section[aria-labelledby="landing-tone-title"]',
                );
                const entries = [...hero.querySelectorAll('.lm-hero-reveal')].map(
                    (element) => {
                    const style = getComputedStyle(element);

                        return {
                            tag: element.tagName.toLowerCase(),
                            name: style.animationName,
                            delay: parseFloat(style.animationDelay),
                            duration: parseFloat(style.animationDuration),
                        };
                    },
                );
                const smear = getComputedStyle(
                    hero.querySelector('.lm-palette-smear'),
                );
                const book = getComputedStyle(
                    hero.querySelector('.lm-palette-float'),
                );
                const halo = getComputedStyle(
                    hero.querySelector('.lm-hero-halo'),
                );

                return {
                    entries,
                    smear: {
                        name: smear.animationName,
                        duration: smear.animationDuration,
                        iteration: smear.animationIterationCount,
                    },
                    book: {
                        name: book.animationName,
                        duration: book.animationDuration,
                        iteration: book.animationIterationCount,
                    },
                    halo: {
                        name: halo.animationName,
                        duration: halo.animationDuration,
                        iteration: halo.animationIterationCount,
                    },
                };
            });
            measurements['hero-motion'] = data;
            assert(data.entries.length === 6, `elementos do hero: ${data.entries.length}`);
            const entryDelays = data.entries.map((entry) => entry.delay);
            assert(
                entryDelays.every(
                    (delay, index) => index === 0 || delay > entryDelays[index - 1],
                ),
                `delays não escalonados: ${JSON.stringify(entryDelays)}`,
            );
            assert(
                data.entries.some((entry) => entry.name === 'lm-hero-reveal') &&
                    data.entries.some((entry) => entry.name === 'lm-hero-soft'),
                `variantes de fade: ${JSON.stringify(data.entries.map((entry) => entry.name))}`,
            );
            assert(
                data.entries.every((entry) => entry.duration >= 0.66),
                `fades demasiado bruscos: ${JSON.stringify(data.entries.map((entry) => entry.duration))}`,
            );
            assert(
                data.smear.name.includes('lm-smear') &&
                    data.smear.name.includes('lm-hero-smear-drift') &&
                    data.smear.iteration.includes('infinite'),
                `smear: ${JSON.stringify(data.smear)}`,
            );
            assert(
                data.book.name === 'lm-float' &&
                    data.book.iteration === 'infinite' &&
                    data.book.duration === '6.5s',
                `livro flutuante: ${JSON.stringify(data.book)}`,
            );
            assert(
                data.halo.name.includes('lm-hero-art') &&
                    data.halo.name.includes('lm-hero-halo') &&
                    data.halo.iteration.includes('infinite'),
                `halo: ${JSON.stringify(data.halo)}`,
            );
            await context.close();

            const reducedContext = await browser.newContext(
                mobileOptions({ reducedMotion: 'reduce' }),
            );
            const reducedPage = await reducedContext.newPage();
            await reducedPage.goto(`${BASE}/`, { waitUntil: 'networkidle' });
            const reduced = await reducedPage.evaluate(() =>
                [
                    '.lm-palette-smear',
                    '.lm-palette-float',
                    '.lm-hero-halo',
                    '.lm-hero-reveal',
                ].map((selector) => {
                    const element = document.querySelector(selector);

                    return {
                        selector,
                        name: element
                            ? getComputedStyle(element).animationName
                            : 'missing',
                    };
                }),
            );
            assert(
                reduced.every((item) => item.name === 'none'),
                `reduced motion activo: ${JSON.stringify(reduced)}`,
            );
            await reducedContext.close();

            return `delays ${entryDelays.map((delay) => `${delay}s`).join('/')}; smear 14s, livro 6.5s, halo 9s`;
        });

        /* Painel: tema claro, toggle e persistência ----------------------------- */
        let adminState = null;

        await check('painel abre em claro por omissão e o toggle de tema é visível e persiste', async () => {
            const context = await browser.newContext(
                desktopOptions({ colorScheme: 'dark' }),
            );
            const page = await context.newPage();
            await page.goto(`${BASE}/painel/login`, { waitUntil: 'load' });
            await page.waitForSelector('.laudi-login', { timeout: 20000 });
            await page.waitForTimeout(300);
            const login = await page.evaluate(() => ({
                dark: document.documentElement.classList.contains('dark'),
                mode: getComputedStyle(document.documentElement)
                    .getPropertyValue('--default-theme-mode')
                    .trim(),
                brandLinks: [...document.querySelectorAll('.laudi-login-page .laudi-brand-link')].map(
                    (link) => link.getAttribute('href'),
                ),
            }));
            assert(!login.dark, 'login abriu em dark');
            assert(login.mode === 'light', `tema por omissão: ${login.mode}`);
            assert(
                login.brandLinks.length >= 1 &&
                    login.brandLinks.every((href) => href === BASE),
                `links de marca no login: ${JSON.stringify(login.brandLinks)}`,
            );
            await shot(page, '04-login-claro.png');

            await page.fill('input[type="email"]', SCENARIO.contas.admin);
            await page.fill('input[type="password"]', PASSWORD);
            await Promise.all([
                page.waitForURL('**/painel', { timeout: 30000 }),
                page.click('button[type="submit"]'),
            ]);
            await page.waitForSelector('.fi-layout', { timeout: 20000 });
            await page.waitForTimeout(450);

            const panel = await page.evaluate(() => {
                const toggle = document.querySelector('.laudi-theme-toggle');
                const bell = document.querySelector(
                    '.fi-topbar-database-notifications-btn',
                );

                return {
                    dark: document.documentElement.classList.contains('dark'),
                    bodyBg: getComputedStyle(document.body).backgroundColor,
                    toggle: toggle
                        ? {
                              display: getComputedStyle(toggle).display,
                              width: toggle.getBoundingClientRect().width,
                              label: toggle.getAttribute('aria-label'),
                          }
                        : null,
                    bellWidth: bell?.getBoundingClientRect().width ?? 0,
                };
            });
            measurements['panel-light'] = panel;
            assert(!panel.dark, 'painel abriu em dark');
            assert(
                panel.bodyBg === 'rgb(246, 242, 245)',
                `fundo claro: ${panel.bodyBg}`,
            );
            assert(
                panel.toggle !== null &&
                    panel.toggle.display === 'flex' &&
                    panel.toggle.width >= 44 &&
                    panel.toggle.label === 'Usar tema escuro',
                `toggle: ${JSON.stringify(panel.toggle)}`,
            );
            await shot(page, '05-painel-claro-com-toggle.png');

            await page.locator('.laudi-theme-toggle').click();
            await page.waitForTimeout(350);
            const dark = await page.evaluate(() => ({
                dark: document.documentElement.classList.contains('dark'),
                stored: localStorage.getItem('filament:theme:mode'),
                label: document.querySelector('.laudi-theme-toggle')?.getAttribute('aria-label'),
                bodyBg: getComputedStyle(document.body).backgroundColor,
            }));
            assert(dark.dark, 'toggle não activou dark');
            assert(dark.stored === 'dark', `localStorage: ${dark.stored}`);
            assert(dark.label === 'Usar tema claro', `label dark: ${dark.label}`);
            await shot(page, '06-painel-escuro-toggle.png');

            await page.reload({ waitUntil: 'load' });
            await page.waitForSelector('.fi-layout', { timeout: 20000 });
            await page.waitForTimeout(350);
            const persisted = await page.evaluate(() => ({
                dark: document.documentElement.classList.contains('dark'),
                bg: getComputedStyle(document.body).backgroundColor,
            }));
            assert(persisted.dark, 'dark não persistiu ao recarregar');
            assert(
                persisted.bg === 'rgb(18, 9, 22)',
                `fundo escuro recarregado: ${persisted.bg}`,
            );

            await page.locator('.laudi-theme-toggle').click();
            await page.waitForTimeout(300);
            assert(
                !(await page.evaluate(() =>
                    document.documentElement.classList.contains('dark'),
                )),
                'toggle não voltou ao claro',
            );

            adminState = await context.storageState();
            await context.close();

            return `toggle ${panel.toggle.width}px, claro → escuro → claro`;
        });

        /* Notificações desktop --------------------------------------------------- */
        await check('notificações desktop: X visível, clique fora, Escape, voltar nativo e sem sobreposição', async () => {
            assert(adminState !== null, 'sessão admin não foi guardada');
            const context = await browser.newContext({
                ...desktopOptions(),
                storageState: adminState,
            });
            const page = await context.newPage();
            await page.goto(`${BASE}/painel`, { waitUntil: 'load' });
            await page.waitForSelector('.fi-layout', { timeout: 20000 });
            await waitForPanelAlpine(page);

            await waitForNotifications(page);
            await shot(page, '07-notificacoes-desktop.png');
            const opened = await page.evaluate(() => {
                const modal = document.querySelector('.fi-modal.fi-modal-open');
                const windowEl = modal.querySelector('.fi-modal-window');
                const close = modal.querySelector('.fi-modal-close-btn');
                const heading = modal.querySelector('.fi-modal-heading');
                const closeRect = close.getBoundingClientRect();
                const headingRect = heading.getBoundingClientRect();
                const overlaps = !(
                    headingRect.right < closeRect.left ||
                    headingRect.bottom < closeRect.top ||
                    headingRect.top > closeRect.bottom
                );

                return {
                    text: modal.innerText,
                    window: windowEl.getBoundingClientRect().toJSON(),
                    viewportWidth: window.innerWidth,
                    close: {
                        display: getComputedStyle(close).display,
                        width: closeRect.width,
                        height: closeRect.height,
                        label: close.getAttribute('aria-label'),
                    },
                    overlaps,
                    state: window.history.state,
                };
            });
            measurements['notif-desktop'] = opened;
            assert(
                opened.text.includes('Compra por validar'),
                'lista de notificações vazia no QA',
            );
            assert(
                opened.close.display !== 'none' &&
                    opened.close.width >= 44 &&
                    opened.close.height >= 44 &&
                    opened.close.label === 'Fechar',
                `fechar desktop: ${JSON.stringify(opened.close)}`,
            );
            assert(!opened.overlaps, 'X sobrepõe-se ao título');
            assert(
                opened.window.right === opened.viewportWidth &&
                    opened.window.left > 0,
                `slide-over desktop: ${JSON.stringify(opened.window)}`,
            );
            assert(
                opened.state?.laudiPanelModal === 'database-notifications',
                `estado de histórico: ${JSON.stringify(opened.state)}`,
            );

            const box = await page.locator('.fi-modal.fi-modal-open .fi-modal-window').boundingBox();
            await page.mouse.click(Math.max(20, box.x / 2), box.y + box.height / 2);
            await page.waitForTimeout(500);
            assert(
                (await page.locator('.fi-modal.fi-modal-open').count()) === 0,
                'clique fora não fechou',
            );

            await waitForNotifications(page);
            await page.keyboard.press('Escape');
            await page.waitForTimeout(500);
            assert(
                (await page.locator('.fi-modal.fi-modal-open').count()) === 0,
                'Escape não fechou',
            );

            await waitForNotifications(page);
            await closeNotificationsWithBack(page);
            const afterBack = await page.evaluate(() => ({
                open: !!document.querySelector('.fi-modal.fi-modal-open'),
                path: location.pathname,
            }));
            assert(!afterBack.open, 'voltar nativo não fechou o modal');
            assert(
                afterBack.path === '/painel',
                `voltar nativo saiu para: ${afterBack.path}`,
            );

            await waitForNotifications(page);
            await page.locator('.fi-modal.fi-modal-open .fi-modal-close-btn').click();
            await page.waitForTimeout(500);
            const afterX = await page.evaluate(() => ({
                open: !!document.querySelector('.fi-modal.fi-modal-open'),
                path: location.pathname,
                state: history.state?.laudiPanelModal ?? null,
            }));
            assert(!afterX.open, 'X não fechou');
            assert(afterX.path === '/painel', `X saiu para: ${afterX.path}`);
            assert(afterX.state === null, `estado ficou no histórico: ${afterX.state}`);

            await context.close();

            return `X ${opened.close.width}×${opened.close.height}, back fecha sem sair de /painel`;
        });

        /* Notificações mobile ---------------------------------------------------- */
        await check('notificações mobile: drawer com faixa clicável, X, back nativo e Escape', async () => {
            assert(adminState !== null, 'sessão admin não foi guardada');
            const context = await browser.newContext({
                ...mobileOptions({ colorScheme: 'dark' }),
                storageState: adminState,
            });
            const page = await context.newPage();
            await page.goto(`${BASE}/painel`, { waitUntil: 'load' });
            await page.waitForSelector('.fi-layout', { timeout: 20000 });
            await waitForPanelAlpine(page);
            assert(
                !(await page.evaluate(() =>
                    document.documentElement.classList.contains('dark'),
                )),
                'painel mobile abriu em dark',
            );

            await waitForNotifications(page);
            await shot(page, '08-notificacoes-mobile.png');
            const opened = await page.evaluate(() => {
                const modal = document.querySelector('.fi-modal.fi-modal-open');
                const windowEl = modal.querySelector('.fi-modal-window');
                const close = modal.querySelector('.fi-modal-close-btn');
                const overlay = modal.querySelector('.fi-modal-close-overlay');
                const closeRect = close.getBoundingClientRect();
                const windowRect = windowEl.getBoundingClientRect();

                return {
                    window: windowRect.toJSON(),
                    close: {
                        display: getComputedStyle(close).display,
                        rect: closeRect.toJSON(),
                        label: close.getAttribute('aria-label'),
                    },
                    overlayPointerEvents: getComputedStyle(overlay).pointerEvents,
                    viewport: { width: innerWidth, height: innerHeight },
                    scrollWidth: document.documentElement.scrollWidth,
                };
            });
            measurements['notif-mobile'] = opened;
            assert(
                opened.close.display !== 'none' &&
                    opened.close.rect.width >= 44 &&
                    opened.close.rect.height >= 44 &&
                    opened.close.label === 'Fechar',
                `fechar mobile: ${JSON.stringify(opened.close)}`,
            );
            assert(
                opened.window.left >= 32 &&
                    opened.window.right === opened.viewport.width &&
                    opened.overlayPointerEvents === 'auto',
                `sem faixa para clicar fora: ${JSON.stringify(opened.window)}`,
            );
            assert(
                opened.scrollWidth <= opened.viewport.width,
                `scroll horizontal: ${opened.scrollWidth}/${opened.viewport.width}`,
            );

            await page.mouse.click(18, 420);
            await page.waitForTimeout(500);
            assert(
                (await page.locator('.fi-modal.fi-modal-open').count()) === 0,
                'clique fora no mobile não fechou',
            );

            await waitForNotifications(page);
            await closeNotificationsWithBack(page);
            const afterBack = await page.evaluate(() => ({
                open: !!document.querySelector('.fi-modal.fi-modal-open'),
                path: location.pathname,
            }));
            assert(!afterBack.open, 'back nativo no mobile não fechou');
            assert(
                afterBack.path === '/painel',
                `back nativo no mobile foi para: ${afterBack.path}`,
            );

            await waitForNotifications(page);
            await page.locator('.fi-modal.fi-modal-open .fi-modal-close-btn').click();
            await page.waitForTimeout(500);
            assert(
                (await page.locator('.fi-modal.fi-modal-open').count()) === 0,
                'X mobile não fechou',
            );

            await waitForNotifications(page);
            await page.keyboard.press('Escape');
            await page.waitForTimeout(500);
            assert(
                (await page.locator('.fi-modal.fi-modal-open').count()) === 0,
                'Escape mobile não fechou',
            );

            await context.close();

            return `drawer ${Math.round(opened.window.width)}px com faixa ${Math.round(opened.window.left)}px`;
        });

        /* Marca mobile → landing ------------------------------------------------- */
        await check('marca mobile do painel conduz à landing', async () => {
            assert(adminState !== null, 'sessão admin não foi guardada');
            const context = await browser.newContext({
                ...mobileOptions(),
                storageState: adminState,
            });
            const page = await context.newPage();
            await page.goto(`${BASE}/painel`, { waitUntil: 'load' });
            await page.waitForSelector('.fi-layout', { timeout: 20000 });
            await page.waitForTimeout(350);
            const href = await page
                .locator('.laudi-topbar-brand a')
                .getAttribute('href');
            assert(href === BASE, `logo mobile: ${href}`);
            await Promise.all([
                page.waitForURL(`${BASE}/`, { timeout: 30000 }),
                page.locator('.laudi-topbar-brand a').click(),
            ]);
            assert(
                new URL(page.url()).pathname === '/',
                `logo mobile não foi para a landing: ${page.url()}`,
            );
            await context.close();

            return 'logo mobile → /';
        });

        /* Logout e marca → landing ----------------------------------------------- */
        await check('logout e marca conduzem à landing a partir do painel e do login', async () => {
            assert(adminState !== null, 'sessão admin não foi guardada');
            const context = await browser.newContext({
                ...desktopOptions(),
                storageState: adminState,
            });
            const page = await context.newPage();
            await page.goto(`${BASE}/painel`, { waitUntil: 'load' });
            await page.waitForSelector('.fi-layout', { timeout: 20000 });
            await page.waitForTimeout(350);

            const panelLogo = await page
                .locator('.fi-topbar-start a')
                .first()
                .getAttribute('href');
            assert(
                panelLogo === '/' || panelLogo === BASE,
                `logo do painel: ${panelLogo}`,
            );

            await Promise.all([
                page.waitForURL(`${BASE}/`, { timeout: 30000 }),
                page.locator('.fi-topbar-start a').first().click(),
            ]);
            assert(
                new URL(page.url()).pathname === '/',
                `logo do painel não foi para a landing: ${page.url()}`,
            );

            await page.goto(`${BASE}/painel`, { waitUntil: 'load' });
            await page.waitForSelector('.fi-layout', { timeout: 20000 });
            await Promise.all([
                page.waitForURL(`${BASE}/`, { timeout: 30000 }),
                page.locator('.laudi-sidebar-logout').click(),
            ]);
            await page.waitForSelector('h1', { timeout: 20000 });
            assert(
                (await page.locator('h1').first().innerText()).includes('Beleza'),
                'landing não abriu após logout',
            );
            await page.waitForTimeout(1000);
            await shot(page, '09-logout-landing.png');

            await page.goto(`${BASE}/painel/login`, { waitUntil: 'load' });
            await page.waitForSelector('.laudi-login', { timeout: 20000 });
            await Promise.all([
                page.waitForURL(`${BASE}/`, { timeout: 30000 }),
                page.locator('.laudi-login-hero-brand').click(),
            ]);
            assert(
                new URL(page.url()).pathname === '/',
                `logo do login não foi para a landing: ${page.url()}`,
            );

            await context.close();

            return 'logout → /, logo login/sidebar → /';
        });
    } finally {
        await browser.close();
    }

    const passed = results.filter((result) => result.status === 'PASS').length;

    fs.writeFileSync(
        path.join(OUT, 'resultados-browser.json'),
        JSON.stringify(
            {
                gerado_em: new Date().toISOString(),
                resultado: `${passed}/${results.length} PASS`,
                resultados: results,
                capturas: screenshots,
                medicoes: measurements,
            },
            null,
            4,
        ) + '\n',
    );

    console.log(`\n${passed}/${results.length} PASS`);

    if (passed !== results.length) {
        process.exitCode = 1;
    }
})();
