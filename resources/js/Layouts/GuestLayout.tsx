import AuthIcon, { type AuthIconName } from '@/Components/Auth/AuthIcon';
import FlashToast from '@/Components/FlashToast';
import SkipLink from '@/Components/SkipLink';
import BrandMark from '@/Components/ui/BrandMark';
import { Link } from '@inertiajs/react';
import type { PropsWithChildren, ReactNode } from 'react';
import '../../css/auth.css';

interface GuestLayoutProps {
    title: string;
    description?: string;
    /** Ícone pêssego acima do título (artboards Entrada/EntradaReg). */
    icon?: AuthIconName;
    /**
     * `split`: painel ameixa à esquerda e formulário branco à direita.
     * `dialog`: cartão branco centrado sobre fundo rubor (artboards Dialogos).
     */
    variant?: 'split' | 'dialog';
    /** Ligação alternativa por baixo do formulário (ex.: «Criar conta»). */
    footer?: ReactNode;
}

export default function Guest({
    title,
    description,
    icon,
    variant = 'split',
    footer,
    children,
}: PropsWithChildren<GuestLayoutProps>) {
    if (variant === 'dialog') {
        return (
            <div className="text-ameixa bg-rubor flex min-h-dvh items-center justify-center p-4">
                <SkipLink />
                <FlashToast />

                <main
                    id="conteudo"
                    role="dialog"
                    aria-labelledby="auth-titulo"
                    tabIndex={-1}
                    className="lm-dialog-enter lm-auth-form bg-branco w-full max-w-[420px] rounded-[24px] p-6 shadow-[0_10px_30px_rgba(46,15,51,0.18)] outline-none"
                >
                    <div className="flex flex-col gap-4">
                        <h1
                            id="auth-titulo"
                            className="font-display text-ameixa text-[24px] font-bold tracking-[-0.01em]"
                        >
                            {title}
                        </h1>
                        {description !== undefined && (
                            <p className="lm-muted text-base">{description}</p>
                        )}
                        {children}
                        {footer !== undefined && <div>{footer}</div>}
                    </div>
                </main>
            </div>
        );
    }

    return (
        <div className="text-ameixa bg-branco lg:grid lg:grid-cols-2">
            <SkipLink />
            <FlashToast />

            <aside className="bg-ameixa hidden flex-col justify-between overflow-hidden p-12 text-white lg:flex">
                <Link
                    href="/"
                    className="inline-flex min-h-11 items-center self-start rounded-lg focus-visible:outline-white"
                >
                    <BrandMark tone="light" />
                </Link>
                <strong className="font-display text-[52px] leading-[1.05] font-bold tracking-[-0.01em]">
                    Beleza que se lê, página a página.
                </strong>
                <div aria-hidden="true" className="lm-auth-stripes">
                    <span />
                </div>
            </aside>

            <main
                id="conteudo"
                tabIndex={-1}
                className="lm-enter flex min-h-dvh min-w-0 flex-col items-center justify-center gap-8 px-5 py-5 outline-none lg:px-10 lg:py-10"
            >
                <Link
                    href="/"
                    className="inline-flex min-h-11 items-center rounded-lg lg:hidden"
                >
                    <BrandMark />
                </Link>

                <div className="lm-auth-form w-full max-w-[400px]">
                    <div className="flex flex-col gap-4">
                        {icon !== undefined && (
                            <span className="lm-auth-icon">
                                <AuthIcon name={icon} />
                            </span>
                        )}
                        <h1 className="font-display text-ameixa text-[30px] font-bold tracking-[-0.01em]">
                            {title}
                        </h1>
                        {description !== undefined && (
                            <p className="lm-muted text-base">{description}</p>
                        )}
                        {children}
                        {footer !== undefined && <div>{footer}</div>}
                    </div>
                </div>
            </main>
        </div>
    );
}
