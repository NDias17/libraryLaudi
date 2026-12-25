import AccountNavigation from '@/Components/Account/AccountNavigation';
import BrandMark from '@/Components/ui/BrandMark';
import { CloseIcon } from '@/reader/icons';
import { Dialog, DialogBackdrop, DialogPanel } from '@headlessui/react';
import { Link, usePage } from '@inertiajs/react';
import { PropsWithChildren, useState } from 'react';

export default function Authenticated({ children }: PropsWithChildren) {
    const user = usePage().props.auth.user;
    const [menuOpen, setMenuOpen] = useState(false);
    const closeMenu = () => setMenuOpen(false);

    return (
        <div className="bg-suave text-ameixa min-h-dvh lg:pl-72">
            <a
                href="#conteudo"
                className="lm-btn lm-btn-danger sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:px-5 focus:py-3"
            >
                Saltar para o conteúdo
            </a>

            <aside className="border-linha fixed inset-y-0 left-0 hidden w-72 flex-col overflow-y-auto border-r bg-white p-5 lg:flex">
                <Link href="/" className="self-start rounded-lg px-2 py-2">
                    <BrandMark />
                </Link>
                <AccountNavigation user={user} />
            </aside>

            <header className="border-linha sticky top-0 z-30 flex items-center justify-between border-b bg-white px-5 py-2.5 lg:hidden">
                <Link
                    href="/"
                    className="inline-flex min-h-11 items-center rounded-lg"
                >
                    <BrandMark />
                </Link>
                <button
                    type="button"
                    onClick={() => setMenuOpen(true)}
                    aria-label="Abrir menu"
                    aria-haspopup="dialog"
                    aria-expanded={menuOpen}
                    className="lm-icon-btn"
                >
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="1.8"
                        strokeLinecap="round"
                        className="h-5 w-5"
                        aria-hidden="true"
                    >
                        <path d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>
            </header>

            <Dialog
                open={menuOpen}
                onClose={closeMenu}
                aria-label="Menu da conta"
                className="relative z-50 lg:hidden"
            >
                <DialogBackdrop className="bg-ameixa/45 fixed inset-0" />
                <DialogPanel className="lm-side-enter text-ameixa fixed inset-y-0 left-0 flex w-80 max-w-[86vw] flex-col overflow-y-auto bg-white p-5">
                    <div className="flex items-center justify-between">
                        <BrandMark />
                        <button
                            type="button"
                            onClick={closeMenu}
                            aria-label="Fechar menu"
                            className="lm-icon-btn"
                        >
                            <CloseIcon className="h-5 w-5" />
                        </button>
                    </div>
                    <AccountNavigation user={user} onNavigate={closeMenu} />
                </DialogPanel>
            </Dialog>

            <main
                id="conteudo"
                tabIndex={-1}
                className="lm-enter-stagger mx-auto max-w-5xl space-y-8 px-5 py-8 outline-none sm:px-8 lg:px-10 lg:py-12"
            >
                {children}
            </main>
        </div>
    );
}
