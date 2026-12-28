import { useEffect, useRef } from 'react';
import { BookmarkIcon, CloseIcon, EditIcon, NoteIcon } from './icons';
import type { ReaderNote } from './notes';

interface ReaderNotesProps {
    open: boolean;
    onClose: () => void;
    notes: ReaderNote[];
    currentPage: number;
    onOpenNote: (note: ReaderNote) => void;
    onNewPageNote: () => void;
    reducedMotion: boolean;
}

function noteLabel(note: ReaderNote): string {
    if (note.selected_text !== null) {
        return `“${note.selected_text}”`;
    }

    if (note.body !== null) {
        return note.body;
    }

    return 'Marcador da página';
}

function isMarker(note: ReaderNote): boolean {
    return note.selected_text === null && note.body === null;
}

export function ReaderNotes({
    open,
    onClose,
    notes,
    currentPage,
    onOpenNote,
    onNewPageNote,
    reducedMotion,
}: ReaderNotesProps) {
    const closeRef = useRef<HTMLButtonElement | null>(null);
    const previousFocusRef = useRef<HTMLElement | null>(null);

    useEffect(() => {
        if (!open) {
            return;
        }

        previousFocusRef.current =
            document.activeElement instanceof HTMLElement
                ? document.activeElement
                : null;
        closeRef.current?.focus();

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => {
            window.removeEventListener('keydown', handleKeyDown);

            const previous = previousFocusRef.current;
            previousFocusRef.current = null;

            if (previous !== null && document.contains(previous)) {
                previous.focus();
            }
        };
    }, [open, onClose]);

    if (!open) {
        return null;
    }

    return (
        <section
            role="dialog"
            aria-label="Notas deste livro"
            className={`reader-popover reader-popover--notes ${
                reducedMotion ? '' : 'lm-dialog-enter'
            }`}
        >
            <div className="reader-popover__head">
                <strong className="reader-popover__title">Notas</strong>
                <button
                    ref={closeRef}
                    type="button"
                    onClick={onClose}
                    className="reader-popover__close"
                    aria-label="Fechar"
                    title="Fechar"
                >
                    <CloseIcon className="h-5 w-5" />
                </button>
            </div>

            {notes.length === 0 ? (
                <p className="reader-notes__empty">
                    Ainda não tens notas neste livro.
                </p>
            ) : (
                <div className="reader-notes__list">
                    {notes.map((note) => {
                        const marker = isMarker(note);
                        const light =
                            note.color === 'ivory' || note.color === 'sand';

                        return (
                            <button
                                key={note.id}
                                type="button"
                                className="reader-notes__item"
                                onClick={() => onOpenNote(note)}
                            >
                                <span
                                    className="reader-notes__icon"
                                    style={{
                                        background:
                                            note.color === 'ivory'
                                                ? '#FFC2D4'
                                                : note.color === 'sand'
                                                  ? '#FF9A62'
                                                  : note.color === 'cocoa'
                                                    ? '#C2185B'
                                                    : '#2E0F33',
                                        color: light ? '#2E0F33' : '#FFFFFF',
                                    }}
                                    aria-hidden="true"
                                >
                                    {marker ? (
                                        <BookmarkIcon className="h-4 w-4" />
                                    ) : (
                                        <NoteIcon className="h-4 w-4" />
                                    )}
                                </span>
                                <span className="reader-notes__text">
                                    <span className="reader-notes__label">
                                        {noteLabel(note)}
                                    </span>
                                    {note.selected_text !== null &&
                                        note.body !== null && (
                                            <span className="reader-notes__body">
                                                {note.body}
                                            </span>
                                        )}
                                </span>
                                <span className="reader-notes__page">
                                    p. {note.page}
                                </span>
                            </button>
                        );
                    })}
                </div>
            )}

            <button
                type="button"
                className="reader-notes__new"
                onClick={() => {
                    onNewPageNote();
                    onClose();
                }}
            >
                <EditIcon className="h-5 w-5" />
                Nota desta página {currentPage}
            </button>
        </section>
    );
}
