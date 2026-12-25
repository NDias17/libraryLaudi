import Toast from '@/Components/ui/Toast';
import type { PageProps } from '@/types';
import { usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

interface VisibleFlash {
    id: number;
    tone: 'success' | 'error';
    message: string;
}

export default function FlashToast() {
    const { flash } = usePage<PageProps>().props;
    const [items, setItems] = useState<VisibleFlash[]>([]);
    const nextId = useRef(0);
    const timers = useRef(new Map<number, number>());

    useEffect(() => {
        const messages: Array<{ tone: 'success' | 'error'; message: string }> =
            [];

        if (flash.success !== null && flash.success !== '') {
            messages.push({ tone: 'success', message: flash.success });
        }

        if (flash.error !== null && flash.error !== '') {
            messages.push({ tone: 'error', message: flash.error });
        }

        if (messages.length === 0) {
            return;
        }

        const added = messages.map((message) => ({
            ...message,
            id: ++nextId.current,
        }));

        setItems((current) => [...current, ...added]);

        added.forEach((item) => {
            const timer = window.setTimeout(() => {
                setItems((current) =>
                    current.filter((entry) => entry.id !== item.id),
                );
                timers.current.delete(item.id);
            }, 6000);

            timers.current.set(item.id, timer);
        });
    }, [flash.success, flash.error]);

    useEffect(() => {
        const currentTimers = timers.current;

        return () => {
            currentTimers.forEach((timer) => window.clearTimeout(timer));
            currentTimers.clear();
        };
    }, []);

    if (items.length === 0) {
        return null;
    }

    return (
        <div
            className="pointer-events-none fixed right-4 bottom-[calc(1rem+var(--lm-bottom-nav,0px))] left-4 z-[70] flex flex-col items-end gap-2 sm:left-auto sm:max-w-sm"
            aria-label="Avisos"
        >
            {items.map((item) => (
                <Toast
                    key={item.id}
                    role={item.tone === 'error' ? 'alert' : 'status'}
                    live={item.tone === 'error' ? 'assertive' : 'polite'}
                    className="pointer-events-auto flex w-full items-start gap-3 border-l-4 border-[#FF9A62] shadow-lg"
                >
                    <span className="min-w-0 flex-1">{item.message}</span>
                    <button
                        type="button"
                        onClick={() => {
                            setItems((current) =>
                                current.filter((entry) => entry.id !== item.id),
                            );
                        }}
                        className="lm-press -my-1 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-white/80 transition hover:bg-white/15 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                        aria-label="Fechar aviso"
                    >
                        <svg
                            viewBox="0 0 20 20"
                            fill="currentColor"
                            className="h-4 w-4"
                            aria-hidden="true"
                        >
                            <path d="M4.293 4.293a1 1 0 0 1 1.414 0L10 8.586l4.293-4.293a1 1 0 1 1 1.414 1.414L11.414 10l4.293 4.293a1 1 0 0 1-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 0 1-1.414-1.414L8.586 10 4.293 5.707a1 1 0 0 1 0-1.414Z" />
                        </svg>
                    </button>
                </Toast>
            ))}
        </div>
    );
}
