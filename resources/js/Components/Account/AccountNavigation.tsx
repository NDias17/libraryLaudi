import LogoutButton from '@/Components/Account/LogoutButton';
import MedalIcon from '@/Components/Reading/MedalIcon';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink';
import BrandMark from '@/Components/ui/BrandMark';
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
            className="h-[22px] w-[22px]"
            aria-hidden="true"
        >
            {children}
        </svg>
    );
}

function navigationItems(user: User): NavigationItem[] {
    const home: NavigationItem = {
        label: 'Início',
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
            {
                label: 'Perfil',
                href: '/painel/profile',
                active: false,
                native: true,
                icon: (
                    <Icon>
                        <circle cx="12" cy="8" r="4" />
                        <path d="M4 21a8 8 0 0 1 16 0" />
                    </Icon>
                ),
            },
        ];
    }

    return [
        home,
        {
            label: 'Biblioteca',
            href: route('library.index'),
            // As medalhas (`library.medals`) fazem parte da biblioteca.
            active: route().current('library.*'),
            icon: <MedalIcon icon="book" className="h-[22px] w-[22px]" />,
        },
        {
            label: 'Notas',
            href: route('notes.index'),
            active: route().current('notes.*'),
            icon: <MedalIcon icon="page" className="h-[22px] w-[22px]" />,
        },
        {
            label: 'Cupões',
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
    ];
}

/** Barra lateral do desktop: navegação, nome e saída no fundo. */
export function AccountSidebar({ user }: { user: User }) {
    return (
        <aside className="border-rubor fixed inset-y-0 left-0 hidden w-60 flex-col gap-7 overflow-y-auto border-r bg-white px-[18px] py-7 lg:flex">
            <Link
                href="/"
                className="inline-flex min-h-11 items-center self-start rounded-lg px-2"
            >
                <BrandMark />
            </Link>

            <nav
                aria-label="Área de conta"
                className="flex flex-1 flex-col gap-1"
            >
                <ul className="space-y-1">
                    {navigationItems(user).map(({ icon, label, ...item }) => (
                        <li key={label}>
                            <ResponsiveNavLink
                                {...item}
                                className="gap-3 px-3.5"
                            >
                                {icon}
                                {label}
                            </ResponsiveNavLink>
                        </li>
                    ))}
                </ul>
            </nav>

            <div className="flex flex-col gap-2 text-sm">
                <strong className="truncate px-3.5">{user.name}</strong>
                <span className="text-secundario truncate px-3.5">
                    {user.role === 'leitor'
                        ? 'Leitora'
                        : user.role === 'admin'
                          ? 'Administradora'
                          : 'Developer'}
                </span>
                <LogoutButton className="mt-2 w-full" />
            </div>
        </aside>
    );
}

/** Barra inferior do telemóvel, com os mesmos itens da barra lateral. */
export function AccountBottomNav({ user }: { user: User }) {
    return (
        <nav
            aria-label="Área de conta"
            className="border-rubor fixed inset-x-0 bottom-0 z-30 border-t bg-white pb-[env(safe-area-inset-bottom)] lg:hidden"
        >
            <ul className="mx-auto flex max-w-lg px-1 py-1.5">
                {navigationItems(user).map((item) => {
                    const props = {
                        href: item.href,
                        'aria-current': item.active
                            ? ('page' as const)
                            : undefined,
                        className: `rounded-control flex min-h-14 flex-col items-center justify-center gap-1 text-xs font-semibold ${
                            item.active
                                ? 'bg-rubor text-ameixa'
                                : 'text-secundario hover:text-ameixa'
                        }`,
                    };
                    const content = (
                        <>
                            {item.icon}
                            {item.label}
                        </>
                    );

                    return (
                        <li key={item.label} className="min-w-0 flex-1">
                            {item.native ? (
                                <a {...props}>{content}</a>
                            ) : (
                                <Link {...props}>{content}</Link>
                            )}
                        </li>
                    );
                })}
            </ul>
        </nav>
    );
}
