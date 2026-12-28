import Modal from '@/Components/Modal';
import Skeleton from '@/Components/ui/Skeleton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { NoteIcon } from '@/reader/icons';
import type { NoteColorValue, ReaderNote } from '@/reader/types';
import type { PageProps } from '@/types';
import { DialogTitle } from '@headlessui/react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEvent, useState, type ReactNode } from 'react';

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

    const applyColor = (nextColor: NoteColorValue | null) => {
        const params: Record<string, string> = {};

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

    const retry = () => applyColor(filters.color);

    return (
        <AuthenticatedLayout>
            <Head title="As minhas notas" />

            <div className="flex flex-col gap-5">
                <h1 className="lm-title-page">As minhas notas</h1>

                <div
                    className="flex flex-wrap gap-1.5"
                    role="group"
                    aria-label="Filtrar por cor"
                >
                    <ColorChip
                        label="Todas"
                        selected={filters.color === null}
                        onSelect={() => applyColor(null)}
                    />
                    {colors.map((color) => (
                        <ColorChip
                            key={color.value}
                            label={color.label}
                            selected={filters.color === color.value}
                            onSelect={() => applyColor(color.value)}
                        />
                    ))}
                </div>

                {loadError ? (
                    <NotesMessage
                        title="Não foi possível carregar as tuas notas."
                        description="Tenta novamente. As notas continuam privadas."
                        action={
                            <button
                                type="button"
                                onClick={retry}
                                className="lm-btn lm-btn-primary lm-btn-sm"
                            >
                                <RefreshIcon />
                                Tentar novamente
                            </button>
                        }
                    />
                ) : loading ? (
                    <NotesSkeleton />
                ) : notes.length === 0 ? (
                    hasActiveFilters ? (
                        <NotesMessage
                            title="Sem notas para estes filtros."
                            action={
                                <button
                                    type="button"
                                    onClick={() => applyColor(null)}
                                    className="lm-btn lm-btn-secondary lm-btn-sm"
                                >
                                    Limpar filtros
                                </button>
                            }
                        />
                    ) : (
                        <NotesMessage
                            title="Ainda não tens notas."
                            description="As notas que escreveres no leitor aparecem aqui."
                            action={
                                <Link
                                    href={library_url}
                                    className="lm-btn lm-btn-primary lm-btn-sm"
                                >
                                    Explorar biblioteca
                                </Link>
                            }
                        />
                    )
                ) : (
                    <div className="flex flex-col gap-5">
                        {groups.map((group) => (
                            <section
                                key={group.book.slug}
                                aria-label={group.book.title}
                                className="flex flex-col gap-5"
                            >
                                <h2 className="text-base leading-6 font-bold break-words">
                                    {group.book.title}
                                </h2>

                                <ul className="grid grid-cols-1 items-start gap-3.5 md:grid-cols-2">
                                    {group.notes.map((note) => (
                                        <NoteCard
                                            key={note.id}
                                            note={note}
                                            hex={
                                                colors.find(
                                                    (color) =>
                                                        color.value ===
                                                        note.color,
                                                )?.hex
                                            }
                                            onEdit={() => setEditing(note)}
                                            onDelete={() => setDeleting(note)}
                                        />
                                    ))}
                                </ul>
                            </section>
                        ))}
                    </div>
                )}

                <p className="text-secundario text-sm">
                    As notas são privadas e só aparecem na tua conta.
                </p>
            </div>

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

function ColorChip({
    label,
    selected,
    onSelect,
}: {
    label: string;
    selected: boolean;
    onSelect: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onSelect}
            aria-pressed={selected}
            className={`min-h-11 cursor-pointer rounded-full border-0 px-3.5 text-base font-bold transition-[transform,filter,background-color] duration-150 active:scale-[0.97] ${
                selected
                    ? 'bg-pessego text-ameixa'
                    : 'bg-rubor text-ameixa hover:brightness-95'
            }`}
        >
            {label}
        </button>
    );
}

function NotesMessage({
    title,
    description,
    action,
}: {
    title: string;
    description?: string;
    action?: ReactNode;
}) {
    return (
        <div className="rounded-card-lg bg-rubor flex flex-col items-center gap-3.5 px-5 py-10 text-center">
            <NoteIcon className="h-10 w-10" />
            <p className="text-base font-bold">{title}</p>
            {description !== undefined && (
                <p className="text-base">{description}</p>
            )}
            {action}
        </div>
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
    const date = formatDate(note.created_at);

    return (
        <li className="rounded-card border-rubor flex flex-col gap-2.5 border-2 bg-white p-[18px]">
            <strong className="flex items-center gap-2 text-base leading-6 font-bold break-words">
                <span
                    className="h-3.5 w-3.5 flex-none rounded-full"
                    style={{ background: hex }}
                    aria-hidden="true"
                />
                <span className="min-w-0 break-words">{noteLabel(note)}</span>
            </strong>

            {note.body !== null && note.body !== '' && (
                <span className="text-base break-words whitespace-pre-wrap">
                    {note.body}
                </span>
            )}

            <span className="text-secundario text-[13px]">
                p. {note.page}
                {date !== '' && <> · {date}</>}
            </span>

            <div className="flex flex-wrap gap-2">
                <Link
                    href={note.reader_url}
                    className="lm-btn lm-btn-soft px-[18px]"
                >
                    <BookOpenIcon />
                    Abrir
                </Link>
                <button
                    type="button"
                    onClick={onEdit}
                    className="lm-btn lm-btn-soft px-[18px]"
                >
                    <EditIcon />
                    Editar
                </button>
                <button
                    type="button"
                    onClick={onDelete}
                    className="lm-btn lm-btn-soft px-[18px]"
                >
                    <TrashIcon />
                    Apagar
                </button>
            </div>
        </li>
    );
}

function NotesSkeleton() {
    return (
        <div role="status" className="space-y-3">
            <span className="sr-only">A carregar notas…</span>
            <Skeleton className="h-6 w-48" />
            <div className="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                {[0, 1].map((item) => (
                    <Skeleton key={item} className="h-48" />
                ))}
            </div>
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
        <Modal show maxWidth="md" onClose={onClose}>
            <form onSubmit={submit} className="flex flex-col gap-4 p-6">
                <DialogTitle className="font-display text-2xl leading-tight font-bold tracking-[-0.01em]">
                    Editar nota
                </DialogTitle>

                {note.selected_text !== null && (
                    <p className="text-secundario text-sm break-words">
                        “{note.selected_text}”
                    </p>
                )}

                <div>
                    <label htmlFor="nota-texto" className="lm-label">
                        Nota
                    </label>
                    <textarea
                        id="nota-texto"
                        value={form.data.body}
                        onChange={(event) =>
                            form.setData('body', event.target.value)
                        }
                        rows={4}
                        maxLength={2000}
                        aria-invalid={form.errors.body !== undefined}
                        aria-describedby={
                            error !== undefined ? 'nota-erro' : undefined
                        }
                        className="lm-textarea border-rubor focus:border-framboesa rounded-xl border-2 px-2.5 py-2.5"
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

                <div
                    className="flex gap-1.5"
                    role="group"
                    aria-label="Cor da nota"
                >
                    {colors.map((color) => (
                        <button
                            key={color.value}
                            type="button"
                            aria-label={color.label}
                            aria-pressed={form.data.color === color.value}
                            onClick={() => form.setData('color', color.value)}
                            className={`h-11 w-11 cursor-pointer rounded-full border-[3px] p-0 transition-transform active:scale-[0.97] ${
                                form.data.color === color.value
                                    ? 'border-ameixa'
                                    : 'border-white'
                            }`}
                            style={{ background: color.hex }}
                        />
                    ))}
                </div>

                <div className="flex flex-wrap justify-end gap-2.5">
                    <button
                        type="button"
                        onClick={onClose}
                        className="lm-btn lm-btn-soft px-5"
                    >
                        <CloseIcon />
                        Cancelar
                    </button>
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="lm-btn lm-btn-primary px-5"
                    >
                        <CheckIcon />
                        {form.processing ? 'A guardar…' : 'Guardar'}
                    </button>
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
            <div className="flex flex-col gap-4 p-6">
                <DialogTitle className="font-display text-2xl leading-tight font-bold tracking-[-0.01em]">
                    Apagar esta nota?
                </DialogTitle>
                <p>Não a podes recuperar depois.</p>

                <div className="flex flex-wrap justify-end gap-2.5">
                    <button
                        type="button"
                        onClick={onClose}
                        className="lm-btn lm-btn-soft px-5"
                    >
                        <EditIcon />
                        Manter nota
                    </button>
                    <button
                        type="button"
                        onClick={remove}
                        disabled={processing}
                        className="lm-btn lm-btn-primary px-5"
                    >
                        <TrashIcon />
                        {processing ? 'A apagar…' : 'Apagar nota'}
                    </button>
                </div>
            </div>
        </Modal>
    );
}

function IconFrame({ children }: { children: ReactNode }) {
    return (
        <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.9"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            className="flex-none"
        >
            {children}
        </svg>
    );
}

function BookOpenIcon() {
    return (
        <IconFrame>
            <path d="M12 6c-3-2-6-2-9-1v13c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1zM12 6v13" />
        </IconFrame>
    );
}

function EditIcon() {
    return (
        <IconFrame>
            <path d="M4 20h4L19 9l-4-4L4 16z" />
        </IconFrame>
    );
}

function TrashIcon() {
    return (
        <IconFrame>
            <path d="M5 7h14M9 7V4h6v3M7 7l1 13h8l1-13" />
        </IconFrame>
    );
}

function CloseIcon() {
    return (
        <IconFrame>
            <path d="M6 6l12 12M18 6L6 18" />
        </IconFrame>
    );
}

function CheckIcon() {
    return (
        <IconFrame>
            <path d="M5 12l5 5 9-10" />
        </IconFrame>
    );
}

function RefreshIcon() {
    return (
        <IconFrame>
            <path d="M20 12a8 8 0 11-3-6M20 4v5h-5" />
        </IconFrame>
    );
}
