import type { ReviewSummary } from '@/types/reviews';
import Stars from './Stars';

export default function RatingSummary({
    summary,
    className = '',
}: {
    summary: ReviewSummary;
    className?: string;
}) {
    if (summary.count === 0 || summary.average === null) {
        return (
            <p className={`text-secundario text-sm ${className}`}>
                Ainda sem avaliações
            </p>
        );
    }

    const numeric = Number(summary.average.replace(',', '.'));

    return (
        <p
            className={`text-secundario flex flex-wrap items-center gap-1.5 text-sm ${className}`}
        >
            <Stars
                rating={numeric}
                label={`${summary.average} de 5 estrelas`}
                className="text-[13px]"
            />
            <span>
                {summary.average} · {summary.count}{' '}
                {summary.count === 1 ? 'avaliação' : 'avaliações'}
            </span>
        </p>
    );
}
