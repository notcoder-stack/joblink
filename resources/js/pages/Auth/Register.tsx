import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { login } from '@/routes';
import { store } from '@/routes/register';

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        post(store.url(), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    }

    return (
        <>
            <Head title="Create account" />

            <main className="flex min-h-screen items-center justify-center scheme-light bg-[#eff4fb] px-4 py-12">
                <div className="w-full max-w-md rounded-2xl border border-[#dce4ef] bg-white p-8 shadow-sm">
                    <div className="mb-8 text-center">
                        <h1 className="text-3xl font-bold text-[#123771]">
                            Create an account
                        </h1>
                        <p className="mt-2 text-sm text-[#506480]">
                            Join JobLink.ma and start finding your next
                            opportunity.
                        </p>
                    </div>

                    <form onSubmit={submit} className="space-y-5">
                        <div>
                            <label
                                htmlFor="name"
                                className="mb-1.5 block text-sm font-medium text-[#172942]"
                            >
                                Full name
                            </label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                autoComplete="name"
                                required
                                autoFocus
                                value={data.name}
                                onChange={(event) =>
                                    setData('name', event.target.value)
                                }
                                className="w-full rounded-lg border border-[#899bb3] px-3 py-2.5 text-[#172942] transition outline-none focus:border-[#194fa8] focus:ring-2 focus:ring-blue-100"
                                placeholder="Your name"
                            />
                            {errors.name && (
                                <p className="mt-1.5 text-sm text-red-600">
                                    {errors.name}
                                </p>
                            )}
                        </div>

                        <div>
                            <label
                                htmlFor="email"
                                className="mb-1.5 block text-sm font-medium text-[#172942]"
                            >
                                Email address
                            </label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                autoComplete="email"
                                required
                                value={data.email}
                                onChange={(event) =>
                                    setData('email', event.target.value)
                                }
                                className="w-full rounded-lg border border-[#899bb3] px-3 py-2.5 text-[#172942] transition outline-none focus:border-[#194fa8] focus:ring-2 focus:ring-blue-100"
                                placeholder="you@example.com"
                            />
                            {errors.email && (
                                <p className="mt-1.5 text-sm text-red-600">
                                    {errors.email}
                                </p>
                            )}
                        </div>

                        <div>
                            <label
                                htmlFor="password"
                                className="mb-1.5 block text-sm font-medium text-[#172942]"
                            >
                                Password
                            </label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                autoComplete="new-password"
                                required
                                value={data.password}
                                onChange={(event) =>
                                    setData('password', event.target.value)
                                }
                                className="w-full rounded-lg border border-[#899bb3] px-3 py-2.5 text-[#172942] transition outline-none focus:border-[#194fa8] focus:ring-2 focus:ring-blue-100"
                                placeholder="Create a password"
                            />
                            {errors.password && (
                                <p className="mt-1.5 text-sm text-red-600">
                                    {errors.password}
                                </p>
                            )}
                        </div>

                        <div>
                            <label
                                htmlFor="password_confirmation"
                                className="mb-1.5 block text-sm font-medium text-[#172942]"
                            >
                                Confirm password
                            </label>
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                required
                                value={data.password_confirmation}
                                onChange={(event) =>
                                    setData(
                                        'password_confirmation',
                                        event.target.value,
                                    )
                                }
                                className="w-full rounded-lg border border-[#899bb3] px-3 py-2.5 text-[#172942] transition outline-none focus:border-[#194fa8] focus:ring-2 focus:ring-blue-100"
                                placeholder="Repeat your password"
                            />
                            {errors.password_confirmation && (
                                <p className="mt-1.5 text-sm text-red-600">
                                    {errors.password_confirmation}
                                </p>
                            )}
                        </div>

                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full rounded-lg bg-[#194fa8] px-4 py-3 font-semibold text-white transition hover:bg-[#123771] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {processing
                                ? 'Creating account...'
                                : 'Create account'}
                        </button>
                    </form>

                    <p className="mt-6 text-center text-sm text-[#506480]">
                        Already have an account?{' '}
                        <Link
                            href={login.url()}
                            className="font-semibold text-[#174ea6] hover:text-[#123771]"
                        >
                            Sign in
                        </Link>
                    </p>
                </div>
            </main>
        </>
    );
}
