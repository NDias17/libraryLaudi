import type { PageProps } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import {
    useCallback,
    useEffect,
    useRef,
    useState,
    type ReactNode,
} from 'react';
import '../../../css/reader.css';
import { ContinuousView } from '../../reader/ContinuousView';
import {
    ArrowLeftIcon,
    BookOpenIcon,
    ChevronLeftIcon,
    ChevronRightIcon,
    NoteIcon,
    RowsIcon,
    SlidersIcon,
} from '../../reader/icons';
import { clearPageCache } from '../../reader/pageCache';
import { PagedView } from '../../reader/PagedView';
import { ReaderControls } from '../../reader/ReaderControls';
import { ReaderNotes } from '../../reader/ReaderNotes';
import { AccessPanel, BookEnd } from '../../reader/ReaderStates';
import {
    clamp,
    MAX_ZOOM,
    MIN_ZOOM,
    normalizePageMeta,
    pageMetaFor,
    pageUrlFor,
    type ReaderShowProps,
    type ReaderView,
} from '../../reader/types';
import { useReducedMotion } from '../../reader/useReducedMotion';
import { useViewportWidth } from '../../reader/useViewportWidth';

export default function Show({
    ebook,
    pages,
    notes,
    notesUrl,
    noteStoreUrl,
    initialPage,
    canRead: initialCanRead,
    maxAccessiblePage,
    pageUrlTemplate,
    readerUrlTemplate,
    progressUrl,
}: ReaderShowProps) {
    const { auth } = usePage<PageProps>().props;
    const reducedMotion = useReducedMotion();
    const availableWidth = useViewportWidth();
    const libraryUrl =
        auth.user && auth.user.role === 'leitor'
            ? route('library.index')
            : route('biblioteca.index');
    const canUseNotes = auth.user !== null && auth.user.role === 'leitor';
    const noteCounts = notes.reduce<Record<number, number>>((counts, note) => {
        counts[note.page] = (counts[note.page] ?? 0) + 1;

        return counts;
    }, {});

    const [view, setView] = useState<ReaderView>('paged');
    const [currentPage, setCurrentPage] = useState(() =>
        clamp(initialPage, 1, ebook.pageCount),
    );
    const [canRead, setCanRead] = useState(initialCanRead);
    const [zoom, setZoom] = useState(MIN_ZOOM);
    const [offset, setOffset] = useState({ x: 0, y: 0 });
    const [controlsOpen, setControlsOpen] = useState(false);
    const [notesOpen, setNotesOpen] = useState(false);
    const closeNotes = useCallback(() => setNotesOpen(false), []);
    const openNotes = useCallback(() => setNotesOpen(true), []);
    const [previewNotice, setPreviewNotice] = useState(false);
    const [bookEndNotice, setBookEndNotice] = useState(false);
    const progressPendingPage = useRef<number | null>(null);
    const progressSending = useRef(false);

    const pageUrl = useCallback(
        (page: number) => pageUrlFor(pageUrlTemplate, page),
        [pageUrlTemplate],
    );
    const readerUrl = useCallback(
        (page: number) => pageUrlFor(readerUrlTemplate, page),
        [readerUrlTemplate],
    );

    const displayPages = pages.map(normalizePageMeta);
    const meta = pageMetaFor(pages, currentPage);
    const previewLimited = maxAccessiblePage < ebook.pageCount;
    const atBookEnd = !previewLimited && currentPage >= ebook.pageCount;
    const progressPercent = Math.round(
        (Math.min(currentPage, ebook.pageCount) / ebook.pageCount) * 100,
    );
    const nextPageUrl =
        currentPage < maxAccessiblePage ? pageUrl(currentPage + 1) : null;
    const canGoNext =
        currentPage < maxAccessiblePage ||
        (previewLimited && currentPage === maxAccessiblePage) ||
        atBookEnd;

    const replaceUrl = useCallback(
        (page: number) => {
            window.history.replaceState(
                window.history.state,
                '',
                readerUrl(page),
            );
        },
        [readerUrl],
    );

    const scrollToPage = useCallback(
        (page: number) => {
            if (view !== 'continuous') {
                return;
            }

            window.requestAnimationFrame(() => {
                const container = document.getElementById('reader-scroll');
                const target = document.getElementById(`reader-page-${page}`);

                if (!container || !target) {
                    return;
                }

                const top =
                    target.getBoundingClientRect().top -
                    container.getBoundingClientRect().top +
                    container.scrollTop -
                    8;

                container.scrollTo({
                    top,
                    behavior: reducedMotion ? 'auto' : 'smooth',
                });
            });
        },
        [view, reducedMotion],
    );

    const goToPage = useCallback(
        (page: number) => {
            if (maxAccessiblePage < 1) {
                setCanRead(false);
                setControlsOpen(false);

                return;
            }

            const target = clamp(page, 1, maxAccessiblePage);

            if (target === currentPage) {
                setControlsOpen(false);

                return;
            }

            setCurrentPage(target);
            setCanRead(true);
            setPreviewNotice(false);
            setBookEndNotice(false);
            setZoom(MIN_ZOOM);
            setOffset({ x: 0, y: 0 });
            setControlsOpen(false);
            replaceUrl(target);
            scrollToPage(target);
        },
        [currentPage, maxAccessiblePage, replaceUrl, scrollToPage],
    );

    const showPreviewNotice = useCallback(() => {
        if (previewLimited) {
            setPreviewNotice(true);
            setBookEndNotice(false);
        }
    }, [previewLimited]);

    const handleSwipe = useCallback(
        (direction: 'next' | 'prev') => {
            if (zoom > MIN_ZOOM) {
                return;
            }

            if (direction === 'next') {
                if (currentPage < maxAccessiblePage) {
                    goToPage(currentPage + 1);
                } else if (previewLimited) {
                    showPreviewNotice();
                } else if (atBookEnd) {
                    setBookEndNotice(true);
                }

                return;
            }

            if (currentPage > 1) {
                goToPage(currentPage - 1);
            }
        },
        [
            zoom,
            currentPage,
            maxAccessiblePage,
            previewLimited,
            atBookEnd,
            goToPage,
            showPreviewNotice,
        ],
    );

    const handleViewChange = (nextView: ReaderView) => {
        setView(nextView);
        setZoom(MIN_ZOOM);
        setOffset({ x: 0, y: 0 });
        setPreviewNotice(false);
        setBookEndNotice(false);
        setControlsOpen(false);
    };

    const handleZoomChange = (nextZoom: number) => {
        const bounded = clamp(nextZoom, MIN_ZOOM, MAX_ZOOM);
        setZoom(bounded);

        if (bounded <= MIN_ZOOM) {
            setOffset({ x: 0, y: 0 });
        }
    };

    const handleCurrentPageChange = useCallback(
        (page: number) => {
            if (page === currentPage) {
                return;
            }

            setCurrentPage(page);
            setPreviewNotice(false);
            setBookEndNotice(false);
            setZoom(MIN_ZOOM);
            setOffset({ x: 0, y: 0 });
            replaceUrl(page);
        },
        [currentPage, replaceUrl],
    );

    useEffect(() => () => clearPageCache(), []);

    useEffect(() => {
        const handleKeyDown = (event: KeyboardEvent) => {
            if (controlsOpen) {
                return;
            }

            if (event.key === 'ArrowRight') {
                event.preventDefault();
                handleSwipe('next');
            }

            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                handleSwipe('prev');
            }
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [controlsOpen, handleSwipe]);

    const flushProgress = useCallback(async () => {
        if (progressSending.current) {
            return;
        }

        progressSending.current = true;

        try {
            while (progressPendingPage.current !== null) {
                const token = readCsrfToken();

                if (token === '') {
                    break;
                }

                const page = progressPendingPage.current;
                progressPendingPage.current = null;

                try {
                    await fetch(progressUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        keepalive: true,
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-XSRF-TOKEN': token,
                        },
                        body: JSON.stringify({ page }),
                    });
                } catch {
                    // A falha de rede não bloqueia a leitura; a próxima
                    // navegação volta a tentar.
                }
            }
        } finally {
            progressSending.current = false;
        }
    }, [progressUrl]);

    useEffect(() => {
        if (!auth.user || auth.user.role !== 'leitor' || !canRead) {
            return;
        }

        const delay = currentPage >= ebook.pageCount ? 0 : 1200;
        const timer = window.setTimeout(() => {
            progressPendingPage.current = currentPage;
            void flushProgress();
        }, delay);

        return () => window.clearTimeout(timer);
    }, [auth.user, canRead, currentPage, ebook.pageCount, flushProgress]);

    const userName = auth.user ? auth.user.name : null;
    const initials = userName
        ? userName
              .split(/\s+/)
              .filter(Boolean)
              .slice(0, 2)
              .map((part) => part.charAt(0))
              .join('')
              .toUpperCase()
        : 'LM';

    return (
        <div className="reader-root flex h-[100dvh] flex-col overflow-hidden">
            <Head title={`${ebook.title} — Leitor`} />

            <header className="reader-hud z-30 flex min-h-14 shrink-0 items-center justify-between gap-3 border-b px-3 pt-[max(0.5rem,env(safe-area-inset-top))] pb-2">
                <Link
                    href={libraryUrl}
                    className="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-full px-2 text-sm font-semibold text-[var(--reader-ink)]"
                    aria-label="Regressar à biblioteca"
                >
                    <ArrowLeftIcon className="h-5 w-5" />
                    <span className="hidden sm:inline">Biblioteca</span>
                </Link>

                <p className="shrink-0 text-[10px] font-bold tracking-[0.18em] uppercase">
                    Leitor Ativo
                </p>

                <div
                    className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-[var(--reader-sand)] bg-[var(--reader-sand)] text-[11px] font-bold text-[var(--reader-cocoa)]"
                    aria-label={userName ? `Sessão de ${userName}` : 'Leitor'}
                >
                    {initials}
                </div>
            </header>

            <main className="relative min-h-0 flex-1">
                {canRead ? (
                    view === 'paged' ? (
                        <>
                            <PagedView
                                pageNumber={currentPage}
                                meta={meta}
                                pageUrl={pageUrl(currentPage)}
                                nextPageUrl={nextPageUrl}
                                availableWidth={availableWidth}
                                libraryUrl={libraryUrl}
                                zoom={zoom}
                                offset={offset}
                                onZoomChange={handleZoomChange}
                                onOffsetChange={setOffset}
                                onSwipe={handleSwipe}
                                reducedMotion={reducedMotion}
                                pageNoteCount={noteCounts[currentPage] ?? 0}
                                onOpenPageNotes={
                                    canUseNotes ? openNotes : undefined
                                }
                            />

                            {zoom <= MIN_ZOOM && (
                                <>
                                    {currentPage > 1 && (
                                        <PageNavButton
                                            side="left"
                                            label="Página anterior"
                                            onClick={() => handleSwipe('prev')}
                                        />
                                    )}
                                    {canGoNext && (
                                        <PageNavButton
                                            side="right"
                                            label="Página seguinte"
                                            onClick={() => handleSwipe('next')}
                                        />
                                    )}
                                </>
                            )}

                            {bookEndNotice && atBookEnd && (
                                <div className="absolute inset-x-0 bottom-3 z-30 flex justify-center px-3">
                                    <BookEnd
                                        pageCount={ebook.pageCount}
                                        onRestart={() => {
                                            setBookEndNotice(false);
                                            goToPage(1);
                                        }}
                                        libraryUrl={libraryUrl}
                                    />
                                </div>
                            )}

                            {previewNotice && previewLimited && (
                                <div className="absolute inset-x-0 bottom-3 z-30 flex justify-center px-3">
                                    <AccessPanel
                                        title="Pré-visualização terminada"
                                        message={`Leu até à página ${maxAccessiblePage} de ${ebook.pageCount}. O acesso às restantes páginas não está disponível nesta versão.`}
                                        onPrevious={() => {
                                            setPreviewNotice(false);
                                            goToPage(1);
                                        }}
                                        libraryUrl={libraryUrl}
                                    />
                                </div>
                            )}
                        </>
                    ) : (
                        <ContinuousView
                            pages={displayPages}
                            currentPage={currentPage}
                            pageCount={ebook.pageCount}
                            maxAccessiblePage={maxAccessiblePage}
                            pageUrlFor={pageUrl}
                            availableWidth={availableWidth}
                            libraryUrl={libraryUrl}
                            zoom={zoom}
                            offset={offset}
                            onZoomChange={handleZoomChange}
                            onOffsetChange={setOffset}
                            onCurrentPageChange={handleCurrentPageChange}
                            onGoToPage={goToPage}
                            reducedMotion={reducedMotion}
                            pageNoteCounts={noteCounts}
                            onOpenPageNotes={
                                canUseNotes ? openNotes : undefined
                            }
                        />
                    )
                ) : (
                    <div className="flex h-full items-center justify-center p-5">
                        <AccessPanel
                            title={
                                initialPage > maxAccessiblePage
                                    ? 'Acesso não autorizado'
                                    : 'Página indisponível'
                            }
                            message="Não tem acesso a esta página. Regresse à biblioteca ou reveja as páginas de pré-visualização."
                            onPrevious={
                                maxAccessiblePage >= 1
                                    ? () => goToPage(1)
                                    : undefined
                            }
                            libraryUrl={libraryUrl}
                        />
                    </div>
                )}
            </main>

            {canRead && (
                <>
                    <div
                        className="h-[3px] w-full shrink-0 bg-[var(--reader-sand)]"
                        role="progressbar"
                        aria-label="Progresso de leitura"
                        aria-valuemin={0}
                        aria-valuemax={100}
                        aria-valuenow={progressPercent}
                    >
                        <span
                            className="block h-full bg-[var(--reader-cocoa)] transition-[width] duration-300 motion-reduce:transition-none"
                            style={{ width: `${progressPercent}%` }}
                        />
                    </div>

                    <footer className="reader-hud z-30 flex min-h-16 shrink-0 items-center justify-between gap-2 border-t px-2 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))]">
                        <div className="flex shrink-0 items-center gap-1">
                            <ViewButton
                                active={view === 'paged'}
                                label="Página"
                                icon={<BookOpenIcon className="h-4 w-4" />}
                                onClick={() => handleViewChange('paged')}
                            />
                            <ViewButton
                                active={view === 'continuous'}
                                label="Contínua"
                                icon={<RowsIcon className="h-4 w-4" />}
                                onClick={() => handleViewChange('continuous')}
                            />
                        </div>

                        <div className="flex shrink-0 items-center gap-1">
                            <button
                                type="button"
                                onClick={() => handleSwipe('prev')}
                                disabled={currentPage <= 1}
                                className="inline-flex h-11 w-11 items-center justify-center rounded-full disabled:opacity-30"
                                aria-label="Página anterior"
                            >
                                <ChevronLeftIcon className="h-5 w-5" />
                            </button>
                            <span className="font-reader-display min-w-20 text-center text-xs sm:text-sm">
                                {progressPercent}% · {currentPage}/
                                {ebook.pageCount}
                            </span>
                            <button
                                type="button"
                                onClick={() => handleSwipe('next')}
                                disabled={!canGoNext}
                                className="inline-flex h-11 w-11 items-center justify-center rounded-full disabled:opacity-30"
                                aria-label="Página seguinte"
                            >
                                <ChevronRightIcon className="h-5 w-5" />
                            </button>
                        </div>

                        <div className="flex shrink-0 items-center gap-1">
                            {canUseNotes && (
                                <button
                                    type="button"
                                    onClick={openNotes}
                                    className="inline-flex h-11 shrink-0 items-center gap-2 rounded-full px-2 text-xs font-semibold"
                                    aria-label={`Abrir notas do livro (${notes.length})`}
                                >
                                    <NoteIcon className="h-5 w-5" />
                                    <span className="hidden sm:inline">
                                        Notas
                                    </span>
                                </button>
                            )}
                            <button
                                type="button"
                                onClick={() => setControlsOpen(true)}
                                className="inline-flex h-11 shrink-0 items-center gap-2 rounded-full px-2 text-xs font-semibold"
                                aria-label="Abrir controlos"
                            >
                                <SlidersIcon className="h-5 w-5" />
                                <span className="hidden sm:inline">
                                    Controlos
                                </span>
                            </button>
                        </div>
                    </footer>
                </>
            )}

            <ReaderControls
                open={controlsOpen}
                onClose={() => setControlsOpen(false)}
                view={view}
                onViewChange={handleViewChange}
                currentPage={currentPage}
                pageCount={ebook.pageCount}
                maxAccessiblePage={maxAccessiblePage}
                onGoToPage={goToPage}
                zoom={zoom}
                onZoomChange={handleZoomChange}
                libraryUrl={libraryUrl}
                reducedMotion={reducedMotion}
            />

            {canUseNotes && (
                <ReaderNotes
                    open={notesOpen}
                    onClose={closeNotes}
                    ebook={ebook}
                    currentPage={currentPage}
                    notes={notes}
                    notesUrl={notesUrl}
                    storeUrl={noteStoreUrl}
                    onGoToPage={goToPage}
                    reducedMotion={reducedMotion}
                />
            )}

            <p className="sr-only" aria-live="polite">
                Página {currentPage} de {ebook.pageCount}
            </p>
        </div>
    );
}

function readCsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function ViewButton({
    active,
    label,
    icon,
    onClick,
}: {
    active: boolean;
    label: string;
    icon: ReactNode;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            aria-label={label}
            className={`inline-flex h-11 items-center gap-1.5 rounded-full px-2.5 text-[11px] font-semibold ${
                active
                    ? 'bg-[var(--reader-cocoa)] text-[var(--reader-ivory)]'
                    : 'text-[var(--reader-ink)]'
            }`}
        >
            {icon}
            <span className="hidden sm:inline">{label}</span>
        </button>
    );
}

function PageNavButton({
    side,
    label,
    onClick,
}: {
    side: 'left' | 'right';
    label: string;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-label={label}
            className={`reader-hud absolute top-1/2 z-20 inline-flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border text-[var(--reader-cocoa)] shadow-sm ${
                side === 'left' ? 'left-2' : 'right-2'
            }`}
        >
            {side === 'left' ? (
                <ChevronLeftIcon className="h-5 w-5" />
            ) : (
                <ChevronRightIcon className="h-5 w-5" />
            )}
        </button>
    );
}
