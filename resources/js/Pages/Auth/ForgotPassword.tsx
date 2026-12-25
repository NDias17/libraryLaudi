import PrimaryButton from '@/Components/PrimaryButton';
import FormField from '@/Components/ui/FormField';
import Notice from '@/Components/ui/Notice';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function ForgotPassword({ status }: { status?: string }) {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('password.email'));
    };

    return (
        <GuestLayout
            title="Recuperar palavra-passe"
            description="Esqueceste-te da palavra-passe? Indica o teu email e enviamos uma ligação para escolheres uma nova."
            footer={
                <Link href={route('login')} className="lm-link">
                    Voltar a entrar
                </Link>
            }
        >
            <Head title="Recuperar palavra-passe" />

            {status && (
                <Notice tone="success" className="mb-6">
                    {status}
                </Notice>
            )}

            <form onSubmit={submit} className="space-y-5">
                <FormField
                    id="email"
                    label="Email"
                    type="email"
                    name="email"
                    value={data.email}
                    error={errors.email}
                    autoComplete="username"
                    isFocused
                    onChange={(e) => setData('email', e.target.value)}
                />

                <PrimaryButton className="w-full" disabled={processing}>
                    {processing ? 'A enviar…' : 'Enviar ligação de recuperação'}
                </PrimaryButton>
            </form>
        </GuestLayout>
    );
}
