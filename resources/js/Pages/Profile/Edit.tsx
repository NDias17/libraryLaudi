import Modal from '@/Components/Modal';
import FormField from '@/Components/ui/FormField';
import Notice from '@/Components/ui/Notice';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import { DialogTitle } from '@headlessui/react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { FormEventHandler, ReactNode, useRef, useState } from 'react';

export default function Edit({
    mustVerifyEmail,
    status,
}: PageProps<{ mustVerifyEmail: boolean; status?: string }>) {
    return (
        <AuthenticatedLayout>
            <Head title="Perfil" />

            <div className="flex flex-col gap-5">
                <h1 className="lm-title-page">Perfil</h1>

                <div className="grid grid-cols-1 items-start gap-3.5 md:grid-cols-2">
                    <ProfileInformationCard
                        mustVerifyEmail={mustVerifyEmail}
                        status={status}
                    />
                    <UpdatePasswordCard />
                    <DeleteAccountCard />
                </div>

                <LogoutLink className="lg:hidden" />
            </div>
        </AuthenticatedLayout>
    );
}

function ProfileCard({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <section className="rounded-card border-rubor flex flex-col gap-2.5 border-2 bg-white p-[18px]">
            <h2 className="text-base leading-6 font-bold">{title}</h2>
            {children}
        </section>
    );
}

function ProfileInformationCard({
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
        <ProfileCard title="Informação do perfil">
            <form onSubmit={submit} className="flex flex-col gap-2.5">
                <FormField
                    id="name"
                    label="Nome"
                    value={data.name}
                    error={errors.name}
                    onChange={(e) => setData('name', e.target.value)}
                    required
                    autoComplete="name"
                    className="border-rubor focus:border-framboesa h-12 rounded-xl border-2 px-3 py-0"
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
                    className="border-rubor focus:border-framboesa h-12 rounded-xl border-2 px-3 py-0"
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
        </ProfileCard>
    );
}

function UpdatePasswordCard() {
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
        <ProfileCard title="Alterar palavra-passe">
            <form onSubmit={updatePassword} className="flex flex-col gap-2.5">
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
                    className="border-rubor focus:border-framboesa h-12 rounded-xl border-2 px-3 py-0"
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
                    className="border-rubor focus:border-framboesa h-12 rounded-xl border-2 px-3 py-0"
                />

                <FormField
                    id="password_confirmation"
                    label="Confirmar"
                    type="password"
                    value={data.password_confirmation}
                    error={errors.password_confirmation}
                    onChange={(e) =>
                        setData('password_confirmation', e.target.value)
                    }
                    autoComplete="new-password"
                    className="border-rubor focus:border-framboesa h-12 rounded-xl border-2 px-3 py-0"
                />

                <SaveActions
                    processing={processing}
                    saved={recentlySuccessful}
                />
            </form>
        </ProfileCard>
    );
}

function SaveActions({
    processing,
    saved,
}: {
    processing: boolean;
    saved: boolean;
}) {
    return (
        <>
            <button
                type="submit"
                disabled={processing}
                className="lm-btn lm-btn-primary w-full"
            >
                <CheckIcon />
                {processing ? 'A guardar…' : 'Guardar'}
            </button>
            <p
                role="status"
                className="text-sucesso text-sm font-semibold empty:hidden"
            >
                {saved && 'Guardado.'}
            </p>
        </>
    );
}

function DeleteAccountCard() {
    const [confirmingUserDeletion, setConfirmingUserDeletion] = useState(false);
    const passwordInput = useRef<HTMLInputElement>(null);

    const {
        data,
        setData,
        delete: destroy,
        processing,
        reset,
        errors,
        clearErrors,
    } = useForm({
        password: '',
    });

    const deleteUser: FormEventHandler = (e) => {
        e.preventDefault();

        destroy(route('profile.destroy'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
            onError: () => passwordInput.current?.focus(),
            onFinish: () => reset(),
        });
    };

    const closeModal = () => {
        setConfirmingUserDeletion(false);

        clearErrors();
        reset();
    };

    return (
        <ProfileCard title="Eliminar conta">
            <p>A eliminação é permanente.</p>
            <button
                type="button"
                onClick={() => setConfirmingUserDeletion(true)}
                className="lm-btn lm-btn-secondary w-full"
            >
                <TrashIcon />
                Eliminar conta
            </button>

            <Modal
                show={confirmingUserDeletion}
                maxWidth="md"
                onClose={closeModal}
            >
                <form onSubmit={deleteUser} className="flex flex-col gap-4 p-6">
                    <DialogTitle className="font-display text-2xl leading-tight font-bold tracking-[-0.01em]">
                        Eliminar a tua conta?
                    </DialogTitle>

                    <p>A eliminação é permanente.</p>

                    <FormField
                        id="delete_password"
                        label="Palavra-passe"
                        type="password"
                        name="password"
                        ref={passwordInput}
                        value={data.password}
                        error={errors.password}
                        onChange={(e) => setData('password', e.target.value)}
                        autoComplete="current-password"
                        isFocused
                        className="border-rubor focus:border-framboesa h-12 rounded-xl border-2 px-3 py-0"
                    />

                    <div className="flex flex-wrap justify-end gap-2.5">
                        <button
                            type="button"
                            onClick={closeModal}
                            className="lm-btn lm-btn-soft px-5"
                        >
                            <CheckIcon />
                            Manter conta
                        </button>
                        <button
                            type="submit"
                            disabled={processing}
                            className="lm-btn lm-btn-primary px-5"
                        >
                            <TrashIcon />
                            {processing ? 'A eliminar…' : 'Eliminar conta'}
                        </button>
                    </div>
                </form>
            </Modal>
        </ProfileCard>
    );
}

function LogoutLink({ className = '' }: { className?: string }) {
    return (
        <Link
            href={route('logout')}
            method="post"
            as="button"
            className={`border-framboesa bg-rubor text-ameixa flex min-h-[52px] w-full items-center gap-2.5 rounded-[18px_4px_18px_18px] border-[1.5px] px-3.5 pl-2 text-left text-sm font-bold transition-[transform,filter] duration-150 active:scale-[0.97] ${className}`}
        >
            <span className="bg-framboesa flex h-9 w-9 flex-none items-center justify-center rounded-full text-white">
                <LogoutIcon />
            </span>
            Terminar sessão
        </Link>
    );
}

function IconFrame({ children }: { children: ReactNode }) {
    return (
        <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.9"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            className="flex-none"
        >
            {children}
        </svg>
    );
}

function CheckIcon() {
    return (
        <IconFrame>
            <path d="M5 12l5 5 9-10" />
        </IconFrame>
    );
}

function TrashIcon() {
    return (
        <IconFrame>
            <path d="M5 7h14M9 7V4h6v3M7 7l1 13h8l1-13" />
        </IconFrame>
    );
}

function LogoutIcon() {
    return (
        <IconFrame>
            <path d="M10 4H5v16h5M14 8l4 4-4 4M18 12H9" />
        </IconFrame>
    );
}
