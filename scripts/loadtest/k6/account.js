import http from 'k6/http';
import { check, sleep } from 'k6';
import {
    BASE_URL,
    login,
    params,
    readerEmail,
    readerNumber,
    requestCookies,
} from './common.js';

export const options = {
    scenarios: {
        account_ramp: {
            executor: 'ramping-vus',
            startVUs: 0,
            stages: [
                { duration: '10s', target: 10 },
                { duration: '15s', target: 25 },
                { duration: '15s', target: 40 },
            ],
            gracefulRampDown: '5s',
            exec: 'accountFlow',
        },
    },
    thresholds: {
        checks: ['rate>0.99'],
        http_req_failed: ['rate<0.01'],
        http_req_waiting: ['p(95)<1000'],
        http_req_duration: ['p(95)<2000'],
    },
};

const pages = [
    '/dashboard',
    '/minha-biblioteca',
    '/notas',
    '/cupoes',
    '/profile',
];

let session = null;

export function accountFlow() {
    if (session === null) {
        session = login(readerEmail(readerNumber(__VU)));
    }

    const path = pages[(__VU + __ITER) % pages.length];
    const response = http.get(
        `${BASE_URL}${path}`,
        params(`GET ${path}`, { cookies: requestCookies(session) }),
    );

    check(response, {
        'account page 200': (res) =>
            res.status === 200 &&
            String(res.url).endsWith(path),
    });

    sleep(0.6);
}
