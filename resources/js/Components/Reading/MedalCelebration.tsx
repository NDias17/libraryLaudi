import MedalIcon from '@/Components/Reading/MedalIcon';
import { Link } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import '../../../css/streak.css';

export interface CelebrationMedal {
    code: string;
    name: string;
    icon: string;
    earned_at: string;
}

interface MedalCelebrationProps {
    medals: CelebrationMedal[];
    medalsUrl: string;
    onClose: () => void;
}

export default function MedalCelebration({
    medals,
    medalsUrl,
    onClose,
}: MedalCelebrationProps) {
    const titleRef = useRef<HTMLHeadingElement>(null);
    const dialogRef = useRef<HTMLDivElement>(null);
    const previousFocus = useRef<HTMLElement | null>(null);
    const onCloseRef = useRef(onClose);

    useEffect(() => {
        onCloseRef.current = onClose;
    }, [onClose]);

    useEffect(() => {
        previousFocus.current =
            document.activeElement instanceof HTMLElement
                ? document.activeElement
                : null;

        titleRef.current?.focus();

        const dialog = dialogRef.current;

        const focusable = (): HTMLElement[] =>
            dialog === null
                ? []
                : Array.from(
                      dialog.querySelectorAll<HTMLElement>(
                          'a[href], button:not([disabled]):not([tabindex="-1"]), [tabindex]:not([tabindex="-1"])',
                      ),
                  );

        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                onCloseRef.current();

                return;
            }

            if (event.key !== 'Tab') {
                return;
            }

            const items = focusable();

            if (items.length === 0) {
                return;
            }

            const first = items[0];
            const last = items[items.length - 1];
            const active = document.activeElement;
            const activeIndex =
                active instanceof HTMLElement ? items.indexOf(active) : -1;

            if (
                dialog !== null &&
                (active === null || !dialog.contains(active))
            ) {
                event.preventDefault();
                first.focus();

                return;
            }

            // O foco inicial está no título (tabindex=-1), que não faz parte
            // dos elementos tabuláveis. Trata esse caso e as extremidades.
            if (activeIndex === -1) {
                event.preventDefault();
                (event.shiftKey ? last : first).focus();

                return;
            }

            if (event.shiftKey && activeIndex === 0) {
                event.preventDefault();
                last.focus();

                return;
            }

            if (!event.shiftKey && activeIndex === items.length - 1) {
                event.preventDefault();
                first.focus();
            }
        };

        document.addEventListener('keydown', onKeyDown);

        return () => {
            document.removeEventListener('keydown', onKeyDown);
            previousFocus.current?.focus();
        };
    }, []);

    const title =
        medals.length === 1
            ? medals[0].name
            : `Ganhaste ${medals.length} medalhas`;

    return (
        <div
            ref={dialogRef}
            className="fixed inset-0 z-[60] flex items-end justify-center"
            role="dialog"
            aria-modal="true"
            aria-labelledby="medal-celebration-title"
        >
            <button
                type="button"
                aria-label="Fechar celebração"
                tabIndex={-1}
                onClick={onClose}
                className="absolute inset-0 bg-[var(--color-ameixa)]/50"
            />

            <div className="streak-sheet relative w-full max-w-md rounded-t-2xl border border-[var(--color-linha)] bg-[var(--color-branco)] px-5 pt-3 pb-[max(1.5rem,env(safe-area-inset-bottom))] text-center shadow-[0_-14px_44px_rgba(46,15,51,0.18)]">
                <div className="mx-auto mb-4 h-1 w-9 rounded-full bg-[var(--color-linha)]" />
                <button
                    type="button"
                    onClick={onClose}
                    aria-label="Fechar"
                    className="absolute top-2 right-2 flex h-11 w-11 items-center justify-center rounded-full text-[var(--color-secundario)] hover:text-[var(--color-ameixa)]"
                >
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="1.6"
                        strokeLinecap="round"
                        className="h-5 w-5"
                        aria-hidden="true"
                    >
                        <path d="M6 6l12 12M18 6 6 18" />
                    </svg>
                </button>

                <div
                    className="pointer-events-none absolute inset-0 overflow-hidden"
                    aria-hidden="true"
                >
                    <span className="streak-confetti absolute top-8 left-10 h-2.5 w-1 rounded-sm bg-[var(--color-framboesa)]" />
                    <span className="streak-confetti absolute top-6 right-16 h-2 w-1 rotate-45 rounded-sm bg-[var(--color-pessego)]" />
                    <span className="streak-confetti absolute top-16 right-10 h-2 w-2 rotate-12 rounded-full bg-[var(--color-rosa)]" />
                </div>

                <div className="streak-seal mx-auto flex h-[76px] w-[76px] items-center justify-center rounded-full bg-[var(--color-framboesa)] text-[var(--color-branco)] shadow-[0_0_0_5px_var(--color-rosa),0_0_0_6px_rgba(194,24,91,0.26)]">
                    <MedalIcon
                        icon={medals[0]?.icon ?? 'seal'}
                        className="h-8 w-8"
                    />
                </div>

                <p className="lm-eyebrow mt-4">Medalha conquistada</p>
                <h2
                    id="medal-celebration-title"
                    ref={titleRef}
                    tabIndex={-1}
                    className="font-display mt-2 text-2xl leading-tight font-bold text-[var(--color-ameixa)] outline-none"
                >
                    {title}
                </h2>
                <p className="mt-2 text-sm leading-5 text-[var(--color-secundario)]">
                    O teu ritmo está a crescer. A medalha fica guardada em «As
                    minhas medalhas».
                </p>

                {medals.length > 1 && (
                    <ul className="mt-3 space-y-1 text-sm font-semibold text-[var(--color-ameixa)]">
                        {medals.map((medal) => (
                            <li key={medal.code}>{medal.name}</li>
                        ))}
                    </ul>
                )}

                <div className="mt-5 flex flex-col gap-2">
                    <button
                        type="button"
                        onClick={onClose}
                        className="lm-btn lm-btn-primary w-full"
                    >
                        Continuar a ler
                    </button>
                    <Link
                        href={medalsUrl}
                        className="lm-btn lm-btn-secondary w-full"
                    >
                        Ver as minhas medalhas
                    </Link>
                </div>

                <p className="mt-3 text-xs text-[var(--color-secundario)]">
                    Sem pressa. Amanhã é um novo dia.
                </p>
            </div>
        </div>
    );
}
