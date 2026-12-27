interface ReadingProgressBarProps {
    value: number;
    max?: number;
    label: string;
    onDark?: boolean;
    variant?: 'default' | 'dark' | 'peach';
    className?: string;
}

/** Progresso em riscas, como o corte das páginas de um livro. */
export default function ReadingProgressBar({
    value,
    max = 100,
    label,
    onDark = false,
    variant,
    className = '',
}: ReadingProgressBarProps) {
    const current = Math.min(Math.max(value, 0), max);
    const percentage = max > 0 ? (current / max) * 100 : 0;
    const tone = variant ?? (onDark ? 'dark' : 'default');
    const isPeach = tone === 'peach';

    return (
        <div
            role="progressbar"
            aria-label={label}
            aria-valuemin={0}
            aria-valuemax={max}
            aria-valuenow={current}
            className={`lm-progress ${tone === 'dark' ? 'lm-progress-on-dark' : ''} ${className}`}
            style={
                isPeach
                    ? {
                          background:
                              'repeating-linear-gradient(90deg, rgba(255, 255, 255, 0.65) 0 4px, transparent 4px 7px)',
                      }
                    : undefined
            }
        >
            <span
                style={{
                    width: `${percentage}%`,
                    ...(isPeach
                        ? {
                              background:
                                  'repeating-linear-gradient(90deg, var(--color-ameixa) 0 4px, transparent 4px 7px)',
                          }
                        : {}),
                }}
            />
        </div>
    );
}
