import type { ReviewState } from '@/types/reviews';
import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

function Stars({ rating }: { rating: number }) {
    return (
        <span aria-label={`${rating} de 5 estrelas`} className="text-[#513B2D]">
            <span aria-hidden="true">{'★'.repeat(rating)}</span>
            <span className="text-[#513B2D]/25" aria-hidden="true">
                {'★'.repeat(5 - rating)}
            </span>
        </span>
    );
}

export default function ReviewSection({ reviews }: { reviews: ReviewState }) {
    const own = reviews.own;
    const form = useForm<{ rating: number; comment: string; review: string }>({
        rating: own?.rating ?? 5,
        comment: own?.comment ?? '',
        review: '',
    });
    const [showForm, setShowForm] = useState(false);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        if (own !== null) {
            form.patch(own.update_url, {
                preserveScroll: true,
                onSuccess: () => setShowForm(false),
            });

            return;
        }

        form.post(reviews.store_url, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('comment');
                setShowForm(false);
            },
        });
    };

    const remove = () => {
        if (own === null || !window.confirm('Remover a tua avaliação?')) {
            return;
        }

        router.delete(own.delete_url, { preserveScroll: true });
    };

    return (
        <section
            className="mt-12 border-t border-[#513B2D]/15 pt-10"
            aria-labelledby="reviews-title"
        >
            <h2
                id="reviews-title"
                className="font-landing-display text-2xl font-semibold text-[#513B2D]"
            >
                Avaliações das leitoras
            </h2>

            {reviews.summary.count > 0 && (
                <p className="font-landing-ui mt-2 text-sm text-[#2A1C13]/70">
                    {reviews.summary.average} · {reviews.summary.count}{' '}
                    {reviews.summary.count === 1 ? 'avaliação' : 'avaliações'}
                </p>
            )}

            {reviews.items.length === 0 ? (
                <p className="font-landing-ui mt-4 text-sm text-[#2A1C13]/70">
                    Ainda não há avaliações para este Ebook.
                </p>
            ) : (
                <ul className="mt-6 space-y-4">
                    {reviews.items.map((review) => (
                        <li
                            key={review.id}
                            className="font-landing-ui rounded-xl border border-[#513B2D]/15 bg-[#F9F5E9] p-4"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <Stars rating={review.rating} />
                                <span className="text-xs text-[#2A1C13]/60">
                                    {review.public_name} · {review.created_at}
                                </span>
                            </div>
                            {review.verified && (
                                <p className="mt-2 text-[11px] font-semibold text-[#513B2D]">
                                    Compra verificada
                                </p>
                            )}
                            {review.comment !== null && (
                                <p className="mt-3 text-sm leading-6 whitespace-pre-line text-[#2A1C13]/80">
                                    {review.comment}
                                </p>
                            )}
                        </li>
                    ))}
                </ul>
            )}

            {reviews.next_url !== null && (
                <Link
                    href={reviews.next_url}
                    preserveScroll
                    className="font-landing-ui mt-4 inline-flex min-h-11 items-center rounded-full border border-[#513B2D]/30 px-5 text-sm font-semibold text-[#513B2D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                >
                    Carregar mais avaliações
                </Link>
            )}

            {own?.hidden === true && (
                <div
                    role="status"
                    className="font-landing-ui mt-6 rounded-xl border border-[#513B2D]/20 bg-[#EFDFC6] p-4 text-sm"
                >
                    <p className="font-semibold">Oculta pelo painel</p>
                    <p className="mt-1 text-[#2A1C13]/70">
                        {own.hidden_reason ?? 'Motivo não disponível.'}
                    </p>
                </div>
            )}

            {reviews.public_name === null ? (
                <p className="font-landing-ui mt-6 text-sm">
                    <a
                        href={reviews.login_url}
                        className="font-semibold text-[#513B2D] underline underline-offset-2"
                    >
                        Inicia sessão
                    </a>{' '}
                    para avaliares este Ebook.
                </p>
            ) : !reviews.can_review && own === null ? (
                <p className="font-landing-ui mt-6 text-sm text-[#2A1C13]/70">
                    Lê uma amostra ou compra este Ebook para poderes avaliar.
                </p>
            ) : (
                <div className="mt-6">
                    {!showForm && (
                        <button
                            type="button"
                            onClick={() => setShowForm(true)}
                            className="font-landing-ui inline-flex min-h-11 items-center rounded-full bg-[#513B2D] px-5 text-sm font-semibold text-[#F9F5E9] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                        >
                            {own === null
                                ? 'Avaliar este Ebook'
                                : 'Editar avaliação'}
                        </button>
                    )}

                    {showForm && (
                        <form
                            onSubmit={submit}
                            className="font-landing-ui rounded-xl border border-[#513B2D]/15 bg-[#F9F5E9] p-4"
                        >
                            <h3 className="font-landing-display text-lg font-semibold text-[#513B2D]">
                                Avaliar este Ebook
                            </h3>
                            <p className="mt-1 text-xs text-[#2A1C13]/60">
                                Aparecerá como {reviews.public_name}.
                                {reviews.verified ? ' Compra verificada.' : ''}
                            </p>

                            <fieldset className="mt-4">
                                <legend className="text-xs font-semibold">
                                    Estrelas
                                </legend>
                                <div className="mt-2 flex gap-2">
                                    {[1, 2, 3, 4, 5].map((value) => (
                                        <label
                                            key={value}
                                            className="flex min-h-11 min-w-11 cursor-pointer items-center justify-center rounded-full border border-[#513B2D]/30 focus-within:ring-2 focus-within:ring-[#513B2D] focus-within:ring-offset-2 focus-within:ring-offset-[#F9F5E9] has-checked:bg-[#513B2D] has-checked:text-[#F9F5E9]"
                                        >
                                            <input
                                                type="radio"
                                                name="rating"
                                                value={value}
                                                checked={
                                                    form.data.rating === value
                                                }
                                                onChange={(event) =>
                                                    form.setData(
                                                        'rating',
                                                        Number(
                                                            event.target.value,
                                                        ),
                                                    )
                                                }
                                                className="sr-only"
                                                aria-label={`${value} estrelas`}
                                            />
                                            <span aria-hidden="true">
                                                {value}
                                            </span>
                                        </label>
                                    ))}
                                </div>
                            </fieldset>
                            {form.errors.rating !== undefined && (
                                <p
                                    role="alert"
                                    className="mt-2 text-xs text-[#7f1d1d]"
                                >
                                    {form.errors.rating}
                                </p>
                            )}

                            <label className="mt-4 block">
                                <span className="text-xs font-semibold">
                                    O que achaste deste Ebook?
                                </span>
                                <textarea
                                    value={form.data.comment}
                                    maxLength={1000}
                                    rows={4}
                                    onChange={(event) =>
                                        form.setData(
                                            'comment',
                                            event.target.value,
                                        )
                                    }
                                    className="mt-2 w-full rounded-lg border border-[#513B2D]/25 bg-white p-3 text-sm"
                                />
                                <span className="mt-1 block text-right text-[11px] text-[#2A1C13]/60">
                                    {form.data.comment.length}/1000
                                </span>
                            </label>
                            {form.errors.comment !== undefined && (
                                <p
                                    role="alert"
                                    className="mt-2 text-xs text-[#7f1d1d]"
                                >
                                    {form.errors.comment}
                                </p>
                            )}
                            {form.errors.review !== undefined && (
                                <p
                                    role="alert"
                                    className="mt-2 text-xs text-[#7f1d1d]"
                                >
                                    {form.errors.review}
                                </p>
                            )}

                            <div className="mt-4 flex flex-wrap gap-3">
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className="inline-flex min-h-11 items-center rounded-full bg-[#513B2D] px-5 text-sm font-semibold text-[#F9F5E9] disabled:opacity-50"
                                >
                                    {form.processing
                                        ? 'A guardar…'
                                        : own === null
                                          ? 'Publicar avaliação'
                                          : 'Guardar alterações'}
                                </button>
                                {own !== null && (
                                    <button
                                        type="button"
                                        onClick={remove}
                                        className="inline-flex min-h-11 items-center rounded-full border border-[#513B2D]/30 px-5 text-sm font-semibold"
                                    >
                                        Remover avaliação
                                    </button>
                                )}
                                <button
                                    type="button"
                                    onClick={() => setShowForm(false)}
                                    className="inline-flex min-h-11 items-center px-4 text-sm"
                                >
                                    Cancelar
                                </button>
                            </div>
                        </form>
                    )}
                </div>
            )}
        </section>
    );
}
