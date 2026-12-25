import DangerButton from '@/Components/DangerButton';
import Modal from '@/Components/Modal';
import SecondaryButton from '@/Components/SecondaryButton';
import FormField from '@/Components/ui/FormField';
import { DialogTitle } from '@headlessui/react';
import { useForm } from '@inertiajs/react';
import { FormEventHandler, useRef, useState } from 'react';
import { ProfileSection } from './ProfileSection';

export default function DeleteUserForm() {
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
        <ProfileSection
            title="Eliminar conta"
            description="Ao eliminar a conta, todos os teus dados serão apagados permanentemente. Antes de continuares, guarda qualquer informação que queiras manter."
        >
            <DangerButton
                type="button"
                onClick={() => setConfirmingUserDeletion(true)}
            >
                Eliminar conta
            </DangerButton>

            <Modal
                show={confirmingUserDeletion}
                maxWidth="lg"
                onClose={closeModal}
            >
                <form onSubmit={deleteUser} className="p-6 sm:p-8">
                    <DialogTitle className="lm-title-section">
                        Tens a certeza de que queres eliminar a conta?
                    </DialogTitle>

                    <p className="lm-muted mt-3 mb-6 text-sm leading-6">
                        Todos os teus dados serão apagados permanentemente.
                        Introduz a palavra-passe para confirmar.
                    </p>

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
                    />

                    <div className="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <SecondaryButton onClick={closeModal}>
                            Cancelar
                        </SecondaryButton>
                        <DangerButton disabled={processing}>
                            Eliminar conta
                        </DangerButton>
                    </div>
                </form>
            </Modal>
        </ProfileSection>
    );
}
