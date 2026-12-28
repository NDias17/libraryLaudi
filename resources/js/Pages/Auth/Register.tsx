import AuthIcon from '@/Components/Auth/AuthIcon';
import PrimaryButton from '@/Components/PrimaryButton';
import FormField from '@/Components/ui/FormField';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function Register({ redirect }: { redirect?: string | null }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        redirect: redirect ?? '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    const loginHref = redirect ? route('login', { redirect }) : route('login');

    return (
        <GuestLayout
            title="Criar conta"
            icon="register"
            footer={
                <Link
                    href={loginHref}
                    className="lm-link inline-flex min-h-11 items-center font-bold"
                >
                    Já tens conta?
                </Link>
            }
        >
            <Head title="Criar conta" />

            <form onSubmit={submit} className="flex flex-col gap-4">
                <FormField
                    id="name"
                    label="Nome"
                    name="name"
                    value={data.name}
                    error={errors.name}
                    autoComplete="name"
                    isFocused
                    onChange={(e) => setData('name', e.target.value)}
                    required
                />

                <FormField
                    id="email"
                    label="Email"
                    type="email"
                    name="email"
                    value={data.email}
                    error={errors.email}
                    autoComplete="username"
                    onChange={(e) => setData('email', e.target.value)}
                    required
                />

                <FormField
                    id="password"
                    label="Palavra-passe"
                    type="password"
                    name="password"
                    value={data.password}
                    error={errors.password}
                    autoComplete="new-password"
                    onChange={(e) => setData('password', e.target.value)}
                    required
                />

                <FormField
                    id="password_confirmation"
                    label="Confirmar palavra-passe"
                    type="password"
                    name="password_confirmation"
                    value={data.password_confirmation}
                    error={errors.password_confirmation}
                    autoComplete="new-password"
                    onChange={(e) =>
                        setData('password_confirmation', e.target.value)
                    }
                    required
                />

                <PrimaryButton
                    className="w-full gap-2 px-[18px]"
                    disabled={processing}
                >
                    <AuthIcon name="register" />
                    {processing ? 'A criar conta…' : 'Criar conta'}
                </PrimaryButton>
            </form>
        </GuestLayout>
    );
}
