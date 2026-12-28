import AuthIcon from '@/Components/Auth/AuthIcon';
import PrimaryButton from '@/Components/PrimaryButton';
import Notice from '@/Components/ui/Notice';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function VerifyEmail({ status }: { status?: string }) {
    const { post, processing } = useForm({});

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('verification.send'));
    };

    return (
        <GuestLayout
            title="Confirma o teu email"
            description="Enviámos uma ligação de confirmação para o teu endereço."
            icon="check"
        >
            <Head title="Confirmação de email" />

            {status === 'verification-link-sent' && (
                <Notice tone="success">
                    Foi enviada uma nova ligação de confirmação para o email
                    indicado no registo.
                </Notice>
            )}

            <form onSubmit={submit} className="flex flex-col gap-4">
                <PrimaryButton
                    className="w-full gap-2 px-[18px]"
                    disabled={processing}
                >
                    <AuthIcon name="mail" />
                    {processing ? 'A enviar…' : 'Reenviar email de confirmação'}
                </PrimaryButton>

                <Link
                    href={route('logout')}
                    method="post"
                    as="button"
                    className="lm-auth-logout"
                >
                    <span className="lm-auth-logout-icon">
                        <AuthIcon name="logout" />
                    </span>
                    Terminar sessão
                </Link>
            </form>
        </GuestLayout>
    );
}
