import Breadcrumbs from '@/Components/Breadcrumbs';
import Badge from '@/Components/ui/Badge';
import BookCover from '@/Components/ui/BookCover';
import EmptyState from '@/Components/ui/EmptyState';
import PageHeader from '@/Components/ui/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import type { PageProps } from '@/types';
import type { CouponInbox, CouponWallet, WalletCoupon } from '@/types/coupon';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

type CouponsProps = PageProps<{
    wallet: CouponWallet;
    inbox: CouponInbox;
    urls: {
        catalog: string;
        library: string;
        dashboard: string;
    };
}>;

function countLabel(value: number, singular: string, plural: string): string {
    return `${value} ${value === 1 ? singular : plural}`;
}

const stateTone = {
    available: 'primary',
    reserved: 'accent',
    used: 'outline',
    expired: 'outline',
    owned: 'outline',
} as const;

function couponDetail(coupon: WalletCoupon): string | null {
    switch (coupon.state) {
        case 'reserved':
            return 'Associado a uma compra em curso.';
        case 'used':
            return 'Este cupão já foi utilizado.';
        case 'owned':
            return 'Já tens este Ebook; o cupão fica no histórico.';
        default:
            return null;
    }
}

function validityPrefix(state: WalletCoupon['state']): string {
    if (state === 'available') {
        return 'Válido até';
    }

    return state === 'expired' ? 'Terminou a validade em' : 'Validade:';
}

function CouponCode({ code }: { code: string }) {
    return (
        <code className="bg-suave rounded-control inline-flex min-h-11 max-w-full items-center px-4 text-sm font-semibold tracking-[0.1em] break-all">
            {code}
        </code>
    );
}

function CopyCode({ code }: { code: string }) {
    const [status, setStatus] = useState<'idle' | 'copied' | 'error'>('idle');

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(code);
            setStatus('copied');
            window.setTimeout(() => setStatus('idle'), 2000);
        } catch {
            setStatus('error');
        }
    };

    return (
        <div className="flex flex-wrap items-center gap-2">
            <CouponCode code={code} />
            <button
                type="button"
                onClick={copy}
                className="lm-btn lm-btn-soft lm-btn-sm"
                aria-label={`Copiar código ${code}`}
            >
                {status === 'copied' ? 'Copiado' : 'Copiar código'}
            </button>
            <span role="status" className="text-sm font-medium">
                {status === 'copied' && (
                    <span className="sr-only">Código copiado.</span>
                )}
                {status === 'error' &&
                    'Não foi possível copiar. Selecciona o código e copia-o.'}
            </span>
        </div>
    );
}

function CouponCard({ coupon }: { coupon: WalletCoupon }) {
    const canOpen =
        coupon.ebook.url !== null &&
        (coupon.state === 'available' ||
            coupon.state === 'owned' ||
            coupon.state === 'used');
    const detail = couponDetail(coupon);

    return (
        <li className="lm-card lm-card-flat flex flex-col p-0">
            <div className="flex gap-4 p-5">
                <BookCover
                    title={coupon.ebook.title}
                    coverUrl={coupon.ebook.cover_url}
                    className="w-20 shrink-0 self-start text-xs"
                />
                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <span className="font-display text-framboesa text-4xl leading-none font-bold">
                            {coupon.percentage}%
                        </span>
                        <Badge tone={stateTone[coupon.state]}>
                            {coupon.state_label}
                        </Badge>
                    </div>
                    <h3 className="font-display mt-3 text-lg leading-6 font-bold break-words">
                        {coupon.ebook.title}
                    </h3>
                    {coupon.valid_until_label !== null && (
                        <p className="lm-muted mt-1 text-sm">
                            {validityPrefix(coupon.state)}{' '}
                            {coupon.valid_until_label}
                        </p>
                    )}
                    {detail !== null && (
                        <p className="lm-muted mt-1 text-sm">{detail}</p>
                    )}
                </div>
            </div>

            <div className="border-linha mt-auto flex flex-wrap items-center gap-3 border-t-2 border-dashed p-5">
                {coupon.state === 'available' ? (
                    <CopyCode code={coupon.code} />
                ) : (
                    <CouponCode code={coupon.code} />
                )}

                {canOpen && coupon.ebook.url !== null && (
                    <Link
                        href={coupon.ebook.url}
                        className={`lm-btn lm-btn-sm ${
                            coupon.state === 'available'
                                ? 'lm-btn-primary'
                                : 'lm-btn-secondary'
                        }`}
                    >
                        Ver Ebook
                    </Link>
                )}
                {coupon.state === 'reserved' &&
                    coupon.purchase_url !== null && (
                        <Link
                            href={coupon.purchase_url}
                            className="lm-btn lm-btn-secondary lm-btn-sm"
                        >
                            Ver compra
                        </Link>
                    )}
            </div>
        </li>
    );
}

function CouponSection({
    title,
    subtitle,
    coupons,
    emptyMessage,
}: {
    title: string;
    subtitle: string;
    coupons: WalletCoupon[];
    emptyMessage: string;
}) {
    return (
        <section aria-label={title} className="space-y-4">
            <div className="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 className="lm-title-section">{title}</h2>
                    <p className="lm-muted mt-1 text-sm">{subtitle}</p>
                </div>
                <Badge>{countLabel(coupons.length, 'cupão', 'cupões')}</Badge>
            </div>

            {coupons.length === 0 ? (
                <p className="border-linha rounded-card lm-muted border border-dashed bg-white px-5 py-6 text-sm">
                    {emptyMessage}
                </p>
            ) : (
                <ul className="grid grid-cols-1 gap-5 md:grid-cols-2">
                    {coupons.map((coupon) => (
                        <CouponCard key={coupon.id} coupon={coupon} />
                    ))}
                </ul>
            )}
        </section>
    );
}

export default function Coupons({ wallet, inbox, urls }: CouponsProps) {
    const isEmpty =
        wallet.counts.available === 0 &&
        wallet.counts.reserved === 0 &&
        wallet.counts.history === 0;

    return (
        <AuthenticatedLayout>
            <Head title="Os meus cupões" />

            <Breadcrumbs
                items={[
                    { label: 'A minha conta', href: urls.dashboard },
                    { label: 'Os meus cupões' },
                ]}
            />

            <PageHeader
                title="Os meus cupões"
                description="Benefícios emitidos quando um novo Ebook é publicado. Só tu vês os teus códigos."
            />

            {inbox.unread_count > 0 && inbox.items.length > 0 && (
                <section
                    aria-labelledby="novidades-titulo"
                    className="bg-rubor rounded-card-lg p-5 sm:p-7"
                >
                    <h2 id="novidades-titulo" className="lm-title-section">
                        Novidades
                    </h2>
                    <ul className="divide-rosa mt-2 divide-y">
                        {inbox.items.map((item) => (
                            <li
                                key={item.id}
                                className="flex flex-wrap items-center justify-between gap-3 py-4 last:pb-0"
                            >
                                <div className="min-w-0">
                                    <p className="font-bold">{item.title}</p>
                                    <p className="text-sm leading-6">
                                        {item.body}
                                    </p>
                                </div>
                                <Link
                                    href={item.url}
                                    className="lm-btn lm-btn-secondary lm-btn-sm"
                                >
                                    Ver cupão
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            {isEmpty ? (
                <EmptyState
                    title="Ainda não tens cupões."
                    description="Continua a ler para desbloquear benefícios em novos lançamentos."
                    action={
                        <Link
                            href={urls.catalog}
                            className="lm-btn lm-btn-primary"
                        >
                            Explorar o catálogo
                        </Link>
                    }
                />
            ) : (
                <>
                    <CouponSection
                        title="Disponíveis"
                        subtitle="Prontos a usar no próximo lançamento."
                        coupons={wallet.available}
                        emptyMessage="Não tens cupões disponíveis neste momento."
                    />
                    <CouponSection
                        title="Reservados"
                        subtitle="Associados a uma compra em curso."
                        coupons={wallet.reserved}
                        emptyMessage="Não tens cupões reservados."
                    />
                    <CouponSection
                        title="Histórico"
                        subtitle="Usados, expirados ou de Ebooks que já tens."
                        coupons={wallet.history}
                        emptyMessage="Ainda não há cupões no histórico."
                    />
                </>
            )}
        </AuthenticatedLayout>
    );
}
