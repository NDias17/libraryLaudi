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
    requestCookies,
} from './common.js';

export const options = {
    vus: 1,
    iterations: 1,
    thresholds: {
        checks: ['rate>0.99'],
        http_req_failed: ['rate<0.01'],
    },
};

export default function smoke() {
    const readerSession = login(readerEmail(1));
    const readerCookies = requestCookies(readerSession);
    const slug = ebookSlug(1);

    for (const path of ['/minha-biblioteca', '/notas', '/cupoes', '/profile']) {
        const response = http.get(
            `${BASE_URL}${path}`,
            params(`GET ${path}`, { cookies: readerCookies }),
        );
        check(response, {
            [`${path} 200`]: (res) =>
                res.status === 200 && String(res.url).endsWith(path),
        });
    }

    const reader = http.get(
        `${BASE_URL}/leitor/${slug}/3`,
        params('GET leitor', { cookies: readerCookies }),
    );
    check(reader, {
        'leitor 200': (res) =>
            res.status === 200 && String(res.url).includes(`/leitor/${slug}/3`),
    });

    const page = http.get(
        `${BASE_URL}/leitor/${slug}/paginas/3`,
        params('GET página PDF', { cookies: readerCookies }),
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
        readerCookies,
    );
    check(visible, {
        'visível 204': (res) => res.status === 204,
    });

    const progress = postJson(
        'POST progresso',
        `${BASE_URL}/leitor/${slug}/progresso`,
        { page: 3 },
        readerSession.csrf,
        readerCookies,
    );
    check(progress, { 'progresso 200': (res) => res.status === 200 });

    const adminSession = login('loadtest-admin@example.test');
    const adminCookies = requestCookies(adminSession);
    check(adminSession, { 'admin login': () => adminSession.csrf !== '' });

    for (const path of ['/painel', '/painel/ebooks', '/painel/purchases']) {
        const response = http.get(
            `${BASE_URL}${path}`,
            params(`GET ${path}`, { cookies: adminCookies }),
        );
        check(response, {
            [`${path} 200`]: (res) =>
                res.status === 200 && String(res.url).endsWith(path),
        });
    }
}
