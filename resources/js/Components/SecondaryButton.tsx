import { ButtonHTMLAttributes } from 'react';

export default function SecondaryButton({
    type = 'button',
    className = '',
    disabled,
    children,
    ...props
}: ButtonHTMLAttributes<HTMLButtonElement>) {
    return (
        <button
            {...props}
            type={type}
            className={`lm-btn lm-btn-secondary ${disabled ? 'cursor-not-allowed opacity-50' : ''} ${className}`}
            disabled={disabled}
        >
            {children}
        </button>
    );
}
