import AuthIcon from '@/Components/Auth/AuthIcon';
import Checkbox from '@/Components/Checkbox';
import PrimaryButton from '@/Components/PrimaryButton';
import FormField from '@/Components/ui/FormField';
import Notice from '@/Components/ui/Notice';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function Login({
    status,
    canResetPassword,
    redirect,
}: {
    status?: string;
    canResetPassword: boolean;
    redirect?: string | null;
}) {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false as boolean,
        redirect: redirect ?? '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    const registerHref = redirect
        ? route('register', { redirect })
        : route('register');

    return (
        <GuestLayout
            title="Entrar"
            icon="login"
            footer={
                <div className="flex flex-wrap items-center justify-between gap-x-4">
                    {canResetPassword && (
                        <Link
                            href={route('password.request')}
                            className="lm-link inline-flex min-h-11 items-center text-sm font-bold"
                        >
                            Esqueceste-te da palavra-passe?
                        </Link>
                    )}
                    <Link
                        href={registerHref}
                        className="lm-link inline-flex min-h-11 items-center text-sm font-bold"
                    >
                        Criar conta
                    </Link>
                </div>
            }
        >
            <Head title="Entrar" />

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

                <FormField
                    id="password"
                    label="Palavra-passe"
                    type="password"
                    name="password"
                    value={data.password}
                    error={errors.password}
                    autoComplete="current-password"
                    onChange={(e) => setData('password', e.target.value)}
                />

                <label className="flex min-h-11 w-fit cursor-pointer items-center gap-2.5">
                    <Checkbox
                        name="remember"
                        checked={data.remember}
                        onChange={(e) => setData('remember', e.target.checked)}
                    />
                    Lembrar-me
                </label>

                <PrimaryButton
                    className="w-full gap-2 px-[18px]"
                    disabled={processing}
                >
                    <AuthIcon name="login" />
                    {processing ? 'A entrar…' : 'Entrar'}
                </PrimaryButton>
            </form>
        </GuestLayout>
    );
}
