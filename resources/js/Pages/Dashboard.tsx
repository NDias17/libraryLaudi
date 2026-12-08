import RhythmCard from '@/Components/Reading/RhythmCard';
import type { PageProps } from '@/types';
import type { RhythmState } from '@/types/reading';
import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

interface ReadingProgressState {
    last_page: number;
    page_count: number;
    percentage: number;
    completed: boolean;
    reader_url: string;
}

interface ContinueReading {
    title: string;
    cover_url: string | null;
    progress: ReadingProgressState;
}

interface AccountUrls {
    library: string;
    catalog: string;
    notes: string;
    medals: string;
    profile: string;
    panel: string;
}

type DashboardProps = PageProps<{
    rhythm: RhythmState | null;
    library: {
        favorites_count: number;
        continue_reading: ContinueReading | null;
    } | null;
    notes_count: number | null;
    urls: AccountUrls;
}>;

const linkClass =
    'inline-flex min-h-11 items-center rounded-full bg-[#513B2D] px-4 text-sm font-semibold text-[#F9F5E9] transition hover:bg-[#3E2D23] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]';

const textLinkClass =
    'inline-flex min-h-11 items-center text-sm font-semibold text-[#513B2D] transition hover:text-[#2A1C13] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]';

function AccountCard({
    title,
    children,
    className = '',
    labelledBy,
}: {
    title: string;
    children: ReactNode;
    className?: string;
    labelledBy: string;
}) {
    return (
        <section
            aria-labelledby={labelledBy}
            className={`flex flex-col rounded-2xl border border-[#EFDFC6] bg-[#F9F5E9] p-5 shadow-sm sm:p-6 ${className}`}
        >
            <h2
                id={labelledBy}
                className="text-[10px] font-bold tracking-[0.16em] text-[#513B2D] uppercase"
            >
                {title}
            </h2>
            {children}
        </section>
    );
}

function firstName(name: string): string {
    return name.trim().split(/\s+/)[0] ?? name;
}

function Unavailable({ label }: { label: string }) {
    return (
        <p className="mt-3 text-sm text-[#2A1C13]/70">
            {label} indisponível agora. O resto da página continua a funcionar.
        </p>
    );
}

export default function Dashboard({
    auth,
    rhythm,
    library,
    notes_count,
    urls,
}: DashboardProps) {
    const isReader = auth.user.role === 'leitor';
    const canAccessPanel =
        auth.user.role === 'admin' || auth.user.role === 'developer';
    const nextMedal = rhythm?.medals.find((medal) => !medal.earned);
    const continueReading = library?.continue_reading ?? null;

    return (
        <>
            <Head title="A minha conta" />

            <div className="min-h-screen bg-[#F9F5E9] text-[#2A1C13]">
                <header className="border-b border-[#EFDFC6] bg-[#F9F5E9]/90 backdrop-blur">
                    <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6">
                        <Link
                            href={route('home')}
                            className="text-lg font-semibold tracking-wide"
                        >
                            Laudi Maison
                        </Link>

                        <nav className="flex items-center gap-2 text-sm sm:gap-3">
                            <Link
                                href={urls.catalog}
                                className="rounded-md px-3 py-2 font-medium text-[#513B2D] transition hover:bg-[#EFDFC6]"
                            >
                                Catálogo
                            </Link>
                            {isReader && (
                                <Link
                                    href={urls.library}
                                    className="rounded-md px-3 py-2 font-medium text-[#513B2D] transition hover:bg-[#EFDFC6]"
                                >
                                    A minha biblioteca
                                </Link>
                            )}
                        </nav>
                    </div>
                </header>

                <main className="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14">
                    <p className="text-xs font-semibold tracking-[0.2em] text-[#513B2D] uppercase">
                        Olá, {firstName(auth.user.name)}
                    </p>
                    <h1 className="mt-3 font-serif text-3xl font-semibold tracking-tight sm:text-5xl">
                        A minha conta
                    </h1>
                    <p className="mt-4 max-w-2xl text-base leading-relaxed text-[#2A1C13]/70 sm:text-lg">
                        {isReader
                            ? 'O teu ritmo, os teus livros e as tuas notas num só lugar.'
                            : 'Aqui tens os teus dados e o acesso ao painel.'}
                    </p>

                    {isReader && rhythm !== null && (
                        <RhythmCard rhythm={rhythm} medalsUrl={urls.medals} />
                    )}

                    {isReader && rhythm === null && (
                        <AccountCard
                            title="O meu ritmo"
                            labelledBy="account-rhythm"
                            className="mt-6"
                        >
                            <Unavailable label="O ritmo" />
                        </AccountCard>
                    )}

                    <div className="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                        {isReader && library === null && (
                            <AccountCard
                                title="A minha biblioteca"
                                labelledBy="account-library"
                                className="md:col-span-2 lg:col-span-3"
                            >
                                <Unavailable label="A biblioteca" />
                                <div className="mt-auto pt-5">
                                    <Link
                                        href={urls.library}
                                        className={textLinkClass}
                                    >
                                        Abrir biblioteca
                                        <span aria-hidden="true"> →</span>
                                    </Link>
                                </div>
                            </AccountCard>
                        )}
                        {isReader && library !== null && (
                            <AccountCard
                                title="A minha biblioteca"
                                labelledBy="account-library"
                                className="md:col-span-2 lg:col-span-3"
                            >
                                {continueReading !== null ? (
                                    <div className="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                        <div className="min-w-0 flex-1">
                                            <p className="text-xs font-semibold text-[#513B2D]">
                                                Continuar a ler
                                            </p>
                                            <p className="mt-1 font-serif text-xl font-semibold">
                                                {continueReading.title}
                                            </p>
                                            <div className="mt-3 h-[3px] w-full rounded-full bg-[#EFDFC6]">
                                                <div
                                                    className="h-full rounded-full bg-[#513B2D]"
                                                    style={{
                                                        width: `${continueReading.progress.percentage}%`,
                                                    }}
                                                />
                                            </div>
                                            <p className="mt-1 text-[11px] text-[#2A1C13]/60">
                                                {continueReading.progress
                                                    .completed
                                                    ? 'Concluído'
                                                    : `${continueReading.progress.percentage}% · p. ${continueReading.progress.last_page} de ${continueReading.progress.page_count}`}
                                            </p>
                                        </div>
                                        <Link
                                            href={
                                                continueReading.progress
                                                    .reader_url
                                            }
                                            className={linkClass}
                                        >
                                            {continueReading.progress.completed
                                                ? 'Reler'
                                                : 'Continuar'}
                                            <span aria-hidden="true"> →</span>
                                        </Link>
                                    </div>
                                ) : (
                                    <p className="mt-3 text-sm text-[#2A1C13]/70">
                                        {library.favorites_count === 0
                                            ? 'Ainda não tens favoritos. Guarda um livro para o encontrares aqui.'
                                            : 'Abre um dos teus favoritos para começar a ler.'}
                                    </p>
                                )}

                                <div className="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[#EFDFC6] pt-4">
                                    <p className="text-sm text-[#2A1C13]/70">
                                        {library.favorites_count === 1
                                            ? '1 favorito'
                                            : `${library.favorites_count} favoritos`}
                                    </p>
                                    <div className="flex flex-wrap gap-2">
                                        {library.favorites_count === 0 && (
                                            <Link
                                                href={urls.catalog}
                                                className={textLinkClass}
                                            >
                                                Explorar catálogo
                                                <span aria-hidden="true">
                                                    {' '}
                                                    →
                                                </span>
                                            </Link>
                                        )}
                                        <Link
                                            href={urls.library}
                                            className={textLinkClass}
                                        >
                                            Ver biblioteca
                                            <span aria-hidden="true"> →</span>
                                        </Link>
                                    </div>
                                </div>
                            </AccountCard>
                        )}

                        {isReader && rhythm !== null && (
                            <AccountCard
                                title="As minhas medalhas"
                                labelledBy="account-medals"
                            >
                                <p className="mt-3 font-serif text-2xl font-semibold">
                                    {rhythm.earned_count === 0
                                        ? 'Ainda sem medalhas'
                                        : `${rhythm.earned_count} de ${rhythm.total_medals}`}
                                </p>
                                <p className="mt-2 text-sm text-[#2A1C13]/70">
                                    {nextMedal === undefined
                                        ? 'Tens todas as medalhas. Continua no teu ritmo.'
                                        : rhythm.earned_count === 0
                                          ? `Primeira medalha: ${nextMedal.name}.`
                                          : `A seguir: ${nextMedal.name}.`}
                                </p>
                                <div className="mt-auto pt-5">
                                    <Link
                                        href={urls.medals}
                                        className={textLinkClass}
                                    >
                                        Ver medalhas
                                        <span aria-hidden="true"> →</span>
                                    </Link>
                                </div>
                            </AccountCard>
                        )}

                        {isReader && rhythm === null && (
                            <AccountCard
                                title="As minhas medalhas"
                                labelledBy="account-medals"
                            >
                                <Unavailable label="A estante de medalhas" />
                                <div className="mt-auto pt-5">
                                    <Link
                                        href={urls.medals}
                                        className={textLinkClass}
                                    >
                                        Ver medalhas
                                        <span aria-hidden="true"> →</span>
                                    </Link>
                                </div>
                            </AccountCard>
                        )}

                        {isReader && notes_count === null && (
                            <AccountCard
                                title="As minhas notas"
                                labelledBy="account-notes"
                            >
                                <Unavailable label="A lista de notas" />
                                <div className="mt-auto pt-5">
                                    <Link
                                        href={urls.notes}
                                        className={textLinkClass}
                                    >
                                        Ver notas
                                        <span aria-hidden="true"> →</span>
                                    </Link>
                                </div>
                            </AccountCard>
                        )}

                        {isReader && notes_count !== null && (
                            <AccountCard
                                title="As minhas notas"
                                labelledBy="account-notes"
                            >
                                <p className="mt-3 font-serif text-2xl font-semibold">
                                    {notes_count === 0
                                        ? 'Ainda sem notas'
                                        : notes_count === 1
                                          ? '1 nota'
                                          : `${notes_count} notas`}
                                </p>
                                <p className="mt-2 text-sm text-[#2A1C13]/70">
                                    {notes_count === 0
                                        ? 'Seleciona um trecho no leitor para deixares uma nota.'
                                        : 'As tuas notas e destaques, agrupados por livro.'}
                                </p>
                                <div className="mt-auto pt-5">
                                    <Link
                                        href={urls.notes}
                                        className={textLinkClass}
                                    >
                                        Ver notas
                                        <span aria-hidden="true"> →</span>
                                    </Link>
                                </div>
                            </AccountCard>
                        )}

                        <AccountCard
                            title="Perfil"
                            labelledBy="account-profile"
                        >
                            <p className="mt-3 font-serif text-xl font-semibold">
                                {auth.user.name}
                            </p>
                            <p className="mt-1 text-sm break-all text-[#2A1C13]/70">
                                {auth.user.email}
                            </p>
                            <div className="mt-auto pt-5">
                                <Link
                                    href={urls.profile}
                                    className={textLinkClass}
                                >
                                    Editar perfil
                                    <span aria-hidden="true"> →</span>
                                </Link>
                            </div>
                        </AccountCard>

                        {canAccessPanel && (
                            <AccountCard
                                title="Painel de administração"
                                labelledBy="account-panel"
                            >
                                <p className="mt-3 text-sm text-[#2A1C13]/70">
                                    Gestão de Ebooks, compras e conteúdo do
                                    site.
                                </p>
                                <div className="mt-auto pt-5">
                                    <Link
                                        href={urls.panel}
                                        className={linkClass}
                                    >
                                        Abrir painel
                                        <span aria-hidden="true"> →</span>
                                    </Link>
                                </div>
                            </AccountCard>
                        )}
                    </div>
                </main>

                <footer className="border-t border-[#EFDFC6]">
                    <div className="mx-auto flex max-w-6xl flex-col gap-1 px-4 py-6 text-sm text-[#2A1C13]/60 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <span>Laudi Maison</span>
                        <span>Os teus livros, no teu ritmo.</span>
                    </div>
                </footer>
            </div>
        </>
    );
}
