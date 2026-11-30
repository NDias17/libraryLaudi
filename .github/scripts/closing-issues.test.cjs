'use strict';

const assert = require('node:assert/strict');
const { test } = require('node:test');
const {
    findClosingIssueNumbers,
    stripMarkdownCode,
} = require('./closing-issues.cjs');

test('deteta palavras de fecho em texto normal', () => {
    assert.deepEqual(findClosingIssueNumbers('Closes #25'), [25]);
    assert.deepEqual(
        findClosingIssueNumbers('Fixes #7 e resolve: #9.'),
        [7, 9],
    );
    assert.deepEqual(findClosingIssueNumbers('Sem menção de fecho.'), []);
});

test('ignora código inline com uma crase', () => {
    assert.deepEqual(findClosingIssueNumbers('Exemplo: `Closes #28`.'), []);
});

test('ignora código inline com várias crases', () => {
    assert.deepEqual(
        findClosingIssueNumbers('Exemplo: `` `Closes #28` ``.'),
        [],
    );
});

test('ignora blocos cercados com três crases', () => {
    const body = ['Antes', '```', 'Closes #28', '```', 'Depois', 'Closes #44'].join(
        '\n',
    );

    assert.deepEqual(findClosingIssueNumbers(body), [44]);
});

test('ignora blocos cercados com tis', () => {
    const body = ['Antes', '~~~', 'Closes #28', '~~~', 'Closes #44'].join('\n');

    assert.deepEqual(findClosingIssueNumbers(body), [44]);
});

test('ignora blocos de código indentados', () => {
    const body = ['Antes', '    Closes #28', '\tCloses #29', 'Closes #44'].join(
        '\n',
    );

    assert.deepEqual(findClosingIssueNumbers(body), [44]);
});

test('ignora comentários HTML', () => {
    const body = ['Antes', '<!-- Closes #28 -->', 'Closes #44'].join('\n');

    assert.deepEqual(findClosingIssueNumbers(body), [44]);
});

test('uma cerca sem fecho consome o resto do documento', () => {
    const body = ['Antes', '```', 'Closes #28', 'Closes #44'].join('\n');

    assert.deepEqual(findClosingIssueNumbers(body), []);
});

test('remove código sem alterar o texto em volta', () => {
    const body = ['Antes `código` depois', '', '    bloco'].join('\n');

    assert.equal(stripMarkdownCode(body), 'Antes  depois\n\n');
});
