import { Link, usePage } from '@inertiajs/react';
import CandidateLayout from '@/components/CandidateLayout';

import { useState } from 'react';

type Opening = { id: number; title: string; company: string; location: string; mobility: string };
type HomeProps = { jobs: { data: Opening[]; next_page_url: string | null; prev_page_url: string | null }; filters: { q: string; location: string } };

export default function Welcome({ jobs, filters }: HomeProps) {
    const { auth } = usePage().props;
    const [selectedId, selectJob] = useState<number>();
    const selected = jobs.data.find(job => job.id === selectedId) ?? jobs.data[0];

    return (
        <CandidateLayout title="Find a Job | JobLink">
            <main className="mx-auto max-w-7xl px-4 py-8 sm:px-6">
                <header className="rounded-3xl bg-[#eff4fb] px-4 py-7 text-center sm:px-8 sm:py-10">
                    <h1 className="mb-6 text-3xl font-bold tracking-tight text-[#123771] sm:text-5xl">
                        Find your next job
                    </h1>
                    <form
                        action="/"
                        method="get"
                        className="mx-auto max-w-4xl rounded-2xl border border-[#b3c4db] bg-white p-3 shadow-md sm:flex sm:items-center"
                    >
                        <div className="job-search-field flex flex-1 items-center gap-3 px-3 py-3 sm:border-r sm:border-[#dce4ef]">
                            <svg
                                aria-hidden="true"
                                viewBox="0 0 24 24"
                                fill="none"
                                className="h-5 w-5 shrink-0 text-[#506480]"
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
                                defaultValue={filters.q}
                                type="search"
                                placeholder="Job title, keyword, or company"
                                className="w-full border-0 p-0 text-sm text-[#123771] outline-none placeholder:text-[#506480] focus:ring-0"
                            />
                        </div>
                        <div className="job-search-field flex flex-1 items-center gap-3 border-t border-[#dce4ef] px-3 py-3 sm:border-t-0 sm:px-5">
                            <svg
                                aria-hidden="true"
                                viewBox="0 0 24 24"
                                fill="none"
                                className="h-5 w-5 shrink-0 text-[#506480]"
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
                                defaultValue={filters.location}
                                type="text"
                                placeholder="City, state, or remote"
                                className="w-full border-0 p-0 text-sm text-[#123771] outline-none placeholder:text-[#506480] focus:ring-0"
                            />
                        </div>
                        <button
                            type="submit"
                            className="mt-2 inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#194fa8] px-5 py-3 text-sm font-semibold text-white hover:bg-[#123771] sm:mt-0 sm:w-auto"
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
                </header>
                <div className="mt-10 grid items-start gap-5 lg:grid-cols-[minmax(0,0.88fr)_minmax(0,1.12fr)]">
                    <section aria-labelledby="available-jobs">
                        {auth.user && <p className="mb-2 text-lg font-semibold">Welcome, {auth.user.name}</p>}
                        <h2 id="available-jobs" className="mb-5 text-3xl font-bold text-[#123771]">Available jobs</h2>
                        {(filters.q || filters.location) && <Link href="/" className="mb-4 inline-block text-[#174ea6] underline">Clear search</Link>}
                        {jobs.data.length === 0 && <p>{filters.q || filters.location ? 'No jobs match your search.' : 'No openings are available.'}</p>}
                        <ul className="space-y-3">
                            {jobs.data.map(job => (
                                <li key={job.id}>
                                    <button type="button"
                                        onClick={() => selectJob(job.id)}
                                        aria-current={selected?.id === job.id ? 'true' : undefined}
                                        className="block w-full cursor-pointer rounded-2xl border border-[#dce4ef] bg-white p-5 text-left hover:border-[#194fa8] aria-current:border-[#194fa8] aria-current:shadow-md">
                                        <span className="block break-words text-xl font-bold">{job.title}</span>
                                        <span className="mt-2 block">{job.company}</span>
                                        <span className="block text-[#506480]">{job.location} · {job.mobility}</span>
                                    </button>
                                    {selectedId === job.id && <iframe className="mt-2 h-[65vh] w-full rounded-2xl border border-[#dce4ef] lg:hidden"
                                        src={'/jobs/' + job.id + '?panel=1'} title={'Job details for ' + job.title} />}
                                </li>
                            ))}
                        </ul>
                        <div className="mt-5 flex gap-6 text-[#174ea6]">
                            {jobs.prev_page_url && <Link href={jobs.prev_page_url}>Previous jobs</Link>}
                            {jobs.next_page_url && <Link href={jobs.next_page_url}>More jobs →</Link>}
                        </div>
                    </section>
                    {selected && <div className="sticky top-5 hidden lg:block">
                        <iframe className="h-[80vh] w-full rounded-2xl border border-[#dce4ef] bg-white"
                            src={'/jobs/' + selected.id + '?panel=1'} title={'Job details for ' + selected.title} />
                    </div>}
                </div>
            </main>
        </CandidateLayout>
    );
}
