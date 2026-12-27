import BrandMark from '@/Components/ui/BrandMark';
import type { PublicNavigation, PublicSite } from '@/types/public';
import { Link } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

interface SiteHeaderProps {
    site: PublicSite;
    navigation: PublicNavigation;
    isAuthenticated: boolean;
    variant?: 'landing' | 'default';
    wide?: boolean;
}

function MenuIcon({ open }: { open: boolean }) {
    return (
        <svg
            width="22"
            height="22"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            className="flex-none"
        >
            {open ? (
                <path d="M6 6l12 12M18 6 6 18" />
            ) : (
                <path d="M4 7h16M4 12h16M4 17h16" />
            )}
        </svg>
    );
}

function LoginIcon() {
    return (
        <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.9"
            aria-hidden="true"
            className="flex-none"
        >
            <path d="M10 4h9v16h-9M3 12h12M11 8l4 4-4 4" />
        </svg>
    );
}

function UserIcon() {
    return (
        <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.9"
            aria-hidden="true"
            className="flex-none"
        >
            <path d="M12 4a4 4 0 100 8 4 4 0 000-8zM4 20c2-6 14-6 16 0" />
        </svg>
    );
}

const navLinkClass =
    'lm-press inline-flex min-h-11 items-center text-[15px] font-semibold text-ameixa hover:text-framboesa';

export default function SiteHeader({
    site,
    navigation,
    isAuthenticated,
    variant = 'default',
    wide = false,
}: SiteHeaderProps) {
    const [open, setOpen] = useState(false);
    const triggerRef = useRef<HTMLButtonElement>(null);
    const closeRef = useRef<HTMLButtonElement>(null);
    const menuRef = useRef<HTMLDivElement>(null);
    const pad = wide ? 'px-4 lg:px-16' : 'px-5 lg:px-10';
    const isLanding = variant === 'landing';

    useEffect(() => {
        if (!open) {
            return;
        }

        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        const focusTimer = window.setTimeout(() => {
            closeRef.current?.focus();
        }, 40);

        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setOpen(false);
                triggerRef.current?.focus();

                return;
            }

            if (event.key !== 'Tab' || menuRef.current === null) {
                return;
            }

            const focusable = Array.from(
                menuRef.current.querySelectorAll<HTMLElement>(
                    'a[href], button:not([disabled])',
                ),
            );

            if (focusable.length === 0) {
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        };

        window.addEventListener('keydown', onKeyDown);

        return () => {
            document.body.style.overflow = previousOverflow;
            window.clearTimeout(focusTimer);
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [open]);

    const close = () => setOpen(false);

    const closeAndRestoreFocus = () => {
        setOpen(false);
        window.requestAnimationFrame(() => triggerRef.current?.focus());
    };

    const brandMark =
        site.logo_url !== null ? (
            <img
                src={site.logo_url}
                alt={site.logo_alt}
                className="h-8 w-auto"
            />
        ) : (
            <BrandMark
                name={site.name}
                className={
                    isLanding ? 'text-[19px] sm:text-[21px]' : 'text-[19px]'
                }
            />
        );

    return (
        <>
            <header className="border-rubor sticky top-0 z-50 border-b bg-white/95 backdrop-blur">
                <div
                    className={`mx-auto flex max-w-[1440px] items-center justify-between gap-3 py-[14px] ${pad}`}
                >
                    <Link
                        href={navigation.home}
                        aria-label={`${site.name} — início`}
                        onClick={close}
                        className="lm-press focus-visible:outline-ameixa inline-flex min-h-11 items-center rounded-md focus-visible:outline-3 focus-visible:outline-offset-4"
                    >
                        {brandMark}
                    </Link>

                    <nav
                        aria-label="Navegação principal"
                        className="hidden items-center gap-7 md:flex"
                    >
                        <Link
                            href={navigation.library}
                            className={navLinkClass}
                        >
                            Biblioteca
                        </Link>
                        <a
                            href={`${navigation.home}#como`}
                            className={navLinkClass}
                        >
                            Como funciona
                        </a>
                        <a
                            href={`${navigation.home}#contacto`}
                            className={navLinkClass}
                        >
                            Contacto
                        </a>
                    </nav>

                    <div className="hidden items-center gap-4 md:flex">
                        {isAuthenticated ? (
                            navigation.account_native ? (
                                <a
                                    href={navigation.account}
                                    className="lm-btn lm-btn-primary lm-press min-h-[48px]"
                                >
                                    {navigation.account_label}
                                </a>
                            ) : (
                                <Link
                                    href={navigation.account}
                                    className="lm-btn lm-btn-primary lm-press min-h-[48px]"
                                >
                                    {navigation.account_label}
                                </Link>
                            )
                        ) : isLanding ? (
                            <>
                                <Link
                                    href={navigation.login}
                                    className="lm-press border-ameixa text-ameixa hover:bg-rubor inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full border-2 px-6 text-[15px] font-bold"
                                >
                                    <LoginIcon />
                                    Entrar
                                </Link>
                                <Link
                                    href={navigation.register}
                                    className="lm-press border-framboesa bg-framboesa inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full border-2 px-6 text-[15px] font-bold text-white hover:brightness-95"
                                >
                                    <UserIcon />
                                    Criar conta
                                </Link>
                            </>
                        ) : (
                            <>
                                <Link
                                    href={navigation.login}
                                    className="lm-press text-ameixa hover:text-framboesa inline-flex min-h-11 items-center px-1 text-[15px] font-bold"
                                >
                                    Entrar
                                </Link>
                                <Link
                                    href={navigation.register}
                                    className="lm-press border-framboesa bg-framboesa inline-flex min-h-[48px] items-center justify-center rounded-full border-2 px-[22px] text-[15px] font-bold text-white hover:brightness-95"
                                >
                                    Criar conta
                                </Link>
                            </>
                        )}
                    </div>

                    <div className="flex items-center gap-3 md:hidden">
                        {isLanding && !isAuthenticated && (
                            <Link
                                href={navigation.login}
                                className="lm-press text-ameixa inline-flex min-h-11 items-center px-1 text-[15px] font-bold"
                            >
                                Entrar
                            </Link>
                        )}
                        <button
                            ref={triggerRef}
                            type="button"
                            aria-label={open ? 'Fechar menu' : 'Abrir menu'}
                            aria-expanded={open}
                            aria-controls="menu-publico"
                            onClick={() => setOpen((value) => !value)}
                            className="lm-icon-btn lm-press"
                        >
                            <MenuIcon open={open} />
                        </button>
                    </div>
                </div>
            </header>

            <div
                ref={menuRef}
                id="menu-publico"
                role="dialog"
                aria-modal="true"
                aria-label="Menu principal"
                aria-hidden={!open}
                inert={!open}
                onClick={(event) => {
                    if (event.target === event.currentTarget) {
                        close();
                    }
                }}
                className={`lm-mobile-menu ${open ? 'is-open' : ''}`}
            >
                <div className="lm-mobile-menu-bar">
                    <Link
                        href={navigation.home}
                        aria-label={`${site.name} — início`}
                        onClick={close}
                        className="lm-press focus-visible:outline-ameixa inline-flex min-h-11 items-center rounded-md focus-visible:outline-3 focus-visible:outline-offset-4"
                    >
                        {brandMark}
                    </Link>
                    <button
                        ref={closeRef}
                        type="button"
                        aria-label="Fechar menu"
                        onClick={closeAndRestoreFocus}
                        className="lm-icon-btn lm-press lm-mobile-menu-close"
                    >
                        <MenuIcon open />
                    </button>
                </div>

                <nav
                    aria-label="Navegação móvel"
                    className="lm-mobile-menu-nav"
                >
                    <Link
                        href={navigation.library}
                        onClick={close}
                        className="lm-mobile-menu-link"
                    >
                        Biblioteca
                    </Link>
                    <a
                        href={`${navigation.home}#como`}
                        onClick={close}
                        className="lm-mobile-menu-link"
                    >
                        Como funciona
                    </a>
                    <a
                        href={`${navigation.home}#contacto`}
                        onClick={close}
                        className="lm-mobile-menu-link"
                    >
                        Contacto
                    </a>
                </nav>

                <div className="lm-mobile-menu-actions">
                    {isAuthenticated ? (
                        navigation.account_native ? (
                            <a
                                href={navigation.account}
                                onClick={close}
                                className="lm-btn lm-btn-primary min-h-[52px] w-full"
                            >
                                {navigation.account_label}
                            </a>
                        ) : (
                            <Link
                                href={navigation.account}
                                onClick={close}
                                className="lm-btn lm-btn-primary min-h-[52px] w-full"
                            >
                                {navigation.account_label}
                            </Link>
                        )
                    ) : (
                        <>
                            <Link
                                href={navigation.login}
                                onClick={close}
                                className="lm-btn lm-btn-secondary min-h-[52px] w-full"
                            >
                                <LoginIcon />
                                Entrar
                            </Link>
                            <Link
                                href={navigation.register}
                                onClick={close}
                                className="lm-btn lm-btn-primary min-h-[52px] w-full"
                            >
                                <UserIcon />
                                Criar conta
                            </Link>
                        </>
                    )}
                </div>
            </div>
        </>
    );
}
