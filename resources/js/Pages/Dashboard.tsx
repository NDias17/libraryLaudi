import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import { Head } from '@inertiajs/react';

export default function Dashboard({ auth }: PageProps) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl leading-tight font-semibold text-gray-800">
                    A minha conta
                </h2>
            }
        >
            <Head title="A minha conta" />

            <div className="py-12">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <div className="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                        <div className="p-6 text-gray-900">
                            Bem-vinda, {auth.user.name}. A tua área de leitura
                            será construída nos próximos marcos.
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
