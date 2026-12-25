import { TextLayer } from 'pdfjs-dist';
import { useEffect, useRef, useState } from 'react';
import { NoteIcon } from './icons';
import { NoteLayer } from './NoteLayer';
import type { ReaderNote } from './notes';
import { prefetchPage } from './pageCache';
import { PageErrorCard, PageSkeleton } from './ReaderStates';
import { usePdfPage } from './usePdfPage';

interface PdfPageCanvasProps {
    pageUrl: string;
    pageNumber: number;
    pageWidth: number;
    pageHeight: number;
    availableWidth: number;
    nextPageUrl?: string | null;
    libraryUrl: string;
    zoom: number;
    notes: ReaderNote[];
    onOpenNote: (note: ReaderNote) => void;
    pageNoteCount?: number;
    onOpenPageNotes?: () => void;
}

export function PdfPageCanvas({
    pageUrl,
    pageNumber,
    pageWidth,
    pageHeight,
    availableWidth,
    nextPageUrl,
    libraryUrl,
    zoom,
    notes,
    onOpenNote,
    pageNoteCount = 0,
    onOpenPageNotes,
}: PdfPageCanvasProps) {
    const canvasRef = useRef<HTMLCanvasElement | null>(null);
    const textLayerRef = useRef<HTMLDivElement | null>(null);
    const prefetchedRef = useRef(false);
    const [renderError, setRenderError] = useState<string | null>(null);
    const [renderedKey, setRenderedKey] = useState<string | null>(null);
    const { loading, error, page, viewport, textContent, reload } = usePdfPage(
        pageUrl,
        pageNumber,
        availableWidth,
    );

    const placeholderWidth = availableWidth;
    const placeholderHeight = Math.max(
        1,
        Math.round((availableWidth * pageHeight) / pageWidth),
    );

    useEffect(() => {
        if (!page || !viewport || !canvasRef.current) {
            return;
        }

        let cancelled = false;
        const canvas = canvasRef.current;
        const pixelRatio = window.devicePixelRatio || 1;
        const renderKey = `${pageNumber}:${viewport.width.toFixed(2)}x${viewport.height.toFixed(2)}`;

        canvas.width = Math.floor(viewport.width * pixelRatio);
        canvas.height = Math.floor(viewport.height * pixelRatio);
        canvas.style.width = `${viewport.width}px`;
        canvas.style.height = `${viewport.height}px`;

        setRenderError(null);

        const task = page.render({
            canvas,
            viewport,
            transform:
                pixelRatio === 1
                    ? undefined
                    : [pixelRatio, 0, 0, pixelRatio, 0, 0],
        });

        task.promise
            .then(() => {
                if (cancelled) {
                    return;
                }

                setRenderedKey(renderKey);

                if (nextPageUrl && !prefetchedRef.current) {
                    prefetchedRef.current = true;
                    prefetchPage(nextPageUrl);
                }
            })
            .catch((reason: unknown) => {
                if (cancelled) {
                    return;
                }

                setRenderedKey(renderKey);

                if (
                    reason instanceof Error &&
                    reason.name === 'RenderingCancelledException'
                ) {
                    return;
                }

                setRenderError('Não foi possível desenhar esta página.');
            });

        return () => {
            cancelled = true;
            task.cancel();
        };
    }, [page, viewport, nextPageUrl, pageNumber]);

    useEffect(() => {
        if (!page || !viewport || !textLayerRef.current) {
            return;
        }

        const container = textLayerRef.current;

        container.replaceChildren();
        container.style.setProperty(
            '--total-scale-factor',
            String(viewport.scale * (viewport.userUnit || 1)),
        );
        container.style.setProperty('--scale-round-x', '1px');
        container.style.setProperty('--scale-round-y', '1px');

        const textLayer = new TextLayer({
            textContentSource: textContent ?? page.streamTextContent(),
            container,
            viewport,
        });

        textLayer.render().catch(() => undefined);

        return () => {
            textLayer.cancel();
            container.replaceChildren();
        };
    }, [page, viewport, textContent]);

    const retry = () => {
        setRenderError(null);
        setRenderedKey(null);
        prefetchedRef.current = false;
        reload();
    };

    const renderKey = viewport
        ? `${pageNumber}:${viewport.width.toFixed(2)}x${viewport.height.toFixed(2)}`
        : null;
    const rendering = renderKey !== null && renderedKey !== renderKey;

    if (loading) {
        return (
            <PageSkeleton
                width={placeholderWidth}
                height={placeholderHeight}
                label={`A carregar página ${pageNumber}`}
            />
        );
    }

    if (error) {
        return (
            <PageErrorCard
                error={error}
                width={placeholderWidth}
                height={placeholderHeight}
                onRetry={retry}
                libraryUrl={libraryUrl}
            />
        );
    }

    if (renderError) {
        return (
            <PageErrorCard
                error={{ kind: 'unknown', message: renderError }}
                width={placeholderWidth}
                height={placeholderHeight}
                onRetry={retry}
                libraryUrl={libraryUrl}
            />
        );
    }

    if (!viewport) {
        return (
            <PageSkeleton
                width={placeholderWidth}
                height={placeholderHeight}
                label={`Página ${pageNumber} indisponível`}
            />
        );
    }

    return (
        <div
            className="relative"
            style={{ width: viewport.width, height: viewport.height }}
        >
            <div
                className="reader-page-sheet"
                style={{ width: viewport.width, height: viewport.height }}
                role="document"
                aria-label={`Página ${pageNumber}`}
                data-page-number={pageNumber}
            >
                <canvas ref={canvasRef} aria-hidden="true" />
                <div ref={textLayerRef} className="reader-text-layer" />
                <NoteLayer notes={notes} zoom={zoom} onOpen={onOpenNote} />
            </div>

            {pageNoteCount > 0 && onOpenPageNotes !== undefined && (
                <button
                    type="button"
                    onClick={onOpenPageNotes}
                    className="absolute top-2 right-2 z-10 inline-flex min-h-9 items-center gap-1 rounded-full border border-[var(--reader-cocoa)] bg-[var(--reader-ivory)]/95 px-2.5 text-[10px] font-semibold text-[var(--reader-cocoa)] shadow-sm"
                    aria-label={`Nota${pageNoteCount > 1 ? ` (${pageNoteCount})` : ''}: abrir as notas desta página`}
                >
                    <NoteIcon className="h-3.5 w-3.5" />
                    Nota{pageNoteCount > 1 ? ` (${pageNoteCount})` : ''}
                </button>
            )}

            {rendering && (
                <div className="pointer-events-none absolute inset-0 bg-[var(--reader-sand)]">
                    <PageSkeleton
                        width={viewport.width}
                        height={viewport.height}
                        label={`A preparar a página ${pageNumber}`}
                    />
                </div>
            )}
        </div>
    );
}
