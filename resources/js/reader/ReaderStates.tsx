import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import {
    BagIcon,
    EyeIcon,
    LockIcon,
    RotateIcon,
    ShelfIcon,
    TrophyIcon,
    WifiOffIcon,
} from './icons';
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
            <span className="reader-skeleton__bar w-1/2" aria-hidden="true" />
            <span className="reader-skeleton__bar w-[96%]" aria-hidden="true" />
            <span className="reader-skeleton__bar w-[88%]" aria-hidden="true" />
            <span className="reader-skeleton__bar w-[92%]" aria-hidden="true" />
            <span className="reader-skeleton__bar w-[60%]" aria-hidden="true" />
            <span className="reader-skeleton__caption">{label}</span>
        </div>
    );
}

interface StateCardProps {
    icon: ReactNode;
    tone: 'peach' | 'raspberry' | 'plum' | 'lock';
    title: string;
    message: ReactNode;
    children?: ReactNode;
    role?: 'status' | 'alert' | 'dialog';
    labelledBy?: string;
}

function StateCard({
    icon,
    tone,
    title,
    message,
    children,
    role = 'status',
}: StateCardProps) {
    return (
        <section className="reader-state-card" role={role}>
            <span
                className={`reader-state-card__icon reader-state-card__icon--${tone}`}
                aria-hidden="true"
            >
                {icon}
            </span>
            <h1 className="reader-state-card__title">{title}</h1>
            <span className="reader-state-card__message">{message}</span>
            {children !== undefined && (
                <div className="reader-state-card__actions">{children}</div>
            )}
        </section>
    );
}

interface PageErrorCardProps {
    error: PdfPageError;
    onRetry?: () => void;
    libraryUrl: string;
}

const errorCopy = (error: PdfPageError): { title: string; message: string } => {
    if (error.kind === 'access') {
        return {
            title: 'Acesso não autorizado',
            message:
                'Não tens acesso a esta página. Regressa à biblioteca para continuares a leitura.',
        };
    }

    if (error.kind === 'not-found') {
        return {
            title: 'Página indisponível',
            message:
                'Esta página não está disponível. Regressa à biblioteca para continuares a leitura.',
        };
    }

    return {
        title: 'Sem ligação à Internet',
        message: 'Verifica a tua rede móvel ou Wi-Fi e tenta novamente.',
    };
};

export function PageErrorCard({
    error,
    onRetry,
    libraryUrl,
}: PageErrorCardProps) {
    const copy = errorCopy(error);
    const canRetry = error.kind === 'network' || error.kind === 'unknown';

    return (
        <div style={{ width: 'min(400px, calc(100vw - 40px))' }}>
            <StateCard
                role="alert"
                tone="plum"
                icon={<WifiOffIcon className="h-[42px] w-[42px]" />}
                title={copy.title}
                message={copy.message}
            >
                {canRetry && onRetry && (
                    <button
                        type="button"
                        onClick={onRetry}
                        className="reader-state-btn reader-state-btn--primary"
                    >
                        <RotateIcon className="h-5 w-5" />
                        Tentar novamente
                    </button>
                )}
                <Link
                    href={libraryUrl}
                    className={
                        canRetry
                            ? 'reader-state-btn reader-state-btn--secondary'
                            : 'reader-state-btn reader-state-btn--primary'
                    }
                >
                    <ShelfIcon className="h-5 w-5" />
                    Regressar à biblioteca
                </Link>
            </StateCard>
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
    message = 'Não tens acesso a esta página. Regressa à biblioteca ou revê as páginas de pré-visualização.',
    onPrevious,
    libraryUrl,
}: AccessPanelProps) {
    return (
        <StateCard
            tone="lock"
            icon={<LockIcon className="h-[42px] w-[42px]" />}
            title={title}
            message={message}
        >
            <Link
                href={libraryUrl}
                className="reader-state-btn reader-state-btn--primary"
            >
                <ShelfIcon className="h-5 w-5" />
                Regressar à biblioteca
            </Link>
            {onPrevious && (
                <button
                    type="button"
                    onClick={onPrevious}
                    className="reader-state-btn reader-state-btn--soft"
                >
                    <RotateIcon className="h-5 w-5" />
                    Rever páginas anteriores
                </button>
            )}
        </StateCard>
    );
}

interface PreviewEndCardProps {
    maxAccessiblePage: number;
    pageCount: number;
    purchaseUrl: string;
    onPrevious: () => void;
    libraryUrl: string;
}

export function PreviewEndCard({
    maxAccessiblePage,
    pageCount,
    purchaseUrl,
    onPrevious,
    libraryUrl,
}: PreviewEndCardProps) {
    return (
        <StateCard
            tone="peach"
            icon={<EyeIcon className="h-[42px] w-[42px]" />}
            title="Terminou a degustação"
            message={`Leste até à página ${maxAccessiblePage} de ${pageCount}.`}
        >
            <Link
                href={purchaseUrl}
                className="reader-state-btn reader-state-btn--primary"
            >
                <BagIcon className="h-5 w-5" />
                Ver o livro completo
            </Link>
            <button
                type="button"
                onClick={onPrevious}
                className="reader-state-btn reader-state-btn--soft"
            >
                <RotateIcon className="h-5 w-5" />
                Rever páginas anteriores
            </button>
            <Link
                href={libraryUrl}
                className="reader-state-btn reader-state-btn--secondary"
            >
                <ShelfIcon className="h-5 w-5" />
                Regressar à biblioteca
            </Link>
        </StateCard>
    );
}

interface BookEndProps {
    pageCount: number;
    onRestart: () => void;
    libraryUrl: string;
}

export function BookEnd({ pageCount, onRestart, libraryUrl }: BookEndProps) {
    return (
        <StateCard
            tone="raspberry"
            icon={<TrophyIcon className="h-[42px] w-[42px]" />}
            title="Parabéns, concluíste a leitura!"
            message={`Última página: ${pageCount} de ${pageCount}.`}
        >
            <Link
                href={libraryUrl}
                className="reader-state-btn reader-state-btn--primary"
            >
                <ShelfIcon className="h-5 w-5" />
                Regressar à biblioteca
            </Link>
            <button
                type="button"
                onClick={onRestart}
                className="reader-state-btn reader-state-btn--soft"
            >
                <RotateIcon className="h-5 w-5" />
                Rever páginas anteriores
            </button>
        </StateCard>
    );
}
