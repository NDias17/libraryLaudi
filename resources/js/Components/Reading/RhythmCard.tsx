import MedalIcon from '@/Components/Reading/MedalIcon';
import type { RhythmMedal, RhythmState } from '@/types/reading';
import { Link } from '@inertiajs/react';
import '../../../css/streak.css';

interface RhythmCardProps {
    rhythm: RhythmState;
    medalsUrl: string;
    compact?: boolean;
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

export default function RhythmCard({
    rhythm,
    medalsUrl,
    compact = false,
}: RhythmCardProps) {
    const remaining = Math.max(0, rhythm.pages_target - rhythm.pages_today);
    const shownPagesToday = Math.min(
        rhythm.pages_today,
        rhythm.pages_target,
    );
    const percentage = Math.min(
        100,
        Math.round((shownPagesToday / rhythm.pages_target) * 100),
    );
    const medals = stripMedals(rhythm.medals);
    const usedDay = graceDay(rhythm.grace.used_week);
    const hasStreak = rhythm.current_streak > 0;

    return (
        <section
            className={`rounded-xl border border-[#EFDFC6] bg-[#F9F5E9] p-4 shadow-sm sm:p-5${compact ? '' : 'mt-8'}`}
            aria-labelledby="rhythm-title"
        >
            <div className="flex items-center justify-between gap-3">
                <h2
                    id="rhythm-title"
                    className="text-[10px] font-bold tracking-[0.16em] text-[#513B2D] uppercase"
                >
                    O meu ritmo
                </h2>
                <Link
                    href={medalsUrl}
                    className="inline-flex min-h-11 items-center gap-1 text-[11px] font-semibold text-[#513B2D] hover:text-[#2A1C13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                >
                    Ver medalhas <span aria-hidden="true">→</span>
                </Link>
            </div>

            {hasStreak ? (
                <div className="mt-2 flex items-end justify-between gap-4">
                    <div className="flex items-end gap-2">
                        <span className="font-serif text-5xl leading-[0.95] font-semibold tracking-tight">
                            {rhythm.current_streak}
                        </span>
                        <span className="pb-1 text-[11px] leading-4 font-semibold text-[#2A1C13]/70">
                            <strong className="block text-xs text-[#2A1C13]">
                                dias
                            </strong>
                            seguidos
                        </span>
                    </div>
                    <div className="pb-1 text-right">
                        <span className="block text-[8px] font-bold tracking-[0.14em] text-[#2A1C13]/55 uppercase">
                            Maior
                        </span>
                        <strong className="font-serif text-lg font-semibold">
                            {rhythm.longest_streak} dias
                        </strong>
                    </div>
                </div>
            ) : (
                <div className="mt-3 flex items-center justify-between gap-3">
                    <div className="flex min-w-0 items-center gap-3">
                        <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-dashed border-[#513B2D]/40 text-[#2A1C13]/55">
                            <MedalIcon icon="seal" className="h-5 w-5" />
                        </span>
                        <div className="min-w-0">
                            <p className="font-serif text-lg leading-tight font-semibold">
                                Ainda sem sequência
                            </p>
                            <p className="mt-0.5 text-[10px] leading-4 text-[#2A1C13]/60">
                                Lê {rhythm.pages_target} páginas num dia para
                                começar a sequência.
                            </p>
                        </div>
                    </div>
                    <div className="shrink-0 text-right">
                        <span className="block text-[8px] font-bold tracking-[0.14em] text-[#2A1C13]/55 uppercase">
                            Maior
                        </span>
                        <strong className="font-serif text-lg font-semibold">
                            —
                        </strong>
                    </div>
                </div>
            )}

            <div className="mt-4">
                <div className="flex items-baseline justify-between gap-3 text-[11px] font-semibold">
                    <span className="text-[#2A1C13]/70">Hoje</span>
                    <span className="text-[#513B2D]">
                        {pagesTodayLabel(rhythm)}
                    </span>
                </div>
                <div
                    className="mt-2 h-[3px] overflow-hidden rounded-full bg-[#EFDFC6]"
                    role="progressbar"
                    aria-valuemin={0}
                    aria-valuemax={rhythm.pages_target}
                    aria-valuenow={shownPagesToday}
                    aria-label="Páginas lidas hoje"
                >
                    <div
                        className="h-full rounded-full bg-[#513B2D]"
                        style={{ width: `${percentage}%` }}
                    />
                </div>
                <p className="mt-2 text-[10px] leading-4 text-[#2A1C13]/60">
                    {rhythm.today_counts ? (
                        'Hoje já conta para a sequência.'
                    ) : (
                        <>
                            {remaining === 1
                                ? 'Falta 1 página para o dia contar.'
                                : `Faltam ${remaining} páginas para o dia contar.`}
                        </>
                    )}
                </p>
            </div>

            {rhythm.grace.visible && (
                <div className="mt-4 flex items-center gap-3 border-t border-[#513B2D]/10 pt-4">
                    <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#EFDFC6] text-[#513B2D]">
                        <MedalIcon icon="seal" className="h-4 w-4" />
                    </span>
                    <div className="min-w-0 flex-1">
                        <p className="text-[11px] font-semibold">
                            Folga desta semana
                        </p>
                        <p className="text-[9px] leading-4 text-[#2A1C13]/60">
                            {!hasStreak
                                ? 'Quando a sequência começar, há um dia de pausa por semana.'
                                : rhythm.grace.available
                                  ? 'Um dia de pausa não quebra a sequência.'
                                  : `Usada${usedDay !== null ? ` na ${usedDay}` : ' esta semana'}. A sequência continua.`}
                        </p>
                    </div>
                    <span
                        className={`shrink-0 rounded-full px-2.5 py-1 text-[8px] font-bold ${
                            !hasStreak
                                ? 'bg-[#EFDFC6] text-[#513B2D]'
                                : rhythm.grace.available
                                  ? 'bg-[#513B2D] text-[#F9F5E9]'
                                  : 'border border-[#513B2D]/25 bg-[#EFDFC6] text-[#513B2D]'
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
                <div className="mt-4 flex gap-2 border-t border-[#513B2D]/10 pt-4">
                    {medals.map((medal) => (
                        <div
                            key={medal.code}
                            className="w-[58px] text-center text-[8px] leading-[10px] font-semibold text-[#2A1C13]/65"
                        >
                            <span
                                className={`mx-auto mb-1 flex h-9 w-9 items-center justify-center rounded-full ${
                                    medal.earned
                                        ? 'bg-[#513B2D] text-[#F9F5E9] shadow-[inset_0_0_0_3px_rgba(249,245,233,0.16)]'
                                        : medal ===
                                            medals.find((item) => !item.earned)
                                          ? 'border border-[#513B2D] bg-[#EFDFC6]/60 text-[#513B2D]'
                                          : 'border border-dashed border-[#513B2D]/35 text-[#2A1C13]/50'
                                }`}
                            >
                                <MedalIcon
                                    icon={medal.icon}
                                    className="h-4 w-4"
                                />
                            </span>
                            {medal.name}
                        </div>
                    ))}
                </div>
            )}
        </section>
    );
}
