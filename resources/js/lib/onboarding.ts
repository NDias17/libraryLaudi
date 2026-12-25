export function readCsrfToken(): string {
    const meta = document.querySelector<HTMLMetaElement>(
        'meta[name="csrf-token"]',
    );

    if (meta?.content) {
        return meta.content;
    }

    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

export async function dismissOnboarding(key: string): Promise<void> {
    const response = await fetch(route('onboarding.dismiss', key), {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': readCsrfToken(),
        },
    });

    if (!response.ok) {
        throw new Error('Não foi possível guardar a preferência.');
    }
}

const LOCAL_PREFIX = 'laudi-onboarding-';

export function hasLocalDismissal(key: string): boolean {
    try {
        return window.localStorage.getItem(`${LOCAL_PREFIX}${key}`) === '1';
    } catch {
        return false;
    }
}

export function rememberLocalDismissal(key: string): void {
    try {
        window.localStorage.setItem(`${LOCAL_PREFIX}${key}`, '1');
    } catch {
        // Sem armazenamento local: a dica fecha só nesta visita.
    }
}
