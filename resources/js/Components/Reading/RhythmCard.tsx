import MedalIcon from '@/Components/Reading/MedalIcon';
import ReadingProgressBar from '@/Components/Reading/ReadingProgressBar';
import type { RhythmState } from '@/types/reading';
import { Link } from '@inertiajs/react';

interface RhythmCardProps {
    rhythm: RhythmState;
    medalsUrl: string;
}

function pagesTodayLabel(rhythm: RhythmState): string {
    const target = rhythm.pages_target;
    const unit = target === 1 ? 'página' : 'páginas';

    if (rhythm.pages_today > target) {
        return `${target}+ de ${target} ${unit}`;
    }

    return `${rhythm.pages_today} de ${target} ${unit}`;
}

function longestStreakLabel(rhythm: RhythmState): string {
    const value = rhythm.longest_streak;

    return `${value} ${value === 1 ? 'dia' : 'dias'}`;
}

export default function RhythmCard({ rhythm, medalsUrl }: RhythmCardProps) {
    const streakLabel =
        rhythm.current_streak === 1 ? 'dia seguido' : 'dias seguidos';
    const graceLabel = rhythm.grace.visible
        ? rhythm.grace.available
            ? 'Folga disponível.'
            : 'Folga usada.'
        : null;

    return (
        <section
            className="bg-pessego rounded-card-lg text-ameixa flex flex-col gap-3.5 p-6"
            aria-labelledby="rhythm-title"
        >
            <h2
                id="rhythm-title"
                className="font-display text-2xl leading-none font-bold tracking-[-0.01em]"
            >
                O meu ritmo
            </h2>

            <p className="flex items-baseline gap-2.5">
                <span className="font-display text-[72px] leading-none font-bold tracking-[-0.01em]">
                    {rhythm.current_streak}
                </span>
                <strong className="text-base font-bold">{streakLabel}</strong>
            </p>

            <ReadingProgressBar
                value={rhythm.pages_today}
                max={rhythm.pages_target}
                label="Páginas lidas hoje"
                variant="peach"
                className="my-0.5 h-4"
            />

            <p className="text-base leading-6">
                {pagesTodayLabel(rhythm)} hoje. Maior sequência:{' '}
                {longestStreakLabel(rhythm)}.
                {graceLabel !== null && ` ${graceLabel}`}
            </p>

            <Link
                href={medalsUrl}
                className="text-ameixa focus-visible:outline-ameixa inline-flex min-h-11 items-center gap-2 self-start font-bold underline underline-offset-4"
            >
                <MedalIcon icon="award" className="h-[18px] w-[18px]" />
                Ver medalhas
            </Link>
        </section>
    );
}
