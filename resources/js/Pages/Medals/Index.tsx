import Breadcrumbs from '@/Components/Breadcrumbs';
import MedalIcon from '@/Components/Reading/MedalIcon';
import ReadingProgressBar from '@/Components/Reading/ReadingProgressBar';
import Badge from '@/Components/ui/Badge';
import EmptyState from '@/Components/ui/EmptyState';
import PageHeader from '@/Components/ui/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import type { PageProps } from '@/types';
import type { RhythmMedal, RhythmState } from '@/types/reading';
import { Head } from '@inertiajs/react';

type MedalsProps = PageProps<{
    rhythm: RhythmState;
    library_url: string;
}>;

function earnedDate(value: string | null): string | null {
    if (value === null) {
        return null;
    }

    return new Intl.DateTimeFormat('pt-PT', {
        day: 'numeric',
        month: 'short',
    }).format(new Date(value));
}

function medalStatus(medal: RhythmMedal): string {
    if (medal.earned) {
        const acquired = earnedDate(medal.earned_at);

        return acquired !== null ? `Ganha a ${acquired}` : 'Conquistada';
    }

    if (medal.target === null) {
        return 'Ainda por conquistar';
    }

    return `${medal.current} de ${medal.target} ${medal.type === 'sequencia' ? 'dias' : 'páginas'}`;
}

function MedalCard({ medal, isNext }: { medal: RhythmMedal; isNext: boolean }) {
    return (
        <li
            className={`rounded-card flex flex-col items-center border-2 px-3 py-5 text-center ${
                medal.earned
                    ? 'border-rubor bg-rubor'
                    : isNext
                      ? 'border-framboesa bg-white'
                      : 'border-linha bg-white'
            }`}
        >
            <span
                className={`flex h-16 w-16 items-center justify-center rounded-full ${
                    medal.earned
                        ? 'bg-framboesa text-white'
                        : 'border-secundario text-secundario border-2 border-dashed'
                }`}
            >
                <MedalIcon icon={medal.icon} className="h-7 w-7" />
            </span>
            <h2 className="font-display mt-3 leading-5 font-bold">
                {medal.name}
            </h2>
            <p className="lm-muted mt-1 text-sm">{medalStatus(medal)}</p>
            {isNext && (
                <Badge tone="accent" className="mt-2">
                    A seguir
                </Badge>
            )}
            {!medal.earned && medal.target !== null && (
                <div className="mt-auto w-full pt-4">
                    <ReadingProgressBar
                        value={medal.current}
                        max={medal.target}
                        label={`Progresso para ${medal.name}`}
                    />
                </div>
            )}
        </li>
    );
}

export default function Index({ library_url, rhythm }: MedalsProps) {
    const nextMedal = rhythm.medals.find((medal) => !medal.earned);
    const summary = [
        {
            label: 'Dias seguidos',
            value:
                rhythm.current_streak > 0 ? String(rhythm.current_streak) : '—',
        },
        { label: 'Maior sequência', value: String(rhythm.longest_streak) },
        { label: 'Páginas lidas', value: String(rhythm.total_pages) },
        {
            label: 'Folga',
            value:
                rhythm.current_streak === 0
                    ? 'Guardada'
                    : rhythm.grace.available
                      ? 'Disponível'
                      : 'Usada',
        },
    ];

    return (
        <AuthenticatedLayout>
            <Head title="As minhas medalhas" />

            <Breadcrumbs
                items={[
                    { label: 'A minha conta', href: route('dashboard') },
                    { label: 'A minha biblioteca', href: library_url },
                    { label: 'As minhas medalhas' },
                ]}
            />

            <PageHeader
                eyebrow="A minha leitura"
                title="As minhas medalhas"
                description="As medalhas ficam guardadas para sempre. As bloqueadas mostram o que falta para a próxima conquista."
                aside={
                    <Badge>
                        {rhythm.earned_count} de {rhythm.total_medals}
                    </Badge>
                }
            />

            <dl
                aria-label="Resumo do ritmo"
                className="bg-ameixa rounded-card-lg grid grid-cols-2 gap-5 p-6 text-white sm:grid-cols-4 sm:p-7"
            >
                {summary.map((item) => (
                    <div key={item.label} className="flex flex-col-reverse">
                        <dt className="text-sm text-white/80">{item.label}</dt>
                        <dd className="font-display text-2xl font-bold">
                            {item.value}
                        </dd>
                    </div>
                ))}
            </dl>

            {rhythm.medals.length === 0 ? (
                <EmptyState
                    icon={<MedalIcon icon="award" className="h-6 w-6" />}
                    title="Ainda sem medalhas"
                    description="As medalhas aparecem aqui à medida que lês."
                />
            ) : (
                <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 xl:grid-cols-5">
                    {rhythm.medals.map((medal) => (
                        <MedalCard
                            key={medal.code}
                            medal={medal}
                            isNext={medal === nextMedal}
                        />
                    ))}
                </ul>
            )}
        </AuthenticatedLayout>
    );
}
