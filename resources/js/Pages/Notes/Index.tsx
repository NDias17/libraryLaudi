import Breadcrumbs from '@/Components/Breadcrumbs';
import FlashToast from '@/Components/FlashToast';
import type { PageProps } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEvent, useEffect, useState } from 'react';
import '../../../css/reader.css';
import {
    ArrowLeftIcon,
    BookOpenIcon,
    MoreIcon,
    NoteIcon,
    TrashIcon,
} from '../../reader/icons';
import {
    NOTE_COLORS,
    type NoteColorValue,
    type ReaderNote,
} from '../../reader/types';

interface BookFilter {
    slug: string;
    title: string;
    count: number;
}

interface ColorOption {
    value: NoteColorValue;
    label: string;
    hex: string;
}

type NotesIndexProps = PageProps<{
    notes: ReaderNote[];
    books: BookFilter[];
    colors: ColorOption[];
    filters: {
        book: string | null;
        color: NoteColorValue | null;
    };
    library_url: string;
    dashboard_url: string;
}>;

const dateFormatter = new Intl.DateTimeFormat('pt-PT', {
    day: 'numeric',
    month: 'short',
});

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

function colorHex(color: NoteColorValue): string {
    return NOTE_COLORS.find((item) => item.value === color)?.hex ?? '#FF9A62';
}

function groupNotes(notes: ReaderNote[]): {
    book: ReaderNote['ebook'];
    notes: ReaderNote[];
}[] {
    return notes.reduce<
        {
            book: ReaderNote['ebook'];
            notes: ReaderNote[];
        }[]
    >((groups, note) => {
        const existing = groups.find(
            (group) => group.book.slug === note.ebook.slug,
        );

        if (existing !== undefined) {
            existing.notes.push(note);

            return groups;
        }

        groups.push({ book: note.ebook, notes: [note] });

        return groups;
    }, []);
}

export default function Index({
    notes,
    books,
    colors,
    filters,
    library_url,
    dashboard_url,
}: NotesIndexProps) {
    const [loading, setLoading] = useState(false);
    const [loadError, setLoadError] = useState(false);
    const [menuOpenId, setMenuOpenId] = useState<number | null>(null);
    const [editing, setEditing] = useState<ReaderNote | null>(null);
    const [deleting, setDeleting] = useState<ReaderNote | null>(null);

    const hasActiveFilters = filters.book !== null || filters.color !== null;
    const groups = groupNotes(notes);

    const applyFilters = (
        nextBook: string | null,
        nextColor: string | null,
    ) => {
        const params: Record<string, string> = {};

        if (nextBook !== null) {
            params.book = nextBook;
        }

        if (nextColor !== null) {
            params.color = nextColor;
        }

        router.get(route('notes.index'), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => {
                setLoading(true);
                setLoadError(false);
            },
            onFinish: () => setLoading(false),
            onError: () => setLoadError(true),
            onHttpException: () => setLoadError(true),
            onNetworkError: () => setLoadError(true),
        });
    };

    const retry = () => applyFilters(filters.book, filters.color);

    return (
        <div className="reader-root min-h-[100dvh] pb-10">
            <Head title="As minhas notas" />

            <FlashToast />

            <header className="reader-hud sticky top-0 z-20 border-b px-4 pt-[max(0.75rem,env(safe-area-inset-top))] pb-3">
                <div className="mx-auto flex w-full max-w-2xl items-center justify-between gap-3">
                    <Link
                        href={route('dashboard')}
                        className="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-[var(--reader-cocoa)]"
                        aria-label="Voltar à minha conta"
                    >
                        <ArrowLeftIcon className="h-5 w-5" />
                    </Link>

                    <div className="min-w-0 text-center">
                        <p className="text-[9px] font-bold tracking-[0.16em] text-[var(--reader-cocoa)] uppercase">
                            A minha leitura
                        </p>
                        <h1 className="font-reader-display truncate text-xl leading-tight font-semibold">
                            As minhas notas
                        </h1>
                    </div>

                    <span
                        className="min-w-11 text-right text-[11px] font-semibold text-[var(--reader-cocoa)]"
                        aria-label={`${notes.length} notas`}
                    >
                        {notes.length}
                    </span>
                </div>
            </header>

            <main className="lm-enter mx-auto w-full max-w-2xl px-4 pt-4">
                <Breadcrumbs
                    className="mb-3"
                    items={[
                        { label: 'A minha conta', href: dashboard_url },
                        { label: 'As minhas notas' },
                    ]}
                />

                <section aria-label="Filtros" className="space-y-2">
                    <div className="flex flex-wrap items-center gap-2">
                        <label className="relative inline-flex min-h-11 items-center">
                            <span className="sr-only">Filtrar por livro</span>
                            <BookOpenIcon className="pointer-events-none absolute left-3 h-4 w-4 text-[var(--reader-cocoa)]" />
                            <select
                                value={filters.book ?? ''}
                                onChange={(event) =>
                                    applyFilters(
                                        event.target.value === ''
                                            ? null
                                            : event.target.value,
                                        filters.color,
                                    )
                                }
                                className="min-h-11 appearance-none rounded-full border border-[var(--reader-sand)] bg-transparent py-1.5 pr-8 pl-9 text-[11px] font-semibold text-[var(--reader-ink)]"
                            >
                                <option value="">Todos os livros</option>
                                {books.map((book) => (
                                    <option key={book.slug} value={book.slug}>
                                        {book.title} ({book.count})
                                    </option>
                                ))}
                            </select>
                        </label>
                    </div>

                    <div
                        className="flex flex-wrap items-center gap-1.5"
                        role="group"
                        aria-label="Filtrar por cor"
                    >
                        <button
                            type="button"
                            onClick={() => applyFilters(filters.book, null)}
                            aria-pressed={filters.color === null}
                            className={`min-h-11 rounded-full border px-3 text-[10px] font-semibold ${
                                filters.color === null
                                    ? 'border-[var(--reader-cocoa)] bg-[var(--reader-cocoa)] text-[var(--reader-ivory)]'
                                    : 'border-[var(--reader-sand)] text-[var(--reader-ink)]/70'
                            }`}
                        >
                            Todas
                        </button>

                        {colors.map((color) => (
                            <button
                                key={color.value}
                                type="button"
                                onClick={() =>
                                    applyFilters(filters.book, color.value)
                                }
                                aria-pressed={filters.color === color.value}
                                className={`inline-flex min-h-11 items-center gap-1.5 rounded-full border px-3 text-[10px] font-semibold ${
                                    filters.color === color.value
                                        ? 'border-[var(--reader-cocoa)] bg-[var(--reader-cocoa)] text-[var(--reader-ivory)]'
                                        : 'border-[var(--reader-sand)] text-[var(--reader-ink)]/70'
                                }`}
                            >
                                <span
                                    className="h-2 w-2 rounded-full border border-[var(--reader-cocoa)]"
                                    style={{ background: color.hex }}
                                    aria-hidden="true"
                                />
                                {color.label}
                            </button>
                        ))}
                    </div>
                </section>

                {hasActiveFilters && !loading && !loadError && (
                    <div className="mt-3 flex items-center justify-between gap-3 text-[11px] text-[var(--reader-ink)]/70">
                        <span>
                            {notes.length}{' '}
                            {notes.length === 1 ? 'nota' : 'notas'} com estes
                            filtros
                        </span>
                        <button
                            type="button"
                            onClick={() => applyFilters(null, null)}
                            className="min-h-11 font-semibold text-[var(--reader-cocoa)]"
                        >
                            Limpar filtros
                        </button>
                    </div>
                )}

                {loadError ? (
                    <div className="mt-6 rounded-2xl border border-dashed border-[var(--reader-sand)] bg-[var(--reader-sand)]/20 px-5 py-8 text-center">
                        <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[var(--reader-sand)] text-[var(--reader-cocoa)]">
                            <NoteIcon className="h-5 w-5" />
                        </span>
                        <h2 className="font-reader-display mt-3 text-lg">
                            Não foi possível carregar as tuas notas.
                        </h2>
                        <p className="mt-1 text-xs leading-5 text-[var(--reader-ink)]/70">
                            Tenta novamente. As notas continuam privadas.
                        </p>
                        <button
                            type="button"
                            onClick={retry}
                            className="mt-4 inline-flex min-h-11 items-center rounded-full bg-[var(--reader-cocoa)] px-4 text-sm font-semibold text-[var(--reader-ivory)]"
                        >
                            Tentar novamente
                        </button>
                    </div>
                ) : loading ? (
                    <NotesSkeleton />
                ) : notes.length === 0 ? (
                    <EmptyState
                        filtered={hasActiveFilters}
                        libraryUrl={library_url}
                        onClearFilters={() => applyFilters(null, null)}
                    />
                ) : (
                    <div className="mt-4 space-y-5">
                        {groups.map((group) => (
                            <section
                                key={group.book.slug}
                                aria-label={group.book.title}
                            >
                                <div className="flex items-center gap-2">
                                    <span className="flex h-9 w-7 shrink-0 items-center justify-center rounded-[3px] border border-[var(--reader-sand)] bg-gradient-to-br from-[var(--reader-sand)] to-[var(--reader-ivory)] text-[var(--reader-cocoa)]">
                                        <BookOpenIcon className="h-3.5 w-3.5" />
                                    </span>
                                    <h2 className="font-reader-display min-w-0 flex-1 truncate text-sm font-semibold">
                                        {group.book.title}
                                    </h2>
                                    <span className="text-[9px] font-semibold text-[var(--reader-cocoa)]">
                                        {group.notes.length}{' '}
                                        {group.notes.length === 1
                                            ? 'nota'
                                            : 'notas'}
                                    </span>
                                </div>

                                <ul className="mt-2 space-y-2">
                                    {group.notes.map((note) => (
                                        <NoteCard
                                            key={note.id}
                                            note={note}
                                            menuOpen={menuOpenId === note.id}
                                            onToggleMenu={() =>
                                                setMenuOpenId((current) =>
                                                    current === note.id
                                                        ? null
                                                        : note.id,
                                                )
                                            }
                                            onEdit={() => {
                                                setMenuOpenId(null);
                                                setEditing(note);
                                            }}
                                            onDelete={() => {
                                                setMenuOpenId(null);
                                                setDeleting(note);
                                            }}
                                        />
                                    ))}
                                </ul>
                            </section>
                        ))}
                    </div>
                )}

                <p className="mt-8 text-center text-[10px] leading-4 text-[var(--reader-ink)]/60">
                    As notas são privadas e só aparecem na tua conta.
                </p>
            </main>

            {editing !== null && (
                <EditNoteDialog
                    key={editing.id}
                    note={editing}
                    colors={colors}
                    onClose={() => setEditing(null)}
                />
            )}

            {deleting !== null && (
                <DeleteNoteDialog
                    key={deleting.id}
                    note={deleting}
                    onClose={() => setDeleting(null)}
                />
            )}
        </div>
    );
}

function NoteCard({
    note,
    menuOpen,
    onToggleMenu,
    onEdit,
    onDelete,
}: {
    note: ReaderNote;
    menuOpen: boolean;
    onToggleMenu: () => void;
    onEdit: () => void;
    onDelete: () => void;
}) {
    return (
        <li className="relative overflow-hidden rounded-xl border border-[var(--reader-sand)] bg-[var(--reader-ivory)]/60">
            <span
                className="absolute inset-y-2.5 left-0 w-[3px] rounded-r"
                style={{ background: colorHex(note.color) }}
                aria-hidden="true"
            />
            <div className="flex gap-2 pl-3">
                <Link
                    href={note.reader_url}
                    className="min-w-0 flex-1 py-3 pr-1"
                    aria-label={`Abrir ${noteLabel(note)} na página ${note.page}`}
                >
                    <span className="font-reader-body block text-sm leading-5 text-[var(--reader-ink)]">
                        {noteLabel(note)}
                    </span>
                    {note.body !== null && (
                        <span className="mt-1 line-clamp-2 block text-[11px] leading-4 text-[var(--reader-ink)]/70">
                            {note.body}
                        </span>
                    )}
                    <span className="mt-2 flex items-center gap-1.5 text-[9px] font-semibold tracking-[0.04em] text-[var(--reader-cocoa)]">
                        <span>p. {note.page}</span>
                        <span aria-hidden="true">·</span>
                        <span>{formatDate(note.created_at)}</span>
                        <span aria-hidden="true">·</span>
                        <span>{note.color_label}</span>
                    </span>
                </Link>

                <button
                    type="button"
                    onClick={onToggleMenu}
                    aria-expanded={menuOpen}
                    aria-label={`Mais opções para a nota da página ${note.page}`}
                    className="inline-flex h-11 w-11 shrink-0 items-center justify-center self-start text-[var(--reader-ink)]/70"
                >
                    <MoreIcon className="h-4 w-4" />
                </button>
            </div>

            {menuOpen && (
                <div
                    role="menu"
                    aria-label="Opções da nota"
                    className="absolute top-11 right-2 z-10 w-40 overflow-hidden rounded-xl border border-[var(--reader-sand)] bg-[var(--reader-ivory)] shadow-[0_14px_40px_rgba(42,28,19,0.16)]"
                >
                    <Link
                        href={note.reader_url}
                        role="menuitem"
                        className="flex min-h-11 items-center px-4 text-sm font-semibold text-[var(--reader-ink)]"
                    >
                        Abrir
                    </Link>
                    <button
                        type="button"
                        role="menuitem"
                        onClick={onEdit}
                        className="flex min-h-11 w-full items-center px-4 text-left text-sm font-semibold text-[var(--reader-ink)]"
                    >
                        Editar
                    </button>
                    <button
                        type="button"
                        role="menuitem"
                        onClick={onDelete}
                        className="flex min-h-11 w-full items-center gap-2 border-t border-[var(--reader-sand)] px-4 text-left text-sm font-semibold text-[var(--reader-cocoa)]"
                    >
                        <TrashIcon className="h-4 w-4" />
                        Apagar
                    </button>
                </div>
            )}
        </li>
    );
}

function EmptyState({
    filtered,
    libraryUrl,
    onClearFilters,
}: {
    filtered: boolean;
    libraryUrl: string;
    onClearFilters: () => void;
}) {
    if (filtered) {
        return (
            <div className="mt-6 rounded-2xl border border-dashed border-[var(--reader-sand)] bg-[var(--reader-sand)]/20 px-5 py-10 text-center">
                <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[var(--reader-sand)] text-[var(--reader-cocoa)]">
                    <NoteIcon className="h-5 w-5" />
                </span>
                <h2 className="font-reader-display mt-3 text-lg">
                    Sem notas para estes filtros.
                </h2>
                <button
                    type="button"
                    onClick={onClearFilters}
                    className="mt-4 inline-flex min-h-11 items-center rounded-full border border-[var(--reader-cocoa)] px-4 text-sm font-semibold text-[var(--reader-cocoa)]"
                >
                    Limpar filtros
                </button>
            </div>
        );
    }

    return (
        <div className="mt-6 rounded-2xl border border-dashed border-[var(--reader-sand)] bg-[var(--reader-sand)]/20 px-5 py-10 text-center">
            <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[var(--reader-sand)] text-[var(--reader-cocoa)]">
                <NoteIcon className="h-5 w-5" />
            </span>
            <h2 className="font-reader-display mt-3 text-lg">
                Ainda não tens notas.
            </h2>
            <p className="mx-auto mt-1 max-w-xs text-xs leading-5 text-[var(--reader-ink)]/70">
                As notas que escreveres no leitor aparecem aqui.
            </p>
            <Link
                href={libraryUrl}
                className="mt-4 inline-flex min-h-11 items-center rounded-full bg-[var(--reader-cocoa)] px-4 text-sm font-semibold text-[var(--reader-ivory)]"
            >
                Explorar biblioteca
            </Link>
        </div>
    );
}

function NotesSkeleton() {
    return (
        <div
            className="mt-5 space-y-3"
            aria-label="A carregar notas"
            aria-busy="true"
        >
            <div className="flex items-center gap-2">
                <span className="reader-skeleton h-9 w-7 rounded-[3px]" />
                <span className="reader-skeleton h-3 w-36 rounded" />
            </div>
            {[0, 1, 2].map((item) => (
                <div
                    key={item}
                    className="rounded-xl border border-[var(--reader-sand)] p-4"
                >
                    <span className="reader-skeleton block h-3 w-4/5 rounded" />
                    <span className="reader-skeleton mt-2 block h-3 w-3/5 rounded" />
                    <span className="reader-skeleton mt-3 block h-2 w-24 rounded" />
                </div>
            ))}
        </div>
    );
}

function EditNoteDialog({
    note,
    colors,
    onClose,
}: {
    note: ReaderNote;
    colors: ColorOption[];
    onClose: () => void;
}) {
    const form = useForm<{ color: NoteColorValue; body: string }>({
        color: note.color,
        body: note.body ?? '',
    });

    useEffect(() => {
        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [onClose]);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.patch(note.update_url, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-end justify-center bg-[var(--color-ameixa)]/30 p-0 sm:items-center sm:p-4">
            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="edit-note-title"
                className="reader-sheet-enter max-h-[90dvh] w-full max-w-lg overflow-y-auto rounded-t-2xl border border-[var(--reader-sand)] bg-[var(--reader-ivory)] p-5 shadow-[0_-14px_44px_rgba(42,28,19,0.18)] sm:rounded-2xl"
            >
                <div className="flex items-start justify-between gap-3">
                    <div>
                        <p className="text-[10px] font-bold tracking-[0.16em] text-[var(--reader-cocoa)] uppercase">
                            Página {note.page}
                        </p>
                        <h2
                            id="edit-note-title"
                            className="font-reader-display text-2xl"
                        >
                            Editar nota
                        </h2>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="min-h-11 rounded-full px-3 text-sm font-semibold text-[var(--reader-cocoa)]"
                    >
                        Fechar
                    </button>
                </div>

                {note.selected_text !== null && (
                    <p className="font-reader-body mt-4 rounded-xl bg-[var(--reader-sand)]/40 px-3 py-2 text-sm leading-5">
                        “{note.selected_text}”
                    </p>
                )}

                <form onSubmit={submit}>
                    <div className="mt-4">
                        <p className="text-[11px] font-bold tracking-[0.12em] uppercase">
                            Cor
                        </p>
                        <div
                            className="mt-2 flex flex-wrap gap-2"
                            role="group"
                            aria-label="Cor da nota"
                        >
                            {colors.map((color) => (
                                <button
                                    key={color.value}
                                    type="button"
                                    onClick={() =>
                                        form.setData('color', color.value)
                                    }
                                    aria-pressed={
                                        form.data.color === color.value
                                    }
                                    aria-label={color.label}
                                    title={color.label}
                                    className={`inline-flex min-h-11 items-center gap-2 rounded-full border px-3 text-xs font-semibold ${
                                        form.data.color === color.value
                                            ? 'border-[var(--reader-cocoa)] bg-[var(--reader-cocoa)] text-[var(--reader-ivory)]'
                                            : 'border-[var(--reader-sand)] text-[var(--reader-ink)]'
                                    }`}
                                >
                                    <span
                                        className="h-3.5 w-3.5 rounded-full border border-[var(--reader-cocoa)]"
                                        style={{ background: color.hex }}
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
                            rows={5}
                            maxLength={2000}
                            className="mt-2 w-full rounded-xl border border-[var(--reader-sand)] bg-[var(--reader-ivory)] px-3 py-2 text-sm leading-6"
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

                    <div className="mt-4 flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={onClose}
                            className="min-h-11 rounded-full px-4 text-sm font-semibold"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="inline-flex min-h-11 items-center rounded-full bg-[var(--reader-cocoa)] px-4 text-sm font-semibold text-[var(--reader-ivory)] disabled:opacity-50"
                        >
                            {form.processing ? 'A guardar…' : 'Guardar'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}

function DeleteNoteDialog({
    note,
    onClose,
}: {
    note: ReaderNote;
    onClose: () => void;
}) {
    const [processing, setProcessing] = useState(false);

    useEffect(() => {
        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [onClose]);

    const remove = () => {
        router.delete(note.delete_url, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: onClose,
        });
    };

    return (
        <div className="fixed inset-0 z-50 flex items-end justify-center bg-[var(--color-ameixa)]/30 p-0 sm:items-center sm:p-4">
            <div
                role="alertdialog"
                aria-modal="true"
                aria-labelledby="delete-note-title"
                className="reader-sheet-enter w-full max-w-md rounded-t-2xl border border-[var(--reader-sand)] bg-[var(--reader-ivory)] p-5 shadow-[0_-14px_44px_rgba(42,28,19,0.18)] sm:rounded-2xl"
            >
                <h2
                    id="delete-note-title"
                    className="font-reader-display text-2xl"
                >
                    Apagar esta nota?
                </h2>
                <p className="mt-2 text-sm leading-6 text-[var(--reader-ink)]/70">
                    A nota da página {note.page} desaparece para sempre.
                </p>

                <div className="mt-5 flex justify-end gap-2">
                    <button
                        type="button"
                        onClick={onClose}
                        className="min-h-11 rounded-full px-4 text-sm font-semibold"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        onClick={remove}
                        disabled={processing}
                        className="inline-flex min-h-11 items-center gap-2 rounded-full bg-[var(--reader-cocoa)] px-4 text-sm font-semibold text-[var(--reader-ivory)] disabled:opacity-50"
                    >
                        <TrashIcon className="h-4 w-4" />
                        {processing ? 'A apagar…' : 'Apagar'}
                    </button>
                </div>
            </div>
        </div>
    );
}
