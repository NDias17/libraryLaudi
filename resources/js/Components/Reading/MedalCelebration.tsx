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
            className="fixed inset-0 z-[60] flex items-end justify-center md:items-center"
            role="dialog"
            aria-modal="true"
            aria-labelledby="medal-celebration-title"
        >
            <button
                type="button"
                aria-label="Fechar celebração"
                tabIndex={-1}
                onClick={onClose}
                className="absolute inset-0 bg-[var(--color-ameixa)]/55"
            />

            <div className="streak-sheet relative w-full rounded-t-[28px] bg-[var(--color-branco)] px-6 pt-7 pb-[max(28px,env(safe-area-inset-bottom))] text-center md:w-[420px] md:max-w-[calc(100%-32px)] md:rounded-[28px] md:pb-7">
                <div className="streak-seal mx-auto flex h-[84px] w-[84px] items-center justify-center rounded-full border-[6px] border-[var(--color-pessego)] bg-[var(--color-framboesa)] text-[var(--color-branco)]">
                    <MedalIcon
                        icon={medals[0]?.icon ?? 'seal'}
                        className="h-[42px] w-[42px]"
                    />
                </div>

                <p className="mt-3 text-[15px] font-bold text-[var(--color-framboesa)]">
                    Medalha conquistada
                </p>
                <h2
                    id="medal-celebration-title"
                    ref={titleRef}
                    tabIndex={-1}
                    className="font-display mt-1 text-[26px] leading-[1.2] font-bold text-[var(--color-ameixa)] outline-none"
                >
                    {title}
                </h2>
                <p className="mt-2 text-[15px] leading-6 text-[var(--color-secundario)]">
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

                <div className="mt-5 flex flex-col gap-2.5">
                    <button
                        type="button"
                        onClick={onClose}
                        className="lm-btn lm-btn-primary w-full"
                    >
                        <svg
                            width="20"
                            height="20"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.9"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            aria-hidden="true"
                            className="h-5 w-5"
                        >
                            <path d="M12 6c-3-2-6-2-9-1v13c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1zM12 6v13" />
                        </svg>
                        Continuar a ler
                    </button>
                    <Link
                        href={medalsUrl}
                        className="lm-btn lm-btn-secondary w-full"
                    >
                        <svg
                            width="20"
                            height="20"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.9"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            aria-hidden="true"
                            className="h-5 w-5"
                        >
                            <path d="M12 9a6 6 0 100 12 6 6 0 000-12zM8 10L5 3h5l2 6 2-6h5l-3 7" />
                        </svg>
                        Ver as minhas medalhas
                    </Link>
                </div>

                <p className="mt-3 text-[13px] text-[var(--color-secundario)]">
                    Sem pressa. Amanhã é um novo dia.
                </p>
            </div>
        </div>
    );
}
