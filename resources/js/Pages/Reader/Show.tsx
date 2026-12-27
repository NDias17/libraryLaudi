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
} from 'react';
import '../../../css/reader-notes.css';
import '../../../css/reader.css';
import { ContinuousView } from '../../reader/ContinuousView';
import {
    ChevronLeftIcon,
    ChevronRightIcon,
    CloseIcon,
    FlameIcon,
    NoteIcon,
    PagesIcon,
    RowsIcon,
    SlidersIcon,
} from '../../reader/icons';
import { NoteEditor, NoteViewCard } from '../../reader/NoteEditor';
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
import {
    AccessPanel,
    BookEnd,
    PreviewEndCard,
} from '../../reader/ReaderStates';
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
    const availableWidth = useViewportWidth(460, 36);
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
    const [viewingNote, setViewingNote] = useState<ReaderNote | null>(null);
    const [pageTurn, setPageTurn] = useState<{
        key: number;
        direction: 'next' | 'prev';
    } | null>(null);
    const [cardPosition, setCardPosition] = useState({
        desktopTop: 215,
        mobileTop: 320,
    });
    const closeNotes = useCallback(() => setNotesOpen(false), []);
    const [previewNotice, setPreviewNotice] = useState(false);
    const [bookEndNotice, setBookEndNotice] = useState(false);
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
        setViewingNote(null);
        setNoteError(null);
        clearNativeSelection();
        setNotesOpen(true);
    }, [setSelection]);

    const purchaseUrl = route('biblioteca.show', ebook.slug);

    const positionFromViewport = useCallback(
        (anchor?: {
            top?: number;
            bottom?: number;
            pageRect?: DOMRect | null;
            y?: number;
        }) => {
            if (typeof window === 'undefined') {
                return { desktopTop: 215, mobileTop: 320 };
            }

            let top: number | undefined = anchor?.top;
            let bottom: number | undefined = anchor?.bottom;

            if (
                top === undefined &&
                anchor?.pageRect &&
                anchor.y !== undefined
            ) {
                top = anchor.pageRect.top + anchor.y * anchor.pageRect.height;
                bottom = top + 12;
            }

            if (top === undefined || bottom === undefined) {
                return {
                    desktopTop: Math.max(
                        88,
                        Math.min(215, window.innerHeight - 330),
                    ),
                    mobileTop: Math.max(
                        160,
                        Math.min(320, window.innerHeight - 300),
                    ),
                };
            }

            return {
                desktopTop: Math.max(
                    88,
                    Math.min(top - 28, window.innerHeight - 330),
                ),
                mobileTop: Math.max(
                    88,
                    Math.min(bottom + 12, window.innerHeight - 280),
                ),
            };
        },
        [],
    );

    const positionForNote = useCallback(
        (note: ReaderNote) => {
            const last = note.position?.[note.position.length - 1];
            const sheet =
                typeof document === 'undefined'
                    ? null
                    : document.querySelector<HTMLElement>('.reader-page-sheet');
            const samePage = note.page === currentPage;

            if (!last || !sheet || !samePage) {
                return positionFromViewport();
            }

            return positionFromViewport({
                pageRect: sheet.getBoundingClientRect(),
                y: last.y + last.height / 2,
            });
        },
        [currentPage, positionFromViewport],
    );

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

            if (view === 'paged' && !reducedMotion) {
                setPageTurn({
                    key: Date.now(),
                    direction: target > currentPage ? 'next' : 'prev',
                });
            }

            setCurrentPage(target);
            setCanRead(true);
            setPreviewNotice(false);
            setBookEndNotice(false);
            setSelection(null);
            setDraft(null);
            setViewingNote(null);
            setNotesOpen(false);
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
            reducedMotion,
            replaceUrl,
            scrollToPage,
            setSelection,
            setDraft,
            setNoteError,
            view,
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

            if (
                selection !== null ||
                draft !== null ||
                viewingNote !== null ||
                zoom > MIN_ZOOM
            ) {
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
            viewingNote,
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
        setViewingNote(null);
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
            setViewingNote(null);
            setNotesOpen(false);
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

        setCardPosition(
            positionFromViewport({
                top: current.top,
                bottom: current.bottom,
            }),
        );
        setViewingNote(null);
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
        setNotesOpen(false);
        setControlsOpen(false);
        setSelection(null);
        setDraft(null);
        setNoteError(null);
        clearNativeSelection();
        setViewingNote(note);
        setCardPosition(positionForNote(note));

        if (note.page !== currentPage && note.page <= maxAccessiblePage) {
            setCurrentPage(note.page);
            setCanRead(true);
            setPreviewNotice(false);
            setBookEndNotice(false);
            setZoom(MIN_ZOOM);
            setOffset({ x: 0, y: 0 });
            replaceUrl(note.page);
            scrollToPage(note.page);
        }
    };

    const startEditNote = (note: ReaderNote) => {
        setViewingNote(null);
        setCardPosition(positionForNote(note));
        setDraft({
            note,
            page: note.page,
            quote: note.selected_text ?? '',
            position: note.position ?? [],
            color: note.color,
            body: note.body ?? '',
        });
        setNoteError(null);
    };

    const openNewPageNote = () => {
        setNotesOpen(false);
        setViewingNote(null);
        setSelection(null);
        setCardPosition(
            positionFromViewport({
                pageRect:
                    typeof document === 'undefined'
                        ? null
                        : (document
                              .querySelector<HTMLElement>('.reader-page-sheet')
                              ?.getBoundingClientRect() ?? null),
                y: 0.18,
            }),
        );
        setDraft({
            note: null,
            page: currentPage,
            quote: '',
            position: [],
            color: selectedColor,
            body: '',
        });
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

        const body = draft.body.trim();
        const isPageNote = draft.quote === '';

        if (
            isPageNote &&
            (draft.note === null || draft.note.selected_text === null) &&
            body === ''
        ) {
            setNoteError('Escreve uma nota antes de guardar.');
            return;
        }

        setSavingNote(true);
        setNoteError(null);

        try {
            if (draft.note === null && isPageNote) {
                router.post(
                    noteStoreUrl,
                    {
                        ebook_id: ebook.id,
                        page: draft.page,
                        color: draft.color,
                        body,
                    },
                    {
                        preserveScroll: true,
                        preserveState: true,
                        onSuccess: () => {
                            setDraft(null);
                            setNoteError(null);
                        },
                        onError: (errors) => {
                            const first = Object.values(errors)[0];
                            setNoteError(
                                typeof first === 'string'
                                    ? first
                                    : 'Não foi possível guardar a nota.',
                            );
                        },
                        onFinish: () => setSavingNote(false),
                    },
                );

                return;
            }

            let response: NoteResponse;

            if (draft.note !== null) {
                response = await requestJson<NoteResponse>(
                    route('leitor.notas.update', [ebook.slug, draft.note.id]),
                    {
                        method: 'PATCH',
                        body: JSON.stringify({
                            color: draft.color,
                            body: body === '' ? null : body,
                        }),
                    },
                );
            } else {
                response = await requestJson<NoteResponse>(
                    route('leitor.notas.store', ebook.slug),
                    {
                        method: 'POST',
                        body: JSON.stringify({
                            page: draft.page,
                            color: draft.color,
                            selected_text: draft.quote,
                            position: draft.position,
                            body: body === '' ? null : body,
                        }),
                    },
                );
            }

            setDraft(null);
            setSelection(null);
            clearNativeSelection();
            setViewingNote(response.note);
            setCardPosition(positionForNote(response.note));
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

    const deleteNote = async (note: ReaderNote) => {
        if (savingNote) {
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

            setViewingNote(null);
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
                draft !== null ||
                viewingNote !== null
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
    }, [controlsOpen, notesOpen, handleSwipe, selection, draft, viewingNote]);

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

    const selectionStyle = {
        '--reader-selection-background':
            NOTE_SELECTION_BACKGROUNDS[selectedColor],
    } as CSSProperties;
    const showBookEnd = bookEndNotice && atBookEnd;
    const showPreviewEnd = previewNotice && previewLimited;

    const openControls = () => {
        setViewingNote(null);
        setDraft(null);
        setSelection(null);
        clearNativeSelection();
        setNotesOpen(false);
        setControlsOpen(true);
    };

    return (
        <div
            className="reader-root flex h-[100dvh] flex-col overflow-hidden"
            style={selectionStyle}
        >
            <Head title={`${ebook.title} — Leitor`} />

            <header className="reader-header z-30">
                <Link
                    href={libraryUrl}
                    className="reader-back"
                    aria-label="Voltar à biblioteca"
                    title="Voltar à biblioteca"
                >
                    <ChevronLeftIcon className="h-5 w-5" />
                </Link>

                <p className="reader-title" title={ebook.title}>
                    {ebook.title}
                </p>

                {rhythm !== null && rhythm.current_streak > 0 && (
                    <span
                        className="reader-streak reader-chip"
                        aria-label={`Sequência de ${rhythm.current_streak} dias. Hoje: ${cappedPagesToday(rhythm)} páginas.`}
                    >
                        <FlameIcon className="h-5 w-5" />
                        {rhythm.current_streak}
                    </span>
                )}
            </header>

            <main className="reader-stage">
                <div
                    className={`reader-page-area ${
                        !canRead || showBookEnd || showPreviewEnd
                            ? 'reader-page-area--state'
                            : ''
                    }`}
                >
                    {!canRead ? (
                        <AccessPanel
                            title={
                                initialPage > maxAccessiblePage
                                    ? 'Acesso não autorizado'
                                    : 'Página indisponível'
                            }
                            message="Não tens acesso a esta página. Regressa à biblioteca ou revê as páginas de pré-visualização."
                            onPrevious={
                                maxAccessiblePage >= 1
                                    ? () => goToPage(1)
                                    : undefined
                            }
                            libraryUrl={libraryUrl}
                        />
                    ) : showBookEnd ? (
                        <BookEnd
                            pageCount={ebook.pageCount}
                            onRestart={() => {
                                setBookEndNotice(false);
                                goToPage(1);
                            }}
                            libraryUrl={libraryUrl}
                        />
                    ) : showPreviewEnd ? (
                        <PreviewEndCard
                            maxAccessiblePage={maxAccessiblePage}
                            pageCount={ebook.pageCount}
                            purchaseUrl={purchaseUrl}
                            onPrevious={() => {
                                setPreviewNotice(false);
                                goToPage(1);
                            }}
                            libraryUrl={libraryUrl}
                        />
                    ) : view === 'paged' ? (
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
                            selectionMode={selection !== null || draft !== null}
                        />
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
                            purchaseUrl={purchaseUrl}
                        />
                    )}

                    {pageTurn !== null &&
                        view === 'paged' &&
                        !showBookEnd &&
                        !showPreviewEnd &&
                        canRead && (
                            <div className="pointer-events-none absolute inset-0 z-20 flex items-center justify-center">
                                <span
                                    key={pageTurn.key}
                                    className={`reader-leaf reader-leaf--${pageTurn.direction}`}
                                    style={{
                                        width: availableWidth,
                                        height: Math.round(
                                            (availableWidth * meta.height) /
                                                meta.width,
                                        ),
                                    }}
                                    aria-hidden="true"
                                    onAnimationEnd={() => setPageTurn(null)}
                                />
                            </div>
                        )}
                </div>

                {canRead &&
                    !tipsDismissed &&
                    !tipsHidden &&
                    selection === null &&
                    draft === null &&
                    viewingNote === null &&
                    !controlsOpen &&
                    !notesOpen && (
                        <div className="pointer-events-none absolute inset-x-0 top-3 z-30 flex justify-center px-3">
                            <aside
                                aria-label="Dica do leitor"
                                className="reader-tip lm-enter"
                            >
                                <p className="m-0 leading-5">
                                    {canUseNotes
                                        ? 'Vira as páginas com as setas do teclado, os botões ou a deslizar. Selecciona texto para guardar uma nota.'
                                        : 'Vira as páginas com os botões ou a deslizar. Usa as setas do teclado ← → para avançar e recuar.'}
                                </p>
                                <button
                                    type="button"
                                    onClick={dismissReaderTips}
                                    aria-label="Fechar dica do leitor"
                                    className="reader-tip__close"
                                >
                                    <CloseIcon className="h-4 w-4" />
                                </button>
                            </aside>
                        </div>
                    )}
            </main>

            {canRead && (
                <footer className="reader-footer z-30">
                    <div
                        role="group"
                        aria-label="Vista"
                        className="reader-footer__views"
                    >
                        <button
                            type="button"
                            className={`reader-footer__view ${
                                view === 'paged' ? 'is-active' : ''
                            }`}
                            aria-label="Página a página"
                            title="Página a página"
                            aria-pressed={view === 'paged'}
                            onClick={() => handleViewChange('paged')}
                        >
                            <PagesIcon className="h-5 w-5" />
                        </button>
                        <button
                            type="button"
                            className={`reader-footer__view ${
                                view === 'continuous' ? 'is-active' : ''
                            }`}
                            aria-label="Contínua"
                            title="Contínua"
                            aria-pressed={view === 'continuous'}
                            onClick={() => handleViewChange('continuous')}
                        >
                            <RowsIcon className="h-5 w-5" />
                        </button>
                    </div>

                    <div className="reader-footer__center">
                        <button
                            type="button"
                            onClick={() => handleSwipe('prev')}
                            disabled={
                                selection !== null ||
                                draft !== null ||
                                viewingNote !== null ||
                                currentPage <= 1
                            }
                            className="reader-footer__arrow"
                            aria-label="Página anterior"
                            title="Página anterior"
                        >
                            <ChevronLeftIcon className="h-5 w-5" />
                        </button>

                        <div className="reader-footer__progress">
                            <div
                                className="reader-footer__bar"
                                role="progressbar"
                                aria-label="Progresso de leitura"
                                aria-valuemin={0}
                                aria-valuemax={100}
                                aria-valuenow={progressPercent}
                            >
                                <div
                                    className="reader-footer__fill"
                                    style={{ width: `${progressPercent}%` }}
                                />
                            </div>
                            <span className="reader-footer__position">
                                {currentPage} de {ebook.pageCount}
                            </span>
                        </div>

                        <button
                            type="button"
                            onClick={() => handleSwipe('next')}
                            disabled={
                                selection !== null ||
                                draft !== null ||
                                viewingNote !== null ||
                                !canGoNext
                            }
                            className="reader-footer__arrow"
                            aria-label="Página seguinte"
                            title="Página seguinte"
                        >
                            <ChevronRightIcon className="h-5 w-5" />
                        </button>
                    </div>

                    <div className="reader-footer__actions">
                        {canUseNotes && (
                            <button
                                type="button"
                                onClick={openNotes}
                                className="reader-footer__action"
                                aria-label={`Notas do livro, ${notes.length}`}
                                title={`Notas do livro, ${notes.length}`}
                            >
                                <NoteIcon className="h-5 w-5" />
                                {notes.length > 0 && (
                                    <span
                                        className="reader-footer__badge"
                                        aria-hidden="true"
                                    >
                                        {notes.length}
                                    </span>
                                )}
                            </button>
                        )}
                        <button
                            type="button"
                            onClick={openControls}
                            disabled={
                                selection !== null ||
                                draft !== null ||
                                viewingNote !== null
                            }
                            className="reader-footer__action"
                            aria-label="Controlos"
                            title="Controlos"
                        >
                            <SlidersIcon className="h-5 w-5" />
                        </button>
                    </div>
                </footer>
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
                key={
                    draft === null
                        ? 'closed'
                        : `editor-${draft.note?.id ?? 'new'}`
                }
                open={draft !== null}
                edit={draft !== null && draft.note !== null}
                page={draft?.page ?? currentPage}
                color={draft?.color ?? selectedColor}
                body={draft?.body ?? ''}
                saving={savingNote}
                canSave={
                    draft !== null &&
                    (draft.quote !== '' || draft.body.trim() !== '')
                }
                error={noteError}
                reducedMotion={reducedMotion}
                desktopTop={cardPosition.desktopTop}
                mobileTop={cardPosition.mobileTop}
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
                onClose={() => {
                    setDraft(null);
                    setNoteError(null);
                }}
            />

            <NoteViewCard
                key={viewingNote === null ? 'closed' : `note-${viewingNote.id}`}
                note={viewingNote}
                reducedMotion={reducedMotion}
                desktopTop={cardPosition.desktopTop}
                mobileTop={cardPosition.mobileTop}
                onClose={() => setViewingNote(null)}
                onEdit={startEditNote}
                onDelete={(note) => {
                    void deleteNote(note);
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
                reducedMotion={reducedMotion}
            />

            {canUseNotes && (
                <ReaderNotes
                    open={notesOpen}
                    onClose={closeNotes}
                    notes={notes}
                    currentPage={currentPage}
                    onOpenNote={openNote}
                    onNewPageNote={openNewPageNote}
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
