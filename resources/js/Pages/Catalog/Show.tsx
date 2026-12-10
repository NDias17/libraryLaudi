import FavoriteButton from '@/Components/FavoriteButton';
import PublicLayout from '@/Components/Public/PublicLayout';
import ReviewSection from '@/Components/Reviews/ReviewSection';
import Seo from '@/Components/Seo';
import { PageProps } from '@/types';
import type {
    PublicContent,
    PublicNavigation,
    PublicSite,
} from '@/types/public';
import type { ReviewState } from '@/types/reviews';
import type { SeoData } from '@/types/seo';
import { Link, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import '../../../css/landing.css';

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

interface PurchaseCta {
    state: string;
    label: string;
    url: string;
    method: string;
}

interface PurchaseCoupon {
    id: number;
    percentage: number;
    discount_kz: number;
    final_price_kz: number;
    valid_until_label: string | null;
}

interface PurchaseState {
    status: string;
    status_label: string;
    url: string;
}

interface FavoriteState {
    is_favorite: boolean;
    store_url: string;
    remove_url: string;
}

interface ReadingProgressState {
    last_page: number;
    page_count: number;
    percentage: number;
    completed: boolean;
    reader_url: string;
}

type ShowProps = PageProps<{
    site: PublicSite;
    content: PublicContent;
    navigation: PublicNavigation;
    provisional: boolean;
    ebook: EbookDetail;
    purchase: PurchaseState | null;
    purchase_cta: PurchaseCta;
    coupon: PurchaseCoupon | null;
    favorite: FavoriteState | null;
    reading_progress: ReadingProgressState | null;
    library_url: string;
    reviews: ReviewState;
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
            <div className="flex h-full w-full flex-col items-center justify-center gap-4 bg-gradient-to-br from-[#EFDFC6] via-[#F9F5E9] to-[#EFDFC6] p-6 text-center text-[#513B2D]">
                <BookIcon className="h-16 w-16 opacity-70" />
                <span className="font-landing-ui text-xs font-semibold tracking-[0.18em] uppercase">
                    Laudi Maison
                </span>
            </div>
        );
    }

    return (
        <img
            src={ebook.cover_url}
            alt={`Capa de ${ebook.title}`}
            width={600}
            height={800}
            fetchPriority="high"
            decoding="async"
            className="h-full w-full object-cover"
        />
    );
}

function PurchaseActions({
    ebook,
    cta,
    coupon,
    compact = false,
}: {
    ebook: EbookDetail;
    cta: PurchaseCta;
    coupon: PurchaseCoupon | null;
    compact?: boolean;
}) {
    const [applyCoupon, setApplyCoupon] = useState(coupon !== null);
    const { post, processing, transform } = useForm<{
        coupon_id: number | null;
    }>({
        coupon_id: coupon?.id ?? null,
    });

    const showSample = ebook.preview_pages > 0 && cta.state !== 'approved';
    const canChooseCoupon = cta.state === 'buy' && coupon !== null;

    const sampleClass = `font-landing-ui block rounded-lg border border-[#513B2D]/25 bg-[#EFDFC6] px-5 py-3 text-center text-sm font-semibold text-[#2A1C13] transition hover:border-[#513B2D]/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]${compact ? ' w-full' : ''}`;

    const primaryClass = `font-landing-ui block rounded-lg bg-[#513B2D] px-5 py-3 text-center text-sm font-semibold text-[#F9F5E9] transition hover:bg-[#2A1C13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D] disabled:cursor-not-allowed disabled:opacity-60${compact ? ' w-full' : ''}`;

    const submitPurchase = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        transform(() => ({
            coupon_id: applyCoupon && coupon !== null ? coupon.id : null,
        }));

        post(cta.url);
    };

    const sampleLink = showSample ? (
        <Link href={ebook.sample_url} className={sampleClass}>
            Ler degustação
        </Link>
    ) : null;

    const primaryLink = canChooseCoupon ? (
        <form
            onSubmit={submitPurchase}
            className={compact ? 'w-full' : 'min-w-0'}
        >
            <button
                type="submit"
                className={primaryClass}
                disabled={processing}
            >
                {processing ? 'A processar…' : cta.label}
            </button>
        </form>
    ) : (
        <Link
            href={cta.url}
            method={cta.method === 'post' ? 'post' : 'get'}
            as={cta.method === 'post' ? 'button' : 'a'}
            className={primaryClass}
        >
            {cta.label}
        </Link>
    );

    const couponNotice =
        coupon !== null && canChooseCoupon ? (
            <div
                className={`rounded-lg border border-[#513B2D]/20 bg-[#EFDFC6]/70 p-3 text-[#2A1C13]${compact ? 'mt-2' : 'mt-3'}`}
            >
                <label className="flex cursor-pointer items-start gap-2">
                    <input
                        type="checkbox"
                        checked={applyCoupon}
                        onChange={(event) =>
                            setApplyCoupon(event.target.checked)
                        }
                        className="mt-0.5 h-4 w-4 rounded border-[#513B2D]/40 text-[#513B2D] focus:ring-[#513B2D]"
                    />
                    <span className="font-landing-ui text-sm">
                        <span className="font-semibold">
                            Aplicar cupão de {coupon.percentage}%
                        </span>
                        <span className="mt-0.5 block text-xs text-[#2A1C13]/70">
                            {applyCoupon ? (
                                <>
                                    Poupas {formatPrice(coupon.discount_kz)} ·
                                    Total {formatPrice(coupon.final_price_kz)}
                                    {coupon.valid_until_label !== null
                                        ? ` · válido até ${coupon.valid_until_label}`
                                        : ''}
                                </>
                            ) : (
                                <>
                                    Sem cupão · Total{' '}
                                    {formatPrice(ebook.price_kz)}
                                </>
                            )}
                        </span>
                    </span>
                </label>
            </div>
        ) : null;

    if (compact) {
        return (
            <div>
                <div className="flex gap-2">
                    {sampleLink !== null && (
                        <div className="min-w-0 flex-1">{sampleLink}</div>
                    )}
                    <div
                        className={
                            sampleLink === null ? 'w-full' : 'min-w-0 flex-1'
                        }
                    >
                        {primaryLink}
                    </div>
                </div>
                {couponNotice}
            </div>
        );
    }

    return (
        <div>
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                {sampleLink}
                {primaryLink}
            </div>
            {couponNotice}
        </div>
    );
}

export default function Show({
    auth,
    content,
    coupon,
    ebook,
    favorite,
    flash,
    library_url,
    navigation,
    provisional,
    purchase,
    purchase_cta,
    reading_progress,
    reviews,
    seo,
    site,
}: ShowProps) {
    return (
        <PublicLayout
            site={site}
            navigation={navigation}
            content={content}
            isAuthenticated={auth.user !== null}
            provisional={provisional}
            hasMobileBar
        >
            <Seo seo={seo} />

            <div className="mx-auto max-w-6xl px-4 pt-8 pb-28 sm:px-6 sm:py-12 lg:px-8">
                <Link
                    href={library_url}
                    className="font-landing-ui inline-flex items-center gap-1 text-sm font-medium text-[#2A1C13]/70 transition hover:text-[#513B2D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                >
                    <span aria-hidden="true">←</span>
                    Biblioteca
                </Link>

                {flash.success !== null && (
                    <div
                        role="status"
                        className="font-landing-ui mt-4 rounded-xl border border-[#513B2D]/20 bg-[#EFDFC6] px-4 py-3 text-sm text-[#2A1C13]"
                    >
                        {flash.success}
                    </div>
                )}

                {flash.error !== null && (
                    <div
                        role="alert"
                        className="font-landing-ui mt-4 rounded-xl border border-[#513B2D]/30 bg-[#EFDFC6] px-4 py-3 text-sm text-[#2A1C13]"
                    >
                        {flash.error}
                    </div>
                )}

                <div className="mt-6 grid gap-8 sm:grid-cols-[220px_minmax(0,1fr)] sm:gap-10 lg:grid-cols-[260px_minmax(0,1fr)]">
                    <div className="mx-auto w-48 sm:mx-0 sm:w-full">
                        <div className="book-spine-shadow aspect-[3/4] overflow-hidden rounded-2xl border border-[#513B2D]/15 bg-[#F9F5E9]">
                            <BookCover ebook={ebook} />
                        </div>
                    </div>

                    <div className="min-w-0">
                        <p className="font-landing-ui text-[11px] font-bold tracking-[0.18em] text-[#513B2D] uppercase">
                            Ebook
                        </p>
                        <div className="mt-3 flex items-start justify-between gap-4">
                            <h1 className="font-landing-display text-3xl leading-tight font-semibold tracking-tight text-[#513B2D] sm:text-4xl">
                                {ebook.title}
                            </h1>
                            {favorite !== null && (
                                <FavoriteButton
                                    isFavorite={favorite.is_favorite}
                                    storeUrl={favorite.store_url}
                                    removeUrl={favorite.remove_url}
                                />
                            )}
                        </div>

                        <div className="font-landing-ui mt-4 flex flex-wrap items-center gap-2 text-sm text-[#2A1C13]/70">
                            <span className="rounded-full border border-[#513B2D]/20 px-3 py-1">
                                {formatPages(ebook.page_count)}
                            </span>
                            <span className="rounded-full border border-[#513B2D]/20 px-3 py-1">
                                {previewLabel(ebook.preview_pages)}
                            </span>
                        </div>

                        <p className="font-landing-display mt-6 text-3xl font-semibold text-[#513B2D]">
                            {content['landing.books.prices_validated']
                                ? formatPrice(ebook.price_kz)
                                : content['landing.books.price_note']}
                        </p>

                        {reading_progress !== null && (
                            <div className="mt-4 max-w-md">
                                <div className="h-[3px] w-full rounded-full bg-[#EFDFC6]">
                                    <div
                                        className="h-full rounded-full bg-[#513B2D]"
                                        style={{
                                            width: `${reading_progress.percentage}%`,
                                        }}
                                    />
                                </div>
                                <p className="font-landing-ui mt-1 text-xs text-[#2A1C13]/60">
                                    {reading_progress.completed
                                        ? 'Concluído'
                                        : `${reading_progress.percentage}% · p. ${reading_progress.last_page} de ${reading_progress.page_count}`}
                                </p>
                            </div>
                        )}

                        <p className="font-landing-editorial mt-6 max-w-2xl text-lg leading-8 whitespace-pre-line text-[#2A1C13]/80">
                            {ebook.description?.trim()
                                ? ebook.description
                                : 'Este Ebook ainda não tem descrição.'}
                        </p>

                        <div className="mt-8 hidden sm:block">
                            <PurchaseActions
                                ebook={ebook}
                                cta={purchase_cta}
                                coupon={coupon}
                            />

                            {purchase !== null &&
                                purchase.status !== 'aprovada' && (
                                    <p className="font-landing-ui mt-3 text-sm text-[#513B2D]">
                                        {purchase.status_label}
                                        {purchase.status === 'rejeitada'
                                            ? ' — vê o motivo na compra.'
                                            : ''}
                                    </p>
                                )}
                        </div>
                    </div>
                </div>

                <ReviewSection reviews={reviews} />
            </div>

            <div className="fixed inset-x-0 bottom-0 z-20 border-t border-[#513B2D]/15 bg-[#F9F5E9]/95 px-4 py-3 backdrop-blur sm:hidden">
                {purchase !== null && purchase.status !== 'aprovada' && (
                    <p className="font-landing-ui mb-2 text-center text-xs text-[#513B2D]">
                        {purchase.status_label}
                        {purchase.status === 'rejeitada'
                            ? ' — vê o motivo na compra.'
                            : ''}
                    </p>
                )}
                <PurchaseActions
                    ebook={ebook}
                    cta={purchase_cta}
                    coupon={coupon}
                    compact
                />
            </div>
        </PublicLayout>
    );
}
