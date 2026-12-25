import type { HTMLAttributes } from 'react';

interface ToastProps extends HTMLAttributes<HTMLDivElement> {
    live?: 'polite' | 'assertive' | 'off';
    role?: 'status' | 'alert';
}

export default function Toast({
    live = 'polite',
    role = 'status',
    className = '',
    children,
    ...props
}: ToastProps) {
    return (
        <div
            {...props}
            role={role}
            aria-live={live}
            className={`lm-toast ${className}`}
        >
            {children}
        </div>
    );
}
