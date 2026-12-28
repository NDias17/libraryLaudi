import FavoriteButton from '@/Components/FavoriteButton';
import ReadingProgressBar from '@/Components/Reading/ReadingProgressBar';
import BookCover from '@/Components/ui/BookCover';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { BookOpenIcon, ResetIcon } from '@/reader/icons';
import type { PageProps } from '@/types';
import type { RhythmState } from '@/types/reading';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

interface ReadingProgressState {
    last_page: number;
    page_count: number;
    percentage: number;
    completed: boolean;
    reader_url: string;
}

interface FavoriteBook {
    slug: string;
    title: string;
    summary: string | null;
    cover_url: string | null;
    page_count: number;
    url: string;
    store_url: string;
    remove_url: string;
    progress: ReadingProgressState | null;
}

interface ContinueReading {
    title: string;
    cover_url: string | null;
    progress: ReadingProgressState;
}

interface LibraryBook {
    slug: string;
    title: string;
    cover_url: string | null;
    page_count: number;
    url: string;
    progress: ReadingProgressState | null;
    action_url: string;
}

interface PendingPurchase {
    title: string;
    status: string;
    status_label: string;
    url: string;
}

type LibraryProps = PageProps<{
    favorites: FavoriteBook[];
    continue_reading: ContinueReading | null;
    reading: LibraryBook[];
    to_start: LibraryBook[];
    completed: LibraryBook[];
    pending_purchase: PendingPurchase | null;
    catalog_url: string;
    rhythm: RhythmState;
    medals_url: string;
}>;

type BookVariant = 'reading' | 'to_start' | 'completed';
type Tab = 'books' | 'favorites';

const bookVariant: Record<
    BookVariant,
    {
        tone: 'default' | 'accent' | 'dark';
        status: (book: LibraryBook) => string;
        action: string;
        buttonClass: string;
        icon: 'book' | 'reset';
    }
> = {
    reading: {
        tone: 'default',
        status: (book) =>
            book.progress !== null
                ? `Página ${book.progress.last_page} de ${book.progress.page_count}`
                : 'Em leitura',
        action: 'Continuar a ler',
        buttonClass: 'lm-btn-primary',
        icon: 'book',
    },
    to_start: {
        tone: 'accent',
        status: () => 'Ainda não abriste',
        action: 'Ler Ebook',
        buttonClass: 'lm-btn-secondary',
        icon: 'book',
    },
    completed: {
        tone: 'dark',
        status: () => 'Concluído',
        action: 'Reler',
        buttonClass: 'lm-btn-soft',
        icon: 'reset',
    },
};

function BookCard({
    book,
    variant,
}: {
    book: LibraryBook;
    variant: BookVariant;
}) {
    const config = bookVariant[variant];
    const progress = book.progress;
    const progressValue =
        variant === 'completed'
            ? 100
            : variant === 'reading'
              ? (progress?.percentage ?? 0)
              : 0;

    return (
        <article className="border-rubor flex gap-4 rounded-[24px] border-2 p-4">
            <BookCover
                title={book.title}
                coverUrl={book.cover_url}
                tone={config.tone}
                className="w-24 shrink-0 self-start"
            />
            <div className="flex min-w-0 flex-1 flex-col gap-2">
                <strong className="text-[17px] leading-snug font-bold break-words">
                    {book.title}
                </strong>
                <span className="text-secundario text-sm leading-5">
                    {config.status(book)}
                </span>
                <ReadingProgressBar
                    value={progressValue}
                    label={`Progresso em ${book.title}`}
                    className="h-3.5"
                />
                <Link
                    href={book.action_url}
                    className={`lm-btn lm-btn-sm mt-auto w-full ${config.buttonClass}`}
                >
                    {config.icon === 'book' ? (
                        <BookOpenIcon
                            className="h-[18px] w-[18px] shrink-0"
                            strokeWidth={1.9}
                        />
                    ) : (
                        <ResetIcon
                            className="h-[18px] w-[18px] shrink-0"
                            strokeWidth={1.9}
                        />
                    )}
                    {config.action}
                </Link>
            </div>
        </article>
    );
}

function BookSection({
    title,
    books,
    variant,
}: {
    title: string;
    books: LibraryBook[];
    variant: BookVariant;
}) {
    if (books.length === 0) {
        return null;
    }

    return (
        <section className="flex flex-col gap-3.5">
            <h2 className="lm-title-section">{title}</h2>
            <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                {books.map((book) => (
                    <BookCard key={book.slug} book={book} variant={variant} />
                ))}
            </div>
        </section>
    );
}

function PendingPurchaseBanner({ purchase }: { purchase: PendingPurchase }) {
    const label =
        purchase.status === 'aguarda_comprovativo'
            ? 'Compra aguarda comprovativo:'
            : 'Compra em validação:';

    return (
        <Link
            href={purchase.url}
            className="bg-pessego text-ameixa lm-press flex justify-between gap-3 rounded-[16px] px-[18px] py-3.5 no-underline"
        >
            <span className="min-w-0 break-words">
                <strong>{label}</strong> {purchase.title}
            </span>
            <strong className="shrink-0 text-right">Ver estado</strong>
        </Link>
    );
}

function CatalogEmptyState({
    title,
    description,
    catalogUrl,
}: {
    title: string;
    description: string;
    catalogUrl: string;
}) {
    return (
        <div className="bg-rubor rounded-card-lg flex flex-col items-center gap-3.5 px-6 py-10 text-center">
            <h2 className="lm-title-section">{title}</h2>
            <p className="text-ameixa">{description}</p>
            <Link href={catalogUrl} className="lm-btn lm-btn-primary">
                <BookOpenIcon
                    className="h-[18px] w-[18px] shrink-0"
                    strokeWidth={1.9}
                />
                Explorar catálogo
            </Link>
        </div>
    );
}

export default function Index({
    favorites,
    reading,
    to_start,
    completed,
    pending_purchase,
    catalog_url,
}: LibraryProps) {
    const [tab, setTab] = useState<Tab>('books');
    const hasBooks =
        reading.length > 0 || to_start.length > 0 || completed.length > 0;

    return (
        <AuthenticatedLayout>
            <Head title="A minha biblioteca" />

            <div className="flex flex-col gap-6">
                <h1 className="lm-title-page">A minha biblioteca</h1>

                <div role="group" aria-label="Vista" className="lm-tabs">
                    <button
                        type="button"
                        aria-pressed={tab === 'books'}
                        onClick={() => setTab('books')}
                        className="lm-tab focus-visible:outline-ameixa focus-visible:outline-3 focus-visible:outline-offset-2"
                    >
                        Os meus livros
                    </button>
                    <button
                        type="button"
                        aria-pressed={tab === 'favorites'}
                        onClick={() => setTab('favorites')}
                        className="lm-tab focus-visible:outline-ameixa focus-visible:outline-3 focus-visible:outline-offset-2"
                    >
                        Favoritos
                    </button>
                </div>

                {tab === 'books' && (
                    <div className="flex flex-col gap-7">
                        {pending_purchase !== null && (
                            <PendingPurchaseBanner
                                purchase={pending_purchase}
                            />
                        )}

                        {hasBooks ? (
                            <>
                                <BookSection
                                    title="A ler"
                                    books={reading}
                                    variant="reading"
                                />
                                <BookSection
                                    title="Por começar"
                                    books={to_start}
                                    variant="to_start"
                                />
                                <BookSection
                                    title="Concluídos"
                                    books={completed}
                                    variant="completed"
                                />
                            </>
                        ) : (
                            <CatalogEmptyState
                                title="Ainda não tens livros na tua biblioteca"
                                description="Explora o catálogo e compra o teu primeiro ebook para começares a ler aqui."
                                catalogUrl={catalog_url}
                            />
                        )}
                    </div>
                )}

                {tab === 'favorites' && (
                    <div className="flex flex-col gap-7">
                        {favorites.length === 0 ? (
                            <CatalogEmptyState
                                title="Ainda não tens favoritos"
                                description="Toca no coração de um livro para o guardares aqui."
                                catalogUrl={catalog_url}
                            />
                        ) : (
                            <ul className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                {favorites.map((book) => (
                                    <li
                                        key={book.slug}
                                        className="border-rubor flex gap-4 rounded-[24px] border-2 p-4"
                                    >
                                        <BookCover
                                            title={book.title}
                                            coverUrl={book.cover_url}
                                            className="w-24 shrink-0 self-start"
                                        />
                                        <div className="flex min-w-0 flex-1 flex-col gap-2">
                                            <div className="flex items-start justify-between gap-2">
                                                <h3 className="font-display min-w-0 pt-1 text-[17px] leading-snug font-bold break-words">
                                                    <Link
                                                        href={book.url}
                                                        className="text-ameixa hover:text-framboesa"
                                                    >
                                                        {book.title}
                                                    </Link>
                                                </h3>
                                                <FavoriteButton
                                                    isFavorite={true}
                                                    storeUrl={book.store_url}
                                                    removeUrl={book.remove_url}
                                                />
                                            </div>
                                            <p className="lm-muted line-clamp-3 text-sm leading-5">
                                                {book.summary ??
                                                    'Sem descrição disponível.'}
                                            </p>
                                            {book.progress !== null && (
                                                <div className="space-y-1.5">
                                                    <ReadingProgressBar
                                                        value={
                                                            book.progress
                                                                .completed
                                                                ? 100
                                                                : book.progress
                                                                      .percentage
                                                        }
                                                        label={`Progresso em ${book.title}`}
                                                        className="h-3.5"
                                                    />
                                                    <p className="lm-muted text-sm">
                                                        {book.progress.completed
                                                            ? 'Concluído'
                                                            : `Página ${book.progress.last_page} de ${book.progress.page_count}`}
                                                    </p>
                                                </div>
                                            )}
                                            <div className="mt-auto flex flex-wrap items-center justify-between gap-2 pt-1">
                                                <span className="lm-muted text-sm">
                                                    {book.page_count}{' '}
                                                    {book.page_count === 1
                                                        ? 'página'
                                                        : 'páginas'}
                                                </span>
                                                <Link
                                                    href={book.url}
                                                    className="lm-btn lm-btn-secondary lm-btn-sm"
                                                >
                                                    Ver livro
                                                </Link>
                                            </div>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
