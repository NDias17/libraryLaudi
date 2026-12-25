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
            description="Obrigado por criares conta. Confirma o teu email através da ligação que acabámos de enviar. Se não a recebeste, podemos enviar outra."
        >
            <Head title="Confirmação de email" />

            {status === 'verification-link-sent' && (
                <Notice tone="success" className="mb-6">
                    Foi enviada uma nova ligação de confirmação para o email
                    indicado no registo.
                </Notice>
            )}

            <form onSubmit={submit} className="space-y-3">
                <PrimaryButton className="w-full" disabled={processing}>
                    {processing ? 'A enviar…' : 'Reenviar email de confirmação'}
                </PrimaryButton>

                <Link
                    href={route('logout')}
                    method="post"
                    as="button"
                    className="lm-btn lm-btn-ghost w-full"
                >
                    Terminar sessão
                </Link>
            </form>
        </GuestLayout>
    );
}
