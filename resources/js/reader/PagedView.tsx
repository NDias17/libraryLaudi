import { PdfPageCanvas } from './PdfPageCanvas';
import { ZoomablePage } from './ZoomablePage';
import type { ReaderPageMeta } from './types';

interface PagedViewProps {
    pageNumber: number;
    meta: ReaderPageMeta;
    pageUrl: string;
    nextPageUrl: string | null;
    availableWidth: number;
    libraryUrl: string;
    zoom: number;
    offset: { x: number; y: number };
    onZoomChange: (zoom: number) => void;
    onOffsetChange: (offset: { x: number; y: number }) => void;
    onSwipe: (direction: 'next' | 'prev') => void;
    reducedMotion: boolean;
    pageNoteCount?: number;
    onOpenPageNotes?: () => void;
}

export function PagedView({
    pageNumber,
    meta,
    pageUrl,
    nextPageUrl,
    availableWidth,
    libraryUrl,
    zoom,
    offset,
    onZoomChange,
    onOffsetChange,
    onSwipe,
    reducedMotion,
    pageNoteCount = 0,
    onOpenPageNotes,
}: PagedViewProps) {
    return (
        <ZoomablePage
            className="flex h-full w-full items-center justify-center overflow-hidden"
            mode="paged"
            zoom={zoom}
            offset={offset}
            onZoomChange={onZoomChange}
            onOffsetChange={onOffsetChange}
            onSwipe={onSwipe}
            reducedMotion={reducedMotion}
        >
            <PdfPageCanvas
                key={pageNumber}
                pageUrl={pageUrl}
                pageNumber={pageNumber}
                pageWidth={meta.width}
                pageHeight={meta.height}
                availableWidth={availableWidth}
                nextPageUrl={nextPageUrl}
                libraryUrl={libraryUrl}
                pageNoteCount={pageNoteCount}
                onOpenPageNotes={onOpenPageNotes}
            />
        </ZoomablePage>
    );
}
