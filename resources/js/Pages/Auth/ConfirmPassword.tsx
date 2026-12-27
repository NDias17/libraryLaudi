import AuthIcon from '@/Components/Auth/AuthIcon';
import PrimaryButton from '@/Components/PrimaryButton';
import FormField from '@/Components/ui/FormField';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function ConfirmPassword() {
    const { data, setData, post, processing, errors, reset } = useForm({
        password: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('password.confirm'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <GuestLayout
            variant="dialog"
            title="Confirma a tua palavra-passe"
            description="Para continuares, escreve a tua palavra-passe."
        >
            <Head title="Confirmar palavra-passe" />

            <form onSubmit={submit} className="flex flex-col gap-4">
                <FormField
                    id="password"
                    label="Palavra-passe"
                    type="password"
                    name="password"
                    value={data.password}
                    error={errors.password}
                    autoComplete="current-password"
                    isFocused
                    onChange={(e) => setData('password', e.target.value)}
                />

                <PrimaryButton
                    className="w-full gap-2 px-5"
                    disabled={processing}
                >
                    <AuthIcon name="check" />
                    Confirmar
                </PrimaryButton>
            </form>
        </GuestLayout>
    );
}
