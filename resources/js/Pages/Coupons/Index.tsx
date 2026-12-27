import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import type { PageProps } from '@/types';
import type { CouponInbox, CouponWallet, WalletCoupon } from '@/types/coupon';
import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState, type ReactNode } from 'react';

type CouponsProps = PageProps<{
    wallet: CouponWallet;
    inbox: CouponInbox;
    urls: {
        catalog: string;
        library: string;
        dashboard: string;
    };
}>;

function usedAtLabel(coupon: WalletCoupon): string | null {
    const extended = coupon as WalletCoupon & {
        used_at_label?: string | null;
    };

    return extended.used_at_label ?? null;
}

function validityPrefix(state: WalletCoupon['state']): string {
    return state === 'available' ? 'Válido até' : 'Validade:';
}

function stateBadgeClass(state: WalletCoupon['state']): string {
    if (state === 'reserved') {
        return 'bg-pessego text-ameixa';
    }

    if (state === 'available') {
        return 'bg-sucesso-suave text-sucesso';
    }

    return 'bg-linha text-ameixa';
}

function couponDetail(coupon: WalletCoupon): string | null {
    switch (coupon.state) {
        case 'reserved':
            return 'Aplicado a uma compra em curso';
        case 'used': {
            const label = usedAtLabel(coupon) ?? coupon.valid_until_label;

            return label !== null ? `Usado em ${label}` : 'Usado';
        }
        case 'expired':
            return coupon.valid_until_label !== null
                ? `Expirou em ${coupon.valid_until_label}`
                : 'Expirou';
        case 'owned':
            return 'O cupão fica no histórico.';
        default:
            return null;
    }
}

function CodePill({ code }: { code: string }) {
    return (
        <code className="border-framboesa block w-full rounded-[10px] border-2 border-dashed bg-white px-2.5 py-2.5 text-center font-mono text-base break-all">
            {code}
        </code>
    );
}

async function copyText(code: string): Promise<boolean> {
    try {
        if (navigator.clipboard?.writeText !== undefined) {
            await navigator.clipboard.writeText(code);

            return true;
        }
    } catch {
        // Continua para o método antigo quando o browser bloqueia a área de transferência.
    }

    try {
        const textarea = document.createElement('textarea');
        textarea.value = code;
        textarea.setAttribute('readonly', '');
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.focus();
        textarea.select();
        const copied = document.execCommand('copy');
        textarea.remove();

        return copied;
    } catch {
        return false;
    }
}

function CopyCodeButton({ code }: { code: string }) {
    const [status, setStatus] = useState<'idle' | 'copied' | 'error'>('idle');

    const copy = async () => {
        if (await copyText(code)) {
            setStatus('copied');
            window.setTimeout(() => setStatus('idle'), 2000);

            return;
        }

        setStatus('error');
    };

    return (
        <>
            <button
                type="button"
                onClick={copy}
                className="lm-btn lm-btn-primary w-full"
                aria-label={`Copiar código ${code}`}
            >
                <CopyIcon />
                {status === 'copied' ? 'Copiado' : 'Copiar código'}
            </button>
            <span role="status" className="sr-only">
                {status === 'copied' ? 'Código copiado.' : ''}
            </span>
            {status === 'error' && (
                <p role="alert" className="text-framboesa text-sm font-medium">
                    Não foi possível copiar. Selecciona o código e copia-o.
                </p>
            )}
        </>
    );
}

function AvailableCouponCard({ coupon }: { coupon: WalletCoupon }) {
    return (
        <li className="border-rubor bg-rubor rounded-card flex flex-col gap-2.5 border-2 p-[18px]">
            <span className="font-display text-framboesa text-[56px] leading-none font-bold tracking-[-0.01em]">
                {coupon.percentage}%
            </span>
            <strong className="text-base break-words">
                {coupon.ebook.title}
            </strong>
            {coupon.valid_until_label !== null && (
                <span className="text-sm">
                    {validityPrefix(coupon.state)} {coupon.valid_until_label}
                </span>
            )}
            <CodePill code={coupon.code} />
            <CopyCodeButton code={coupon.code} />
            {coupon.ebook.url !== null && (
                <Link
                    href={coupon.ebook.url}
                    className="lm-btn lm-btn-secondary w-full"
                >
                    <BookOpenIcon />
                    Ver Ebook
                </Link>
            )}
        </li>
    );
}

function StateCouponCard({ coupon }: { coupon: WalletCoupon }) {
    const detail = couponDetail(coupon);

    return (
        <li className="border-rubor rounded-card flex flex-col gap-2 border-2 bg-white p-4">
            <div className="flex flex-wrap items-center gap-2.5">
                <span
                    className={`inline-flex rounded-full px-2.5 py-[3px] text-xs leading-[1.4] font-bold whitespace-nowrap ${stateBadgeClass(coupon.state)}`}
                >
                    {coupon.state_label}
                </span>
            </div>
            <span className="font-display text-framboesa text-[40px] leading-none font-bold tracking-[-0.01em]">
                {coupon.percentage}%
            </span>
            <strong className="text-base break-words">
                {coupon.ebook.title}
            </strong>
            {detail !== null && (
                <span className="text-secundario text-sm">{detail}</span>
            )}
            {coupon.state === 'reserved' && coupon.purchase_url !== null && (
                <Link
                    href={coupon.purchase_url}
                    className="lm-btn lm-btn-secondary lm-btn-sm mt-1 self-start"
                >
                    Ver compra
                </Link>
            )}
        </li>
    );
}

function CouponSection({
    title,
    coupons,
    emptyMessage,
    kind,
}: {
    title: string;
    coupons: WalletCoupon[];
    emptyMessage: string;
    kind: 'available' | 'states';
}) {
    return (
        <section aria-label={title} className="flex flex-col gap-3">
            <h2 className="font-display text-xl leading-tight font-bold tracking-[-0.01em]">
                {title}
            </h2>

            {coupons.length === 0 ? (
                <p className="border-linha rounded-card text-secundario border border-dashed bg-white px-4 py-5 text-sm">
                    {emptyMessage}
                </p>
            ) : (
                <ul className="grid grid-cols-1 items-start gap-3.5 md:grid-cols-2">
                    {coupons.map((coupon) =>
                        kind === 'available' ? (
                            <AvailableCouponCard
                                key={coupon.id}
                                coupon={coupon}
                            />
                        ) : (
                            <StateCouponCard key={coupon.id} coupon={coupon} />
                        ),
                    )}
                </ul>
            )}
        </section>
    );
}

function CouponsMessage({
    onRetry,
    error = false,
}: {
    onRetry?: () => void;
    error?: boolean;
}) {
    return (
        <div
            role={error ? 'alert' : 'status'}
            className="bg-rubor rounded-card-lg flex flex-col items-center gap-3.5 px-5 py-10 text-center"
        >
            <CouponIcon className="h-10 w-10" />
            <span>
                {error
                    ? 'Não foi possível carregar os teus cupões.'
                    : 'Ainda não tens cupões. Continua a ler para desbloquear benefícios em novos lançamentos.'}
            </span>
            {error && onRetry !== undefined && (
                <button
                    type="button"
                    onClick={onRetry}
                    className="lm-btn lm-btn-primary lm-btn-sm"
                >
                    <RefreshIcon />
                    Tentar novamente
                </button>
            )}
        </div>
    );
}

export default function Coupons({ wallet }: CouponsProps) {
    const [loadError, setLoadError] = useState(false);

    useEffect(() => {
        const clear = () => setLoadError(false);
        const fail = () => setLoadError(true);

        const offSuccess = router.on('success', clear);
        const offHttp = router.on('httpException', fail);
        const offNetwork = router.on('networkError', fail);

        return () => {
            offSuccess();
            offHttp();
            offNetwork();
        };
    }, []);

    const retry = () => {
        setLoadError(false);
        router.reload({
            onSuccess: () => setLoadError(false),
            onHttpException: () => setLoadError(true),
            onNetworkError: () => setLoadError(true),
        });
    };

    const isEmpty =
        wallet.counts.available === 0 &&
        wallet.counts.reserved === 0 &&
        wallet.counts.history === 0;

    return (
        <AuthenticatedLayout>
            <Head title="Os meus cupões" />

            <div className="flex flex-col gap-5">
                <h1 className="lm-title-page">Os meus cupões</h1>
                <p>
                    Benefícios emitidos quando um novo Ebook é publicado. Só tu
                    vês os teus códigos.
                </p>

                {loadError ? (
                    <CouponsMessage error onRetry={retry} />
                ) : isEmpty ? (
                    <CouponsMessage />
                ) : (
                    <div className="flex flex-col gap-[22px]">
                        <CouponSection
                            title="Disponíveis"
                            coupons={wallet.available}
                            emptyMessage="Não tens cupões disponíveis neste momento."
                            kind="available"
                        />
                        <CouponSection
                            title="Reservados"
                            coupons={wallet.reserved}
                            emptyMessage="Não tens cupões reservados."
                            kind="states"
                        />
                        <CouponSection
                            title="Histórico"
                            coupons={wallet.history}
                            emptyMessage="Ainda não há cupões no histórico."
                            kind="states"
                        />
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}

function IconFrame({
    children,
    className = '',
}: {
    children: ReactNode;
    className?: string;
}) {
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
            className={`flex-none ${className}`}
        >
            {children}
        </svg>
    );
}

function CouponIcon({ className = '' }: { className?: string }) {
    return (
        <svg
            width="40"
            height="40"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            className={`flex-none ${className}`}
        >
            <path d="M3 7h18v4a2 2 0 000 4v3H3v-3a2 2 0 000-4zM14 7v11" />
        </svg>
    );
}

function CopyIcon() {
    return (
        <IconFrame>
            <path d="M8 8h12v12H8zM4 16V4h12" />
        </IconFrame>
    );
}

function BookOpenIcon() {
    return (
        <IconFrame>
            <path d="M12 6c-3-2-6-2-9-1v13c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1zM12 6v13" />
        </IconFrame>
    );
}

function RefreshIcon() {
    return (
        <IconFrame>
            <path d="M20 12a8 8 0 11-3-6M20 4v5h-5" />
        </IconFrame>
    );
}
