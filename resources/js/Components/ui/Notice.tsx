import type { ReactNode } from 'react';

interface NoticeProps {
    tone?: 'success' | 'info' | 'error';
    className?: string;
    children: ReactNode;
}

const toneClass = {
    success: 'bg-sucesso-suave text-sucesso',
    info: 'bg-rubor text-ameixa',
    error: 'border-framboesa bg-white text-ameixa',
};

/** Mensagem de estado dentro da página (sucesso, aviso ou erro). */
export default function Notice({
    tone = 'info',
    className = '',
    children,
}: NoticeProps) {
    return (
        <div
            role={tone === 'error' ? 'alert' : 'status'}
            className={`rounded-control border-2 border-transparent px-4 py-3 text-sm leading-6 font-medium ${toneClass[tone]} ${className}`}
        >
            {children}
        </div>
    );
}
