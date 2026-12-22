'use strict';

const assert = require('node:assert/strict');
const { test } = require('node:test');
const {
    READY_MARKER,
    hasReadyMarker,
    wasReadyNotified,
    collectPaginatedNodes,
    pendingDependencies,
} = require('./issue-automation.cjs');

test('deteta a marca persistente num comentário', () => {
    assert.equal(
        hasReadyMarker([{ body: `Aviso enviado.\n\n_Comentário automático._\n${READY_MARKER}` }]),
        true,
    );
});

test('deteta a marca mesmo fora de uma janela fixa de comentários recentes', () => {
    const comments = [
        { body: `Aviso antigo.\n${READY_MARKER}` },
        ...Array.from({ length: 150 }, (_, index) => ({
            body: `Comentário posterior ${index}`,
        })),
    ];

    assert.equal(hasReadyMarker(comments), true);
});

test('ignora comentários sem a marca', () => {
    assert.equal(hasReadyMarker([{ body: 'Comentário normal' }]), false);
    assert.equal(hasReadyMarker([]), false);
    assert.equal(hasReadyMarker(null), false);
});

test('considera avisada a issue com label estado:pronta', () => {
    assert.equal(wasReadyNotified(['estado:pronta'], []), true);
});

test('considera avisada a issue com apenas a marca persistente', () => {
    assert.equal(wasReadyNotified(['estado:bloqueada'], [{ body: READY_MARKER }]), true);
});

test('não considera avisada sem label nem marca', () => {
    assert.equal(wasReadyNotified(['estado:bloqueada'], [{ body: 'Outro comentário' }]), false);
    assert.equal(wasReadyNotified([], []), false);
});

test('percorre todas as páginas da paginação GraphQL', async () => {
    const pages = {
        null: {
            nodes: Array.from({ length: 100 }, (_, index) => ({
                number: index + 1,
                state: 'CLOSED',
                stateReason: 'COMPLETED',
            })),
            pageInfo: { hasNextPage: true, endCursor: 'cursor-2' },
        },
        'cursor-2': {
            nodes: [{ number: 101, state: 'OPEN', stateReason: null }],
            pageInfo: { hasNextPage: false, endCursor: null },
        },
    };
    const requestedCursors = [];
    const nodes = await collectPaginatedNodes(async (cursor) => {
        requestedCursors.push(cursor);
        return pages[cursor];
    });

    assert.deepEqual(requestedCursors, [null, 'cursor-2']);
    assert.equal(nodes.length, 101);
    assert.deepEqual(
        pendingDependencies(nodes).map((dependency) => dependency.number),
        [101],
    );
});

test('deteta dependência pendente além dos primeiros 100 resultados', async () => {
    const pages = {
        null: {
            nodes: Array.from({ length: 100 }, (_, index) => ({
                number: index + 1,
                state: 'CLOSED',
                stateReason: 'COMPLETED',
            })),
            pageInfo: { hasNextPage: true, endCursor: 'next' },
        },
        next: {
            nodes: [{ number: 120, state: 'OPEN', stateReason: null }],
            pageInfo: { hasNextPage: false, endCursor: null },
        },
    };
    const nodes = await collectPaginatedNodes(async (cursor) => pages[cursor]);

    assert.deepEqual(
        pendingDependencies(nodes).map((dependency) => dependency.number),
        [120],
    );
});

test('dependência fechada como não planeada continua pendente', () => {
    const pending = pendingDependencies([
        { number: 1, state: 'CLOSED', stateReason: 'COMPLETED' },
        { number: 2, state: 'CLOSED', stateReason: 'NOT_PLANNED' },
        { number: 3, state: 'OPEN', stateReason: null },
    ]);

    assert.deepEqual(
        pending.map((dependency) => dependency.number),
        [2, 3],
    );
});
