import { check, sleep } from 'k6';
import { login, readerEmail, readerNumber } from './common.js';

export const options = {
    scenarios: {
        auth_ramp: {
            executor: 'ramping-vus',
            startVUs: 0,
            stages: [
                { duration: '10s', target: 5 },
                { duration: '15s', target: 10 },
                { duration: '15s', target: 20 },
            ],
            gracefulRampDown: '5s',
            exec: 'authFlow',
        },
    },
    thresholds: {
        checks: ['rate>0.99'],
        http_req_failed: ['rate<0.01'],
        http_req_duration: ['p(95)<1500'],
    },
};

export function authFlow() {
    const session = login(readerEmail(readerNumber(__VU)));

    check(session, {
        'login flow completed': () => session.csrf !== '',
    });

    sleep(2);
}
