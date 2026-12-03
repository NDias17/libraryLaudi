import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

interface EbookDetail {
    slug: string;
    title: string;
    description: string | null;
    cover_url: string | null;
    price_kz: number;
    page_count: number;
    preview_pages: number;
    sample_url: string;
}

type ShowProps = PageProps<{
    ebook: EbookDetail;
    library_url: string;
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

function previewLabel(value: number): string {
    if (value === 0) {
        return 'Sem degustação';
    }

    return `${formatPages(value)} de degustação`;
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

function BookCover({ ebook }: { ebook: EbookDetail }) {
    if (ebook.cover_url === null) {
        return (
            <div className="flex h-full w-full flex-col items-center justify-center gap-4 bg-gradient-to-br from-amber-100 via-stone-100 to-stone-200 p-6 text-center text-stone-500">
                <BookIcon className="h-16 w-16 text-amber-700/70" />
                <span className="text-xs font-medium tracking-[0.18em] uppercase">
                    Laudi Maison
                </span>
            </div>
        );
    }

    return (
        <img
            src={ebook.cover_url}
            alt={`Capa de ${ebook.title}`}
            className="h-full w-full object-cover"
        />
    );
}

export default function Show({ auth, ebook, library_url }: ShowProps) {
    const metaDescription = ebook.description?.trim()
        ? ebook.description.trim().slice(0, 160)
        : `Descobre ${ebook.title} na biblioteca da Laudi Maison.`;

    return (
        <>
            <Head title={ebook.title}>
                <meta name="description" content={metaDescription} />
                <meta property="og:title" content={ebook.title} />
                <meta property="og:description" content={metaDescription} />
                <meta property="og:type" content="book" />
                {ebook.cover_url !== null && (
                    <meta property="og:image" content={ebook.cover_url} />
                )}
            </Head>

            <div className="min-h-screen bg-[#faf7f2] text-stone-900">
                <header className="border-b border-stone-200/80 bg-[#faf7f2]/90 backdrop-blur">
                    <div className="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6">
                        <Link
                            href={route('home')}
                            className="text-lg font-semibold tracking-wide text-stone-900"
                        >
                            Laudi Maison
                        </Link>

                        <nav className="flex items-center gap-2 text-sm sm:gap-3">
                            {auth.user ? (
                                <Link
                                    href={route('dashboard')}
                                    className="rounded-md px-3 py-2 font-medium text-stone-700 transition hover:text-stone-950"
                                >
                                    A minha conta
                                </Link>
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

                <main className="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-12">
                    <Link
                        href={library_url}
                        className="inline-flex items-center gap-1 text-sm font-medium text-stone-600 transition hover:text-stone-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700"
                    >
                        <span aria-hidden="true">←</span>
                        Biblioteca
                    </Link>

                    <div className="mt-6 grid gap-8 sm:grid-cols-[220px_minmax(0,1fr)] sm:gap-10 lg:grid-cols-[260px_minmax(0,1fr)]">
                        <div className="mx-auto w-48 sm:mx-0 sm:w-full">
                            <div className="aspect-[3/4] overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-lg shadow-stone-900/10">
                                <BookCover ebook={ebook} />
                            </div>
                        </div>

                        <div className="min-w-0">
                            <p className="text-xs font-semibold tracking-[0.2em] text-amber-700 uppercase">
                                Ebook
                            </p>
                            <h1 className="mt-3 text-3xl leading-tight font-semibold tracking-tight sm:text-4xl">
                                {ebook.title}
                            </h1>

                            <div className="mt-4 flex flex-wrap items-center gap-2 text-sm text-stone-600">
                                <span className="rounded-full border border-stone-300 px-3 py-1">
                                    {formatPages(ebook.page_count)}
                                </span>
                                <span className="rounded-full border border-stone-300 px-3 py-1">
                                    {previewLabel(ebook.preview_pages)}
                                </span>
                            </div>

                            <p className="mt-6 text-3xl font-semibold text-stone-900">
                                {formatPrice(ebook.price_kz)}
                            </p>

                            <p className="mt-6 max-w-2xl text-base leading-relaxed whitespace-pre-line text-stone-700">
                                {ebook.description?.trim()
                                    ? ebook.description
                                    : 'Este Ebook ainda não tem descrição.'}
                            </p>

                            <div className="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                                {ebook.preview_pages > 0 ? (
                                    <Link
                                        href={ebook.sample_url}
                                        className="rounded-md bg-stone-900 px-6 py-3 text-center font-medium text-white transition hover:bg-stone-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700"
                                    >
                                        Ler amostra
                                    </Link>
                                ) : (
                                    <span className="rounded-md border border-stone-200 px-6 py-3 text-center font-medium text-stone-400">
                                        Sem amostra disponível
                                    </span>
                                )}

                                <button
                                    type="button"
                                    disabled
                                    aria-describedby="compra-em-breve"
                                    className="cursor-not-allowed rounded-md border border-stone-300 px-6 py-3 font-medium text-stone-400"
                                >
                                    Comprar
                                    <span className="ml-2 text-xs font-normal">
                                        Em breve
                                    </span>
                                </button>
                            </div>

                            <p
                                id="compra-em-breve"
                                className="mt-3 text-sm text-stone-500"
                            >
                                A compra estará disponível em breve.
                            </p>
                        </div>
                    </div>
                </main>

                <footer className="border-t border-stone-200/80">
                    <div className="mx-auto flex max-w-5xl flex-col gap-1 px-4 py-6 text-sm text-stone-500 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <span>Laudi Maison</span>
                        <span>Leitura no telemóvel, página a página.</span>
                    </div>
                </footer>
            </div>
        </>
    );
}
