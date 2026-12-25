import type { ReactNode } from 'react';

interface PageHeaderProps {
    title: string;
    eyebrow?: string;
    description?: string;
    aside?: ReactNode;
}

export default function PageHeader({
    title,
    eyebrow,
    description,
    aside,
}: PageHeaderProps) {
    return (
        <header className="flex flex-wrap items-end justify-between gap-4">
            <div className="max-w-2xl min-w-0">
                {eyebrow !== undefined && (
                    <p className="lm-eyebrow mb-2">{eyebrow}</p>
                )}
                <h1 className="lm-title-page">{title}</h1>
                {description !== undefined && (
                    <p className="lm-muted mt-2 leading-7">{description}</p>
                )}
            </div>
            {aside}
        </header>
    );
}
