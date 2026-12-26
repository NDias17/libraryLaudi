import MedalCelebration, {
    type CelebrationMedal,
} from '@/Components/Reading/MedalCelebration';
import {
    dismissOnboarding,
    hasLocalDismissal,
    rememberLocalDismissal,
} from '@/lib/onboarding';
import type { PageProps } from '@/types';
import type { PageReadResponse, RhythmState } from '@/types/reading';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    useCallback,
    useEffect,
    useRef,
    useState,
    type CSSProperties,
    type ReactNode,
} from 'react';
import '../../../css/reader-notes.css';
import '../../../css/reader.css';
import { ContinuousView } from '../../reader/ContinuousView';
import {
    ArrowLeftIcon,
    BookOpenIcon,
    ChevronLeftIcon,
    ChevronRightIcon,
    CloseIcon,
    NoteIcon,
    RowsIcon,
    SlidersIcon,
} from '../../reader/icons';
import { NoteEditor } from '../../reader/NoteEditor';
import {
    clearNativeSelection,
    normalizeSelection,
    NOTE_SELECTION_BACKGROUNDS,
    requestJson,
    type NoteColor,
    type NoteRect,
    type ReaderNote,
    type ReaderSelection,
} from '../../reader/notes';
import { NoteToolbar } from '../../reader/NoteToolbar';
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

interface NoteDraft {
    note: ReaderNote | null;
    page: number;
    quote: string;
    position: NoteRect[];
    color: NoteColor;
    body: string;
}

interface NoteResponse {
    note: ReaderNote;
}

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
    pageVisibleUrlTemplate,
    pageReadUrlTemplate,
    rhythm: initialRhythm,
    secondsPerPage,
    medalsUrl,
}: ReaderShowProps) {
    const { auth, onboarding } = usePage<PageProps>().props;
    const reducedMotion = useReducedMotion();
    const availableWidth = useViewportWidth();
    const libraryUrl =
        auth.user && auth.user.role === 'leitor'
            ? route('library.index')
            : route('biblioteca.index');
    const canUseNotes = auth.user !== null && auth.user.role === 'leitor';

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
    const [previewNotice, setPreviewNotice] = useState(false);
    const [bookEndNotice, setBookEndNotice] = useState(false);
    const noteCounts = notes.reduce<Record<number, number>>((counts, note) => {
        counts[note.page] = (counts[note.page] ?? 0) + 1;

        return counts;
    }, {});
    const [selection, setSelectionState] = useState<ReaderSelection | null>(
        null,
    );
    const selectionRef = useRef<ReaderSelection | null>(null);
    const selectionLockRef = useRef(false);
    const setSelection = useCallback((next: ReaderSelection | null) => {
        selectionRef.current = next;
        setSelectionState(next);
    }, []);

    const [selectedColor, setSelectedColor] = useState<NoteColor>('sand');
    const [draft, setDraft] = useState<NoteDraft | null>(null);
    const [savingNote, setSavingNote] = useState(false);
    const [noteError, setNoteError] = useState<string | null>(null);
    const [rhythm, setRhythm] = useState<RhythmState | null>(initialRhythm);
    const [rhythmToast, setRhythmToast] = useState<string | null>(null);
    const [tipsDismissedLocally, setTipsDismissedLocally] = useState(
        () => auth.user === null && hasLocalDismissal('reader-tips'),
    );
    const [tipsHidden, setTipsHidden] = useState(false);
    const tipsDismissed =
        tipsDismissedLocally || onboarding.dismissed.includes('reader-tips');
    const [activityTick, setActivityTick] = useState(0);
    const [celebration, setCelebration] = useState<CelebrationMedal[] | null>(
        null,
    );
    const trackedPages = useRef(new Set<number>());
    const lastTodayCounts = useRef(initialRhythm?.today_counts ?? false);
    const rhythmToastTimer = useRef<number | null>(null);

    const canNote = auth.user !== null && auth.user.role === 'leitor';

    const dismissReaderTips = useCallback(() => {
        setTipsDismissedLocally(true);

        if (auth.user !== null) {
            void dismissOnboarding('reader-tips').catch(() => {
                // A dica fica fechada nesta visita mesmo se a rede falhar.
            });

            return;
        }

        rememberLocalDismissal('reader-tips');
    }, [auth.user]);

    const openNotes = useCallback(() => {
        setSelection(null);
        setDraft(null);
        setNoteError(null);
        clearNativeSelection();
        setNotesOpen(true);
    }, [setSelection]);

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
    const currentPageNotes = notes.filter((note) => note.page === currentPage);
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
            setTipsHidden(true);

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
            setSelection(null);
            setDraft(null);
            setNoteError(null);
            clearNativeSelection();
            setZoom(MIN_ZOOM);
            setOffset({ x: 0, y: 0 });
            setControlsOpen(false);
            replaceUrl(target);
            scrollToPage(target);
        },
        [
            currentPage,
            maxAccessiblePage,
            replaceUrl,
            scrollToPage,
            setSelection,
            setDraft,
            setNoteError,
        ],
    );

    const showPreviewNotice = useCallback(() => {
        if (previewLimited) {
            setPreviewNotice(true);
            setBookEndNotice(false);
        }
    }, [previewLimited]);

    const handleSwipe = useCallback(
        (direction: 'next' | 'prev') => {
            setTipsHidden(true);

            if (selection !== null || draft !== null || zoom > MIN_ZOOM) {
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
            selection,
            draft,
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
        setSelection(null);
        setDraft(null);
        setNoteError(null);
        clearNativeSelection();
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
            setSelection(null);
            setDraft(null);
            setNoteError(null);
            clearNativeSelection();
            setZoom(MIN_ZOOM);
            setOffset({ x: 0, y: 0 });
            replaceUrl(page);
        },
        [currentPage, replaceUrl, setSelection, setDraft, setNoteError],
    );

    useEffect(() => {
        if (!canNote || draft !== null) {
            return;
        }

        const handleSelection = () => {
            if (selectionLockRef.current) {
                return;
            }

            const nextSelection = normalizeSelection(window.getSelection());

            if (nextSelection !== null) {
                setTipsHidden(true);
            }

            setSelection(nextSelection);
            setNoteError(null);
        };

        document.addEventListener('selectionchange', handleSelection);

        return () =>
            document.removeEventListener('selectionchange', handleSelection);
    }, [canNote, draft, setSelection]);

    const openSelectionEditor = () => {
        const current = selectionRef.current;

        if (current === null) {
            return;
        }

        setDraft({
            note: null,
            page: current.page,
            quote: current.text,
            position: current.position,
            color: selectedColor,
            body: '',
        });
        setSelection(null);
        setNoteError(null);
        clearNativeSelection();
    };

    const openNote = (note: ReaderNote) => {
        setDraft({
            note,
            page: note.page,
            quote: note.selected_text ?? '',
            position: note.position ?? [],
            color: note.color,
            body: note.body ?? '',
        });
        setSelection(null);
        setNoteError(null);
        clearNativeSelection();
    };

    const saveNewNote = async (body: string | null) => {
        const current = selectionRef.current;

        if (current === null || savingNote) {
            return;
        }

        setSavingNote(true);
        setNoteError(null);

        try {
            await requestJson<NoteResponse>(
                route('leitor.notas.store', ebook.slug),
                {
                    method: 'POST',
                    body: JSON.stringify({
                        page: current.page,
                        color: selectedColor,
                        selected_text: current.text,
                        position: current.position,
                        body,
                    }),
                },
            );

            setSelection(null);
            clearNativeSelection();
            router.reload({ only: ['notes'] });
        } catch (error) {
            setNoteError(
                error instanceof Error
                    ? error.message
                    : 'Não foi possível guardar a nota.',
            );
        } finally {
            setSavingNote(false);
        }
    };

    const saveDraft = async () => {
        if (draft === null || savingNote) {
            return;
        }

        setSavingNote(true);
        setNoteError(null);

        try {
            if (draft.note !== null) {
                await requestJson<NoteResponse>(
                    route('leitor.notas.update', [ebook.slug, draft.note.id]),
                    {
                        method: 'PATCH',
                        body: JSON.stringify({
                            color: draft.color,
                            body: draft.body.trim() === '' ? null : draft.body,
                        }),
                    },
                );
            } else {
                await requestJson<NoteResponse>(
                    route('leitor.notas.store', ebook.slug),
                    {
                        method: 'POST',
                        body: JSON.stringify({
                            page: draft.page,
                            color: draft.color,
                            selected_text: draft.quote,
                            position: draft.position,
                            body: draft.body.trim() === '' ? null : draft.body,
                        }),
                    },
                );
            }

            setDraft(null);
            setSelection(null);
            clearNativeSelection();
            router.reload({ only: ['notes'] });
        } catch (error) {
            setNoteError(
                error instanceof Error
                    ? error.message
                    : 'Não foi possível guardar a nota.',
            );
        } finally {
            setSavingNote(false);
        }
    };

    const deleteDraft = async () => {
        const note = draft?.note;

        if (!note || savingNote) {
            return;
        }

        if (!window.confirm('Apagar esta nota?')) {
            return;
        }

        setSavingNote(true);
        setNoteError(null);

        try {
            await requestJson<void>(
                route('leitor.notas.destroy', [ebook.slug, note.id]),
                { method: 'DELETE' },
            );

            setDraft(null);
            router.reload({ only: ['notes'] });
        } catch (error) {
            setNoteError(
                error instanceof Error
                    ? error.message
                    : 'Não foi possível apagar a nota.',
            );
        } finally {
            setSavingNote(false);
        }
    };

    useEffect(() => () => clearPageCache(), []);

    useEffect(() => {
        const handleKeyDown = (event: KeyboardEvent) => {
            if (
                controlsOpen ||
                notesOpen ||
                selection !== null ||
                draft !== null
            ) {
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
    }, [controlsOpen, notesOpen, handleSwipe, selection, draft]);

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

    useEffect(() => {
        const resume = () => setActivityTick((tick) => tick + 1);

        document.addEventListener('visibilitychange', resume);
        window.addEventListener('focus', resume);
        window.addEventListener('blur', resume);

        return () => {
            document.removeEventListener('visibilitychange', resume);
            window.removeEventListener('focus', resume);
            window.removeEventListener('blur', resume);
        };
    }, []);

    useEffect(() => {
        if (
            !auth.user ||
            auth.user.role !== 'leitor' ||
            !canRead ||
            initialRhythm === null ||
            document.visibilityState !== 'visible' ||
            !document.hasFocus()
        ) {
            return;
        }

        const page = currentPage;

        if (trackedPages.current.has(page)) {
            return;
        }

        const controller = new AbortController();
        const timers = new Set<number>();

        const wait = (ms: number): Promise<void> =>
            new Promise((resolve, reject) => {
                const timer = window.setTimeout(() => {
                    timers.delete(timer);
                    resolve();
                }, ms);

                timers.add(timer);

                controller.signal.addEventListener(
                    'abort',
                    () => {
                        window.clearTimeout(timer);
                        reject(new DOMException('Aborted', 'AbortError'));
                    },
                    { once: true },
                );
            });

        const markRead = async () => {
            const token = readCsrfToken();

            if (token === '') {
                return;
            }

            const headers = {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': token,
            };

            // Se o servidor ignorar a contagem (página repetida, intervalo
            // mínimo ou marcador em falta), volta a marcar a página como
            // visível e tenta uma vez mais enquanto a página está activa.
            for (let attempt = 0; attempt < 2; attempt++) {
                const visibleResponse = await fetch(
                    pageUrlFor(pageVisibleUrlTemplate, page),
                    {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers,
                        signal: controller.signal,
                    },
                );

                if (!visibleResponse.ok) {
                    throw new Error('visible');
                }

                await wait(secondsPerPage * 1000 + 150);

                const response = await fetch(
                    pageUrlFor(pageReadUrlTemplate, page),
                    {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers,
                        signal: controller.signal,
                    },
                );

                if (!response.ok) {
                    throw new Error('read');
                }

                const state = (await response.json()) as PageReadResponse;

                setRhythm(state);

                if (state.new_medals.length > 0) {
                    setCelebration(state.new_medals);
                }

                if (!state.counted) {
                    if (attempt === 0) {
                        await wait(secondsPerPage * 1000 + 150);

                        continue;
                    }

                    return;
                }

                trackedPages.current.add(page);

                const dayStarted =
                    state.today_counts && !lastTodayCounts.current;

                lastTodayCounts.current = state.today_counts;

                const message = dayStarted
                    ? 'Hoje conta para a sequência.'
                    : `Página contada · ${cappedPagesToday(state)} hoje`;

                setRhythmToast(message);

                if (rhythmToastTimer.current !== null) {
                    window.clearTimeout(rhythmToastTimer.current);
                }

                rhythmToastTimer.current = window.setTimeout(() => {
                    setRhythmToast(null);
                }, 2500);

                return;
            }
        };

        void markRead().catch(() => {
            if (!controller.signal.aborted) {
                setRhythmToast('Ritmo indisponível. A leitura continua.');
            }
        });

        return () => {
            controller.abort();

            timers.forEach((timer) => window.clearTimeout(timer));
            timers.clear();
        };
    }, [
        activityTick,
        auth.user,
        canRead,
        currentPage,
        initialRhythm,
        pageReadUrlTemplate,
        pageVisibleUrlTemplate,
        secondsPerPage,
    ]);

    useEffect(
        () => () => {
            if (rhythmToastTimer.current !== null) {
                window.clearTimeout(rhythmToastTimer.current);
            }
        },
        [],
    );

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

    const selectionStyle = {
        '--reader-selection-background':
            NOTE_SELECTION_BACKGROUNDS[selectedColor],
    } as CSSProperties;

    return (
        <div
            className="reader-root flex h-[100dvh] flex-col overflow-hidden"
            style={selectionStyle}
        >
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

                <p
                    className="font-reader-display min-w-0 flex-1 truncate px-2 text-center text-sm font-semibold sm:text-base"
                    title={ebook.title}
                >
                    {ebook.title}
                </p>

                <div className="flex shrink-0 items-center gap-2">
                    {rhythm !== null && rhythm.current_streak > 0 && (
                        <span
                            className="inline-flex min-h-9 items-center gap-1 rounded-full border border-[var(--reader-sand)] bg-[var(--reader-sand)]/70 px-2 text-[10px] font-bold whitespace-nowrap text-[var(--reader-cocoa)] sm:px-2.5"
                            aria-label={`Sequência de ${rhythm.current_streak} dias. Hoje: ${cappedPagesToday(rhythm)} páginas.`}
                        >
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="1.6"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                                className="h-3 w-3"
                                aria-hidden="true"
                            >
                                <path d="M12.2 3.2c.4 3.3-2.4 4.3-2.4 6.6 0 1.1.7 1.8 1.5 1.8 1.2 0 1.7-1.2 1.4-2.6 2.1 1.3 3.5 3.5 3.5 5.8A5.2 5.2 0 0 1 11 20a5.7 5.7 0 0 1-5.7-5.7c0-4 3.3-6.2 6.9-11.1Z" />
                            </svg>
                            {rhythm.current_streak} dias
                        </span>
                    )}
                    <div
                        className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-[var(--reader-sand)] bg-[var(--reader-sand)] text-[11px] font-bold text-[var(--reader-cocoa)]"
                        aria-label={
                            userName ? `Sessão de ${userName}` : 'Leitor'
                        }
                    >
                        {initials}
                    </div>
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
                                notes={currentPageNotes}
                                onOpenNote={openNote}
                                selectionMode={
                                    selection !== null || draft !== null
                                }
                                pageNoteCount={noteCounts[currentPage] ?? 0}
                                onOpenPageNotes={
                                    canUseNotes ? openNotes : undefined
                                }
                            />

                            {zoom <= MIN_ZOOM &&
                                selection === null &&
                                draft === null && (
                                    <>
                                        {currentPage > 1 && (
                                            <PageNavButton
                                                side="left"
                                                label="Página anterior"
                                                onClick={() =>
                                                    handleSwipe('prev')
                                                }
                                            />
                                        )}
                                        {canGoNext && (
                                            <PageNavButton
                                                side="right"
                                                label="Página seguinte"
                                                onClick={() =>
                                                    handleSwipe('next')
                                                }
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
                            notes={notes}
                            onOpenNote={openNote}
                            selectionMode={selection !== null || draft !== null}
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

                {canRead &&
                    !tipsDismissed &&
                    !tipsHidden &&
                    selection === null &&
                    draft === null &&
                    !controlsOpen &&
                    !notesOpen && (
                        <div className="pointer-events-none absolute inset-x-0 top-3 z-30 flex justify-center px-3">
                            <aside
                                aria-label="Dica do leitor"
                                className="lm-enter pointer-events-auto flex max-w-lg items-start gap-3 rounded-2xl border border-[var(--reader-sand)] bg-[var(--reader-ivory)]/95 px-4 py-3 text-xs text-[var(--reader-ink)] shadow-md backdrop-blur"
                            >
                                <p className="leading-5">
                                    {canUseNotes
                                        ? 'Vira as páginas com as setas do teclado, os botões ou a deslizar. Selecciona texto para guardar uma nota.'
                                        : 'Vira as páginas com os botões ou a deslizar. Usa as setas do teclado ← → para avançar e recuar.'}
                                </p>
                                <button
                                    type="button"
                                    onClick={dismissReaderTips}
                                    aria-label="Fechar dica do leitor"
                                    className="lm-press inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-[var(--reader-cocoa)] hover:bg-[var(--reader-sand)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--reader-cocoa)]"
                                >
                                    <CloseIcon className="h-4 w-4" />
                                </button>
                            </aside>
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
                            className="lm-progress-fill block h-full bg-[var(--reader-cocoa)] transition-[width] duration-300 motion-reduce:transition-none"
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
                                disabled={
                                    selection !== null ||
                                    draft !== null ||
                                    currentPage <= 1
                                }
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
                                disabled={
                                    selection !== null ||
                                    draft !== null ||
                                    !canGoNext
                                }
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
                                disabled={selection !== null || draft !== null}
                                className="inline-flex h-11 shrink-0 items-center gap-2 rounded-full px-2 text-xs font-semibold disabled:opacity-30"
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

            {selection !== null && draft === null && canNote && (
                <NoteToolbar
                    selection={selection}
                    color={selectedColor}
                    onColor={setSelectedColor}
                    onWrite={openSelectionEditor}
                    onMarker={() => {
                        void saveNewNote(null);
                    }}
                    onCancel={() => {
                        setSelection(null);
                        clearNativeSelection();
                    }}
                    onInteractionStart={() => {
                        selectionLockRef.current = true;
                    }}
                    onInteractionEnd={() => {
                        window.setTimeout(() => {
                            selectionLockRef.current = false;
                        }, 0);
                    }}
                />
            )}

            {noteError !== null && draft === null && (
                <p className="reader-note-toast" role="alert">
                    {noteError}
                    <button
                        type="button"
                        onClick={() => setNoteError(null)}
                        aria-label="Fechar aviso"
                    >
                        <CloseIcon className="h-4 w-4" />
                    </button>
                </p>
            )}

            {rhythmToast !== null && draft === null && celebration === null && (
                <p
                    className="reader-note-toast"
                    role="status"
                    aria-live="polite"
                >
                    {rhythmToast}
                </p>
            )}

            <NoteEditor
                open={draft !== null}
                edit={draft !== null && draft.note !== null}
                page={draft?.page ?? currentPage}
                quote={draft?.quote ?? ''}
                color={draft?.color ?? selectedColor}
                body={draft?.body ?? ''}
                saving={savingNote}
                error={noteError}
                reducedMotion={reducedMotion}
                onColor={(color) =>
                    setDraft((current) =>
                        current === null ? current : { ...current, color },
                    )
                }
                onBody={(body) =>
                    setDraft((current) =>
                        current === null ? current : { ...current, body },
                    )
                }
                onSave={() => {
                    void saveDraft();
                }}
                onDelete={() => {
                    void deleteDraft();
                }}
                onClose={() => {
                    setDraft(null);
                    setNoteError(null);
                }}
            />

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

            {celebration !== null && (
                <MedalCelebration
                    medals={celebration}
                    medalsUrl={medalsUrl}
                    onClose={() => setCelebration(null)}
                />
            )}

            <p className="sr-only" aria-live="polite">
                Página {currentPage} de {ebook.pageCount}
            </p>

            <p className="sr-only" aria-live="polite">
                {selection === null
                    ? ''
                    : `${selection.text.split(/\s+/).length} palavras seleccionadas`}
            </p>
        </div>
    );
}

function readCsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

function cappedPagesToday(state: {
    pages_today: number;
    pages_target: number;
}): string {
    if (state.pages_today > state.pages_target) {
        return `${state.pages_target}+ de ${state.pages_target}`;
    }

    return `${state.pages_today} de ${state.pages_target}`;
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
