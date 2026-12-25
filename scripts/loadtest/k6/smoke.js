import http from 'k6/http';
import { check } from 'k6';
import {
    BASE_URL,
    ebookSlug,
    login,
    params,
    postEmpty,
    postJson,
    readerEmail,
} from './common.js';

export const options = {
    vus: 1,
    iterations: 1,
};

export default function smoke() {
    const readerSession = login(readerEmail(1));
    const slug = ebookSlug(1);

    for (const path of ['/minha-biblioteca', '/notas', '/cupoes', '/profile']) {
        const response = http.get(`${BASE_URL}${path}`, params(`GET ${path}`));
        check(response, { [`${path} 200`]: (res) => res.status === 200 });
    }

    const reader = http.get(`${BASE_URL}/leitor/${slug}/3`, params('GET leitor'));
    check(reader, { 'leitor 200': (res) => res.status === 200 });

    const page = http.get(
        `${BASE_URL}/leitor/${slug}/paginas/3`,
        params('GET página PDF'),
    );
    check(page, {
        'página 200': (res) => res.status === 200,
        'página PDF': (res) =>
            String(res.headers['Content-Type'] || '').includes('pdf'),
    });

    const visible = postEmpty(
        'POST visível',
        `${BASE_URL}/leitor/${slug}/paginas/3/visivel`,
        readerSession.csrf,
    );
    check(visible, { 'visível 204': (res) => res.status === 204 });

    const progress = postJson(
        'POST progresso',
        `${BASE_URL}/leitor/${slug}/progresso`,
        { page: 3 },
        readerSession.csrf,
    );
    check(progress, { 'progresso 200': (res) => res.status === 200 });

    const adminSession = login('loadtest-admin@example.test');
    check(adminSession, { 'admin login': () => adminSession.csrf !== '' });

    for (const path of ['/painel', '/painel/ebooks', '/painel/purchases']) {
        const response = http.get(`${BASE_URL}${path}`, params(`GET ${path}`));
        check(response, { [`${path} 200`]: (res) => res.status === 200 });
    }
}
