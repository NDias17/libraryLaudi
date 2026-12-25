import http from 'k6/http';
import { check, sleep } from 'k6';
import { BASE_URL, login, params, requestCookies } from './common.js';

export const options = {
    scenarios: {
        admin_ramp: {
            executor: 'ramping-vus',
            startVUs: 0,
            stages: [
                { duration: '10s', target: 5 },
                { duration: '15s', target: 10 },
                { duration: '15s', target: 20 },
            ],
            gracefulRampDown: '5s',
            exec: 'adminFlow',
        },
    },
    thresholds: {
        checks: ['rate>0.99'],
        http_req_failed: ['rate<0.01'],
        http_req_waiting: ['p(95)<1500'],
        http_req_duration: ['p(95)<3000'],
    },
};

const pages = [
    '/painel',
    '/painel/ebooks',
    '/painel/purchases',
    '/painel/reviews',
];

let session = null;

export function adminFlow() {
    if (session === null) {
        session = login('loadtest-admin@example.test');
    }

    const path = pages[(__VU + __ITER) % pages.length];
    const response = http.get(
        `${BASE_URL}${path}`,
        params(`GET ${path}`, { cookies: requestCookies(session) }),
    );

    check(response, {
        'admin page 200': (res) =>
            res.status === 200 &&
            String(res.url).endsWith(path),
    });

    sleep(1);
}
