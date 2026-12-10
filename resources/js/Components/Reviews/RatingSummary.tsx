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
            <p className={`text-xs text-[#2A1C13]/55 ${className}`}>
                Ainda sem avaliações
            </p>
        );
    }

    const numeric = Number(summary.average.replace(',', '.'));

    return (
        <p
            className={`flex flex-wrap items-center gap-1.5 text-xs text-[#2A1C13]/60 ${className}`}
        >
            <Stars
                rating={numeric}
                label={`${summary.average} de 5 estrelas`}
                className="text-[11px]"
            />
            <span>
                {summary.average} · {summary.count}{' '}
                {summary.count === 1 ? 'avaliação' : 'avaliações'}
            </span>
        </p>
    );
}
