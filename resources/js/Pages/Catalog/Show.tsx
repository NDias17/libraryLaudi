import FavoriteButton from '@/Components/FavoriteButton';
import BookCover from '@/Components/Public/BookCover';
import PublicLayout from '@/Components/Public/PublicLayout';
import RatingSummary from '@/Components/Reviews/RatingSummary';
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

function ChevronLeftIcon() {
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
            <path d="M15 5l-7 7 7 7" />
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

function BagIcon() {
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
            <path d="M5 8h14l-1 13H6zM9 8V6a3 3 0 016 0v2" />
        </svg>
    );
}

function BookOpenIcon() {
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
            <path d="M12 6c-3-2-6-2-9-1v13c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1zM12 6v13" />
        </svg>
    );
}

function ActionIcon({ state }: { state: string }) {
    if (state === 'approved') {
        return <BookOpenIcon />;
    }

    return <BagIcon />;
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
    const primaryWidth = compact
        ? ' w-full gap-2 px-4 text-sm whitespace-nowrap'
        : '';
    const sampleWidth = compact
        ? ' w-full gap-2 px-4 text-sm whitespace-nowrap'
        : '';

    const submitPurchase = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        transform(() => ({
            coupon_id: applyCoupon && coupon !== null ? coupon.id : null,
        }));

        post(cta.url);
    };

    const sampleLink = showSample ? (
        <Link
            href={ebook.sample_url}
            className={`lm-btn lm-btn-secondary lm-press min-h-[48px]${sampleWidth}`}
        >
            <EyeIcon />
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
                className={`lm-btn lm-btn-primary lm-press min-h-[48px]${primaryWidth}`}
                disabled={processing}
            >
                {!processing && <ActionIcon state={cta.state} />}
                {processing ? 'A processar…' : cta.label}
            </button>
        </form>
    ) : (
        <Link
            href={cta.url}
            method={cta.method === 'post' ? 'post' : 'get'}
            as={cta.method === 'post' ? 'button' : 'a'}
            className={`lm-btn lm-btn-primary lm-press min-h-[48px]${primaryWidth}`}
        >
            <ActionIcon state={cta.state} />
            {cta.label}
        </Link>
    );

    const couponNotice =
        coupon !== null && canChooseCoupon ? (
            <div
                className={`border-linha bg-suave text-ameixa rounded-2xl border p-3.5 ${
                    compact ? 'mt-2' : 'mt-3'
                }`}
            >
                <label className="flex cursor-pointer items-start gap-2.5">
                    <input
                        type="checkbox"
                        checked={applyCoupon}
                        onChange={(event) =>
                            setApplyCoupon(event.target.checked)
                        }
                        className="lm-checkbox mt-0.5"
                    />
                    <span className="text-sm">
                        <span className="block font-semibold">
                            Aplicar cupão de {coupon.percentage}%
                        </span>
                        <span className="text-secundario mt-0.5 block text-xs leading-5">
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
                    <div
                        className={
                            showSample ? 'min-w-0 flex-1' : 'w-full min-w-0'
                        }
                    >
                        {primaryLink}
                    </div>
                    {sampleLink !== null && (
                        <div className="min-w-0 flex-1">{sampleLink}</div>
                    )}
                </div>
                {couponNotice}
            </div>
        );
    }

    return (
        <div className="w-full">
            <div className="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                {primaryLink}
                {sampleLink}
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
    const pricesValidated = content['landing.books.prices_validated'];
    const previewPercentage =
        ebook.page_count > 0
            ? Math.min(
                  100,
                  Math.round((ebook.preview_pages / ebook.page_count) * 100),
              )
            : 0;
    const previewAria =
        ebook.preview_pages > 0
            ? `${formatPages(ebook.page_count)}, das quais ${ebook.preview_pages} de degustação`
            : `${formatPages(ebook.page_count)}, sem degustação`;
    const previewCaption =
        ebook.preview_pages > 0
            ? `${ebook.preview_pages} de degustação`
            : 'sem degustação';

    const purchaseStatus =
        purchase !== null && purchase.status !== 'aprovada' ? (
            <p className="text-framboesa text-sm leading-5">
                {purchase.status_label}
                {purchase.status === 'rejeitada'
                    ? ' — vê o motivo na compra.'
                    : ''}
            </p>
        ) : null;

    const hasMobileNotice =
        (coupon !== null && purchase_cta.state === 'buy') ||
        purchaseStatus !== null;

    return (
        <PublicLayout
            site={site}
            navigation={navigation}
            content={content}
            isAuthenticated={auth.user !== null}
            provisional={provisional}
            hasMobileBar
            footerVariant="none"
        >
            <Seo seo={seo} />

            <div
                className={`mx-auto max-w-[1440px] px-5 pt-5 ${
                    hasMobileNotice ? 'pb-60' : 'pb-36'
                } sm:px-6 sm:pt-10 sm:pb-12 lg:px-10`}
            >
                <div className="flex flex-wrap gap-10">
                    <div className="bg-rubor mx-auto flex min-w-[280px] flex-[0_1_360px] items-center justify-center rounded-[32px] px-0 py-8 lg:mx-0">
                        <BookCover
                            title={ebook.title}
                            coverUrl={ebook.cover_url}
                            colorIndex={0}
                            size="lg"
                            priority
                        />
                    </div>

                    <div className="flex min-w-0 flex-[1_1_300px] flex-col items-start gap-[18px]">
                        <Link
                            href={library_url}
                            className="text-framboesa hover:text-ameixa lm-press inline-flex min-h-11 items-center gap-2 font-bold underline underline-offset-4"
                        >
                            <ChevronLeftIcon />
                            Voltar à biblioteca
                        </Link>

                        <div className="flex w-full items-start justify-between gap-4">
                            <h1 className="font-display text-ameixa m-0 text-[30px] leading-[1.1] font-bold tracking-[-0.01em] md:text-[40px]">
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

                        <RatingSummary summary={reviews.summary} />

                        <div className="w-full">
                            <div
                                role="img"
                                aria-label={previewAria}
                                className="lm-preview-progress w-full"
                            >
                                <span
                                    style={{
                                        width: `${previewPercentage}%`,
                                    }}
                                />
                            </div>
                            <span className="text-secundario mt-1 block text-sm">
                                {formatPages(ebook.page_count)},{' '}
                                {previewCaption}
                            </span>
                        </div>

                        <p className="text-ameixa m-0 text-[17px] leading-7 whitespace-pre-line">
                            {ebook.description?.trim()
                                ? ebook.description
                                : 'Este Ebook ainda não tem descrição.'}
                        </p>

                        <span className="font-display text-ameixa text-2xl font-bold tracking-[-0.01em]">
                            {pricesValidated
                                ? formatPrice(ebook.price_kz)
                                : content['landing.books.price_note']}
                        </span>

                        {reading_progress !== null && (
                            <div className="w-full max-w-md">
                                <div
                                    role="progressbar"
                                    aria-label="Progresso de leitura"
                                    aria-valuemin={0}
                                    aria-valuemax={100}
                                    aria-valuenow={reading_progress.percentage}
                                    className="lm-progress h-2"
                                >
                                    <span
                                        style={{
                                            width: `${reading_progress.percentage}%`,
                                        }}
                                    />
                                </div>
                                <p className="text-secundario mt-1 text-xs">
                                    {reading_progress.completed
                                        ? 'Concluído'
                                        : `${reading_progress.percentage}% · p. ${reading_progress.last_page} de ${reading_progress.page_count}`}
                                </p>
                            </div>
                        )}

                        <div className="hidden w-full sm:block">
                            <PurchaseActions
                                ebook={ebook}
                                cta={purchase_cta}
                                coupon={coupon}
                            />
                            {purchaseStatus !== null && (
                                <div className="mt-3">{purchaseStatus}</div>
                            )}
                        </div>

                        <span className="bg-pessego text-ameixa inline-flex rounded-full px-3.5 py-1.5 text-sm font-bold">
                            Acesso vitalício
                        </span>
                    </div>
                </div>

                <ReviewSection reviews={reviews} />
            </div>

            <div className="border-rubor fixed inset-x-0 bottom-0 z-40 border-t-2 bg-white/95 px-4 py-3 shadow-[0_-12px_30px_rgba(46,15,51,0.08)] backdrop-blur sm:hidden">
                {purchaseStatus !== null && (
                    <div className="mb-2 text-center">{purchaseStatus}</div>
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
