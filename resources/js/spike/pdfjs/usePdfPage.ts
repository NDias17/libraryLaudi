import type { PDFDocumentProxy, PDFPageProxy, PageViewport } from 'pdfjs-dist';
import * as pdfjsLib from 'pdfjs-dist';
import { useCallback, useEffect, useState } from 'react';

pdfjsLib.GlobalWorkerOptions.workerSrc = new URL(
    'pdfjs-dist/build/pdf.worker.min.mjs',
    import.meta.url,
).toString();

type PdfTextContent = Awaited<ReturnType<PDFPageProxy['getTextContent']>>;

export interface PdfLoadMetrics {
    documentMs?: number;
    pageMs?: number;
    textMs?: number;
}

export interface UsePdfPageReturn {
    loading: boolean;
    error: Error | null;
    page: PDFPageProxy | null;
    viewport: PageViewport | null;
    textContent: PdfTextContent | null;
    metrics: PdfLoadMetrics;
    reload: () => void;
}

interface PdfPageState {
    loading: boolean;
    error: Error | null;
    page: PDFPageProxy | null;
    viewport: PageViewport | null;
    textContent: PdfTextContent | null;
    metrics: PdfLoadMetrics;
}

const initialState: PdfPageState = {
    loading: true,
    error: null,
    page: null,
    viewport: null,
    textContent: null,
    metrics: {},
};

const now = (): number =>
    typeof performance === 'undefined' ? Date.now() : performance.now();

/**
 * Carrega a primeira página do PDF servido pela rota `leitor.pagina`.
 *
 * O documento é destruído no cleanup e cada mudança de URL/reload cancela a
 * carga anterior, evitando documentos e tarefas abandonados.
 */
export function usePdfPage(pageUrl: string): UsePdfPageReturn {
    const [state, setState] = useState<PdfPageState>(initialState);
    const [reloadToken, setReloadToken] = useState(0);

    const reload = useCallback(() => {
        setState({ ...initialState, loading: true });
        setReloadToken((token) => token + 1);
    }, []);

    useEffect(() => {
        let cancelled = false;
        let loadingTask: ReturnType<typeof pdfjsLib.getDocument> | null = null;

        const documentStartedAt = now();

        const load = async (): Promise<void> => {
            loadingTask = pdfjsLib.getDocument({ url: pageUrl });
            const document: PDFDocumentProxy = await loadingTask.promise;

            if (cancelled) {
                // O cleanup já destruiu a loading task (e o documento associado).
                return;
            }

            const documentMs = now() - documentStartedAt;

            const pageStartedAt = now();
            const page = await document.getPage(1);
            const pageMs = now() - pageStartedAt;

            if (cancelled) {
                return;
            }

            const baseViewport = page.getViewport({ scale: 1 });
            const availableWidth =
                typeof window === 'undefined'
                    ? baseViewport.width
                    : Math.min(window.innerWidth - 32, 900);
            const scale = Math.min(
                Math.max(availableWidth / baseViewport.width, 0.1),
                2,
            );
            const viewport = page.getViewport({ scale });

            const textStartedAt = now();
            let textContent: PdfTextContent | null = null;
            try {
                textContent = await page.getTextContent();
            } catch {
                // PDFs sem camada de texto continuam a poder ser vistos.
                textContent = null;
            }
            const textMs = now() - textStartedAt;

            if (cancelled) {
                return;
            }

            setState({
                loading: false,
                error: null,
                page,
                viewport,
                textContent,
                metrics: { documentMs, pageMs, textMs },
            });
        };

        load().catch((reason: unknown) => {
            if (cancelled) {
                return;
            }

            setState({
                ...initialState,
                loading: false,
                error:
                    reason instanceof Error
                        ? reason
                        : new Error('Falha ao carregar o documento PDF.'),
            });
        });

        return () => {
            cancelled = true;
            if (loadingTask) {
                void loadingTask.destroy().catch(() => undefined);
            }
        };
    }, [pageUrl, reloadToken]);

    return { ...state, reload };
}
