import http from 'k6/http';
import { check } from 'k6';

export const BASE_URL = (__ENV.BASE_URL || 'https://lib.laudimaison.app').replace(
    /\/$/,
    '',
);
export const PASSWORD = __ENV.LOADTEST_PASSWORD || 'LoadTest!2026';
export const USER_AGENT = 'LaudiLoadTest/1.0';

export function readerEmail(index) {
    const n = ((index - 1) % 500) + 1;
    return `loadtest-reader-${String(n).padStart(3, '0')}@example.test`;
}

export function readerNumber(vu) {
    return ((vu - 1) % 500) + 1;
}

export function ebookNumber(readerNumberValue) {
    return ((readerNumberValue - 1) % 100) + 1;
}

export function ebookSlug(readerNumberValue) {
    return `loadtest-ebook-${String(ebookNumber(readerNumberValue)).padStart(3, '0')}`;
}

export function params(name, extra = {}) {
    const headers = Object.assign(
        { 'User-Agent': USER_AGENT },
        extra.headers || {},
    );

    return Object.assign({}, extra, {
        headers,
        tags: Object.assign({ name }, extra.tags || {}),
    });
}

export function csrfFromHtml(html) {
    const match = /<meta\s+name="csrf-token"\s+content="([^"]+)"/i.exec(
        html || '',
    );

    return match ? match[1] : '';
}

/**
 * Faz login através do formulário web normal (não Livewire) e devolve o token
 * CSRF actualizado da sessão autenticada. Cada VU tem o seu cookie jar.
 */
export function login(email, password = PASSWORD) {
    const jar = http.cookieJar();
    jar.clear(BASE_URL);

    const loginPage = http.get(
        `${BASE_URL}/login`,
        params('GET /login'),
    );
    const token = csrfFromHtml(loginPage.body);

    check(loginPage, {
        'login page 200': (response) => response.status === 200,
        'login page csrf': () => token !== '',
    });

    const loginResponse = http.post(
        `${BASE_URL}/login`,
        { email, password, _token: token },
        params('POST /login', {
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                Accept: 'text/html',
            },
            redirects: 0,
        }),
    );

    check(loginResponse, {
        'login redirect': (response) =>
            response.status === 302 || response.status === 303,
    });

    const dashboard = http.get(
        `${BASE_URL}/dashboard`,
        params('GET /dashboard'),
    );
    const freshToken = csrfFromHtml(dashboard.body) || token;

    check(dashboard, {
        'dashboard after login 200': (response) =>
            response.status === 200 &&
            String(response.url).endsWith('/dashboard'),
    });

    // O k6 limpa o cookie jar entre iterações. Guardamos os cookies da sessão
    // e enviamo-los explicitamente em cada pedido dos cenários com vários
    // passos, para não voltarmos silenciosamente ao estado guest.
    const cookies = {};
    const jarCookies = http.cookieJar().cookiesForURL(BASE_URL);

    Object.keys(jarCookies).forEach((name) => {
        if (jarCookies[name].length > 0) {
            cookies[name] = jarCookies[name][0];
        }
    });

    return { csrf: freshToken, dashboard, cookies };
}

export function requestCookies(session) {
    return session && session.cookies ? session.cookies : {};
}

export function postJson(name, url, payload, csrf, cookies = null) {
    const options = {
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrf,
        },
    };

    if (cookies !== null) {
        options.cookies = cookies;
    }

    return http.post(url, JSON.stringify(payload), params(name, options));
}

export function postEmpty(name, url, csrf, cookies = null) {
    const options = {
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrf,
        },
    };

    if (cookies !== null) {
        options.cookies = cookies;
    }

    return http.post(url, null, params(name, options));
}

export function statusIsOneOf(response, allowed) {
    return allowed.includes(response.status);
}
