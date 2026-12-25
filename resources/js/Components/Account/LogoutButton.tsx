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
            className={`lm-btn lm-btn-secondary lm-btn-sm ${className}`}
        >
            Terminar sessão
        </Link>
    );
}
