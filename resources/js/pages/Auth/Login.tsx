import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

export default function Login({ status }: { status: string | null }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        post(store.url(), { onFinish: () => reset('password') });
    }

    return (
        <>
            <Head title="Login" />

            <main className="flex min-h-screen items-center justify-center scheme-light bg-[#eff4fb] px-4 py-10">
                <section className="w-full max-w-md rounded-2xl border border-[#dce4ef] bg-white p-8 shadow-sm">
                    <div className="mb-8 text-center">
                        <h1 className="text-2xl font-bold text-[#123771]">
                            Welcome back
                        </h1>
                        <p className="mt-2 text-sm text-[#506480]">
                            Sign in to continue to JobLink.ma
                        </p>
                    </div>

                    {status && (
                        <p
                            role="status"
                            className="mb-5 text-sm text-[#174ea6]"
                        >
                            {status}
                        </p>
                    )}

                    <form onSubmit={submit} className="space-y-5">
                        <div>
                            <label
                                htmlFor="email"
                                className="mb-2 block text-sm font-medium text-[#172942]"
                            >
                                Email address
                            </label>
                            <input
                                id="email"
                                type="email"
                                name="email"
                                value={data.email}
                                onChange={(event) =>
                                    setData('email', event.target.value)
                                }
                                autoComplete="email"
                                autoFocus
                                required
                                placeholder="you@example.com"
                                className="w-full rounded-lg border border-[#899bb3] px-3.5 py-2.5 text-[#172942] transition outline-none placeholder:text-slate-400 focus:border-[#194fa8] focus:ring-2 focus:ring-blue-100"
                            />
                            {errors.email && (
                                <p className="mt-1.5 text-sm text-red-600">
                                    {errors.email}
                                </p>
                            )}
                        </div>

                        <div>
                            <div className="mb-2 flex items-center justify-between">
                                <label
                                    htmlFor="password"
                                    className="block text-sm font-medium text-[#172942]"
                                >
                                    Password
                                </label>
                                <Link
                                    href={request.url()}
                                    className="text-sm font-medium text-[#174ea6] hover:text-[#123771]"
                                >
                                    Forgot password?
                                </Link>
                            </div>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                value={data.password}
                                onChange={(event) =>
                                    setData('password', event.target.value)
                                }
                                autoComplete="current-password"
                                required
                                placeholder="Enter your password"
                                className="w-full rounded-lg border border-[#899bb3] px-3.5 py-2.5 text-[#172942] transition outline-none placeholder:text-slate-400 focus:border-[#194fa8] focus:ring-2 focus:ring-blue-100"
                            />
                            {errors.password && (
                                <p className="mt-1.5 text-sm text-red-600">
                                    {errors.password}
                                </p>
                            )}
                        </div>

                        <label className="flex items-center gap-2 text-sm text-[#506480]">
                            <input
                                type="checkbox"
                                name="remember"
                                checked={data.remember}
                                onChange={(event) =>
                                    setData('remember', event.target.checked)
                                }
                                className="h-4 w-4 accent-[#194fa8] rounded border-[#899bb3] text-[#174ea6] focus:ring-[#194fa8]"
                            />
                            Remember me
                        </label>

                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full rounded-lg bg-[#194fa8] px-4 py-2.5 font-semibold text-white transition hover:bg-[#123771] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {processing ? 'Signing in...' : 'Sign in'}
                        </button>
                    </form>

                    <p className="mt-6 text-center text-sm text-[#506480]">
                        Don't have an account?{' '}
                        <Link
                            href={register.url()}
                            className="font-medium text-[#174ea6] hover:text-[#123771]"
                        >
                            Create account
                        </Link>
                    </p>
                </section>
            </main>
        </>
    );
}
