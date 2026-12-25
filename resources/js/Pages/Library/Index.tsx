import FavoriteButton from '@/Components/FavoriteButton';
import ReadingProgressBar from '@/Components/Reading/ReadingProgressBar';
import RhythmCard from '@/Components/Reading/RhythmCard';
import Badge from '@/Components/ui/Badge';
import BookCover from '@/Components/ui/BookCover';
import EmptyState from '@/Components/ui/EmptyState';
import Notice from '@/Components/ui/Notice';
import PageHeader from '@/Components/ui/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { BookOpenIcon } from '@/reader/icons';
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

function BookProgress({
    title,
    progress,
}: {
    title: string;
    progress: ReadingProgressState;
}) {
    return (
        <div className="mt-4">
            <ReadingProgressBar
                value={progress.percentage}
                label={`Progresso em ${title}`}
            />
            <p className="lm-muted mt-1.5 text-sm">
                {progress.completed
                    ? 'Concluído'
                    : `${progress.percentage}% · p. ${progress.last_page} de ${progress.page_count}`}
            </p>
        </div>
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
        <AuthenticatedLayout>
            <Head title="A minha biblioteca" />

            <PageHeader
                eyebrow="A minha leitura"
                title="A minha biblioteca"
                description="Os teus favoritos e as leituras em curso, prontos para voltar quando quiseres."
                aside={
                    favorites.length > 0 && (
                        <Link
                            href={catalog_url}
                            className="lm-btn lm-btn-secondary lm-btn-sm"
                        >
                            Explorar catálogo
                        </Link>
                    )
                }
            />

            {flash.success !== null && (
                <Notice tone="success">{flash.success}</Notice>
            )}

            {flash.error !== null && (
                <Notice tone="error">{flash.error}</Notice>
            )}

            {continue_reading !== null && (
                <section
                    aria-labelledby="continuar-titulo"
                    className="bg-rubor rounded-card-lg flex items-center gap-5 p-5 sm:gap-8 sm:p-8"
                >
                    <BookCover
                        title={continue_reading.title}
                        coverUrl={continue_reading.cover_url}
                        className="w-24 shrink-0 self-start sm:w-36"
                    />
                    <div className="min-w-0 flex-1">
                        <p className="lm-eyebrow">Continuar a ler</p>
                        <h2
                            id="continuar-titulo"
                            className="lm-title-section mt-1 break-words"
                        >
                            {continue_reading.title}
                        </h2>
                        <div className="rounded-control mt-4 bg-white px-4 pt-0.5 pb-3">
                            <BookProgress
                                title={continue_reading.title}
                                progress={continue_reading.progress}
                            />
                        </div>
                        <Link
                            href={continue_reading.progress.reader_url}
                            className="lm-btn lm-btn-primary mt-5"
                        >
                            {continue_reading.progress.completed
                                ? 'Reler'
                                : 'Continuar'}
                        </Link>
                    </div>
                </section>
            )}

            <section aria-label="Favoritos" className="space-y-5">
                {favorites.length === 0 ? (
                    <EmptyState
                        icon={<BookOpenIcon className="h-6 w-6" />}
                        title="Ainda não tens favoritos"
                        description="Toca no coração de um livro para o guardares aqui e voltares a ele num instante."
                        action={
                            <Link
                                href={catalog_url}
                                className="lm-btn lm-btn-primary"
                            >
                                Explorar catálogo
                            </Link>
                        }
                    />
                ) : (
                    <>
                        <div className="flex items-center justify-between gap-3">
                            <h2
                                id="favoritos-titulo"
                                className="lm-title-section"
                            >
                                Favoritos
                            </h2>
                            <Badge>
                                {favorites.length}{' '}
                                {favorites.length === 1
                                    ? 'favorito'
                                    : 'favoritos'}
                            </Badge>
                        </div>
                        <ul className="grid grid-cols-1 gap-5 md:grid-cols-2">
                            {favorites.map((book) => (
                                <li
                                    key={book.slug}
                                    className="lm-card lm-card-flat flex gap-4"
                                >
                                    <BookCover
                                        title={book.title}
                                        coverUrl={book.cover_url}
                                        className="w-24 shrink-0 self-start sm:w-28"
                                    />
                                    <div className="flex min-w-0 flex-1 flex-col">
                                        <div className="flex items-start justify-between gap-2">
                                            <h3 className="font-display min-w-0 pt-2 text-lg leading-6 font-bold break-words">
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
                                        <p className="lm-muted mt-2 line-clamp-3 text-sm leading-6">
                                            {book.summary ??
                                                'Sem descrição disponível.'}
                                        </p>
                                        {book.progress !== null && (
                                            <BookProgress
                                                title={book.title}
                                                progress={book.progress}
                                            />
                                        )}
                                        <p className="lm-muted mt-auto pt-3 text-sm">
                                            {book.page_count}{' '}
                                            {book.page_count === 1
                                                ? 'página'
                                                : 'páginas'}
                                        </p>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </>
                )}
            </section>

            <RhythmCard rhythm={rhythm} medalsUrl={medals_url} />
        </AuthenticatedLayout>
    );
}
