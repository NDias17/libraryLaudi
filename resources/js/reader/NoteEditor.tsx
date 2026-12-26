import { useEffect, useRef, useState } from 'react';
import { CheckIcon, CloseIcon, TrashIcon } from './icons';
import { NOTE_COLORS, type NoteColor } from './notes';

interface NoteEditorProps {
    open: boolean;
    edit: boolean;
    page: number;
    quote: string;
    color: NoteColor;
    body: string;
    saving: boolean;
    error: string | null;
    reducedMotion: boolean;
    onColor: (color: NoteColor) => void;
    onBody: (body: string) => void;
    onSave: () => void;
    onDelete: () => void;
    onClose: () => void;
}

const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'textarea:not([disabled])',
    'input:not([disabled])',
    'select:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

export function NoteEditor({
    open,
    edit,
    page,
    quote,
    color,
    body,
    saving,
    error,
    reducedMotion,
    onColor,
    onBody,
    onSave,
    onDelete,
    onClose,
}: NoteEditorProps) {
    const panelRef = useRef<HTMLElement | null>(null);
    const textareaRef = useRef<HTMLTextAreaElement | null>(null);
    const [isDesktop, setIsDesktop] = useState(() =>
        typeof window === 'undefined'
            ? false
            : window.matchMedia('(min-width: 768px)').matches,
    );
    const previousFocusRef = useRef<HTMLElement | null>(null);
    const onCloseRef = useRef(onClose);

    useEffect(() => {
        onCloseRef.current = onClose;
    });

    useEffect(() => {
        const media = window.matchMedia('(min-width: 768px)');
        const update = () => setIsDesktop(media.matches);

        update();
        media.addEventListener('change', update);

        return () => media.removeEventListener('change', update);
    }, []);

    useEffect(() => {
        if (!open) {
            return;
        }

        previousFocusRef.current =
            document.activeElement instanceof HTMLElement
                ? document.activeElement
                : null;
        textareaRef.current?.focus();

        const focusTimer = window.setTimeout(() => {
            textareaRef.current?.focus();
            textareaRef.current?.scrollIntoView({
                block: 'center',
                behavior: reducedMotion ? 'auto' : 'smooth',
            });
        }, 50);

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onCloseRef.current();

                return;
            }

            if (event.key !== 'Tab' || isDesktop) {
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
    }, [open, reducedMotion, isDesktop]);

    if (!open) {
        return null;
    }

    return (
        <>
            {!isDesktop && (
                <div
                    className="reader-note-overlay fixed inset-0 z-[60] bg-[var(--color-ameixa)]/35"
                    onClick={onClose}
                    aria-hidden="true"
                />
            )}
            <section
                ref={panelRef}
                tabIndex={-1}
                role="dialog"
                aria-modal={isDesktop ? undefined : true}
                aria-labelledby="reader-note-title"
                className={`reader-note-editor ${
                    reducedMotion ? '' : 'reader-note-dialog-enter'
                }`}
            >
                <div className="reader-note-editor__head">
                    <div>
                        <h2
                            id="reader-note-title"
                            className="font-reader-display"
                        >
                            {edit ? 'Editar nota' : 'Nova nota'}
                        </h2>
                        <p className="reader-note-editor__sub">
                            Página {page}
                            {quote !== '' ? ' · selecção' : ' · página'}
                        </p>
                    </div>
                    <button
                        type="button"
                        className="reader-note-editor__close"
                        onClick={onClose}
                        aria-label="Fechar editor"
                    >
                        <CloseIcon className="h-5 w-5" />
                    </button>
                </div>

                {quote !== '' && (
                    <blockquote className="reader-note-editor__quote">
                        “{quote}”
                    </blockquote>
                )}

                <p className="reader-note-editor__label">Cor</p>
                <div
                    className="reader-note-editor__colors"
                    aria-label="Cor da nota"
                >
                    {NOTE_COLORS.map((item) => (
                        <button
                            key={item.value}
                            type="button"
                            className={`reader-note-swatch reader-note-swatch--large ${
                                color === item.value ? 'is-selected' : ''
                            }`}
                            data-color={item.value}
                            aria-label={item.label}
                            aria-pressed={color === item.value}
                            onClick={() => onColor(item.value)}
                        />
                    ))}
                </div>

                <label
                    className="reader-note-editor__label"
                    htmlFor="note-body"
                >
                    Nota
                </label>
                <textarea
                    ref={textareaRef}
                    id="note-body"
                    className="reader-note-editor__textarea"
                    value={body}
                    maxLength={5000}
                    autoFocus
                    inputMode="text"
                    autoCapitalize="sentences"
                    enterKeyHint="done"
                    onChange={(event) => onBody(event.target.value)}
                    placeholder="Escreve a tua nota…"
                    rows={4}
                />

                {error !== null && (
                    <p className="reader-note-editor__error" role="alert">
                        {error}
                    </p>
                )}

                <div className="reader-note-editor__actions">
                    {edit ? (
                        <button
                            type="button"
                            className="reader-note-editor__delete"
                            onClick={onDelete}
                            disabled={saving}
                        >
                            <TrashIcon className="h-4 w-4" />
                            Apagar
                        </button>
                    ) : (
                        <span />
                    )}

                    <div className="reader-note-editor__actions-right">
                        <button
                            type="button"
                            className="reader-note-editor__ghost"
                            onClick={onClose}
                            disabled={saving}
                        >
                            Cancelar
                        </button>
                        <button
                            type="button"
                            className="reader-note-editor__save"
                            onClick={onSave}
                            disabled={saving}
                        >
                            <CheckIcon className="h-4 w-4" />
                            {saving ? 'A guardar…' : 'Guardar nota'}
                        </button>
                    </div>
                </div>
            </section>
        </>
    );
}
