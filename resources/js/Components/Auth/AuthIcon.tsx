import type { SVGProps } from 'react';

export type AuthIconName = 'login' | 'register' | 'mail' | 'check' | 'logout';

const paths: Record<AuthIconName, string> = {
    login: 'M10 4h9v16h-9M3 12h12M11 8l4 4-4 4',
    register: 'M12 4a4 4 0 100 8 4 4 0 000-8zM4 20c2-6 14-6 16 0',
    mail: 'M3 6h18v12H3zM3 7l9 7 9-7',
    check: 'M5 12l5 5 9-10',
    logout: 'M10 4H5v16h5M14 8l4 4-4 4M18 12H9',
};

interface AuthIconProps extends Omit<SVGProps<SVGSVGElement>, 'name'> {
    name: AuthIconName;
}

/** Ícones de traço dos ecrãs de autenticação (artboards da ronda 1). */
export default function AuthIcon({ name, ...props }: AuthIconProps) {
    return (
        <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.9"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            focusable="false"
            {...props}
        >
            <path d={paths[name]} />
        </svg>
    );
}
