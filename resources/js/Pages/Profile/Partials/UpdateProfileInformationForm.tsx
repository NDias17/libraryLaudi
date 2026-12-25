import FormField from '@/Components/ui/FormField';
import Notice from '@/Components/ui/Notice';
import { Link, useForm, usePage } from '@inertiajs/react';
import { FormEventHandler } from 'react';
import { ProfileSection, SaveActions } from './ProfileSection';

export default function UpdateProfileInformation({
    mustVerifyEmail,
    status,
}: {
    mustVerifyEmail: boolean;
    status?: string;
}) {
    const user = usePage().props.auth.user;

    const { data, setData, patch, errors, processing, recentlySuccessful } =
        useForm({
            name: user.name,
            email: user.email,
        });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        patch(route('profile.update'), { preserveScroll: true });
    };

    return (
        <ProfileSection
            title="Informação do perfil"
            description="Actualiza os dados da tua conta e o endereço de email."
        >
            <form onSubmit={submit} className="space-y-5">
                <FormField
                    id="name"
                    label="Nome"
                    value={data.name}
                    error={errors.name}
                    onChange={(e) => setData('name', e.target.value)}
                    required
                    autoComplete="name"
                />

                <FormField
                    id="email"
                    label="Email"
                    type="email"
                    value={data.email}
                    error={errors.email}
                    onChange={(e) => setData('email', e.target.value)}
                    required
                    autoComplete="username"
                />

                {mustVerifyEmail && user.email_verified_at === null && (
                    <Notice>
                        <p>O teu email ainda não está confirmado.</p>
                        <Link
                            href={route('verification.send')}
                            method="post"
                            as="button"
                            className="lm-link min-h-11 cursor-pointer text-left"
                        >
                            Reenviar o email de confirmação
                        </Link>
                        {status === 'verification-link-sent' && (
                            <p className="text-sucesso">
                                Foi enviada uma nova ligação de confirmação para
                                o teu email.
                            </p>
                        )}
                    </Notice>
                )}

                <SaveActions
                    processing={processing}
                    saved={recentlySuccessful}
                />
            </form>
        </ProfileSection>
    );
}
