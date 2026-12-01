import type { PDFDocumentProxy, PDFPageProxy, PageViewport } from 'pdfjs-dist';
import * as pdfjsLib from 'pdfjs-dist';
import { useCallback, useEffect, useState } from 'react';
import { takePage } from './pageCache';

pdfjsLib.GlobalWorkerOptions.workerSrc = new URL(
    'pdfjs-dist/build/pdf.worker.min.mjs',
    import.meta.url,
).toString();

type PdfTextContent = Awaited<ReturnType<PDFPageProxy['getTextContent']>>;

export type PdfPageErrorKind = 'access' | 'not-found' | 'network' | 'unknown';

export interface PdfPageError {
    kind: PdfPageErrorKind;
    message: string;
}

export interface PdfPageState {
    loading: boolean;
    error: PdfPageError | null;
    page: PDFPageProxy | null;
    viewport: PageViewport | null;
    textContent: PdfTextContent | null;
}

const initialState: PdfPageState = {
    loading: true,
    error: null,
    page: null,
    viewport: null,
    textContent: null,
};

const errorFrom = (reason: unknown): PdfPageError => {
    const status =
        typeof reason === 'object' && reason !== null && 'status' in reason
            ? Number((reason as { status?: unknown }).status)
            : undefined;

    if (status === 403) {
        return {
            kind: 'access',
            message: 'Não tem acesso a esta página.',
        };
    }

    if (status === 404) {
        return {
            kind: 'not-found',
            message: 'Esta página não está disponível.',
        };
    }

    return {
        kind: reason instanceof Error ? 'network' : 'unknown',
        message:
            reason instanceof Error
                ? reason.message
                : 'Não foi possível carregar a página.',
    };
};

/**
 * Carrega uma página individual e adapta-a à largura disponível.
 *
 * A página é destruída no cleanup; se existir uma cópia pré-carregada em
 * memória, o PDF.js recebe os bytes em vez de voltar a pedir a URL.
 */
export function usePdfPage(
    pageUrl: string | null,
    pageNumber: number,
    availableWidth: number,
): PdfPageState & { reload: () => void } {
    const [state, setState] = useState<PdfPageState>(initialState);
    const [reloadToken, setReloadToken] = useState(0);

    const reload = useCallback(() => {
        setState({ ...initialState, loading: true });
        setReloadToken((token) => token + 1);
    }, []);

    useEffect(() => {
        if (pageUrl === null) {
            return;
        }

        let cancelled = false;
        let loadingTask: ReturnType<typeof pdfjsLib.getDocument> | null = null;

        const load = async (): Promise<void> => {
            const cached = takePage(pageUrl);
            loadingTask = pdfjsLib.getDocument(
                cached ? { data: cached } : { url: pageUrl },
            );

            const document: PDFDocumentProxy = await loadingTask.promise;

            if (cancelled) {
                return;
            }

            const page = await document.getPage(1);

            if (cancelled) {
                return;
            }

            const baseViewport = page.getViewport({ scale: 1 });
            const scale = Math.max(availableWidth, 1) / baseViewport.width;
            const viewport = page.getViewport({ scale });

            let textContent: PdfTextContent | null = null;

            try {
                textContent = await page.getTextContent();
            } catch {
                // PDFs sem camada de texto continuam a poder ser lidos.
                textContent = null;
            }

            if (cancelled) {
                return;
            }

            setState({
                loading: false,
                error: null,
                page,
                viewport,
                textContent,
            });
        };

        load().catch((reason: unknown) => {
            if (cancelled) {
                return;
            }

            setState({
                ...initialState,
                loading: false,
                error: errorFrom(reason),
            });
        });

        return () => {
            cancelled = true;

            if (loadingTask) {
                void loadingTask.destroy().catch(() => undefined);
            }
        };
    }, [pageUrl, pageNumber, availableWidth, reloadToken]);

    const visibleState =
        pageUrl === null ? { ...initialState, loading: false } : state;

    return { ...visibleState, reload };
}
