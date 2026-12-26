import Breadcrumbs from '@/Components/Breadcrumbs';
import DangerButton from '@/Components/DangerButton';
import Modal from '@/Components/Modal';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import Badge from '@/Components/ui/Badge';
import EmptyState from '@/Components/ui/EmptyState';
import PageHeader from '@/Components/ui/PageHeader';
import Skeleton from '@/Components/ui/Skeleton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { MoreIcon, NoteIcon } from '@/reader/icons';
import type { NoteColorValue, ReaderNote } from '@/reader/types';
import type { PageProps } from '@/types';
import {
    DialogTitle,
    Menu,
    MenuButton,
    MenuItem,
    MenuItems,
} from '@headlessui/react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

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
}: NotesIndexProps) {
    const [loading, setLoading] = useState(false);
    const [loadError, setLoadError] = useState(false);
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
        <AuthenticatedLayout>
            <Head title="As minhas notas" />

            <Breadcrumbs
                items={[
                    { label: 'A minha conta', href: route('dashboard') },
                    { label: 'As minhas notas' },
                ]}
            />

            <PageHeader
                eyebrow="A minha leitura"
                title="As minhas notas"
                description="As notas são privadas e só aparecem na tua conta."
                aside={
                    <Badge>
                        {notes.length} {notes.length === 1 ? 'nota' : 'notas'}
                    </Badge>
                }
            />

            <section
                aria-label="Filtros"
                className="lm-card lm-card-flat space-y-4"
            >
                <div className="max-w-sm">
                    <label htmlFor="filtro-livro" className="lm-label">
                        Livro
                    </label>
                    <div className="relative">
                        <select
                            id="filtro-livro"
                            value={filters.book ?? ''}
                            onChange={(event) =>
                                applyFilters(
                                    event.target.value || null,
                                    filters.color,
                                )
                            }
                            className="lm-select truncate pr-11"
                        >
                            <option value="">Todos os livros</option>
                            {books.map((book) => (
                                <option key={book.slug} value={book.slug}>
                                    {book.title} ({book.count})
                                </option>
                            ))}
                        </select>
                        <ChevronDownIcon />
                    </div>
                </div>

                <div
                    className="flex flex-wrap gap-2"
                    role="group"
                    aria-label="Filtrar por cor"
                >
                    <ColorChip
                        label="Todas"
                        selected={filters.color === null}
                        onSelect={() => applyFilters(filters.book, null)}
                    />
                    {colors.map((color) => (
                        <ColorChip
                            key={color.value}
                            label={color.label}
                            hex={color.hex}
                            selected={filters.color === color.value}
                            onSelect={() =>
                                applyFilters(filters.book, color.value)
                            }
                        />
                    ))}
                </div>

                {hasActiveFilters && !loading && !loadError && (
                    <div className="flex flex-wrap items-center justify-between gap-x-3 text-sm">
                        <span role="status" className="lm-muted">
                            {notes.length}{' '}
                            {notes.length === 1 ? 'nota' : 'notas'} com estes
                            filtros
                        </span>
                        <button
                            type="button"
                            onClick={() => applyFilters(null, null)}
                            className="lm-link min-h-11 cursor-pointer"
                        >
                            Limpar filtros
                        </button>
                    </div>
                )}
            </section>

            {loadError ? (
                <div role="alert">
                    <EmptyState
                        icon={<NoteIcon className="h-5 w-5" />}
                        title="Não foi possível carregar as tuas notas."
                        description="Tenta novamente. As notas continuam privadas."
                        action={
                            <PrimaryButton type="button" onClick={retry}>
                                Tentar novamente
                            </PrimaryButton>
                        }
                    />
                </div>
            ) : loading ? (
                <NotesSkeleton />
            ) : notes.length === 0 ? (
                hasActiveFilters ? (
                    <EmptyState
                        icon={<NoteIcon className="h-5 w-5" />}
                        title="Sem notas para estes filtros."
                    />
                ) : (
                    <EmptyState
                        icon={<NoteIcon className="h-5 w-5" />}
                        title="Ainda não tens notas."
                        description="As notas que escreveres no leitor aparecem aqui."
                        action={
                            <Link
                                href={library_url}
                                className="lm-btn lm-btn-primary"
                            >
                                Explorar biblioteca
                            </Link>
                        }
                    />
                )
            ) : (
                groups.map((group) => (
                    <section
                        key={group.book.slug}
                        aria-label={group.book.title}
                        className="space-y-4"
                    >
                        <div className="flex items-start justify-between gap-3">
                            <h2 className="lm-title-section min-w-0 break-words">
                                {group.book.title}
                            </h2>
                            <Badge className="mt-0.5">
                                {group.notes.length}{' '}
                                {group.notes.length === 1 ? 'nota' : 'notas'}
                            </Badge>
                        </div>

                        <ul className="space-y-3">
                            {group.notes.map((note) => (
                                <NoteCard
                                    key={note.id}
                                    note={note}
                                    hex={
                                        colors.find(
                                            (color) =>
                                                color.value === note.color,
                                        )?.hex
                                    }
                                    onEdit={() => setEditing(note)}
                                    onDelete={() => setDeleting(note)}
                                />
                            ))}
                        </ul>
                    </section>
                ))
            )}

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
        </AuthenticatedLayout>
    );
}

function ChevronDownIcon() {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            className="pointer-events-none absolute top-1/2 right-4 h-5 w-5 -translate-y-1/2"
        >
            <path d="m6 9 6 6 6-6" />
        </svg>
    );
}

function ColorChip({
    label,
    hex,
    selected,
    onSelect,
}: {
    label: string;
    hex?: string;
    selected: boolean;
    onSelect: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onSelect}
            aria-pressed={selected}
            className={`inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border-2 px-4 text-sm font-semibold ${
                selected
                    ? 'border-ameixa bg-rubor'
                    : 'border-linha hover:bg-rubor bg-white'
            }`}
        >
            {hex !== undefined && (
                <span
                    className="border-secundario h-4 w-4 rounded-full border"
                    style={{ background: hex }}
                    aria-hidden="true"
                />
            )}
            {label}
        </button>
    );
}

function NoteCard({
    note,
    hex,
    onEdit,
    onDelete,
}: {
    note: ReaderNote;
    hex?: string;
    onEdit: () => void;
    onDelete: () => void;
}) {
    const itemClass =
        'text-ameixa data-focus:bg-rubor flex min-h-11 w-full cursor-pointer items-center px-4 text-left text-sm font-semibold';

    return (
        <li className="lm-card lm-card-flat flex gap-2 p-0">
            <Link
                href={note.reader_url}
                className="text-ameixa hover:text-ameixa rounded-card min-w-0 flex-1 p-5 pr-0"
            >
                <span className="block leading-7 font-medium break-words">
                    {noteLabel(note)}
                </span>
                {note.body !== null && (
                    <span className="lm-muted mt-1 line-clamp-3 text-sm leading-6 break-words">
                        {note.body}
                    </span>
                )}
                <span className="lm-muted mt-3 flex flex-wrap items-center gap-x-2 text-sm">
                    <span
                        className="border-secundario h-4 w-4 rounded-full border"
                        style={{ background: hex }}
                        aria-hidden="true"
                    />
                    <span>{note.color_label}</span>
                    <span aria-hidden="true">·</span>
                    <span>p. {note.page}</span>
                    <span aria-hidden="true">·</span>
                    <span>{formatDate(note.created_at)}</span>
                </span>
            </Link>

            <Menu>
                <MenuButton
                    aria-label={`Mais opções para a nota da página ${note.page}`}
                    className="lm-icon-btn mt-3 mr-3 bg-transparent"
                >
                    <MoreIcon className="h-5 w-5" />
                </MenuButton>
                <MenuItems
                    anchor="bottom end"
                    className="border-linha rounded-control shadow-card z-40 w-44 border bg-white py-1.5 outline-none"
                >
                    <MenuItem>
                        <Link href={note.reader_url} className={itemClass}>
                            Abrir
                        </Link>
                    </MenuItem>
                    <MenuItem>
                        <button
                            type="button"
                            onClick={onEdit}
                            className={itemClass}
                        >
                            Editar
                        </button>
                    </MenuItem>
                    <MenuItem>
                        <button
                            type="button"
                            onClick={onDelete}
                            className={itemClass}
                        >
                            Apagar
                        </button>
                    </MenuItem>
                </MenuItems>
            </Menu>
        </li>
    );
}

function NotesSkeleton() {
    return (
        <div role="status" className="space-y-3">
            <span className="sr-only">A carregar notas…</span>
            <Skeleton className="h-7 w-48" />
            {[0, 1, 2].map((item) => (
                <Skeleton key={item} className="h-28" />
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
    const error = form.errors.body ?? form.errors.color;

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.patch(note.update_url, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <Modal show maxWidth="lg" onClose={onClose}>
            <form onSubmit={submit} className="space-y-5 p-6 sm:p-8">
                <div>
                    <p className="lm-eyebrow">Página {note.page}</p>
                    <DialogTitle className="lm-title-section mt-1">
                        Editar nota
                    </DialogTitle>
                </div>

                {note.selected_text !== null && (
                    <p className="bg-rubor rounded-control px-4 py-3 text-sm leading-6 break-words">
                        “{note.selected_text}”
                    </p>
                )}

                <div>
                    <p className="lm-label">Cor</p>
                    <div
                        className="flex flex-wrap gap-2"
                        role="group"
                        aria-label="Cor da nota"
                    >
                        {colors.map((color) => (
                            <ColorChip
                                key={color.value}
                                label={color.label}
                                hex={color.hex}
                                selected={form.data.color === color.value}
                                onSelect={() =>
                                    form.setData('color', color.value)
                                }
                            />
                        ))}
                    </div>
                </div>

                <div>
                    <label htmlFor="nota-texto" className="lm-label">
                        Texto da nota
                    </label>
                    <textarea
                        id="nota-texto"
                        value={form.data.body}
                        onChange={(event) =>
                            form.setData('body', event.target.value)
                        }
                        rows={5}
                        maxLength={2000}
                        aria-invalid={form.errors.body !== undefined}
                        aria-describedby={
                            error !== undefined ? 'nota-erro' : undefined
                        }
                        className="lm-textarea"
                    />
                    {error !== undefined && (
                        <p
                            id="nota-erro"
                            role="alert"
                            className="lm-error mt-2"
                        >
                            {error}
                        </p>
                    )}
                </div>

                <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <SecondaryButton onClick={onClose}>
                        Cancelar
                    </SecondaryButton>
                    <PrimaryButton disabled={form.processing}>
                        {form.processing ? 'A guardar…' : 'Guardar'}
                    </PrimaryButton>
                </div>
            </form>
        </Modal>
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

    const remove = () => {
        router.delete(note.delete_url, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: onClose,
        });
    };

    return (
        <Modal show maxWidth="md" onClose={onClose}>
            <div className="p-6 sm:p-8">
                <DialogTitle className="lm-title-section">
                    Apagar esta nota?
                </DialogTitle>
                <p className="lm-muted mt-3 text-sm leading-6">
                    A nota da página {note.page} desaparece para sempre.
                </p>

                <div className="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <SecondaryButton onClick={onClose}>
                        Cancelar
                    </SecondaryButton>
                    <DangerButton
                        type="button"
                        onClick={remove}
                        disabled={processing}
                    >
                        {processing ? 'A apagar…' : 'Apagar'}
                    </DangerButton>
                </div>
            </div>
        </Modal>
    );
}
