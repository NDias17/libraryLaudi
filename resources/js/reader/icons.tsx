import type { SVGProps } from 'react';

type IconProps = SVGProps<SVGSVGElement>;

const base = {
    fill: 'none',
    stroke: 'currentColor',
    strokeLinecap: 'round' as const,
    strokeLinejoin: 'round' as const,
    strokeWidth: 1.9,
    viewBox: '0 0 24 24',
    'aria-hidden': true,
};

export function ArrowLeftIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M19 12H5" />
            <path d="m12 19-7-7 7-7" />
        </svg>
    );
}

export function ChevronLeftIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M15 5l-7 7 7 7" />
        </svg>
    );
}

export function ChevronRightIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M10 6l6 6-6 6" />
        </svg>
    );
}

export function BookOpenIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M12 7v14" />
            <path d="M3 18a2 2 0 0 1 2-2h5a2 2 0 0 1 2 2V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2Z" />
            <path d="M21 18a2 2 0 0 0-2-2h-5a2 2 0 0 0-2 2V6a2 2 0 0 1 2-2h5a2 2 0 0 1 2 2Z" />
        </svg>
    );
}

export function PagesIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M6 3h12v18H6zM9 8h6M9 12h6" />
        </svg>
    );
}

export function RowsIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M6 3h12v7H6zM6 14h12v7H6z" />
        </svg>
    );
}

export function SlidersIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M4 7h10M18 7h2M4 17h2M10 17h10M14 4v6M8 14v6" />
        </svg>
    );
}

export function CloseIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M6 6l12 12M18 6L6 18" />
        </svg>
    );
}

export function PlusIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M12 5v14M5 12h14" />
        </svg>
    );
}

export function MinusIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M5 12h14" />
        </svg>
    );
}

export function ResetIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
            <path d="M3 3v5h5" />
        </svg>
    );
}

export function RotateIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M4 9a8 8 0 1 1 2 8M4 4v5h5" />
        </svg>
    );
}

export function LockIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <rect width="18" height="11" x="3" y="11" rx="2" />
            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
        </svg>
    );
}

export function CheckIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M20 6 9 17l-5-5" />
        </svg>
    );
}

export function NoteIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M5 4h14v11l-5 5H5zM14 20v-5h5M8 9h8" />
        </svg>
    );
}

export function BookmarkIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M6 4h12v17l-6-4-6 4z" />
        </svg>
    );
}

export function MoreIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <circle cx="12" cy="5" r="1" fill="currentColor" stroke="none" />
            <circle cx="12" cy="12" r="1" fill="currentColor" stroke="none" />
            <circle cx="12" cy="19" r="1" fill="currentColor" stroke="none" />
        </svg>
    );
}

export function TrashIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M5 7h14M9 7V4h6v3M7 7l1 13h8l1-13" />
        </svg>
    );
}

export function EditIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M4 20h4L19 9l-4-4L4 16zM13 7l4 4" />
        </svg>
    );
}

export function ChevronDownIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="m6 9 6 6 6-6" />
        </svg>
    );
}

export function FlameIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M12 3c1 4 6 5 6 10a6 6 0 01-12 0c0-2 1-3 2-4 0 2 1 3 2 3 0-3 0-6 2-9z" />
        </svg>
    );
}

export function WifiOffIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M2 9a15 15 0 0120 0M5 13a10 10 0 0114 0M9 17a5 5 0 016 0M12 20h.01M4 3l16 18" />
        </svg>
    );
}

export function EyeIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 9a3 3 0 100 6 3 3 0 000-6z" />
        </svg>
    );
}

export function BagIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M5 8h14l-1 13H6zM9 8V6a3 3 0 016 0v2" />
        </svg>
    );
}

export function ShelfIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M5 4h4v16H5zM11 4h4v16h-4zM17 5l3 .6-2.5 14.6-3-.5" />
        </svg>
    );
}

export function ExpandIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" />
        </svg>
    );
}

export function TrophyIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M8 4h8v5a4 4 0 01-8 0zM8 6H4c0 3 2 5 4 5M16 6h4c0 3-2 5-4 5M12 13v4M8 21h8M9 21l1-4h4l1 4" />
        </svg>
    );
}

export function ArrowUpIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M12 19V5M6 11l6-6 6 6" />
        </svg>
    );
}

export function BookmarkMedalIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M6 4h12v17l-6-4-6 4z" />
        </svg>
    );
}
