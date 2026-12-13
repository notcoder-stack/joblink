import { Form } from '@inertiajs/react';
import {
    PasswordRecoveryLayout,
    RecoveryField,
} from '@/components/PasswordRecoveryForm';
import { email } from '@/routes/password';

export default function ForgotPassword({ status }: { status: string | null }) {
    return (
        <PasswordRecoveryLayout
            title="Forgot password?"
            description="Enter the email address you use for JobLink.ma to request a password reset link."
        >
            {status && (
                <p role="status" className="mb-5 text-sm text-[#174ea6]">
                    {status}
                </p>
            )}
            <Form {...email.form()} className="space-y-5">
                {({ errors, processing }) => (
                    <>
                        <RecoveryField
                            name="email"
                            type="email"
                            label="Email address"
                            autoComplete="email"
                            placeholder="you@example.com"
                            autoFocus
                            error={errors.email}
                        />
                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full rounded-lg bg-[#194fa8] px-4 py-2.5 font-semibold text-white transition hover:bg-[#123771] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {processing ? 'Sending...' : 'Send reset link'}
                        </button>
                    </>
                )}
            </Form>
        </PasswordRecoveryLayout>
    );
}
