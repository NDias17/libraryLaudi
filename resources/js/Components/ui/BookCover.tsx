type BookCoverTone = 'default' | 'accent' | 'dark' | 'soft';

interface BookCoverProps {
    title: string;
    coverUrl: string | null;
    tone?: BookCoverTone;
    className?: string;
}

const toneClass: Record<BookCoverTone, string> = {
    default: '',
    accent: 'lm-cover-accent',
    dark: 'lm-cover-dark',
    soft: 'lm-cover-soft',
};

/** Capa com lombada; sem imagem, mostra o título sobre framboesa. */
export default function BookCover({
    title,
    coverUrl,
    tone = 'default',
    className = '',
}: BookCoverProps) {
    if (coverUrl === null) {
        return (
            <span
                aria-hidden="true"
                className={`lm-cover aspect-[3/4] overflow-hidden ${toneClass[tone]} ${className}`}
            >
                <span className="line-clamp-4 min-w-0 break-words">
                    {title}
                </span>
            </span>
        );
    }

    return (
        <img
            src={coverUrl}
            alt={`Capa de ${title}`}
            loading="lazy"
            decoding="async"
            className={`lm-cover aspect-[3/4] object-cover p-0 ${className}`}
        />
    );
}
