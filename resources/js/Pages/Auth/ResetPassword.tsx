import AuthIcon from '@/Components/Auth/AuthIcon';
import PrimaryButton from '@/Components/PrimaryButton';
import FormField from '@/Components/ui/FormField';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function ResetPassword({
    token,
    email,
}: {
    token: string;
    email: string;
}) {
    const { data, setData, post, processing, errors, reset } = useForm({
        token: token,
        email: email,
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('password.store'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <GuestLayout variant="dialog" title="Definir nova palavra-passe">
            <Head title="Definir nova palavra-passe" />

            <form onSubmit={submit} className="flex flex-col gap-4">
                <FormField
                    id="email"
                    label="Email"
                    type="email"
                    name="email"
                    value={data.email}
                    error={errors.email}
                    autoComplete="username"
                    onChange={(e) => setData('email', e.target.value)}
                />

                <FormField
                    id="password"
                    label="Nova palavra-passe"
                    type="password"
                    name="password"
                    value={data.password}
                    error={errors.password}
                    autoComplete="new-password"
                    isFocused
                    onChange={(e) => setData('password', e.target.value)}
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
                />

                <PrimaryButton
                    className="w-full gap-2 px-5"
                    disabled={processing}
                >
                    <AuthIcon name="check" />
                    Guardar palavra-passe
                </PrimaryButton>
            </form>
        </GuestLayout>
    );
}
