interface BrandMarkProps {
    className?: string;
    compact?: boolean;
    tone?: 'dark' | 'light';
    name?: string;
}

/**
 * Símbolo e wordmark da Laudi Maison (ronda 1 do redesign).
 * O SVG usa as cores da marca independentemente do fundo.
 */
export default function BrandMark({
    className = '',
    compact = false,
    tone = 'dark',
    name = 'Laudi Maison',
}: BrandMarkProps) {
    return (
        <span
            className={`font-display inline-flex items-center gap-2.5 text-[21px] leading-none font-bold tracking-[-0.01em] ${
                tone === 'light' ? 'text-white' : 'text-ameixa'
            } ${className}`}
        >
            <svg
                width="34"
                height="34"
                viewBox="0 0 40 40"
                aria-hidden="true"
                className="h-[1.62em] w-[1.62em] flex-none"
            >
                <path
                    d="M8 0h20l12 12v20a8 8 0 01-8 8H8a8 8 0 01-8-8V8a8 8 0 018-8z"
                    fill="#C2185B"
                />
                <path d="M28 0l12 12H32a4 4 0 01-4-4z" fill="#FF9A62" />
                <path
                    d="M9 12v17h8M20 29V14l5.5 8 5.5-8v15"
                    fill="none"
                    stroke="#FFFFFF"
                    strokeWidth="3.2"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                />
            </svg>
            {!compact && <span>{name}</span>}
        </span>
    );
}
