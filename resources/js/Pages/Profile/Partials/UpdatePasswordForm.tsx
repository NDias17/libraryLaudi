import FormField from '@/Components/ui/FormField';
import { useForm } from '@inertiajs/react';
import { FormEventHandler, useRef } from 'react';
import { ProfileSection, SaveActions } from './ProfileSection';

export default function UpdatePasswordForm() {
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    const {
        data,
        setData,
        errors,
        put,
        reset,
        processing,
        recentlySuccessful,
    } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const updatePassword: FormEventHandler = (e) => {
        e.preventDefault();

        put(route('password.update'), {
            preserveScroll: true,
            onSuccess: () => reset(),
            onError: (errors) => {
                if (errors.password) {
                    reset('password', 'password_confirmation');
                    passwordInput.current?.focus();
                }

                if (errors.current_password) {
                    reset('current_password');
                    currentPasswordInput.current?.focus();
                }
            },
        });
    };

    return (
        <ProfileSection
            title="Alterar palavra-passe"
            description="Usa uma palavra-passe longa e aleatória para manteres a conta segura."
        >
            <form onSubmit={updatePassword} className="space-y-5">
                <FormField
                    id="current_password"
                    label="Palavra-passe actual"
                    ref={currentPasswordInput}
                    type="password"
                    value={data.current_password}
                    error={errors.current_password}
                    onChange={(e) =>
                        setData('current_password', e.target.value)
                    }
                    autoComplete="current-password"
                />

                <FormField
                    id="password"
                    label="Nova palavra-passe"
                    ref={passwordInput}
                    type="password"
                    value={data.password}
                    error={errors.password}
                    onChange={(e) => setData('password', e.target.value)}
                    autoComplete="new-password"
                />

                <FormField
                    id="password_confirmation"
                    label="Confirmar palavra-passe"
                    type="password"
                    value={data.password_confirmation}
                    error={errors.password_confirmation}
                    onChange={(e) =>
                        setData('password_confirmation', e.target.value)
                    }
                    autoComplete="new-password"
                />

                <SaveActions
                    processing={processing}
                    saved={recentlySuccessful}
                />
            </form>
        </ProfileSection>
    );
}
