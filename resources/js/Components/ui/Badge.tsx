import type { HTMLAttributes } from 'react';

type BadgeTone = 'primary' | 'soft' | 'accent' | 'outline' | 'success';

interface BadgeProps extends HTMLAttributes<HTMLSpanElement> {
    tone?: BadgeTone;
}

const toneClass: Record<BadgeTone, string> = {
    primary: 'lm-badge-primary',
    soft: 'lm-badge-soft',
    accent: 'lm-badge-accent',
    outline: 'lm-badge-outline',
    success: 'lm-badge-success',
};

export default function Badge({
    tone = 'soft',
    className = '',
    children,
    ...props
}: BadgeProps) {
    return (
        <span {...props} className={`lm-badge ${toneClass[tone]} ${className}`}>
            {children}
        </span>
    );
}
