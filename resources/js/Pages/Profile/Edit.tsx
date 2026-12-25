import LogoutButton from '@/Components/Account/LogoutButton';
import Breadcrumbs from '@/Components/Breadcrumbs';
import Card from '@/Components/ui/Card';
import PageHeader from '@/Components/ui/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import { Head } from '@inertiajs/react';
import DeleteUserForm from './Partials/DeleteUserForm';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';

export default function Edit({
    mustVerifyEmail,
    status,
}: PageProps<{ mustVerifyEmail: boolean; status?: string }>) {
    return (
        <AuthenticatedLayout>
            <Head title="Perfil" />

            <Breadcrumbs
                items={[
                    { label: 'A minha conta', href: route('dashboard') },
                    { label: 'Perfil' },
                ]}
            />

            <PageHeader
                title="Perfil"
                description="Dados da conta, palavra-passe e verificação do email."
            />

            <Card size="lg" flat className="sm:p-8">
                <UpdateProfileInformationForm
                    mustVerifyEmail={mustVerifyEmail}
                    status={status}
                />
            </Card>

            <Card size="lg" flat className="sm:p-8">
                <UpdatePasswordForm />
            </Card>

            <Card size="lg" flat className="sm:p-8">
                <DeleteUserForm />
            </Card>

            {/* No desktop, a saída está no fundo da barra lateral. */}
            <LogoutButton className="w-full lg:hidden" />
        </AuthenticatedLayout>
    );
}
