import type { HTMLAttributes } from 'react';

interface ToastProps extends HTMLAttributes<HTMLDivElement> {
    live?: 'polite' | 'assertive' | 'off';
}

export default function Toast({
    live = 'polite',
    className = '',
    children,
    ...props
}: ToastProps) {
    return (
        <div
            {...props}
            role="status"
            aria-live={live}
            className={`lm-toast ${className}`}
        >
            {children}
        </div>
    );
}
