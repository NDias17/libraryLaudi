import { Link } from '@inertiajs/react';

export default function LogoutButton({
    className = '',
}: {
    className?: string;
}) {
    return (
        <Link
            href={route('logout')}
            method="post"
            as="button"
            className={`lm-press border-framboesa bg-rubor text-ameixa focus-visible:outline-ameixa inline-flex min-h-[52px] w-full items-center gap-2.5 rounded-[18px_4px_18px_18px] border-[1.5px] py-0 pr-3.5 pl-2 text-sm font-bold focus-visible:outline-3 focus-visible:outline-offset-2 ${className}`}
        >
            <span
                aria-hidden="true"
                className="bg-framboesa flex h-9 w-9 flex-none items-center justify-center rounded-full text-white"
            >
                <svg
                    width="18"
                    height="18"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="1.9"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                >
                    <path d="M10 4H5v16h5M14 8l4 4-4 4M18 12H9" />
                </svg>
            </span>
            Terminar sessão
        </Link>
    );
}
