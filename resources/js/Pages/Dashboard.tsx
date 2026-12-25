import Onboarding from '@/Components/Onboarding';
import RhythmCard from '@/Components/Reading/RhythmCard';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import type { DashboardData } from '@/types/dashboard';
import type { RhythmState } from '@/types/reading';
import { Head, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

type DashboardProps = PageProps<{
    rhythm: RhythmState | null;
    medals_url: string;
    dashboard: DashboardData;
}>;

type BlockState = 'ready' | 'loading' | 'error';

function firstName(name: string): string {
    return name.trim().split(/\s+/)[0] ?? name;
}

function countLabel(value: number, singular: string, plural: string): string {
    return `${value} ${value === 1 ? singular : plural}`;
}

function AccountCard({
    title,
    subtitle,
    badge,
    action,
    state = 'ready',
    errorMessage = 'Não foi possível carregar esta secção.',
    children,
}: {
    title: string;
    subtitle?: string;
    badge?: string;
    action?: ReactNode;
    state?: BlockState;
    errorMessage?: string;
    children: ReactNode;
}) {
    return (
        <section
            className="overflow-hidden rounded-xl border border-[#EFDFC6] bg-[#F9F5E9] shadow-sm"
            aria-busy={state === 'loading'}
            aria-label={title}
        >
            <div className="flex flex-wrap items-start justify-between gap-3 p-5 sm:p-6">
                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <h2 className="font-serif text-xl font-semibold text-[#2A1C13] sm:text-2xl">
                            {title}
                        </h2>
                        {badge !== undefined && (
                            <span className="rounded-full bg-[#EFDFC6] px-2.5 py-1 text-[10px] font-bold text-[#513B2D]">
                                {badge}
                            </span>
                        )}
                    </div>
                    {subtitle !== undefined && (
                        <p className="mt-1 text-sm leading-6 text-[#2A1C13]/65">
                            {subtitle}
                        </p>
                    )}
                </div>
                {action}
            </div>

            {state === 'loading' ? (
                <div
                    className="mx-5 mb-5 h-16 animate-pulse rounded-lg bg-[#EFDFC6] motion-reduce:animate-none sm:mx-6 sm:mb-6"
                    role="status"
                >
                    <span className="sr-only">A carregar…</span>
                </div>
            ) : state === 'error' ? (
                <p
                    role="alert"
                    className="mx-5 mb-5 rounded-lg border border-[#513B2D]/20 bg-[#EFDFC6]/60 px-4 py-3 text-sm text-[#2A1C13] sm:mx-6 sm:mb-6"
                >
                    {errorMessage}
                </p>
            ) : (
                <div className="border-t border-[#EFDFC6] px-5 py-4 sm:px-6 sm:py-5">
                    {children}
                </div>
            )}
        </section>
    );
}

function CardLink({
    href,
    children,
    primary = false,
    native = false,
}: {
    href: string;
    children: ReactNode;
    primary?: boolean;
    native?: boolean;
}) {
    const classes = `lm-press inline-flex min-h-11 items-center justify-center rounded-full px-4 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D] ${
        primary
            ? 'bg-[#513B2D] text-[#F9F5E9] hover:bg-[#2A1C13]'
            : 'border border-[#513B2D] text-[#513B2D] hover:bg-[#EFDFC6]'
    }`;

    // Páginas fora do Inertia (ex.: painel Filament) têm de navegar como
    // âncora normal; um <Link> abriria o HTML no diálogo de erro da Inertia.
    if (native) {
        return (
            <a href={href} className={classes}>
                {children}
            </a>
        );
    }

    return (
        <Link href={href} className={classes}>
            {children}
        </Link>
    );
}

export default function Dashboard({
    auth,
    dashboard,
    medals_url,
    rhythm,
}: DashboardProps) {
    const canAccessPanel =
        auth.user.role === 'admin' || auth.user.role === 'developer';
    const isReader = auth.user.role === 'leitor';

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl leading-tight font-semibold text-[#2A1C13]">
                    A minha conta
                </h2>
            }
        >
            <Head title="A minha conta" />

            <div className="py-6 sm:py-8">
                <div className="lm-enter-stagger mx-auto max-w-5xl space-y-5 px-4 sm:px-6 lg:px-8">
                    <header>
                        <h1 className="font-serif text-3xl leading-tight font-semibold text-[#2A1C13] sm:text-4xl">
                            Olá, {firstName(auth.user.name)}.
                        </h1>
                        <p className="mt-1 text-sm text-[#2A1C13]/65">
                            O teu ritmo e a tua biblioteca.
                        </p>
                    </header>

                    {isReader && (
                        <Onboarding
                            onboardingKey="reader-dashboard"
                            title="Começa por aqui"
                            description="Em quatro passos ficas a conhecer a tua área de leitura, sem pressa."
                            steps={[
                                {
                                    title: 'A minha biblioteca',
                                    description:
                                        'Os livros comprados ficam aqui, com o progresso guardado.',
                                },
                                {
                                    title: 'As minhas notas',
                                    description:
                                        'Selecciona texto no leitor para guardar trechos e notas por página.',
                                },
                                {
                                    title: 'As minhas medalhas',
                                    description:
                                        'Cada página lida conta para a sequência e para as medalhas.',
                                },
                                {
                                    title: 'Os meus cupões',
                                    description:
                                        'Os benefícios para novos lançamentos ficam na tua carteira.',
                                },
                            ]}
                            action={{
                                label: 'Explorar o catálogo',
                                href: dashboard.urls.catalog,
                            }}
                        />
                    )}

                    {isReader && (
                        <>
                            {rhythm !== null ? (
                                <RhythmCard
                                    rhythm={rhythm}
                                    medalsUrl={medals_url}
                                    compact
                                />
                            ) : (
                                <AccountCard
                                    title="O meu ritmo"
                                    state="error"
                                    errorMessage="Não foi possível carregar o teu ritmo. A leitura continua disponível."
                                >
                                    {null}
                                </AccountCard>
                            )}

                            <AccountCard
                                title="A minha biblioteca"
                                subtitle="Continuar a ler e os teus favoritos."
                                badge={countLabel(
                                    dashboard.library_count,
                                    'livro',
                                    'livros',
                                )}
                                action={
                                    <CardLink
                                        href={dashboard.urls.library}
                                        primary
                                    >
                                        Abrir biblioteca
                                    </CardLink>
                                }
                            >
                                {dashboard.continue !== null ? (
                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="text-[10px] font-bold tracking-[0.14em] text-[#513B2D] uppercase">
                                                Continuar a ler
                                            </p>
                                            <p className="mt-1 truncate font-serif text-lg font-semibold text-[#2A1C13]">
                                                {dashboard.continue.title}
                                            </p>
                                            <p className="text-xs text-[#2A1C13]/60">
                                                Página {dashboard.continue.page}{' '}
                                                de {dashboard.continue.total}
                                            </p>
                                        </div>
                                        <CardLink href={dashboard.continue.url}>
                                            Retomar leitura
                                        </CardLink>
                                    </div>
                                ) : (
                                    <p className="text-sm text-[#2A1C13]/65">
                                        Ainda não tens um livro em curso.{' '}
                                        <Link
                                            href={dashboard.urls.catalog}
                                            className="font-semibold text-[#513B2D] underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#513B2D]"
                                        >
                                            Explorar o catálogo
                                        </Link>
                                        .
                                    </p>
                                )}
                            </AccountCard>

                            <div className="grid gap-5 sm:grid-cols-2">
                                <AccountCard
                                    title="As minhas notas"
                                    subtitle="Trechos guardados e notas de página."
                                    badge={countLabel(
                                        dashboard.notes_count,
                                        'nota',
                                        'notas',
                                    )}
                                    action={
                                        <CardLink href={dashboard.urls.notes}>
                                            Abrir notas
                                        </CardLink>
                                    }
                                >
                                    <p className="text-sm text-[#2A1C13]/65">
                                        {dashboard.notes_count === 0
                                            ? 'Ainda não tens notas. Selecciona texto enquanto lês para guardar um trecho.'
                                            : 'As tuas notas ficam na tua conta, privadas e à mão quando quiseres.'}
                                    </p>
                                </AccountCard>

                                <AccountCard
                                    title="As minhas medalhas"
                                    subtitle="O teu percurso de leitura, sem pressa."
                                    badge={`${dashboard.medals_earned} de ${dashboard.medals_total}`}
                                    action={
                                        <CardLink href={dashboard.urls.medals}>
                                            Ver medalhas
                                        </CardLink>
                                    }
                                >
                                    <p className="text-sm text-[#2A1C13]/65">
                                        {dashboard.medals_earned === 0
                                            ? 'Ainda não ganhaste medalhas. Cada página lida conta para o teu ritmo.'
                                            : 'Continua a ler ao teu ritmo para descobrir as seguintes.'}
                                    </p>
                                </AccountCard>
                            </div>

                            <AccountCard
                                title="Os meus cupões"
                                subtitle="Benefícios para os próximos lançamentos."
                                badge={countLabel(
                                    dashboard.coupons_count,
                                    'cupão',
                                    'cupões',
                                )}
                                action={
                                    <CardLink
                                        href={dashboard.urls.coupons}
                                        primary
                                    >
                                        Ver cupões
                                    </CardLink>
                                }
                            >
                                <p className="text-sm text-[#2A1C13]/65">
                                    {dashboard.coupons_count === 0
                                        ? 'Ainda não tens cupões. Continua a ler para desbloquear benefícios em novos lançamentos.'
                                        : 'Tens cupões disponíveis. Consulta os códigos e a validade na tua carteira.'}
                                </p>
                            </AccountCard>
                        </>
                    )}

                    <AccountCard
                        title="Perfil"
                        subtitle="Dados da conta, palavra-passe e verificação do email."
                        action={
                            <CardLink href={dashboard.urls.profile}>
                                Abrir perfil
                            </CardLink>
                        }
                    >
                        <p className="text-sm text-[#2A1C13]/65">
                            Sessão iniciada como {auth.user.email}.
                        </p>
                    </AccountCard>

                    {canAccessPanel && (
                        <AccountCard
                            title="Painel de administração"
                            subtitle="Gestão de Ebooks, compras e conteúdo do site."
                            action={
                                <CardLink
                                    href={dashboard.urls.panel}
                                    primary
                                    native
                                >
                                    Abrir painel
                                </CardLink>
                            }
                        >
                            <p className="text-sm text-[#2A1C13]/65">
                                Área reservada a administradores e developers.
                            </p>
                        </AccountCard>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
