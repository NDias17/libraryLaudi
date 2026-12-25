import MedalIcon from '@/Components/Reading/MedalIcon';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink';
import type { User } from '@/types';
import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

interface NavigationItem {
    label: string;
    href: string;
    active: boolean;
    icon: ReactNode;
    /** Fora do Inertia (painel Filament): tem de ser uma âncora normal. */
    native?: boolean;
}

function Icon({ children }: { children: ReactNode }) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            className="h-5 w-5"
            aria-hidden="true"
        >
            {children}
        </svg>
    );
}

function navigationItems(user: User): NavigationItem[] {
    const account: NavigationItem = {
        label: 'A minha conta',
        href: route('dashboard'),
        active: route().current('dashboard'),
        icon: (
            <Icon>
                <path d="m3 11 9-8 9 8" />
                <path d="M5 10v10h14V10M10 20v-6h4v6" />
            </Icon>
        ),
    };
    const profile: NavigationItem = {
        label: 'Perfil',
        href: route('profile.edit'),
        active: route().current('profile.*'),
        icon: (
            <Icon>
                <circle cx="12" cy="8" r="4" />
                <path d="M4 21a8 8 0 0 1 16 0" />
            </Icon>
        ),
    };

    if (user.role !== 'leitor') {
        return [
            account,
            profile,
            {
                label: 'Painel',
                href: '/painel',
                active: false,
                native: true,
                icon: (
                    <Icon>
                        <rect x="3" y="3" width="18" height="18" rx="3" />
                        <path d="M9 3v18M9 9h12" />
                    </Icon>
                ),
            },
        ];
    }

    return [
        account,
        {
            label: 'A minha biblioteca',
            href: route('library.index'),
            active: route().current('library.index'),
            icon: <MedalIcon icon="book" className="h-5 w-5" />,
        },
        {
            label: 'As minhas notas',
            href: route('notes.index'),
            active: route().current('notes.*'),
            icon: <MedalIcon icon="page" className="h-5 w-5" />,
        },
        {
            label: 'As minhas medalhas',
            href: route('library.medals'),
            active: route().current('library.medals'),
            icon: <MedalIcon icon="award" className="h-5 w-5" />,
        },
        {
            label: 'Os meus cupões',
            href: route('coupons.index'),
            active: route().current('coupons.*'),
            icon: (
                <Icon>
                    <path d="M3 7h18v3.5a1.5 1.5 0 0 0 0 3V17H3v-3.5a1.5 1.5 0 0 0 0-3z" />
                    <path d="M14 7v10" strokeDasharray="2 2.5" />
                </Icon>
            ),
        },
        profile,
        {
            label: 'Catálogo',
            href: route('biblioteca.index'),
            active: false,
            icon: (
                <Icon>
                    <circle cx="11" cy="11" r="7" />
                    <path d="m20 20-4-4" />
                </Icon>
            ),
        },
    ];
}

/**
 * Navegação única da área de conta: a mesma lista serve a barra lateral
 * (desktop) e o menu lateral (telemóvel).
 */
export default function AccountNavigation({
    user,
    onNavigate,
}: {
    user: User;
    onNavigate?: () => void;
}) {
    return (
        <>
            <nav aria-label="Área de conta" className="mt-6 flex-1">
                <ul className="space-y-1">
                    {navigationItems(user).map(({ icon, label, ...item }) => (
                        <li key={label}>
                            <ResponsiveNavLink
                                {...item}
                                onClick={onNavigate}
                                className="gap-3"
                            >
                                {icon}
                                {label}
                            </ResponsiveNavLink>
                        </li>
                    ))}
                </ul>
            </nav>

            <div className="border-linha mt-6 border-t pt-4">
                <p className="truncate px-4 text-sm font-bold">{user.name}</p>
                <p className="lm-muted truncate px-4 text-sm">{user.email}</p>
                <Link
                    href={route('logout')}
                    method="post"
                    as="button"
                    className="lm-btn lm-btn-secondary lm-btn-sm mt-4 w-full"
                >
                    Terminar sessão
                </Link>
            </div>
        </>
    );
}
