type BookCoverSize = 'sm' | 'md' | 'lg';

interface BookCoverProps {
    title: string;
    coverUrl: string | null;
    colorIndex?: number;
    size?: BookCoverSize;
    className?: string;
    decorative?: boolean;
    priority?: boolean;
    lazy?: boolean;
}

const TONES = [
    { background: 'bg-framboesa', foreground: 'text-white' },
    { background: 'bg-pessego', foreground: 'text-ameixa' },
    { background: 'bg-ameixa', foreground: 'text-white' },
    { background: 'bg-rosa', foreground: 'text-ameixa' },
];

const SIZES: Record<
    BookCoverSize,
    { box: string; spine: number; title: string }
> = {
    sm: {
        box: 'h-[180px] w-[128px]',
        spine: 6,
        title: 'text-[14px]',
    },
    md: {
        box: 'h-[212px] w-[150px]',
        spine: 7,
        title: 'text-[16px]',
    },
    lg: {
        box: 'h-[308px] w-[220px]',
        spine: 11,
        title: 'text-[24px]',
    },
};

/**
 * Capa editorial (imagem real ou placeholder da paleta oficial) com a
 * lombada do lado esquerdo, como nos ecrãs da ronda 1.
 */
export default function BookCover({
    title,
    coverUrl,
    colorIndex = 0,
    size = 'sm',
    className = '',
    decorative = false,
    priority = false,
    lazy = true,
}: BookCoverProps) {
    const tone = TONES[colorIndex % TONES.length] ?? TONES[0];
    const spec = SIZES[size];

    return (
        <div
            className={`lm-cover relative flex-none overflow-hidden ${spec.box} ${spec.title} ${tone.background} ${tone.foreground} ${className}`}
            style={{
                boxShadow: `inset ${spec.spine}px 0 0 rgba(46,15,51,.25)`,
            }}
        >
            {coverUrl !== null ? (
                <>
                    <img
                        src={coverUrl}
                        alt={decorative ? '' : `Capa de ${title}`}
                        loading={priority ? 'eager' : lazy ? 'lazy' : 'eager'}
                        fetchPriority={priority ? 'high' : 'auto'}
                        decoding="async"
                        className="absolute inset-0 h-full w-full object-cover"
                    />
                    <span
                        aria-hidden="true"
                        className="pointer-events-none absolute inset-y-0 left-0"
                        style={{
                            width: spec.spine,
                            background: 'rgba(46,15,51,.25)',
                        }}
                    />
                </>
            ) : (
                <span className="line-clamp-4">{title}</span>
            )}
        </div>
    );
}
