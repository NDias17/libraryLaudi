import Dropdown from '@/Components/Dropdown';
import FlashToast from '@/Components/FlashToast';
import NavLink from '@/Components/NavLink';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink';
import { Link, usePage } from '@inertiajs/react';
import { PropsWithChildren, ReactNode, useState } from 'react';

export default function Authenticated({
    header,
    children,
}: PropsWithChildren<{ header?: ReactNode }>) {
    const page = usePage();
    const user = page.props.auth.user;
    const canAccessPanel = user.role === 'admin' || user.role === 'developer';
    const isReader = user.role === 'leitor';

    const [showingNavigationDropdown, setShowingNavigationDropdown] =
        useState(false);

    return (
        <div className="min-h-screen bg-gray-100">
            <a
                href="#conteudo"
                className="sr-only rounded-md bg-[#2E0F33] px-4 py-3 text-sm font-semibold text-white focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50"
            >
                Saltar para o conteúdo
            </a>

            <FlashToast />

            <nav
                aria-label="Navegação principal"
                className="border-b border-gray-100 bg-white"
            >
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex h-16 justify-between">
                        <div className="flex">
                            <div className="flex shrink-0 items-center">
                                <Link
                                    href="/"
                                    className="text-lg font-semibold tracking-wide text-gray-800"
                                >
                                    Laudi Maison
                                </Link>
                            </div>

                            <div className="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                                <NavLink
                                    href={route('dashboard')}
                                    active={route().current('dashboard')}
                                >
                                    A minha conta
                                </NavLink>

                                {isReader && (
                                    <>
                                        <NavLink
                                            href={route('library.index')}
                                            active={route().current(
                                                'library.index',
                                            )}
                                        >
                                            A minha biblioteca
                                        </NavLink>
                                        <NavLink
                                            href={route('library.medals')}
                                            active={route().current(
                                                'library.medals',
                                            )}
                                        >
                                            Medalhas
                                        </NavLink>
                                        <NavLink
                                            href={route('notes.index')}
                                            active={route().current('notes.*')}
                                        >
                                            As minhas notas
                                        </NavLink>
                                        <NavLink
                                            href={route('coupons.index')}
                                            active={route().current(
                                                'coupons.*',
                                            )}
                                        >
                                            Os meus cupões
                                        </NavLink>
                                    </>
                                )}

                                {canAccessPanel && (
                                    <NavLink
                                        href="/painel"
                                        active={route().current('filament.*')}
                                        native
                                    >
                                        Painel
                                    </NavLink>
                                )}
                            </div>
                        </div>

                        <div className="hidden sm:ms-6 sm:flex sm:items-center">
                            <div className="relative ms-3">
                                <Dropdown>
                                    <Dropdown.Trigger>
                                        <span className="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                className="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm leading-4 font-medium text-gray-500 transition duration-150 ease-in-out hover:text-gray-700 focus:outline-none"
                                            >
                                                {user.name}

                                                <svg
                                                    className="ms-2 -me-0.5 h-4 w-4"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fillRule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clipRule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </Dropdown.Trigger>

                                    <Dropdown.Content>
                                        <Dropdown.Link
                                            href={route('profile.edit')}
                                        >
                                            Perfil
                                        </Dropdown.Link>
                                        <Dropdown.Link
                                            href={route('logout')}
                                            method="post"
                                            as="button"
                                        >
                                            Terminar sessão
                                        </Dropdown.Link>
                                    </Dropdown.Content>
                                </Dropdown>
                            </div>
                        </div>

                        <div className="-me-2 flex items-center sm:hidden">
                            <button
                                type="button"
                                onClick={() =>
                                    setShowingNavigationDropdown(
                                        (previousState) => !previousState,
                                    )
                                }
                                aria-label="Abrir menu de navegação"
                                aria-expanded={showingNavigationDropdown}
                                aria-controls="menu-mobile"
                                className="inline-flex items-center justify-center rounded-md p-2 text-gray-400 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-500 focus:bg-gray-100 focus:text-gray-500 focus:outline-none"
                            >
                                <svg
                                    className="h-6 w-6"
                                    stroke="currentColor"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        className={
                                            !showingNavigationDropdown
                                                ? 'inline-flex'
                                                : 'hidden'
                                        }
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        className={
                                            showingNavigationDropdown
                                                ? 'inline-flex'
                                                : 'hidden'
                                        }
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    id="menu-mobile"
                    className={
                        (showingNavigationDropdown ? 'block' : 'hidden') +
                        ' sm:hidden'
                    }
                >
                    <div className="space-y-1 pt-2 pb-3">
                        <ResponsiveNavLink
                            href={route('dashboard')}
                            active={route().current('dashboard')}
                        >
                            A minha conta
                        </ResponsiveNavLink>

                        {isReader && (
                            <>
                                <ResponsiveNavLink
                                    href={route('library.index')}
                                    active={route().current('library.index')}
                                >
                                    A minha biblioteca
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('library.medals')}
                                    active={route().current('library.medals')}
                                >
                                    Medalhas
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('notes.index')}
                                    active={route().current('notes.*')}
                                >
                                    As minhas notas
                                </ResponsiveNavLink>
                                <ResponsiveNavLink
                                    href={route('coupons.index')}
                                    active={route().current('coupons.*')}
                                >
                                    Os meus cupões
                                </ResponsiveNavLink>
                            </>
                        )}

                        {canAccessPanel && (
                            <ResponsiveNavLink
                                href="/painel"
                                active={route().current('filament.*')}
                                native
                            >
                                Painel
                            </ResponsiveNavLink>
                        )}
                    </div>

                    <div className="border-t border-gray-200 pt-4 pb-1">
                        <div className="px-4">
                            <div className="text-base font-medium text-gray-800">
                                {user.name}
                            </div>
                            <div className="text-sm font-medium text-gray-500">
                                {user.email}
                            </div>
                        </div>

                        <div className="mt-3 space-y-1">
                            <ResponsiveNavLink href={route('profile.edit')}>
                                Perfil
                            </ResponsiveNavLink>
                            <ResponsiveNavLink
                                method="post"
                                href={route('logout')}
                                as="button"
                            >
                                Terminar sessão
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            {header && (
                <header className="bg-white shadow">
                    <div className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        {header}
                    </div>
                </header>
            )}

            <main id="conteudo" key={page.component} className="lm-enter">
                {children}
            </main>
        </div>
    );
}
