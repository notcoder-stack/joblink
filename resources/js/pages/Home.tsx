import { Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import CandidateLayout from '@/components/CandidateLayout';
import SearchPreferences, {
    JobIcon,
    PreferenceDialog,
    type Preferences,
} from '@/components/SearchPreferences';

type Opening = {
    id: number;
    title: string;
    company: string;
    location: string;
    mobility: string;
    easy_apply: boolean;
    multiple: boolean;
    saved: boolean;
    pay: string | null;
    minutes: number | null;
};
type HomeProps = {
    jobs: {
        data: Opening[];
        next_page_url: string | null;
        prev_page_url: string | null;
    };
    filters: { q: string; location: string };
    preferences: Preferences | null;
};

type Bookmark = {
    toggle: (job: Opening) => void;
    pending: number | null;
};

function JobPanel({
    job,
    bookmark,
    mobile = false,
}: {
    job: Opening;
    bookmark: Bookmark;
    mobile?: boolean;
}) {
    const frame = useRef<HTMLIFrameElement>(null);
    const sync = () =>
        frame.current?.contentWindow?.postMessage(
            {
                type: 'bookmark-state',
                saved: job.saved,
                pending: bookmark.pending !== null,
            },
            window.location.origin,
        );
    useEffect(() => {
        function receive(event: MessageEvent) {
            if (
                event.origin === window.location.origin &&
                event.source === frame.current?.contentWindow &&
                event.data === 'toggle-bookmark'
            ) {
                bookmark.toggle(job);
            }
        }
        window.addEventListener('message', receive);
        return () => window.removeEventListener('message', receive);
    }, [bookmark, job]);
    useEffect(sync, [job.saved, bookmark.pending]);
    return (
        <iframe
            key={job.id}
            ref={frame}
            onLoad={sync}
            className={
                mobile
                    ? 'job-panel mt-3 h-[65dvh] lg:hidden'
                    : 'job-panel sticky top-4 hidden h-[calc(100dvh-2rem)] lg:block'
            }
            src={'/jobs/' + job.id + '?panel=1'}
            title={'Job details for ' + job.title}
        />
    );
}

function Estimate({
    job,
    limit,
    close,
}: {
    job: Opening;
    limit: number;
    close: () => void;
}) {
    const form = useForm({ minutes: job.minutes?.toString() ?? '' });
    return (
        <PreferenceDialog title="Your commute estimate" close={close}>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    form.patch('/jobs/' + job.id + '/commute', {
                        preserveScroll: true,
                        onSuccess: close,
                    });
                }}
            >
                <p className="break-words">
                    {job.title} · {job.location}
                </p>
                <label className="block font-bold">
                    One-way travel time in minutes
                    <input
                        type="number"
                        min="0"
                        max="1440"
                        step="1"
                        autoFocus
                        className="pref-input font-normal"
                        placeholder="e.g. 25"
                        value={form.data.minutes}
                        onChange={(event) =>
                            form.setData('minutes', event.target.value)
                        }
                    />
                </label>
                <p className="text-sm text-neutral-600">
                    Your limit is {limit} minutes. This estimate is private.
                    Leave the field blank to remove it.
                </p>
                {form.errors.minutes && (
                    <p role="alert" className="text-red-700">
                        {form.errors.minutes}
                    </p>
                )}
                <footer className="flex justify-end">
                    <button className="job-primary" disabled={form.processing}>
                        Save estimate
                    </button>
                </footer>
            </form>
        </PreferenceDialog>
    );
}

function JobCard({
    job,
    bookmark,
    active,
    expanded,
    select,
    limit,
    hide,
}: {
    job: Opening;
    bookmark: Bookmark;
    active: boolean;
    expanded: boolean;
    select: () => void;
    limit: number | null;
    hide: () => void;
}) {
    const [estimating, setEstimating] = useState(false);
    return (
        <li>
            <article className={'opening-card' + (active ? ' current' : '')}>
                <button
                    type="button"
                    className="opening-description"
                    aria-current={active || undefined}
                    onClick={select}
                >
                    {(job.easy_apply || job.multiple) && (
                        <span className="mb-3 flex flex-wrap gap-1.5 text-xs font-bold">
                            {job.easy_apply && (
                                <span className="rounded-lg bg-[#edf2ff] px-2.5 py-1 text-[#004ec4]">
                                    Easily apply
                                </span>
                            )}
                            {job.multiple && (
                                <span className="rounded-lg bg-[#fceef6] px-2.5 py-1 text-[#a3256a]">
                                    Multiple openings
                                </span>
                            )}
                        </span>
                    )}
                    <span className="block text-lg leading-snug font-bold">
                        {job.title}
                    </span>
                    <span className="mt-3 block text-sm text-[#595959]">
                        {job.company}
                    </span>
                    <span className="block text-sm text-[#595959]">
                        {job.location}
                        {job.mobility !== 'On-site' && ' · ' + job.mobility}
                    </span>
                    {job.pay && (
                        <span className="mt-3 inline-block rounded-lg bg-neutral-100 px-2 py-1 text-sm font-semibold">
                            {job.pay}
                        </span>
                    )}
                </button>
                <div className="opening-tools">
                    <button
                        type="button"
                        disabled={bookmark.pending !== null}
                        aria-busy={bookmark.pending === job.id}
                        aria-pressed={job.saved}
                        onClick={() => bookmark.toggle(job)}
                        aria-label={
                            (job.saved ? 'Unsave ' : 'Save ') + job.title
                        }
                        title={job.saved ? 'Unsave job' : 'Save job'}
                    >
                        <JobIcon name="save" filled={job.saved} />
                    </button>
                    <button
                        type="button"
                        onClick={hide}
                        aria-label={'Hide ' + job.title}
                        title="Hide job"
                    >
                        <JobIcon name="hide" />
                    </button>
                </div>
                {limit !== null && job.mobility !== 'Remote' && (
                    <>
                        <button
                            className="mb-4 ml-4 flex items-center gap-1.5 rounded-lg px-1 py-1 text-sm font-semibold text-[#004ec4] hover:bg-blue-50"
                            onClick={() => setEstimating(true)}
                        >
                            <JobIcon name="car" />
                            {job.minutes === null
                                ? 'Add commute estimate'
                                : job.minutes +
                                  ' min · ' +
                                  (job.minutes <= limit
                                      ? 'Within limit'
                                      : 'Over limit')}
                        </button>
                        {estimating && (
                            <Estimate
                                job={job}
                                limit={limit}
                                close={() => setEstimating(false)}
                            />
                        )}
                    </>
                )}
            </article>
            {expanded && <JobPanel job={job} bookmark={bookmark} mobile />}
        </li>
    );
}

export default function Home({ jobs, filters, preferences }: HomeProps) {
    const { auth } = usePage().props;
    const [selectedId, selectJob] = useState<number>();
    const [hidden, setHidden] = useState<number[]>([]);
    const [pending, setPending] = useState<number | null>(null);
    const [announcement, setAnnouncement] = useState('');
    const bookmark: Bookmark = {
        pending,
        toggle(job) {
            if (!auth.user) {
                router.get('/login');
                return;
            }
            if (pending !== null) return;
            setPending(job.id);
            router.post(
                '/my-jobs/' + job.id,
                {
                    action: job.saved ? 'unsave' : 'save',
                    from: 'home',
                },
                {
                    preserveScroll: true,
                    only: ['jobs'],
                    onSuccess: () =>
                        setAnnouncement(
                            job.saved
                                ? 'Job removed from saved jobs.'
                                : 'Job saved.',
                        ),
                    onFinish: () => setPending(null),
                },
            );
        },
    };
    const visible = jobs.data.filter((job) => !hidden.includes(job.id));
    const selected = visible.find((job) => job.id === selectedId) ?? visible[0];
    const searching = !!(filters.q || filters.location);
    return (
        <CandidateLayout title="Find a Job">
            <main className="job-feed">
                <div className="sr-only" role="status">
                    {announcement}
                </div>
                <div className="search-band">
                    <form
                        action="/"
                        method="get"
                        role="search"
                        className="find-jobs"
                    >
                        <label className="job-search-field">
                            <JobIcon name="search" />
                            <span className="sr-only">
                                Job title, keywords, or company
                            </span>
                            <input
                                name="q"
                                type="search"
                                defaultValue={filters.q}
                                placeholder="Job title, keywords, or company"
                            />
                        </label>
                        <label className="job-search-field">
                            <JobIcon name="pin" />
                            <span className="sr-only">Job location</span>
                            <input
                                name="location"
                                defaultValue={filters.location}
                                placeholder={
                                    preferences?.city ||
                                    'City, region, or remote'
                                }
                            />
                        </label>
                        <button type="submit" className="job-primary">
                            Find jobs
                        </button>
                    </form>
                </div>
                <div className="mt-6 grid items-start gap-4 lg:mt-8 lg:grid-cols-[minmax(0,0.94fr)_minmax(0,1.06fr)]">
                    <section className="min-w-0">
                        <h1 className="mt-2 text-2xl font-bold break-words">
                            {auth.user
                                ? 'Welcome, ' +
                                  auth.user.name
                                      .trim()
                                      .split(/\s+/)[0]
                                      .toUpperCase()
                                : 'Find your next job'}
                        </h1>
                        {preferences && (
                            <div className="mt-4">
                                <SearchPreferences
                                    preferences={preferences}
                                    filters={filters}
                                />
                            </div>
                        )}
                        <div className="mt-8 mb-4 flex items-center justify-between gap-4">
                            <h2 className="text-xl font-bold">
                                {searching ? 'Search results' : 'Jobs for you'}
                            </h2>
                            {searching && (
                                <Link
                                    href="/"
                                    className="text-sm text-[#004ec4] underline"
                                >
                                    Clear search
                                </Link>
                            )}
                        </div>
                        {jobs.data.length === 0 && (
                            <p className="rounded-2xl bg-white p-5">
                                {searching ||
                                (preferences &&
                                    preferences.remote_preference !== 'all')
                                    ? 'No matching jobs. Try changing your search or remote preference.'
                                    : 'No openings are available yet.'}
                            </p>
                        )}
                        <ul className="space-y-3">
                            {jobs.data.map((job) =>
                                hidden.includes(job.id) ? (
                                    <li
                                        key={job.id}
                                        className="flex justify-between rounded-2xl border border-neutral-200 bg-white p-4"
                                    >
                                        Job hidden
                                        <button
                                            className="font-bold text-[#004ec4]"
                                            onClick={() =>
                                                setHidden(
                                                    hidden.filter(
                                                        (id) => id !== job.id,
                                                    ),
                                                )
                                            }
                                        >
                                            Undo
                                        </button>
                                    </li>
                                ) : (
                                    <JobCard
                                        key={job.id}
                                        job={job}
                                        bookmark={bookmark}
                                        active={job.id === selected?.id}
                                        expanded={job.id === selectedId}
                                        hide={() =>
                                            setHidden([...hidden, job.id])
                                        }
                                        select={() => selectJob(job.id)}
                                        limit={
                                            preferences?.commute_minutes ?? null
                                        }
                                    />
                                ),
                            )}
                        </ul>
                        <div className="mt-5 flex gap-6 text-[#004ec4]">
                            {jobs.prev_page_url && (
                                <Link href={jobs.prev_page_url}>
                                    Previous jobs
                                </Link>
                            )}
                            {jobs.next_page_url && (
                                <Link href={jobs.next_page_url}>
                                    More jobs →
                                </Link>
                            )}
                        </div>
                    </section>
                    {selected && (
                        <JobPanel job={selected} bookmark={bookmark} />
                    )}
                </div>
            </main>
        </CandidateLayout>
    );
}
