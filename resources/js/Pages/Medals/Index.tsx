import EmptyState from '@/Components/ui/EmptyState';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import type { PageProps } from '@/types';
import type { RhythmMedal, RhythmState } from '@/types/reading';
import { Head } from '@inertiajs/react';

type MedalsProps = PageProps<{
    rhythm: RhythmState;
    library_url: string;
}>;

const MEDAL_ORDER = [
    'streak_5',
    'streak_10',
    'streak_20',
    'streak_30',
    'streak_60',
    'streak_100',
    'volume_first_page',
    'volume_first_book',
    'volume_100_pages',
    'volume_500_pages',
];

function earnedDate(value: string | null): string | null {
    if (value === null) {
        return null;
    }

    return new Intl.DateTimeFormat('pt-PT', {
        day: 'numeric',
        month: 'short',
    }).format(new Date(value));
}

function medalStatus(medal: RhythmMedal, isNext: boolean): string {
    if (medal.earned) {
        const acquired = earnedDate(medal.earned_at);

        return acquired !== null ? `Ganha a ${acquired}` : 'Conquistada';
    }

    if (isNext) {
        if (medal.target !== null) {
            return `A seguir: ${medal.current} de ${medal.target}`;
        }

        return 'A seguir';
    }

    return 'Por conquistar';
}

function orderMedals(medals: RhythmMedal[]): RhythmMedal[] {
    return [...medals].sort((left, right) => {
        const leftIndex = MEDAL_ORDER.indexOf(left.code);
        const rightIndex = MEDAL_ORDER.indexOf(right.code);

        return (
            (leftIndex === -1 ? MEDAL_ORDER.length : leftIndex) -
            (rightIndex === -1 ? MEDAL_ORDER.length : rightIndex)
        );
    });
}

function MedalCard({ medal, isNext }: { medal: RhythmMedal; isNext: boolean }) {
    return (
        <li
            className={`rounded-card flex flex-col items-center gap-1.5 p-3.5 text-center ${
                medal.earned ? 'bg-pessego' : 'bg-rubor'
            }`}
        >
            <span
                className={`flex h-14 w-14 items-center justify-center rounded-full ${
                    medal.earned
                        ? 'bg-framboesa text-white'
                        : 'text-secundario bg-white'
                }`}
            >
                <MedalGlyph
                    sequence={medal.type === 'sequencia'}
                    className="h-[18px] w-[18px]"
                />
            </span>
            <strong className="text-sm leading-5 font-bold break-words">
                {medal.name}
            </strong>
            <span className="text-[13px] leading-[1.45] break-words">
                {medalStatus(medal, isNext)}
            </span>
        </li>
    );
}

function MedalGlyph({
    sequence,
    className = '',
}: {
    sequence: boolean;
    className?: string;
}) {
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
            className={`flex-none ${className}`}
        >
            {sequence ? (
                <path d="M12 3c1 4 6 5 6 10a6 6 0 01-12 0c0-2 1-3 2-4 0 2 1 3 2 3 0-3 0-6 2-9z" />
            ) : (
                <path d="M12 6c-3-2-6-2-9-1v13c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1zM12 6v13" />
            )}
        </svg>
    );
}

export default function Index({ rhythm }: MedalsProps) {
    const medals = orderMedals(rhythm.medals);
    const nextMedal = medals.find((medal) => !medal.earned);
    return (
        <AuthenticatedLayout>
            <Head title="As minhas medalhas" />

            <div className="flex flex-col gap-5">
                <h1 className="lm-title-page">As minhas medalhas</h1>

                {medals.length === 0 ? (
                    <EmptyState
                        icon={
                            <MedalGlyph sequence={false} className="h-6 w-6" />
                        }
                        title="Ainda sem medalhas"
                        description="As medalhas aparecem aqui à medida que lês."
                    />
                ) : (
                    <ul className="grid grid-cols-2 items-start gap-3.5 sm:grid-cols-3 lg:grid-cols-5">
                        {medals.map((medal) => (
                            <MedalCard
                                key={medal.code}
                                medal={medal}
                                isNext={medal === nextMedal}
                            />
                        ))}
                    </ul>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
