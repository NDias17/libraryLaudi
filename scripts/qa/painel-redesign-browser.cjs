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
    await page.waitForSelector('.fi-layout, .fi-simple-layout', { timeout: 20000 });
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
    await page.waitForSelector('.fi-layout, .fi-simple-layout', { timeout: 20000 });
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
        const simpleMain = document.querySelector('.fi-simple-main');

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
            simpleMainRadius:
                simpleMain === null ? null : getComputedStyle(simpleMain).borderTopLeftRadius,
        };
    });

    measurements[label] = data;

    return data;
}

(async () => {
    fs.mkdirSync(OUT, { recursive: true });

    const browser = await chromium.launch({ headless: true });

    try {
        /* Login ------------------------------------------------------------------ */
        const guestContext = await browser.newContext(DESKTOP);
        const guest = await guestContext.newPage();

        await check('login usa identidade da marca e cartão arredondado', async () => {
            await open(guest, '/painel/login');
            const data = await measure(guest, 'login-desktop');
            await shot(guest, '01-login-desktop.png');

            assert((await guest.locator('body').innerText()).includes('Laudi Maison'), 'marca ausente');
            assert((await guest.locator('body').innerText()).includes('Iniciar sessão'), 'título ausente');
            assert(parseFloat(data.simpleMainRadius) >= 20, `raio do cartão: ${data.simpleMainRadius}`);

            return `cartão ${data.simpleMainRadius}`;
        });

        await check('login em modo escuro mantém legibilidade da marca', async () => {
            await setTheme(guest, 'dark');
            const isDark = await guest.evaluate(() => document.documentElement.classList.contains('dark'));
            assert(isDark, 'html.dark não aplicado');
            await shot(guest, '02-login-dark.png');

            return 'html.dark ativo';
        });

        await guestContext.close();

        const guestMobileContext = await browser.newContext(MOBILE);
        const guestMobile = await guestMobileContext.newPage();

        await check('login mobile sem scroll horizontal', async () => {
            await open(guestMobile, '/painel/login');
            const data = await measure(guestMobile, 'login-mobile');
            await shot(guestMobile, '03-login-mobile.png');
            assert(data.pageScrollWidth <= data.viewport, `${data.pageScrollWidth} > ${data.viewport}`);

            return `scroll ${data.pageScrollWidth}/${data.viewport}`;
        });

        await guestMobileContext.close();

        /* Dashboard admin -------------------------------------------------------- */
        const adminContext = await browser.newContext(DESKTOP);
        const admin = await login(adminContext, SCENARIO.contas.admin);

        await check('dashboard admin usa sidebar rubor e nome no fundo', async () => {
            await open(admin, '/painel');
            const data = await measure(admin, 'dashboard-admin-desktop');
            await shot(admin, '04-dashboard-admin-desktop.png');
            const text = await admin.locator('body').innerText();

            assert(text.includes('Olá, Laura'), 'saudação ausente');
            assert(text.includes('Compras por validar'), 'widget de compras ausente');
            assert(text.includes('Ebooks a processar ou com falha'), 'widget de ebooks ausente');
            assert(await admin.locator('.fi-sidebar-footer').innerText().then((t) => t.includes('Laura Painel')), 'nome ausente no rodapé');
            assert(data.activeSidebarBg === 'rgb(255, 228, 236)', `item ativo: ${data.activeSidebarBg}`);

            return `ativo ${data.activeSidebarBg}`;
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
            await admin.setViewportSize({ width: 1024, height: 900 });
            await open(admin, '/painel');
            const data = await measure(admin, 'dashboard-admin-tablet');
            await shot(admin, '06-dashboard-admin-tablet.png');
            assert(data.pageScrollWidth <= data.viewport, `${data.pageScrollWidth} > ${data.viewport}`);
            await admin.setViewportSize({ width: 1440, height: 1000 });

            return `scroll ${data.pageScrollWidth}/${data.viewport}`;
        });

        await check('dashboard admin mantém layout sem scroll horizontal', async () => {
            await open(admin, '/painel');
            const data = await measure(admin, 'dashboard-admin-desktop-2');
            assert(data.pageScrollWidth <= data.viewport, `${data.pageScrollWidth} > ${data.viewport}`);

            return `scroll ${data.pageScrollWidth}/${data.viewport}`;
        });

        /* Ebooks ----------------------------------------------------------------- */
        await check('lista de Ebooks cabe no ecrã e usa acções em ícone', async () => {
            await open(admin, '/painel/ebooks');
            const data = await measure(admin, 'ebooks-desktop');
            await shot(admin, '07-ebooks-list-desktop.png');
            const text = await admin.locator('body').innerText();

            assert(text.includes('Manual de QA — Publicado'), 'ebook publicado ausente');
            assert(data.pageScrollWidth <= data.viewport, `${data.pageScrollWidth} > ${data.viewport}`);
            assert(data.table.scrollWidth <= data.table.clientWidth + 2, `tabela ${data.table.scrollWidth}/${data.table.clientWidth}`);
            assert(await admin.locator('.fi-ta-actions .fi-icon-btn').count() > 0, 'sem acções em ícone');

            return `tabela ${data.table.scrollWidth}/${data.table.clientWidth}`;
        });

        await check('lista de Ebooks em tablet usa cartões sem scroll horizontal', async () => {
            await admin.setViewportSize({ width: 1024, height: 900 });
            await open(admin, '/painel/ebooks');
            const data = await measure(admin, 'ebooks-tablet');
            const display = await admin.locator('.fi-ta-table').evaluate((el) => getComputedStyle(el).display);
            await shot(admin, '08-ebooks-list-tablet.png');
            assert(display === 'block', `display inesperado em tablet: ${display}`);
            assert(data.pageScrollWidth <= data.viewport, `${data.pageScrollWidth} > ${data.viewport}`);
            assert(
                data.table.scrollWidth <= data.table.clientWidth + 2,
                `tabela ${data.table.scrollWidth}/${data.table.clientWidth}`,
            );
            await admin.setViewportSize({ width: 1440, height: 1000 });

            return `display ${display}; scroll ${data.pageScrollWidth}/${data.viewport}`;
        });

        await check('editar Ebook mostra fluxo editorial, ficheiros e estado do processamento', async () => {
            await open(admin, `/painel/ebooks/${SCENARIO.ebooks.pronto.slug}/edit`);
            await waitForFileUploads(admin);
            await shot(admin, '09-ebook-edit-desktop.png');
            const text = await admin.locator('body').innerText();
            const uploads = await admin.evaluate(() => {
                const roots = [
                    ...document.querySelectorAll('.fi-fo-file-upload .filepond--root'),
                ];

                return {
                    roots: roots.length,
                    inputs: document.querySelectorAll(
                        '.fi-fo-file-upload input[type="file"]',
                    ).length,
                    items: document.querySelectorAll(
                        '.fi-fo-file-upload .filepond--item',
                    ).length,
                    loading: roots.some((root) =>
                        /loading|a carregar/i.test(root.innerText),
                    ),
                };
            });

            assert(text.includes('Identidade editorial'), 'secção de identidade ausente');
            assert(text.includes('PDF processado com 2 páginas.'), 'estado do processamento ausente');
            assert(text.includes('Pronto para publicar.'), 'próximo passo ausente');
            assert(text.includes('Publicar'), 'acção Publicar ausente');
            assert(text.includes('Painel') && text.includes('Editar Ebook'), 'breadcrumbs ausentes');
            assert(uploads.roots === 2, `uploads inesperados: ${uploads.roots}`);
            assert(uploads.inputs === 2, `inputs de ficheiro: ${uploads.inputs}`);
            assert(uploads.items >= 1, 'capa actual não carregou no upload');
            assert(!uploads.loading, 'uploads ainda em carregamento');
            assert(text.includes('PDF original carregado.'), 'PDF original actual ausente');

            const pdfLink = admin.getByRole('link', { name: 'Abrir PDF original' });
            assert(await pdfLink.isVisible(), 'link do PDF original ausente');
            const pdfHref = await pdfLink.getAttribute('href');
            const pdfResponse = await admin.evaluate(async (url) => {
                const response = await fetch(url);

                return {
                    status: response.status,
                    type: response.headers.get('content-type') ?? '',
                };
            }, pdfHref);
            assert(pdfResponse.status === 200, `PDF original devolveu ${pdfResponse.status}`);
            assert(
                pdfResponse.type.includes('application/pdf'),
                `tipo do PDF original: ${pdfResponse.type}`,
            );

            return `uploads ${uploads.roots}, capa ${uploads.items}, PDF original 200`;
        });

        await check('ver Ebook mostra estado publicado e acções editoriais', async () => {
            await open(admin, `/painel/ebooks/${SCENARIO.ebooks.publicado.slug}`);
            await shot(admin, '10-ebook-view-desktop.png');
            const text = await admin.locator('body').innerText();

            assert(text.includes('Publicado. Próximo passo'), 'mensagem de publicado ausente');
            assert(text.includes('Despublicar'), 'acção Despublicar ausente');
            assert(text.includes('Manual de QA — Publicado'), 'título ausente');

            return 'infolist em secções';
        });

        await check('modal de confirmação de publicação usa framboesa e rubor', async () => {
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
            assert(!modalText.includes('Confirmar'), 'CTA genérico Confirmar presente');

            const publishSubmit = publishModal.getByRole('button', {
                name: 'Publicar',
                exact: true,
            });
            const publishCancel = publishModal.getByRole('button', {
                name: 'Cancelar',
                exact: true,
            });
            assert(await publishSubmit.isVisible(), 'CTA Publicar ausente');
            assert(await publishCancel.isVisible(), 'CTA Cancelar ausente');
            assertButtonColors(
                await buttonColors(publishSubmit),
                'rgb(194, 24, 91)',
                'rgb(255, 255, 255)',
                'Publicar',
            );
            assertButtonColors(
                await buttonColors(publishCancel),
                'rgb(255, 228, 236)',
                'rgb(46, 15, 51)',
                'Cancelar',
            );

            await admin.keyboard.press('Escape');
            await admin.waitForTimeout(250);

            return 'framboesa + rubor e cópia do artboard';
        });

        await check('modal de despublicação usa ameixa e rubor', async () => {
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
            assert(!modalText.includes('Confirmar'), 'CTA genérico Confirmar presente');

            const unpublishSubmit = unpublishModal.getByRole('button', {
                name: 'Despublicar',
                exact: true,
            });
            const unpublishCancel = unpublishModal.getByRole('button', {
                name: 'Cancelar',
                exact: true,
            });
            assert(await unpublishSubmit.isVisible(), 'CTA Despublicar ausente');
            assertButtonColors(
                await buttonColors(unpublishSubmit),
                'rgb(46, 15, 51)',
                'rgb(255, 255, 255)',
                'Despublicar',
            );
            assertButtonColors(
                await buttonColors(unpublishCancel),
                'rgb(255, 228, 236)',
                'rgb(46, 15, 51)',
                'Cancelar',
            );

            await admin.keyboard.press('Escape');
            await admin.waitForTimeout(250);

            return 'ameixa + rubor';
        });

        /* Compras ---------------------------------------------------------------- */
        await check('lista de Compras cabe no ecrã e mostra acções de revisão', async () => {
            await open(admin, '/painel/purchases');
            const data = await measure(admin, 'purchases-desktop');
            await shot(admin, '12-purchases-list-desktop.png');
            const text = await admin.locator('body').innerText();

            assert(text.includes('LM-PAINEL001'), 'compra pendente ausente');
            assert(data.table.scrollWidth <= data.table.clientWidth + 2, `tabela ${data.table.scrollWidth}/${data.table.clientWidth}`);
            assert(await admin.locator('.fi-ta-actions .fi-icon-btn').count() >= 3, 'acções de revisão ausentes');

            return `tabela ${data.table.scrollWidth}/${data.table.clientWidth}`;
        });

        await check('detalhe de compra usa secções, breadcrumbs e comprovativo', async () => {
            await open(admin, `/painel/purchases/${SCENARIO.compra_detalhe.id}`);
            await shot(admin, '13-purchase-detail-desktop.png');
            const text = await admin.locator('body').innerText();

            assert(text.includes('Painel') && text.includes('LM-PAINEL001'), 'breadcrumbs ausentes');
            assert(text.includes('Abrir comprovativo'), 'link de comprovativo ausente');
            assert(text.includes('Em validação'), 'estado ausente');
            assert(!text.includes('comprovativo-qa.pdf'), 'caminho privado exposto');

            return 'secções e comprovativo visíveis';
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
            assert(
                modalText.includes('A leitora passa a ter acesso vitalício ao livro.'),
                'descrição do modal ausente',
            );
            assert(!modalText.includes('Confirmar'), 'CTA genérico Confirmar presente');

            const approveSubmit = approveModal.getByRole('button', {
                name: 'Aprovar',
                exact: true,
            });
            const approveCancel = approveModal.getByRole('button', {
                name: 'Cancelar',
                exact: true,
            });
            assertButtonColors(
                await buttonColors(approveSubmit),
                'rgb(194, 24, 91)',
                'rgb(255, 255, 255)',
                'Aprovar',
            );
            assertButtonColors(
                await buttonColors(approveCancel),
                'rgb(255, 228, 236)',
                'rgb(46, 15, 51)',
                'Cancelar',
            );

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
            assert(!modalText.includes('Confirmar'), 'CTA genérico Confirmar presente');
            assert((await rejectModal.locator('textarea').count()) === 1, 'textarea ausente');

            const rejectSubmit = rejectModal.getByRole('button', {
                name: 'Rejeitar',
                exact: true,
            });
            const rejectCancel = rejectModal.getByRole('button', {
                name: 'Cancelar',
                exact: true,
            });
            assertButtonColors(
                await buttonColors(rejectSubmit),
                'rgb(46, 15, 51)',
                'rgb(255, 255, 255)',
                'Rejeitar',
            );
            assertButtonColors(
                await buttonColors(rejectCancel),
                'rgb(255, 228, 236)',
                'rgb(46, 15, 51)',
                'Cancelar',
            );

            await admin.keyboard.press('Escape');
            await admin.waitForTimeout(250);

            return 'motivo + ameixa + rubor';
        });

        /* Avaliações ------------------------------------------------------------- */
        await check('Avaliações admin vê ocultas, acções e sem breadcrumbs de lista', async () => {
            await open(admin, '/painel/reviews');
            await shot(admin, '14-reviews-admin-desktop.png');
            const text = await admin.locator('body').innerText();

            assert(text.includes('Comentário fictício oculto para QA.'), 'avaliação oculta ausente');
            assert(text.includes('Oculta') && text.includes('Visível'), 'estados ausentes');
            assert((await admin.locator('.fi-breadcrumbs').count()) === 0, 'breadcrumbs inesperados na lista');
            assert((await admin.locator('.fi-ta-actions .fi-icon-btn').count()) > 0, 'acções de moderação ausentes');

            return 'admin com moderação';
        });

        await check('modal de ocultar avaliação usa ameixa, rubor e copy do artboard', async () => {
            await open(admin, '/painel/reviews');
            const hideButton = admin
                .locator('.fi-ta-actions .fi-icon-btn[aria-label="Ocultar"]')
                .first();
            await hideButton.click();
            const hideModal = admin
                .locator('.fi-modal-window')
                .filter({ hasText: 'Ocultar esta avaliação?' });
            await hideModal.waitFor({ state: 'visible', timeout: 5000 });
            await admin.waitForTimeout(250);
            await shot(admin, '14b-review-hide-modal.png');

            const modalText = await hideModal.innerText();
            assert(modalText.includes('Ocultar esta avaliação?'), 'título do modal ausente');
            assert(
                modalText.includes('O motivo fica visível para a autora.'),
                'descrição do modal ausente',
            );
            assert(modalText.includes('Motivo'), 'campo de motivo ausente');
            assert(!modalText.includes('Confirmar'), 'CTA genérico Confirmar presente');
            assert((await hideModal.locator('textarea').count()) === 1, 'textarea ausente');

            const hideSubmit = hideModal.getByRole('button', {
                name: 'Ocultar',
                exact: true,
            });
            const hideCancel = hideModal.getByRole('button', {
                name: 'Cancelar',
                exact: true,
            });
            assertButtonColors(
                await buttonColors(hideSubmit),
                'rgb(46, 15, 51)',
                'rgb(255, 255, 255)',
                'Ocultar',
            );
            assertButtonColors(
                await buttonColors(hideCancel),
                'rgb(255, 228, 236)',
                'rgb(46, 15, 51)',
                'Cancelar',
            );

            await admin.keyboard.press('Escape');
            await admin.waitForTimeout(250);

            return 'motivo + ameixa + rubor';
        });

        /* Regras de leitura e cupões ------------------------------------------- */
        await check('Regras de leitura admin mostram abas, campos e guardar', async () => {
            await open(admin, '/painel/reading-rules-settings');
            await shot(admin, '15-reading-rules-admin-desktop.png');
            const text = await admin.locator('body').innerText();

            assert(text.includes('Contagem diária'), 'abas ausentes');
            assert(text.includes('Páginas por dia'), 'campo páginas ausente');
            assert(await admin.getByRole('button', { name: 'Guardar regras' }).isVisible(), 'guardar ausente');

            return 'abas e guardar visíveis';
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

        await check('Regras de cupões admin mostram aviso e estado vazio', async () => {
            await open(admin, '/painel/coupon-rules-settings');
            await shot(admin, '17-coupon-rules-admin-desktop.png');
            const text = await admin.locator('body').innerText();

            assert(text.includes('Alterações só afectam novas emissões.'), 'aviso ausente');
            assert(text.includes('Ainda não existem regras activas'), 'estado vazio ausente');
            assert(text.includes('Cinco dias') && text.includes('Cem dias'), 'secções de medalhas ausentes');

            return 'aviso e vazio visíveis';
        });

        await check('Conteúdo do site mantém abas e campos do editor', async () => {
            await open(admin, '/painel/site-content-settings');
            await shot(admin, '18-site-content-admin-desktop.png');
            const text = await admin.locator('body').innerText();

            assert(text.includes('Marca e SEO') && text.includes('CTA final e footer'), 'abas ausentes');
            assert(text.includes('Nome do site'), 'campo nome ausente');

            return 'editor em abas';
        });

        await check('detalhe de compra mobile sem scroll horizontal', async () => {
            const mobileContext = await browser.newContext(MOBILE);
            const mobile = await login(mobileContext, SCENARIO.contas.admin);
            await open(mobile, `/painel/purchases/${SCENARIO.compra_detalhe.id}`);
            const data = await measure(mobile, 'purchase-mobile');
            await shot(mobile, '19-purchase-detail-mobile.png');
            assert(data.pageScrollWidth <= data.viewport, `${data.pageScrollWidth} > ${data.viewport}`);
            await mobileContext.close();

            return `scroll ${data.pageScrollWidth}/${data.viewport}`;
        });

        /* Mobile: dashboard, menu e tabelas em cartões -------------------------- */
        const mobileContext = await browser.newContext(MOBILE);
        const mobile = await login(mobileContext, SCENARIO.contas.admin);

        await check('dashboard mobile empilha widgets sem scroll horizontal', async () => {
            await open(mobile, '/painel');
            const data = await measure(mobile, 'dashboard-admin-mobile');
            await shot(mobile, '20-dashboard-admin-mobile.png');
            assert(data.pageScrollWidth <= data.viewport, `${data.pageScrollWidth} > ${data.viewport}`);

            return `scroll ${data.pageScrollWidth}/${data.viewport}`;
        });

        await check('menu mobile abre com nome e saída no fundo', async () => {
            await mobile.click('.fi-topbar-open-sidebar-btn');
            await mobile.waitForTimeout(450);
            await shot(mobile, '21-dashboard-admin-mobile-menu.png');
            const sidebar = mobile.locator('#fi-main-sidebar');
            assert(await sidebar.isVisible(), 'sidebar não visível');
            assert((await sidebar.innerText()).includes('Laura Painel'), 'nome ausente no menu');
            await mobile.keyboard.press('Escape');
            await mobile.waitForTimeout(250);

            return 'sidebar aberta';
        });

        await check('tabela de Ebooks transforma linhas em cartões no mobile', async () => {
            await open(mobile, '/painel/ebooks');
            const data = await measure(mobile, 'ebooks-mobile');
            await shot(mobile, '22-ebooks-list-mobile.png');
            const display = await mobile.locator('.fi-ta-table').evaluate((el) => getComputedStyle(el).display);
            assert(display === 'block', `display inesperado: ${display}`);
            assert(data.pageScrollWidth <= data.viewport, `${data.pageScrollWidth} > ${data.viewport}`);

            return `display ${display}; scroll ${data.pageScrollWidth}/${data.viewport}`;
        });

        await mobileContext.close();
        await adminContext.close();

        /* Developer --------------------------------------------------------------
         */
        const developerContext = await browser.newContext(DESKTOP);
        const developer = await login(developerContext, SCENARIO.contas.developer);

        await check('dashboard developer mostra estado técnico sem compras', async () => {
            await open(developer, '/painel');
            await shot(developer, '23-dashboard-developer-desktop.png');
            const text = await developer.locator('body').innerText();

            assert(text.includes('Estado do sistema'), 'título técnico ausente');
            assert(text.includes('Fila') && text.includes('Armazenamento'), 'métricas ausentes');
            assert(!text.includes('Compras por validar'), 'dashboard developer mostra compras');

            return 'dashboard técnico isolado';
        });

        await check('Avaliações developer só mostra visíveis e sem acções', async () => {
            await open(developer, '/painel/reviews');
            await shot(developer, '24-reviews-developer-desktop.png');
            const text = await developer.locator('body').innerText();

            assert(text.includes('Gostei muito da leitura e das notas.'), 'avaliação visível ausente');
            assert(!text.includes('Comentário fictício oculto para QA.'), 'avaliação oculta visível para developer');
            assert(
                (await developer.locator('.fi-ta-actions .fi-icon-btn').count()) === 0,
                'developer recebeu acções de moderação',
            );

            return 'apenas visíveis';
        });

        await check('Regras de leitura developer são só leitura', async () => {
            await open(developer, '/painel/reading-rules-settings');
            await shot(developer, '25-reading-rules-developer-desktop.png');
            const disabled = await developer
                .locator('input[type="number"]')
                .first()
                .isDisabled();
            const saveVisible = await developer
                .getByRole('button', { name: 'Guardar regras' })
                .count();

            assert(disabled, 'campo páginas editável');
            assert(saveVisible === 0, 'botão guardar visível para developer');

            return 'campos desactivados, sem guardar';
        });

        await check('Regras de cupões developer são só leitura', async () => {
            await open(developer, '/painel/coupon-rules-settings');
            await shot(developer, '26-coupon-rules-developer-desktop.png');
            const disabled = await developer
                .locator('input[type="number"]')
                .first()
                .isDisabled();
            const saveVisible = await developer
                .getByRole('button', { name: 'Guardar regras' })
                .count();

            assert(disabled, 'campo percentagem editável');
            assert(saveVisible === 0, 'botão guardar visível para developer');

            return 'campos desactivados, sem guardar';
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
