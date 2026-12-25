import http from 'k6/http';
import { check, sleep } from 'k6';
import { BASE_URL, params } from './common.js';

export const options = {
    scenarios: {
        public_ramp: {
            executor: 'ramping-vus',
            startVUs: 0,
            stages: [
                { duration: '10s', target: 10 },
                { duration: '15s', target: 25 },
                { duration: '15s', target: 50 },
                { duration: '15s', target: 80 },
            ],
            gracefulRampDown: '5s',
            exec: 'publicFlow',
        },
    },
    thresholds: {
        checks: ['rate>0.99'],
        http_req_failed: ['rate<0.01'],
        http_req_waiting: ['p(95)<800'],
        http_req_duration: ['p(95)<1500'],
    },
};

const paths = [
    '/',
    '/biblioteca',
    '/biblioteca/loadtest-ebook-001',
    '/termos',
    '/privacidade',
];

export function publicFlow() {
    const path = paths[(__VU + __ITER) % paths.length];
    const response = http.get(`${BASE_URL}${path}`, params(`GET ${path}`));

    check(response, {
        'public 200': (res) => res.status === 200,
    });

    sleep(0.8);
}
