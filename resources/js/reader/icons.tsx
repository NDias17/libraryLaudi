import type { SVGProps } from 'react';

type IconProps = SVGProps<SVGSVGElement>;

const base = {
    fill: 'none',
    stroke: 'currentColor',
    strokeLinecap: 'round' as const,
    strokeLinejoin: 'round' as const,
    strokeWidth: 1.8,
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
            <path d="m15 18-6-6 6-6" />
        </svg>
    );
}

export function ChevronRightIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="m9 18 6-6-6-6" />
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

export function RowsIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <rect width="18" height="7" x="3" y="3" rx="1" />
            <rect width="18" height="7" x="3" y="14" rx="1" />
        </svg>
    );
}

export function SlidersIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M4 21v-7" />
            <path d="M4 10V3" />
            <path d="M12 21v-9" />
            <path d="M12 8V3" />
            <path d="M20 21v-5" />
            <path d="M20 12V3" />
            <path d="M1 14h6" />
            <path d="M9 8h6" />
            <path d="M17 16h6" />
        </svg>
    );
}

export function CloseIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M18 6 6 18" />
            <path d="m6 6 12 12" />
        </svg>
    );
}

export function PlusIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M12 5v14" />
            <path d="M5 12h14" />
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
            <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h9l5-5V5a2 2 0 0 0-2-2Z" />
            <path d="M14 21v-5h5" />
            <path d="M8 8h8" />
            <path d="M8 12h5" />
        </svg>
    );
}

export function BookmarkIcon(props: IconProps) {
    return (
        <svg {...base} {...props}>
            <path d="M6 4.5h12v15l-6-4-6 4z" />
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
            <path d="M3 6h18" />
            <path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2" />
            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6" />
            <path d="M10 11v6" />
            <path d="M14 11v6" />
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
