'use strict';

const READY_MARKER = '<!-- laudi:automacao:pronta -->';

/**
 * Verifica se um comentário já contém a marca persistente de aviso de issue pronta.
 *
 * @param {Array<{ body?: string | null }> | null | undefined} comments
 * @returns {boolean}
 */
function hasReadyMarker(comments) {
    return (
        Array.isArray(comments) &&
        comments.some(
            (comment) =>
                typeof comment?.body === 'string' &&
                comment.body.includes(READY_MARKER),
        )
    );
}

/**
 * Uma issue dependente já foi avisada se tem o label `estado:pronta` ou se
 * algum comentário contém a marca persistente (cobre falhas parciais entre o
 * comentário e a aplicação do label).
 *
 * @param {string[] | null | undefined} labels
 * @param {Array<{ body?: string | null }> | null | undefined} comments
 * @returns {boolean}
 */
function wasReadyNotified(labels, comments) {
    return (
        (Array.isArray(labels) && labels.includes('estado:pronta')) ||
        hasReadyMarker(comments)
    );
}

module.exports = { READY_MARKER, hasReadyMarker, wasReadyNotified };
