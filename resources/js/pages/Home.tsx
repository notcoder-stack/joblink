import { Head, Link, usePage } from '@inertiajs/react';
import { login } from '@/routes';
import SignedInNavbar from '@/components/SignedInNavbar';

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Find a Job | JobLink" />
            {auth.user ? (
                <SignedInNavbar />
            ) : (
                <nav
                    className="border-b border-gray-200 bg-white"
                    aria-label="Main navigation"
                >
                    <div className="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
                        <a href="/" className="text-xl font-bold text-gray-900">
                            JobLink
                        </a>
                        <div className="flex items-center gap-6">
                            <Link
                                href={login()}
                                className="font-medium text-gray-700 hover:text-gray-900"
                            >
                                Sign in
                            </Link>
                            <Link
                                href="/"
                                className="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
                            >
                                Employers / Post Job
                            </Link>
                        </div>
                    </div>
                </nav>
            )}
            <main className="mx-auto max-w-7xl px-6 py-16">
                <section className="mx-auto max-w-4xl text-center">
                    <h1 className="text-4xl font-bold tracking-tight text-gray-900 sm:text-5xl">
                        Find your next opportunity
                    </h1>
                    <p className="mt-4 text-lg text-gray-600">
                        Search jobs by title, keyword, or company.
                    </p>

                    <form
                        action="/jobs"
                        method="get"
                        className="mt-10 rounded-xl border border-gray-200 bg-white p-3 shadow-lg sm:flex sm:items-center"
                    >
                        <div className="flex flex-1 items-center gap-3 px-3 py-3 sm:border-r sm:border-gray-200">
                            <svg
                                aria-hidden="true"
                                viewBox="0 0 24 24"
                                fill="none"
                                className="h-5 w-5 shrink-0 text-gray-400"
                            >
                                <circle
                                    cx="11"
                                    cy="11"
                                    r="7"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                />
                                <path
                                    d="m16 16 4 4"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                    strokeLinecap="round"
                                />
                            </svg>
                            <label htmlFor="job-query" className="sr-only">
                                Job title, keyword, or company
                            </label>
                            <input
                                id="job-query"
                                name="q"
                                type="search"
                                placeholder="Job title, keyword, or company"
                                className="w-full border-0 p-0 text-sm text-gray-900 outline-none placeholder:text-gray-400 focus:ring-0"
                            />
                        </div>
                        <div className="flex flex-1 items-center gap-3 border-t border-gray-200 px-3 py-3 sm:border-t-0 sm:px-5">
                            <svg
                                aria-hidden="true"
                                viewBox="0 0 24 24"
                                fill="none"
                                className="h-5 w-5 shrink-0 text-gray-400"
                            >
                                <path
                                    d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                    strokeLinejoin="round"
                                />
                                <circle
                                    cx="12"
                                    cy="10"
                                    r="2.5"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                />
                            </svg>
                            <label htmlFor="job-location" className="sr-only">
                                Job location
                            </label>
                            <input
                                id="job-location"
                                name="location"
                                type="text"
                                placeholder="City, state, or remote"
                                className="w-full border-0 p-0 text-sm text-gray-900 outline-none placeholder:text-gray-400 focus:ring-0"
                            />
                        </div>
                        <button
                            type="submit"
                            className="mt-2 inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 sm:mt-0 sm:w-auto"
                        >
                            <svg
                                aria-hidden="true"
                                viewBox="0 0 24 24"
                                fill="none"
                                className="h-4 w-4"
                            >
                                <circle
                                    cx="11"
                                    cy="11"
                                    r="7"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                />
                                <path
                                    d="m16 16 4 4"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                    strokeLinecap="round"
                                />
                            </svg>
                            Find jobs
                        </button>
                    </form>
                </section>
            </main>
        </>
    );
}
