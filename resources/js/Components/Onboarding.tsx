import {
    dismissOnboarding,
    hasLocalDismissal,
    rememberLocalDismissal,
} from '@/lib/onboarding';
import type { PageProps } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { useId, useState } from 'react';

export interface OnboardingStep {
    title: string;
    description: string;
}

export interface OnboardingAction {
    label: string;
    href: string;
    native?: boolean;
}

export interface OnboardingProps {
    onboardingKey: string;
    eyebrow?: string;
    title: string;
    description?: string;
    steps: OnboardingStep[];
    action?: OnboardingAction;
    dismissLabel?: string;
    className?: string;
}

export default function Onboarding({
    onboardingKey,
    eyebrow = 'Primeiros passos',
    title,
    description,
    steps,
    action,
    dismissLabel = 'Fechar e não voltar a mostrar',
    className = '',
}: OnboardingProps) {
    const { auth, onboarding } = usePage<PageProps>().props;
    const persisted = onboarding.dismissed.includes(onboardingKey);
    const [dismissed, setDismissed] = useState(
        () => auth.user === null && hasLocalDismissal(onboardingKey),
    );
    const headingId = useId();

    if (dismissed || persisted) {
        return null;
    }

    const dismiss = () => {
        setDismissed(true);

        if (auth.user !== null) {
            void dismissOnboarding(onboardingKey).catch(() => {
                // O bloco fica fechado nesta visita mesmo se a rede falhar.
            });

            return;
        }

        rememberLocalDismissal(onboardingKey);
    };

    const actionClasses =
        'lm-btn lm-btn-primary lm-btn-sm lm-press inline-flex min-h-11 items-center justify-center rounded-full px-4 text-sm font-semibold no-underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2E0F33]';

    return (
        <section
            aria-labelledby={headingId}
            className={`lm-card lm-card-lg lm-onboarding-enter border-[#FFE4EC] bg-white ${className}`}
        >
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="max-w-2xl">
                    <p className="lm-eyebrow">{eyebrow}</p>
                    <h2
                        id={headingId}
                        className="font-display mt-1 text-xl font-bold text-[#2E0F33] sm:text-2xl"
                    >
                        {title}
                    </h2>
                    {description !== undefined && (
                        <p className="mt-2 text-sm leading-6 text-[#6B4A6E]">
                            {description}
                        </p>
                    )}
                </div>
            </div>

            <ol className="lm-onboarding-stagger mt-4 grid gap-3 sm:grid-cols-2">
                {steps.map((step, index) => (
                    <li
                        key={step.title}
                        className="flex gap-3 rounded-[14px] bg-[#F6F2F5] p-3"
                    >
                        <span
                            aria-hidden="true"
                            className="lm-onboarding-step-index flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#FFE4EC] text-xs font-bold text-[#2E0F33]"
                            style={{ animationDelay: `${index * 0.6}s` }}
                        >
                            {index + 1}
                        </span>
                        <div className="min-w-0">
                            <p className="text-sm font-semibold text-[#2E0F33]">
                                {step.title}
                            </p>
                            <p className="mt-0.5 text-sm leading-5 text-[#6B4A6E]">
                                {step.description}
                            </p>
                        </div>
                    </li>
                ))}
            </ol>

            <div className="lm-onboarding-actions mt-4 flex flex-wrap items-center gap-2">
                {action !== undefined &&
                    (action.native === true ? (
                        <a href={action.href} className={actionClasses}>
                            {action.label}
                        </a>
                    ) : (
                        <Link href={action.href} className={actionClasses}>
                            {action.label}
                        </Link>
                    ))}
                <button
                    type="button"
                    onClick={dismiss}
                    className="lm-press inline-flex min-h-11 items-center justify-center rounded-full border border-[#E7E0E6] bg-white px-4 text-sm font-semibold text-[#6B4A6E] transition hover:border-[#2E0F33] hover:text-[#2E0F33] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2E0F33]"
                >
                    {dismissLabel}
                </button>
            </div>
        </section>
    );
}
