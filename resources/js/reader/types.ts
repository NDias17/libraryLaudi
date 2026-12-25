export type ReaderView = 'paged' | 'continuous';

export type NoteColor = 'ivory' | 'sand' | 'cocoa' | 'espresso';
export type NoteColorValue = NoteColor;

export interface NoteRect {
    x: number;
    y: number;
    width: number;
    height: number;
}

export interface ReaderNote {
    id: number;
    page: number;
    color: NoteColorValue;
    color_label: string;
    selected_text: string | null;
    position: NoteRect[] | null;
    body: string | null;
    created_at: string | null;
    updated_at: string | null;
    ebook: {
        slug: string;
        title: string;
    };
    reader_url: string;
    update_url: string;
    delete_url: string;
}

export const NOTE_COLORS: readonly {
    value: NoteColorValue;
    label: string;
    hex: string;
}[] = [
    { value: 'ivory', label: 'Rosa', hex: '#FFC2D4' },
    { value: 'sand', label: 'Pêssego', hex: '#FF9A62' },
    { value: 'cocoa', label: 'Framboesa', hex: '#C2185B' },
    { value: 'espresso', label: 'Ameixa', hex: '#2E0F33' },
];

export const MIN_ZOOM = 1;
export const MAX_ZOOM = 4;
export const DOUBLE_TAP_ZOOM = 2.5;

export interface ReaderEbook {
    id: number;
    slug: string;
    title: string;
    pageCount: number;
    previewPages: number;
}

export interface ReaderPageMeta {
    number: number;
    width: number;
    height: number;
    rotation: number;
}

export interface ReaderShowProps {
    ebook: ReaderEbook;
    pages: ReaderPageMeta[];
    notes: ReaderNote[];
    notesUrl: string;
    noteStoreUrl: string;
    initialPage: number;
    canRead: boolean;
    maxAccessiblePage: number;
    pageUrl: string | null;
    pageUrlTemplate: string;
    readerUrlTemplate: string;
    progressUrl: string;
    pageVisibleUrlTemplate: string;
    pageReadUrlTemplate: string;
    rhythm: import('@/types/reading').RhythmState | null;
    secondsPerPage: number;
    medalsUrl: string;
}

export const pageUrlFor = (template: string, page: number): string =>
    template.replace('__page__', String(page));

export const normalizePageMeta = (page: ReaderPageMeta): ReaderPageMeta =>
    page.rotation % 180 === 0
        ? page
        : { ...page, width: page.height, height: page.width };

export const pageMetaFor = (
    pages: ReaderPageMeta[],
    page: number,
): ReaderPageMeta =>
    pages.map(normalizePageMeta).find((item) => item.number === page) ?? {
        number: page,
        width: 595,
        height: 842,
        rotation: 0,
    };

export const clamp = (value: number, min: number, max: number): number =>
    Math.min(Math.max(value, min), max);
