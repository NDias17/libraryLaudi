interface MedalIconProps {
    icon: string;
    className?: string;
}

export default function MedalIcon({
    icon,
    className = 'h-4 w-4',
}: MedalIconProps) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.6"
            strokeLinecap="round"
            strokeLinejoin="round"
            className={className}
            aria-hidden="true"
        >
            {icon === 'flame' && (
                <path d="M12.2 3.2c.4 3.3-2.4 4.3-2.4 6.6 0 1.1.7 1.8 1.5 1.8 1.2 0 1.7-1.2 1.4-2.6 2.1 1.3 3.5 3.5 3.5 5.8A5.2 5.2 0 0 1 11 20a5.7 5.7 0 0 1-5.7-5.7c0-4 3.3-6.2 6.9-11.1Z" />
            )}
            {icon === 'page' && (
                <>
                    <path d="M6 3h9l3 3v15H6z" />
                    <path d="M15 3v3h3M9 11h6M9 15h6" />
                </>
            )}
            {icon === 'book' && (
                <>
                    <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5z" />
                    <path d="M4 5.5v16" />
                </>
            )}
            {icon === 'award' && (
                <>
                    <circle cx="12" cy="9" r="5.5" />
                    <path d="M8.5 13.5 7 21l5-2.5L17 21l-1.5-7.5" />
                </>
            )}
            {(icon === 'seal' ||
                !['flame', 'page', 'book', 'award'].includes(icon)) && (
                <>
                    <circle cx="12" cy="9" r="5.2" />
                    <path d="M8.6 13.4 7 21l5-2.5L17 21l-1.6-7.6" />
                </>
            )}
        </svg>
    );
}
