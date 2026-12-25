export default function Stars({
    rating,
    label,
    className = '',
}: {
    rating: number;
    label?: string;
    className?: string;
}) {
    const clamped = Math.max(
        0,
        Math.min(5, Number.isFinite(rating) ? rating : 0),
    );
    const percent = (clamped / 5) * 100;

    return (
        <span
            role="img"
            aria-label={label ?? `${clamped} de 5 estrelas`}
            data-rating={clamped}
            data-fill={Math.round(percent)}
            className={`relative inline-block leading-none whitespace-nowrap ${className}`}
        >
            <span aria-hidden="true" className="text-linha">
                {'★'.repeat(5)}
            </span>
            <span
                aria-hidden="true"
                className="text-framboesa absolute inset-y-0 left-0 overflow-hidden"
                style={{ width: `${percent}%` }}
            >
                {'★'.repeat(5)}
            </span>
        </span>
    );
}
