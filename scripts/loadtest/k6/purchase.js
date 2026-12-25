import http from 'k6/http';
import { check, sleep } from 'k6';
import { BASE_URL, login, params, requestCookies } from './common.js';

const manifest = JSON.parse(open(__ENV.MANIFEST || './manifest.json'));

export const options = {
    scenarios: {
        purchase_ramp: {
            executor: 'ramping-vus',
            startVUs: 0,
            stages: [
                { duration: '10s', target: 10 },
                { duration: '15s', target: 25 },
                { duration: '15s', target: 40 },
            ],
            gracefulRampDown: '5s',
            exec: 'purchaseFlow',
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
let purchase = null;

export function purchaseFlow() {
    if (session === null) {
        const purchases = manifest.purchases;
        purchase = purchases[(__VU - 1) % purchases.length];
        session = login(purchase.email);
    }

    const cookies = requestCookies(session);
    const detail = http.get(
        `${BASE_URL}/biblioteca/${purchase.ebook_slug}`,
        params('GET detalhe Ebook', { cookies }),
    );
    const purchasePage = http.get(
        `${BASE_URL}/compras/${purchase.purchase_id}`,
        params('GET compra', { cookies }),
    );

    check(detail, { 'ebook detail 200': (res) => res.status === 200 });
    check(purchasePage, {
        'purchase detail 200': (res) =>
            res.status === 200 &&
            String(res.url).includes(`/compras/${purchase.purchase_id}`),
    });

    if (purchase.proof_id !== null) {
        const proof = http.get(
            `${BASE_URL}/compras/${purchase.purchase_id}/comprovativos/${purchase.proof_id}`,
            params('GET comprovativo', { cookies }),
        );

        check(proof, {
            'proof 200': (res) => res.status === 200,
            'proof pdf': (res) =>
                String(res.headers['Content-Type'] || '').includes('pdf'),
        });
    }

    sleep(1.5);
}
