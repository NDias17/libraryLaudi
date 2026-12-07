import RhythmCard from '@/Components/Reading/RhythmCard';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import type { RhythmState } from '@/types/reading';
import { Head, Link } from '@inertiajs/react';

type DashboardProps = PageProps<{
    rhythm: RhythmState | null;
    medals_url: string;
}>;

export default function Dashboard({
    auth,
    medals_url,
    rhythm,
}: DashboardProps) {
    const canAccessPanel =
        auth.user.role === 'admin' || auth.user.role === 'developer';

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl leading-tight font-semibold text-gray-800">
                    A minha conta
                </h2>
            }
        >
            <Head title="A minha conta" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="p-6 text-gray-900">
                            Bem-vinda, {auth.user.name}.
                        </div>
                    </div>

                    {auth.user.role === 'leitor' && rhythm !== null && (
                        <RhythmCard
                            rhythm={rhythm}
                            medalsUrl={medals_url}
                            compact
                        />
                    )}

                    {auth.user.role === 'leitor' && (
                        <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                            <div className="flex flex-wrap items-center justify-between gap-4 p-6">
                                <div>
                                    <h3 className="font-semibold text-gray-900">
                                        A minha biblioteca
                                    </h3>
                                    <p className="text-sm text-gray-600">
                                        Os teus livros, favoritos, notas e
                                        medalhas.
                                    </p>
                                </div>
                                <Link
                                    href={route('library.index')}
                                    className="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-gray-700"
                                >
                                    Abrir biblioteca
                                </Link>
                            </div>
                        </div>
                    )}

                    {canAccessPanel && (
                        <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                            <div className="flex flex-wrap items-center justify-between gap-4 p-6">
                                <div>
                                    <h3 className="font-semibold text-gray-900">
                                        Painel de administração
                                    </h3>
                                    <p className="text-sm text-gray-600">
                                        Gestão de Ebooks, compras e conteúdo do
                                        site.
                                    </p>
                                </div>
                                <Link
                                    href="/painel"
                                    className="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-gray-700"
                                >
                                    Abrir painel
                                </Link>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
