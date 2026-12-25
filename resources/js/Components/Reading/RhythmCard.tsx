import MedalIcon from '@/Components/Reading/MedalIcon';
import ReadingProgressBar from '@/Components/Reading/ReadingProgressBar';
import type { RhythmMedal, RhythmState } from '@/types/reading';
import { Link } from '@inertiajs/react';

interface RhythmCardProps {
    rhythm: RhythmState;
    medalsUrl: string;
}

function stripMedals(medals: RhythmMedal[]): RhythmMedal[] {
    const earned = medals.filter((medal) => medal.earned);
    const next = medals.find((medal) => !medal.earned);
    const chosen = new Set(earned.slice(0, next === undefined ? 5 : 4));

    if (next !== undefined) {
        chosen.add(next);
    }

    // Mantém a próxima medalha na sua posição natural (e não no fim da
    // faixa, depois das medalhas de volume). Ver #104, ecrã 1.
    const ordered = medals.filter((medal) => chosen.has(medal));

    return (ordered.length > 0 ? ordered : medals).slice(0, 5);
}

function pagesTodayLabel(rhythm: RhythmState): string {
    if (rhythm.pages_today > rhythm.pages_target) {
        return `${rhythm.pages_target}+ de ${rhythm.pages_target} páginas`;
    }

    return `${rhythm.pages_today} de ${rhythm.pages_target} páginas`;
}

function graceDay(value: string | null): string | null {
    if (value === null) {
        return null;
    }

    const date = new Date(`${value}T12:00:00`);

    if (Number.isNaN(date.getTime())) {
        return null;
    }

    return new Intl.DateTimeFormat('pt-PT', { weekday: 'long' }).format(date);
}

export default function RhythmCard({ rhythm, medalsUrl }: RhythmCardProps) {
    const remaining = Math.max(0, rhythm.pages_target - rhythm.pages_today);
    const medals = stripMedals(rhythm.medals);
    const nextMedal = medals.find((medal) => !medal.earned);
    const usedDay = graceDay(rhythm.grace.used_week);
    const hasStreak = rhythm.current_streak > 0;

    return (
        <section
            className="bg-ameixa rounded-card-lg p-5 text-white sm:p-7"
            aria-labelledby="rhythm-title"
        >
            <div className="flex items-center justify-between gap-3">
                <h2
                    id="rhythm-title"
                    className="font-display text-xl font-bold"
                >
                    O meu ritmo
                </h2>
                <Link
                    href={medalsUrl}
                    className="hover:text-pessego inline-flex min-h-11 items-center text-sm font-semibold text-white underline underline-offset-4 focus-visible:outline-white"
                >
                    Ver medalhas
                </Link>
            </div>

            <div className="mt-3 flex items-end justify-between gap-4">
                {hasStreak ? (
                    <p className="flex items-end gap-3">
                        <span className="font-display text-pessego text-6xl leading-[0.85] font-bold">
                            {rhythm.current_streak}
                        </span>
                        <span className="text-sm leading-5 font-semibold">
                            {rhythm.current_streak === 1
                                ? 'dia seguido'
                                : 'dias seguidos'}
                        </span>
                    </p>
                ) : (
                    <div className="min-w-0">
                        <p className="font-display text-lg font-bold">
                            Ainda sem sequência
                        </p>
                        <p className="mt-1 text-sm leading-6 text-white/80">
                            Lê {rhythm.pages_target} páginas num dia para
                            começar a sequência.
                        </p>
                    </div>
                )}
                <p className="shrink-0 text-right text-sm text-white/80">
                    Maior
                    <strong className="block text-base text-white">
                        {rhythm.longest_streak > 0
                            ? `${rhythm.longest_streak} ${rhythm.longest_streak === 1 ? 'dia' : 'dias'}`
                            : '—'}
                    </strong>
                </p>
            </div>

            <div className="mt-6">
                <div className="flex items-baseline justify-between gap-3 text-sm font-semibold">
                    <span>Hoje</span>
                    <span>{pagesTodayLabel(rhythm)}</span>
                </div>
                <ReadingProgressBar
                    value={rhythm.pages_today}
                    max={rhythm.pages_target}
                    label="Páginas lidas hoje"
                    onDark
                    className="mt-2"
                />
                <p className="mt-2 text-sm text-white/80">
                    {rhythm.today_counts
                        ? 'Hoje já conta para a sequência.'
                        : remaining === 1
                          ? 'Falta 1 página para o dia contar.'
                          : `Faltam ${remaining} páginas para o dia contar.`}
                </p>
            </div>

            {rhythm.grace.visible && (
                <div className="mt-5 flex items-center justify-between gap-4 border-t border-white/20 pt-5">
                    <div className="min-w-0">
                        <p className="text-sm font-semibold">
                            Folga desta semana
                        </p>
                        <p className="mt-0.5 text-sm leading-6 text-white/80">
                            {!hasStreak
                                ? 'Quando a sequência começar, há um dia de pausa por semana.'
                                : rhythm.grace.available
                                  ? 'Um dia de pausa não quebra a sequência.'
                                  : `Usada${usedDay !== null ? ` na ${usedDay}` : ' esta semana'}. A sequência continua.`}
                        </p>
                    </div>
                    <span
                        className={`lm-badge ${
                            hasStreak && rhythm.grace.available
                                ? 'lm-badge-accent'
                                : 'lm-badge-soft'
                        }`}
                    >
                        {!hasStreak
                            ? 'Guardada'
                            : rhythm.grace.available
                              ? 'Disponível'
                              : 'Usada'}
                    </span>
                </div>
            )}

            {medals.length > 0 && (
                <ul className="mt-5 flex flex-wrap gap-x-3 gap-y-4 border-t border-white/20 pt-5">
                    {medals.map((medal) => (
                        <li
                            key={medal.code}
                            className="w-20 text-center text-xs leading-4 font-medium"
                        >
                            <span
                                className={`mx-auto mb-2 flex h-11 w-11 items-center justify-center rounded-full ${
                                    medal.earned
                                        ? 'bg-pessego text-ameixa'
                                        : medal === nextMedal
                                          ? 'border-pessego text-pessego border-2'
                                          : 'border border-dashed border-white/50 text-white/80'
                                }`}
                            >
                                <MedalIcon
                                    icon={medal.icon}
                                    className="h-5 w-5"
                                />
                            </span>
                            {medal.name}
                            <span className="sr-only">
                                {medal.earned
                                    ? ' (conquistada)'
                                    : ' (por conquistar)'}
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
