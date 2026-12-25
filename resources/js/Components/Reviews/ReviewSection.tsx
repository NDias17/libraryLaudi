import type { ReviewState } from '@/types/reviews';
import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import Stars from './Stars';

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
            className="border-rubor mt-12 border-t-2 pt-10"
            aria-labelledby="reviews-title"
        >
            <h2
                id="reviews-title"
                className="font-display text-ameixa text-2xl font-bold tracking-[-0.01em] sm:text-3xl"
            >
                Avaliações das leitoras
            </h2>

            {reviews.summary.count > 0 && (
                <p className="text-secundario mt-2 text-[15px]">
                    {reviews.summary.average} · {reviews.summary.count}{' '}
                    {reviews.summary.count === 1 ? 'avaliação' : 'avaliações'}
                </p>
            )}

            {reviews.items.length === 0 ? (
                <p className="text-secundario mt-4 text-[15px]">
                    Ainda não há avaliações para este Ebook.
                </p>
            ) : (
                <ul className="mt-6 space-y-4">
                    {reviews.items.map((review) => (
                        <li
                            key={review.id}
                            className="border-rubor rounded-[20px] border-2 bg-white p-4 sm:p-5"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <Stars
                                    rating={review.rating}
                                    className="text-[15px]"
                                />
                                <span className="text-secundario text-xs">
                                    {review.public_name} · {review.created_at}
                                </span>
                            </div>
                            {review.verified && (
                                <p className="bg-pessego text-ameixa mt-2 inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold">
                                    Compra verificada
                                </p>
                            )}
                            {review.comment !== null && (
                                <p className="text-ameixa mt-3 text-[15px] leading-6 whitespace-pre-line">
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
                    className="lm-btn lm-btn-secondary lm-btn-sm mt-4"
                >
                    Carregar mais avaliações
                </Link>
            )}

            {own?.hidden === true && (
                <div
                    role="status"
                    className="bg-rubor text-ameixa mt-6 rounded-[20px] p-4 text-sm"
                >
                    <p className="font-bold">Oculta pelo painel</p>
                    <p className="text-secundario mt-1">
                        {own.hidden_reason ?? 'Motivo não disponível.'}
                    </p>
                </div>
            )}

            {reviews.public_name === null ? (
                <p className="mt-6 text-[15px]">
                    <a
                        href={reviews.login_url}
                        className="text-framboesa font-semibold underline underline-offset-4"
                    >
                        Inicia sessão
                    </a>{' '}
                    para avaliares este Ebook.
                </p>
            ) : !reviews.can_review && own === null ? (
                <p className="text-secundario mt-6 text-[15px]">
                    Lê uma amostra ou compra este Ebook para poderes avaliar.
                </p>
            ) : (
                <div className="mt-6">
                    {!showForm && (
                        <button
                            type="button"
                            onClick={() => setShowForm(true)}
                            className="lm-btn lm-btn-primary"
                        >
                            {own === null
                                ? 'Avaliar este Ebook'
                                : 'Editar avaliação'}
                        </button>
                    )}

                    {showForm && (
                        <form
                            onSubmit={submit}
                            className="border-rubor bg-rubor/45 rounded-[20px] border-2 p-4 sm:p-5"
                        >
                            <h3 className="font-display text-ameixa text-lg font-bold">
                                Avaliar este Ebook
                            </h3>
                            <p className="text-secundario mt-1 text-xs">
                                Aparecerá como {reviews.public_name}.
                                {reviews.verified ? ' Compra verificada.' : ''}
                            </p>

                            <fieldset className="mt-4">
                                <legend className="text-ameixa text-sm font-semibold">
                                    Estrelas
                                </legend>
                                <div className="mt-2 flex gap-2">
                                    {[1, 2, 3, 4, 5].map((value) => (
                                        <label
                                            key={value}
                                            className="border-ameixa has-[:checked]:border-framboesa has-[:checked]:bg-framboesa focus-within:outline-ameixa flex min-h-11 min-w-11 cursor-pointer items-center justify-center rounded-full border-2 text-sm font-bold focus-within:outline-3 focus-within:outline-offset-2 has-[:checked]:text-white"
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
                                    className="lm-error mt-2 text-xs"
                                >
                                    {form.errors.rating}
                                </p>
                            )}

                            <label className="mt-4 block">
                                <span className="text-ameixa text-sm font-semibold">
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
                                    className="lm-textarea mt-2"
                                />
                                <span className="text-secundario mt-1 block text-right text-[11px]">
                                    {form.data.comment.length}/1000
                                </span>
                            </label>
                            {form.errors.comment !== undefined && (
                                <p
                                    role="alert"
                                    className="lm-error mt-2 text-xs"
                                >
                                    {form.errors.comment}
                                </p>
                            )}
                            {form.errors.review !== undefined && (
                                <p
                                    role="alert"
                                    className="lm-error mt-2 text-xs"
                                >
                                    {form.errors.review}
                                </p>
                            )}

                            <div className="mt-4 flex flex-wrap gap-3">
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className="lm-btn lm-btn-primary"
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
                                        className="lm-btn lm-btn-secondary"
                                    >
                                        Remover avaliação
                                    </button>
                                )}
                                <button
                                    type="button"
                                    onClick={() => setShowForm(false)}
                                    className="lm-btn lm-btn-ghost"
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
