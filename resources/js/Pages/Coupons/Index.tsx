import Breadcrumbs from '@/Components/Breadcrumbs';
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

function stateClasses(state: WalletCoupon['state']): string {
    return state === 'available'
        ? 'bg-[#513B2D] text-[#F9F5E9]'
        : state === 'reserved'
          ? 'bg-[#EFDFC6] text-[#2A1C13]'
          : 'bg-[#2A1C13]/10 text-[#2A1C13]/70';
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
            <code className="rounded-md bg-[#2A1C13]/5 px-3 py-2 font-mono text-sm tracking-[0.12em] text-[#2A1C13]">
                {code}
            </code>
            <button
                type="button"
                onClick={copy}
                className="lm-press inline-flex min-h-11 items-center rounded-full border border-[#513B2D]/30 px-4 text-xs font-semibold text-[#513B2D] transition hover:bg-[#EFDFC6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                aria-label={`Copiar código ${code}`}
            >
                {status === 'copied'
                    ? 'Copiado'
                    : status === 'error'
                      ? 'Não foi possível copiar'
                      : 'Copiar código'}
            </button>
        </div>
    );
}

function CouponCard({ coupon }: { coupon: WalletCoupon }) {
    const canOpen =
        coupon.ebook.url !== null &&
        (coupon.state === 'available' ||
            coupon.state === 'owned' ||
            coupon.state === 'used');

    return (
        <article className="flex h-full flex-col overflow-hidden rounded-xl border border-[#EFDFC6] bg-[#F9F5E9] shadow-sm">
            <div className="flex gap-4 p-5">
                <div className="h-24 w-18 shrink-0 overflow-hidden rounded-md bg-[#EFDFC6]">
                    {coupon.ebook.cover_url !== null ? (
                        <img
                            src={coupon.ebook.cover_url}
                            alt={`Capa de ${coupon.ebook.title}`}
                            width={72}
                            height={96}
                            className="h-full w-full object-cover"
                            loading="lazy"
                        />
                    ) : (
                        <span className="flex h-full w-full items-center justify-center text-center text-[10px] font-semibold tracking-[0.12em] text-[#513B2D] uppercase">
                            Laudi Maison
                        </span>
                    )}
                </div>

                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <span
                            className={`rounded-full px-2.5 py-1 text-[10px] font-bold tracking-[0.06em] uppercase ${stateClasses(coupon.state)}`}
                        >
                            {coupon.state_label}
                        </span>
                        <span className="font-serif text-2xl font-semibold text-[#513B2D]">
                            {coupon.percentage}%
                        </span>
                    </div>
                    <h3 className="mt-2 font-serif text-lg font-semibold text-[#2A1C13]">
                        {coupon.ebook.title}
                    </h3>
                    {coupon.valid_until_label !== null && (
                        <p className="mt-1 text-xs text-[#2A1C13]/65">
                            {coupon.state === 'available'
                                ? 'Válido até '
                                : coupon.state === 'expired'
                                  ? 'Terminou a validade em '
                                  : 'Validade: '}
                            {coupon.valid_until_label}
                        </p>
                    )}
                    {coupon.state === 'reserved' && (
                        <p className="mt-1 text-xs text-[#2A1C13]/65">
                            Associado a uma compra em curso.
                        </p>
                    )}
                    {coupon.state === 'used' && (
                        <p className="mt-1 text-xs text-[#2A1C13]/65">
                            Este cupão já foi utilizado.
                        </p>
                    )}
                    {coupon.state === 'owned' && (
                        <p className="mt-1 text-xs text-[#2A1C13]/65">
                            Já tens este Ebook; o cupão fica no histórico.
                        </p>
                    )}
                </div>
            </div>

            <div className="mt-auto space-y-3 border-t border-[#EFDFC6] px-5 py-4">
                {coupon.state === 'available' ? (
                    <CopyCode code={coupon.code} />
                ) : (
                    <code className="inline-block rounded-md bg-[#2A1C13]/5 px-3 py-2 font-mono text-sm tracking-[0.12em] text-[#2A1C13]">
                        {coupon.code}
                    </code>
                )}

                <div className="flex flex-wrap gap-2">
                    {canOpen && coupon.ebook.url !== null && (
                        <Link
                            href={coupon.ebook.url}
                            className="inline-flex min-h-11 items-center rounded-full bg-[#513B2D] px-4 text-sm font-semibold text-[#F9F5E9] transition hover:bg-[#2A1C13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                        >
                            Ver Ebook
                        </Link>
                    )}
                    {coupon.state === 'reserved' &&
                        coupon.purchase_url !== null && (
                            <Link
                                href={coupon.purchase_url}
                                className="lm-press inline-flex min-h-11 items-center rounded-full border border-[#513B2D]/30 px-4 text-sm font-semibold text-[#513B2D] transition hover:bg-[#EFDFC6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                            >
                                Ver compra
                            </Link>
                        )}
                </div>
            </div>
        </article>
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
        <section aria-label={title} className="space-y-3">
            <div className="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 className="font-serif text-2xl font-semibold text-[#2A1C13]">
                        {title}
                    </h2>
                    <p className="text-sm text-[#2A1C13]/65">{subtitle}</p>
                </div>
                <span className="rounded-full bg-[#EFDFC6] px-3 py-1 text-xs font-bold text-[#513B2D]">
                    {countLabel(coupons.length, 'cupão', 'cupões')}
                </span>
            </div>

            {coupons.length === 0 ? (
                <p className="rounded-xl border border-dashed border-[#513B2D]/20 px-5 py-6 text-sm text-[#2A1C13]/65">
                    {emptyMessage}
                </p>
            ) : (
                <div className="grid gap-4 md:grid-cols-2">
                    {coupons.map((coupon) => (
                        <CouponCard key={coupon.id} coupon={coupon} />
                    ))}
                </div>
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
        <AuthenticatedLayout
            header={
                <h2 className="text-xl leading-tight font-semibold text-[#2A1C13]">
                    Os meus cupões
                </h2>
            }
        >
            <Head title="Os meus cupões" />

            <div className="py-6 sm:py-8">
                <div className="lm-enter-stagger mx-auto max-w-5xl space-y-8 px-4 sm:px-6 lg:px-8">
                    <Breadcrumbs
                        items={[
                            { label: 'A minha conta', href: urls.dashboard },
                            { label: 'Os meus cupões' },
                        ]}
                    />

                    <header>
                        <h1 className="font-serif text-3xl leading-tight font-semibold text-[#2A1C13] sm:text-4xl">
                            Os meus cupões
                        </h1>
                        <p className="mt-1 max-w-2xl text-sm text-[#2A1C13]/65">
                            Benefícios emitidos quando um novo Ebook é
                            publicado. Só tu vês os teus códigos.
                        </p>
                    </header>

                    {inbox.unread_count > 0 && inbox.items.length > 0 && (
                        <section
                            aria-label="Novidades"
                            className="rounded-xl border border-[#513B2D]/15 bg-[#EFDFC6]/60 p-5"
                        >
                            <p className="text-[10px] font-bold tracking-[0.14em] text-[#513B2D] uppercase">
                                Novidades
                            </p>
                            <div className="mt-3 space-y-3">
                                {inbox.items.map((item) => (
                                    <div
                                        key={item.id}
                                        className="flex flex-wrap items-start justify-between gap-3"
                                    >
                                        <div className="min-w-0">
                                            <p className="font-serif text-lg font-semibold text-[#2A1C13]">
                                                {item.title}
                                            </p>
                                            <p className="text-sm text-[#2A1C13]/65">
                                                {item.body}
                                            </p>
                                        </div>
                                        <Link
                                            href={item.url}
                                            className="lm-press inline-flex min-h-11 items-center rounded-full border border-[#513B2D]/30 px-4 text-sm font-semibold text-[#513B2D] transition hover:bg-[#F9F5E9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                                        >
                                            Ver cupão
                                        </Link>
                                    </div>
                                ))}
                            </div>
                        </section>
                    )}

                    {isEmpty ? (
                        <div className="rounded-xl border border-dashed border-[#513B2D]/20 bg-[#F9F5E9] px-6 py-10 text-center">
                            <p className="font-serif text-xl font-semibold text-[#2A1C13]">
                                Ainda não tens cupões.
                            </p>
                            <p className="mt-2 text-sm text-[#2A1C13]/65">
                                Continua a ler para desbloquear benefícios em
                                novos lançamentos.
                            </p>
                            <Link
                                href={urls.catalog}
                                className="lm-press mt-5 inline-flex min-h-11 items-center rounded-full bg-[#513B2D] px-5 text-sm font-semibold text-[#F9F5E9] transition hover:bg-[#2A1C13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                            >
                                Explorar o catálogo
                            </Link>
                        </div>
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

                    <div className="flex flex-wrap gap-3 border-t border-[#EFDFC6] pt-6">
                        <Link
                            href={urls.dashboard}
                            className="lm-press inline-flex min-h-11 items-center rounded-full border border-[#513B2D]/30 px-4 text-sm font-semibold text-[#513B2D] transition hover:bg-[#EFDFC6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                        >
                            Voltar à conta
                        </Link>
                        <Link
                            href={urls.library}
                            className="lm-press inline-flex min-h-11 items-center rounded-full border border-[#513B2D]/30 px-4 text-sm font-semibold text-[#513B2D] transition hover:bg-[#EFDFC6] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                        >
                            A minha biblioteca
                        </Link>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
