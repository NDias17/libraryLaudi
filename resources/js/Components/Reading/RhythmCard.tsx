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
    const earned = medals.filter((medal) => medal.earned).slice(0, 4);
    const next = medals.find((medal) => !medal.earned);
    const chosen = next === undefined ? earned : [...earned, next];

    return chosen.length > 0 ? chosen.slice(0, 5) : medals.slice(0, 5);
}

export default function RhythmCard({
    rhythm,
    medalsUrl,
    compact = false,
}: RhythmCardProps) {
    const remaining = Math.max(0, rhythm.pages_target - rhythm.pages_today);
    const percentage = Math.min(
        100,
        Math.round((rhythm.pages_today / rhythm.pages_target) * 100),
    );
    const medals = stripMedals(rhythm.medals);

    return (
        <section
            className={`rounded-xl border border-[#EFDFC6] bg-[#FDF9ED] p-4 shadow-sm sm:p-5${compact ? '' : 'mt-8'}`}
            aria-labelledby="rhythm-title"
        >
            <div className="flex items-center justify-between gap-3">
                <h2
                    id="rhythm-title"
                    className="text-[10px] font-bold tracking-[0.16em] text-[#8A6A3A] uppercase"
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

            <div className="mt-4">
                <div className="flex items-baseline justify-between gap-3 text-[11px] font-semibold">
                    <span className="text-[#2A1C13]/70">Hoje</span>
                    <span className="text-[#513B2D]">
                        {rhythm.pages_today} de {rhythm.pages_target} páginas
                    </span>
                </div>
                <div
                    className="mt-2 h-[3px] overflow-hidden rounded-full bg-[#EFDFC6]"
                    role="progressbar"
                    aria-valuemin={0}
                    aria-valuemax={rhythm.pages_target}
                    aria-valuenow={rhythm.pages_today}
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
                            {rhythm.current_streak === 0
                                ? 'Quando a sequência começar, há um dia de pausa por semana.'
                                : rhythm.grace.available
                                  ? 'Um dia de pausa não quebra a sequência.'
                                  : 'Usada esta semana. A sequência continua.'}
                        </p>
                    </div>
                    <span
                        className={`shrink-0 rounded-full px-2.5 py-1 text-[8px] font-bold ${
                            rhythm.current_streak === 0
                                ? 'bg-[#EFDFC6] text-[#513B2D]'
                                : rhythm.grace.available
                                  ? 'bg-[#513B2D] text-[#F9F5E9]'
                                  : 'border border-[#513B2D]/25 bg-[#EFDFC6] text-[#513B2D]'
                        }`}
                    >
                        {rhythm.current_streak === 0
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
