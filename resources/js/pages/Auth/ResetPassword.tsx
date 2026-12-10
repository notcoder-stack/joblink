import { Form, Link } from '@inertiajs/react';
import {
    PasswordRecoveryLayout,
    RecoveryField,
} from '@/components/PasswordRecoveryForm';
import { request, update } from '@/routes/password';

export default function ResetPassword({
    email,
    token,
}: {
    email: string;
    token: string;
}) {
    return (
        <PasswordRecoveryLayout
            title="Reset password"
            description="Choose a new password for your JobLink account."
        >
            <Form
                {...update.form()}
                resetOnError={['password', 'password_confirmation']}
                className="space-y-5"
            >
                {({ errors, processing }) => (
                    <>
                        <input type="hidden" name="token" value={token} />
                        <RecoveryField
                            name="email"
                            type="email"
                            label="Email address"
                            autoComplete="email"
                            defaultValue={email}
                            error={errors.email}
                        />
                        <RecoveryField
                            name="password"
                            type="password"
                            label="New password"
                            autoComplete="new-password"
                            autoFocus
                            error={errors.password}
                        />
                        <RecoveryField
                            name="password_confirmation"
                            type="password"
                            label="Confirm new password"
                            autoComplete="new-password"
                            error={errors.password_confirmation}
                        />
                        {errors.token && (
                            <p role="alert" className="text-sm text-red-600">
                                {errors.token}
                            </p>
                        )}
                        {(errors.email || errors.token) && (
                            <Link
                                href={request.url()}
                                className="block text-sm font-medium text-indigo-600 hover:text-indigo-500"
                            >
                                Request a new reset link
                            </Link>
                        )}
                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full rounded-lg bg-indigo-600 px-4 py-2.5 font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {processing
                                ? 'Resetting password...'
                                : 'Reset password'}
                        </button>
                    </>
                )}
            </Form>
        </PasswordRecoveryLayout>
    );
}
