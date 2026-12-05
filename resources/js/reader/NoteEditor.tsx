import { useEffect, useRef } from 'react';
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
    const closeRef = useRef<HTMLButtonElement | null>(null);
    const onCloseRef = useRef(onClose);

    useEffect(() => {
        onCloseRef.current = onClose;
    });

    useEffect(() => {
        if (!open) {
            return;
        }

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onCloseRef.current();
            }
        };

        window.addEventListener('keydown', handleKeyDown);
        closeRef.current?.focus();

        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [open]);

    if (!open) {
        return null;
    }

    return (
        <>
            <div
                className="fixed inset-0 z-[60] bg-[#2A1C13]/35"
                onClick={onClose}
                aria-hidden="true"
            />
            <section
                role="dialog"
                aria-modal="true"
                aria-labelledby="reader-note-title"
                className={`reader-note-editor ${
                    reducedMotion ? '' : 'reader-sheet-enter'
                }`}
            >
                <div
                    className="reader-note-editor__handle"
                    aria-hidden="true"
                />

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
                        ref={closeRef}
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
                            className={`reader-note-swatch reader-note-swatch--large${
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
                    id="note-body"
                    className="reader-note-editor__textarea"
                    value={body}
                    maxLength={5000}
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
