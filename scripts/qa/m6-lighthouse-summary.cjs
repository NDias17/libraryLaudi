#!/usr/bin/env node

/**
 * Resume as seis execuções do Lighthouse da M6.
 *
 * Uso:
 *   node scripts/qa/m6-lighthouse-summary.cjs
 *
 * Lê `storage/app/lighthouse-m6-1.json` … `lighthouse-m6-6.json` (relatórios
 * JSON do Lighthouse) e escreve `docs/qa/m6/lighthouse-resumo.json`.
 */

'use strict';

const fs = require('node:fs');
const path = require('node:path');

const ROOT = path.resolve(__dirname, '../..');
const RUNS = 6;

const runs = [];

for (let i = 1; i <= RUNS; i++) {
    const file = path.join(ROOT, 'storage/app', `lighthouse-m6-${i}.json`);

    if (!fs.existsSync(file)) {
        throw new Error(`Relatório em falta: ${file}`);
    }

    const report = JSON.parse(fs.readFileSync(file, 'utf8'));
    const audit = (id) => report.audits[id]?.numericValue ?? null;
    const metrics = report.audits.metrics?.details?.items?.[0] ?? {};

    runs.push({
        run: i,
        performance: Math.round(
            (report.categories.performance?.score ?? 0) * 100,
        ),
        accessibility: Math.round(
            (report.categories.accessibility?.score ?? 0) * 100,
        ),
        fcp_ms: Math.round(audit('first-contentful-paint')),
        lcp_ms: Math.round(audit('largest-contentful-paint')),
        tbt_ms: Math.round(audit('total-blocking-time')),
        cls: Number((audit('cumulative-layout-shift') ?? 0).toFixed(3)),
        speed_index_ms: Math.round(audit('speed-index')),
        observed_fcp_ms: metrics.observedFirstContentfulPaint ?? null,
        observed_lcp_ms: metrics.observedLargestContentfulPaint ?? null,
    });
}

const median = (values) => {
    const sorted = [...values].sort((a, b) => a - b);
    const middle = Math.floor(sorted.length / 2);

    return sorted.length % 2 === 0
        ? (sorted[middle - 1] + sorted[middle]) / 2
        : sorted[middle];
};

const first = JSON.parse(
    fs.readFileSync(
        path.join(ROOT, 'storage/app/lighthouse-m6-1.json'),
        'utf8',
    ),
);

const summary = {
    measured_at: new Date().toISOString(),
    url: 'http://127.0.0.1:8133',
    lighthouse: first.lighthouseVersion,
    form_factor: first.configSettings?.formFactor ?? 'mobile',
    throttling: first.configSettings?.throttlingMethod ?? 'simulate',
    runs,
    medians: {
        performance: median(runs.map((run) => run.performance)),
        accessibility: median(runs.map((run) => run.accessibility)),
        fcp_ms: Math.round(median(runs.map((run) => run.fcp_ms))),
        lcp_ms: Math.round(median(runs.map((run) => run.lcp_ms))),
        tbt_ms: Math.round(median(runs.map((run) => run.tbt_ms))),
        cls: Number(median(runs.map((run) => run.cls)).toFixed(3)),
        speed_index_ms: Math.round(
            median(runs.map((run) => run.speed_index_ms)),
        ),
        observed_fcp_ms: Math.round(
            median(runs.map((run) => run.observed_fcp_ms)),
        ),
        observed_lcp_ms: Math.round(
            median(runs.map((run) => run.observed_lcp_ms)),
        ),
    },
};

const out = path.join(ROOT, 'docs/qa/m6/lighthouse-resumo.json');
fs.writeFileSync(out, `${JSON.stringify(summary, null, 4)}\n`);
console.log(JSON.stringify(summary.medians, null, 2));
