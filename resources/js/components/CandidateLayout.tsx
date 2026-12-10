import { Head, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { login } from '@/routes';
import SignedInNavbar from '@/components/SignedInNavbar';

export default function CandidateLayout({ title, children }: { title: string; children: ReactNode }) {
    const { auth } = usePage().props;
    return (
        <div className="job-home min-h-screen bg-white text-[#172942]">
            <Head title={title} />
            {auth.user ? (
                <SignedInNavbar />
            ) : (
                <nav
                    className="border-b border-[#dce4ef] bg-white"
                    aria-label="Main navigation"
                >
                    <div className="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
                        <a href="/" className="text-xl font-bold text-[#123771]">
                            JobLink
                        </a>
                        <div className="flex items-center gap-6">
                            <Link
                                href={login()}
                                className="font-medium text-[#174ea6] hover:text-[#123771]"
                            >
                                Sign in
                            </Link>
                            <a
                                href="/employers"
                                className="rounded-md bg-[#194fa8] px-4 py-2 text-sm font-semibold text-white hover:bg-[#123771]"
                            >
                                Employers / Post Job
                            </a>
                        </div>
                    </div>
                </nav>
            )}
            {children}
        </div>
    );
}
