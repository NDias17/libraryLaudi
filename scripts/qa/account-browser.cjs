#!/usr/bin/env node

/**
 * Evidência de browser da #191 — autenticação e área de conta.
 *
 * Preparação e execução em `docs/qa/conta-redesign/README.md`. Escreve as
 * capturas e `resultados-browser.json` nessa pasta e termina com código 1 se
 * alguma verificação falhar.
 */

'use strict';

const fs = require('node:fs');
const path = require('node:path');
const axePath = require.resolve('axe-core/axe.min.js');
const { chromium } = require('playwright');

const OUT = path.resolve(__dirname, '../../docs/qa/conta-redesign');
const BASE = (process.env.QA_BASE_URL ?? 'http://127.0.0.1:8191').replace(
    /\/$/,
    '',
);
const PASSWORD = 'qa-password';
const VIEWPORTS = {
    mobile: { width: 390, height: 844 },
    desktop: { width: 1280, height: 900 },
};
const READER_NAV = ['Início', 'Biblioteca', 'Notas', 'Cupões', 'Perfil'];
const READER_PAGES = [
    ['dashboard', 'conta', 'Início'],
    ['minha-biblioteca', 'biblioteca', 'Biblioteca'],
    ['biblioteca/medalhas', 'medalhas', 'Biblioteca'],
    ['notas', 'notas', 'Notas'],
    ['cupoes', 'cupoes', 'Cupões'],
    ['profile', 'perfil', 'Perfil'],
];

const results = [];

function assert(condition, message) {
    if (!condition) {
        throw new Error(message);
    }
}

async function check(name, fn) {
    try {
        await fn();
        results.push({ name, status: 'PASS' });
    } catch (error) {
        results.push({
            name,
            status: 'FAIL',
            detail: error.message.split('\n')[0],
        });
    }

    const last = results.at(-1);
    console.log(
        `${last.status} ${name}${last.detail ? ` — ${last.detail}` : ''}`,
    );
}

function chromePath() {
    if (process.env.CHROME_PATH) {
        return process.env.CHROME_PATH;
    }

    const cache = path.join(process.env.HOME ?? '', '.cache/ms-playwright');

    if (!fs.existsSync(cache)) {
        return undefined;
    }

    // O `headless shell` é mais leve; o Chromium completo serve de alternativa.
    const candidates = [
        [
            /^chromium_headless_shell-\d+$/,
            'chrome-headless-shell-linux64/chrome-headless-shell',
        ],
        [/^chromium-\d+$/, 'chrome-linux64/chrome'],
        [/^chromium-\d+$/, 'chrome-linux/chrome'],
    ];

    return candidates
        .flatMap(([pattern, binary]) =>
            fs
                .readdirSync(cache)
                .filter((name) => pattern.test(name))
                .sort()
                .reverse()
                .map((name) => path.join(cache, name, binary)),
        )
        .find((candidate) => fs.existsSync(candidate));
}

async function open(page, url) {
    await page.goto(`${BASE}/${url}`);
    await page.locator('h1').first().waitFor();
    // Deixa terminar as animações de entrada antes de medir e capturar.
    await page.waitForTimeout(700);
}

async function login(page, role) {
    const isStaff = role === 'admin' || role === 'developer';

    await page.goto(`${BASE}/login`);
    await page.fill('#email', `${role}@qa.test`);
    await page.fill('#password', PASSWORD);
    await page.getByRole('button', { name: 'Entrar' }).click();
    await page.waitForURL(isStaff ? '**/painel' : '**/dashboard');
    await page.waitForTimeout(400);
}

async function audit(page) {
    const overflow = await page.evaluate(
        () =>
            document.documentElement.scrollWidth -
            document.documentElement.clientWidth,
    );
    assert(overflow <= 0, `overflow horizontal de ${overflow}px`);

    await page.addScriptTag({ path: axePath });
    const violations = await page.evaluate(async () => {
        const report = await window.axe.run(document, {
            runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'],
        });

        return report.violations.map(
            (item) => `${item.id} (${item.nodes[0].target})`,
        );
    });
    assert(violations.length === 0, `axe: ${violations.join(', ')}`);
}

async function auditAndShoot(page, file) {
    await page.screenshot({
        path: path.join(OUT, `${file}.png`),
        fullPage: true,
    });
    await audit(page);
}

/** Só a navegação visível: a outra variante está em `display: none`. */
function visibleNav(page) {
    return page.locator('nav[aria-label="Área de conta"]:visible');
}

async function assertNavigation(page, expected, current) {
    const nav = visibleNav(page);
    assert(
        (await nav.count()) === 1,
        `${await nav.count()} navegações visíveis`,
    );

    const links = await nav.locator('a').evaluateAll((items) =>
        items.map((item) => ({
            label: item.textContent.trim(),
            href: item.getAttribute('href'),
            current: item.getAttribute('aria-current'),
            height: item.getBoundingClientRect().height,
        })),
    );
    const labels = links.map((link) => link.label);
    assert(
        JSON.stringify(labels) === JSON.stringify(expected),
        `itens: ${labels.join(', ')}`,
    );
    assert(
        new Set(links.map((link) => link.href)).size === links.length,
        'links duplicados',
    );
    assert(
        links.every((link) => link.height >= 44),
        'alvo de toque abaixo de 44px',
    );

    const active = links
        .filter((link) => link.current === 'page')
        .map((link) => link.label);
    assert(
        active.join() === current,
        `item actual: ${active.join() || 'nenhum'}`,
    );
}

async function assertSkipLink(page, url) {
    await page.goto(`${BASE}/${url}`);
    await page.locator('h1').first().waitFor();
    // Alguns formulários focam o primeiro campo, por isso a ordem é lida do DOM.
    const first = await page.evaluate(() =>
        document.querySelector('a[href], button, input')?.textContent.trim(),
    );
    assert(
        first === 'Saltar para o conteúdo',
        `primeiro elemento focável: ${first}`,
    );
    const skip = page.getByRole('link', { name: 'Saltar para o conteúdo' });
    await skip.focus();
    assert(
        (await skip.boundingBox()).height >= 44,
        'skip link não fica visível com foco',
    );
    await page.keyboard.press('Enter');
    const focused = await page.evaluate(() => document.activeElement?.id);
    assert(focused === 'conteudo', `foco em «${focused}»`);
}

async function guest(page, view) {
    const pages = [
        ['login', 'entrar'],
        ['register', 'criar-conta'],
        ['forgot-password', 'recuperar'],
        ['reset-password/qa-token?email=leitora@qa.test', 'redefinir'],
    ];

    for (const [url, name] of pages) {
        await check(
            `${view}: /${url.split('?')[0]} sem falhas de axe nem overflow`,
            async () => {
                await open(page, url);
                await auditAndShoot(page, `auth-${name}-${view}`);
            },
        );
        await check(
            `${view}: /${url.split('?')[0]} tem skip link funcional`,
            () => assertSkipLink(page, url),
        );
    }

    await check(
        `${view}: erro de login em português e associado ao campo`,
        async () => {
            await open(page, 'login');
            await page.fill('#email', 'ninguem@qa.test');
            await page.fill('#password', 'errada');
            await page.getByRole('button', { name: 'Entrar' }).click();
            await page
                .getByText('O email ou a palavra-passe não estão correctos.')
                .waitFor();
            assert(
                (await page.getAttribute('#email', 'aria-describedby')) ===
                    'email-erro',
                'erro sem aria-describedby',
            );
            await auditAndShoot(page, `auth-entrar-erro-${view}`);
        },
    );
}

async function reader(page, view) {
    await login(page, 'leitora');

    for (const [url, name, current] of READER_PAGES) {
        await check(`${view}: leitora em /${url}`, async () => {
            await open(page, url);
            await assertNavigation(page, READER_NAV, current);
            await auditAndShoot(page, `${name}-${view}`);
        });
    }

    for (const [url, name] of [
        ['verify-email', 'verificar-email'],
        ['confirm-password', 'confirmar-palavra-passe'],
    ]) {
        await check(
            `${view}: /${url} sem falhas de axe nem overflow`,
            async () => {
                await open(page, url);
                await auditAndShoot(page, `auth-${name}-${view}`);
            },
        );
        await check(`${view}: /${url} tem skip link funcional`, () =>
            assertSkipLink(page, url),
        );
    }

    await check(`${view}: skip link na área de conta`, () =>
        assertSkipLink(page, 'dashboard'),
    );

    await check(`${view}: editar uma nota`, async () => {
        await open(page, 'notas');
        await page
            .getByRole('button', { name: /^Mais opções/ })
            .first()
            .click();
        await page.getByRole('menuitem', { name: 'Editar' }).click();
        await page.waitForTimeout(500);
        await auditAndShoot(page, `nota-editar-${view}`);
        await page.fill('#nota-texto', `Nota editada em ${view}.`);
        await page.getByRole('button', { name: 'Guardar' }).click();
        await page.getByText(`Nota editada em ${view}.`).waitFor();

        const toast = await page.getByLabel('Avisos').boundingBox();
        assert(toast !== null, 'sem aviso depois de guardar');

        if (view === 'mobile') {
            const nav = await visibleNav(page).boundingBox();
            assert(
                toast.y + toast.height <= nav.y,
                'o aviso tapa a barra inferior',
            );
        }
    });

    await check(
        `${view}: diálogo de eliminar conta fecha com Escape`,
        async () => {
            await open(page, 'profile');
            await page.getByRole('button', { name: 'Eliminar conta' }).click();
            await page.locator('#delete_password').waitFor();
            await page.waitForTimeout(500);
            await auditAndShoot(page, `perfil-eliminar-${view}`);
            await page.keyboard.press('Escape');
            await page
                .locator('#delete_password')
                .waitFor({ state: 'detached' });
        },
    );

    await check(
        `${view}: sem animações com prefers-reduced-motion`,
        async () => {
            await page.emulateMedia({ reducedMotion: 'reduce' });
            await page.goto(`${BASE}/dashboard`);
            await page.locator('h1').waitFor();
            const running = await page.evaluate(
                () => document.getAnimations().length,
            );
            assert(running === 0, `${running} animações activas`);
        },
    );

    if (view === 'mobile') {
        for (const [url] of READER_PAGES) {
            await check(`320px: /${url} sem overflow`, async () => {
                await page.setViewportSize({ width: 320, height: 700 });
                await page.goto(`${BASE}/${url}`);
                await page.locator('h1').waitFor();
                const width = await page.evaluate(
                    () => document.documentElement.scrollWidth,
                );
                assert(width <= 320, `largura ${width}px`);
            });
        }
        await page.setViewportSize(VIEWPORTS.mobile);
    }

    await check(`${view}: terminar sessão`, async () => {
        await open(page, 'profile');
        const button = page.locator('button:visible', {
            hasText: 'Terminar sessão',
        });
        assert(
            (await button.count()) === 1,
            `${await button.count()} botões de saída`,
        );
        await button.click();
        await page.waitForURL(`${BASE}/`);
        await page.goto(`${BASE}/dashboard`);
        assert(page.url().endsWith('/login'), 'a sessão continua activa');
    });
}

async function empty(page, view) {
    await login(page, 'vazia');

    await check(
        `${view}: breadcrumbs com ligação à conta e página actual`,
        async () => {
            for (const [url, , current] of READER_PAGES.slice(1)) {
                await open(page, url);
                const trail = page.getByRole('navigation', {
                    name: 'Navegação estrutural',
                });
                assert(
                    (await trail.count()) === 1,
                    `/${url}: ${await trail.count()} trilhos`,
                );
                await trail
                    .getByRole('link', { name: 'A minha conta' })
                    .waitFor();
                assert(
                    (await trail.locator('[aria-current="page"]').count()) ===
                        1,
                    `/${url} (${current}) sem página actual`,
                );
            }
        },
    );

    for (const [url, name, current] of READER_PAGES.slice(0, 5)) {
        await check(`${view}: estado vazio de /${url}`, async () => {
            await open(page, url);
            await assertNavigation(page, READER_NAV, current);
            await auditAndShoot(page, `${name}-vazio-${view}`);
        });
    }
}

async function staff(page, view, role) {
    await login(page, role);

    await check(`${view}: ${role} entra directamente no painel`, async () => {
        assert(
            new URL(page.url()).pathname === '/painel',
            `login foi para ${page.url()}`,
        );
        await page.locator('.fi-layout').waitFor();
        await page.waitForTimeout(500);
        await page.screenshot({
            path: path.join(OUT, `conta-${role}-${view}.png`),
        });
    });

    await check(`${view}: ${role} abre o perfil dentro do painel`, async () => {
        await page.goto(`${BASE}/painel/profile`);
        await page.locator('h1', { hasText: 'Perfil' }).waitFor();
        assert(
            (await page.getByRole('link', { name: 'Perfil' }).count()) > 0,
            'ligação Perfil ausente no painel',
        );
    });

    await check(
        `${view}: ${role} não entra nas páginas de leitora`,
        async () => {
            for (const url of [
                'minha-biblioteca',
                'biblioteca/medalhas',
                'notas',
                'cupoes',
            ]) {
                const response = await page.request.get(`${BASE}/${url}`);
                assert(
                    response.status() === 403,
                    `/${url} respondeu ${response.status()}`,
                );
            }
        },
    );

    await check(
        `${view}: ${role} abre o painel por âncora nativa a partir da landing`,
        async () => {
            await page.goto(`${BASE}/`);
            await page
                .locator('header a')
                .filter({ hasText: 'Painel' })
                .first()
                .waitFor();
            // Uma visita do Inertia não recria `window`; a navegação nativa sim.
            await page.evaluate(() => {
                window.qaSamePage = true;
            });
            await page
                .locator('header a')
                .filter({ hasText: 'Painel' })
                .first()
                .click();
            await page.waitForURL('**/painel');
            await page.waitForLoadState('load');
            assert(
                !(await page.evaluate(() => window.qaSamePage)),
                'o painel abriu pelo Inertia',
            );
            await page.screenshot({
                path: path.join(OUT, `painel-${role}-${view}.png`),
            });
        },
    );
}

(async () => {
    fs.mkdirSync(OUT, { recursive: true });
    const browser = await chromium.launch({
        headless: true,
        executablePath: chromePath(),
    });

    for (const [view, viewport] of Object.entries(VIEWPORTS)) {
        await Promise.all(
            [
                guest,
                reader,
                empty,
                (p, v) => staff(p, v, 'admin'),
                (p, v) => staff(p, v, 'developer'),
            ].map(async (scenario) => {
                const context = await browser.newContext({ viewport });
                const page = await context.newPage();
                page.setDefaultTimeout(30000);

                try {
                    await scenario(page, view);
                } catch (error) {
                    results.push({
                        name: `${view}: cenário interrompido`,
                        status: 'FAIL',
                        detail: error.message.split('\n')[0],
                    });
                    console.log('FAIL', view, error.message);
                }

                await context.close();
            }),
        );
    }

    await browser.close();

    results.sort((a, b) => a.name.localeCompare(b.name, 'pt'));
    const failed = results.filter((result) => result.status === 'FAIL').length;
    fs.writeFileSync(
        path.join(OUT, 'resultados-browser.json'),
        `${JSON.stringify({ issue: 191, total: results.length, falhas: failed, resultados: results }, null, 4)}\n`,
    );
    console.log(`${results.length - failed}/${results.length} PASS`);
    process.exitCode = failed > 0 ? 1 : 0;
})();
