import { Link } from '@inertiajs/react';
import { CheckIcon, LockIcon, ResetIcon } from './icons';
import type { PdfPageError } from './usePdfPage';

interface PageSkeletonProps {
    width: number;
    height: number;
    label?: string;
}

export function PageSkeleton({
    width,
    height,
    label = 'A carregar página',
}: PageSkeletonProps) {
    return (
        <div
            className="reader-skeleton"
            style={{ width, height }}
            role="status"
            aria-label={label}
        >
            <span className="sr-only">{label}</span>
        </div>
    );
}

interface PageErrorCardProps {
    error: PdfPageError;
    width: number;
    height: number;
    onRetry?: () => void;
    libraryUrl: string;
}

const errorCopy = (error: PdfPageError): { title: string; message: string } => {
    if (error.kind === 'access') {
        return {
            title: 'Acesso não autorizado',
            message:
                'Não tem acesso a esta página. Regresse à biblioteca para continuar a leitura.',
        };
    }

    if (error.kind === 'not-found') {
        return {
            title: 'Página indisponível',
            message:
                'Esta página não está disponível. Regresse à biblioteca para continuar.',
        };
    }

    return {
        title: 'Não foi possível carregar a página',
        message:
            'Verifique a ligação e tente novamente. A página actual mantém-se disponível.',
    };
};

export function PageErrorCard({
    error,
    width,
    height,
    onRetry,
    libraryUrl,
}: PageErrorCardProps) {
    const copy = errorCopy(error);
    const canRetry = error.kind === 'network' || error.kind === 'unknown';

    return (
        <div
            className="flex items-center justify-center"
            style={{ width, height }}
            role="alert"
        >
            <div className="w-full max-w-sm rounded-lg border border-[var(--reader-sand)] bg-[var(--reader-ivory)] p-5 text-center shadow-sm">
                <h2 className="font-reader-display text-xl text-[var(--reader-ink)]">
                    {copy.title}
                </h2>
                <p className="mt-2 text-sm leading-6 text-[var(--reader-ink)]/80">
                    {copy.message}
                </p>
                <div className="mt-5 flex flex-wrap justify-center gap-2">
                    {canRetry && onRetry && (
                        <button
                            type="button"
                            onClick={onRetry}
                            className="inline-flex min-h-11 items-center gap-2 rounded-full bg-[var(--reader-cocoa)] px-4 text-sm font-semibold text-[var(--reader-ivory)]"
                        >
                            <ResetIcon className="h-4 w-4" />
                            Tentar novamente
                        </button>
                    )}
                    <Link
                        href={libraryUrl}
                        className="inline-flex min-h-11 items-center rounded-full border border-[var(--reader-cocoa)] px-4 text-sm font-semibold text-[var(--reader-cocoa)]"
                    >
                        Regressar à Biblioteca
                    </Link>
                </div>
            </div>
        </div>
    );
}

interface AccessPanelProps {
    title?: string;
    message?: string;
    onPrevious?: () => void;
    libraryUrl: string;
}

export function AccessPanel({
    title = 'Acesso não autorizado',
    message = 'Esta página faz parte da versão completa do Ebook. Regresse à biblioteca para continuar a leitura.',
    onPrevious,
    libraryUrl,
}: AccessPanelProps) {
    return (
        <section
            className="w-full max-w-sm rounded-lg border border-[var(--reader-sand)] bg-[var(--reader-sand)] p-6 text-center shadow-sm"
            role="status"
        >
            <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[var(--reader-cocoa)] text-[var(--reader-ivory)]">
                <LockIcon className="h-5 w-5" />
            </span>
            <h1 className="font-reader-display mt-4 text-xl text-balance break-words text-[var(--reader-ink)]">
                {title}
            </h1>
            <p className="mt-2 text-sm leading-6 text-[var(--reader-ink)]/80">
                {message}
            </p>
            <div className="mt-5 flex flex-wrap justify-center gap-2">
                {onPrevious && (
                    <button
                        type="button"
                        onClick={onPrevious}
                        className="inline-flex min-h-11 items-center rounded-full border border-[var(--reader-cocoa)] px-4 text-sm font-semibold text-[var(--reader-cocoa)]"
                    >
                        Rever páginas anteriores
                    </button>
                )}
                <Link
                    href={libraryUrl}
                    className="inline-flex min-h-11 items-center rounded-full bg-[var(--reader-cocoa)] px-4 text-sm font-semibold text-[var(--reader-ivory)]"
                >
                    Regressar à Biblioteca
                </Link>
            </div>
        </section>
    );
}

interface BookEndProps {
    pageCount: number;
    onRestart: () => void;
    libraryUrl: string;
}

export function BookEnd({ pageCount, onRestart, libraryUrl }: BookEndProps) {
    return (
        <section
            className="w-full max-w-sm rounded-lg border border-[var(--reader-sand)] bg-[var(--reader-sand)] p-6 text-center shadow-sm"
            role="status"
        >
            <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[var(--reader-cocoa)] text-[var(--reader-ivory)]">
                <CheckIcon className="h-5 w-5" />
            </span>
            <h1 className="font-reader-display mt-4 text-xl text-balance break-words text-[var(--reader-ink)]">
                Parabéns, concluiu a leitura!
            </h1>
            <p className="mt-2 text-sm leading-6 text-[var(--reader-ink)]/80">
                Última página — {pageCount} / {pageCount}
            </p>
            <div className="mt-5 flex flex-wrap justify-center gap-2">
                <button
                    type="button"
                    onClick={onRestart}
                    className="inline-flex min-h-11 items-center rounded-full border border-[var(--reader-cocoa)] px-4 text-sm font-semibold text-[var(--reader-cocoa)]"
                >
                    Rever páginas anteriores
                </button>
                <Link
                    href={libraryUrl}
                    className="inline-flex min-h-11 items-center rounded-full bg-[var(--reader-cocoa)] px-4 text-sm font-semibold text-[var(--reader-ivory)]"
                >
                    Regressar à Biblioteca
                </Link>
            </div>
        </section>
    );
}
