import BookCover from '@/Components/Public/BookCover';
import PublicLayout from '@/Components/Public/PublicLayout';
import RatingSummary from '@/Components/Reviews/RatingSummary';
import Seo from '@/Components/Seo';
import type { PageProps } from '@/types';
import type {
    PublicContent,
    PublicNavigation,
    PublicSite,
} from '@/types/public';
import type { SeoData } from '@/types/seo';
import { Link } from '@inertiajs/react';
import '../../../css/landing.css';

interface EbookCard {
    slug: string;
    title: string;
    summary: string | null;
    cover_url: string | null;
    price_kz: number;
    page_count: number;
    url: string;
    rating: { count: number; average: string | null };
}

interface PaginatedEbooks {
    data: EbookCard[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

type CatalogProps = PageProps<{
    site: PublicSite;
    content: PublicContent;
    navigation: PublicNavigation;
    provisional: boolean;
    ebooks: PaginatedEbooks;
    seo: SeoData;
}>;

const priceFormatter = new Intl.NumberFormat('pt-PT', {
    maximumFractionDigits: 0,
    useGrouping: 'always',
});

function formatPrice(value: number): string {
    return `${priceFormatter.format(value)} Kz`;
}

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
            strokeWidth="1.9"
            aria-hidden="true"
        >
            <path d="M12 6c-3-2-6-2-9-1v13c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1zM12 6v13" />
        </svg>
    );
}

function EyeIcon() {
    return (
        <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.9"
            aria-hidden="true"
            className="flex-none"
        >
            <path d="M3 12s3-6 9-6 9 6 9 6-3 6-9 6-9-6-9-6zM12 10a2 2 0 100 4 2 2 0 000-4z" />
        </svg>
    );
}

export default function Index({
    auth,
    content,
    ebooks,
    navigation,
    provisional,
    seo,
    site,
}: CatalogProps) {
    const pricesValidated = content['landing.books.prices_validated'];

    return (
        <PublicLayout
            site={site}
            navigation={navigation}
            content={content}
            isAuthenticated={auth.user !== null}
            provisional={provisional}
            footerVariant="compact"
        >
            <Seo seo={seo} />

            <div className="mx-auto flex max-w-[1440px] flex-col gap-6 px-5 pt-8 pb-10 md:px-10 md:pt-10 md:pb-12">
                <div className="flex flex-wrap items-baseline justify-between gap-3">
                    <h1 className="font-display text-ameixa m-0 text-[30px] leading-[1.1] font-bold tracking-[-0.01em] md:text-[40px]">
                        Biblioteca
                    </h1>
                    {ebooks.data.length > 0 && (
                        <span className="text-secundario text-sm">
                            {ebooks.total}{' '}
                            {ebooks.total === 1 ? 'livro' : 'livros'}
                        </span>
                    )}
                </div>

                {ebooks.data.length === 0 ? (
                    <div className="bg-rubor text-ameixa flex flex-col items-center gap-3 rounded-[28px] px-6 py-12 text-center">
                        <BookIcon className="h-10 w-10" />
                        <strong className="font-display text-2xl font-bold tracking-[-0.01em]">
                            Ainda não há livros publicados
                        </strong>
                        <span>Volta em breve.</span>
                    </div>
                ) : (
                    <div className="grid grid-cols-2 gap-x-4 gap-y-7 md:grid-cols-3 lg:grid-cols-4">
                        {ebooks.data.map((ebook, index) => (
                            <article
                                key={ebook.slug}
                                className="flex min-w-0 flex-col items-start gap-2"
                            >
                                <Link
                                    href={ebook.url}
                                    tabIndex={-1}
                                    aria-label={`Ver ${ebook.title}`}
                                    className="bg-rubor focus-visible:outline-ameixa flex w-full justify-center rounded-[20px] px-0 py-[18px] focus-visible:outline-3 focus-visible:outline-offset-2"
                                >
                                    <BookCover
                                        title={ebook.title}
                                        coverUrl={ebook.cover_url}
                                        colorIndex={index % 4}
                                        size="sm"
                                        decorative
                                        priority={index < 4}
                                        lazy={index >= 4}
                                    />
                                </Link>

                                <span className="text-secundario text-[13px]">
                                    Ebook · {formatPages(ebook.page_count)}
                                </span>
                                <strong className="text-ameixa text-[17px] leading-snug font-semibold">
                                    {ebook.title}
                                </strong>
                                <span className="text-secundario line-clamp-2 text-sm leading-5">
                                    {ebook.summary ??
                                        'Sem descrição disponível.'}
                                </span>
                                <RatingSummary summary={ebook.rating} />
                                <strong className="text-ameixa">
                                    {pricesValidated
                                        ? formatPrice(ebook.price_kz)
                                        : content['landing.books.price_note']}
                                </strong>
                                <Link
                                    href={ebook.url}
                                    className="text-framboesa hover:text-ameixa lm-press inline-flex min-h-11 items-center gap-2 font-bold"
                                >
                                    <EyeIcon />
                                    Ver livro
                                </Link>
                            </article>
                        ))}
                    </div>
                )}

                {ebooks.last_page > 1 && (
                    <nav
                        aria-label="Paginação da biblioteca"
                        className="border-rubor mt-2 flex items-center justify-between gap-4 border-t-2 pt-6"
                    >
                        {ebooks.prev_page_url ? (
                            <Link
                                href={ebooks.prev_page_url}
                                preserveScroll
                                className="lm-btn lm-btn-secondary lm-btn-sm"
                            >
                                Anterior
                            </Link>
                        ) : (
                            <span
                                aria-disabled="true"
                                className="lm-btn lm-btn-secondary lm-btn-sm opacity-45"
                            >
                                Anterior
                            </span>
                        )}

                        <span className="text-secundario text-center text-sm">
                            Página {ebooks.current_page} de {ebooks.last_page}
                        </span>

                        {ebooks.next_page_url ? (
                            <Link
                                href={ebooks.next_page_url}
                                preserveScroll
                                className="lm-btn lm-btn-secondary lm-btn-sm"
                            >
                                Seguinte
                            </Link>
                        ) : (
                            <span
                                aria-disabled="true"
                                className="lm-btn lm-btn-secondary lm-btn-sm opacity-45"
                            >
                                Seguinte
                            </span>
                        )}
                    </nav>
                )}
            </div>
        </PublicLayout>
    );
}
