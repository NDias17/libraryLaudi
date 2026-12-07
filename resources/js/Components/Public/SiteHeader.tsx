import type { PublicNavigation, PublicSite } from '@/types/public';
import { Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';

interface SiteHeaderProps {
    site: PublicSite;
    navigation: PublicNavigation;
    isAuthenticated: boolean;
}

function navLinkClass(): string {
    return 'font-landing-ui text-[13px] font-medium text-[#2A1C13]/70 transition hover:text-[#513B2D] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#513B2D]';
}

export default function SiteHeader({
    site,
    navigation,
    isAuthenticated,
}: SiteHeaderProps) {
    const [open, setOpen] = useState(false);

    useEffect(() => {
        if (!open) {
            return;
        }

        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        };

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, [open]);

    return (
        <header className="sticky top-0 z-50 border-b border-[#513B2D]/10 bg-[#F9F5E9]/95 backdrop-blur">
            <div className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:h-20 lg:px-8">
                <Link
                    href={navigation.home}
                    className="font-landing-display text-xl font-semibold tracking-wide text-[#513B2D] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#513B2D]"
                >
                    {site.logo_url !== null ? (
                        <img
                            src={site.logo_url}
                            alt={site.logo_alt}
                            className="h-8 w-auto"
                        />
                    ) : (
                        site.name
                    )}
                </Link>

                <nav
                    aria-label="Navegação principal"
                    className="hidden items-center gap-8 md:flex"
                >
                    <a href={navigation.library} className={navLinkClass()}>
                        Biblioteca
                    </a>
                    <a
                        href={`${navigation.home}#como-funciona`}
                        className={navLinkClass()}
                    >
                        Como funciona
                    </a>
                    <a
                        href={`${navigation.home}#contacto`}
                        className={navLinkClass()}
                    >
                        Contacto
                    </a>
                </nav>

                <div className="hidden items-center gap-3 md:flex">
                    {isAuthenticated ? (
                        <Link
                            href={navigation.account}
                            className="font-landing-ui rounded-lg bg-[#513B2D] px-4 py-2.5 text-[13px] font-semibold text-[#F9F5E9] transition hover:bg-[#2A1C13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                        >
                            {navigation.account_label}
                        </Link>
                    ) : (
                        <>
                            <Link
                                href={navigation.login}
                                className={navLinkClass()}
                            >
                                Entrar
                            </Link>
                            <Link
                                href={navigation.register}
                                className="font-landing-ui rounded-lg bg-[#513B2D] px-4 py-2.5 text-[13px] font-semibold text-[#F9F5E9] transition hover:bg-[#2A1C13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                            >
                                Criar conta
                            </Link>
                        </>
                    )}
                </div>

                <button
                    type="button"
                    aria-label={open ? 'Fechar menu' : 'Abrir menu'}
                    aria-expanded={open}
                    aria-controls="menu-publico"
                    onClick={() => setOpen((value) => !value)}
                    className="-mr-2 inline-flex h-11 w-11 items-center justify-center rounded-lg text-[#513B2D] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D] md:hidden"
                >
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="1.6"
                        strokeLinecap="round"
                        className="h-6 w-6"
                        aria-hidden="true"
                    >
                        {open ? (
                            <path d="M6 6l12 12M18 6 6 18" />
                        ) : (
                            <path d="M4 7h16M4 12h16M4 17h16" />
                        )}
                    </svg>
                </button>
            </div>

            {open && (
                <div
                    id="menu-publico"
                    className="border-t border-[#513B2D]/10 bg-[#EFDFC6] px-4 py-5 md:hidden"
                >
                    <nav
                        aria-label="Navegação móvel"
                        onClick={() => setOpen(false)}
                        className="flex flex-col gap-1"
                    >
                        <a
                            href={navigation.library}
                            className="font-landing-ui rounded-lg px-3 py-3 text-sm font-medium text-[#2A1C13] hover:bg-[#F9F5E9]"
                        >
                            Biblioteca
                        </a>
                        <a
                            href={`${navigation.home}#como-funciona`}
                            className="font-landing-ui rounded-lg px-3 py-3 text-sm font-medium text-[#2A1C13] hover:bg-[#F9F5E9]"
                        >
                            Como funciona
                        </a>
                        <a
                            href={`${navigation.home}#contacto`}
                            className="font-landing-ui rounded-lg px-3 py-3 text-sm font-medium text-[#2A1C13] hover:bg-[#F9F5E9]"
                        >
                            Contacto
                        </a>
                        <div className="mt-3 flex flex-col gap-2 border-t border-[#513B2D]/10 pt-3">
                            {isAuthenticated ? (
                                <Link
                                    href={navigation.account}
                                    className="font-landing-ui rounded-lg bg-[#513B2D] px-4 py-3 text-center text-sm font-semibold text-[#F9F5E9]"
                                >
                                    {navigation.account_label}
                                </Link>
                            ) : (
                                <>
                                    <Link
                                        href={navigation.login}
                                        className="font-landing-ui rounded-lg border border-[#513B2D]/30 px-4 py-3 text-center text-sm font-semibold text-[#513B2D]"
                                    >
                                        Entrar
                                    </Link>
                                    <Link
                                        href={navigation.register}
                                        className="font-landing-ui rounded-lg bg-[#513B2D] px-4 py-3 text-center text-sm font-semibold text-[#F9F5E9]"
                                    >
                                        Criar conta
                                    </Link>
                                </>
                            )}
                        </div>
                    </nav>
                </div>
            )}
        </header>
    );
}
