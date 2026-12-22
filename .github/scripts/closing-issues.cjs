'use strict';

const CLOSING_KEYWORDS = /(?:close[sd]?|fix(?:e[sd])?|resolve[sd]?)\s*:?\s*#(\d+)/gi;

/**
 * Remove do corpo do PR tudo o que o Markdown trata como código.
 *
 * Assim, exemplos como `Closes #28` não fecham issues por engano. A limpeza é
 * conservadora: se restar dúvida, a menção é ignorada em vez de fechar uma
 * issue.
 *
 * @param {string | null | undefined} body
 * @returns {string}
 */
function stripMarkdownCode(body) {
    let text = String(body ?? '').replace(/\r\n?/g, '\n');

    // Blocos cercados com ``` ou ~~~, com até três espaços de indentação.
    text = text.replace(
        /^[ \t]{0,3}(`{3,}|~{3,})[^\n]*\n[\s\S]*?^[ \t]{0,3}\1[ \t]*$/gm,
        '',
    );

    // Uma cerca sem fecho consome o resto do documento.
    text = text.replace(/^[ \t]{0,3}(?:`{3,}|~{3,})[^\n]*[\s\S]*$/m, '');

    // Comentários HTML também não devem fechar issues.
    text = text.replace(/<!--[\s\S]*?-->/g, '');

    // Código inline, com uma ou várias crases.
    text = text.replace(/(`+)[\s\S]*?\1/g, '');

    // Blocos de código indentados com quatro espaços ou um tab.
    text = text.replace(/^(?: {4,}|\t).*$/gm, '');

    return text;
}

/**
 * @param {string | null | undefined} body
 * @returns {number[]}
 */
function findClosingIssueNumbers(body) {
    const numbers = new Set();

    for (const match of stripMarkdownCode(body).matchAll(CLOSING_KEYWORDS)) {
        numbers.add(Number(match[1]));
    }

    return [...numbers];
}

module.exports = { findClosingIssueNumbers, stripMarkdownCode };
