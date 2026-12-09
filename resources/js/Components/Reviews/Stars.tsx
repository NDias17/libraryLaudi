export default function Stars({
    rating,
    label,
    className = '',
}: {
    rating: number;
    label?: string;
    className?: string;
}) {
    const rounded = Math.max(0, Math.min(5, Math.round(rating)));

    return (
        <span
            role="img"
            aria-label={label ?? `${rounded} de 5 estrelas`}
            className={`text-[#513B2D] ${className}`}
        >
            <span aria-hidden="true">{'★'.repeat(rounded)}</span>
            <span className="text-[#513B2D]/25" aria-hidden="true">
                {'★'.repeat(5 - rounded)}
            </span>
        </span>
    );
}
