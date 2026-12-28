import BookCover from '@/Components/ui/BookCover';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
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
    prices_validated: boolean;
    price_note: string;
}>;

const priceFormatter = new Intl.NumberFormat('pt-PT', {
    maximumFractionDigits: 0,
    useGrouping: 'always',
});

const dateFormatter = new Intl.DateTimeFormat('pt-PT', {
    dateStyle: 'short',
    timeStyle: 'short',
    timeZone: 'Africa/Luanda',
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

function UploadIcon() {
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
            <path d="M12 19V5M6 11l6-6 6 6" />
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

function CloseIcon() {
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
            <path d="M6 6l12 12M18 6L6 18" />
        </svg>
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
        <div className="border-rubor rounded-2xl border-2 p-4">
            <div className="flex items-start justify-between gap-3">
                <div className="flex min-w-0 items-center gap-2">
                    <span className="bg-framboesa text-branco flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold">
                        {number}
                    </span>
                    <h3 className="min-w-0 font-bold break-words text-[var(--color-ameixa)]">
                        {title}
                    </h3>
                </div>
                <CopyButton value={value} />
            </div>

            {detail !== null && detail !== undefined && detail !== '' && (
                <p className="text-secundario mt-2 text-xs">{detail}</p>
            )}
            <p className="mt-1 font-mono text-sm break-all text-[var(--color-ameixa)]">
                {value}
            </p>
        </div>
    );
}

function ProofRow({ proof }: { proof: ProofSummary }) {
    const sentAt = formatDate(proof.created_at);

    return (
        <div className="border-rubor flex flex-wrap items-center justify-between gap-3 rounded-2xl border-2 px-4 py-3 text-sm">
            <span className="text-secundario min-w-0">
                Comprovativo enviado
                {sentAt !== null ? ` em ${sentAt}` : ''}
            </span>
            <span className="flex flex-wrap items-center gap-3">
                <a
                    href={proof.url}
                    target="_blank"
                    rel="noreferrer"
                    className="lm-link"
                >
                    Ver comprovativo
                </a>
                <a href={proof.url} download className="lm-link">
                    Transferir
                </a>
            </span>
        </div>
    );
}

function ConciergeSupport({
    whatsappUrl,
    supportHours,
}: {
    whatsappUrl: string | null;
    supportHours: string | null;
}) {
    if (whatsappUrl === null && supportHours === null) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center gap-3">
            {whatsappUrl !== null && (
                <a
                    href={whatsappUrl}
                    target="_blank"
                    rel="noreferrer"
                    className="lm-btn lm-btn-secondary lm-btn-sm"
                >
                    Falar com o concierge
                </a>
            )}
            {supportHours !== null && (
                <p className="text-secundario text-xs">
                    Atendimento: {supportHours}
                </p>
            )}
        </div>
    );
}

type SegmentTone = 'on' | 'off' | 'rejected';

interface StatusCopy {
    title: string;
    message: string;
    steps: [string, string, string];
    segments: [SegmentTone, SegmentTone, SegmentTone];
    activeIndex: number;
}

const statusCopy: Record<string, StatusCopy> = {
    aguarda_comprovativo: {
        title: 'Aguarda comprovativo',
        message:
            'Falta submeter o comprovativo para a equipa validar o pagamento.',
        steps: ['Submissão', 'Em análise', 'Decisão'],
        segments: ['on', 'off', 'off'],
        activeIndex: 0,
    },
    em_validacao: {
        title: 'Em validação',
        message:
            'A equipa está a confirmar o pagamento. O estado actualiza nesta página.',
        steps: ['Enviado', 'Em análise', 'Decisão'],
        segments: ['on', 'on', 'off'],
        activeIndex: 1,
    },
    aprovada: {
        title: 'Compra aprovada',
        message: 'O pagamento foi confirmado. Já podes ler o Ebook completo.',
        steps: ['Enviado', 'Analisado', 'Aprovada'],
        segments: ['on', 'on', 'on'],
        activeIndex: 2,
    },
    rejeitada: {
        title: 'Comprovativo rejeitado',
        message: 'Vê o motivo abaixo e submete um novo comprovativo.',
        steps: ['Enviado', 'Analisado', 'Rejeitada'],
        segments: ['on', 'on', 'rejected'],
        activeIndex: 2,
    },
    cancelada: {
        title: 'Compra cancelada',
        message:
            'Esta compra foi cancelada. Podes iniciar uma nova na página do livro.',
        steps: ['Submissão', 'Em análise', 'Cancelada'],
        segments: ['off', 'off', 'off'],
        activeIndex: 2,
    },
};

const segmentClass: Record<SegmentTone, string> = {
    on: 'bg-framboesa',
    off: 'bg-rubor',
    rejected: 'bg-ameixa',
};

function StatusProgress({ copy }: { copy: StatusCopy }) {
    return (
        <ol
            aria-label="Acompanhamento do pedido"
            className="grid grid-cols-3 gap-2"
        >
            {copy.steps.map((step, index) => (
                <li
                    key={step}
                    aria-current={
                        index === copy.activeIndex ? 'step' : undefined
                    }
                    className="flex min-w-0 flex-col gap-1.5 text-sm font-semibold"
                >
                    <span
                        aria-hidden="true"
                        className={`lm-progress-fill block h-2.5 rounded-[5px] ${
                            segmentClass[copy.segments[index]]
                        }`}
                    />
                    <span className="text-ameixa">{step}</span>
                </li>
            ))}
        </ol>
    );
}

export default function Show({
    book_url,
    cancel_url,
    ebook,
    payment,
    price_note,
    prices_validated,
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
    const fileInputRef = useRef<HTMLInputElement | null>(null);

    const phone = payment.phone?.trim() || null;
    const iban = payment.iban?.trim() || null;
    const bankName = payment.bank_name?.trim() || null;
    const accountName = payment.account_name?.trim() || null;
    const instructions = payment.instructions?.trim() || null;
    const whatsappUrl = payment.whatsapp_url?.trim() || null;
    const supportHours = payment.support_hours?.trim() || null;

    const copy: StatusCopy = statusCopy[purchase.status] ?? {
        title: purchase.status_label,
        message: '',
        steps: ['Submissão', 'Em análise', 'Decisão'],
        segments: ['off', 'off', 'off'],
        activeIndex: 2,
    };

    const proofLimit =
        proof_max_kb % 1024 === 0
            ? `${proof_max_kb / 1024} MB`
            : `${proof_max_kb} KB`;
    const hasPaymentDetails = phone !== null || iban !== null;
    const priceLabel = prices_validated
        ? formatPrice(purchase.final_price_kz)
        : price_note.trim() || 'Preço a confirmar';
    const deadline = formatDate(purchase.expires_at);
    const isRejected = purchase.status === 'rejeitada';

    const submit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        post(store_proof_url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset('proof');

                if (fileInputRef.current !== null) {
                    fileInputRef.current.value = '';
                }
            },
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
        <AuthenticatedLayout>
            <Head title={`Compra — ${ebook.title}`} />

            <div className="flex flex-col gap-[22px]">
                <header className="flex flex-col gap-1.5">
                    <h1 className="lm-title-page">{copy.title}</h1>
                    {copy.message !== '' && (
                        <p className="text-ameixa m-0 text-base leading-6">
                            {copy.message}
                        </p>
                    )}
                </header>

                <StatusProgress copy={copy} />

                {isRejected && purchase.rejection_reason !== null && (
                    <div className="bg-ameixa rounded-2xl px-4 py-4 text-white">
                        <strong className="font-bold">
                            Motivo indicado pela equipa
                        </strong>
                        <p className="mt-1 text-base leading-relaxed break-words whitespace-pre-line">
                            {purchase.rejection_reason}
                        </p>
                    </div>
                )}

                <div className="grid grid-cols-1 items-start gap-5 lg:grid-cols-2">
                    <section
                        aria-label="Resumo da compra"
                        className="bg-rubor rounded-[24px] p-[22px]"
                    >
                        <div className="flex flex-col gap-3.5">
                            <span className="bg-pessego text-ameixa self-start rounded-full px-3 py-1 text-[13px] font-bold">
                                Acesso vitalício
                            </span>

                            <div className="flex min-w-0 gap-3.5">
                                <BookCover
                                    title={ebook.title}
                                    coverUrl={ebook.cover_url}
                                    className="h-[134px] w-24 shrink-0 self-start"
                                />
                                <div className="text-secundario flex min-w-0 flex-col gap-0.5 text-sm">
                                    <strong className="text-ameixa text-base leading-6 font-bold break-words">
                                        {ebook.title}
                                    </strong>
                                    <span>
                                        {ebook.page_count}{' '}
                                        {ebook.page_count === 1
                                            ? 'página'
                                            : 'páginas'}
                                        , edição digital
                                    </span>
                                    <span className="break-all">
                                        Referência {purchase.reference_code}
                                    </span>
                                    {prices_validated &&
                                        purchase.discount_kz > 0 && (
                                            <span>
                                                Desconto
                                                {purchase.coupon !== null
                                                    ? ` (cupão ${purchase.coupon.percentage}%)`
                                                    : ''}
                                                : −
                                                {formatPrice(
                                                    purchase.discount_kz,
                                                )}
                                            </span>
                                        )}
                                </div>
                            </div>

                            <dl className="font-display flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1 border-t-2 border-white pt-3 text-[22px] leading-7 font-bold tracking-[-0.01em]">
                                <dt>Total a pagar</dt>
                                <dd className="text-right break-words">
                                    {priceLabel}
                                </dd>
                            </dl>
                        </div>
                    </section>

                    <div className="flex min-w-0 flex-col gap-3.5">
                        {purchase.can_submit_proof && (
                            <>
                                <section
                                    aria-labelledby="purchase-pay-heading"
                                    className="flex flex-col gap-3.5"
                                >
                                    <h2
                                        id="purchase-pay-heading"
                                        className="font-display m-0 text-2xl leading-tight font-bold tracking-[-0.01em]"
                                    >
                                        1. Paga
                                    </h2>
                                    <div className="border-rubor flex flex-col gap-3 rounded-2xl border-2 p-4">
                                        {hasPaymentDetails ? (
                                            <>
                                                {instructions !== null && (
                                                    <p className="text-secundario text-sm leading-relaxed whitespace-pre-line">
                                                        {instructions}
                                                    </p>
                                                )}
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
                                                        detail={[
                                                            bankName,
                                                            accountName,
                                                        ]
                                                            .filter(Boolean)
                                                            .join(' • ')}
                                                        value={iban}
                                                    />
                                                )}
                                            </>
                                        ) : (
                                            <p className="text-ameixa m-0 text-base leading-6">
                                                Os dados de pagamento são
                                                confirmados pelo concierge antes
                                                da transferência.
                                            </p>
                                        )}
                                        <ConciergeSupport
                                            whatsappUrl={whatsappUrl}
                                            supportHours={supportHours}
                                        />
                                    </div>
                                </section>

                                <section
                                    id="comprovativo"
                                    aria-labelledby="purchase-proof-heading"
                                    className="flex flex-col gap-3.5"
                                >
                                    <h2
                                        id="purchase-proof-heading"
                                        className="font-display m-0 text-2xl leading-tight font-bold tracking-[-0.01em]"
                                    >
                                        2. Envia o comprovativo
                                    </h2>

                                    {proof !== null && (
                                        <ProofRow proof={proof} />
                                    )}

                                    <form
                                        onSubmit={submit}
                                        className="flex flex-col"
                                    >
                                        <label
                                            htmlFor="proof"
                                            className="border-framboesa hover:bg-rubor focus-within:outline-ameixa flex min-h-[147px] w-full cursor-pointer flex-col items-center justify-center gap-1 rounded-2xl border-2 border-dashed px-4 py-[22px] text-center transition focus-within:outline-3 focus-within:outline-offset-2"
                                        >
                                            <strong className="text-ameixa inline-flex max-w-full items-center gap-2 text-base font-bold">
                                                <UploadIcon />
                                                <span className="break-all">
                                                    {data.proof !== null
                                                        ? data.proof.name
                                                        : 'Escolher ficheiro'}
                                                </span>
                                            </strong>
                                            <span
                                                id="proof-help"
                                                className="text-secundario text-sm"
                                            >
                                                JPG, PNG ou PDF até {proofLimit}
                                            </span>
                                            <input
                                                ref={fileInputRef}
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
                                                        event.target
                                                            .files?.[0] ?? null,
                                                    )
                                                }
                                            />
                                        </label>

                                        {errors.proof !== undefined && (
                                            <p
                                                role="alert"
                                                id="proof-error"
                                                className="text-framboesa mt-2 text-sm font-medium"
                                            >
                                                {errors.proof}
                                            </p>
                                        )}

                                        <button
                                            type="submit"
                                            disabled={
                                                processing ||
                                                data.proof === null
                                            }
                                            className={`lm-btn mt-3.5 w-full ${
                                                processing ||
                                                data.proof === null
                                                    ? 'border-rubor bg-rubor text-secundario disabled:opacity-100'
                                                    : 'lm-btn-primary'
                                            }`}
                                        >
                                            <UploadIcon />
                                            {processing
                                                ? 'A submeter…'
                                                : 'Enviar comprovativo'}
                                        </button>

                                        {purchase.status ===
                                            'aguarda_comprovativo' &&
                                            deadline !== null && (
                                                <p className="text-secundario mt-3.5 mb-0 text-sm">
                                                    Prazo: {deadline}, hora de
                                                    Luanda.
                                                </p>
                                            )}
                                    </form>
                                </section>

                                {cancel_url !== null && (
                                    <button
                                        type="button"
                                        onClick={cancelPurchase}
                                        className="lm-press text-ameixa inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-full bg-transparent text-[15px] font-bold underline-offset-4 hover:underline"
                                    >
                                        <CloseIcon />
                                        Cancelar compra
                                    </button>
                                )}

                                {isRejected && (
                                    <Link
                                        href={book_url}
                                        className="lm-link self-center text-sm"
                                    >
                                        Voltar ao livro
                                    </Link>
                                )}
                            </>
                        )}

                        {!purchase.can_submit_proof && (
                            <>
                                {purchase.is_approved &&
                                    reader_url !== null && (
                                        <Link
                                            href={reader_url}
                                            className="lm-btn lm-btn-primary w-full"
                                        >
                                            <BookOpenIcon />
                                            Ler Ebook
                                        </Link>
                                    )}

                                <section className="border-rubor flex flex-col gap-3 rounded-2xl border-2 p-4">
                                    <h2 className="font-display m-0 text-xl leading-tight font-bold">
                                        Comprovativo de pagamento
                                    </h2>
                                    <p className="text-secundario m-0 text-sm leading-relaxed">
                                        {purchase.is_approved
                                            ? 'O comprovativo já foi aprovado.'
                                            : purchase.status === 'em_validacao'
                                              ? 'O comprovativo está em análise. Não é necessário enviar outro.'
                                              : 'Esta compra não está a aceitar novos comprovativos.'}
                                    </p>

                                    {proof !== null && (
                                        <ProofRow proof={proof} />
                                    )}

                                    <ConciergeSupport
                                        whatsappUrl={whatsappUrl}
                                        supportHours={supportHours}
                                    />
                                </section>

                                {(purchase.status === 'cancelada' ||
                                    (!purchase.is_approved &&
                                        purchase.status !==
                                            'em_validacao')) && (
                                    <Link
                                        href={book_url}
                                        className="lm-btn lm-btn-secondary w-full"
                                    >
                                        Voltar ao livro
                                    </Link>
                                )}

                                {cancel_url !== null && (
                                    <button
                                        type="button"
                                        onClick={cancelPurchase}
                                        className="lm-press text-ameixa inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-full bg-transparent text-[15px] font-bold underline-offset-4 hover:underline"
                                    >
                                        <CloseIcon />
                                        Cancelar compra
                                    </button>
                                )}
                            </>
                        )}
                    </div>
                </div>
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
                    className="bg-ameixa/50 fixed inset-0"
                    aria-hidden="true"
                />
                <div className="fixed inset-0 flex items-end justify-center overflow-y-auto sm:items-center sm:p-4">
                    <DialogPanel className="lm-dialog-enter relative w-full rounded-t-[28px] bg-white p-5 text-[var(--color-ameixa)] shadow-[0_24px_50px_rgba(46,15,51,0.18)] sm:max-w-md sm:rounded-[28px] sm:p-6">
                        <DialogTitle
                            id="cancel-purchase-title"
                            className="font-display text-xl font-bold"
                        >
                            Cancelar esta compra?
                        </DialogTitle>
                        <Description
                            id="cancel-purchase-description"
                            className="text-secundario mt-3 text-sm leading-relaxed"
                        >
                            Se já pagaste, fala com o concierge antes de
                            cancelar.
                        </Description>
                        {purchase.coupon !== null && (
                            <p className="bg-rubor text-ameixa mt-3 rounded-2xl p-3 text-sm leading-relaxed">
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
        </AuthenticatedLayout>
    );
}
