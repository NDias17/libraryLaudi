import AuthIcon from '@/Components/Auth/AuthIcon';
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
            description="Indica o teu email e enviamos uma ligação para definires uma nova."
            icon="mail"
            footer={
                <Link
                    href={route('login')}
                    className="lm-link inline-flex min-h-11 items-center font-bold"
                >
                    Voltar a entrar
                </Link>
            }
        >
            <Head title="Recuperar palavra-passe" />

            {status && <Notice tone="success">{status}</Notice>}

            <form onSubmit={submit} className="flex flex-col gap-4">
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

                <PrimaryButton
                    className="w-full gap-2 px-[18px]"
                    disabled={processing}
                >
                    <AuthIcon name="mail" />
                    {processing ? 'A enviar…' : 'Enviar ligação de recuperação'}
                </PrimaryButton>
            </form>
        </GuestLayout>
    );
}
