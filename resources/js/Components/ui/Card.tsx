import type { HTMLAttributes } from 'react';

interface CardProps extends HTMLAttributes<HTMLDivElement> {
    size?: 'default' | 'lg';
    flat?: boolean;
}

export default function Card({
    size = 'default',
    flat = false,
    className = '',
    children,
    ...props
}: CardProps) {
    return (
        <div
            {...props}
            className={`lm-card ${size === 'lg' ? 'lm-card-lg' : ''} ${
                flat ? 'lm-card-flat' : ''
            } ${className}`}
        >
            {children}
        </div>
    );
}
