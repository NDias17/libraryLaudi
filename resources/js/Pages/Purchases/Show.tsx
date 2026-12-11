import { PageProps } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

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
    cancel_url: string | null;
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
            <div className="flex h-full w-full flex-col items-center justify-center gap-2 bg-gradient-to-br from-[#F8E3A8] via-[#FFF1EA] to-[#FEE3D4] p-2 text-center text-[#8A6A3A]">
                <BookIcon className="h-8 w-8 text-[#B08D45]" />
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
            className="shrink-0 rounded-md border border-[#E8D8CE] bg-white px-3 py-2 text-xs font-medium text-[#392519] transition hover:border-[#B08D45]"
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
        <div className="rounded-xl border border-[#E8D8CE] bg-[#FFF8F5] p-4">
            <div className="flex items-start justify-between gap-3">
                <div className="flex items-center gap-2">
                    <span className="flex h-8 w-8 items-center justify-center rounded-full bg-[#FEE3D4] text-xs font-semibold text-[#8A6A3A]">
                        {number}
                    </span>
                    <h3 className="font-medium text-[#392519]">{title}</h3>
                </div>
                <span className="rounded-full bg-[#FEE3D4] px-2 py-1 text-[10px] font-semibold tracking-wide whitespace-nowrap text-[#8A6A3A] uppercase">
                    {number === '1' ? 'Opção 1' : 'Opção 2'}
                </span>
            </div>

            <div className="mt-4 flex items-end justify-between gap-3">
                <div className="min-w-0">
                    {detail !== null &&
                        detail !== undefined &&
                        detail !== '' && (
                            <p className="text-xs text-[#685D49]">{detail}</p>
                        )}
                    <p className="mt-1 font-mono text-sm break-all text-[#392519]">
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
            'Falta submeter o comprovativo. Depois de o enviares, a validação demora até 24 horas.',
        tone: 'bg-[#FFF1EA] text-[#8A6A3A]',
    },
    em_validacao: {
        title: 'Comprovativo em análise',
        message:
            'A equipa está a confirmar o pagamento. A validação demora até 24 horas e o estado actualiza nesta página.',
        tone: 'bg-[#FFF1EA] text-[#8A6A3A]',
    },
    aprovada: {
        title: 'Compra aprovada',
        message: 'O pagamento foi confirmado. Já podes ler o Ebook completo.',
        tone: 'bg-[#E7EFE1] text-[#3E5A37]',
    },
    rejeitada: {
        title: 'Comprovativo rejeitado',
        message: 'Vê o motivo abaixo e submete um novo comprovativo.',
        tone: 'bg-[#FBE3DF] text-[#8A3A32]',
    },
    cancelada: {
        title: 'Compra cancelada',
        message:
            'Esta compra foi cancelada. Podes iniciar uma nova na página do livro.',
        tone: 'bg-stone-100 text-stone-600',
    },
};

function StatusFlow({ status }: { status: string }) {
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

                let className = 'border-[#E8D8CE] bg-[#FFF8F5] text-[#8B7A6D]';

                if (isApproved) {
                    className = 'border-[#C9D8C2] bg-[#E7EFE1] text-[#3E5A37]';
                } else if (isRejected) {
                    className = 'border-[#E7B8B1] bg-[#FBE3DF] text-[#8A3A32]';
                } else if (isActive || isDone) {
                    className = 'border-[#D6BB6E] bg-[#FFF1EA] text-[#8A6A3A]';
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
    ebook,
    flash,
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
        tone: 'bg-[#FFF1EA] text-[#8A6A3A]',
    };

    const proofLimitMb = Math.max(1, Math.round(proof_max_kb / 1024));
    const hasPaymentDetails = phone !== null || iban !== null;

    const submit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        post(store_proof_url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => reset('proof'),
        });
    };

    return (
        <>
            <Head title={`Compra — ${ebook.title}`} />

            <div className="min-h-screen bg-[#FFF8F5] text-[#392519]">
                <header className="border-b border-[#E8D8CE] bg-[#FFF8F5]/95 backdrop-blur">
                    <div className="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-4 sm:px-6">
                        <Link
                            href={route('home')}
                            className="font-serif text-lg font-semibold tracking-wide text-[#392519]"
                        >
                            Laudi Maison
                        </Link>

                        <Link
                            href={route('dashboard')}
                            className="rounded-md px-3 py-2 text-sm font-medium text-[#685D49] transition hover:text-[#392519]"
                        >
                            A minha conta
                        </Link>
                    </div>
                </header>

                <main className="mx-auto max-w-3xl px-4 py-8 sm:px-6 sm:py-12">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <Link
                            href={book_url}
                            className="inline-flex items-center gap-1 text-sm font-medium text-[#685D49] transition hover:text-[#392519]"
                        >
                            <span aria-hidden="true">←</span>
                            Voltar ao livro
                        </Link>

                        <Link
                            href={library_url}
                            className="text-sm font-medium text-[#685D49] underline-offset-4 transition hover:text-[#392519] hover:underline"
                        >
                            Biblioteca
                        </Link>
                    </div>

                    <p className="mt-8 text-xs font-semibold tracking-[0.2em] text-[#B08D45] uppercase">
                        Laudi Maison • Atelier Digital
                    </p>
                    <h1 className="mt-2 font-serif text-4xl leading-tight font-semibold tracking-tight sm:text-5xl">
                        Aquisição do Compêndio
                    </h1>
                    <p className="mt-3 max-w-2xl text-sm leading-relaxed text-[#685D49] sm:text-base">
                        Finalize o seu investimento com rigor editorial e
                        validação concierge dedicada.
                    </p>

                    {flash.success !== null && (
                        <div
                            role="status"
                            className="mt-6 rounded-xl border border-[#C9D8C2] bg-[#EEF5EA] px-4 py-3 text-sm text-[#3E5A37]"
                        >
                            {flash.success}
                        </div>
                    )}

                    {flash.error !== null && (
                        <div
                            role="alert"
                            className="mt-6 rounded-xl border border-[#E7B8B1] bg-[#FBE3DF] px-4 py-3 text-sm text-[#8A3A32]"
                        >
                            {flash.error}
                        </div>
                    )}

                    <section className="mt-8 rounded-2xl border border-[#E8D8CE] bg-[#FFF1EA] p-4 sm:p-6">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <span className="rounded-full bg-[#F8E3A8] px-3 py-1 text-[10px] font-semibold tracking-[0.14em] text-[#6F5520] uppercase">
                                Acesso vitalício
                            </span>
                            <span className="rounded-full border border-[#E8D8CE] bg-[#FFF8F5] px-3 py-1 font-mono text-[11px] text-[#685D49]">
                                {purchase.reference_code}
                            </span>
                        </div>

                        <div className="mt-5 flex gap-4">
                            <div className="h-28 w-20 shrink-0 overflow-hidden rounded-lg border border-[#E8D8CE] bg-white shadow-sm">
                                <Cover ebook={ebook} />
                            </div>
                            <div className="min-w-0">
                                <h2 className="font-serif text-xl leading-snug font-semibold">
                                    {ebook.title}
                                </h2>
                                <p className="mt-1 text-sm text-[#685D49]">
                                    Laudi Maison • {ebook.page_count} páginas
                                </p>
                                <p className="mt-1 text-xs text-[#8B7A6D]">
                                    Edição digital
                                </p>
                                {purchase.created_at !== null && (
                                    <p className="mt-3 text-xs text-[#8B7A6D]">
                                        Pedido de{' '}
                                        {formatDate(purchase.created_at)}
                                    </p>
                                )}
                                {purchase.status === 'aguarda_comprovativo' &&
                                    purchase.expires_at !== null && (
                                        <p className="mt-1 text-xs text-[#8B7A6D]">
                                            Submete o comprovativo até{' '}
                                            {formatDate(purchase.expires_at)}.
                                        </p>
                                    )}
                            </div>
                        </div>

                        <dl className="mt-5 space-y-2 border-t border-[#E8D8CE] pt-4 text-sm">
                            <div className="flex items-center justify-between gap-3">
                                <dt className="text-[#685D49]">
                                    Valor do catálogo
                                </dt>
                                <dd>
                                    {formatPrice(purchase.original_price_kz)}
                                </dd>
                            </div>

                            {purchase.discount_kz > 0 && (
                                <div className="flex items-center justify-between gap-3">
                                    <dt className="text-[#685D49]">
                                        Desconto
                                        {purchase.coupon !== null
                                            ? ` (cupão ${purchase.coupon.percentage}%)`
                                            : ''}
                                    </dt>
                                    <dd className="text-[#8A6A3A]">
                                        −{formatPrice(purchase.discount_kz)}
                                    </dd>
                                </div>
                            )}

                            <div className="flex items-end justify-between gap-3 border-t border-[#E8D8CE] pt-3">
                                <dt className="font-medium">
                                    Total a liquidar
                                </dt>
                                <dd className="font-serif text-2xl font-semibold">
                                    {formatPrice(purchase.final_price_kz)}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section className="mt-6 rounded-2xl border border-[#E8D8CE] bg-white p-4 sm:p-6">
                        <div className="flex flex-wrap items-start justify-between gap-2">
                            <h2 className="font-serif text-2xl font-semibold">
                                Instruções de Pagamento
                            </h2>
                            <span className="rounded-full border border-[#E8D8CE] px-2 py-1 text-[10px] font-medium text-[#8B7A6D]">
                                Fuso Luanda (WAT)
                            </span>
                        </div>

                        <p className="mt-3 text-sm leading-relaxed whitespace-pre-line text-[#685D49]">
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
                                <div className="rounded-xl border border-dashed border-[#E8D8CE] bg-[#FFF8F5] p-4 text-sm text-[#685D49]">
                                    Os dados de pagamento são confirmados pelo
                                    concierge antes da transferência.
                                </div>
                            )}
                        </div>

                        {whatsappUrl !== null && (
                            <a
                                href={whatsappUrl}
                                target="_blank"
                                rel="noreferrer"
                                className="mt-4 inline-flex rounded-md border border-[#3E5A37] px-4 py-2 text-sm font-medium text-[#3E5A37] transition hover:bg-[#EEF5EA]"
                            >
                                Falar com o concierge
                            </a>
                        )}

                        {supportHours !== null && (
                            <p className="mt-3 text-xs text-[#8B7A6D]">
                                Atendimento: {supportHours}
                            </p>
                        )}
                    </section>

                    <section className="mt-6 rounded-2xl border border-[#E8D8CE] bg-white p-4 sm:p-6">
                        <h2 className="font-serif text-2xl font-semibold">
                            Submissão do Comprovativo
                        </h2>
                        <p className="mt-2 text-sm leading-relaxed text-[#685D49]">
                            Carregue o talão Multicaixa ou o PDF da
                            transferência bancária. A validação demora até 24
                            horas após a submissão.
                        </p>

                        {proof !== null && (
                            <div className="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#E8D8CE] bg-[#FFF8F5] px-4 py-3 text-sm">
                                <span className="text-[#685D49]">
                                    Comprovativo enviado
                                    {proof.created_at !== null
                                        ? ` em ${formatDate(proof.created_at)}`
                                        : ''}
                                </span>
                                <a
                                    href={proof.url}
                                    className="font-medium text-[#8A6A3A] underline underline-offset-4"
                                >
                                    Ver comprovativo
                                </a>
                            </div>
                        )}

                        {purchase.can_submit_proof ? (
                            <form onSubmit={submit} className="mt-4">
                                <label
                                    htmlFor="proof"
                                    className="flex cursor-pointer flex-col items-center justify-center rounded-2xl border border-dashed border-[#D9B8A8] bg-[#FFF1EA] px-4 py-8 text-center transition hover:border-[#B08D45]"
                                >
                                    <span
                                        className="flex h-10 w-10 items-center justify-center rounded-full bg-[#FEE3D4] text-[#8A6A3A]"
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
                                    <span className="mt-3 font-medium text-[#392519]">
                                        {data.proof !== null
                                            ? data.proof.name
                                            : 'Carregar comprovativo'}
                                    </span>
                                    <span className="mt-1 text-xs text-[#685D49]">
                                        Formatos JPG, PNG ou PDF • Até{' '}
                                        {proofLimitMb} MB
                                    </span>
                                </label>
                                <input
                                    id="proof"
                                    type="file"
                                    name="proof"
                                    accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                    className="sr-only"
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
                                        className="mt-2 text-sm text-[#8A3A32]"
                                    >
                                        {errors.proof}
                                    </p>
                                )}

                                <button
                                    type="submit"
                                    disabled={processing || data.proof === null}
                                    className="mt-4 w-full rounded-md bg-[#392519] px-4 py-3 text-sm font-semibold text-[#FFF8F5] transition hover:bg-[#523E33] disabled:cursor-not-allowed disabled:bg-[#392519] disabled:opacity-50"
                                >
                                    {processing
                                        ? 'A submeter…'
                                        : 'Submeter comprovativo para validação'}
                                </button>
                            </form>
                        ) : (
                            <div className="mt-4 rounded-xl border border-[#E8D8CE] bg-[#FFF8F5] p-4 text-sm text-[#685D49]">
                                {purchase.is_approved
                                    ? 'O comprovativo já foi aprovado.'
                                    : purchase.status === 'em_validacao'
                                      ? 'O comprovativo está em análise. Não é necessário enviar outro.'
                                      : 'Esta compra não está a aceitar novos comprovativos.'}
                            </div>
                        )}
                    </section>

                    <section className="mt-6 rounded-2xl border border-[#E8D8CE] bg-white p-4 sm:p-6">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <h2 className="font-serif text-2xl font-semibold">
                                Acompanhamento do Pedido
                            </h2>
                            <span
                                className={`rounded-full px-3 py-1 text-xs font-medium ${copy.tone}`}
                            >
                                {purchase.status_label}
                            </span>
                        </div>

                        <StatusFlow status={purchase.status} />

                        <div className="mt-4 rounded-xl bg-[#FFF8F5] p-4">
                            <p className="font-medium">{copy.title}</p>
                            <p className="mt-1 text-sm leading-relaxed text-[#685D49]">
                                {copy.message}
                            </p>

                            {purchase.rejection_reason !== null && (
                                <p className="mt-3 rounded-lg bg-[#FBE3DF] px-3 py-2 text-sm text-[#8A3A32]">
                                    Motivo: {purchase.rejection_reason}
                                </p>
                            )}

                            {purchase.is_approved && reader_url !== null && (
                                <Link
                                    href={reader_url}
                                    className="mt-4 inline-flex rounded-md bg-[#392519] px-4 py-2 text-sm font-semibold text-[#FFF8F5] transition hover:bg-[#523E33]"
                                >
                                    Ler Ebook
                                </Link>
                            )}

                            {purchase.status === 'rejeitada' &&
                                purchase.cancel_url !== null && (
                                    <Link
                                        href={purchase.cancel_url}
                                        method="post"
                                        as="button"
                                        className="mt-4 inline-flex rounded-md border border-[#8A3A32] px-4 py-2 text-sm font-semibold text-[#8A3A32] transition hover:bg-[#FBE3DF]"
                                    >
                                        {purchase.coupon !== null
                                            ? 'Cancelar compra e comprar sem cupão'
                                            : 'Cancelar compra'}
                                    </Link>
                                )}

                            {(purchase.status === 'cancelada' ||
                                purchase.status === 'rejeitada') && (
                                <Link
                                    href={book_url}
                                    className="mt-4 inline-flex text-sm font-medium text-[#8A6A3A] underline underline-offset-4"
                                >
                                    Voltar ao livro
                                </Link>
                            )}
                        </div>
                    </section>

                    <p className="mt-8 text-center font-serif text-sm text-[#8B7A6D]">
                        Laudi Maison • Edições Raras &amp; Compêndios Estéticos
                    </p>
                </main>
            </div>
        </>
    );
}
