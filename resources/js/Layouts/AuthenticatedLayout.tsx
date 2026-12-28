import {
    AccountBottomNav,
    AccountSidebar,
} from '@/Components/Account/AccountNavigation';
import FlashToast from '@/Components/FlashToast';
import SkipLink from '@/Components/SkipLink';
import BrandMark from '@/Components/ui/BrandMark';
import { Link, usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';

export default function Authenticated({ children }: PropsWithChildren) {
    const user = usePage().props.auth.user;

    return (
        <div className="bg-suave text-ameixa min-h-dvh pb-(--lm-bottom-nav) [--lm-bottom-nav:calc(4.5rem+env(safe-area-inset-bottom))] lg:pl-60 lg:[--lm-bottom-nav:0px]">
            <SkipLink />
            <FlashToast />

            <AccountSidebar user={user} />

            <header className="border-linha border-b bg-white px-5 py-2.5 lg:hidden">
                <Link
                    href="/"
                    className="inline-flex min-h-11 items-center rounded-lg"
                >
                    <BrandMark />
                </Link>
            </header>

            <main
                id="conteudo"
                tabIndex={-1}
                className="lm-enter-stagger mx-auto max-w-5xl space-y-6 px-5 py-8 outline-none sm:px-8 lg:px-12 lg:py-10"
            >
                {children}
            </main>

            <AccountBottomNav user={user} />
        </div>
    );
}
