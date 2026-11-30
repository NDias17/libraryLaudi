const MAX_CACHED_PAGES = 3;

const cache = new Map<string, ArrayBuffer>();
const inFlight = new Set<string>();
let generation = 0;

export function takePage(url: string): ArrayBuffer | null {
    const data = cache.get(url) ?? null;

    if (data !== null) {
        cache.delete(url);
    }

    return data;
}

/**
 * Descarrega a página seguinte sem a entregar ao PDF.js.
 *
 * A rota da #26 responde com `no-store`, por isso o cache do browser não
 * guardaria a resposta. Guardamos os bytes em memória e só os consumimos
 * quando o utilizador navega para essa página.
 */
export function prefetchPage(url: string): void {
    if (cache.has(url) || inFlight.has(url)) {
        return;
    }

    const requestGeneration = generation;
    inFlight.add(url);

    void fetch(url, {
        credentials: 'same-origin',
        headers: { Accept: 'application/pdf' },
    })
        .then((response) => {
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            return response.arrayBuffer();
        })
        .then((buffer) => {
            if (requestGeneration !== generation) {
                return;
            }

            cache.set(url, buffer);

            while (cache.size > MAX_CACHED_PAGES) {
                const oldest = cache.keys().next().value;

                if (oldest === undefined) {
                    break;
                }

                cache.delete(oldest);
            }
        })
        .catch(() => undefined)
        .finally(() => {
            inFlight.delete(url);
        });
}

export function clearPageCache(): void {
    generation += 1;
    cache.clear();
    inFlight.clear();
}
