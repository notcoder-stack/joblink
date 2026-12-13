import { Link, usePage } from '@inertiajs/react';
import { logout } from '@/routes';
import JobLinkLogo from '@/components/JobLinkLogo';

const shortcuts = [
    ['Messages', 'M2 3h20v15H8l-5 5v-5H2zm4 5v2h12V8zm0 4v2h8v-2z'],
];

export default function SignedInNavbar() {
    const { unreadNotifications } = usePage().props;
    const path = usePage().url.split('?')[0];
    const activeInbox = path === '/notifications';
    return (
        <nav
            aria-label="Main navigation"
            className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-neutral-200 bg-white px-4 py-3 text-neutral-800 sm:min-h-20 sm:flex-nowrap sm:px-6"
        >
            <div className="flex items-center gap-5 sm:gap-8">
                <JobLinkLogo />
                <Link href="/" aria-current={path === '/' ? 'page' : undefined} className="hover:underline">
                    Home
                </Link>
                <Link
                    href="/rate-us"
                    aria-current={path === '/rate-us' ? 'page' : undefined}
                    className="whitespace-nowrap hover:underline aria-[current=page]:font-bold aria-[current=page]:underline aria-[current=page]:underline-offset-8"
                >
                    Rate us
                </Link>
            </div>
            <div className="flex flex-wrap items-center gap-1 sm:gap-6">
                <a href="/my-jobs" aria-label="Saved jobs" title="Saved jobs" className="grid size-10 place-items-center rounded hover:bg-blue-50">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor" className="size-6">
                        <path d="M6 2h12a2 2 0 0 1 2 2v17a1 1 0 0 1-1.5.86L12 18l-6.5 3.86A1 1 0 0 1 4 21V4a2 2 0 0 1 2-2Z" />
                    </svg>
                </a>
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
                <Link href="/notifications" aria-current={activeInbox ? 'page' : undefined} aria-label={`Notifications, ${unreadNotifications} unread`} title="Notifications" className="relative grid size-10 place-items-center rounded hover:bg-blue-50 aria-[current=page]:border-b-2 aria-[current=page]:border-[#194fa8]">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor" className="size-6"><path d="M12 2a2 2 0 0 1 2 2c4 1 5 4 5 8v4l2 2v1H3v-1l2-2v-4c0-4 1-7 5-8a2 2 0 0 1 2-2zm-3 19h6a3 3 0 0 1-6 0z"/></svg>
                    {unreadNotifications > 0 && <span className="absolute right-0 top-0 rounded-full bg-[#194fa8] px-1 text-xs text-white">{unreadNotifications}</span>}
                </Link>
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
                <a
                    href="/employers"
                    className="border-l border-neutral-300 pl-3 sm:pl-7"
                >
                    Employers / Post Job
                </a>
            </div>
        </nav>
    );
}
