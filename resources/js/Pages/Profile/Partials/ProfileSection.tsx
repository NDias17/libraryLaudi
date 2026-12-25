import PrimaryButton from '@/Components/PrimaryButton';
import type { PropsWithChildren } from 'react';

/** Título e explicação à esquerda, formulário à direita (desktop). */
export function ProfileSection({
    title,
    description,
    children,
}: PropsWithChildren<{ title: string; description: string }>) {
    return (
        <section className="grid gap-6 md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] md:gap-10">
            <header>
                <h2 className="lm-title-section">{title}</h2>
                <p className="lm-muted mt-2 text-sm leading-6">{description}</p>
            </header>
            <div>{children}</div>
        </section>
    );
}

export function SaveActions({
    processing,
    saved,
}: {
    processing: boolean;
    saved: boolean;
}) {
    return (
        <div className="flex items-center gap-4">
            <PrimaryButton disabled={processing}>
                {processing ? 'A guardar…' : 'Guardar'}
            </PrimaryButton>
            <p role="status" className="text-sucesso text-sm font-semibold">
                {saved && 'Guardado.'}
            </p>
        </div>
    );
}
