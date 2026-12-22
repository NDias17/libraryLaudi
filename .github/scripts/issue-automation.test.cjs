'use strict';

const assert = require('node:assert/strict');
const { test } = require('node:test');
const {
    READY_MARKER,
    hasReadyMarker,
    wasReadyNotified,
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
