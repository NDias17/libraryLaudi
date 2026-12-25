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
            title="Confirmar palavra-passe"
            description="Esta é uma área segura. Confirma a tua palavra-passe antes de continuar."
        >
            <Head title="Confirmar palavra-passe" />

            <form onSubmit={submit} className="space-y-5">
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

                <PrimaryButton className="w-full" disabled={processing}>
                    Confirmar
                </PrimaryButton>
            </form>
        </GuestLayout>
    );
}
