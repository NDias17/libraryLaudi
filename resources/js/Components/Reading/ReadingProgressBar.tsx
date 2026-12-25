interface ReadingProgressBarProps {
    value: number;
    max?: number;
    label: string;
    onDark?: boolean;
    className?: string;
}

/** Progresso em riscas, como o corte das páginas de um livro. */
export default function ReadingProgressBar({
    value,
    max = 100,
    label,
    onDark = false,
    className = '',
}: ReadingProgressBarProps) {
    const current = Math.min(Math.max(value, 0), max);
    const percentage = max > 0 ? (current / max) * 100 : 0;

    return (
        <div
            role="progressbar"
            aria-label={label}
            aria-valuemin={0}
            aria-valuemax={max}
            aria-valuenow={current}
            className={`lm-progress ${onDark ? 'lm-progress-on-dark' : ''} ${className}`}
        >
            <span style={{ width: `${percentage}%` }} />
        </div>
    );
}
