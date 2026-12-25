import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import { forwardRef, type InputHTMLAttributes, type ReactNode } from 'react';

interface FormFieldProps extends InputHTMLAttributes<HTMLInputElement> {
    id: string;
    label: string;
    error?: string;
    help?: ReactNode;
    isFocused?: boolean;
}

/** Etiqueta, campo, ajuda e erro ligados por `aria-describedby`. */
export default forwardRef<{ focus: () => void }, FormFieldProps>(
    function FormField({ id, label, error, help, ...props }, ref) {
        const helpId = help !== undefined ? `${id}-ajuda` : null;
        const errorId = error ? `${id}-erro` : null;
        const describedBy = [helpId, errorId].filter(Boolean).join(' ');

        return (
            <div>
                <InputLabel htmlFor={id} value={label} />
                <TextInput
                    {...props}
                    id={id}
                    ref={ref}
                    aria-invalid={errorId !== null}
                    aria-describedby={describedBy || undefined}
                />
                {helpId !== null && (
                    <p id={helpId} className="lm-help">
                        {help}
                    </p>
                )}
                <InputError
                    id={errorId ?? undefined}
                    role="alert"
                    message={error}
                    className="mt-2"
                />
            </div>
        );
    },
);
