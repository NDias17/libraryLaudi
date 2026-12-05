import { router } from '@inertiajs/react';
import { useState } from 'react';

interface FavoriteButtonProps {
    isFavorite: boolean;
    storeUrl: string;
    removeUrl: string;
    size?: 'sm' | 'md';
    onChange?: (isFavorite: boolean) => void;
}

function HeartIcon({ filled }: { filled: boolean }) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill={filled ? 'currentColor' : 'none'}
            stroke="currentColor"
            strokeWidth="1.7"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            className="h-5 w-5"
        >
            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78Z" />
        </svg>
    );
}

export default function FavoriteButton({
    isFavorite,
    storeUrl,
    removeUrl,
    size = 'md',
    onChange,
}: FavoriteButtonProps) {
    const [favorite, setFavorite] = useState(isFavorite);
    const [processing, setProcessing] = useState(false);

    const toggle = () => {
        if (processing) {
            return;
        }

        const next = !favorite;
        const previous = favorite;

        setFavorite(next);
        setProcessing(true);
        onChange?.(next);

        const rollback = () => {
            setFavorite(previous);
            onChange?.(previous);
        };

        const options = {
            preserveScroll: true,
            onError: rollback,
            onHttpException: rollback,
            onNetworkError: rollback,
            onFinish: () => setProcessing(false),
        };

        if (next) {
            router.post(storeUrl, {}, options);

            return;
        }

        router.delete(removeUrl, options);
    };

    const sizeClass = size === 'sm' ? 'h-9 w-9' : 'h-11 w-11';

    return (
        <button
            type="button"
            onClick={toggle}
            disabled={processing}
            aria-busy={processing}
            aria-pressed={favorite}
            aria-label={
                favorite ? 'Remover dos favoritos' : 'Adicionar aos favoritos'
            }
            title={
                favorite ? 'Remover dos favoritos' : 'Adicionar aos favoritos'
            }
            className={`inline-flex shrink-0 items-center justify-center rounded-full border transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D] disabled:cursor-wait disabled:opacity-60 motion-reduce:transition-none ${sizeClass} ${
                favorite
                    ? 'border-[#513B2D] bg-[#513B2D] text-[#F9F5E9] hover:bg-[#3E2D23]'
                    : 'border-[#D8C2A4] bg-[#F9F5E9] text-[#513B2D] hover:bg-[#F3E8D3]'
            }`}
        >
            <HeartIcon filled={favorite} />
        </button>
    );
}
