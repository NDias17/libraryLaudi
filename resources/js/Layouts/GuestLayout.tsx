import FlashToast from '@/Components/FlashToast';
import { Link } from '@inertiajs/react';
import { PropsWithChildren } from 'react';

export default function Guest({ children }: PropsWithChildren) {
    return (
        <div className="flex min-h-screen flex-col items-center bg-gray-100 pt-6 sm:justify-center sm:pt-0">
            <a
                href="#conteudo"
                className="sr-only rounded-md bg-[#2E0F33] px-4 py-3 text-sm font-semibold text-white focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50"
            >
                Saltar para o conteúdo
            </a>

            <FlashToast />

            <div>
                <Link
                    href="/"
                    className="lm-press text-2xl font-semibold tracking-wide text-gray-800"
                >
                    Laudi Maison
                </Link>
            </div>

            <main
                id="conteudo"
                className="lm-enter mt-6 w-full overflow-hidden bg-white px-6 py-4 shadow-md sm:max-w-md sm:rounded-lg"
            >
                {children}
            </main>
        </div>
    );
}
