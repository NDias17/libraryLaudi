import Breadcrumbs from '@/Components/Breadcrumbs';
import FlashToast from '@/Components/FlashToast';
import MedalIcon from '@/Components/Reading/MedalIcon';
import type { PageProps } from '@/types';
import type { RhythmState } from '@/types/reading';
import { Head, Link } from '@inertiajs/react';
import '../../../css/streak.css';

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

export default function Index({ library_url, rhythm }: MedalsProps) {
    return (
        <>
            <Head title="As minhas medalhas" />

            <div className="min-h-screen bg-[#F9F5E9] text-[#2A1C13]">
                <FlashToast />

                <header className="border-b border-[#EFDFC6] bg-[#F9F5E9]/90 backdrop-blur">
                    <div className="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-4 sm:px-6">
                        <Link
                            href={library_url}
                            className="inline-flex min-h-11 items-center gap-2 rounded-full px-2 text-sm font-semibold text-[#513B2D]"
                        >
                            <span aria-hidden="true">←</span>A minha biblioteca
                        </Link>
                        <span className="text-sm font-semibold text-[#513B2D]">
                            {rhythm.earned_count}/{rhythm.total_medals}
                        </span>
                    </div>
                </header>

                <main className="lm-enter-stagger mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14">
                    <Breadcrumbs
                        className="mb-6"
                        items={[
                            {
                                label: 'A minha conta',
                                href: route('dashboard'),
                            },
                            { label: 'A minha biblioteca', href: library_url },
                            { label: 'As minhas medalhas' },
                        ]}
                    />

                    <p className="text-[10px] font-bold tracking-[0.18em] text-[#513B2D] uppercase">
                        A minha leitura
                    </p>
                    <h1 className="mt-2 font-serif text-3xl font-semibold tracking-tight sm:text-5xl">
                        As minhas medalhas
                    </h1>
                    <p className="mt-3 max-w-2xl text-base leading-7 text-[#2A1C13]/70">
                        As medalhas ficam guardadas para sempre. As bloqueadas
                        mostram o que falta para a próxima conquista.
                    </p>

                    <section
                        className="mt-8 flex flex-wrap items-center gap-6 rounded-xl border border-[#EFDFC6] bg-[#F9F5E9] px-5 py-4"
                        aria-label="Resumo do ritmo"
                    >
                        <div>
                            <span className="font-serif text-3xl font-semibold">
                                {rhythm.current_streak > 0
                                    ? rhythm.current_streak
                                    : '—'}
                            </span>
                            <span className="ml-2 text-[9px] font-bold tracking-[0.1em] text-[#2A1C13]/55 uppercase">
                                {rhythm.current_streak > 0
                                    ? 'dias seguidos'
                                    : 'ainda sem sequência'}
                            </span>
                        </div>
                        <dl className="ml-auto flex gap-6 text-right">
                            <div>
                                <dt className="text-[8px] font-bold tracking-[0.08em] text-[#2A1C13]/55 uppercase">
                                    Maior
                                </dt>
                                <dd className="font-serif text-base font-semibold">
                                    {rhythm.longest_streak}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-[8px] font-bold tracking-[0.08em] text-[#2A1C13]/55 uppercase">
                                    Páginas
                                </dt>
                                <dd className="font-serif text-base font-semibold">
                                    {rhythm.total_pages}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-[8px] font-bold tracking-[0.08em] text-[#2A1C13]/55 uppercase">
                                    Folga
                                </dt>
                                <dd className="font-serif text-base font-semibold">
                                    {rhythm.current_streak === 0
                                        ? 'Guardada'
                                        : rhythm.grace.available
                                          ? 'Disponível'
                                          : 'Usada'}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    {rhythm.medals.length === 0 ? (
                        <p className="mt-10 rounded-xl border border-dashed border-[#513B2D]/25 bg-[#EFDFC6]/40 px-6 py-12 text-center text-sm text-[#2A1C13]/65">
                            As medalhas aparecem aqui à medida que lês.
                        </p>
                    ) : (
                        <ul className="mt-8 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5">
                            {rhythm.medals.map((medal) => {
                                const acquired = earnedDate(medal.earned_at);
                                const percentage =
                                    medal.target === null || medal.target === 0
                                        ? medal.earned
                                            ? 100
                                            : 0
                                        : Math.min(
                                              100,
                                              Math.round(
                                                  (medal.current /
                                                      medal.target) *
                                                      100,
                                              ),
                                          );

                                return (
                                    <li
                                        key={medal.code}
                                        className={`relative rounded-xl border px-2 py-3 text-center ${
                                            medal.earned
                                                ? 'border-[#EFDFC6] bg-[#EFDFC6]/45'
                                                : medal ===
                                                    rhythm.medals.find(
                                                        (item) => !item.earned,
                                                    )
                                                  ? 'border-[#513B2D]/35 bg-[#EFDFC6]/65'
                                                  : 'border-[#EFDFC6] bg-[#F9F5E9]'
                                        }`}
                                    >
                                        {medal ===
                                            rhythm.medals.find(
                                                (item) => !item.earned,
                                            ) && (
                                            <span className="absolute top-2 right-2 rounded-full bg-[#513B2D] px-1.5 py-0.5 text-[6.5px] font-bold tracking-[0.06em] text-[#F9F5E9] uppercase">
                                                A seguir
                                            </span>
                                        )}
                                        <span
                                            className={`mx-auto flex h-9 w-9 items-center justify-center rounded-full ${
                                                medal.earned
                                                    ? 'bg-[#513B2D] text-[#F9F5E9] shadow-[inset_0_0_0_2px_rgba(249,245,233,0.16)]'
                                                    : 'border border-dashed border-[#513B2D]/35 text-[#2A1C13]/50'
                                            }`}
                                        >
                                            <MedalIcon
                                                icon={medal.icon}
                                                className="h-4 w-4"
                                            />
                                        </span>
                                        <p className="mt-2 font-serif text-[11px] leading-4 font-semibold">
                                            {medal.name}
                                        </p>
                                        <p className="mt-1 text-[7.5px] leading-3 text-[#2A1C13]/55">
                                            {medal.earned
                                                ? acquired
                                                    ? `Ganha a ${acquired}`
                                                    : 'Conquistada'
                                                : medal.target === null
                                                  ? 'Ainda por conquistar'
                                                  : `${medal.current} de ${medal.target} ${medal.type === 'sequencia' ? 'dias' : 'páginas'}`}
                                        </p>
                                        {!medal.earned &&
                                            medal.target !== null && (
                                                <div className="mt-2 h-0.5 overflow-hidden rounded-full bg-[#513B2D]/15">
                                                    <div
                                                        className="h-full bg-[#513B2D]"
                                                        style={{
                                                            width: `${percentage}%`,
                                                        }}
                                                    />
                                                </div>
                                            )}
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </main>
            </div>
        </>
    );
}
