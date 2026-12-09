import PublicLayout from '@/Components/Public/PublicLayout';
import RatingSummary from '@/Components/Reviews/RatingSummary';
import Stars from '@/Components/Reviews/Stars';
import Seo from '@/Components/Seo';
import type { PageProps } from '@/types';
import type {
    FeaturedBook,
    PublicContent,
    PublicMedia,
    PublicNavigation,
    PublicSite,
} from '@/types/public';
import type { LandingTestimonial } from '@/types/reviews';
import type { SeoData } from '@/types/seo';
import { Link } from '@inertiajs/react';
import { useState } from 'react';
import '../../css/landing.css';

type LandingProps = PageProps<{
    site: PublicSite;
    content: PublicContent;
    navigation: PublicNavigation;
    featuredBooks: FeaturedBook[];
    testimonials: LandingTestimonial[];
    sampleUrl: string;
    media: PublicMedia;
    provisional: boolean;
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

function ArrowIcon() {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.6"
            strokeLinecap="round"
            strokeLinejoin="round"
            className="h-4 w-4"
            aria-hidden="true"
        >
            <path d="M5 12h14M13 6l6 6-6 6" />
        </svg>
    );
}

function FeaturedBookCard({
    book,
    content,
}: {
    book: FeaturedBook;
    content: PublicContent;
}) {
    const pricesValidated = content['landing.books.prices_validated'];

    return (
        <article className="flex flex-col">
            <Link
                href={book.url}
                className="book-spine-shadow relative mb-6 block aspect-[3/4] overflow-hidden rounded-lg bg-[#EFDFC6] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#513B2D]"
                tabIndex={-1}
                aria-label={`Ver ${book.title}`}
            >
                <span className="book-spine-edge absolute inset-y-0 left-0 z-10 w-3" />
                {book.cover_url !== null ? (
                    <img
                        src={book.cover_url}
                        alt={`Capa de ${book.title}`}
                        width={600}
                        height={800}
                        loading="lazy"
                        decoding="async"
                        className="h-full w-full object-cover"
                    />
                ) : (
                    <span className="flex h-full w-full flex-col items-center justify-center gap-3 bg-gradient-to-br from-[#EFDFC6] via-[#F9F5E9] to-[#EFDFC6] p-6 text-center text-[#513B2D]">
                        <BookIcon className="h-12 w-12 opacity-70" />
                        <span className="font-landing-ui text-[10px] font-semibold tracking-[0.18em] uppercase">
                            Laudi Maison
                        </span>
                    </span>
                )}
            </Link>

            <span className="font-landing-ui mb-2 text-[11px] font-bold tracking-[0.08em] text-[#513B2D] uppercase">
                Ebook · {formatPages(book.page_count)}
            </span>
            <h3 className="font-landing-display mb-2 text-xl font-semibold text-[#513B2D]">
                <Link
                    href={book.url}
                    className="transition hover:text-[#2A1C13] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#513B2D]"
                >
                    {book.title}
                </Link>
            </h3>
            <RatingSummary summary={book.rating} className="mb-3" />

            <p className="font-landing-ui mb-4 flex-1 text-sm leading-6 text-[#2A1C13]/70">
                {book.summary ?? 'Sem descrição disponível.'}
            </p>

            <div className="mt-auto flex items-center justify-between gap-4 border-t border-[#513B2D]/15 pt-3">
                <span className="font-landing-ui text-[11px] font-bold tracking-[0.04em] text-[#2A1C13]/70">
                    {pricesValidated
                        ? formatPrice(book.price_kz)
                        : content['landing.books.price_note']}
                </span>
                <Link
                    href={book.url}
                    className="font-landing-ui inline-flex items-center gap-1 py-2 text-[13px] font-semibold text-[#513B2D] transition hover:text-[#2A1C13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                >
                    {content['landing.books.cta_label']}
                    <ArrowIcon />
                </Link>
            </div>
        </article>
    );
}

export default function Welcome({
    auth,
    content,
    featuredBooks,
    media,
    navigation,
    provisional,
    sampleUrl,
    seo,
    site,
    testimonials,
}: LandingProps) {
    const [openFaq, setOpenFaq] = useState<number | null>(null);
    const isAuthenticated = auth.user !== null;

    const secondaryLabel = isAuthenticated
        ? navigation.account_label
        : content['landing.hero.secondary_label'];
    const secondaryUrl = isAuthenticated
        ? navigation.account
        : content['landing.hero.secondary_url'];

    const finalSecondaryLabel = isAuthenticated
        ? navigation.account_label
        : content['landing.final_cta.secondary_label'];
    const finalSecondaryUrl = isAuthenticated
        ? navigation.account
        : content['landing.final_cta.secondary_url'];

    const whatsappNumber = content['landing.contact.whatsapp_number'];
    const whatsappUrl =
        whatsappNumber !== null && whatsappNumber.trim() !== ''
            ? `https://wa.me/${whatsappNumber.replace(/\D/g, '')}`
            : null;

    return (
        <PublicLayout
            site={site}
            navigation={navigation}
            content={content}
            isAuthenticated={isAuthenticated}
            provisional={provisional}
        >
            <Seo seo={seo} />

            <section className="mx-auto max-w-7xl px-4 pt-10 pb-16 sm:px-6 md:pt-20 md:pb-24 lg:px-8">
                <div className="mx-auto max-w-3xl text-center">
                    <p className="font-landing-ui mb-4 text-[11px] font-bold tracking-[0.18em] text-[#513B2D] uppercase">
                        {content['landing.hero.eyebrow']}
                    </p>
                    <h1 className="font-landing-display text-4xl leading-[1.15] font-semibold tracking-[-0.01em] text-[#513B2D] sm:text-5xl md:text-6xl">
                        {content['landing.hero.title']}
                    </h1>
                    <p className="font-landing-editorial mx-auto mt-6 max-w-2xl text-lg leading-8 text-[#2A1C13]/75 md:text-xl">
                        {content['landing.hero.body']}
                    </p>

                    <div className="mx-auto mt-8 mb-5 flex max-w-xl flex-col items-stretch justify-center gap-3 sm:flex-row sm:items-center">
                        <a
                            href={content['landing.hero.primary_url']}
                            className="font-landing-ui inline-flex items-center justify-center rounded-lg bg-[#513B2D] px-8 py-3.5 text-sm font-semibold text-[#F9F5E9] transition hover:bg-[#2A1C13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                        >
                            {content['landing.hero.primary_label']}
                        </a>
                        <a
                            href={secondaryUrl}
                            className="font-landing-ui inline-flex items-center justify-center rounded-lg bg-[#EFDFC6] px-8 py-3.5 text-sm font-semibold text-[#513B2D] transition hover:bg-[#E3D2B6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                        >
                            {secondaryLabel}
                        </a>
                    </div>

                    <p className="font-landing-ui text-[13px] font-medium text-[#2A1C13]/70">
                        {content['landing.hero.trust_line']}
                    </p>
                </div>

                <div className="mx-auto mt-12 max-w-5xl md:mt-16">
                    <div className="relative overflow-hidden rounded-xl border border-[#513B2D]/15 bg-[#EFDFC6]">
                        {media.hero !== null ? (
                            <img
                                src={media.hero}
                                alt={content['landing.hero.image_alt']}
                                width={1600}
                                height={900}
                                fetchPriority="high"
                                decoding="async"
                                className="h-72 w-full object-cover sm:h-96 md:h-[30rem]"
                            />
                        ) : (
                            <div className="landing-hero-pattern flex h-72 w-full items-center justify-center sm:h-96 md:h-[30rem]">
                                <div className="relative flex h-52 w-40 items-center justify-center rounded-l-sm rounded-r-lg bg-[#513B2D] text-[#F9F5E9] shadow-2xl shadow-[#2A1C13]/20">
                                    <span className="book-spine-edge absolute inset-y-0 left-0 w-3" />
                                    <div className="px-5 text-center">
                                        <BookIcon className="mx-auto h-10 w-10 text-[#EFDFC6]" />
                                        <span className="font-landing-display mt-4 block text-sm leading-5">
                                            Laudi
                                            <br />
                                            Maison
                                        </span>
                                    </div>
                                </div>
                            </div>
                        )}
                        {media.hero === null && (
                            <span className="font-landing-ui absolute top-4 left-4 rounded border border-[#513B2D]/20 bg-[#F9F5E9]/95 px-3 py-1.5 text-[10px] font-bold tracking-[0.08em] text-[#513B2D] uppercase">
                                Imagem a confirmar — Laura
                            </span>
                        )}
                    </div>
                </div>
            </section>

            <section
                id="como-funciona"
                className="landing-reveal bg-[#EFDFC6] px-4 py-16 sm:px-6 md:py-24 lg:px-8"
            >
                <div className="mx-auto max-w-7xl">
                    <div className="mb-12 max-w-2xl">
                        <h2 className="font-landing-display text-3xl font-semibold text-[#513B2D] md:text-4xl">
                            {content['landing.how.title']}
                        </h2>
                    </div>
                    <div className="grid gap-6 md:grid-cols-3 md:gap-8">
                        {content['landing.how.steps'].map((step, index) => (
                            <div
                                key={`${step.title}-${index}`}
                                className="rounded-xl border border-[#513B2D]/15 bg-[#F9F5E9] p-8"
                            >
                                <span className="font-landing-ui block text-[11px] font-bold tracking-[0.08em] text-[#513B2D]">
                                    {String(index + 1).padStart(2, '0')}
                                </span>
                                <h3 className="font-landing-display mt-3 mb-3 text-xl font-semibold text-[#513B2D]">
                                    {step.title}
                                </h3>
                                <p className="font-landing-ui text-sm leading-6 text-[#2A1C13]/70">
                                    {step.body}
                                </p>
                            </div>
                        ))}
                    </div>
                    <div className="mt-8">
                        <a
                            href={content['landing.how.cta_url']}
                            className="font-landing-ui inline-flex items-center gap-2 py-2 text-sm font-semibold text-[#513B2D] transition hover:text-[#2A1C13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                        >
                            {content['landing.how.cta_label']}
                            <ArrowIcon />
                        </a>
                    </div>
                </div>
            </section>

            <section
                id="biblioteca"
                className="landing-reveal mx-auto max-w-7xl px-4 py-16 sm:px-6 md:py-24 lg:px-8"
            >
                <div className="mb-12 max-w-2xl">
                    <h2 className="font-landing-display text-3xl font-semibold text-[#513B2D] md:text-4xl">
                        {content['landing.books.title']}
                    </h2>
                    <p className="font-landing-ui mt-4 text-sm leading-6 text-[#2A1C13]/70">
                        {content['landing.books.intro']}
                    </p>
                </div>

                {featuredBooks.length === 0 ? (
                    <div className="rounded-xl border border-dashed border-[#513B2D]/25 bg-[#EFDFC6]/50 px-6 py-14 text-center">
                        <BookIcon className="mx-auto h-10 w-10 text-[#513B2D]/60" />
                        <p className="font-landing-editorial mt-4 text-lg text-[#2A1C13]/75">
                            {content['landing.books.empty_message']}
                        </p>
                        <Link
                            href={navigation.library}
                            className="font-landing-ui mt-6 inline-flex items-center gap-2 rounded-lg bg-[#513B2D] px-6 py-3 text-sm font-semibold text-[#F9F5E9]"
                        >
                            Ver o catálogo
                        </Link>
                    </div>
                ) : (
                    <div className="grid gap-8 md:grid-cols-3 md:gap-10">
                        {featuredBooks.map((book) => (
                            <FeaturedBookCard
                                key={book.slug}
                                book={book}
                                content={content}
                            />
                        ))}
                    </div>
                )}
            </section>

            {testimonials.length > 0 && (
                <section
                    aria-labelledby="landing-reviews-title"
                    className="landing-reveal mx-auto max-w-7xl px-4 py-16 sm:px-6 md:py-24 lg:px-8"
                >
                    <div className="mb-10 max-w-2xl">
                        <p className="font-landing-ui text-[11px] font-bold tracking-[0.18em] text-[#513B2D] uppercase">
                            Avaliações das leitoras
                        </p>
                        <h2
                            id="landing-reviews-title"
                            className="font-landing-display mt-3 text-3xl font-semibold text-[#513B2D] md:text-4xl"
                        >
                            O que dizem as leitoras
                        </h2>
                    </div>

                    <div className="grid gap-5 md:grid-cols-3">
                        {testimonials.map((testimonial) => (
                            <article
                                key={testimonial.id}
                                className="font-landing-ui rounded-xl border border-[#513B2D]/15 bg-[#F9F5E9] p-5"
                            >
                                <Stars rating={testimonial.rating} />
                                <p className="mt-3 text-sm leading-6 whitespace-pre-line text-[#2A1C13]/80">
                                    {testimonial.comment}
                                </p>
                                <p className="mt-4 text-xs text-[#2A1C13]/60">
                                    {testimonial.public_name}
                                    {testimonial.verified
                                        ? ' · Compra verificada'
                                        : ''}
                                </p>
                                <Link
                                    href={testimonial.ebook_url}
                                    className="mt-2 inline-block text-xs font-semibold text-[#513B2D] underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                                >
                                    {testimonial.ebook_title}
                                </Link>
                            </article>
                        ))}
                    </div>
                </section>
            )}

            <section className="landing-reveal bg-[#EFDFC6] px-4 py-16 sm:px-6 md:py-24 lg:px-8">
                <div className="mx-auto grid max-w-7xl items-center gap-10 md:grid-cols-12 md:gap-12">
                    <div className="flex justify-center md:col-span-6">
                        {media.sample !== null ? (
                            <img
                                src={media.sample}
                                alt={content['landing.sample.image_alt']}
                                width={390}
                                height={844}
                                loading="lazy"
                                decoding="async"
                                className="w-full max-w-xs rounded-[2rem] border border-[#513B2D]/15"
                            />
                        ) : (
                            <div className="w-full max-w-xs rounded-[2rem] border border-[#513B2D]/20 bg-[#F9F5E9] p-4 shadow-sm">
                                <div className="rounded-[1.5rem] border border-[#513B2D]/10 bg-[#F9F5E9] p-6">
                                    <div className="mb-6 flex items-center justify-between">
                                        <span className="font-landing-ui text-[10px] font-bold tracking-[0.08em] text-[#2A1C13]/60 uppercase">
                                            Capítulo I
                                        </span>
                                        <span className="font-landing-ui text-[10px] font-bold tracking-[0.08em] text-[#513B2D] uppercase">
                                            Amostra ilustrativa
                                        </span>
                                    </div>
                                    <h3 className="font-landing-display mb-4 text-xl font-semibold text-[#513B2D]">
                                        A luz antes do espelho
                                    </h3>
                                    <p className="font-landing-editorial mb-4 text-base leading-7 text-[#2A1C13]">
                                        Antes de qualquer pincel tocar a pele,
                                        existe um momento de observação
                                        silenciosa.
                                    </p>
                                    <p className="font-landing-editorial text-base leading-7 text-[#2A1C13]/70">
                                        Cada gesto deve ter intenção e calma,
                                        permitindo que o cuidado diário se torne
                                        um ritual íntimo.
                                    </p>
                                    <div className="mt-8 space-y-3 border-t border-[#513B2D]/10 pt-4">
                                        <div className="flex items-center gap-2">
                                            <span className="font-landing-ui rounded-full bg-[#513B2D] px-2.5 py-1 text-[10px] font-semibold text-[#F9F5E9]">
                                                Página a página
                                            </span>
                                            <span className="font-landing-ui rounded-full border border-[#513B2D]/20 px-2.5 py-1 text-[10px] font-medium text-[#2A1C13]/60">
                                                Contínua
                                            </span>
                                        </div>
                                        <div className="flex items-center justify-between">
                                            <span className="font-landing-ui text-[10px] font-medium text-[#2A1C13]/60">
                                                Zoom
                                            </span>
                                            <span className="font-landing-ui text-[10px] font-medium text-[#2A1C13]/60">
                                                − 100% +
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        )}
                        {media.sample === null && (
                            <p className="font-landing-ui mt-4 max-w-xs text-center text-xs leading-5 text-[#2A1C13]/60">
                                Mockup ilustrativo. O excerto não pertence a um
                                livro publicado.
                            </p>
                        )}
                    </div>

                    <div className="max-w-xl md:col-span-6">
                        <p className="font-landing-ui mb-3 text-[11px] font-bold tracking-[0.18em] text-[#513B2D] uppercase">
                            {content['landing.sample.eyebrow']}
                        </p>
                        <h2 className="font-landing-display mb-5 text-3xl font-semibold text-[#513B2D] md:text-4xl">
                            {content['landing.sample.title']}
                        </h2>
                        <p className="font-landing-editorial mb-8 text-lg leading-8 text-[#2A1C13]/75">
                            {content['landing.sample.body']}
                        </p>
                        <Link
                            href={sampleUrl}
                            className="font-landing-ui inline-flex items-center gap-2 py-2 text-sm font-semibold text-[#513B2D] transition hover:text-[#2A1C13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                        >
                            {content['landing.sample.cta_label']}
                            <ArrowIcon />
                        </Link>
                    </div>
                </div>
            </section>

            <section className="landing-reveal mx-auto max-w-4xl px-4 py-16 sm:px-6 md:py-24 lg:px-8">
                <h2 className="font-landing-display mb-4 text-3xl font-semibold text-[#513B2D] md:text-4xl">
                    {content['landing.faq.title']}
                </h2>
                <p className="font-landing-ui mb-10 max-w-2xl text-sm leading-6 text-[#2A1C13]/70">
                    {content['landing.faq.intro']}
                </p>

                <div className="divide-y divide-[#513B2D]/15 border-y border-[#513B2D]/15">
                    {content['landing.faq.items'].map((item, index) => {
                        const isOpen = openFaq === index;
                        const panelId = `faq-panel-${index}`;
                        const buttonId = `faq-button-${index}`;

                        return (
                            <div key={`${item.question}-${index}`}>
                                <h3>
                                    <button
                                        id={buttonId}
                                        type="button"
                                        aria-expanded={isOpen}
                                        aria-controls={panelId}
                                        onClick={() =>
                                            setOpenFaq(isOpen ? null : index)
                                        }
                                        className="font-landing-ui flex w-full items-center justify-between gap-4 py-5 text-left text-sm font-semibold text-[#513B2D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                                    >
                                        <span>{item.question}</span>
                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            strokeWidth="1.6"
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            className={`h-5 w-5 shrink-0 transition-transform motion-reduce:transition-none ${
                                                isOpen ? 'rotate-180' : ''
                                            }`}
                                            aria-hidden="true"
                                        >
                                            <path d="M6 9l6 6 6-6" />
                                        </svg>
                                    </button>
                                </h3>
                                <div
                                    id={panelId}
                                    role="region"
                                    aria-labelledby={buttonId}
                                    hidden={!isOpen}
                                    className="font-landing-ui pb-5 text-sm leading-6 text-[#2A1C13]/70"
                                >
                                    {item.answer.trim() !== '' ? (
                                        item.answer
                                    ) : (
                                        <em>Resposta em preparação.</em>
                                    )}
                                </div>
                            </div>
                        );
                    })}
                </div>
            </section>

            <section
                id="contacto"
                className="landing-reveal bg-[#EFDFC6] px-4 py-16 sm:px-6 md:py-24 lg:px-8"
            >
                <div className="mx-auto max-w-3xl text-center">
                    <p className="font-landing-ui mb-3 text-[11px] font-bold tracking-[0.18em] text-[#513B2D] uppercase">
                        {content['landing.contact.eyebrow']}
                    </p>
                    <h2 className="font-landing-display mb-4 text-3xl font-semibold text-[#513B2D] md:text-4xl">
                        {content['landing.contact.title']}
                    </h2>
                    <p className="font-landing-editorial mb-8 text-lg leading-8 text-[#2A1C13]/75">
                        {content['landing.contact.body']}
                    </p>

                    <div className="mb-4">
                        {whatsappUrl !== null ? (
                            <a
                                href={whatsappUrl}
                                target="_blank"
                                rel="noreferrer"
                                className="font-landing-ui inline-flex items-center justify-center rounded-lg bg-[#513B2D] px-8 py-3.5 text-sm font-semibold text-[#F9F5E9] transition hover:bg-[#2A1C13]"
                            >
                                {content['landing.contact.whatsapp_label']}
                            </a>
                        ) : (
                            <span className="font-landing-ui inline-flex items-center justify-center rounded-lg border border-[#513B2D]/20 px-8 py-3.5 text-sm font-medium text-[#2A1C13]/60">
                                {content['landing.contact.pending_label']}
                            </span>
                        )}
                    </div>
                    <p className="font-landing-ui text-[13px] font-medium text-[#2A1C13]/70">
                        {content['landing.contact.hours']} ·{' '}
                        {content['landing.contact.location']}
                    </p>
                </div>
            </section>

            <section className="landing-reveal mx-auto max-w-4xl px-4 py-16 text-center sm:px-6 md:py-24 lg:px-8">
                <h2 className="font-landing-display mb-8 text-3xl font-semibold text-[#513B2D] md:text-4xl">
                    {content['landing.final_cta.title']}
                </h2>
                <div className="flex flex-col items-stretch justify-center gap-3 sm:flex-row sm:items-center">
                    <a
                        href={content['landing.final_cta.primary_url']}
                        className="font-landing-ui inline-flex items-center justify-center rounded-lg bg-[#513B2D] px-8 py-3.5 text-sm font-semibold text-[#F9F5E9] transition hover:bg-[#2A1C13]"
                    >
                        {content['landing.final_cta.primary_label']}
                    </a>
                    <a
                        href={finalSecondaryUrl}
                        className="font-landing-ui inline-flex items-center justify-center rounded-lg bg-[#EFDFC6] px-8 py-3.5 text-sm font-semibold text-[#513B2D] transition hover:bg-[#E3D2B6]"
                    >
                        {finalSecondaryLabel}
                    </a>
                </div>
            </section>
        </PublicLayout>
    );
}
