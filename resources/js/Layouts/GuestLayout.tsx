import FlashToast from '@/Components/FlashToast';
import SkipLink from '@/Components/SkipLink';
import BrandMark from '@/Components/ui/BrandMark';
import { Link } from '@inertiajs/react';
import type { PropsWithChildren, ReactNode } from 'react';

interface GuestLayoutProps {
    title: string;
    description?: string;
    /** Ligação alternativa por baixo do formulário (ex.: «Criar conta»). */
    footer?: ReactNode;
}

export default function Guest({
    title,
    description,
    footer,
    children,
}: PropsWithChildren<GuestLayoutProps>) {
    return (
        <div className="text-ameixa grid min-h-dvh bg-white lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
            <SkipLink />
            <FlashToast />

            <aside className="bg-rubor hidden flex-col justify-between overflow-hidden p-12 lg:flex">
                <Link
                    href="/"
                    className="inline-flex min-h-11 items-center self-start rounded-lg"
                >
                    <BrandMark />
                </Link>
                <div
                    aria-hidden="true"
                    className="flex items-end gap-3 self-center"
                >
                    <span className="lm-cover lm-cover-dark h-64 w-14" />
                    <span className="lm-cover lm-cover-accent h-56 w-20" />
                    <span className="lm-cover h-72 w-52" />
                    <span className="lm-cover lm-cover-soft h-60 w-12" />
                </div>
                <p className="lm-title-page">Os teus livros, no teu ritmo.</p>
            </aside>

            <div className="flex flex-col px-5 py-6 sm:px-10">
                <Link
                    href="/"
                    className="inline-flex min-h-11 items-center self-start rounded-lg lg:hidden"
                >
                    <BrandMark />
                </Link>
                <main
                    id="conteudo"
                    tabIndex={-1}
                    className="lm-enter m-auto w-full max-w-md py-10 outline-none"
                >
                    <h1 className="lm-title-page">{title}</h1>
                    {description !== undefined && (
                        <p className="lm-muted mt-3 leading-7">{description}</p>
                    )}
                    <div className="mt-8">{children}</div>
                    {footer !== undefined && (
                        <p className="border-linha lm-muted mt-8 border-t pt-6 text-center text-sm">
                            {footer}
                        </p>
                    )}
                </main>
            </div>
        </div>
    );
}
