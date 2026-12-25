import Onboarding from '@/Components/Onboarding';
import ReadingProgressBar from '@/Components/Reading/ReadingProgressBar';
import RhythmCard from '@/Components/Reading/RhythmCard';
import Badge from '@/Components/ui/Badge';
import Notice from '@/Components/ui/Notice';
import PageHeader from '@/Components/ui/PageHeader';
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

function firstName(name: string): string {
    return name.trim().split(/\s+/)[0] ?? name;
}

function countLabel(value: number, singular: string, plural: string): string {
    return `${value} ${value === 1 ? singular : plural}`;
}

function AccountCard({
    title,
    badge,
    action,
    className = '',
    children,
}: {
    title: string;
    badge?: string;
    action: ReactNode;
    className?: string;
    children: ReactNode;
}) {
    return (
        <section
            aria-label={title}
            className={`lm-card lm-card-lg lm-card-flat flex flex-col sm:p-7 ${className}`}
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 className="font-display text-xl font-bold">{title}</h2>
                {badge !== undefined && <Badge>{badge}</Badge>}
            </div>
            <div className="lm-muted mt-3 mb-6 text-sm leading-6">
                {children}
            </div>
            <div className="mt-auto">{action}</div>
        </section>
    );
}

export default function Dashboard({
    auth,
    dashboard,
    medals_url,
    rhythm,
}: DashboardProps) {
    const isReader = auth.user.role === 'leitor';
    const { urls } = dashboard;

    return (
        <AuthenticatedLayout>
            <Head title="A minha conta" />

            <PageHeader
                title={`Olá, ${firstName(auth.user.name)}.`}
                description={
                    isReader ? 'O teu ritmo e a tua biblioteca.' : undefined
                }
            />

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
                        href: urls.catalog,
                    }}
                />
            )}

            {isReader && (
                <>
                    <div className="grid grid-cols-1 items-stretch gap-5 xl:grid-cols-2">
                        {rhythm !== null ? (
                            <RhythmCard
                                rhythm={rhythm}
                                medalsUrl={medals_url}
                            />
                        ) : (
                            <Notice tone="error">
                                Não foi possível carregar o teu ritmo. A leitura
                                continua disponível.
                            </Notice>
                        )}

                        <AccountCard
                            title="A minha biblioteca"
                            badge={countLabel(
                                dashboard.library_count,
                                'favorito',
                                'favoritos',
                            )}
                            action={
                                <div className="flex flex-wrap gap-3">
                                    {dashboard.continue !== null && (
                                        <Link
                                            href={dashboard.continue.url}
                                            className="lm-btn lm-btn-primary"
                                        >
                                            Retomar leitura
                                        </Link>
                                    )}
                                    <Link
                                        href={urls.library}
                                        className="lm-btn lm-btn-secondary"
                                    >
                                        Abrir biblioteca
                                    </Link>
                                </div>
                            }
                        >
                            {dashboard.continue !== null ? (
                                <>
                                    <p>Continuar a ler</p>
                                    <p className="lm-title-section mt-1 break-words">
                                        {dashboard.continue.title}
                                    </p>
                                    <ReadingProgressBar
                                        value={dashboard.continue.page}
                                        max={dashboard.continue.total}
                                        label={`Progresso em ${dashboard.continue.title}`}
                                        className="mt-5"
                                    />
                                    <p className="mt-2">
                                        Página {dashboard.continue.page} de{' '}
                                        {dashboard.continue.total}
                                    </p>
                                </>
                            ) : (
                                <p>
                                    Ainda não tens um livro em curso.{' '}
                                    <Link
                                        href={urls.catalog}
                                        className="lm-link"
                                    >
                                        Explorar o catálogo
                                    </Link>
                                    .
                                </p>
                            )}
                        </AccountCard>
                    </div>

                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                        <AccountCard
                            title="As minhas notas"
                            badge={countLabel(
                                dashboard.notes_count,
                                'nota',
                                'notas',
                            )}
                            action={
                                <Link
                                    href={urls.notes}
                                    className="lm-btn lm-btn-soft lm-btn-sm"
                                >
                                    Abrir notas
                                </Link>
                            }
                        >
                            {dashboard.notes_count === 0
                                ? 'Ainda não tens notas. Selecciona texto enquanto lês para guardar um trecho.'
                                : 'Privadas e à mão quando quiseres.'}
                        </AccountCard>

                        <AccountCard
                            title="As minhas medalhas"
                            badge={`${dashboard.medals_earned} de ${dashboard.medals_total}`}
                            action={
                                <Link
                                    href={urls.medals}
                                    className="lm-btn lm-btn-soft lm-btn-sm"
                                >
                                    Ver medalhas
                                </Link>
                            }
                        >
                            {dashboard.medals_earned === 0
                                ? 'Ainda não ganhaste medalhas. Cada página lida conta para o teu ritmo.'
                                : 'Continua a ler ao teu ritmo para descobrir as seguintes.'}
                        </AccountCard>

                        <AccountCard
                            title="Os meus cupões"
                            badge={countLabel(
                                dashboard.coupons_count,
                                'cupão',
                                'cupões',
                            )}
                            className="md:max-xl:col-span-2"
                            action={
                                <Link
                                    href={urls.coupons}
                                    className="lm-btn lm-btn-soft lm-btn-sm"
                                >
                                    Ver cupões
                                </Link>
                            }
                        >
                            {dashboard.coupons_count === 0
                                ? 'Ainda não tens cupões. Continua a ler para desbloquear benefícios em novos lançamentos.'
                                : 'Tens cupões disponíveis. Consulta os códigos e a validade.'}
                        </AccountCard>
                    </div>
                </>
            )}

            {!isReader && (
                <AccountCard
                    title="Painel de administração"
                    action={
                        // O painel é Filament, fora do Inertia: âncora nativa.
                        <a href={urls.panel} className="lm-btn lm-btn-primary">
                            Abrir painel
                        </a>
                    }
                >
                    Gestão de Ebooks, compras e conteúdo do site.
                </AccountCard>
            )}

            <AccountCard
                title="Perfil"
                action={
                    <Link
                        href={urls.profile}
                        className="lm-btn lm-btn-secondary lm-btn-sm"
                    >
                        Abrir perfil
                    </Link>
                }
            >
                <span className="break-words">
                    Sessão iniciada como {auth.user.email}.
                </span>
            </AccountCard>
        </AuthenticatedLayout>
    );
}
