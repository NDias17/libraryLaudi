import {
    useEffect,
    useRef,
    useState,
    type CSSProperties,
    type PointerEvent as ReactPointerEvent,
} from 'react';
import { ArrowUpIcon, CloseIcon, EditIcon, TrashIcon } from './icons';
import { NOTE_COLORS, type NoteColor, type ReaderNote } from './notes';

const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'textarea:not([disabled])',
    'input:not([disabled])',
    'select:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

interface DragState {
    x: number;
    y: number;
}

function useCardDrag() {
    const [drag, setDrag] = useState<DragState>({ x: 0, y: 0 });
    const startRef = useRef<{
        pointerX: number;
        pointerY: number;
        originX: number;
        originY: number;
    } | null>(null);

    const onPointerDown = (event: ReactPointerEvent<HTMLDivElement>) => {
        if (
            event.target instanceof Element &&
            event.target.closest('button') !== null
        ) {
            return;
        }

        event.currentTarget.setPointerCapture(event.pointerId);
        startRef.current = {
            pointerX: event.clientX,
            pointerY: event.clientY,
            originX: drag.x,
            originY: drag.y,
        };
    };

    const onPointerMove = (event: ReactPointerEvent<HTMLDivElement>) => {
        const start = startRef.current;

        if (start === null) {
            return;
        }

        setDrag({
            x: start.originX + (event.clientX - start.pointerX),
            y: start.originY + (event.clientY - start.pointerY),
        });
    };

    const onPointerUp = (event: ReactPointerEvent<HTMLDivElement>) => {
        startRef.current = null;

        if (event.currentTarget.hasPointerCapture(event.pointerId)) {
            event.currentTarget.releasePointerCapture(event.pointerId);
        }
    };

    return { drag, onPointerDown, onPointerMove, onPointerUp };
}

function cardStyle(
    desktopTop: number | undefined,
    mobileTop: number | undefined,
    drag: DragState,
): CSSProperties {
    return {
        ...(desktopTop !== undefined
            ? { ['--note-top' as string]: `${desktopTop}px` }
            : {}),
        ...(mobileTop !== undefined
            ? { ['--note-top-mobile' as string]: `${mobileTop}px` }
            : {}),
        ['--note-drag-x' as string]: `${drag.x}px`,
        ['--note-drag-y' as string]: `${drag.y}px`,
    } as CSSProperties;
}

function useDialogFocus(
    open: boolean,
    panelRef: React.RefObject<HTMLElement | null>,
    initialFocusRef?: React.RefObject<HTMLElement | null>,
    onClose?: () => void,
) {
    const onCloseRef = useRef(onClose);
    const previousFocusRef = useRef<HTMLElement | null>(null);

    useEffect(() => {
        onCloseRef.current = onClose;
    });

    useEffect(() => {
        if (!open) {
            return;
        }

        previousFocusRef.current =
            document.activeElement instanceof HTMLElement
                ? document.activeElement
                : null;

        const focusTimer = window.setTimeout(() => {
            initialFocusRef?.current?.focus();
            panelRef.current?.focus();
            initialFocusRef?.current?.focus();
        }, 10);

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onCloseRef.current?.();

                return;
            }

            if (event.key !== 'Tab') {
                return;
            }

            const panel = panelRef.current;

            if (panel === null) {
                return;
            }

            const focusable = Array.from(
                panel.querySelectorAll<HTMLElement>(FOCUSABLE_SELECTOR),
            ).filter((element) => element.offsetParent !== null);

            if (focusable.length === 0) {
                event.preventDefault();
                panel.focus();

                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            const active = document.activeElement;

            if (event.shiftKey) {
                if (active === first || !panel.contains(active)) {
                    event.preventDefault();
                    last.focus();
                }

                return;
            }

            if (active === last || !panel.contains(active)) {
                event.preventDefault();
                first.focus();
            }
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => {
            window.clearTimeout(focusTimer);
            window.removeEventListener('keydown', handleKeyDown);

            const previous = previousFocusRef.current;
            previousFocusRef.current = null;

            if (previous !== null && document.contains(previous)) {
                previous.focus();
            }
        };
    }, [open, panelRef, initialFocusRef]);
}

function GripIcon() {
    return (
        <svg
            width="16"
            height="16"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="3"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            className="h-4 w-4"
        >
            <path d="M8 6h.01M16 6h.01M8 12h.01M16 12h.01M8 18h.01M16 18h.01" />
        </svg>
    );
}

interface NoteEditorProps {
    open: boolean;
    edit: boolean;
    page: number;
    color: NoteColor;
    body: string;
    saving: boolean;
    canSave?: boolean;
    error: string | null;
    reducedMotion: boolean;
    desktopTop?: number;
    mobileTop?: number;
    onColor: (color: NoteColor) => void;
    onBody: (body: string) => void;
    onSave: () => void;
    onClose: () => void;
}

export function NoteEditor({
    open,
    edit,
    page,
    color,
    body,
    saving,
    canSave = true,
    error,
    reducedMotion,
    desktopTop,
    mobileTop,
    onColor,
    onBody,
    onSave,
    onClose,
}: NoteEditorProps) {
    const panelRef = useRef<HTMLElement | null>(null);
    const textareaRef = useRef<HTMLTextAreaElement | null>(null);
    const { drag, onPointerDown, onPointerMove, onPointerUp } = useCardDrag();

    useDialogFocus(open, panelRef, textareaRef, onClose);

    if (!open) {
        return null;
    }

    return (
        <section
            ref={panelRef}
            tabIndex={-1}
            role="dialog"
            aria-label={edit ? 'Editar nota' : 'Nova nota'}
            className={`reader-note-card ${
                reducedMotion ? '' : 'reader-sheet-enter'
            }`}
            style={cardStyle(desktopTop, mobileTop, drag)}
        >
            <div
                className="reader-note-card__handle"
                aria-label="Arrastar cartão"
                onPointerDown={onPointerDown}
                onPointerMove={onPointerMove}
                onPointerUp={onPointerUp}
                onPointerCancel={onPointerUp}
            >
                <span className="reader-note-card__grip">
                    <GripIcon />
                    Página {page}
                </span>
                <button
                    type="button"
                    aria-label="Fechar"
                    title="Fechar"
                    className="reader-note-card__close"
                    onClick={onClose}
                >
                    <CloseIcon className="h-5 w-5" />
                </button>
            </div>

            <textarea
                ref={textareaRef}
                id="note-body"
                rows={3}
                aria-label="A tua nota"
                placeholder="Escreve uma nota…"
                className="reader-note-card__textarea"
                value={body}
                maxLength={5000}
                inputMode="text"
                autoCapitalize="sentences"
                enterKeyHint="done"
                onChange={(event) => onBody(event.target.value)}
            />

            {error !== null && (
                <p className="reader-note-card__error" role="alert">
                    {error}
                </p>
            )}

            <div className="reader-note-card__footer">
                <div
                    className="reader-note-card__colors"
                    role="group"
                    aria-label="Cor da nota"
                >
                    {NOTE_COLORS.map((item) => (
                        <button
                            key={item.value}
                            type="button"
                            className="reader-note-card__swatch"
                            data-color={item.value}
                            aria-label={item.label}
                            title={item.label}
                            aria-pressed={color === item.value}
                            onClick={() => onColor(item.value)}
                        >
                            <span
                                className={`reader-note-swatch__dot ${
                                    color === item.value ? 'is-selected' : ''
                                }`}
                                style={{ background: item.hex }}
                                aria-hidden="true"
                            />
                        </button>
                    ))}
                </div>

                <button
                    type="button"
                    aria-label="Guardar nota"
                    title="Guardar nota"
                    className="reader-note-card__save"
                    onClick={onSave}
                    disabled={saving || !canSave}
                >
                    <ArrowUpIcon className="h-5 w-5" />
                </button>
            </div>
        </section>
    );
}

interface NoteViewCardProps {
    note: ReaderNote | null;
    reducedMotion: boolean;
    desktopTop?: number;
    mobileTop?: number;
    onClose: () => void;
    onEdit: (note: ReaderNote) => void;
    onDelete: (note: ReaderNote) => void;
}

export function NoteViewCard({
    note,
    reducedMotion,
    desktopTop,
    mobileTop,
    onClose,
    onEdit,
    onDelete,
}: NoteViewCardProps) {
    const open = note !== null;
    const panelRef = useRef<HTMLElement | null>(null);
    const closeRef = useRef<HTMLButtonElement | null>(null);
    const { drag, onPointerDown, onPointerMove, onPointerUp } = useCardDrag();

    useDialogFocus(open, panelRef, closeRef, onClose);

    if (note === null) {
        return null;
    }

    const text =
        note.body ??
        note.selected_text ??
        (note.position === null
            ? `Marcador da página ${note.page}`
            : 'Nota guardada');

    return (
        <section
            ref={panelRef}
            tabIndex={-1}
            role="dialog"
            aria-label="Nota guardada"
            className={`reader-note-card ${
                reducedMotion ? '' : 'reader-sheet-enter'
            }`}
            style={cardStyle(desktopTop, mobileTop, drag)}
        >
            <div
                className="reader-note-card__handle"
                aria-label="Arrastar cartão"
                onPointerDown={onPointerDown}
                onPointerMove={onPointerMove}
                onPointerUp={onPointerUp}
                onPointerCancel={onPointerUp}
            >
                <span className="reader-note-card__grip">
                    <GripIcon />
                    Página {note.page}
                </span>
                <button
                    ref={closeRef}
                    type="button"
                    aria-label="Fechar"
                    title="Fechar"
                    className="reader-note-card__close"
                    onClick={onClose}
                >
                    <CloseIcon className="h-5 w-5" />
                </button>
            </div>

            <p className="reader-note-card__view">{text}</p>

            <div className="reader-note-card__actions">
                <button
                    type="button"
                    aria-label="Editar nota"
                    title="Editar nota"
                    className="reader-note-card__action"
                    onClick={() => onEdit(note)}
                >
                    <EditIcon className="h-5 w-5" />
                </button>
                <button
                    type="button"
                    aria-label="Apagar nota"
                    title="Apagar nota"
                    className="reader-note-card__action"
                    onClick={() => onDelete(note)}
                >
                    <TrashIcon className="h-5 w-5" />
                </button>
            </div>
        </section>
    );
}
