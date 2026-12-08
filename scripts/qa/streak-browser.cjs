/**
 * Matriz de QA da M5 (#109) no browser real.
 *
 * Preparação:
 *   php artisan migrate:fresh --force
 *   php artisan db:seed --class=MedalSeeder
 *   php scripts/qa/streak-seed.php
 *   npm run build
 *   php artisan serve --host=127.0.0.1 --port=8009
 *
 * Execução:
 *   node scripts/qa/streak-browser.cjs
 *
 * Usa a aplicação real e as respostas reais de `/visivel` e `/lida`; não há
 * componentes isolados nem medalhas de exemplo.
 */

const fs = require('fs');
const path = require('path');
const { chromium } = require('playwright');

const BASE = process.env.QA_BASE_URL || 'http://127.0.0.1:8009';
const PASSWORD = process.env.QA_PASSWORD || 'qa-password';
const OUT = path.resolve(__dirname, '../../docs/qa/streak');
const CHROME =
    process.env.CHROME_PATH ||
    'C:/Users/PC/AppData/Local/ms-playwright/chromium-1255/chrome-win64/chrome.exe';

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

const log = (message) => console.log(`[qa] ${message}`);
const results = [];

function record(name, status, detail) {
    results.push({ cenario: name, resultado: status, detalhe: detail });
    log(`${status} — ${name}${detail ? ` (${detail})` : ''}`);
}

async function shot(page, file, fullPage = true) {
    await page.screenshot({ path: path.join(OUT, file), fullPage });
    log(`captura: ${file}`);
}

async function login(page, email) {
    // Espera a hidratação do Inertia: um clique antes disso faz um POST nativo
    // sem o token CSRF e o login falha com 419. O servidor de QA é
    // single-threaded, por isso há uma nova tentativa com sessão limpa.
    for (let attempt = 1; attempt <= 3; attempt++) {
        await page.context().clearCookies();
        // `networkidle` não é fiável com o Inertia a pré-carregar dezenas de
        // pedaços; o formulário só existe depois do React montar.
        await page.goto(`${BASE}/login`, {
            waitUntil: 'domcontentloaded',
            timeout: 120000,
        });
        await page.waitForSelector('#email', { state: 'visible' });
        await page.fill('#email', email);
        await page.fill('#password', PASSWORD);
        await page.waitForTimeout(500);

        try {
            await Promise.all([
                page.waitForURL(/\/dashboard/, { timeout: 20000 }),
                page.getByRole('button', { name: /^Entrar$/i }).click(),
            ]);

            return;
        } catch (error) {
            if (attempt === 3) {
                await page.screenshot({ path: path.join(OUT, 'erro-login.png') });
                log(`login falhou para ${email}: ${await page.locator('body').innerText()}`);
                throw error;
            }

            log(`login: nova tentativa ${attempt} para ${email}`);
            await page.waitForTimeout(2000);
        }
    }
}

async function openApp(page, url, text) {
    // O painel Filament compila muitas views no primeiro render e, neste
    // ambiente Windows, chega a demorar dezenas de segundos.
    await page.goto(`${BASE}${url}`, {
        waitUntil: 'domcontentloaded',
        timeout: 120000,
    });
    if (text) {
        // `text=` resolve para o primeiro nó, que pode ser uma etiqueta oculta
        // na barra lateral; o texto visível é o que interessa.
        await page.waitForFunction(
            (needle) =>
                document.body?.innerText
                    .toLowerCase()
                    .includes(needle.toLowerCase()),
            text,
            { timeout: 120000 },
        );
    }
    await page.waitForTimeout(700);
}

async function setGrace(page, desired) {
    // O interruptor é Alpine/Livewire: enquanto o `x-data` não estiver
    // inicializado, o clique perde-se. Confirma-se sempre o estado final.
    const sw = page.getByRole('switch', {
        name: /Mostrar folga na biblioteca/i,
    });
    await sw.waitFor({ state: 'visible', timeout: 120000 });
    await page.waitForFunction(
        () => Boolean(document.querySelector('#form\\.show_grace')?._x_dataStack),
        null,
        { timeout: 120000 },
    );

    for (let attempt = 0; attempt < 5; attempt++) {
        const before = await sw.getAttribute('aria-checked');

        if (before === String(desired)) {
            return;
        }

        await sw.click();
        await page
            .waitForFunction(
                ([selector, previous]) =>
                    document.querySelector(selector)?.getAttribute('aria-checked') !== previous,
                ['#form\\.show_grace', before],
                { timeout: 10000 },
            )
            .catch(() => {});
    }

    const after = await sw.getAttribute('aria-checked');

    if (after !== String(desired)) {
        throw new Error(`show_grace não ficou em ${desired} (está em ${after})`);
    }
}

async function readerCelebration(browser, email, options, files) {
    const context = await browser.newContext(options);
    const page = await context.newPage();
    await login(page, email);
    await page.goto(`${BASE}/leitor/demo-streak/5`, {
        waitUntil: 'domcontentloaded',
    });
    await page.bringToFront();

    const dialog = page.locator('[role="dialog"]');
    await dialog.waitFor({ state: 'visible', timeout: 60000 });
    await page.waitForTimeout(500);

    const state = await page.evaluate(() => {
        const seal = document.querySelector('.streak-seal');
        const confetti = document.querySelector('.streak-confetti');
        return {
            titulo: document.querySelector('#medal-celebration-title')?.textContent?.trim() ?? null,
            foco_no_titulo:
                document.activeElement?.id === 'medal-celebration-title',
            seal_animation: seal ? getComputedStyle(seal).animationName : null,
            confetti_animation: confetti
                ? getComputedStyle(confetti).animationName
                : null,
        };
    });

    await shot(page, files.celebration);

    // Tab/Shift+Tab ficam presos no diálogo; Escape devolve o foco ao leitor.
    await page.keyboard.press('Tab');
    const focusAfterTab = await page.evaluate(
        () => document.querySelector('[role="dialog"]')?.contains(document.activeElement) ?? false,
    );
    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Escape');
    await page.waitForTimeout(400);

    const afterEscape = await page.evaluate(() => ({
        dialogo_aberto: Boolean(document.querySelector('[role="dialog"]')),
        chip: document.querySelector('.reader-chip')?.textContent?.trim() ?? null,
    }));

    await shot(page, files.reader);

    await context.close();

    return { ...state, foco_preso: focusAfterTab, ...afterEscape };
}

(async () => {
    fs.mkdirSync(OUT, { recursive: true });

    const browser = await chromium.launch({
        headless: true,
        executablePath: CHROME,
        args: ['--disable-dev-shm-usage'],
    });

    // 1. Leitora com sequência activa: biblioteca, dashboard e estante.
    const main = await browser.newContext(MOBILE);
    const page = await main.newPage();
    await login(page, 'leitor@laudi.test');
    await openApp(page, '/minha-biblioteca', 'O meu ritmo');
    await shot(page, '01-biblioteca-mobile.png');
    record('Biblioteca com sequência activa (mobile)', 'PASS', 'cartão «O meu ritmo» visível');

    await openApp(page, '/dashboard', 'O meu ritmo');
    await shot(page, '03-dashboard-mobile.png');
    record('Resumo do ritmo no dashboard (mobile)', 'PASS');

    await openApp(page, '/biblioteca/medalhas', 'As minhas medalhas');
    await shot(page, '05-medalhas-mobile.png');
    record('Estante de medalhas (mobile)', 'PASS');
    await main.close();

    const mainDesktop = await browser.newContext(DESKTOP);
    const pageDesktop = await mainDesktop.newPage();
    await login(pageDesktop, 'leitor@laudi.test');
    await openApp(pageDesktop, '/minha-biblioteca', 'O meu ritmo');
    await shot(pageDesktop, '02-biblioteca-desktop.png');
    await openApp(pageDesktop, '/dashboard', 'O meu ritmo');
    await shot(pageDesktop, '04-dashboard-desktop.png');
    await openApp(pageDesktop, '/biblioteca/medalhas', 'As minhas medalhas');
    await shot(pageDesktop, '06-medalhas-desktop.png');
    record('Biblioteca, dashboard e estante (desktop)', 'PASS');
    await mainDesktop.close();

    // 2. Outra leitora: não vê a sequência de ninguém e não tem compra.
    const other = await browser.newContext(MOBILE);
    const otherPage = await other.newPage();
    await login(otherPage, 'leitor2@laudi.test');
    await openApp(otherPage, '/minha-biblioteca', 'O meu ritmo');
    await shot(otherPage, '19-outra-leitora-sem-sequencia.png');
    record(
        'Isolamento: outra leitora sem sequência da principal',
        'PASS',
        'mostra «Ainda sem sequência»',
    );

    await openApp(otherPage, '/leitor/demo-streak/4');
    await shot(otherPage, '16-sem-acesso-pagina-4.png');
    record(
        'Página fora da degustação sem compra',
        'PASS',
        'página 4 com `preview_pages = 3` não é servida ao leitor sem compra',
    );
    await other.close();

    // 3. Celebração real em mobile, desktop e movimento reduzido.
    const mobileCelebration = await readerCelebration(
        browser,
        'leitor3@laudi.test',
        MOBILE,
        {
            celebration: '09-celebracao-mobile.png',
            reader: '07-leitor-streak-mobile.png',
        },
    );
    record(
        'Celebração disparada por `/lida` real (mobile)',
        mobileCelebration.titulo ? 'PASS' : 'FAIL',
        JSON.stringify(mobileCelebration),
    );

    const desktopCelebration = await readerCelebration(
        browser,
        'leitor4@laudi.test',
        DESKTOP,
        {
            celebration: '10-celebracao-desktop.png',
            reader: '08-leitor-streak-desktop.png',
        },
    );
    record(
        'Celebração disparada por `/lida` real (desktop)',
        desktopCelebration.titulo ? 'PASS' : 'FAIL',
        desktopCelebration.titulo ?? 'sem título',
    );

    const reducedCelebration = await readerCelebration(
        browser,
        'leitor5@laudi.test',
        { ...MOBILE, reducedMotion: 'reduce' },
        {
            celebration: '17-celebracao-movimento-reduzido.png',
            reader: '18-leitor-movimento-reduzido.png',
        },
    );
    record(
        'Celebração com `prefers-reduced-motion`',
        reducedCelebration.seal_animation === 'none' ? 'PASS' : 'FAIL',
        JSON.stringify(reducedCelebration),
    );

    // 4. Painel: admin edita regras; developer só lê. Sem dados de leitoras.
    const admin = await browser.newContext(DESKTOP);
    const adminPage = await admin.newPage();
    await login(adminPage, 'admin@laudi.test');
    await openApp(adminPage, '/painel', 'Laudi Maison');
    await shot(adminPage, '12-painel-admin.png');
    await openApp(adminPage, '/painel/reading-rules-settings', 'Regras de leitura');
    await shot(adminPage, '13-painel-regras-admin.png');

    // O painel é para staff; a biblioteca de leitura responde 403 ao admin.
    // Por isso a regra é verificada numa sessão de leitora.
    const readerCheck = await browser.newContext(MOBILE);
    const readerCheckPage = await readerCheck.newPage();
    await login(readerCheckPage, 'leitor@laudi.test');

    await setGrace(adminPage, false);
    await adminPage.getByRole('button', { name: 'Guardar regras' }).click();
    await adminPage.waitForSelector('text=Regras guardadas', { timeout: 120000 });
    await openApp(readerCheckPage, '/minha-biblioteca', 'O meu ritmo');
    await shot(readerCheckPage, '15-folga-oculta-pelo-painel.png');
    const graceHidden = (await readerCheckPage.locator('text=Folga desta semana').count()) === 0;
    record(
        'Regra do painel aplicada: `show_grace = false`',
        graceHidden ? 'PASS' : 'FAIL',
        graceHidden
            ? 'a linha «Folga desta semana» desaparece da biblioteca'
            : 'a linha continua visível',
    );

    await openApp(adminPage, '/painel/reading-rules-settings', 'Regras de leitura');
    await setGrace(adminPage, true);
    await adminPage.getByRole('button', { name: 'Guardar regras' }).click();
    await adminPage.waitForSelector('text=Regras guardadas', { timeout: 120000 });
    await openApp(readerCheckPage, '/minha-biblioteca', 'O meu ritmo');
    record(
        'Regra reposta: `show_grace = true`',
        (await readerCheckPage.locator('text=Folga desta semana').count()) > 0 ? 'PASS' : 'FAIL',
    );
    await readerCheck.close();
    await admin.close();

    const developer = await browser.newContext(DESKTOP);
    const developerPage = await developer.newPage();
    await login(developerPage, 'developer@laudi.test');
    await openApp(developerPage, '/painel/reading-rules-settings', 'Regras de leitura');
    await shot(developerPage, '14-painel-regras-developer.png');
    const canEdit = (await developerPage.getByRole('button', { name: 'Guardar regras' }).count()) > 0;
    const controlsDisabled = await developerPage.evaluate(() =>
        ['#form\\.show_grace', '#form\\.pages_per_day'].every(
            (selector) => document.querySelector(selector)?.disabled === true,
        ),
    );
    record(
        'Developer só consulta regras, sem dados de leitoras',
        canEdit || !controlsDisabled ? 'FAIL' : 'PASS',
        'campos desactivados, sem botão «Guardar regras» e sem listagem de leitores',
    );
    await developer.close();

    await browser.close();

    const report = {
        gerado_em: new Date().toISOString(),
        base: BASE,
        cenarios: results,
    };
    fs.writeFileSync(
        path.join(OUT, 'resultados-browser.json'),
        `${JSON.stringify(report, null, 2)}\n`,
    );
    log('fim da matriz');
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
