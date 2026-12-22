import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import type { ReaderNote } from './notes';
import { PdfPageCanvas } from './PdfPageCanvas';
import { AccessPanel, BookEnd, PageSkeleton } from './ReaderStates';
import type { ReaderPageMeta } from './types';
import { ZoomablePage } from './ZoomablePage';

interface ContinuousPageProps {
    meta: ReaderPageMeta;
    pageUrl: string;
    nextPageUrl: string | null;
    availableWidth: number;
    libraryUrl: string;
    isCurrent: boolean;
    zoom: number;
    offset: { x: number; y: number };
    onZoomChange: (zoom: number) => void;
    onOffsetChange: (offset: { x: number; y: number }) => void;
    onVisible: (page: number) => void;
    onActivate: (page: number) => void;
    reducedMotion: boolean;
    notes: ReaderNote[];
    onOpenNote: (note: ReaderNote) => void;
    selectionMode: boolean;
    noteCount: number;
    onOpenPageNotes?: () => void;
}

function ContinuousPage({
    meta,
    pageUrl,
    nextPageUrl,
    availableWidth,
    libraryUrl,
    isCurrent,
    zoom,
    offset,
    onZoomChange,
    onOffsetChange,
    onVisible,
    onActivate,
    reducedMotion,
    notes,
    onOpenNote,
    selectionMode,
    noteCount,
    onOpenPageNotes,
}: ContinuousPageProps) {
    const containerRef = useRef<HTMLDivElement | null>(null);
    const [visible, setVisible] = useState(false);
    const onVisibleRef = useRef(onVisible);

    useEffect(() => {
        onVisibleRef.current = onVisible;
    }, [onVisible]);

    const height = Math.max(
        1,
        Math.round((availableWidth * meta.height) / meta.width),
    );

    useEffect(() => {
        const container = containerRef.current;

        if (!container) {
            return;
        }

        const visibility = new IntersectionObserver(
            (entries) => {
                if (entries[0]?.isIntersecting) {
                    setVisible(true);
                }
            },
            {
                rootMargin: '250px 0px',
                threshold: 0,
            },
        );

        // A página actual é a que cruza a faixa central da viewport. Funciona
        // também em páginas mais altas do que o ecrã, ao contrário de um
        // limiar de 50% da área da página.
        const current = new IntersectionObserver(
            (entries) => {
                if (entries[0]?.isIntersecting) {
                    onVisibleRef.current(meta.number);
                }
            },
            {
                rootMargin: '-45% 0px -45% 0px',
                threshold: 0,
            },
        );

        visibility.observe(container);
        current.observe(container);

        return () => {
            visibility.disconnect();
            current.disconnect();
        };
    }, [meta.number]);

    return (
        <div
            ref={containerRef}
            id={`reader-page-${meta.number}`}
            className="w-full scroll-mt-4"
            style={{ minHeight: height }}
        >
            {visible ? (
                <ZoomablePage
                    className="w-full overflow-hidden"
                    mode="continuous"
                    zoom={isCurrent ? zoom : 1}
                    offset={isCurrent ? offset : { x: 0, y: 0 }}
                    onZoomChange={onZoomChange}
                    onOffsetChange={onOffsetChange}
                    onActivate={() => onActivate(meta.number)}
                    reducedMotion={reducedMotion}
                    selectionMode={selectionMode}
                >
                    <PdfPageCanvas
                        pageUrl={pageUrl}
                        pageNumber={meta.number}
                        pageWidth={meta.width}
                        pageHeight={meta.height}
                        availableWidth={availableWidth}
                        nextPageUrl={nextPageUrl}
                        libraryUrl={libraryUrl}
                        zoom={isCurrent ? zoom : 1}
                        notes={notes}
                        onOpenNote={onOpenNote}
                        pageNoteCount={noteCount}
                        onOpenPageNotes={onOpenPageNotes}
                    />
                </ZoomablePage>
            ) : (
                <PageSkeleton
                    width={availableWidth}
                    height={height}
                    label={`A carregar página ${meta.number}`}
                />
            )}
        </div>
    );
}

interface ContinuousViewProps {
    pages: ReaderPageMeta[];
    currentPage: number;
    pageCount: number;
    maxAccessiblePage: number;
    pageUrlFor: (page: number) => string;
    availableWidth: number;
    libraryUrl: string;
    zoom: number;
    offset: { x: number; y: number };
    onZoomChange: (zoom: number) => void;
    onOffsetChange: (offset: { x: number; y: number }) => void;
    onCurrentPageChange: (page: number) => void;
    onGoToPage: (page: number) => void;
    reducedMotion: boolean;
    notes: ReaderNote[];
    onOpenNote: (note: ReaderNote) => void;
    selectionMode: boolean;
    pageNoteCounts: Record<number, number>;
    onOpenPageNotes?: () => void;
}

export function ContinuousView({
    pages,
    currentPage,
    pageCount,
    maxAccessiblePage,
    pageUrlFor,
    availableWidth,
    libraryUrl,
    zoom,
    offset,
    onZoomChange,
    onOffsetChange,
    onCurrentPageChange,
    onGoToPage,
    reducedMotion,
    notes,
    onOpenNote,
    selectionMode,
    pageNoteCounts,
    onOpenPageNotes,
}: ContinuousViewProps) {
    const scrollRef = useRef<HTMLDivElement | null>(null);
    const initialPageRef = useRef(currentPage);
    const accessiblePages = pages
        .filter((page) => page.number <= maxAccessiblePage)
        .sort((a, b) => a.number - b.number);
    const hasFullAccess = maxAccessiblePage >= pageCount;

    // Posiciona a vista já na página actual, antes de o browser calcular as
    // interseções. Sem isto, o observador da página 1 dispara no primeiro
    // frame e repõe a página actual ao entrar na vista contínua.
    useLayoutEffect(() => {
        const container = scrollRef.current;
        const target = container?.querySelector<HTMLElement>(
            `#reader-page-${initialPageRef.current}`,
        );

        if (!container || !target) {
            return;
        }

        const top =
            target.getBoundingClientRect().top -
            container.getBoundingClientRect().top +
            container.scrollTop -
            8;

        container.scrollTo({ top, behavior: 'auto' });
    }, []);

    return (
        <div
            ref={scrollRef}
            id="reader-scroll"
            className="h-full overflow-x-hidden overflow-y-auto"
        >
            <div
                className="mx-auto flex flex-col items-center gap-6 px-0 py-4 pb-10"
                style={{ width: availableWidth }}
            >
                {accessiblePages.map((meta) => (
                    <ContinuousPage
                        key={meta.number}
                        meta={meta}
                        pageUrl={pageUrlFor(meta.number)}
                        nextPageUrl={
                            meta.number < maxAccessiblePage
                                ? pageUrlFor(meta.number + 1)
                                : null
                        }
                        availableWidth={availableWidth}
                        libraryUrl={libraryUrl}
                        isCurrent={meta.number === currentPage}
                        zoom={zoom}
                        offset={offset}
                        onZoomChange={onZoomChange}
                        onOffsetChange={onOffsetChange}
                        onVisible={onCurrentPageChange}
                        onActivate={onCurrentPageChange}
                        reducedMotion={reducedMotion}
                        notes={notes.filter(
                            (note) => note.page === meta.number,
                        )}
                        onOpenNote={onOpenNote}
                        selectionMode={selectionMode}
                        noteCount={pageNoteCounts[meta.number] ?? 0}
                        onOpenPageNotes={onOpenPageNotes}
                    />
                ))}

                {hasFullAccess ? (
                    <BookEnd
                        pageCount={pageCount}
                        onRestart={() => onGoToPage(1)}
                        libraryUrl={libraryUrl}
                    />
                ) : (
                    <AccessPanel
                        title="Pré-visualização terminada"
                        message={`Leu até à página ${maxAccessiblePage} de ${pageCount}. O acesso às restantes páginas não está disponível nesta versão.`}
                        onPrevious={() => onGoToPage(1)}
                        libraryUrl={libraryUrl}
                    />
                )}
            </div>
        </div>
    );
}
