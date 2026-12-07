import FavoriteButton from '@/Components/FavoriteButton';
import RhythmCard from '@/Components/Reading/RhythmCard';
import type { PageProps } from '@/types';
import type { RhythmState } from '@/types/reading';
import { Head, Link } from '@inertiajs/react';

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

type LibraryProps = PageProps<{
    favorites: FavoriteBook[];
    continue_reading: ContinueReading | null;
    catalog_url: string;
    rhythm: RhythmState;
    medals_url: string;
}>;

function formatPages(value: number): string {
    return `${value} ${value === 1 ? 'página' : 'páginas'}`;
}

function BookIcon({ className = '' }: { className?: string }) {
    return (
        <svg
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.5"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M12 6.5C10.5 4.8 8.4 4 6 4H3v14h3c2.4 0 4.5.8 6 2.5 1.5-1.7 3.6-2.5 6-2.5h3V4h-3c-2.4 0-4.5.8-6 2.5Z" />
            <path d="M12 6.5V20" />
        </svg>
    );
}

function HeartIcon({ className = '' }: { className?: string }) {
    return (
        <svg
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.5"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78Z" />
        </svg>
    );
}

function FavoriteCover({
    book,
}: {
    book: { title: string; cover_url: string | null };
}) {
    if (book.cover_url === null) {
        return (
            <div className="flex h-full w-full flex-col items-center justify-center gap-3 bg-gradient-to-br from-[#F9F5E9] via-[#EFDFC6] to-[#D8C2A4] p-5 text-center text-[#513B2D]">
                <BookIcon className="h-10 w-10 opacity-70" />
                <span className="text-[10px] font-semibold tracking-[0.18em] uppercase">
                    Laudi Maison
                </span>
            </div>
        );
    }

    return (
        <img
            src={book.cover_url}
            alt={`Capa de ${book.title}`}
            loading="lazy"
            decoding="async"
            className="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03] motion-reduce:transition-none motion-reduce:group-hover:scale-100"
        />
    );
}

export default function Index({
    favorites,
    continue_reading,
    catalog_url,
    rhythm,
    medals_url,
    flash,
}: LibraryProps) {
    return (
        <>
            <Head title="A minha biblioteca" />

            <div className="min-h-screen bg-[#F9F5E9] text-[#2A1C13]">
                <header className="border-b border-[#EFDFC6] bg-[#F9F5E9]/90 backdrop-blur">
                    <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6">
                        <Link
                            href={route('home')}
                            className="text-lg font-semibold tracking-wide"
                        >
                            Laudi Maison
                        </Link>

                        <nav className="flex items-center gap-2 text-sm sm:gap-3">
                            <Link
                                href={catalog_url}
                                className="rounded-md px-3 py-2 font-medium text-[#513B2D] transition hover:bg-[#EFDFC6]"
                            >
                                Catálogo
                            </Link>
                            <Link
                                href={route('dashboard')}
                                className="rounded-md px-3 py-2 font-medium text-[#513B2D] transition hover:bg-[#EFDFC6]"
                            >
                                A minha conta
                            </Link>
                        </nav>
                    </div>
                </header>

                <main className="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14">
                    <div className="flex flex-wrap items-end justify-between gap-4">
                        <div className="max-w-2xl">
                            <p className="text-xs font-semibold tracking-[0.2em] text-[#8A6A3A] uppercase">
                                A minha leitura
                            </p>
                            <h1 className="mt-3 font-serif text-3xl font-semibold tracking-tight sm:text-5xl">
                                A minha biblioteca
                            </h1>
                            <p className="mt-4 text-base leading-relaxed text-[#2A1C13]/70 sm:text-lg">
                                Os teus favoritos e as leituras em curso,
                                prontos para voltar quando quiseres.
                            </p>
                        </div>

                        <p className="text-sm text-[#2A1C13]/60">
                            {favorites.length}{' '}
                            {favorites.length === 1 ? 'favorito' : 'favoritos'}
                        </p>
                    </div>

                    <RhythmCard rhythm={rhythm} medalsUrl={medals_url} />

                    {flash.success !== null && (
                        <div
                            role="status"
                            className="mt-6 rounded-xl border border-[#D8C2A4] bg-[#EFDFC6] px-4 py-3 text-sm text-[#2A1C13]"
                        >
                            {flash.success}
                        </div>
                    )}

                    {flash.error !== null && (
                        <div
                            role="alert"
                            className="mt-6 rounded-xl border border-[#D8C2A4] bg-[#EFDFC6] px-4 py-3 text-sm text-[#2A1C13]"
                        >
                            {flash.error}
                        </div>
                    )}

                    {continue_reading !== null && (
                        <section className="mt-8 rounded-2xl border border-[#EFDFC6] bg-[#FDF9ED] p-4 shadow-sm sm:p-5">
                            <div className="flex gap-4">
                                <Link
                                    href={continue_reading.progress.reader_url}
                                    className="hidden w-20 shrink-0 overflow-hidden rounded-lg bg-[#EFDFC6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D] sm:block"
                                    tabIndex={-1}
                                    aria-label={`Continuar ${continue_reading.title}`}
                                >
                                    <div className="aspect-[3/4]">
                                        <FavoriteCover
                                            book={continue_reading}
                                        />
                                    </div>
                                </Link>

                                <div className="min-w-0 flex-1">
                                    <p className="text-[10px] font-semibold tracking-[0.16em] text-[#8A6A3A] uppercase">
                                        Continuar a ler
                                    </p>
                                    <h2 className="mt-1 font-serif text-xl font-semibold sm:text-2xl">
                                        {continue_reading.title}
                                    </h2>

                                    <div className="mt-3">
                                        <div className="h-[3px] w-full rounded-full bg-[#EFDFC6]">
                                            <div
                                                className="h-full rounded-full bg-[#513B2D]"
                                                style={{
                                                    width: `${continue_reading.progress.percentage}%`,
                                                }}
                                            />
                                        </div>
                                        <p className="mt-1 text-[11px] text-[#2A1C13]/60">
                                            {continue_reading.progress.completed
                                                ? 'Concluído'
                                                : `${continue_reading.progress.percentage}% · p. ${continue_reading.progress.last_page} de ${continue_reading.progress.page_count}`}
                                        </p>
                                    </div>

                                    <Link
                                        href={
                                            continue_reading.progress.reader_url
                                        }
                                        className="mt-4 inline-flex min-h-11 items-center rounded-full bg-[#513B2D] px-4 text-sm font-semibold text-[#F9F5E9] transition hover:bg-[#3E2D23] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                                    >
                                        {continue_reading.progress.completed
                                            ? 'Reler'
                                            : 'Continuar'}
                                        <span aria-hidden="true"> →</span>
                                    </Link>
                                </div>
                            </div>
                        </section>
                    )}

                    {favorites.length === 0 ? (
                        <div className="mt-10 flex flex-col items-center rounded-3xl border border-dashed border-[#D8C2A4] bg-[#EFDFC6]/40 px-6 py-16 text-center">
                            <span className="flex h-16 w-16 items-center justify-center rounded-full bg-[#EFDFC6] text-[#513B2D]">
                                <HeartIcon className="h-8 w-8" />
                            </span>
                            <h2 className="mt-5 font-serif text-2xl font-semibold">
                                Ainda não tens favoritos
                            </h2>
                            <p className="mt-2 max-w-md text-sm leading-relaxed text-[#2A1C13]/70">
                                Toca no coração de um livro para o guardares
                                aqui e voltares a ele num instante.
                            </p>
                            <Link
                                href={catalog_url}
                                className="mt-6 rounded-full bg-[#513B2D] px-5 py-3 text-sm font-semibold text-[#F9F5E9] transition hover:bg-[#3E2D23] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                            >
                                Explorar catálogo
                                <span aria-hidden="true"> →</span>
                            </Link>
                        </div>
                    ) : (
                        <div className="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            {favorites.map((book) => (
                                <article
                                    key={book.slug}
                                    className="group flex overflow-hidden rounded-2xl border border-[#EFDFC6] bg-[#FDF9ED] shadow-sm transition hover:-translate-y-0.5 hover:shadow-md motion-reduce:transition-none motion-reduce:hover:translate-y-0 sm:flex-col"
                                >
                                    <div className="relative w-28 shrink-0 self-start sm:w-full sm:self-auto">
                                        <Link
                                            href={book.url}
                                            className="block aspect-[3/4] overflow-hidden bg-[#EFDFC6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                                            tabIndex={-1}
                                            aria-label={`Ver ${book.title}`}
                                        >
                                            <FavoriteCover book={book} />
                                        </Link>
                                        <div className="absolute top-2 right-2">
                                            <FavoriteButton
                                                isFavorite={true}
                                                storeUrl={book.store_url}
                                                removeUrl={book.remove_url}
                                                size="sm"
                                            />
                                        </div>
                                    </div>

                                    <div className="flex min-w-0 flex-1 flex-col p-4 sm:p-5">
                                        <h2 className="text-base leading-snug font-semibold sm:text-lg">
                                            <Link
                                                href={book.url}
                                                className="transition hover:text-[#8A6A3A] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                                            >
                                                {book.title}
                                            </Link>
                                        </h2>

                                        <p className="mt-2 line-clamp-2 text-sm leading-relaxed text-[#2A1C13]/70 sm:line-clamp-3">
                                            {book.summary ??
                                                'Sem descrição disponível.'}
                                        </p>

                                        {book.progress !== null && (
                                            <div className="mt-3">
                                                <div className="h-[3px] w-full rounded-full bg-[#EFDFC6]">
                                                    <div
                                                        className="h-full rounded-full bg-[#513B2D]"
                                                        style={{
                                                            width: `${book.progress.percentage}%`,
                                                        }}
                                                    />
                                                </div>
                                                <p className="mt-1 text-[11px] text-[#2A1C13]/60">
                                                    {book.progress.completed
                                                        ? 'Concluído'
                                                        : `${book.progress.percentage}% · p. ${book.progress.last_page} de ${book.progress.page_count}`}
                                                </p>
                                            </div>
                                        )}

                                        <div className="mt-auto flex items-end justify-between gap-3 border-t border-[#EFDFC6] pt-4">
                                            <p className="text-xs text-[#2A1C13]/60">
                                                {formatPages(book.page_count)}
                                            </p>
                                            <Link
                                                href={book.url}
                                                className="rounded-md px-2 py-1 text-sm font-medium text-[#513B2D] transition hover:bg-[#EFDFC6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                                            >
                                                Ver livro
                                                <span aria-hidden="true">
                                                    {' '}
                                                    →
                                                </span>
                                            </Link>
                                        </div>
                                    </div>
                                </article>
                            ))}
                        </div>
                    )}
                </main>

                <footer className="border-t border-[#EFDFC6]">
                    <div className="mx-auto flex max-w-6xl flex-col gap-1 px-4 py-6 text-sm text-[#2A1C13]/60 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <span>Laudi Maison</span>
                        <span>Os teus livros, no teu ritmo.</span>
                    </div>
                </footer>
            </div>
        </>
    );
}
