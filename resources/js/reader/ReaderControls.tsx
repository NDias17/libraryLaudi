import { useEffect, useRef } from 'react';
import { CloseIcon, ExpandIcon, MinusIcon, PlusIcon } from './icons';
import { MAX_ZOOM, MIN_ZOOM, clamp } from './types';

interface ReaderControlsProps {
    open: boolean;
    onClose: () => void;
    currentPage: number;
    pageCount: number;
    maxAccessiblePage: number;
    onGoToPage: (page: number) => void;
    zoom: number;
    onZoomChange: (zoom: number) => void;
    reducedMotion?: boolean;
}

export function ReaderControls({
    open,
    onClose,
    currentPage,
    pageCount,
    maxAccessiblePage,
    onGoToPage,
    zoom,
    onZoomChange,
    reducedMotion = false,
}: ReaderControlsProps) {
    const closeRef = useRef<HTMLButtonElement | null>(null);
    const previousFocusRef = useRef<HTMLElement | null>(null);
    const onCloseRef = useRef(onClose);

    useEffect(() => {
        onCloseRef.current = onClose;
    }, [onClose]);

    useEffect(() => {
        if (!open) {
            return;
        }

        previousFocusRef.current =
            document.activeElement instanceof HTMLElement
                ? document.activeElement
                : null;
        closeRef.current?.focus();

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onCloseRef.current();
            }
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => {
            window.removeEventListener('keydown', handleKeyDown);

            const previous = previousFocusRef.current;
            previousFocusRef.current = null;

            if (previous !== null && document.contains(previous)) {
                previous.focus();
            }
        };
    }, [open]);

    if (!open) {
        return null;
    }

    return (
        <section
            role="dialog"
            aria-label="Controlos de leitura"
            className={`reader-popover reader-popover--controls ${
                reducedMotion ? '' : 'lm-dialog-enter'
            }`}
        >
            <div className="reader-popover__head">
                <strong className="reader-popover__title">Controlos</strong>
                <button
                    ref={closeRef}
                    type="button"
                    onClick={onClose}
                    className="reader-popover__close"
                    aria-label="Fechar"
                    title="Fechar"
                >
                    <CloseIcon className="h-5 w-5" />
                </button>
            </div>

            <div className="reader-controls__jump">
                <button
                    type="button"
                    className="reader-pill-soft"
                    onClick={() => onGoToPage(1)}
                >
                    Início
                </button>
                <button
                    type="button"
                    className="reader-pill-soft"
                    onClick={() => onGoToPage(currentPage)}
                >
                    Actual
                </button>
                <button
                    type="button"
                    className="reader-pill-soft"
                    onClick={() => onGoToPage(maxAccessiblePage)}
                >
                    Fim: {maxAccessiblePage}
                </button>
            </div>

            <div className="reader-controls__zoom">
                <button
                    type="button"
                    onClick={() =>
                        onZoomChange(clamp(zoom - 0.25, MIN_ZOOM, MAX_ZOOM))
                    }
                    disabled={zoom <= MIN_ZOOM}
                    className="reader-icon-soft"
                    aria-label="Reduzir"
                    title="Reduzir"
                >
                    <MinusIcon className="h-5 w-5" />
                </button>
                <button
                    type="button"
                    onClick={() => onZoomChange(MIN_ZOOM)}
                    className="reader-pill-outline"
                >
                    <ExpandIcon className="h-5 w-5" />
                    Ajustar
                </button>
                <button
                    type="button"
                    onClick={() =>
                        onZoomChange(clamp(zoom + 0.25, MIN_ZOOM, MAX_ZOOM))
                    }
                    disabled={zoom >= MAX_ZOOM}
                    className="reader-icon-soft"
                    aria-label="Ampliar"
                    title="Ampliar"
                >
                    <PlusIcon className="h-5 w-5" />
                </button>
            </div>

            {maxAccessiblePage < pageCount && (
                <span className="sr-only">
                    Pré-visualização até à página {maxAccessiblePage} de{' '}
                    {pageCount}.
                </span>
            )}
        </section>
    );
}
