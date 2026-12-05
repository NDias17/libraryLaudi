import type { ReaderNote } from './notes';

export type ReaderView = 'paged' | 'continuous';

export const MIN_ZOOM = 1;
export const MAX_ZOOM = 4;
export const DOUBLE_TAP_ZOOM = 2.5;

export interface ReaderEbook {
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
    initialPage: number;
    canRead: boolean;
    maxAccessiblePage: number;
    pageUrl: string | null;
    pageUrlTemplate: string;
    readerUrlTemplate: string;
    progressUrl: string;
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
