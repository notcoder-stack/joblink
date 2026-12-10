import { Link } from '@inertiajs/react';
import { logout } from '@/routes';

const shortcuts = [
    [
        'Saved jobs',
        'M6 2h12a2 2 0 0 1 2 2v17a1 1 0 0 1-1.5.86L12 18l-6.5 3.86A1 1 0 0 1 4 21V4a2 2 0 0 1 2-2Z',
    ],
    ['Messages', 'M2 3h20v15H8l-5 5v-5H2zm4 5v2h12V8zm0 4v2h8v-2z'],
    [
        'Notifications',
        'M12 2a2 2 0 0 1 2 2c4 1 5 4 5 8v4l2 2v1H3v-1l2-2v-4c0-4 1-7 5-8a2 2 0 0 1 2-2zm-3 19h6a3 3 0 0 1-6 0z',
    ],
];

export default function SignedInNavbar() {
    return (
        <nav
            aria-label="Main navigation"
            className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-neutral-200 bg-white px-4 py-3 text-neutral-800 sm:min-h-20 sm:flex-nowrap sm:px-6"
        >
            <div className="flex items-center gap-5 sm:gap-8">
                <Link href="/" className="hover:underline">
                    Home
                </Link>
                <span
                    aria-disabled="true"
                    title="Company reviews are unavailable"
                >
                    Contact Us
                </span>
            </div>
            <div className="flex flex-wrap items-center gap-1 sm:gap-6">
                {shortcuts.map(([label, path]) => (
                    <button
                        key={label}
                        type="button"
                        disabled
                        aria-label={label}
                        title={label + ' unavailable'}
                        className="grid size-10 place-items-center"
                    >
                        <svg
                            aria-hidden="true"
                            viewBox="0 0 24 24"
                            fill="currentColor"
                            className="size-6"
                        >
                            <path fillRule="evenodd" d={path} />
                        </svg>
                    </button>
                ))}
                <details className="relative">
                    <summary
                        aria-label="Account options"
                        className="grid size-10 cursor-pointer list-none place-items-center rounded hover:bg-neutral-100"
                    >
                        <svg
                            aria-hidden="true"
                            viewBox="0 0 24 24"
                            fill="currentColor"
                            className="size-6"
                        >
                            <circle cx="12" cy="7" r="5" />
                            <path d="M2 21v-2c0-7 20-7 20 0v2q0 1-2 1H4q-2 0-2-1Z" />
                        </svg>
                    </summary>
                    <div className="absolute right-0 z-20 grid w-40 gap-1 rounded-lg border border-neutral-200 bg-white p-2 shadow-lg">
                        <Link
                            href="/profile"
                            className="rounded px-3 py-2 hover:bg-neutral-100"
                        >
                            My profile
                        </Link>
                        <Link
                            href={logout()}
                            as="button"
                            className="rounded px-3 py-2 text-left hover:bg-neutral-100"
                        >
                            Sign out
                        </Link>
                    </div>
                </details>
                <span
                    aria-disabled="true"
                    title="Job posting is unavailable"
                    className="border-l border-neutral-300 pl-3 sm:pl-7"
                >
                    Employers / Post Job
                </span>
            </div>
        </nav>
    );
}
