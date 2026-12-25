import { NOTE_COLORS, type NoteColor, type NoteRect } from './types';

export {
    NOTE_COLORS,
    type NoteColor,
    type NoteRect,
    type ReaderNote,
} from './types';

export interface ReaderSelection {
    page: number;
    text: string;
    position: NoteRect[];
    top: number;
    left: number;
    bottom: number;
}

export const noteColorLabel = (color: NoteColor): string =>
    NOTE_COLORS.find((item) => item.value === color)?.label ?? 'Pêssego';

/**
 * Fundo da selecção nativa enquanto se escolhe a cor da nota. A selecção é
 * pintada por cima do texto do canvas, por isso a cor escolhida funciona como
 * pré-visualização imediata antes de guardar.
 */
export const NOTE_SELECTION_BACKGROUNDS: Record<NoteColor, string> = {
    ivory: 'rgba(255, 194, 212, 0.9)',
    sand: 'rgba(255, 154, 98, 0.36)',
    cocoa: 'rgba(194, 24, 91, 0.18)',
    espresso: 'rgba(46, 15, 51, 0.14)',
};

const clamp01 = (value: number): number =>
    Math.round(Math.min(Math.max(value, 0), 1) * 10000) / 10000;

/**
 * Converte a selecção nativa num conjunto de rectângulos normalizados à
 * página. A folha é encontrada a partir do nó seleccionado, o que também
 * funciona na vista contínua.
 */
export function normalizeSelection(
    selection: Selection | null,
): ReaderSelection | null {
    if (!selection || selection.rangeCount === 0 || selection.isCollapsed) {
        return null;
    }

    const range = selection.getRangeAt(0);
    const node = range.commonAncestorContainer;
    const element =
        node.nodeType === Node.ELEMENT_NODE
            ? (node as Element)
            : node.parentElement;
    const sheet = element?.closest<HTMLElement>('.reader-page-sheet');

    if (!sheet) {
        return null;
    }

    const text = selection.toString().replace(/\s+/g, ' ').trim();

    if (text === '') {
        return null;
    }

    const sheetRect = sheet.getBoundingClientRect();

    if (sheetRect.width <= 0 || sheetRect.height <= 0) {
        return null;
    }

    const position = Array.from(range.getClientRects())
        .filter((rect) => rect.width > 1 && rect.height > 1)
        .map((rect) => ({
            x: clamp01((rect.left - sheetRect.left) / sheetRect.width),
            y: clamp01((rect.top - sheetRect.top) / sheetRect.height),
            width: clamp01(rect.width / sheetRect.width),
            height: clamp01(rect.height / sheetRect.height),
        }))
        .filter((rect) => rect.width > 0 && rect.height > 0)
        .slice(0, 80);

    if (position.length === 0) {
        return null;
    }

    const anchor = range.getBoundingClientRect();
    const page = Number(sheet.dataset.pageNumber);

    if (!Number.isInteger(page) || page < 1) {
        return null;
    }

    return {
        page,
        text: text.slice(0, 5000),
        position,
        top: anchor.top,
        left: anchor.left,
        bottom: anchor.bottom,
    };
}

export function clearNativeSelection(): void {
    window.getSelection()?.removeAllRanges();
}

const csrfToken = (): string =>
    document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
        ?.content ?? '';

interface RequestErrorBody {
    message?: string;
    errors?: Record<string, string[]>;
}

export class NoteRequestError extends Error {
    constructor(
        message: string,
        public readonly status: number,
    ) {
        super(message);
        this.name = 'NoteRequestError';
    }
}

/**
 * Pedido JSON com o token CSRF da aplicação. As notas são privadas, por isso
 * todos os pedidos usam a sessão autenticada e nunca uma cache partilhada.
 */
export async function requestJson<T>(
    url: string,
    options: RequestInit = {},
): Promise<T> {
    const response = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            ...(options.headers ?? {}),
        },
    });

    if (!response.ok) {
        let body: RequestErrorBody | null = null;

        try {
            body = (await response.json()) as RequestErrorBody;
        } catch {
            body = null;
        }

        const firstValidationError = body?.errors
            ? Object.values(body.errors).flat()[0]
            : undefined;

        const message =
            response.status === 419
                ? 'A sessão expirou. Recarrega a página e tenta novamente.'
                : response.status === 403
                  ? 'Não tens permissão para alterar esta nota.'
                  : (firstValidationError ??
                    body?.message ??
                    'Não foi possível guardar a nota.');

        throw new NoteRequestError(message, response.status);
    }

    if (response.status === 204) {
        return undefined as T;
    }

    return (await response.json()) as T;
}
