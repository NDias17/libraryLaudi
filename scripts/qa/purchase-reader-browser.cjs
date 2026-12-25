#!/usr/bin/env node

/**
 * Evidência de browser da #192 — página de compra e leitor.
 *
 * Preparação e execução em `docs/qa/compra-leitor/README.md`. Escreve as
 * capturas e `resultados-browser.json` nessa pasta e termina com código 1 se
 * alguma verificação falhar.
 */

'use strict';

const fs = require('node:fs');
const path = require('node:path');
const axePath = require.resolve('axe-core/axe.min.js');
const { chromium } = require('playwright');

const ROOT = path.resolve(__dirname, '../..');
const OUT = path.join(ROOT, 'docs/qa/compra-leitor');
const BASE = (process.env.QA_BASE_URL ?? 'http://127.0.0.1:8192').replace(/\/$/, '');
const PURCHASES = JSON.parse(
    fs.readFileSync(path.join(ROOT, 'storage/app/qa-compra-leitor.json'), 'utf8'),
);
const PASSWORD = 'qa-password';
const VIEWPORTS = {
    mobile: { width: 390, height: 844 },
    desktop: { width: 1280, height: 900 },
};
const COLORS = ['Rosa', 'Pêssego', 'Framboesa', 'Ameixa'];
const TITLE = 'Rituais de QA para uma rotina de cuidados';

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
        results.push({ name, status: 'FAIL', detail: error.message.split('\n')[0] });
    }

    const last = results.at(-1);
    console.log(`${last.status} ${name}${last.detail ? ` — ${last.detail}` : ''}`);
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
        [/^chromium_headless_shell-\d+$/, 'chrome-headless-shell-linux64/chrome-headless-shell'],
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

async function openReader(page, number) {
    await page.goto(`${BASE}/leitor/qa-leitor/${number}`);
    await page.locator('.reader-text-layer span').first().waitFor();
    await page.waitForTimeout(700);
}

async function login(page, email) {
    await page.goto(`${BASE}/login`);
    await page.fill('#email', email);
    await page.fill('#password', PASSWORD);
    await page.getByRole('button', { name: /^Entrar$/i }).click();
    await page.waitForURL('**/dashboard');
}

async function audit(page) {
    const overflow = await page.evaluate(
        () => document.documentElement.scrollWidth - document.documentElement.clientWidth,
    );
    assert(overflow <= 0, `overflow horizontal de ${overflow}px`);

    await page.addScriptTag({ path: axePath });
    const violations = await page.evaluate(async () => {
        const report = await window.axe.run(document, {
            runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'],
        });

        return report.violations.map((item) => {
            const node = item.nodes[0];
            return `${item.id} (${node.target}): ${node.html} — ${node.failureSummary?.split('\n').slice(-1)[0] ?? ''}`;
        });
    });
    assert(violations.length === 0, `axe: ${violations.join(', ')}`);
}

async function auditAndShoot(page, file, fullPage = true) {
    await page.screenshot({ path: path.join(OUT, `${file}.png`), fullPage });
    await audit(page);
}

async function purchases(page, view) {
    await login(page, `compra-${view}@qa.test`);
    const ids = PURCHASES[view];
    const states = [
        ['aguarda_comprovativo', 'aguarda', 'Aguarda comprovativo', true, true],
        ['em_validacao', 'em-validacao', 'Em validação', false, true],
        ['aprovada', 'aprovada', 'Aprovada', false, false],
        ['rejeitada', 'rejeitada', 'Rejeitada', true, true],
        ['cancelada', 'cancelada', 'Cancelada', false, false],
    ];

    for (const [status, file, label, canUpload, canCancel] of states) {
        await check(`${view}: compra «${label}» com as acções certas`, async () => {
            await open(page, `compras/${ids[status]}`);
            await page.getByText(label, { exact: true }).first().waitFor();
            const upload = await page.locator('input[type="file"]').count();
            assert(upload === (canUpload ? 1 : 0), `${upload} campos de upload`);
            const cancel = await page.getByRole('button', { name: 'Cancelar compra' }).count();
            assert(cancel === (canCancel ? 1 : 0), `${cancel} botões de cancelar`);
            const read = await page.getByRole('link', { name: 'Ler Ebook' }).count();
            assert(read === (status === 'aprovada' ? 1 : 0), `${read} ligações para ler`);
            await auditAndShoot(page, `compra-${file}-${view}`);
        });
    }

    await check(`${view}: upload inválido mostra o erro junto do campo`, async () => {
        await open(page, `compras/${ids.aguarda_comprovativo}`);
        const [chooser] = await Promise.all([
            page.waitForEvent('filechooser'),
            page.getByText('Carregar comprovativo').click(),
        ]);
        await chooser.setFiles({
            name: 'comprovativo.txt',
            mimeType: 'text/plain',
            buffer: Buffer.from('ficheiro de QA'),
        });
        await page.getByRole('button', { name: /^Submeter comprovativo/ }).click();
        await page.locator('#proof-error').waitFor();
        // A barra de progresso do Inertia ainda desaparece depois da resposta.
        await page.waitForTimeout(700);
        await auditAndShoot(page, `compra-upload-erro-${view}`);
    });

    await check(`${view}: upload válido passa a compra para validação`, async () => {
        await page.locator('input[type="file"]').setInputFiles({
            name: 'comprovativo-qa.pdf',
            mimeType: 'application/pdf',
            buffer: Buffer.from('%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n'),
        });
        await page.getByText('comprovativo-qa.pdf').waitFor();
        await page.screenshot({
            path: path.join(OUT, `compra-upload-escolhido-${view}.png`),
            fullPage: true,
        });
        await page.getByRole('button', { name: /^Submeter comprovativo/ }).click();
        await page.getByText('Comprovativo submetido. A compra está em validação.').waitFor();
        await page.waitForTimeout(500);
        await auditAndShoot(page, `compra-upload-sucesso-${view}`);
    });

    await check(`${view}: aviso de cancelamento foca «Manter compra» e fecha com Escape`, async () => {
        await open(page, `compras/${ids.rejeitada}`);
        await page.getByRole('button', { name: 'Cancelar compra' }).click();
        const dialog = page.getByRole('alertdialog');
        await dialog.getByText('Cancelar esta compra?').waitFor();
        await dialog
            .getByText('Se já pagaste, fala com o concierge antes de cancelar.')
            .waitFor();
        await page.waitForTimeout(400);
        const focused = await page.evaluate(() => document.activeElement?.textContent.trim());
        assert(focused === 'Manter compra', `foco em «${focused}»`);
        const keepButton = dialog.getByRole('button', { name: 'Manter compra' });
        const cancelButton = dialog.getByRole('button', { name: 'Sim, cancelar' });
        assert(
            (await keepButton.getAttribute('class')).includes('lm-btn-primary'),
            '«Manter compra» não é a acção primária',
        );
        assert(
            (await cancelButton.getAttribute('class')).includes('lm-btn-secondary'),
            '«Sim, cancelar» não é a acção secundária',
        );
        const buttonOrder = await dialog.locator('button').allTextContents();
        assert(
            buttonOrder.map((text) => text.trim()).join('|') === 'Manter compra|Sim, cancelar',
            `ordem das acções inesperada: ${buttonOrder.join('|')}`,
        );
        await auditAndShoot(page, `compra-cancelar-${view}`, false);
        await page.keyboard.press('Escape');
        await dialog.waitFor({ state: 'detached' });
        const back = await page.evaluate(() => document.activeElement?.textContent.trim());
        assert(back === 'Cancelar compra', `foco devolvido a «${back}»`);
    });

    await check(`${view}: cancelar com cupão avisa e cancela a compra`, async () => {
        await open(page, `compras/${ids.cupao}`);
        await page.getByRole('button', { name: 'Cancelar compra' }).click();
        const dialog = page.getByRole('alertdialog');
        await dialog.getByText(/o cupão deixa de ficar reservado/).waitFor();
        await page.waitForTimeout(400);
        await auditAndShoot(page, `compra-cancelar-cupao-${view}`, false);
        await dialog.getByRole('button', { name: 'Sim, cancelar' }).click();
        await page.waitForURL('**/biblioteca/**');
        await open(page, `compras/${ids.cupao}`);
        await page.getByText('Cancelada', { exact: true }).first().waitFor();
    });
}

async function reader(page, view) {
    await login(page, `leitor-${view}@qa.test`);

    await check(`${view}: HUD do leitor com título e sequência`, async () => {
        await openReader(page, 1);
        const title = page.locator('header').getByText(TITLE);
        assert(await title.isVisible(), 'título do Ebook fora do HUD');
        await page.getByLabel(/^Sequência de \d+ dias/).waitFor();
        await auditAndShoot(page, `leitor-hud-${view}`, false);
    });

    await check(`${view}: quatro cores de nota na página e na lista`, async () => {
        await openReader(page, 2);
        await page.screenshot({ path: path.join(OUT, `leitor-notas-realces-${view}.png`) });
        await page.getByRole('button', { name: /^Abrir notas do livro/ }).click();
        const dialog = page.getByRole('dialog');
        for (const color of COLORS) {
            await dialog.getByText(`Nota ${color} de QA.`).first().waitFor();
        }
        await page.waitForTimeout(500);
        await auditAndShoot(page, `leitor-notas-lista-${view}`, false);
    });

    await check(`${view}: seleccionar texto e escrever uma nota`, async () => {
        await openReader(page, 3);
        await page.evaluate(() => {
            const line = [...document.querySelectorAll('.reader-text-layer span')].find((item) =>
                item.textContent.includes('Linha 4'),
            );
            const range = document.createRange();
            range.selectNodeContents(line);
            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
            document.dispatchEvent(new Event('selectionchange'));
        });
        const toolbar = page.getByRole('toolbar', { name: 'Acções da selecção' });
        await toolbar.waitFor();
        for (const color of COLORS) {
            await toolbar.getByRole('button', { name: color }).waitFor();
        }
        await auditAndShoot(page, `leitor-seleccao-${view}`, false);
        await toolbar.getByRole('button', { name: 'Escrever nota' }).click();
        await page.fill('#note-body', 'Nota escrita no browser.');
        await page.waitForTimeout(500);
        await auditAndShoot(page, `leitor-nota-editor-${view}`, false);
        await page.getByRole('button', { name: 'Guardar nota' }).click();
        await page.locator('#note-body').waitFor({ state: 'detached' });
    });

    await check(`${view}: controlos do leitor`, async () => {
        await openReader(page, 1);
        await page.getByRole('button', { name: 'Abrir controlos' }).click();
        await page.getByRole('dialog').waitFor();
        await page.waitForTimeout(500);
        await auditAndShoot(page, `leitor-controlos-${view}`, false);
    });

    await check(`${view}: celebração da medalha e fecho com Escape`, async () => {
        await openReader(page, 5);
        await page.locator('#medal-celebration-title').waitFor();
        await page.waitForTimeout(900);
        await auditAndShoot(page, `leitor-celebracao-${view}`, false);
        await page.keyboard.press('Escape');
        await page.locator('#medal-celebration-title').waitFor({ state: 'detached' });
    });

    await check(`${view}: fim do livro`, async () => {
        await openReader(page, 12);
        await page.keyboard.press('ArrowRight');
        await page.getByText('Parabéns, concluiu a leitura!').waitFor();
        await page.waitForTimeout(500);
        await auditAndShoot(page, `leitor-fim-${view}`, false);
    });

    await check(`${view}: falha ao carregar a página`, async () => {
        await page.route('**/leitor/qa-leitor/paginas/**', (route) => route.abort());
        await page.goto(`${BASE}/leitor/qa-leitor/7`);
        await page.getByRole('alert').first().waitFor();
        await page.waitForTimeout(500);
        await auditAndShoot(page, `leitor-erro-${view}`, false);
        await page.unroute('**/leitor/qa-leitor/paginas/**');
    });
}

async function preview(page, view) {
    await login(page, `amostra-${view}@qa.test`);

    await check(`${view}: fim da pré-visualização sem compra`, async () => {
        await openReader(page, 3);
        await page.keyboard.press('ArrowRight');
        await page.getByText('Pré-visualização terminada').waitFor();
        await page.waitForTimeout(500);
        await auditAndShoot(page, `leitor-amostra-${view}`, false);
    });

    await check(`${view}: página fora da amostra não é servida`, async () => {
        const response = await page.request.get(`${BASE}/leitor/qa-leitor/paginas/4`);
        assert(response.status() === 403, `respondeu ${response.status()}`);
        await open(page, 'leitor/qa-leitor/4');
        await page.getByText('Acesso não autorizado').waitFor();
        await auditAndShoot(page, `leitor-sem-acesso-${view}`, false);
    });
}

(async () => {
    fs.mkdirSync(OUT, { recursive: true });
    const browser = await chromium.launch({ headless: true, executablePath: chromePath() });

    for (const [view, viewport] of Object.entries(VIEWPORTS)) {
        await Promise.all(
            [purchases, reader, preview].map(
                async (scenario) => {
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
                },
            ),
        );
    }

    await browser.close();

    results.sort((a, b) => a.name.localeCompare(b.name, 'pt'));
    const failed = results.filter((result) => result.status === 'FAIL').length;
    fs.writeFileSync(
        path.join(OUT, 'resultados-browser.json'),
        `${JSON.stringify({ issue: 192, total: results.length, falhas: failed, resultados: results }, null, 4)}\n`,
    );
    console.log(`${results.length - failed}/${results.length} PASS`);
    process.exitCode = failed > 0 ? 1 : 0;
})();
