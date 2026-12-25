import { Link, router, useForm } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import {
    ChevronDownIcon,
    CloseIcon,
    MoreIcon,
    NoteIcon,
    TrashIcon,
} from './icons';
import {
    NOTE_COLORS,
    type NoteColorValue,
    type ReaderEbook,
    type ReaderNote,
} from './types';

interface ReaderNotesProps {
    open: boolean;
    onClose: () => void;
    ebook: ReaderEbook;
    currentPage: number;
    notes: ReaderNote[];
    notesUrl: string;
    storeUrl: string;
    onGoToPage: (page: number) => void;
    reducedMotion: boolean;
}

interface NoteFormData {
    ebook_id: number;
    page: number;
    color: NoteColorValue;
    body: string;
}

const dateFormatter = new Intl.DateTimeFormat('pt-PT', {
    day: 'numeric',
    month: 'short',
});

const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'textarea:not([disabled])',
    'input:not([disabled])',
    'select:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

function noteLabel(note: ReaderNote): string {
    if (note.selected_text !== null) {
        return `“${note.selected_text}”`;
    }

    return note.body !== null
        ? `Nota da página ${note.page}`
        : `Marcador da página ${note.page}`;
}

function formatDate(value: string | null): string {
    if (value === null) {
        return '';
    }

    return dateFormatter.format(new Date(value));
}

function colorFor(value: NoteColorValue): string {
    return NOTE_COLORS.find((color) => color.value === value)?.hex ?? '#FF9A62';
}

export function ReaderNotes({
    open,
    onClose,
    ebook,
    currentPage,
    notes,
    notesUrl,
    storeUrl,
    onGoToPage,
    reducedMotion,
}: ReaderNotesProps) {
    const closeRef = useRef<HTMLButtonElement | null>(null);
    const panelRef = useRef<HTMLElement | null>(null);
    const previousFocusRef = useRef<HTMLElement | null>(null);
    const [editorOpen, setEditorOpen] = useState(false);
    const [editing, setEditing] = useState<ReaderNote | null>(null);
    const [deleteTarget, setDeleteTarget] = useState<ReaderNote | null>(null);
    const [deleting, setDeleting] = useState(false);

    const form = useForm<NoteFormData>({
        ebook_id: ebook.id,
        page: currentPage,
        color: 'sand',
        body: '',
    });

    const handleClose = useCallback(() => {
        setEditorOpen(false);
        setEditing(null);
        setDeleteTarget(null);
        onClose();
    }, [onClose]);

    useEffect(() => {
        if (!open) {
            return;
        }

        previousFocusRef.current =
            document.activeElement instanceof HTMLElement
                ? document.activeElement
                : null;
        closeRef.current?.focus();

        return () => {
            const previous = previousFocusRef.current;
            previousFocusRef.current = null;

            if (previous !== null && document.contains(previous)) {
                previous.focus();
            }
        };
    }, [open]);

    useEffect(() => {
        if (!open) {
            return;
        }

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                if (deleteTarget !== null) {
                    setDeleteTarget(null);

                    return;
                }

                if (editorOpen) {
                    setEditorOpen(false);
                    setEditing(null);

                    return;
                }

                handleClose();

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

        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [open, editorOpen, deleteTarget, handleClose]);

    if (!open) {
        return null;
    }

    const startCreate = () => {
        setEditing(null);
        setDeleteTarget(null);
        form.setData({
            ebook_id: ebook.id,
            page: currentPage,
            color: 'sand',
            body: '',
        });
        form.clearErrors();
        setEditorOpen(true);
    };

    const startEdit = (note: ReaderNote) => {
        setEditing(note);
        setDeleteTarget(null);
        form.setData({
            ebook_id: ebook.id,
            page: note.page,
            color: note.color,
            body: note.body ?? '',
        });
        form.clearErrors();
        setEditorOpen(true);
    };

    const finishEditor = () => {
        setEditorOpen(false);
        setEditing(null);
    };

    const save = () => {
        if (editing === null) {
            form.post(storeUrl, {
                preserveScroll: true,
                onSuccess: finishEditor,
            });

            return;
        }

        form.patch(editing.update_url, {
            preserveScroll: true,
            onSuccess: finishEditor,
        });
    };

    const remove = (note: ReaderNote) => {
        setDeleting(true);
        router.delete(note.delete_url, {
            preserveScroll: true,
            onSuccess: () => {
                setDeleteTarget(null);
                setDeleting(false);
            },
            onFinish: () => setDeleting(false),
        });
    };

    const openNote = (note: ReaderNote) => {
        onGoToPage(note.page);
        handleClose();
    };

    return (
        <>
            <div
                className="fixed inset-0 z-40 bg-[var(--color-ameixa)]/30"
                onClick={handleClose}
                aria-hidden="true"
            />

            <section
                ref={panelRef}
                tabIndex={-1}
                role="dialog"
                aria-modal="true"
                aria-labelledby="reader-notes-title"
                className={`fixed inset-x-0 bottom-0 z-50 flex max-h-[88dvh] flex-col rounded-t-2xl border-t border-[var(--reader-hud-border)] bg-[var(--reader-ivory)] text-[var(--reader-ink)] shadow-[0_-14px_44px_rgba(42,28,19,0.18)] ${
                    reducedMotion ? '' : 'reader-sheet-enter'
                }`}
            >
                <div className="mx-auto flex w-full max-w-xl shrink-0 items-start justify-between gap-4 border-b border-[var(--reader-hud-border)] px-5 pt-4 pb-3">
                    <div>
                        <p className="text-[10px] font-bold tracking-[0.16em] text-[var(--reader-cocoa)] uppercase">
                            {ebook.title}
                        </p>
                        <h2
                            id="reader-notes-title"
                            className="font-reader-display text-2xl leading-tight"
                        >
                            Notas
                        </h2>
                    </div>

                    <button
                        ref={closeRef}
                        type="button"
                        onClick={handleClose}
                        className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-[var(--reader-cocoa)] text-[var(--reader-cocoa)]"
                        aria-label="Fechar notas"
                    >
                        <CloseIcon className="h-5 w-5" />
                    </button>
                </div>

                <div className="mx-auto w-full max-w-xl flex-1 overflow-y-auto px-5 pt-4 pb-[max(1.25rem,env(safe-area-inset-bottom))]">
                    {editorOpen ? (
                        <form
                            className="rounded-2xl border border-[var(--reader-sand)] bg-[var(--reader-sand)]/35 p-4"
                            onSubmit={(event) => {
                                event.preventDefault();
                                save();
                            }}
                        >
                            <div className="flex items-start justify-between gap-3">
                                <div>
                                    <h3 className="font-reader-display text-xl">
                                        {editing === null
                                            ? 'Nota da página'
                                            : 'Editar nota'}
                                    </h3>
                                    <p className="mt-1 text-xs leading-5 text-[var(--reader-ink)]/70">
                                        Página {form.data.page} · sem selecção
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={finishEditor}
                                    className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-[var(--reader-cocoa)]"
                                    aria-label="Cancelar edição"
                                >
                                    <CloseIcon className="h-5 w-5" />
                                </button>
                            </div>

                            <p className="mt-3 text-xs leading-5 text-[var(--reader-ink)]/70">
                                Esta nota fica ligada à página inteira, não a um
                                trecho.
                            </p>

                            <div className="mt-4">
                                <p className="text-[11px] font-bold tracking-[0.12em] uppercase">
                                    Cor
                                </p>
                                <div
                                    className="mt-2 flex flex-wrap gap-2"
                                    role="group"
                                    aria-label="Cor da nota"
                                >
                                    {NOTE_COLORS.map((color) => (
                                        <button
                                            key={color.value}
                                            type="button"
                                            onClick={() =>
                                                form.setData(
                                                    'color',
                                                    color.value,
                                                )
                                            }
                                            aria-pressed={
                                                form.data.color === color.value
                                            }
                                            aria-label={color.label}
                                            title={color.label}
                                            className={`inline-flex min-h-11 items-center gap-2 rounded-full border px-3 text-xs font-semibold ${
                                                form.data.color === color.value
                                                    ? 'border-[var(--reader-cocoa)] bg-[var(--reader-cocoa)] text-[var(--reader-ivory)]'
                                                    : 'border-[var(--reader-sand)] bg-[var(--reader-ivory)] text-[var(--reader-ink)]'
                                            }`}
                                        >
                                            <span
                                                className="h-3.5 w-3.5 rounded-full border border-[var(--reader-cocoa)]"
                                                style={{
                                                    background: color.hex,
                                                }}
                                                aria-hidden="true"
                                            />
                                            {color.label}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <label className="mt-4 block">
                                <span className="text-[11px] font-bold tracking-[0.12em] uppercase">
                                    Texto da nota
                                </span>
                                <textarea
                                    value={form.data.body}
                                    onChange={(event) =>
                                        form.setData('body', event.target.value)
                                    }
                                    autoFocus
                                    inputMode="text"
                                    enterKeyHint="done"
                                    rows={4}
                                    maxLength={2000}
                                    className="mt-2 w-full rounded-xl border border-[var(--reader-sand)] bg-[var(--reader-ivory)] px-3 py-2 text-sm leading-6 text-[var(--reader-ink)]"
                                    placeholder="Escreve a tua nota…"
                                />
                            </label>

                            {form.errors.body !== undefined && (
                                <p
                                    role="alert"
                                    className="mt-2 text-sm text-[var(--reader-cocoa)]"
                                >
                                    {form.errors.body}
                                </p>
                            )}

                            {form.errors.color !== undefined && (
                                <p
                                    role="alert"
                                    className="mt-2 text-sm text-[var(--reader-cocoa)]"
                                >
                                    {form.errors.color}
                                </p>
                            )}

                            <div className="mt-4 flex flex-wrap justify-end gap-2">
                                <button
                                    type="button"
                                    onClick={finishEditor}
                                    className="min-h-11 rounded-full px-4 text-sm font-semibold text-[var(--reader-cocoa)]"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className="inline-flex min-h-11 items-center rounded-full bg-[var(--reader-cocoa)] px-4 text-sm font-semibold text-[var(--reader-ivory)] disabled:opacity-50"
                                >
                                    {form.processing
                                        ? 'A guardar…'
                                        : 'Guardar nota'}
                                </button>
                            </div>
                        </form>
                    ) : (
                        <>
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <button
                                    type="button"
                                    onClick={startCreate}
                                    className="inline-flex min-h-11 items-center gap-2 rounded-full bg-[var(--reader-cocoa)] px-4 text-sm font-semibold text-[var(--reader-ivory)]"
                                >
                                    <NoteIcon className="h-4 w-4" />
                                    Nota da página {currentPage}
                                </button>

                                <Link
                                    href={notesUrl}
                                    className="inline-flex min-h-11 items-center gap-2 rounded-full border border-[var(--reader-cocoa)] px-3 text-xs font-semibold text-[var(--reader-cocoa)]"
                                >
                                    As minhas notas
                                </Link>
                            </div>

                            <div className="mt-4">
                                <div className="flex items-baseline justify-between gap-3">
                                    <h3 className="font-reader-display text-lg">
                                        Neste livro
                                    </h3>
                                    <span className="text-[10px] font-semibold tracking-[0.08em] text-[var(--reader-cocoa)]">
                                        {notes.length}{' '}
                                        {notes.length === 1 ? 'nota' : 'notas'}
                                    </span>
                                </div>

                                {notes.length === 0 ? (
                                    <div className="mt-3 rounded-2xl border border-dashed border-[var(--reader-sand)] bg-[var(--reader-sand)]/20 px-4 py-6 text-center">
                                        <span className="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-[var(--reader-sand)] text-[var(--reader-cocoa)]">
                                            <NoteIcon className="h-5 w-5" />
                                        </span>
                                        <p className="font-reader-display mt-3 text-lg">
                                            Ainda não tens notas neste livro.
                                        </p>
                                        <p className="mt-1 text-xs leading-5 text-[var(--reader-ink)]/70">
                                            A nota de página fica ligada à
                                            página {currentPage}.
                                        </p>
                                    </div>
                                ) : (
                                    <ul className="mt-3 space-y-2">
                                        {notes.map((note) => (
                                            <li
                                                key={note.id}
                                                className="relative overflow-hidden rounded-xl border border-[var(--reader-sand)] bg-[var(--reader-ivory)]/70"
                                            >
                                                <span
                                                    className="absolute inset-y-2 left-0 w-[3px] rounded-r"
                                                    style={{
                                                        background: colorFor(
                                                            note.color,
                                                        ),
                                                    }}
                                                    aria-hidden="true"
                                                />
                                                <div className="pl-3">
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            openNote(note)
                                                        }
                                                        className="block w-full px-2 py-3 text-left"
                                                    >
                                                        <span className="font-reader-body block text-sm leading-5">
                                                            {noteLabel(note)}
                                                        </span>
                                                        {note.body !== null && (
                                                            <span className="mt-1 line-clamp-2 block text-xs leading-5 text-[var(--reader-ink)]/70">
                                                                {note.body}
                                                            </span>
                                                        )}
                                                        <span className="mt-2 flex items-center gap-1.5 text-[10px] font-semibold tracking-[0.04em] text-[var(--reader-cocoa)]">
                                                            <span>
                                                                p. {note.page}
                                                            </span>
                                                            <span aria-hidden="true">
                                                                ·
                                                            </span>
                                                            <span>
                                                                {formatDate(
                                                                    note.created_at,
                                                                )}
                                                            </span>
                                                        </span>
                                                    </button>

                                                    <div className="flex items-center justify-end gap-1 border-t border-[var(--reader-sand)]/70 pr-2">
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                startEdit(note)
                                                            }
                                                            className="min-h-11 px-3 text-xs font-semibold text-[var(--reader-cocoa)]"
                                                        >
                                                            Editar
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                setDeleteTarget(
                                                                    note,
                                                                )
                                                            }
                                                            className="inline-flex min-h-11 w-11 items-center justify-center text-[var(--reader-cocoa)]"
                                                            aria-label={`Apagar nota da página ${note.page}`}
                                                        >
                                                            <TrashIcon className="h-4 w-4" />
                                                        </button>
                                                    </div>
                                                </div>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </div>

                            {deleteTarget !== null && (
                                <div
                                    role="alertdialog"
                                    aria-label="Apagar nota"
                                    className="mt-4 rounded-2xl border border-[var(--reader-cocoa)] bg-[var(--reader-sand)]/40 p-4"
                                >
                                    <p className="font-reader-display text-lg">
                                        Apagar esta nota?
                                    </p>
                                    <p className="mt-1 text-xs leading-5 text-[var(--reader-ink)]/70">
                                        A nota da página {deleteTarget.page}{' '}
                                        desaparece para sempre.
                                    </p>
                                    <div className="mt-3 flex justify-end gap-2">
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setDeleteTarget(null)
                                            }
                                            className="min-h-11 rounded-full px-4 text-sm font-semibold"
                                        >
                                            Cancelar
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => remove(deleteTarget)}
                                            disabled={deleting}
                                            className="inline-flex min-h-11 items-center gap-2 rounded-full bg-[var(--reader-cocoa)] px-4 text-sm font-semibold text-[var(--reader-ivory)] disabled:opacity-50"
                                        >
                                            <TrashIcon className="h-4 w-4" />
                                            {deleting ? 'A apagar…' : 'Apagar'}
                                        </button>
                                    </div>
                                </div>
                            )}
                        </>
                    )}

                    <p className="mt-6 flex items-start justify-center gap-2 text-center text-[10px] leading-4 text-[var(--reader-ink)]/60">
                        <MoreIcon className="mt-0.5 h-3.5 w-3.5 shrink-0" />
                        As notas são privadas e só aparecem na tua conta.
                        <ChevronDownIcon className="h-3.5 w-3.5 shrink-0" />
                    </p>
                </div>
            </section>
        </>
    );
}
