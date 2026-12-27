import ReadingProgressBar from '@/Components/Reading/ReadingProgressBar';
import RhythmCard from '@/Components/Reading/RhythmCard';
import BookCover from '@/Components/ui/BookCover';
import Notice from '@/Components/ui/Notice';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { dismissOnboarding } from '@/lib/onboarding';
import { BookOpenIcon } from '@/reader/icons';
import { PageProps } from '@/types';
import type { DashboardData } from '@/types/dashboard';
import type { RhythmMedal, RhythmState } from '@/types/reading';
import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

interface DashboardContinue {
    title: string;
    page: number;
    total: number;
    url: string;
    cover_url: string | null;
}

type DashboardProps = PageProps<{
    rhythm: RhythmState | null;
    medals_url: string;
    dashboard: Omit<DashboardData, 'continue'> & {
        continue: DashboardContinue | null;
    };
}>;

const ONBOARDING_KEY = 'reader-dashboard';

function firstName(name: string): string {
    return name.trim().split(/\s+/)[0] ?? name;
}

function countLabel(value: number, singular: string, plural: string): string {
    return `${value} ${value === 1 ? singular : plural}`;
}

function medalProgressLabel(medal: RhythmMedal): string {
    if (medal.target === null) {
        return 'A caminho';
    }

    const unit =
        medal.type === 'sequencia'
            ? medal.target === 1
                ? 'dia'
                : 'dias'
            : medal.target === 1
              ? 'página'
              : 'páginas';

    return `${medal.current} de ${medal.target} ${unit}`;
}

function nextMedalCopy(rhythm: RhythmState | null): {
    title: string;
    description: string;
} {
    const medals = rhythm?.medals ?? [];
    const next = medals.find((medal) => !medal.earned);

    if (next !== undefined) {
        return {
            title: `Próxima medalha: ${next.name}`,
            description: medalProgressLabel(next),
        };
    }

    if (medals.length === 0) {
        return {
            title: 'Próxima medalha',
            description: 'Ainda sem medalhas disponíveis',
        };
    }

    return {
        title: 'Próxima medalha',
        description: 'Conquistaste todas as medalhas',
    };
}

function DashboardOnboarding({ catalogUrl }: { catalogUrl: string }) {
    const { onboarding } = usePage<PageProps>().props;
    const [dismissed, setDismissed] = useState(() =>
        onboarding.dismissed.includes(ONBOARDING_KEY),
    );

    if (dismissed) {
        return null;
    }

    const dismiss = () => {
        setDismissed(true);
        void dismissOnboarding(ONBOARDING_KEY).catch(() => {
            // O bloco fica fechado nesta visita mesmo se a rede falhar.
        });
    };

    return (
        <aside
            aria-label="Primeiros passos"
            className="border-rubor bg-rubor/60 rounded-card flex flex-wrap items-center justify-between gap-3 border-2 px-4 py-3 text-sm"
        >
            <p className="lm-muted min-w-0 flex-1 leading-6">
                <strong className="text-ameixa">Primeiros passos:</strong>{' '}
                biblioteca, notas, medalhas e cupões, todos na tua conta.{' '}
                <Link href={catalogUrl} className="lm-link">
                    Explorar o catálogo
                </Link>
                .
            </p>
            <button
                type="button"
                onClick={dismiss}
                className="border-linha text-secundario hover:border-ameixa hover:text-ameixa focus-visible:outline-ameixa lm-press inline-flex min-h-11 items-center justify-center rounded-full border bg-white px-4 font-semibold focus-visible:outline-2 focus-visible:outline-offset-2"
            >
                Dispensar
            </button>
        </aside>
    );
}

export default function Dashboard({
    auth,
    dashboard,
    medals_url,
    rhythm,
}: DashboardProps) {
    const { urls } = dashboard;
    const nextMedal = nextMedalCopy(rhythm);
    const continueReading = dashboard.continue;

    return (
        <AuthenticatedLayout>
            <Head title="A minha conta" />

            <div className="flex flex-col gap-6">
                <h1 className="lm-title-page">
                    Olá, {firstName(auth.user.name)}.
                </h1>

                <div className="grid grid-cols-1 items-stretch gap-5 xl:grid-cols-2">
                    <section
                        aria-labelledby="continue-title"
                        className="bg-ameixa rounded-card-lg flex flex-col gap-[18px] p-6 text-white"
                    >
                        {continueReading !== null ? (
                            <>
                                <div className="flex gap-4">
                                    <BookCover
                                        title={continueReading.title}
                                        coverUrl={continueReading.cover_url}
                                        className="w-24 shrink-0 self-start"
                                    />
                                    <div className="flex min-w-0 flex-col gap-1">
                                        <h2
                                            id="continue-title"
                                            className="font-display text-2xl leading-tight font-bold tracking-[-0.01em]"
                                        >
                                            Continuar a ler
                                        </h2>
                                        <span className="break-words">
                                            {continueReading.title}, página{' '}
                                            {continueReading.page} de{' '}
                                            {continueReading.total}
                                        </span>
                                    </div>
                                </div>

                                <ReadingProgressBar
                                    value={continueReading.page}
                                    max={continueReading.total}
                                    label={`${continueReading.page} de ${continueReading.total} páginas`}
                                    variant="dark"
                                    className="h-[22px]"
                                />

                                <Link
                                    href={continueReading.url}
                                    className="lm-btn lm-btn-soft w-full"
                                >
                                    <BookOpenIcon
                                        className="h-[18px] w-[18px] shrink-0"
                                        strokeWidth={1.9}
                                    />
                                    Retomar leitura
                                </Link>
                            </>
                        ) : (
                            <>
                                <h2
                                    id="continue-title"
                                    className="font-display text-2xl leading-tight font-bold tracking-[-0.01em]"
                                >
                                    Continuar a ler
                                </h2>
                                <p className="text-white/90">
                                    Ainda não tens um livro em curso.
                                </p>
                                <Link
                                    href={urls.library}
                                    className="lm-btn lm-btn-soft mt-auto w-full"
                                >
                                    <BookOpenIcon
                                        className="h-[18px] w-[18px] shrink-0"
                                        strokeWidth={1.9}
                                    />
                                    Abrir biblioteca
                                </Link>
                            </>
                        )}
                    </section>

                    {rhythm !== null ? (
                        <RhythmCard rhythm={rhythm} medalsUrl={medals_url} />
                    ) : (
                        <Notice tone="error">
                            Não foi possível carregar o teu ritmo. A leitura
                            continua disponível.
                        </Notice>
                    )}
                </div>

                <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <Link
                        href={urls.medals}
                        className="bg-rubor rounded-card text-ameixa lm-press flex flex-col p-[18px] no-underline"
                    >
                        <strong className="text-base leading-6 font-bold">
                            {nextMedal.title}
                        </strong>
                        <span className="text-secundario text-sm leading-5">
                            {nextMedal.description}
                        </span>
                    </Link>

                    <Link
                        href={urls.notes}
                        className="bg-rubor rounded-card text-ameixa lm-press flex flex-col p-[18px] no-underline"
                    >
                        <strong className="text-base leading-6 font-bold">
                            As minhas notas
                        </strong>
                        <span className="text-secundario text-sm leading-5">
                            {dashboard.notes_count === 0
                                ? 'Trechos e notas de página'
                                : `${countLabel(dashboard.notes_count, 'nota', 'notas')} · Trechos e notas de página`}
                        </span>
                    </Link>

                    <Link
                        href={urls.coupons}
                        className="bg-rubor rounded-card text-ameixa lm-press flex flex-col p-[18px] no-underline"
                    >
                        <strong className="text-base leading-6 font-bold">
                            Os meus cupões
                        </strong>
                        <span className="text-secundario text-sm leading-5">
                            {dashboard.coupons_count === 0
                                ? 'Ainda não tens cupões'
                                : dashboard.coupons_count === 1
                                  ? '1 cupão disponível'
                                  : `${dashboard.coupons_count} cupões disponíveis`}
                        </span>
                    </Link>
                </div>

                <DashboardOnboarding catalogUrl={urls.catalog} />
            </div>
        </AuthenticatedLayout>
    );
}
