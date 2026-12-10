import { Head, Link } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';
import { login } from '@/routes';

type LayoutProps = {
    title: string;
    description: string;
    children: ReactNode;
};

export function PasswordRecoveryLayout({
    title,
    description,
    children,
}: LayoutProps) {
    return (
        <>
            <Head title={title} />
            <main className="flex min-h-screen items-center justify-center scheme-light bg-[#eff4fb] px-4 py-10">
                <section className="w-full max-w-md rounded-2xl border border-[#dce4ef] bg-white p-8 shadow-sm">
                    <div className="mb-8 text-center">
                        <h1 className="text-2xl font-bold text-[#123771]">
                            {title}
                        </h1>
                        <p className="mt-2 text-sm text-[#506480]">
                            {description}
                        </p>
                    </div>
                    {children}
                    <p className="mt-6 text-center text-sm">
                        <Link
                            href={login.url()}
                            className="font-medium text-[#174ea6] hover:text-[#123771]"
                        >
                            Back to sign in
                        </Link>
                    </p>
                </section>
            </main>
        </>
    );
}

type FieldProps = ComponentProps<'input'> & {
    name: string;
    label: string;
    error?: string;
};

export function RecoveryField({ name, label, error, ...props }: FieldProps) {
    const errorId = name + '-error';

    return (
        <div>
            <label
                htmlFor={name}
                className="mb-2 block text-sm font-medium text-[#172942]"
            >
                {label}
            </label>
            <input
                {...props}
                id={name}
                name={name}
                required
                aria-invalid={Boolean(error)}
                aria-describedby={error ? errorId : undefined}
                className="w-full rounded-lg border border-[#899bb3] px-3.5 py-2.5 text-[#172942] transition outline-none focus:border-[#194fa8] focus:ring-2 focus:ring-blue-100"
            />
            {error && (
                <p
                    id={errorId}
                    role="alert"
                    className="mt-1.5 text-sm text-red-600"
                >
                    {error}
                </p>
            )}
        </div>
    );
}
