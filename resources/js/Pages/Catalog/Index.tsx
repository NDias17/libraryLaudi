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

function EbookCover({ ebook }: { ebook: EbookCard }) {
    if (ebook.cover_url === null) {
        return (
            <div className="flex h-full w-full flex-col items-center justify-center gap-2 bg-gradient-to-br from-[#EFDFC6] via-[#F9F5E9] to-[#EFDFC6] p-3 text-center text-[#513B2D] sm:gap-3 sm:p-6">
                <BookIcon className="h-8 w-8 opacity-70 sm:h-12 sm:w-12" />
                <span className="font-landing-ui text-[10px] font-semibold tracking-[0.16em] uppercase sm:text-xs sm:tracking-[0.18em]">
                    Laudi Maison
                </span>
            </div>
        );
    }

    return (
        <img
            src={ebook.cover_url}
            alt={`Capa de ${ebook.title}`}
            loading="lazy"
            decoding="async"
            className="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03] motion-reduce:transition-none motion-reduce:group-hover:scale-100"
        />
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
        >
            <Seo seo={seo} />

            <div className="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
                <div className="max-w-2xl">
                    <p className="font-landing-ui text-[11px] font-bold tracking-[0.18em] text-[#513B2D] uppercase">
                        Catálogo
                    </p>
                    <h1 className="font-landing-display mt-3 text-3xl font-semibold tracking-tight text-[#513B2D] sm:text-5xl">
                        Biblioteca
                    </h1>
                    <p className="font-landing-editorial mt-4 text-lg leading-8 text-[#2A1C13]/75">
                        Ebooks de maquilhagem da Laudi Maison para ler no
                        telemóvel, ao teu ritmo.
                    </p>
                </div>

                <div className="font-landing-ui mt-8 flex items-center justify-between gap-4 border-b border-[#513B2D]/15 pb-3 text-sm text-[#2A1C13]/60 sm:mt-10">
                    <span>
                        {ebooks.total} {ebooks.total === 1 ? 'livro' : 'livros'}
                    </span>
                    {ebooks.last_page > 1 && (
                        <span>
                            Página {ebooks.current_page} de {ebooks.last_page}
                        </span>
                    )}
                </div>

                {ebooks.data.length === 0 ? (
                    <div className="mt-10 flex flex-col items-center rounded-3xl border border-dashed border-[#513B2D]/25 bg-[#EFDFC6]/50 px-6 py-16 text-center">
                        <BookIcon className="h-14 w-14 text-[#513B2D]/60" />
                        <h2 className="font-landing-display mt-5 text-xl font-semibold text-[#513B2D]">
                            Ainda não há livros publicados
                        </h2>
                        <p className="font-landing-ui mt-2 max-w-md text-sm leading-6 text-[#2A1C13]/70">
                            Assim que um Ebook for publicado, aparece aqui para
                            ser descoberto.
                        </p>
                        <Link
                            href={navigation.home}
                            className="font-landing-ui mt-6 rounded-lg border border-[#513B2D]/25 px-5 py-3 text-sm font-semibold text-[#513B2D] transition hover:border-[#513B2D]/60"
                        >
                            Voltar ao início
                        </Link>
                    </div>
                ) : (
                    <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {ebooks.data.map((ebook) => (
                            <article
                                key={ebook.slug}
                                className="group flex overflow-hidden rounded-2xl border border-[#513B2D]/15 bg-[#F9F5E9] shadow-sm transition hover:-translate-y-0.5 hover:shadow-md motion-reduce:transition-none motion-reduce:hover:translate-y-0 sm:flex-col"
                            >
                                <Link
                                    href={ebook.url}
                                    className="relative block aspect-[3/4] w-28 shrink-0 self-start overflow-hidden bg-[#EFDFC6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D] sm:w-full sm:self-auto"
                                    tabIndex={-1}
                                    aria-label={`Ver ${ebook.title}`}
                                >
                                    <EbookCover ebook={ebook} />
                                </Link>

                                <div className="flex min-w-0 flex-1 flex-col p-4 sm:p-5">
                                    <h2 className="font-landing-display text-base leading-snug font-semibold text-[#513B2D] sm:text-lg">
                                        <Link
                                            href={ebook.url}
                                            className="transition hover:text-[#2A1C13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                                        >
                                            {ebook.title}
                                        </Link>
                                    </h2>

                                    <RatingSummary
                                        summary={ebook.rating}
                                        className="mt-2"
                                    />

                                    <p className="font-landing-ui mt-2 line-clamp-2 text-sm leading-6 text-[#2A1C13]/70 sm:line-clamp-3">
                                        {ebook.summary ??
                                            'Sem descrição disponível.'}
                                    </p>

                                    <div className="mt-auto flex items-end justify-between gap-3 border-t border-[#513B2D]/10 pt-4">
                                        <div>
                                            <p className="font-landing-ui text-base font-semibold text-[#2A1C13]">
                                                {pricesValidated
                                                    ? formatPrice(
                                                          ebook.price_kz,
                                                      )
                                                    : content[
                                                          'landing.books.price_note'
                                                      ]}
                                            </p>
                                            <p className="font-landing-ui mt-0.5 text-xs text-[#2A1C13]/60">
                                                {formatPages(ebook.page_count)}
                                            </p>
                                        </div>

                                        <Link
                                            href={ebook.url}
                                            className="font-landing-ui rounded-md px-2 py-1 text-sm font-semibold text-[#513B2D] transition hover:bg-[#EFDFC6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                                        >
                                            Ver livro
                                            <span aria-hidden="true"> →</span>
                                        </Link>
                                    </div>
                                </div>
                            </article>
                        ))}
                    </div>
                )}

                {ebooks.last_page > 1 && (
                    <nav
                        aria-label="Paginação da biblioteca"
                        className="font-landing-ui mt-10 flex items-center justify-between gap-4 border-t border-[#513B2D]/15 pt-6"
                    >
                        {ebooks.prev_page_url ? (
                            <Link
                                href={ebooks.prev_page_url}
                                className="rounded-md border border-[#513B2D]/25 px-4 py-2 text-sm font-semibold text-[#513B2D] transition hover:border-[#513B2D]/60"
                            >
                                Anterior
                            </Link>
                        ) : (
                            <span
                                aria-disabled="true"
                                className="rounded-md border border-[#513B2D]/10 px-4 py-2 text-sm font-medium text-[#2A1C13]/35"
                            >
                                Anterior
                            </span>
                        )}

                        <span className="text-sm text-[#2A1C13]/60">
                            Página {ebooks.current_page} de {ebooks.last_page}
                        </span>

                        {ebooks.next_page_url ? (
                            <Link
                                href={ebooks.next_page_url}
                                className="rounded-md border border-[#513B2D]/25 px-4 py-2 text-sm font-semibold text-[#513B2D] transition hover:border-[#513B2D]/60"
                            >
                                Seguinte
                            </Link>
                        ) : (
                            <span
                                aria-disabled="true"
                                className="rounded-md border border-[#513B2D]/10 px-4 py-2 text-sm font-medium text-[#2A1C13]/35"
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
