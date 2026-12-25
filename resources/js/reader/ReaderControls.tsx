import { Link } from '@inertiajs/react';
import { useEffect, useRef, type ReactNode } from 'react';
import {
    BookOpenIcon,
    CloseIcon,
    LockIcon,
    MinusIcon,
    PlusIcon,
    ResetIcon,
    RowsIcon,
} from './icons';
import { clamp, MAX_ZOOM, MIN_ZOOM, type ReaderView } from './types';

interface ReaderControlsProps {
    open: boolean;
    onClose: () => void;
    view: ReaderView;
    onViewChange: (view: ReaderView) => void;
    currentPage: number;
    pageCount: number;
    maxAccessiblePage: number;
    onGoToPage: (page: number) => void;
    zoom: number;
    onZoomChange: (zoom: number) => void;
    libraryUrl: string;
    reducedMotion: boolean;
}

export function ReaderControls({
    open,
    onClose,
    view,
    onViewChange,
    currentPage,
    pageCount,
    maxAccessiblePage,
    onGoToPage,
    zoom,
    onZoomChange,
    libraryUrl,
    reducedMotion,
}: ReaderControlsProps) {
    const closeRef = useRef<HTMLButtonElement | null>(null);

    useEffect(() => {
        if (!open) {
            return;
        }

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };

        window.addEventListener('keydown', handleKeyDown);
        closeRef.current?.focus();

        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [open, onClose]);

    if (!open) {
        return null;
    }

    const pageNumbers = Array.from(
        { length: Math.max(maxAccessiblePage, 1) },
        (_, index) => index + 1,
    );
    const zoomPercent = Math.round(zoom * 100);

    return (
        <>
            <div
                className="fixed inset-0 z-40 bg-[var(--color-ameixa)]/30"
                onClick={onClose}
                aria-hidden="true"
            />
            <section
                role="dialog"
                aria-modal="true"
                aria-labelledby="reader-controls-title"
                className={`fixed inset-x-0 bottom-0 z-50 max-h-[86dvh] overflow-y-auto rounded-t-xl border-t border-[var(--reader-hud-border)] bg-[var(--reader-sand)] px-5 pt-4 pb-[max(1.25rem,env(safe-area-inset-bottom))] text-[var(--reader-ink)] shadow-[0_-8px_30px_rgba(42,28,19,0.08)] ${
                    reducedMotion ? '' : 'reader-sheet-enter'
                }`}
            >
                <div className="mx-auto w-full max-w-xl">
                    <div className="flex items-center justify-between gap-4">
                        <h2
                            id="reader-controls-title"
                            className="font-reader-display text-2xl"
                        >
                            Controlos
                        </h2>
                        <button
                            ref={closeRef}
                            type="button"
                            onClick={onClose}
                            className="inline-flex h-11 w-11 items-center justify-center rounded-full border border-[var(--reader-cocoa)] text-[var(--reader-cocoa)]"
                            aria-label="Fechar controlos"
                        >
                            <CloseIcon className="h-5 w-5" />
                        </button>
                    </div>

                    <div className="mt-5">
                        <p className="text-[11px] font-bold tracking-[0.12em] uppercase">
                            Modalidade
                        </p>
                        <div className="mt-2 grid grid-cols-2 gap-2">
                            <ViewButton
                                active={view === 'paged'}
                                icon={<BookOpenIcon className="h-4 w-4" />}
                                label="Página a página"
                                onClick={() => onViewChange('paged')}
                            />
                            <ViewButton
                                active={view === 'continuous'}
                                icon={<RowsIcon className="h-4 w-4" />}
                                label="Contínua"
                                onClick={() => onViewChange('continuous')}
                            />
                        </div>
                    </div>

                    <div className="mt-5">
                        <div className="flex items-baseline justify-between gap-3">
                            <p className="text-[11px] font-bold tracking-[0.12em] uppercase">
                                Saltar para página
                            </p>
                            <p className="font-reader-display text-sm">
                                Pág. {currentPage} / {pageCount}
                            </p>
                        </div>

                        <input
                            type="range"
                            min={1}
                            max={Math.max(maxAccessiblePage, 1)}
                            value={currentPage}
                            onChange={(event) =>
                                onGoToPage(Number(event.target.value))
                            }
                            aria-label="Página"
                            className="mt-3 h-11 w-full accent-[var(--reader-cocoa)]"
                        />

                        <div className="mt-1 grid grid-cols-3 gap-2">
                            <QuickPage
                                label="01"
                                active={currentPage === 1}
                                onClick={() => onGoToPage(1)}
                            />
                            <QuickPage
                                label="Actual"
                                active
                                onClick={() => onGoToPage(currentPage)}
                            />
                            <QuickPage
                                label={String(maxAccessiblePage).padStart(
                                    2,
                                    '0',
                                )}
                                active={currentPage === maxAccessiblePage}
                                onClick={() => onGoToPage(maxAccessiblePage)}
                            />
                        </div>

                        <div className="mt-3 grid max-h-40 grid-cols-7 gap-1.5 overflow-y-auto pr-1">
                            {pageNumbers.map((number) => (
                                <button
                                    key={number}
                                    type="button"
                                    onClick={() => onGoToPage(number)}
                                    aria-current={
                                        number === currentPage
                                            ? 'page'
                                            : undefined
                                    }
                                    className={`h-11 rounded-full text-sm font-semibold ${
                                        number === currentPage
                                            ? 'bg-[var(--reader-cocoa)] text-[var(--reader-ivory)]'
                                            : 'bg-[var(--reader-ivory)] text-[var(--reader-ink)]'
                                    }`}
                                >
                                    {number}
                                </button>
                            ))}
                        </div>

                        {maxAccessiblePage < pageCount && (
                            <p className="mt-3 flex items-start gap-2 text-xs leading-5">
                                <LockIcon className="mt-0.5 h-4 w-4 shrink-0" />
                                Pré-visualização até à página{' '}
                                {maxAccessiblePage} de {pageCount}.
                            </p>
                        )}
                    </div>

                    <div className="mt-5">
                        <p className="text-[11px] font-bold tracking-[0.12em] uppercase">
                            Escala óptica
                        </p>
                        <div className="mt-2 flex items-center gap-2">
                            <button
                                type="button"
                                onClick={() =>
                                    onZoomChange(
                                        clamp(zoom - 0.25, MIN_ZOOM, MAX_ZOOM),
                                    )
                                }
                                disabled={zoom <= MIN_ZOOM}
                                className="inline-flex h-11 w-11 items-center justify-center rounded-full border border-[var(--reader-cocoa)] disabled:opacity-40"
                                aria-label="Reduzir zoom"
                            >
                                <MinusIcon className="h-4 w-4" />
                            </button>
                            <span className="font-reader-display min-w-16 text-center text-lg">
                                {zoomPercent}%
                            </span>
                            <button
                                type="button"
                                onClick={() =>
                                    onZoomChange(
                                        clamp(zoom + 0.25, MIN_ZOOM, MAX_ZOOM),
                                    )
                                }
                                disabled={zoom >= MAX_ZOOM}
                                className="inline-flex h-11 w-11 items-center justify-center rounded-full border border-[var(--reader-cocoa)] disabled:opacity-40"
                                aria-label="Aumentar zoom"
                            >
                                <PlusIcon className="h-4 w-4" />
                            </button>
                            <button
                                type="button"
                                onClick={() => onZoomChange(MIN_ZOOM)}
                                className="ml-2 inline-flex min-h-11 items-center gap-2 rounded-full border border-[var(--reader-cocoa)] px-3 text-sm font-semibold"
                            >
                                <ResetIcon className="h-4 w-4" />
                                Repor
                            </button>
                        </div>
                        <p className="mt-2 text-xs leading-5">
                            Duplo toque alterna ajustar à largura e zoom
                            ampliado.
                        </p>
                    </div>

                    <Link
                        href={libraryUrl}
                        className="mt-6 inline-flex min-h-11 w-full items-center justify-center rounded-full bg-[var(--reader-cocoa)] px-4 text-sm font-semibold text-[var(--reader-ivory)]"
                    >
                        Regressar à Biblioteca
                    </Link>
                </div>
            </section>
        </>
    );
}

function ViewButton({
    active,
    icon,
    label,
    onClick,
}: {
    active: boolean;
    icon: ReactNode;
    label: string;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            className={`inline-flex min-h-11 items-center justify-center gap-2 rounded-full px-3 text-sm font-semibold ${
                active
                    ? 'bg-[var(--reader-cocoa)] text-[var(--reader-ivory)]'
                    : 'border border-[var(--reader-cocoa)] text-[var(--reader-ink)]'
            }`}
        >
            {icon}
            {label}
        </button>
    );
}

function QuickPage({
    label,
    active,
    onClick,
}: {
    label: string;
    active: boolean;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            className={`min-h-11 rounded-full text-sm font-semibold ${
                active
                    ? 'bg-[var(--reader-cocoa)] text-[var(--reader-ivory)]'
                    : 'border border-[var(--reader-cocoa)] text-[var(--reader-ink)]'
            }`}
        >
            {label}
        </button>
    );
}
