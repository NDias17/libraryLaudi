import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

interface EbookCard {
    slug: string;
    title: string;
    summary: string | null;
    cover_url: string | null;
    price_kz: number;
    page_count: number;
    url: string;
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
    ebooks: PaginatedEbooks;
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
            <div className="flex h-full w-full flex-col items-center justify-center gap-2 bg-gradient-to-br from-amber-100 via-stone-100 to-stone-200 p-3 text-center text-stone-500 sm:gap-3 sm:p-6">
                <BookIcon className="h-8 w-8 text-amber-700/70 sm:h-12 sm:w-12" />
                <span className="text-[10px] font-medium tracking-[0.16em] uppercase sm:text-xs sm:tracking-[0.18em]">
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

export default function Index({ auth, ebooks }: CatalogProps) {
    return (
        <>
            <Head title="Biblioteca" />

            <div className="min-h-screen bg-[#faf7f2] text-stone-900">
                <header className="border-b border-stone-200/80 bg-[#faf7f2]/90 backdrop-blur">
                    <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6">
                        <Link
                            href={route('home')}
                            className="text-lg font-semibold tracking-wide text-stone-900"
                        >
                            Laudi Maison
                        </Link>

                        <nav className="flex items-center gap-2 text-sm sm:gap-3">
                            {auth.user ? (
                                <>
                                    {auth.user.role === 'leitor' && (
                                        <Link
                                            href={route('library.index')}
                                            className="rounded-md px-3 py-2 font-medium text-stone-700 transition hover:text-stone-950"
                                        >
                                            A minha biblioteca
                                        </Link>
                                    )}
                                    <Link
                                        href={route('dashboard')}
                                        className="rounded-md px-3 py-2 font-medium text-stone-700 transition hover:text-stone-950"
                                    >
                                        A minha conta
                                    </Link>
                                </>
                            ) : (
                                <>
                                    <Link
                                        href={route('login')}
                                        className="rounded-md px-3 py-2 font-medium text-stone-700 transition hover:text-stone-950"
                                    >
                                        Entrar
                                    </Link>
                                    <Link
                                        href={route('register')}
                                        className="rounded-md bg-stone-900 px-4 py-2 font-medium text-white transition hover:bg-stone-700"
                                    >
                                        Criar conta
                                    </Link>
                                </>
                            )}
                        </nav>
                    </div>
                </header>

                <main className="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14">
                    <div className="max-w-2xl">
                        <p className="text-xs font-semibold tracking-[0.2em] text-amber-700 uppercase">
                            Catálogo
                        </p>
                        <h1 className="mt-3 text-3xl font-semibold tracking-tight sm:text-5xl">
                            Biblioteca
                        </h1>
                        <p className="mt-4 text-base leading-relaxed text-stone-600 sm:text-lg">
                            Ebooks de maquilhagem da Laudi Maison para ler no
                            telemóvel, ao teu ritmo.
                        </p>
                    </div>

                    <div className="mt-8 flex items-center justify-between gap-4 border-b border-stone-200 pb-3 text-sm text-stone-500 sm:mt-10">
                        <span>
                            {ebooks.total}{' '}
                            {ebooks.total === 1 ? 'livro' : 'livros'}
                        </span>
                        {ebooks.last_page > 1 && (
                            <span>
                                Página {ebooks.current_page} de{' '}
                                {ebooks.last_page}
                            </span>
                        )}
                    </div>

                    {ebooks.data.length === 0 ? (
                        <div className="mt-10 flex flex-col items-center rounded-3xl border border-dashed border-stone-300 bg-white/60 px-6 py-16 text-center">
                            <BookIcon className="h-14 w-14 text-amber-700/60" />
                            <h2 className="mt-5 text-xl font-semibold">
                                Ainda não há livros publicados
                            </h2>
                            <p className="mt-2 max-w-md text-sm leading-relaxed text-stone-600">
                                Assim que um Ebook for publicado, aparece aqui
                                para ser descoberto.
                            </p>
                            <Link
                                href={route('home')}
                                className="mt-6 rounded-md border border-stone-300 px-5 py-3 text-sm font-medium text-stone-800 transition hover:border-stone-500"
                            >
                                Voltar ao início
                            </Link>
                        </div>
                    ) : (
                        <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            {ebooks.data.map((ebook) => (
                                <article
                                    key={ebook.slug}
                                    className="group flex overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md motion-reduce:transition-none motion-reduce:hover:translate-y-0 sm:flex-col"
                                >
                                    <Link
                                        href={ebook.url}
                                        className="relative block aspect-[3/4] w-28 shrink-0 self-start overflow-hidden bg-stone-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700 sm:w-full sm:self-auto"
                                        tabIndex={-1}
                                        aria-label={`Ver ${ebook.title}`}
                                    >
                                        <EbookCover ebook={ebook} />
                                    </Link>

                                    <div className="flex min-w-0 flex-1 flex-col p-4 sm:p-5">
                                        <h2 className="text-base leading-snug font-semibold sm:text-lg">
                                            <Link
                                                href={ebook.url}
                                                className="transition hover:text-amber-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700"
                                            >
                                                {ebook.title}
                                            </Link>
                                        </h2>

                                        <p className="mt-2 line-clamp-2 text-sm leading-relaxed text-stone-600 sm:line-clamp-3">
                                            {ebook.summary ??
                                                'Sem descrição disponível.'}
                                        </p>

                                        <div className="mt-auto flex items-end justify-between gap-3 border-t border-stone-100 pt-4">
                                            <div>
                                                <p className="text-base font-semibold text-stone-900">
                                                    {formatPrice(
                                                        ebook.price_kz,
                                                    )}
                                                </p>
                                                <p className="mt-0.5 text-xs text-stone-500">
                                                    {formatPages(
                                                        ebook.page_count,
                                                    )}
                                                </p>
                                            </div>

                                            <Link
                                                href={ebook.url}
                                                className="rounded-md px-2 py-1 text-sm font-medium text-amber-800 transition hover:bg-amber-50 hover:text-amber-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700"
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

                    {ebooks.last_page > 1 && (
                        <nav
                            aria-label="Paginação da biblioteca"
                            className="mt-10 flex items-center justify-between gap-4 border-t border-stone-200 pt-6"
                        >
                            {ebooks.prev_page_url ? (
                                <Link
                                    href={ebooks.prev_page_url}
                                    className="rounded-md border border-stone-300 px-4 py-2 text-sm font-medium text-stone-800 transition hover:border-stone-500"
                                >
                                    Anterior
                                </Link>
                            ) : (
                                <span
                                    aria-disabled="true"
                                    className="rounded-md border border-stone-200 px-4 py-2 text-sm font-medium text-stone-400"
                                >
                                    Anterior
                                </span>
                            )}

                            <span className="text-sm text-stone-500">
                                Página {ebooks.current_page} de{' '}
                                {ebooks.last_page}
                            </span>

                            {ebooks.next_page_url ? (
                                <Link
                                    href={ebooks.next_page_url}
                                    className="rounded-md border border-stone-300 px-4 py-2 text-sm font-medium text-stone-800 transition hover:border-stone-500"
                                >
                                    Seguinte
                                </Link>
                            ) : (
                                <span
                                    aria-disabled="true"
                                    className="rounded-md border border-stone-200 px-4 py-2 text-sm font-medium text-stone-400"
                                >
                                    Seguinte
                                </span>
                            )}
                        </nav>
                    )}
                </main>

                <footer className="border-t border-stone-200/80">
                    <div className="mx-auto flex max-w-6xl flex-col gap-1 px-4 py-6 text-sm text-stone-500 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <span>Laudi Maison</span>
                        <span>Leitura no telemóvel, página a página.</span>
                    </div>
                </footer>
            </div>
        </>
    );
}
