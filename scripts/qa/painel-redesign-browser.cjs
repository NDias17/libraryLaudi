#!/usr/bin/env node

/**
 * Evidência de browser da #193 — redesign do painel Filament.
 *
 * Preparação:
 *   touch database/qa-painel.sqlite
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-painel.sqlite \
 *     php artisan migrate:fresh --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-painel.sqlite \
 *     php artisan db:seed --class=MedalSeeder --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-painel.sqlite \
 *     php scripts/qa/painel-redesign-seed.php
 *   npm run build
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-painel.sqlite \
 *     APP_URL=http://127.0.0.1:8155 SESSION_DRIVER=file CACHE_STORE=file \
 *     php -S 127.0.0.1:8155 -t public scripts/evidence-router.php
 *
 * Execução:
 *   QA_BASE_URL=http://127.0.0.1:8155 node scripts/qa/painel-redesign-browser.cjs
 */

'use strict';

const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const ROOT = path.resolve(__dirname, '../..');
const OUT = path.join(ROOT, 'docs/qa/painel-redesign');
const BASE = (process.env.QA_BASE_URL ?? 'http://127.0.0.1:8155').replace(/\/$/, '');
const SCENARIO = JSON.parse(
    fs.readFileSync(path.join(ROOT, 'storage/app/qa-painel-scenario.json'), 'utf8'),
);
const PASSWORD = SCENARIO.palavra_passe;

const results = [];
const screenshots = [];
const measurements = {};

const DESKTOP = { viewport: { width: 1440, height: 1000 }, deviceScaleFactor: 1 };
const TABLET = { viewport: { width: 1024, height: 900 }, deviceScaleFactor: 1 };
const MOBILE = {
    viewport: { width: 390, height: 844 },
    deviceScaleFactor: 2,
    isMobile: true,
    hasTouch: true,
};

const FRAMBOESA = 'rgb(194, 24, 91)';
const AMEIXA = 'rgb(46, 15, 51)';
const RUBOR = 'rgb(255, 228, 236)';
const ROSA = 'rgb(255, 194, 212)';
const PESSEGO = 'rgb(255, 154, 98)';
const WHITE = 'rgb(255, 255, 255)';
const TEXT = 'rgb(46, 15, 51)';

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

async function open(page, route) {
    await page.goto(`${BASE}${route}`, { waitUntil: 'load' });
    await page.waitForSelector('.fi-layout, .laudi-login', { timeout: 20000 });
    await page.waitForTimeout(350);
}

async function shot(page, name, fullPage = true) {
    await page.screenshot({ path: path.join(OUT, name), fullPage });
    screenshots.push(name);
}

async function login(context, email) {
    const page = await context.newPage();
    await open(page, '/painel/login');
    await page.fill('input[type="email"]', email);
    await page.fill('input[type="password"]', PASSWORD);
    await Promise.all([
        page.waitForURL('**/painel', { timeout: 30000 }),
        page.click('button[type="submit"]'),
    ]);
    await page.waitForSelector('.fi-layout', { timeout: 20000 });
    await page.waitForTimeout(350);

    return page;
}

async function setTheme(page, theme) {
    await page.evaluate((value) => {
        localStorage.setItem('filament:theme:mode', value);
    }, theme);
    await page.reload({ waitUntil: 'load' });
    await page.waitForSelector('.fi-layout, .laudi-login', { timeout: 20000 });
    await page.waitForTimeout(350);
}

async function waitForFileUploads(page) {
    await page.waitForSelector('.fi-fo-file-upload .filepond--root', { timeout: 20000 });
    await page.waitForFunction(
        () => {
            const roots = [
                ...document.querySelectorAll('.fi-fo-file-upload .filepond--root'),
            ];

            if (roots.length < 2) {
                return false;
            }

            return roots.every((root) => {
                const busy = [
                    ...root.querySelectorAll(
                        '.filepond--file-status-main, .filepond--drop-label',
                    ),
                ].some((element) =>
                    /loading|a carregar/i.test(element.textContent ?? ''),
                );

                return (
                    !busy &&
                    (root.querySelector('.filepond--drop-label') ||
                        root.querySelector('.filepond--item'))
                );
            });
        },
        undefined,
        { timeout: 20000 },
    );
    await page.waitForTimeout(250);
}

async function buttonColors(button) {
    return button.evaluate((element) => {
        const style = getComputedStyle(element);

        return {
            background: style.backgroundColor,
            color: style.color,
            height: element.getBoundingClientRect().height,
        };
    });
}

function assertButtonColors(colors, background, color, label) {
    assert(
        colors.background === background,
        `${label}: fundo ${colors.background}, esperado ${background}`,
    );
    assert(
        colors.color === color,
        `${label}: texto ${colors.color}, esperado ${color}`,
    );
}

async function measure(page, label) {
    const data = await page.evaluate(() => {
        const tableContent = document.querySelector('.fi-ta-content-ctn');
        const activeItem = document.querySelector('.fi-sidebar-item.fi-active > .fi-sidebar-item-btn');
        const hero = document.querySelector('.laudi-login-hero');
        const loginBox = document.querySelector('.laudi-login-box');

        return {
            viewport: window.innerWidth,
            pageScrollWidth: document.documentElement.scrollWidth,
            bodyScrollWidth: document.body.scrollWidth,
            table:
                tableContent === null
                    ? null
                    : {
                          scrollWidth: tableContent.scrollWidth,
                          clientWidth: tableContent.clientWidth,
                      },
            activeSidebarBg:
                activeItem === null ? null : getComputedStyle(activeItem).backgroundColor,
            heroDisplay: hero === null ? null : getComputedStyle(hero).display,
            heroBackground: hero === null ? null : getComputedStyle(hero).backgroundColor,
            loginBoxWidth:
                loginBox === null ? null : loginBox.getBoundingClientRect().width,
        };
    });

    measurements[label] = data;

    return data;
}

async function assertNoHorizontalScroll(page, label) {
    const data = await measure(page, label);
    assert(
        data.pageScrollWidth <= data.viewport,
        `${label}: página ${data.pageScrollWidth} > ${data.viewport}`,
    );
    assert(
        data.bodyScrollWidth <= data.viewport,
        `${label}: body ${data.bodyScrollWidth} > ${data.viewport}`,
    );
    if (data.table !== null) {
        assert(
            data.table.scrollWidth <= data.table.clientWidth + 2,
            `${label}: tabela ${data.table.scrollWidth}/${data.table.clientWidth}`,
        );
    }

    return data;
}

async function assertModalChrome(modal, { submitLabel, cancelLabel, submitBg }) {
    const text = await modal.innerText();
    const closeDisplay = await modal
        .locator('.fi-modal-close-btn')
        .evaluate((el) => getComputedStyle(el).display)
        .catch(() => 'none');
    const width = await modal.evaluate((el) => el.getBoundingClientRect().width);
    const headingFont = await modal
        .locator('.fi-modal-heading')
        .evaluate((el) => getComputedStyle(el).fontSize);
    const headingAlign = await modal
        .locator('.fi-modal-heading')
        .evaluate((el) => getComputedStyle(el).textAlign);
    const descriptionFont = await modal
        .locator('.fi-modal-description')
        .evaluate((el) => getComputedStyle(el).fontSize);
    const submit = modal.getByRole('button', { name: submitLabel, exact: true });
    const cancel = modal.getByRole('button', { name: cancelLabel, exact: true });
    const submitBox = await submit.boundingBox();
    const cancelBox = await cancel.boundingBox();

    assert(!text.includes('Confirmar'), 'CTA genérico Confirmar presente');
    assert(closeDisplay === 'none', `botão de fechar visível (${closeDisplay})`);
    assert(Math.abs(width - 488) <= 2, `largura do modal ${width}, esperado 488`);
    assert(headingFont === '22px', `título ${headingFont}, esperado 22px`);
    assert(headingAlign === 'left', `alinhamento do título ${headingAlign}`);
    assert(descriptionFont === '16px', `descrição ${descriptionFont}, esperado 16px`);
    assert(submitBox !== null && cancelBox !== null, 'CTAs do modal ausentes');
    assert(
        cancelBox.x + cancelBox.width <= submitBox.x + 1,
        'Cancelar deve aparecer antes do CTA no rodapé',
    );
    assert((await submit.locator('svg').count()) > 0, 'CTA sem ícone');

    const submitColors = await buttonColors(submit);
    const cancelColors = await buttonColors(cancel);
    assertButtonColors(submitColors, submitBg, WHITE, submitLabel);
    assertButtonColors(cancelColors, RUBOR, TEXT, cancelLabel);
    assert(Math.abs(submitColors.height - 44) <= 1, `${submitLabel}: altura ${submitColors.height}`);
    assert(Math.abs(cancelColors.height - 44) <= 1, `${cancelLabel}: altura ${cancelColors.height}`);
}

(async () => {
    fs.mkdirSync(OUT, { recursive: true });

    const browser = await chromium.launch({ headless: true });

    try {
        /* Login ------------------------------------------------------------------ */
        const guestContext = await browser.newContext(DESKTOP);
        const guest = await guestContext.newPage();

        await check('login split-screen segue o artboard (ameixa, marca e formulário à direita)', async () => {
            await open(guest, '/painel/login');
            const data = await measure(guest, 'login-desktop');
            await shot(guest, '01-login-desktop.png');
            const text = await guest.locator('body').innerText();
            const login = await guest.evaluate(() => {
                const hero = document.querySelector('.laudi-login-hero');
                const tagline = document.querySelector('.laudi-login-hero-tagline');
                const heading = document.querySelector('.laudi-login-heading');
                const icon = document.querySelector('.laudi-login-icon');
                const submit = document.querySelector('.laudi-login-box .fi-btn');

                return {
                    heroWidth: hero?.getBoundingClientRect().width ?? 0,
                    heroBackground: hero ? getComputedStyle(hero).backgroundColor : null,
                    taglineSize: tagline ? getComputedStyle(tagline).fontSize : null,
                    headingSize: heading ? getComputedStyle(heading).fontSize : null,
                    iconBackground: icon ? getComputedStyle(icon).backgroundColor : null,
                    submitBackground: submit ? getComputedStyle(submit).backgroundColor : null,
                    submitHeight: submit?.getBoundingClientRect().height ?? 0,
                };
            });

            assert(text.includes('Laudi Maison'), 'marca ausente');
            assert(text.includes('Entrar no painel'), 'título ausente');
            assert(text.includes('Beleza que se lê, página a página.'), 'frase da marca ausente');
            assert(text.includes('Email') && text.includes('Palavra-passe'), 'campos ausentes');
            assert(text.includes('Lembrar-me'), 'lembrar-me ausente');
            assert(text.includes('Entrar'), 'CTA ausente');
            assert(data.heroBackground === AMEIXA, `fundo do hero: ${data.heroBackground}`);
            assert(
                login.heroWidth >= data.viewport * 0.48 && login.heroWidth <= data.viewport * 0.52,
                `hero ${login.heroWidth}`,
            );
            assert(data.loginBoxWidth !== null && data.loginBoxWidth <= 404, `formulário ${data.loginBoxWidth}`);
            assert(login.taglineSize === '52px', `tagline ${login.taglineSize}`);
            assert(login.headingSize === '30px', `título ${login.headingSize}`);
            assert(login.iconBackground === PESSEGO, `ícone ${login.iconBackground}`);
            assert(login.submitBackground === FRAMBOESA, `CTA ${login.submitBackground}`);
            assert(Math.abs(login.submitHeight - 48) <= 1, `CTA ${login.submitHeight}px`);

            return `hero ${Math.round(login.heroWidth)}/${data.viewport}, formulário ${Math.round(data.loginBoxWidth)}px`;
        });

        await check('login em modo escuro mantém a composição legível', async () => {
            await setTheme(guest, 'dark');
            const isDark = await guest.evaluate(() => document.documentElement.classList.contains('dark'));
            const heroBg = await guest.locator('.laudi-login-hero').evaluate((el) => getComputedStyle(el).backgroundColor);
            assert(isDark, 'html.dark não aplicado');
            assert(heroBg === AMEIXA, `hero escuro inesperado: ${heroBg}`);
            await shot(guest, '02-login-dark.png');

            return 'html.dark ativo';
        });

        await guestContext.close();

        const guestMobileContext = await browser.newContext(MOBILE);
        const guestMobile = await guestMobileContext.newPage();

        await check('login mobile mostra marca no topo, sem hero e sem scroll horizontal', async () => {
            await open(guestMobile, '/painel/login');
            const data = await measure(guestMobile, 'login-mobile');
            await shot(guestMobile, '03-login-mobile.png');
            const brandDisplay = await guestMobile
                .locator('.laudi-login-mobile-brand')
                .evaluate((el) => getComputedStyle(el).display);
            assert(data.heroDisplay === 'none', `hero visível no mobile: ${data.heroDisplay}`);
            assert(brandDisplay !== 'none', 'marca mobile ausente');
            assert(data.loginBoxWidth <= 360, `formulário mobile ${data.loginBoxWidth}px`);
            await assertNoHorizontalScroll(guestMobile, 'login-mobile-scroll');

            return `scroll ${data.pageScrollWidth}/${data.viewport}`;
        });

        await guestMobileContext.close();

        await check('login do site encaminha staff directamente para /painel sem iframe', async () => {
            const context = await browser.newContext(DESKTOP);
            const page = await context.newPage();
            await page.goto(`${BASE}/login`, { waitUntil: 'load' });
            await page.waitForSelector('input[type="email"]', { timeout: 20000 });
            await page.fill('input[type="email"]', SCENARIO.contas.admin);
            await page.fill('input[type="password"]', PASSWORD);
            await page.locator('button').filter({ hasText: 'Entrar' }).last().click();
            await page.waitForURL('**/painel', { timeout: 30000 });
            await page.waitForSelector('.fi-layout', { timeout: 20000 });
            const path = new URL(page.url()).pathname;
            const iframes = await page.locator('iframe').count();
            await page.goto(`${BASE}/`, { waitUntil: 'load' });
            await page.waitForSelector('header a', { timeout: 20000 });
            const linkTag = await page
                .locator('header a')
                .filter({ hasText: 'Painel' })
                .first()
                .evaluate((element) => element.tagName);
            await context.close();

            assert(path === '/painel', `redireccionou para ${path}`);
            assert(iframes === 0, `iframe inesperado: ${iframes}`);
            assert(linkTag === 'A', `link Painel não é âncora nativa (${linkTag})`);

            return 'login e link Painel em navegação completa';
        });

        /* Dashboard admin -------------------------------------------------------- */
        const adminContext = await browser.newContext(DESKTOP);
        const admin = await login(adminContext, SCENARIO.contas.admin);

        await check('dashboard admin usa KPIs, sidebar rubor e rodapé com conta', async () => {
            await open(admin, '/painel');
            await shot(admin, '04-dashboard-admin-desktop.png');
            await assertNoHorizontalScroll(admin, 'dashboard-admin-desktop');
            const text = await admin.locator('body').innerText();
            const data = await admin.evaluate(() => {
                const kpis = [...document.querySelectorAll('.laudi-kpi')].map((element) => ({
                    text: element.innerText.replace(/\n/g, '|'),
                    background: getComputedStyle(element).backgroundColor,
                    radius: getComputedStyle(element).borderRadius,
                }));
                const account = document.querySelector('.laudi-sidebar-account');
                const logout = document.querySelector('.laudi-sidebar-logout');
                const bell = document.querySelector('.fi-topbar-database-notifications-btn');
                const search = document.querySelector('.fi-global-search-field');
                const sidebar = document.querySelector('.fi-sidebar');

                return {
                    kpis,
                    sidebarWidth: sidebar?.getBoundingClientRect().width ?? 0,
                    accountText: account?.innerText.replace(/\n/g, '|') ?? '',
                    logout: logout
                        ? {
                              background: getComputedStyle(logout).backgroundColor,
                              border: getComputedStyle(logout).borderColor,
                              radius: getComputedStyle(logout).borderRadius,
                          }
                        : null,
                    bell:
                        bell === null
                            ? null
                            : {
                                  width: bell.getBoundingClientRect().width,
                                  background: getComputedStyle(bell).backgroundColor,
                                  radius: getComputedStyle(bell).borderRadius,
                              },
                    searchWidth: search?.getBoundingClientRect().width ?? 0,
                };
            });

            assert(text.includes('Olá, Laura'), 'saudação ausente');
            assert(text.includes('Compras por validar'), 'KPI de compras ausente');
            assert(text.includes('Ebooks publicados'), 'KPI de ebooks ausente');
            assert(text.includes('Com falha'), 'KPI de falhas ausente');
            assert(text.includes('Avaliações'), 'KPI de avaliações ausente');
            assert(text.includes('Ebooks a processar ou com falha'), 'widget de ebooks ausente');
            assert(text.includes('Notificações recentes'), 'widget de notificações ausente');
            assert(text.includes('Atalhos'), 'widget de atalhos ausente');
            assert(text.includes('Ver todas') && text.includes('Ver Ebooks'), 'ligações dos widgets ausentes');
            assert(!text.includes('Primeiros passos no painel'), 'onboarding ainda visível no dashboard');
            assert(data.kpis.length === 4, `KPIs: ${data.kpis.length}`);
            assert(data.kpis[0].background === PESSEGO, `KPI compras: ${data.kpis[0].background}`);
            assert(data.kpis[1].background === RUBOR, `KPI publicados: ${data.kpis[1].background}`);
            assert(data.kpis[2].background === ROSA, `KPI falhas: ${data.kpis[2].background}`);
            assert(data.kpis[3].background === WHITE, `KPI avaliações: ${data.kpis[3].background}`);
            assert(data.kpis.every((kpi) => kpi.radius === '20px'), 'raio dos KPIs diferente de 20px');
            assert(Math.abs(data.sidebarWidth - 240) <= 1, `sidebar ${data.sidebarWidth}px`);
            assert(data.accountText.includes('Laura Painel'), 'nome ausente no rodapé');
            assert(data.accountText.includes('Administração'), 'papel ausente no rodapé');
            assert(data.accountText.includes('Terminar sessão'), 'terminar sessão ausente');
            assert(data.logout?.background === RUBOR, `logout fundo: ${data.logout?.background}`);
            assert(data.logout?.border === FRAMBOESA, `logout contorno: ${data.logout?.border}`);
            assert(data.logout?.radius === '18px 4px 18px 18px', `logout raio: ${data.logout?.radius}`);
            assert(Math.abs(data.bell.width - 44) <= 1, `sino ${data.bell.width}px`);
            assert(data.bell.background === RUBOR, `sino fundo: ${data.bell.background}`);
            assert(Math.abs(data.searchWidth - 240) <= 2, `pesquisa ${data.searchWidth}px`);
            assert((await measure(admin, 'dashboard-admin-active')).activeSidebarBg === RUBOR, 'item ativo fora do rubor');

            return `4 KPIs, sidebar ${data.sidebarWidth}px`;
        });

        await check('dashboard admin em modo escuro é coerente', async () => {
            await setTheme(admin, 'dark');
            const bg = await admin.evaluate(() => getComputedStyle(document.body).backgroundColor);
            const isDark = await admin.evaluate(() => document.documentElement.classList.contains('dark'));
            await shot(admin, '05-dashboard-admin-dark.png');
            assert(isDark, 'html.dark não aplicado');
            assert(bg === 'rgb(18, 9, 22)', `fundo escuro inesperado: ${bg}`);
            await setTheme(admin, 'light');

            return `fundo ${bg}`;
        });

        await check('dashboard admin em tablet sem scroll horizontal', async () => {
            await admin.setViewportSize(TABLET.viewport);
            await open(admin, '/painel');
            await shot(admin, '06-dashboard-admin-tablet.png');
            const data = await assertNoHorizontalScroll(admin, 'dashboard-admin-tablet');
            await admin.setViewportSize(DESKTOP.viewport);

            return `scroll ${data.pageScrollWidth}/${data.viewport}`;
        });

        await check('perfil no painel permite actualizar conta e palavra-passe', async () => {
            await open(admin, '/painel/profile');
            await shot(admin, '31-profile-desktop.png');
            const data = await assertNoHorizontalScroll(admin, 'profile-desktop');
            const text = await admin.locator('body').innerText();
            const layout = await admin.evaluate(() => ({
                formWidth: document.querySelector('.fi-sc-form')?.getBoundingClientRect().width ?? 0,
                profileLink: document.querySelector('.laudi-sidebar-account-link')?.getAttribute('href') ?? '',
                sections: [...document.querySelectorAll('.fi-section-header-heading')].map((el) => el.innerText.trim()),
            }));

            assert(text.includes('Dados da conta') && text.includes('Alterar palavra-passe'), 'secções ausentes');
            assert(text.includes('Nome') && text.includes('Email') && text.includes('Papel'), 'campos ausentes');
            assert(text.includes('Administrador'), 'papel actual ausente');
            assert(text.includes('Nova palavra-passe'), 'campo de palavra-passe ausente');
            assert(text.includes('Guardar alterações') && text.includes('Cancelar'), 'botões ausentes');
            assert(layout.profileLink === `${BASE}/painel/profile`, `link do perfil: ${layout.profileLink}`);
            assert(
                layout.sections.join('|') === 'Dados da conta|Alterar palavra-passe|Eliminar conta',
                `secções: ${layout.sections.join(', ')}`,
            );
            assert(text.includes('Eliminar conta'), 'eliminação da conta ausente');
            assert(layout.formWidth >= 740 && layout.formWidth <= 790, `formulário ${layout.formWidth}px`);

            return `formulário ${Math.round(layout.formWidth)}px, scroll ${data.pageScrollWidth}/${data.viewport}`;
        });

        /* Ebooks ----------------------------------------------------------------- */
        await check('lista de Ebooks usa abas, capa, acções circulares e paginação do artboard', async () => {
            await open(admin, '/painel/ebooks');
            await shot(admin, '07-ebooks-list-desktop.png');
            const data = await assertNoHorizontalScroll(admin, 'ebooks-desktop');
            const text = await admin.locator('body').innerText();
            const list = await admin.evaluate(() => {
                const tabs = [...document.querySelectorAll('.laudi-table-tab')].map((element) => ({
                    label: element.innerText.trim(),
                    selected: element.getAttribute('aria-selected'),
                    background: getComputedStyle(element).backgroundColor,
                }));
                const action = document.querySelector('.fi-ta-actions .fi-icon-btn');
                const cover = document.querySelector('.laudi-ebook-cell-cover');
                const row = document.querySelector('.fi-ta-table tbody tr');
                const headers = [...document.querySelectorAll('.fi-ta-table thead th')].map((th) =>
                    th.innerText.trim(),
                );
                const perPage = document.querySelector('.fi-pagination-records-per-page-select:not(.fi-compact)');
                const perPageLabel = perPage ? getComputedStyle(perPage, '::after').content : '';

                return {
                    tabs,
                    headers,
                    action: action
                        ? {
                              width: action.getBoundingClientRect().width,
                              height: action.getBoundingClientRect().height,
                              background: getComputedStyle(action).backgroundColor,
                              radius: getComputedStyle(action).borderRadius,
                          }
                        : null,
                    cover: cover
                        ? {
                              width: cover.getBoundingClientRect().width,
                              height: cover.getBoundingClientRect().height,
                          }
                        : null,
                    rowHeight: row?.getBoundingClientRect().height ?? 0,
                    perPageLabel,
                };
            });

            assert(
                list.tabs.map((tab) => tab.label).join('|') === 'Todos|Publicados|Rascunhos|Com falha',
                `abas: ${list.tabs.map((tab) => tab.label).join(', ')}`,
            );
            assert(list.tabs[0].selected === 'true' && list.tabs[0].background === RUBOR, 'aba ativa fora do rubor');
            assert(
                list.headers.join('|') === 'Título|Estado|Preço|Páginas|Cupões|Acções',
                `colunas: ${list.headers.join(', ')}`,
            );
            assert(text.includes('Manual de QA — Publicado'), 'ebook publicado ausente');
            assert(text.includes('A mostrar 4 resultados'), 'resumo da paginação ausente');
            assert(list.perPageLabel.includes('por página'), `paginação: ${list.perPageLabel}`);
            assert(list.action !== null, 'sem acções circulares');
            assert(list.action.width === 44 && list.action.height === 44, `acção ${list.action.width}x${list.action.height}`);
            assert(list.action.background === RUBOR, `acção fundo ${list.action.background}`);
            assert(list.action.radius === '999px', `acção raio ${list.action.radius}`);
            assert(list.cover !== null && list.cover.width === 34 && list.cover.height === 48, `capa ${list.cover?.width}x${list.cover?.height}`);
            assert(list.rowHeight >= 56 && list.rowHeight <= 84, `linha ${list.rowHeight}px`);
            assert(
                await admin.getByRole('button', { name: 'Filtros' }).isVisible(),
                'botão Filtros ausente',
            );

            return `tabela ${data.table.scrollWidth}/${data.table.clientWidth}, linha ${list.rowHeight}px`;
        });

        await check('abas de estado filtram a lista de Ebooks', async () => {
            await open(admin, '/painel/ebooks');
            await admin.locator('.laudi-table-tab', { hasText: 'Rascunhos' }).click();
            await admin.waitForTimeout(500);
            const text = await admin.locator('body').innerText();
            assert(text.includes('Manual de QA — Pronto a publicar'), 'rascunho ausente na aba Rascunhos');
            assert(!text.includes('Manual de QA — Publicado'), 'publicado visível na aba Rascunhos');
            await admin.locator('.laudi-table-tab', { hasText: 'Todos' }).click();
            await admin.waitForTimeout(400);

            return 'Rascunhos isola o rascunho';
        });

        await check('lista de Ebooks em tablet sem scroll horizontal', async () => {
            await admin.setViewportSize(TABLET.viewport);
            await open(admin, '/painel/ebooks');
            await shot(admin, '08-ebooks-list-tablet.png');
            const data = await assertNoHorizontalScroll(admin, 'ebooks-tablet');
            await admin.setViewportSize(DESKTOP.viewport);

            return `scroll ${data.pageScrollWidth}/${data.viewport}`;
        });

        await check('editar Ebook usa duas colunas, uploads e estado de publicação', async () => {
            await open(admin, `/painel/ebooks/${SCENARIO.ebooks.pronto.slug}/edit`);
            await waitForFileUploads(admin);
            await shot(admin, '09-ebook-edit-desktop.png');
            const text = await admin.locator('body').innerText();
            const layout = await admin.evaluate(() => {
                const sections = [...document.querySelectorAll('.fi-section')].map((section) => ({
                    title: section.querySelector('.fi-section-header-heading')?.innerText.trim() ?? '',
                    rect: section.getBoundingClientRect().toJSON(),
                }));
                const informacao = sections.find((section) => section.title === 'Informação');
                const ficheiros = sections.find((section) => section.title === 'Ficheiros');
                const publicacao = sections.find((section) => section.title.startsWith('Publicação'));
                const dropLabel = document.querySelector('.fi-fo-file-upload .filepond--drop-label label');
                const roots = [
                    ...document.querySelectorAll('.fi-fo-file-upload .filepond--root'),
                ];

                return {
                    sections: sections.map((section) => section.title),
                    twoColumns:
                        informacao !== undefined &&
                        ficheiros !== undefined &&
                        Math.abs(informacao.rect.top - ficheiros.rect.top) <= 4 &&
                        ficheiros.rect.left >= informacao.rect.right - 4,
                    publicationBelow:
                        ficheiros !== undefined &&
                        publicacao !== undefined &&
                        publicacao.rect.top >= ficheiros.rect.bottom - 4,
                    uploads: roots.length,
                    inputs: document.querySelectorAll('.fi-fo-file-upload input[type="file"]').length,
                    items: document.querySelectorAll('.fi-fo-file-upload .filepond--item').length,
                    dropIcon: dropLabel ? getComputedStyle(dropLabel, '::before').content : null,
                };
            });

            assert(text.includes('Informação') && text.includes('Ficheiros') && text.includes('Publicação'), 'secções ausentes');
            assert(text.includes('Rascunho'), 'badge de estado ausente');
            assert(text.includes('Pronto para publicar.'), 'próximo passo ausente');
            assert(
                text.includes('Pronto para publicar. Usa a acção «Publicar» no topo desta página.'),
                'estado do processamento ausente',
            );
            assert(text.includes('PDF original carregado.'), 'PDF original ausente');
            assert(text.includes('Guardar alterações') && text.includes('Cancelar'), 'botões do formulário ausentes');
            assert(text.includes('Ebooks') && !text.includes('Painel >'), 'breadcrumbs inesperados');
            assert(!text.includes('Identidade editorial'), 'secção antiga ainda presente');
            assert(layout.twoColumns, 'Informação e Ficheiros não estão lado a lado');
            assert(layout.publicationBelow, 'Publicação não está abaixo de Ficheiros');
            assert(layout.uploads === 2 && layout.inputs === 2, `uploads ${layout.uploads}/${layout.inputs}`);
            assert(layout.items >= 1, 'capa actual não carregou');
            assert(layout.dropIcon && layout.dropIcon !== 'none', 'ícone de upload ausente');

            const pdfLink = admin.getByRole('link', { name: 'Abrir PDF original' });
            assert(await pdfLink.isVisible(), 'link do PDF original ausente');
            const pdfHref = await pdfLink.getAttribute('href');
            const pdfResponse = await admin.evaluate(async (url) => {
                const response = await fetch(url);
                return { status: response.status, type: response.headers.get('content-type') ?? '' };
            }, pdfHref);
            assert(pdfResponse.status === 200, `PDF original devolveu ${pdfResponse.status}`);
            assert(pdfResponse.type.includes('application/pdf'), `tipo do PDF: ${pdfResponse.type}`);

            return `2 colunas, uploads ${layout.uploads}, PDF 200`;
        });

        await check('editar Ebook em falha e em processamento mostra os estados editoriais', async () => {
            await open(admin, `/painel/ebooks/${SCENARIO.ebooks.falhou.slug}/edit`);
            await admin.waitForTimeout(300);
            const failedText = await admin.locator('body').innerText();
            const errorValues = await admin
                .locator('textarea')
                .evaluateAll((elements) => elements.map((element) => element.value));
            assert(failedText.includes('Falhou'), 'estado Falhou ausente');
            assert(failedText.includes('Erro de processamento'), 'campo de erro ausente');
            assert(
                errorValues.some((value) => value.includes('Não foi possível extrair as páginas do PDF.')),
                'mensagem de erro ausente',
            );
            assert(failedText.includes('Reprocessar'), 'acção Reprocessar ausente');
            await shot(admin, '09b-ebook-edit-error-desktop.png');

            await open(admin, `/painel/ebooks/${SCENARIO.ebooks.processar.slug}/edit`);
            await admin.waitForTimeout(300);
            const processingText = await admin.locator('body').innerText();
            assert(processingText.includes('A processar'), 'estado A processar ausente');
            assert(processingText.includes('A processar o PDF.'), 'progresso textual ausente');
            assert((await admin.locator('.laudi-processing-bar').count()) === 1, 'barra de progresso ausente');
            assert(
                (await admin.locator('.fi-header-actions-ctn .fi-btn').count()) === 0,
                'acções inesperadas durante o processamento',
            );
            await shot(admin, '09c-ebook-edit-processing-desktop.png');

            return 'falha e processamento visíveis';
        });

        await check('criar Ebook segue o formulário em duas colunas e botões do artboard', async () => {
            await open(admin, '/painel/ebooks/create');
            await waitForFileUploads(admin);
            await shot(admin, '09d-ebook-create-desktop.png');
            const text = await admin.locator('body').innerText();
            const values = await admin.evaluate(() => {
                const fields = [...document.querySelectorAll('input')].map((input) => input.value);
                return {
                    dropzones: document.querySelectorAll('.filepond--drop-label').length,
                    emptyDate: fields.filter((value) => value === '—').length,
                };
            });
            assert(text.includes('Criar Ebook'), 'título Criar Ebook ausente');
            assert(text.includes('Informação') && text.includes('Ficheiros') && text.includes('Publicação'), 'secções ausentes');
            assert(text.includes('Criar e criar novo') && text.includes('Cancelar'), 'botões do artboard ausentes');
            assert(text.includes('Arrasta um ficheiro ou selecciona'), 'dropzone ausente');
            assert(values.dropzones === 2, `dropzones: ${values.dropzones}`);
            assert(values.emptyDate >= 1, 'Publicado em devia mostrar —');

            return '2 colunas, 2 dropzones';
        });

        await check('ver Ebook mostra dados e acções editoriais', async () => {
            await open(admin, `/painel/ebooks/${SCENARIO.ebooks.publicado.slug}`);
            await shot(admin, '10-ebook-view-desktop.png');
            const text = await admin.locator('body').innerText();
            const breadcrumbs = await admin.locator('.fi-breadcrumbs').innerText();

            assert(breadcrumbs.includes('Ebooks') && !breadcrumbs.includes('Painel'), `breadcrumbs: ${breadcrumbs}`);
            assert(text.includes('Dados') && text.includes('Estado') && text.includes('Preço'), 'cartão Dados incompleto');
            assert(text.includes('Publicado. Próximo passo'), 'mensagem de publicado ausente');
            assert(text.includes('Editar') && text.includes('Despublicar'), 'acções editoriais ausentes');

            return 'detalhe em cartão';
        });

        await check('modal de publicação usa copy, ícone e cores do artboard', async () => {
            await open(admin, `/painel/ebooks/${SCENARIO.ebooks.pronto.slug}`);
            await admin.getByRole('button', { name: 'Publicar', exact: true }).click();
            const publishModal = admin
                .locator('.fi-modal-window')
                .filter({ hasText: 'Publicar este Ebook?' });
            await publishModal.waitFor({ state: 'visible', timeout: 5000 });
            await admin.waitForTimeout(250);
            await shot(admin, '11-ebook-publish-modal.png');
            const modalText = await publishModal.innerText();
            assert(modalText.includes('Publicar este Ebook?'), 'título do modal ausente');
            assert(modalText.includes('Passa a aparecer no catálogo.'), 'descrição do modal ausente');
            await assertModalChrome(publishModal, {
                submitLabel: 'Publicar',
                cancelLabel: 'Cancelar',
                submitBg: FRAMBOESA,
            });
            await admin.keyboard.press('Escape');
            await admin.waitForTimeout(250);

            return '488px, framboesa + rubor, ícone no CTA';
        });

        await check('modal de despublicação usa ameixa e rubor como no artboard', async () => {
            await open(admin, `/painel/ebooks/${SCENARIO.ebooks.publicado.slug}`);
            await admin.getByRole('button', { name: 'Despublicar', exact: true }).click();
            const unpublishModal = admin
                .locator('.fi-modal-window')
                .filter({ hasText: 'Despublicar este Ebook?' });
            await unpublishModal.waitFor({ state: 'visible', timeout: 5000 });
            await admin.waitForTimeout(250);
            await shot(admin, '11b-ebook-unpublish-modal.png');
            const modalText = await unpublishModal.innerText();
            assert(modalText.includes('Despublicar este Ebook?'), 'título do modal ausente');
            assert(modalText.includes('Deixa de aparecer no catálogo.'), 'descrição do modal ausente');
            await assertModalChrome(unpublishModal, {
                submitLabel: 'Despublicar',
                cancelLabel: 'Cancelar',
                submitBg: AMEIXA,
            });
            await admin.keyboard.press('Escape');
            await admin.waitForTimeout(250);

            return 'ameixa + rubor';
        });

        /* Compras ---------------------------------------------------------------- */
        await check('lista de Compras abre em Em validação, sem acções de linha e com código em link', async () => {
            await open(admin, '/painel/purchases');
            await shot(admin, '12-purchases-list-desktop.png');
            const data = await assertNoHorizontalScroll(admin, 'purchases-desktop');
            const text = await admin.locator('body').innerText();
            const list = await admin.evaluate(() => {
                const tabs = [...document.querySelectorAll('.laudi-table-tab')].map((element) => ({
                    label: element.innerText.trim(),
                    selected: element.getAttribute('aria-selected'),
                    background: getComputedStyle(element).backgroundColor,
                }));
                const cells = [...document.querySelectorAll('.fi-ta-table tbody tr:first-child td')].map((td) => {
                    const link = td.querySelector('a.fi-ta-col');
                    return {
                        text: td.innerText.trim(),
                        color: link ? getComputedStyle(link).color : null,
                        decoration: link ? getComputedStyle(link).textDecorationLine : null,
                        weight: link ? getComputedStyle(link).fontWeight : null,
                    };
                });

                return {
                    tabs,
                    cells,
                    headers: [...document.querySelectorAll('.fi-ta-table thead th')].map((th) => th.innerText.trim()),
                    actions: document.querySelectorAll('.fi-ta-table tbody .fi-ta-actions .fi-btn, .fi-ta-table tbody .fi-ta-actions .fi-icon-btn').length,
                };
            });

            assert(
                list.tabs.map((tab) => tab.label).join('|') ===
                    'Em validação|Aguarda comprovativo|Aprovadas|Rejeitadas|Todas',
                `abas: ${list.tabs.map((tab) => tab.label).join(', ')}`,
            );
            assert(list.tabs[0].selected === 'true' && list.tabs[0].background === RUBOR, 'aba inicial incorreta');
            assert(
                list.headers.join('|') === 'Código|Leitora|Ebook|Preço final|Estado|Criada em',
                `colunas: ${list.headers.join(', ')}`,
            );
            assert(list.actions === 0, `acções de linha inesperadas: ${list.actions}`);
            assert(list.cells[0].text === 'LM-PAINEL001', 'compra em validação ausente');
            assert(list.cells[0].color === FRAMBOESA, `cor do código: ${list.cells[0].color}`);
            assert(list.cells[0].decoration === 'underline', 'código sem sublinhado');
            assert(list.cells[0].weight === '700', 'código sem negrito');
            for (const cell of list.cells.slice(1)) {
                assert(cell.color === TEXT, `${cell.text}: cor ${cell.color}`);
                assert(cell.decoration === 'none', `${cell.text}: sublinhado inesperado`);
            }
            assert(text.includes('A mostrar 1 resultado'), 'resumo da paginação ausente');

            return `tabela ${data.table.scrollWidth}/${data.table.clientWidth}`;
        });

        await check('detalhe de Compra segue o artboard com Compra, Percurso e Comprovativo', async () => {
            await open(admin, `/painel/purchases/${SCENARIO.compra_detalhe.id}`);
            await shot(admin, '13-purchase-detail-desktop.png');
            const text = await admin.locator('body').innerText();
            const breadcrumbs = await admin.locator('.fi-breadcrumbs').innerText();
            const actions = await admin.evaluate(() =>
                [...document.querySelectorAll('.fi-header-actions-ctn .fi-btn')].map((button) => ({
                    label: button.innerText.trim(),
                    background: getComputedStyle(button).backgroundColor,
                    color: getComputedStyle(button).color,
                    height: button.getBoundingClientRect().height,
                })),
            );

            assert(breadcrumbs.includes('Compras') && !breadcrumbs.includes('Painel'), `breadcrumbs: ${breadcrumbs}`);
            assert(text.includes('LM-PAINEL001'), 'título ausente');
            assert(text.includes('Compra') && text.includes('Percurso') && text.includes('Comprovativo'), 'secções ausentes');
            assert(text.includes('Abrir comprovativo'), 'link de comprovativo ausente');
            assert(text.includes('Em validação'), 'estado ausente');
            assert(!text.includes('comprovativo-qa.pdf'), 'caminho privado exposto');
            assert(actions.length === 2, `acções: ${actions.length}`);
            assertButtonColors(actions[0], FRAMBOESA, WHITE, 'Aprovar');
            assertButtonColors(actions[1], AMEIXA, WHITE, 'Rejeitar');
            assert(actions.every((action) => action.height >= 44), 'botões abaixo de 44px');

            return 'secções, percurso e comprovativo';
        });

        await check('modal de aprovação de compra usa framboesa e rubor', async () => {
            await open(admin, `/painel/purchases/${SCENARIO.compra_detalhe.id}`);
            await admin.getByRole('button', { name: 'Aprovar', exact: true }).click();
            const approveModal = admin
                .locator('.fi-modal-window')
                .filter({ hasText: 'Aprovar esta compra?' });
            await approveModal.waitFor({ state: 'visible', timeout: 5000 });
            await admin.waitForTimeout(250);
            await shot(admin, '13b-purchase-approve-modal.png');
            const modalText = await approveModal.innerText();
            assert(modalText.includes('Aprovar esta compra?'), 'título do modal ausente');
            assert(modalText.includes('A leitora passa a ter acesso vitalício ao livro.'), 'descrição do modal ausente');
            await assertModalChrome(approveModal, {
                submitLabel: 'Aprovar',
                cancelLabel: 'Cancelar',
                submitBg: FRAMBOESA,
            });
            await admin.keyboard.press('Escape');
            await admin.waitForTimeout(250);

            return 'framboesa + rubor';
        });

        await check('modal de rejeição mostra motivo e usa ameixa e rubor', async () => {
            await open(admin, `/painel/purchases/${SCENARIO.compra_detalhe.id}`);
            await admin.getByRole('button', { name: 'Rejeitar', exact: true }).click();
            const rejectModal = admin
                .locator('.fi-modal-window')
                .filter({ hasText: 'Rejeitar esta compra?' });
            await rejectModal.waitFor({ state: 'visible', timeout: 5000 });
            await admin.waitForTimeout(250);
            await shot(admin, '13c-purchase-reject-modal.png');
            const modalText = await rejectModal.innerText();
            assert(modalText.includes('Rejeitar esta compra?'), 'título do modal ausente');
            assert(modalText.includes('A leitora vê o motivo.'), 'descrição do modal ausente');
            assert(modalText.includes('Motivo da rejeição'), 'campo de motivo ausente');
            assert((await rejectModal.locator('textarea').count()) === 1, 'textarea ausente');
            await assertModalChrome(rejectModal, {
                submitLabel: 'Rejeitar',
                cancelLabel: 'Cancelar',
                submitBg: AMEIXA,
            });
            await admin.keyboard.press('Escape');
            await admin.waitForTimeout(250);

            return 'motivo + ameixa + rubor';
        });

        /* Avaliações ------------------------------------------------------------- */
        await check('Avaliações admin usa abas, estrelas, botões rubor e breadcrumb Ebooks › Avaliações', async () => {
            await open(admin, '/painel/reviews');
            await shot(admin, '14-reviews-admin-desktop.png');
            const text = await admin.locator('body').innerText();
            const data = await admin.evaluate(() => {
                const button = document.querySelector('.fi-ta-actions .fi-btn');
                return {
                    tabs: [...document.querySelectorAll('.laudi-table-tab')].map((element) => element.innerText.trim()),
                    breadcrumb: document.querySelector('.fi-breadcrumbs')?.innerText.replace(/\n/g, '|') ?? '',
                    stars: document.querySelector('.laudi-stars')?.innerText.replace(/\s+/g, '') ?? '',
                    button:
                        button === null
                            ? null
                            : {
                                  label: button.innerText.trim(),
                                  background: getComputedStyle(button).backgroundColor,
                                  color: getComputedStyle(button).color,
                                  height: button.getBoundingClientRect().height,
                                  radius: getComputedStyle(button).borderRadius,
                              },
                };
            });

            assert(data.tabs.join('|') === 'Todas|Visíveis|Ocultas', `abas: ${data.tabs.join(', ')}`);
            assert(data.breadcrumb.includes('Ebooks') && data.breadcrumb.includes('Avaliações'), `breadcrumb: ${data.breadcrumb}`);
            assert(data.stars.length === 5, `estrelas: ${data.stars}`);
            assert(text.includes('Comentário fictício oculto para QA.'), 'avaliação oculta ausente');
            assert(text.includes('Oculta') && text.includes('Visível'), 'estados ausentes');
            assert(data.button !== null, 'botões de moderação ausentes');
            assert(data.button.background === RUBOR, `botão fundo: ${data.button.background}`);
            assert(data.button.color === TEXT, `botão texto: ${data.button.color}`);
            assert(data.button.height >= 44, `botão ${data.button.height}px`);
            assert(data.button.radius === '999px', `botão raio: ${data.button.radius}`);

            return 'abas, estrelas e botões rubor';
        });

        await check('modal de ocultar avaliação usa ameixa, rubor e copy do artboard', async () => {
            await open(admin, '/painel/reviews');
            await admin.getByRole('button', { name: 'Ocultar', exact: true }).first().click();
            const hideModal = admin
                .locator('.fi-modal-window')
                .filter({ hasText: 'Ocultar esta avaliação?' });
            await hideModal.waitFor({ state: 'visible', timeout: 5000 });
            await admin.waitForTimeout(250);
            await shot(admin, '14b-review-hide-modal.png');
            const modalText = await hideModal.innerText();
            assert(modalText.includes('Ocultar esta avaliação?'), 'título do modal ausente');
            assert(modalText.includes('O motivo fica visível para a autora.'), 'descrição do modal ausente');
            assert(modalText.includes('Motivo'), 'campo de motivo ausente');
            assert((await hideModal.locator('textarea').count()) === 1, 'textarea ausente');
            await assertModalChrome(hideModal, {
                submitLabel: 'Ocultar',
                cancelLabel: 'Cancelar',
                submitBg: AMEIXA,
            });
            await admin.keyboard.press('Escape');
            await admin.waitForTimeout(250);

            return 'motivo + ameixa + rubor';
        });

        /* Regras de leitura e cupões ------------------------------------------- */
        await check('Regras de leitura admin segue abas em pílula, cartão de 760px e toggles do artboard', async () => {
            await open(admin, '/painel/reading-rules-settings');
            await shot(admin, '15-reading-rules-admin-desktop.png');
            const text = await admin.locator('body').innerText();
            const layout = await admin.evaluate(() => {
                const tabs = document.querySelector('.fi-tabs');
                const card = document.querySelector('.fi-sc-tabs-tab.fi-active');
                const form = document.querySelector('.fi-sc-form');
                const helper = document.querySelector('.fi-fo-field:has(.fi-fo-toggle) .fi-fo-field-content-col');
                const label = document.querySelector('.fi-fo-field:has(.fi-fo-toggle) .fi-fo-field-label-content');
                return {
                    tabsWidth: tabs?.getBoundingClientRect().width ?? 0,
                    cardWidth: card?.getBoundingClientRect().width ?? 0,
                    formWidth: form?.getBoundingClientRect().width ?? 0,
                    helperX: helper?.getBoundingClientRect().x ?? 0,
                    labelX: label?.getBoundingClientRect().x ?? 0,
                };
            });

            assert(text.includes('Contagem diária') && text.includes('Medalhas de sequência') && text.includes('Medalhas de volume'), 'abas ausentes');
            assert(text.includes('Páginas por dia') && text.includes('Segundos por página'), 'campos ausentes');
            assert(text.includes('Uma pausa por semana não quebra a sequência.'), 'ajuda do toggle ausente');
            assert(await admin.getByRole('button', { name: 'Guardar regras' }).isVisible(), 'guardar ausente');
            assert(layout.tabsWidth > 450 && layout.tabsWidth < 560, `abas ${layout.tabsWidth}px`);
            assert(layout.cardWidth >= 740 && layout.cardWidth <= 790, `cartão ${layout.cardWidth}px`);
            assert(layout.formWidth >= 740 && layout.formWidth <= 790, `formulário ${layout.formWidth}px`);
            assert(Math.abs(layout.helperX - layout.labelX) <= 6, `ajuda ${layout.helperX} vs label ${layout.labelX}`);

            return `abas ${Math.round(layout.tabsWidth)}px, cartão ${Math.round(layout.cardWidth)}px`;
        });

        await check('guardar regras mostra toast de sucesso', async () => {
            await admin.getByRole('button', { name: 'Guardar regras' }).click();
            await admin.waitForSelector('.fi-no-notification', { timeout: 10000 });
            await admin.waitForTimeout(300);
            await shot(admin, '16-toast-regras.png', false);
            const toast = await admin.locator('.fi-no-notification').first().innerText();
            assert(toast.includes('Regras guardadas.'), `toast inesperado: ${toast}`);

            return 'toast visível';
        });

        await check('Regras de cupões admin usa aviso pêssego, grelha de 3 colunas e 6 cartões', async () => {
            await open(admin, '/painel/coupon-rules-settings');
            await shot(admin, '17-coupon-rules-admin-desktop.png');
            const text = await admin.locator('body').innerText();
            const data = await admin.evaluate(() => {
                const warning = document.querySelector('.laudi-warning-bar');
                const grid = [...document.querySelectorAll('.fi-grid')].find(
                    (candidate) => candidate.children.length === 6,
                );
                return {
                    warningText: warning?.innerText.trim() ?? '',
                    warningBackground: warning ? getComputedStyle(warning).backgroundColor : null,
                    warningRadius: warning ? getComputedStyle(warning).borderRadius : null,
                    columns: grid ? getComputedStyle(grid).gridTemplateColumns.split(' ').length : 0,
                    sections: document.querySelectorAll('.fi-section').length,
                };
            });

            assert(
                data.warningText ===
                    'Alterações só afectam novas emissões. Cupões já emitidos conservam percentagem e validade.',
                `aviso: ${data.warningText}`,
            );
            assert(data.warningBackground === PESSEGO, `aviso fundo: ${data.warningBackground}`);
            assert(data.warningRadius === '12px', `aviso raio: ${data.warningRadius}`);
            assert(data.sections === 6, `cartões: ${data.sections}`);
            assert(data.columns === 3, `colunas: ${data.columns}`);
            assert(text.includes('Cinco dias') && text.includes('Cem dias'), 'secções de medalhas ausentes');
            assert(!text.includes('Ainda não existem regras activas'), 'estado vazio antigo ainda presente');
            assert(await admin.getByRole('button', { name: 'Guardar regras' }).isVisible(), 'guardar ausente');

            return '6 cartões em 3 colunas';
        });

        await check('Conteúdo do site admin usa abas em cartão de 760px e campos do artboard', async () => {
            await open(admin, '/painel/site-content-settings');
            await shot(admin, '18-site-content-admin-desktop.png');
            const text = await admin.locator('body').innerText();
            const data = await admin.evaluate(() => ({
                formWidth: document.querySelector('.fi-sc-form')?.getBoundingClientRect().width ?? 0,
                tabsWidth: document.querySelector('.fi-tabs')?.getBoundingClientRect().width ?? 0,
            }));

            assert(text.includes('Marca e SEO') && text.includes('CTA final e footer'), 'abas ausentes');
            assert(text.includes('Nome do site') && text.includes('Logótipo'), 'campos ausentes');
            assert(!text.includes('Descrição SEO do catálogo'), 'campo fora do artboard ainda visível');
            assert(text.includes('Guardar conteúdo'), 'botão guardar ausente');
            assert(data.formWidth >= 740 && data.formWidth <= 790, `formulário ${data.formWidth}px`);
            assert(data.tabsWidth >= 740 && data.tabsWidth <= 790, `abas ${data.tabsWidth}px`);

            return `abas/cartão ${Math.round(data.formWidth)}px`;
        });

        await check('Utilizadores admin lista contas, filtra por abas e usa acções circulares', async () => {
            await open(admin, '/painel/users');
            await shot(admin, '32-users-admin-desktop.png');
            const data = await assertNoHorizontalScroll(admin, 'users-desktop');
            const text = await admin.locator('body').innerText();
            const list = await admin.evaluate(() => {
                const tabs = [...document.querySelectorAll('.laudi-table-tab')].map((el) => ({
                    label: el.innerText.trim(),
                    selected: el.getAttribute('aria-selected'),
                    background: getComputedStyle(el).backgroundColor,
                }));
                const action = document.querySelector('.fi-ta-actions .fi-icon-btn');
                const headers = [...document.querySelectorAll('.fi-ta-table thead th')].map((th) => th.innerText.trim());

                return {
                    tabs,
                    headers,
                    rows: [...document.querySelectorAll('.fi-ta-table tbody tr')].map((tr) => tr.innerText.replace(/\s+/g, ' ').trim()),
                    action: action
                        ? {
                              width: action.getBoundingClientRect().width,
                              height: action.getBoundingClientRect().height,
                              background: getComputedStyle(action).backgroundColor,
                          }
                        : null,
                };
            });

            assert(text.includes('Criar Utilizador'), 'botão Criar Utilizador ausente');
            assert(list.tabs.map((tab) => tab.label).join('|') === 'Todos|Administração|Developer|Leitoras', `abas: ${list.tabs.map((tab) => tab.label).join(', ')}`);
            assert(list.tabs[0].selected === 'true' && list.tabs[0].background === RUBOR, 'aba Todos inactiva');
            assert(list.headers.join('|') === 'Nome|Email|Papel|Criada em|Acções', `colunas: ${list.headers.join(', ')}`);
            for (const name of ['Laura Painel', 'Dev Painel', 'Leitora Painel', 'Marta Painel']) {
                assert(list.rows.some((row) => row.includes(name)), `${name} ausente`);
            }
            assert(list.rows.some((row) => row.includes('Administrador')), 'papel Administrador ausente');
            assert(list.rows.some((row) => row.includes('Developer')), 'papel Developer ausente');
            assert(list.action !== null && list.action.width === 44 && list.action.height === 44, `acção ${list.action?.width}x${list.action?.height}`);
            assert(list.action.background === RUBOR, `acção fundo ${list.action.background}`);

            await admin.locator('.laudi-table-tab', { hasText: 'Developer' }).click();
            await admin.waitForTimeout(500);
            const filtered = await admin.locator('body').innerText();
            assert(filtered.includes('Dev Painel'), 'developer ausente na aba Developer');
            assert(!filtered.includes('Leitora Painel'), 'leitora visível na aba Developer');
            await admin.locator('.laudi-table-tab', { hasText: 'Todos' }).click();
            await admin.waitForTimeout(350);

            return `tabela ${data.table.scrollWidth}/${data.table.clientWidth}, 4 contas`;
        });

        await check('criar Utilizador mostra dados da conta e palavra-passe', async () => {
            await open(admin, '/painel/users/create');
            await shot(admin, '33-users-create-desktop.png');
            const data = await assertNoHorizontalScroll(admin, 'users-create-desktop');
            const text = await admin.locator('body').innerText();

            assert(text.includes('Criar Utilizador'), 'título ausente');
            assert(text.includes('Utilizadores') && text.includes('Criar Utilizador'), 'breadcrumbs ausentes');
            assert(text.includes('Dados da conta') && text.includes('Palavra-passe'), 'secções ausentes');
            assert(text.includes('Nome') && text.includes('Email') && text.includes('Papel'), 'campos da conta ausentes');
            assert(text.includes('Confirmar palavra-passe'), 'confirmação ausente');
            assert(await admin.getByRole('button', { name: 'Criar', exact: true }).isVisible(), 'CTA Criar ausente');

            return `scroll ${data.pageScrollWidth}/${data.viewport}`;
        });

        /* Mobile: dashboard, menu, tabelas e formulários ------------------------ */
        const mobileContext = await browser.newContext(MOBILE);
        const mobile = await login(mobileContext, SCENARIO.contas.admin);

        await check('dashboard mobile empilha KPIs em 2 colunas e widgets sem scroll horizontal', async () => {
            await open(mobile, '/painel');
            await shot(mobile, '20-dashboard-admin-mobile.png');
            const data = await assertNoHorizontalScroll(mobile, 'dashboard-admin-mobile');
            const columns = await mobile
                .locator('.laudi-kpi-grid')
                .evaluate((el) => getComputedStyle(el).gridTemplateColumns.split(' ').length);
            const headingSize = await mobile
                .locator('.fi-header-heading')
                .evaluate((el) => getComputedStyle(el).fontSize);
            assert(columns === 2, `KPIs mobile em ${columns} coluna(s)`);
            assert(headingSize === '26px', `título mobile ${headingSize}`);

            return `scroll ${data.pageScrollWidth}/${data.viewport}, KPIs 2 colunas`;
        });

        await check('menu mobile abre com conta e saída no fundo', async () => {
            await mobile.click('.fi-topbar-open-sidebar-btn');
            await mobile.waitForTimeout(450);
            await shot(mobile, '21-dashboard-admin-mobile-menu.png');
            const sidebar = mobile.locator('#fi-main-sidebar');
            assert(await sidebar.isVisible(), 'sidebar não visível');
            const sidebarText = await sidebar.innerText();
            assert(sidebarText.includes('Laura Painel'), 'nome ausente no menu');
            assert(sidebarText.includes('Terminar sessão'), 'terminar sessão ausente no menu');
            await mobile.keyboard.press('Escape');
            await mobile.waitForTimeout(250);

            return 'sidebar aberta com conta';
        });

        await check('tabela de Ebooks transforma linhas em cartões no mobile', async () => {
            await open(mobile, '/painel/ebooks');
            await shot(mobile, '22-ebooks-list-mobile.png');
            const data = await assertNoHorizontalScroll(mobile, 'ebooks-mobile');
            const display = await mobile.locator('.fi-ta-table').evaluate((el) => getComputedStyle(el).display);
            const text = await mobile.locator('body').innerText();
            assert(display === 'block', `display inesperado: ${display}`);
            assert(text.includes('Título') && text.includes('Estado'), 'etiquetas dos cartões ausentes');

            return `display ${display}; scroll ${data.pageScrollWidth}/${data.viewport}`;
        });

        await check('editar Ebook mobile empilha colunas sem scroll horizontal', async () => {
            await open(mobile, `/painel/ebooks/${SCENARIO.ebooks.pronto.slug}/edit`);
            await waitForFileUploads(mobile);
            await shot(mobile, '28-ebook-edit-mobile.png');
            const data = await assertNoHorizontalScroll(mobile, 'ebook-edit-mobile');
            const stacked = await mobile.evaluate(() => {
                const sections = [...document.querySelectorAll('.fi-section')].map((section) => ({
                    title: section.querySelector('.fi-section-header-heading')?.innerText.trim() ?? '',
                    rect: section.getBoundingClientRect().toJSON(),
                }));
                const informacao = sections.find((section) => section.title === 'Informação');
                const ficheiros = sections.find((section) => section.title === 'Ficheiros');
                return (
                    informacao !== undefined &&
                    ficheiros !== undefined &&
                    ficheiros.rect.top >= informacao.rect.bottom - 4
                );
            });
            assert(stacked, 'colunas não empilharam no mobile');

            return `scroll ${data.pageScrollWidth}/${data.viewport}, colunas empilhadas`;
        });

        await check('detalhe, lista, avaliações e regras mobile sem scroll horizontal', async () => {
            const routes = [
                [`/painel/purchases/${SCENARIO.compra_detalhe.id}`, '19-purchase-detail-mobile.png', 'purchase-mobile'],
                ['/painel/purchases', '19b-purchases-list-mobile.png', 'purchases-mobile'],
                ['/painel/reviews', '29-reviews-mobile.png', 'reviews-mobile'],
                ['/painel/reading-rules-settings', '30-reading-rules-mobile.png', 'reading-rules-mobile'],
                ['/painel/site-content-settings', '27-site-content-mobile.png', 'site-content-mobile'],
                ['/painel/profile', '31b-profile-mobile.png', 'profile-mobile'],
                ['/painel/users', '34-users-mobile.png', 'users-mobile'],
            ];

            for (const [route, file, label] of routes) {
                await open(mobile, route);
                await shot(mobile, file);
                await assertNoHorizontalScroll(mobile, label);
            }

            return `${routes.length} ecrãs sem overflow`;
        });

        await mobileContext.close();

        /* Developer --------------------------------------------------------------
         */
        const developerContext = await browser.newContext(DESKTOP);
        const developer = await login(developerContext, SCENARIO.contas.developer);

        await check('dashboard developer mostra KPIs técnicos e atalhos sem compras', async () => {
            await open(developer, '/painel');
            await shot(developer, '23-dashboard-developer-desktop.png');
            const text = await developer.locator('body').innerText();
            const data = await developer.evaluate(() => ({
                kpis: [...document.querySelectorAll('.laudi-kpi')].map((element) =>
                    element.innerText.replace(/\n/g, '|'),
                ),
                shortcuts: document.querySelector('.laudi-shortcuts')?.innerText.replace(/\n/g, '|') ?? '',
            }));

            assert(text.includes('Estado do sistema'), 'título técnico ausente');
            assert(data.kpis.length === 4, `KPIs técnicos: ${data.kpis.length}`);
            assert(data.kpis[0].includes('Fila') && data.kpis[0].includes('Trabalhos à espera'), `fila: ${data.kpis[0]}`);
            assert(data.kpis[1].includes('Falhas na fila') && data.kpis[1].includes('Falhas registadas'), `falhas: ${data.kpis[1]}`);
            assert(data.kpis[2].includes('Armazenamento') && data.kpis[2].includes('Livres no disco'), `disco: ${data.kpis[2]}`);
            assert(data.kpis[3].includes('Versões') && data.kpis[3].includes('PHP') && data.kpis[3].includes('Laravel'), `versões: ${data.kpis[3]}`);
            assert(data.shortcuts.includes('Ebooks e PDFs') && data.shortcuts.includes('Conteúdo do site') && data.shortcuts.includes('Regras de leitura'), `atalhos: ${data.shortcuts}`);
            assert(!text.includes('Compras por validar'), 'dashboard developer mostra compras');

            return '4 KPIs técnicos';
        });

        await check('Avaliações developer só mostra visíveis e sem acções', async () => {
            await open(developer, '/painel/reviews');
            await shot(developer, '24-reviews-developer-desktop.png');
            const text = await developer.locator('body').innerText();
            const tabs = await developer.locator('.laudi-table-tab').allInnerTexts();

            assert(tabs.length === 1 && tabs[0].trim() === 'Todas', `abas developer: ${tabs.join(', ')}`);
            assert(text.includes('Gostei muito da leitura e das notas.'), 'avaliação visível ausente');
            assert(!text.includes('Comentário fictício oculto para QA.'), 'avaliação oculta visível para developer');
            assert(
                (await developer.locator('.fi-ta-actions .fi-btn, .fi-ta-actions .fi-icon-btn').count()) === 0,
                'developer recebeu acções de moderação',
            );

            return 'apenas visíveis';
        });

        await check('Regras de leitura developer são só leitura com aviso do artboard', async () => {
            await open(developer, '/painel/reading-rules-settings');
            await shot(developer, '25-reading-rules-developer-desktop.png');
            const text = await developer.locator('body').innerText();
            const disabled = await developer.locator('.fi-sc-form input.fi-input').first().isDisabled();
            const saveVisible = await developer.getByRole('button', { name: 'Guardar regras' }).count();
            assert(text.includes('Só leitura. A conta de developer não altera estas definições.'), 'aviso de só leitura ausente');
            assert(disabled, 'campo páginas editável');
            assert(saveVisible === 0, 'botão guardar visível para developer');

            return 'campos desactivados, sem guardar';
        });

        await check('Regras de cupões developer são só leitura com aviso do artboard', async () => {
            await open(developer, '/painel/coupon-rules-settings');
            await shot(developer, '26-coupon-rules-developer-desktop.png');
            const text = await developer.locator('body').innerText();
            const disabled = await developer.locator('.fi-sc-form input.fi-input').first().isDisabled();
            const saveVisible = await developer.getByRole('button', { name: 'Guardar regras' }).count();
            assert(text.includes('Só leitura. A conta de developer não altera estas definições.'), 'aviso de só leitura ausente');
            assert(disabled, 'campo percentagem editável');
            assert(saveVisible === 0, 'botão guardar visível para developer');

            return 'campos desactivados, sem guardar';
        });

        await check('Utilizadores é exclusivo da administração', async () => {
            const response = await developer.goto(`${BASE}/painel/users`, { waitUntil: 'load' });
            assert(response !== null && response.status() === 403, `status inesperado: ${response?.status()}`);
            await open(developer, '/painel');
            const sidebarText = await developer.locator('.fi-sidebar').innerText();
            assert(!sidebarText.includes('Utilizadores'), 'developer vê Utilizadores na sidebar');

            return '403 e sem atalho na sidebar';
        });

        await check('Conteúdo do site developer mostra aviso de só leitura e não revela campo extra', async () => {
            await open(developer, '/painel/site-content-settings');
            await shot(developer, '18b-site-content-developer-desktop.png');
            const text = await developer.locator('body').innerText();
            const data = await developer.evaluate(() => {
                const banner = document.querySelector('.laudi-readonly-banner');
                const form = document.querySelector('.fi-sc-form');
                const input = document.querySelector('.fi-sc-form input.fi-input');
                return {
                    bannerText: banner?.innerText.trim() ?? '',
                    bannerBackground: banner ? getComputedStyle(banner).backgroundColor : null,
                    bannerColor: banner ? getComputedStyle(banner).color : null,
                    bannerRadius: banner ? getComputedStyle(banner).borderRadius : null,
                    bannerWidth: banner?.getBoundingClientRect().width ?? 0,
                    bannerIcons: banner?.querySelectorAll('svg').length ?? 0,
                    formWidth: form?.getBoundingClientRect().width ?? 0,
                    inputDisabled: input?.disabled ?? false,
                };
            });

            assert(
                data.bannerText === 'Só leitura. A conta de developer não altera estas definições.',
                `aviso: ${data.bannerText}`,
            );
            assert(data.bannerBackground === AMEIXA, `aviso fundo: ${data.bannerBackground}`);
            assert(data.bannerColor === WHITE, `aviso texto: ${data.bannerColor}`);
            assert(data.bannerRadius === '14px', `aviso raio: ${data.bannerRadius}`);
            assert(data.bannerWidth > data.formWidth, `aviso ${data.bannerWidth} <= formulário ${data.formWidth}`);
            assert(data.bannerIcons === 1, 'ícone do aviso ausente');
            assert(data.inputDisabled, 'campo editável para developer');
            assert(!text.includes('Guardar conteúdo'), 'guardar visível para developer');
            assert(!text.includes('Descrição SEO do catálogo'), 'campo extra visível');

            return 'aviso ameixa a largura total, campos bloqueados';
        });

        await developerContext.close();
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
