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
            footer={
                <>
                    Ainda não tens conta?{' '}
                    <Link href={registerHref} className="lm-link">
                        Criar conta
                    </Link>
                </>
            }
        >
            <Head title="Entrar" />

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

                <div className="flex flex-wrap items-center justify-between gap-x-4">
                    <label className="flex min-h-11 items-center gap-2.5 text-sm font-medium">
                        <Checkbox
                            name="remember"
                            checked={data.remember}
                            onChange={(e) =>
                                setData('remember', e.target.checked)
                            }
                        />
                        Lembrar-me
                    </label>

                    {canResetPassword && (
                        <Link
                            href={route('password.request')}
                            className="lm-link inline-flex min-h-11 items-center text-sm"
                        >
                            Esqueceste-te da palavra-passe?
                        </Link>
                    )}
                </div>

                <PrimaryButton className="w-full" disabled={processing}>
                    {processing ? 'A entrar…' : 'Entrar'}
                </PrimaryButton>
            </form>
        </GuestLayout>
    );
}
