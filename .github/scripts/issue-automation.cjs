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

/**
 * Percorre todas as páginas de uma connection GraphQL.
 *
 * @template T
 * @param {(cursor: string | null) => Promise<{ nodes?: T[], pageInfo?: { hasNextPage?: boolean, endCursor?: string | null } } | null | undefined>} fetchPage
 * @returns {Promise<T[]>}
 */
async function collectPaginatedNodes(fetchPage) {
    const nodes = [];
    let cursor = null;

    do {
        const connection = await fetchPage(cursor);

        if (!connection) {
            break;
        }

        nodes.push(...(connection.nodes ?? []));
        cursor = connection.pageInfo?.hasNextPage
            ? (connection.pageInfo.endCursor ?? null)
            : null;
    } while (cursor);

    return nodes;
}

/**
 * Filtra dependências ainda pendentes. Uma dependência fechada como
 * "não planeada" continua a bloquear o aviso.
 *
 * @param {Array<{ number?: number, state?: string | null, stateReason?: string | null }> | null | undefined} dependencies
 * @returns {Array<{ number?: number, state?: string | null, stateReason?: string | null }>}
 */
function pendingDependencies(dependencies) {
    return (Array.isArray(dependencies) ? dependencies : []).filter(
        (dependency) =>
            dependency?.state !== 'CLOSED' ||
            dependency?.stateReason === 'NOT_PLANNED',
    );
}

module.exports = {
    READY_MARKER,
    hasReadyMarker,
    wasReadyNotified,
    collectPaginatedNodes,
    pendingDependencies,
};
