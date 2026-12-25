import http from 'k6/http';
import { check, sleep } from 'k6';
import {
    BASE_URL,
    ebookSlug,
    login,
    params,
    postEmpty,
    postJson,
    readerEmail,
    readerNumber,
    requestCookies,
} from './common.js';

export const options = {
    scenarios: {
        reader_ramp: {
            executor: 'ramping-vus',
            startVUs: 0,
            stages: [
                { duration: '15s', target: 10 },
                { duration: '20s', target: 25 },
                { duration: '20s', target: 40 },
            ],
            gracefulRampDown: '5s',
            exec: 'readerFlow',
        },
    },
    thresholds: {
        checks: ['rate>0.99'],
        http_req_failed: ['rate<0.01'],
        http_req_waiting: ['p(95)<1000'],
        http_req_duration: ['p(95)<2000'],
    },
};

let session = null;
let slug = null;

export function readerFlow() {
    const n = readerNumber(__VU);

    if (session === null) {
        session = login(readerEmail(n));
        slug = ebookSlug(n);
    }

    const page = (__ITER % 15) + 1;
    const cookies = requestCookies(session);

    const screen = http.get(
        `${BASE_URL}/leitor/${slug}/${page}`,
        params('GET leitor ecrã', { cookies }),
    );
    const pageResponse = http.get(
        `${BASE_URL}/leitor/${slug}/paginas/${page}`,
        params('GET leitor página PDF', { cookies }),
    );
    const visible = postEmpty(
        'POST leitor visível',
        `${BASE_URL}/leitor/${slug}/paginas/${page}/visivel`,
        session.csrf,
        cookies,
    );
    const progress = postJson(
        'POST leitor progresso',
        `${BASE_URL}/leitor/${slug}/progresso`,
        { page },
        session.csrf,
        cookies,
    );

    check(screen, {
        'reader screen 200': (res) =>
            res.status === 200 &&
            String(res.url).includes(`/leitor/${slug}/${page}`),
    });
    check(pageResponse, {
        'reader page 200': (res) => res.status === 200,
        'reader page pdf': (res) =>
            String(res.headers['Content-Type'] || '').includes('pdf'),
    });
    check(visible, {
        'reader visible 204': (res) => res.status === 204,
    });
    check(progress, { 'reader progress 200': (res) => res.status === 200 });

    // O registo de página lida exige o tempo mínimo configurado (5 s por omissão).
    sleep(5.2);

    const read = postJson(
        'POST leitor lida',
        `${BASE_URL}/leitor/${slug}/paginas/${page}/lida`,
        {},
        session.csrf,
        cookies,
    );
    check(read, { 'reader read 200': (res) => res.status === 200 });
}
