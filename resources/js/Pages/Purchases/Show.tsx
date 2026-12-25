import Breadcrumbs from '@/Components/Breadcrumbs';
import FlashToast from '@/Components/FlashToast';
import { PageProps } from '@/types';
import {
    Description,
    Dialog,
    DialogPanel,
    DialogTitle,
} from '@headlessui/react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { FormEvent, useRef, useState } from 'react';

interface PurchaseDetail {
    reference_code: string;
    status: string;
    status_label: string;
    rejection_reason: string | null;
    original_price_kz: number;
    discount_kz: number;
    final_price_kz: number;
    coupon: { percentage: number; code: string } | null;
    created_at: string | null;
    expires_at: string | null;
    can_submit_proof: boolean;
    is_approved: boolean;
}

interface EbookSummary {
    slug: string;
    title: string;
    cover_url: string | null;
    page_count: number;
    preview_pages: number;
}

interface PaymentConfig {
    instructions?: string | null;
    bank_name?: string | null;
    account_name?: string | null;
    iban?: string | null;
    phone?: string | null;
    support_hours?: string | null;
    whatsapp_url?: string | null;
}

interface ProofSummary {
    url: string;
    created_at: string | null;
}

type PurchaseProps = PageProps<{
    purchase: PurchaseDetail;
    ebook: EbookSummary;
    proof: ProofSummary | null;
    payment: PaymentConfig;
    proof_max_kb: number;
    store_proof_url: string;
    cancel_url: string | null;
    book_url: string;
    library_url: string;
    reader_url: string | null;
}>;

const priceFormatter = new Intl.NumberFormat('pt-PT', {
    maximumFractionDigits: 0,
    useGrouping: 'always',
});

const dateFormatter = new Intl.DateTimeFormat('pt-PT', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

function formatPrice(value: number): string {
    return `${priceFormatter.format(value)} Kz`;
}

function formatDate(value: string | null): string | null {
    if (value === null) {
        return null;
    }

    return dateFormatter.format(new Date(value));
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

function Cover({ ebook }: { ebook: EbookSummary }) {
    if (ebook.cover_url === null) {
        return (
            <div className="bg-rubor text-ameixa flex h-full w-full flex-col items-center justify-center gap-2 p-2 text-center">
                <BookIcon className="text-framboesa h-8 w-8" />
                <span className="text-[8px] font-medium tracking-[0.14em] uppercase">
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

function CopyButton({ value }: { value: string }) {
    const [copied, setCopied] = useState(false);

    const copy = async (): Promise<void> => {
        if (navigator.clipboard === undefined) {
            return;
        }

        try {
            await navigator.clipboard.writeText(value);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2000);
        } catch {
            // O utilizador pode copiar manualmente.
        }
    };

    return (
        <button
            type="button"
            onClick={copy}
            className="lm-btn lm-btn-secondary lm-btn-sm shrink-0"
            aria-live="polite"
        >
            {copied ? 'Copiado' : 'Copiar'}
        </button>
    );
}

function PaymentOption({
    number,
    title,
    value,
    detail,
}: {
    number: string;
    title: string;
    value: string;
    detail?: string | null;
}) {
    return (
        <div className="border-linha bg-suave rounded-2xl border p-4 sm:p-5">
            <div className="flex items-start justify-between gap-3">
                <div className="flex items-center gap-2">
                    <span className="bg-rubor text-ameixa flex h-8 w-8 items-center justify-center rounded-full text-xs font-semibold">
                        {number}
                    </span>
                    <h3 className="font-medium text-[var(--color-ameixa)]">
                        {title}
                    </h3>
                </div>
                <span className="bg-branco text-secundario rounded-full px-2 py-1 text-[10px] font-semibold tracking-wide whitespace-nowrap uppercase">
                    {number === '1' ? 'Opção 1' : 'Opção 2'}
                </span>
            </div>

            <div className="mt-4 flex items-end justify-between gap-3">
                <div className="min-w-0">
                    {detail !== null &&
                        detail !== undefined &&
                        detail !== '' && (
                            <p className="text-xs text-[var(--color-secundario)]">
                                {detail}
                            </p>
                        )}
                    <p className="mt-1 font-mono text-sm break-all text-[var(--color-ameixa)]">
                        {value}
                    </p>
                </div>
                <CopyButton value={value} />
            </div>
        </div>
    );
}

const statusCopy: Record<
    string,
    { title: string; message: string; tone: string }
> = {
    aguarda_comprovativo: {
        title: 'Aguarda comprovativo',
        message:
            'Falta submeter o comprovativo para a equipa validar o pagamento. Envia-o nesta página até à data indicada.',
        tone: 'bg-rubor text-ameixa',
    },
    em_validacao: {
        title: 'Comprovativo em análise',
        message:
            'A equipa está a confirmar o pagamento. Não precisas de enviar outro comprovativo.',
        tone: 'bg-rubor text-ameixa',
    },
    aprovada: {
        title: 'Compra aprovada',
        message: 'O pagamento foi confirmado. Já podes ler o Ebook completo.',
        tone: 'bg-sucesso-suave text-sucesso',
    },
    rejeitada: {
        title: 'Comprovativo rejeitado',
        message: 'Vê o motivo abaixo e submete um novo comprovativo.',
        tone: 'bg-rubor text-ameixa',
    },
    cancelada: {
        title: 'Compra cancelada',
        message:
            'Esta compra foi cancelada. Podes iniciar uma nova na página do livro.',
        tone: 'bg-suave text-secundario',
    },
};

function StatusFlow({ status }: { status: string }) {
    if (status === 'cancelada') {
        return (
            <p className="mt-5 rounded-2xl border border-[var(--color-linha)] bg-[var(--color-suave)] px-4 py-3 text-sm font-semibold text-[var(--color-secundario)]">
                Compra cancelada
            </p>
        );
    }

    const steps = [
        { label: 'Submissão' },
        { label: 'Em análise' },
        { label: 'Decisão' },
    ];

    const activeIndex =
        status === 'aguarda_comprovativo'
            ? 0
            : status === 'em_validacao'
              ? 1
              : 2;

    return (
        <div className="mt-5 grid grid-cols-3 gap-2">
            {steps.map((step, index) => {
                const isDecision = index === 2;
                const isRejected = isDecision && status === 'rejeitada';
                const isApproved = isDecision && status === 'aprovada';
                const isActive = index === activeIndex && !isDecision;
                const isDone = index < activeIndex;

                let className = 'border-linha bg-suave text-secundario';

                if (isApproved) {
                    className = 'border-sucesso bg-sucesso-suave text-sucesso';
                } else if (isRejected) {
                    className = 'border-framboesa bg-rubor text-ameixa';
                } else if (isActive || isDone) {
                    className = 'border-framboesa bg-rubor text-ameixa';
                }

                return (
                    <div
                        key={step.label}
                        className={`rounded-xl border px-2 py-3 text-center text-[11px] font-medium ${className}`}
                    >
                        <span
                            className="mb-1 block text-base"
                            aria-hidden="true"
                        >
                            {isApproved
                                ? '✓'
                                : isRejected
                                  ? '!'
                                  : isDone
                                    ? '✓'
                                    : String(index + 1)}
                        </span>
                        {step.label}
                    </div>
                );
            })}
        </div>
    );
}

export default function Show({
    book_url,
    cancel_url,
    ebook,
    library_url,
    payment,
    proof,
    proof_max_kb,
    purchase,
    reader_url,
    store_proof_url,
}: PurchaseProps) {
    const { data, setData, post, processing, errors, reset } = useForm<{
        proof: File | null;
    }>({
        proof: null,
    });
    const [cancelDialogOpen, setCancelDialogOpen] = useState(false);
    const [cancelSubmitting, setCancelSubmitting] = useState(false);
    const keepPurchaseRef = useRef<HTMLButtonElement | null>(null);

    const phone = payment.phone?.trim() || null;
    const iban = payment.iban?.trim() || null;
    const bankName = payment.bank_name?.trim() || null;
    const accountName = payment.account_name?.trim() || null;
    const instructions =
        payment.instructions?.trim() ||
        'Os dados de pagamento são confirmados pelo concierge.';
    const whatsappUrl = payment.whatsapp_url?.trim() || null;
    const supportHours = payment.support_hours?.trim() || null;

    const copy = statusCopy[purchase.status] ?? {
        title: purchase.status_label,
        message: '',
        tone: 'bg-[var(--color-rubor)] text-[var(--color-ameixa)]',
    };

    const proofLimit =
        proof_max_kb % 1024 === 0
            ? `${proof_max_kb / 1024} MB`
            : `${proof_max_kb} KB`;
    const hasPaymentDetails = phone !== null || iban !== null;

    const submit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        post(store_proof_url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => reset('proof'),
        });
    };

    const cancelPurchase = (): void => {
        if (cancel_url === null) {
            return;
        }

        setCancelDialogOpen(true);
    };

    const confirmCancelPurchase = (): void => {
        if (cancel_url === null || cancelSubmitting) {
            return;
        }

        router.post(cancel_url, undefined, {
            preserveScroll: true,
            onStart: () => setCancelSubmitting(true),
            onSuccess: () => setCancelDialogOpen(false),
            onError: () => setCancelDialogOpen(false),
            onFinish: () => setCancelSubmitting(false),
        });
    };

    return (
        <>
            <Head title={`Compra — ${ebook.title}`} />

            <div className="min-h-screen bg-[var(--color-suave)] text-[var(--color-ameixa)]">
                <FlashToast />
                <header className="border-b border-[var(--color-linha)] bg-[var(--color-branco)]/95 backdrop-blur">
                    <div className="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-4 sm:px-6">
                        <Link
                            href={route('home')}
                            className="font-display text-lg font-bold tracking-tight text-[var(--color-ameixa)] no-underline"
                        >
                            Laudi Maison
                        </Link>

                        <Link
                            href={route('dashboard')}
                            className="inline-flex min-h-11 items-center rounded-full px-3 text-sm font-semibold text-[var(--color-secundario)] transition hover:text-[var(--color-ameixa)]"
                        >
                            A minha conta
                        </Link>
                    </div>
                </header>

                <main className="mx-auto max-w-3xl px-4 py-8 sm:px-6 sm:py-12">
                    <Breadcrumbs
                        className="mb-6"
                        items={[
                            {
                                label: 'A minha conta',
                                href: route('dashboard'),
                            },
                            {
                                label: 'A minha biblioteca',
                                href: route('library.index'),
                            },
                            { label: `Compra ${purchase.reference_code}` },
                        ]}
                    />
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <Link
                            href={book_url}
                            className="inline-flex items-center gap-1 text-sm font-medium text-[var(--color-secundario)] transition hover:text-[var(--color-ameixa)]"
                        >
                            <span aria-hidden="true">←</span>
                            Voltar ao livro
                        </Link>

                        <Link
                            href={library_url}
                            className="text-sm font-medium text-[var(--color-secundario)] underline-offset-4 transition hover:text-[var(--color-ameixa)] hover:underline"
                        >
                            Biblioteca
                        </Link>
                    </div>

                    <p className="lm-eyebrow mt-8">
                        Compra segura · Laudi Maison
                    </p>
                    <h1 className="lm-title-page mt-2">Estado da compra</h1>
                    <p className="mt-3 max-w-2xl text-base leading-relaxed text-[var(--color-secundario)]">
                        Acompanha o pagamento do teu Ebook e vê o próximo passo.
                    </p>

                    <section
                        aria-labelledby="purchase-next-step"
                        className="lm-card mt-6 border-l-4 border-l-[var(--color-framboesa)] bg-white p-4 sm:p-6"
                    >
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div className="min-w-0">
                                <p className="lm-eyebrow">Próximo passo</p>
                                <h2
                                    id="purchase-next-step"
                                    className="lm-title-section mt-1"
                                >
                                    {copy.title}
                                </h2>
                            </div>
                            <span
                                className={`rounded-full px-3 py-1 text-xs font-semibold ${copy.tone}`}
                            >
                                {purchase.status_label}
                            </span>
                        </div>
                        <p className="mt-3 max-w-2xl text-sm leading-relaxed text-[var(--color-secundario)]">
                            {copy.message}
                        </p>
                        {purchase.is_approved && reader_url !== null && (
                            <Link
                                href={reader_url}
                                className="lm-btn lm-btn-primary mt-4"
                            >
                                Ler Ebook
                            </Link>
                        )}
                        {purchase.can_submit_proof && (
                            <a
                                href="#comprovativo"
                                className="lm-btn lm-btn-secondary mt-4"
                            >
                                {purchase.status === 'rejeitada'
                                    ? 'Submeter novo comprovativo'
                                    : 'Enviar comprovativo'}
                            </a>
                        )}
                    </section>

                    <section className="lm-card mt-8 bg-white p-4 sm:p-6">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <span className="rounded-full bg-[var(--color-pessego)] px-3 py-1 text-[10px] font-semibold tracking-[0.14em] text-[var(--color-ameixa)] uppercase">
                                {purchase.is_approved
                                    ? 'Acesso vitalício'
                                    : 'Acesso após aprovação'}
                            </span>
                            <span className="rounded-full border border-[var(--color-linha)] bg-[var(--color-suave)] px-3 py-1 font-mono text-xs text-[var(--color-ameixa)]">
                                {purchase.reference_code}
                            </span>
                        </div>

                        <div className="mt-5 flex gap-4">
                            <div className="lm-cover h-32 w-24 shrink-0 overflow-hidden border border-[var(--color-linha)] bg-white shadow-sm">
                                <Cover ebook={ebook} />
                            </div>
                            <div className="min-w-0">
                                <h2 className="font-display text-xl leading-snug font-bold">
                                    {ebook.title}
                                </h2>
                                <p className="mt-1 text-sm text-[var(--color-secundario)]">
                                    Laudi Maison • {ebook.page_count} páginas
                                </p>
                                {purchase.created_at !== null && (
                                    <p className="mt-3 text-xs text-[var(--color-secundario)]">
                                        Pedido de{' '}
                                        {formatDate(purchase.created_at)}
                                    </p>
                                )}
                                {purchase.status === 'aguarda_comprovativo' &&
                                    purchase.expires_at !== null && (
                                        <p className="mt-1 text-xs text-[var(--color-secundario)]">
                                            Submete o comprovativo até{' '}
                                            {formatDate(purchase.expires_at)}.
                                        </p>
                                    )}
                            </div>
                        </div>

                        <dl className="mt-5 space-y-2 border-t border-[var(--color-linha)] pt-4 text-sm">
                            <div className="flex items-center justify-between gap-3">
                                <dt className="text-[var(--color-secundario)]">
                                    Valor do catálogo
                                </dt>
                                <dd>
                                    {formatPrice(purchase.original_price_kz)}
                                </dd>
                            </div>

                            {purchase.discount_kz > 0 && (
                                <div className="flex items-center justify-between gap-3">
                                    <dt className="text-[var(--color-secundario)]">
                                        Desconto
                                        {purchase.coupon !== null
                                            ? ` (cupão ${purchase.coupon.percentage}%)`
                                            : ''}
                                    </dt>
                                    <dd className="text-[var(--color-ameixa)]">
                                        −{formatPrice(purchase.discount_kz)}
                                    </dd>
                                </div>
                            )}

                            <div className="flex items-end justify-between gap-3 border-t border-[var(--color-linha)] pt-3">
                                <dt className="font-medium">Total</dt>
                                <dd className="font-display text-2xl font-bold">
                                    {formatPrice(purchase.final_price_kz)}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    {purchase.can_submit_proof && (
                        <section className="lm-card mt-6 bg-white p-4 sm:p-6">
                            <div className="flex flex-wrap items-start justify-between gap-2">
                                <h2 className="lm-title-section">Como pagar</h2>
                                <span className="rounded-full border border-[var(--color-linha)] px-3 py-1 text-xs font-medium text-[var(--color-secundario)]">
                                    Fuso Luanda (WAT)
                                </span>
                            </div>

                            <p className="mt-3 text-sm leading-relaxed whitespace-pre-line text-[var(--color-secundario)]">
                                {instructions}
                            </p>

                            <div className="mt-4 space-y-3">
                                {phone !== null && (
                                    <PaymentOption
                                        number="1"
                                        title="Multicaixa Express"
                                        detail="Número de telefone vinculado"
                                        value={phone}
                                    />
                                )}

                                {iban !== null && (
                                    <PaymentOption
                                        number="2"
                                        title="Transferência Bancária (IBAN)"
                                        detail={[bankName, accountName]
                                            .filter(Boolean)
                                            .join(' • ')}
                                        value={iban}
                                    />
                                )}

                                {!hasPaymentDetails && (
                                    <div className="rounded-xl border border-dashed border-[var(--color-linha)] bg-[var(--color-branco)] p-4 text-sm text-[var(--color-secundario)]">
                                        Os dados de pagamento são confirmados
                                        pelo concierge antes da transferência.
                                    </div>
                                )}
                            </div>

                            {whatsappUrl !== null && (
                                <a
                                    href={whatsappUrl}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="lm-btn lm-btn-secondary lm-btn-sm mt-4"
                                >
                                    Falar com o concierge
                                </a>
                            )}

                            {supportHours !== null && (
                                <p className="mt-3 text-xs text-[var(--color-secundario)]">
                                    Atendimento: {supportHours}
                                </p>
                            )}
                        </section>
                    )}

                    <section
                        id="comprovativo"
                        className="lm-card mt-6 bg-white p-4 sm:p-6"
                    >
                        <h2 className="lm-title-section">
                            Comprovativo de pagamento
                        </h2>
                        <p className="mt-2 text-sm leading-relaxed text-[var(--color-secundario)]">
                            Envia uma imagem ou PDF legível do pagamento.
                        </p>

                        {proof !== null && (
                            <div className="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--color-linha)] bg-[var(--color-branco)] px-4 py-3 text-sm">
                                <span className="text-[var(--color-secundario)]">
                                    Comprovativo enviado
                                    {proof.created_at !== null
                                        ? ` em ${formatDate(proof.created_at)}`
                                        : ''}
                                </span>
                                <a
                                    href={proof.url}
                                    className="font-medium text-[var(--color-ameixa)] underline underline-offset-4"
                                >
                                    Ver comprovativo
                                </a>
                            </div>
                        )}

                        {purchase.can_submit_proof ? (
                            <form onSubmit={submit} className="mt-4">
                                <label
                                    htmlFor="proof"
                                    className="mt-4 flex min-h-40 cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-[var(--color-linha)] bg-[var(--color-suave)] px-4 py-8 text-center transition focus-within:outline-3 focus-within:outline-offset-2 focus-within:outline-[var(--color-ameixa)] hover:border-[var(--color-framboesa)]"
                                >
                                    <span
                                        className="flex h-10 w-10 items-center justify-center rounded-full bg-[var(--color-rubor)] text-[var(--color-ameixa)]"
                                        aria-hidden="true"
                                    >
                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            strokeWidth="1.5"
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            className="h-5 w-5"
                                        >
                                            <path d="M12 16V4m0 0 4 4m-4-4L8 8" />
                                            <path d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                                        </svg>
                                    </span>
                                    <span className="mt-3 font-medium text-[var(--color-ameixa)]">
                                        {data.proof !== null
                                            ? data.proof.name
                                            : 'Carregar comprovativo'}
                                    </span>
                                    <span
                                        id="proof-help"
                                        className="mt-1 text-xs text-[var(--color-secundario)]"
                                    >
                                        Formatos JPG, PNG ou PDF • Até{' '}
                                        {proofLimit}
                                    </span>
                                </label>
                                <input
                                    id="proof"
                                    type="file"
                                    name="proof"
                                    accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                    className="sr-only"
                                    aria-describedby={
                                        errors.proof !== undefined
                                            ? 'proof-error'
                                            : 'proof-help'
                                    }
                                    onChange={(event) =>
                                        setData(
                                            'proof',
                                            event.target.files?.[0] ?? null,
                                        )
                                    }
                                />

                                {errors.proof !== undefined && (
                                    <p
                                        role="alert"
                                        id="proof-error"
                                        className="mt-2 text-sm font-medium text-[var(--color-framboesa)]"
                                    >
                                        {errors.proof}
                                    </p>
                                )}

                                <button
                                    type="submit"
                                    disabled={processing || data.proof === null}
                                    className="lm-btn lm-btn-primary mt-4 w-full"
                                >
                                    {processing
                                        ? 'A submeter…'
                                        : 'Submeter comprovativo para validação'}
                                </button>
                            </form>
                        ) : (
                            <div className="mt-4 rounded-2xl border border-[var(--color-linha)] bg-[var(--color-suave)] p-4 text-sm text-[var(--color-secundario)]">
                                {purchase.is_approved
                                    ? 'O comprovativo já foi aprovado.'
                                    : purchase.status === 'em_validacao'
                                      ? 'O comprovativo está em análise. Não é necessário enviar outro.'
                                      : 'Esta compra não está a aceitar novos comprovativos.'}
                            </div>
                        )}
                    </section>

                    <section className="lm-card mt-6 bg-white p-4 sm:p-6">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <h2 className="lm-title-section">
                                Histórico da compra
                            </h2>
                            <span
                                className={`rounded-full px-3 py-1 text-xs font-medium ${copy.tone}`}
                            >
                                {purchase.status_label}
                            </span>
                        </div>

                        <StatusFlow status={purchase.status} />

                        <div className="mt-4 rounded-2xl bg-[var(--color-suave)] p-4">
                            <p className="font-medium">{copy.title}</p>
                            <p className="mt-1 text-sm leading-relaxed text-[var(--color-secundario)]">
                                {copy.message}
                            </p>

                            {purchase.rejection_reason !== null && (
                                <p className="mt-3 rounded-lg bg-[var(--color-rubor)] px-3 py-2 text-sm text-[var(--color-ameixa)]">
                                    Motivo: {purchase.rejection_reason}
                                </p>
                            )}

                            {cancel_url !== null && (
                                <button
                                    type="button"
                                    onClick={cancelPurchase}
                                    className="lm-btn lm-btn-secondary lm-btn-sm mt-4 mr-4"
                                >
                                    Cancelar compra
                                </button>
                            )}

                            {(purchase.status === 'cancelada' ||
                                purchase.status === 'rejeitada') && (
                                <Link
                                    href={book_url}
                                    className="mt-4 inline-flex text-sm font-medium text-[var(--color-ameixa)] underline underline-offset-4"
                                >
                                    Voltar ao livro
                                </Link>
                            )}
                        </div>
                    </section>

                    <p className="mt-8 text-center text-sm text-[var(--color-secundario)]">
                        Laudi Maison · Ebooks de beleza e cuidados
                    </p>
                </main>
            </div>

            <Dialog
                open={cancelDialogOpen}
                onClose={() => {
                    if (!cancelSubmitting) {
                        setCancelDialogOpen(false);
                    }
                }}
                initialFocus={keepPurchaseRef}
                role="alertdialog"
                aria-labelledby="cancel-purchase-title"
                aria-describedby="cancel-purchase-description"
                className="relative z-[70]"
            >
                <div
                    className="fixed inset-0 bg-[var(--color-ameixa)]/50"
                    aria-hidden="true"
                />
                <div className="fixed inset-0 flex items-end justify-center overflow-y-auto sm:items-center sm:p-4">
                    <DialogPanel className="relative w-full rounded-t-[28px] bg-white p-5 text-[var(--color-ameixa)] shadow-[0_24px_50px_rgba(46,15,51,0.18)] sm:max-w-md sm:rounded-[28px] sm:p-6">
                        <DialogTitle
                            id="cancel-purchase-title"
                            className="font-display text-xl font-bold"
                        >
                            Cancelar esta compra?
                        </DialogTitle>
                        <Description
                            id="cancel-purchase-description"
                            className="mt-3 text-sm leading-relaxed text-[var(--color-secundario)]"
                        >
                            Se já pagaste, fala com o concierge antes de
                            cancelar.
                        </Description>
                        {purchase.coupon !== null && (
                            <p className="mt-3 rounded-2xl bg-[var(--color-rubor)] p-3 text-sm leading-relaxed text-[var(--color-ameixa)]">
                                Ao cancelar, o cupão deixa de ficar reservado e
                                não será aplicado a uma nova compra.
                            </p>
                        )}
                        <div className="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-end">
                            <button
                                ref={keepPurchaseRef}
                                type="button"
                                onClick={() => setCancelDialogOpen(false)}
                                disabled={cancelSubmitting}
                                className="lm-btn lm-btn-primary"
                            >
                                <svg
                                    aria-hidden="true"
                                    viewBox="0 0 20 20"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.7"
                                    className="h-4 w-4"
                                >
                                    <path d="M15.8 10H4.2m0 0 5-5m-5 5 5 5" />
                                </svg>
                                Manter compra
                            </button>
                            <button
                                type="button"
                                onClick={confirmCancelPurchase}
                                disabled={cancelSubmitting}
                                className="lm-btn lm-btn-secondary"
                            >
                                <svg
                                    aria-hidden="true"
                                    viewBox="0 0 20 20"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="1.7"
                                    className="h-4 w-4"
                                >
                                    <path d="m5.5 5.5 9 9m0-9-9 9" />
                                </svg>
                                {cancelSubmitting
                                    ? 'A cancelar…'
                                    : 'Sim, cancelar'}
                            </button>
                        </div>
                    </DialogPanel>
                </div>
            </Dialog>
        </>
    );
}
