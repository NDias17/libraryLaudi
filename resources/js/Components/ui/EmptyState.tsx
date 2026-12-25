import type { ReactNode } from 'react';

interface EmptyStateProps {
    title: string;
    description?: string;
    action?: ReactNode;
    icon?: ReactNode;
    className?: string;
}

export default function EmptyState({
    title,
    description,
    action,
    icon,
    className = '',
}: EmptyStateProps) {
    return (
        <div className={`lm-empty-state ${className}`}>
            {icon !== undefined && (
                <span className="text-framboesa mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-white">
                    {icon}
                </span>
            )}
            <h2 className="lm-title-section">{title}</h2>
            {description !== undefined && (
                <p className="lm-muted mt-2 text-sm leading-6">{description}</p>
            )}
            {action !== undefined && <div className="mt-5">{action}</div>}
        </div>
    );
}
