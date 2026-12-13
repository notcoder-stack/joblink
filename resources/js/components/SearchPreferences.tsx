import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';

const periods = { hour: 'hr', year: 'yr', month: 'mo', week: 'wk', day: 'day' };
type Period = keyof typeof periods;
export type Preferences = {
    minimum_pay: number | string | null;
    pay_period: Period;
    city: string | null;
    commute_minutes: number | null;
    relocation: string | null;
    remote_preference: 'all' | 'local' | 'remote';
};

const icons = {
    search: 'M16 10a6.5 6.5 0 1 1-13 0 6.5 6.5 0 1 1 13 0Zm-2 5 7 7',
    pin: 'M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0ZM14 10a2 2 0 1 1-4 0 2 2 0 1 1 4 0Z',
    pay: 'M6 4h16v12H6zM2 8v12h16M17 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0Z',
    car: 'M3 18v-7l2.5-7h13l2.5 7v7zM3 10h18M4 18v2m16-2v2M7 14h.2M17 14h.2',
    close: 'm5 5 14 14M19 5 5 19',
    save: 'M5 4q0-1 1-1h12q1 0 1 1v17l-7-4-7 4z',
    hide: 'M17 14h4V3h-4zm0-11H6q-1 0-1.5 1.5L2 12q-.5 2 1.5 2H9l-1 5q0 2 2 2l7-7',
    idea: 'M9 17c0-3-4-3-4-8a7 7 0 0 1 14 0c0 5-4 5-4 8zM10 21h4',
    up: 'm6 15 6-6 6 6',
    down: 'm6 9 6 6 6-6',
};
export function JobIcon({
    name,
    filled = false,
}: {
    name: keyof typeof icons;
    filled?: boolean;
}) {
    return (
        <svg
            aria-hidden="true"
            className="size-5 shrink-0"
            viewBox="0 0 24 24"
            fill={filled ? 'currentColor' : 'none'}
            stroke="currentColor"
            strokeWidth="2.3"
            strokeLinecap="round"
            strokeLinejoin="round"
        >
            <path d={icons[name]} />
        </svg>
    );
}

export function PreferenceDialog({
    title,
    close,
    children,
}: {
    title: string;
    close: () => void;
    children: ReactNode;
}) {
    const dialog = useRef<HTMLDialogElement>(null);
    useEffect(() => {
        dialog.current?.showModal();
    }, []);
    return (
        <dialog
            ref={dialog}
            aria-label={title}
            onClose={close}
            className="preference-dialog"
        >
            <header className="flex items-center justify-between gap-3">
                <h2 className="text-xl font-bold">{title}</h2>
                <button
                    type="button"
                    aria-label="Close"
                    onClick={() => dialog.current?.close()}
                    className="grid size-9 shrink-0 place-items-center rounded-lg hover:bg-neutral-100"
                >
                    <JobIcon name="close" />
                </button>
            </header>
            {children}
        </dialog>
    );
}

function payLabel(value: number | string, period: Period) {
    const amount = Number(value);
    const display =
        amount >= 1000 && amount % 100 === 0
            ? amount / 1000 + 'K'
            : amount.toLocaleString('en-US');
    return 'MAD ' + display + ' / ' + periods[period];
}

type Props = {
    preferences: Preferences;
    filters?: { q: string; location: string };
};

export default function SearchPreferences({ preferences: p, filters }: Props) {
    const [editor, setEditor] = useState<'pay' | 'location' | null>(null);
    const commute = p.commute_minutes != null ? p.commute_minutes + ' min' : '';
    const remote =
        p.remote_preference === 'remote'
            ? 'Remote only'
            : p.remote_preference === 'local'
              ? 'On-site or hybrid'
              : '';
    const location = [commute, remote].filter(Boolean).join(' · ');
    return (
        <div className="search-preferences">
            <button
                type="button"
                aria-haspopup="dialog"
                onClick={() => setEditor('pay')}
                className={p.minimum_pay == null ? 'unset' : ''}
            >
                <JobIcon name="pay" />
                {p.minimum_pay == null
                    ? 'Add salary'
                    : payLabel(p.minimum_pay, p.pay_period)}
            </button>
            <button
                type="button"
                aria-haspopup="dialog"
                title="Edit location preferences"
                onClick={() => setEditor('location')}
                className={location ? '' : 'unset'}
            >
                <JobIcon name="car" />
                {location || 'Add commute'}
            </button>
            {editor && (
                <Editor
                    preferences={p}
                    filters={filters}
                    pay={editor === 'pay'}
                    close={() => setEditor(null)}
                />
            )}
        </div>
    );
}

function Editor({
    preferences: p,
    filters,
    pay,
    close,
}: Props & { pay: boolean; close: () => void }) {
    const [amount, setAmount] = useState(
        p.minimum_pay == null
            ? ''
            : Number(p.minimum_pay).toLocaleString('en-US'),
    );
    const [period, setPeriod] = useState(p.pay_period ?? 'month');
    const [more, setMore] = useState(true);
    const [city, setCity] = useState(p.city ?? '');
    const [editing, setEditing] = useState(!p.city);
    const [minutes, setMinutes] = useState(String(p.commute_minutes ?? ''));
    const [anywhere, setAnywhere] = useState(p.relocation === 'Anywhere');
    const [destinations, setDestinations] = useState(
        anywhere ? '' : (p.relocation ?? ''),
    );
    const [remote, setRemote] = useState(p.remote_preference ?? 'all');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const options = [15, 20, 30, 45, 60, 75, 90, 120];
    if (p.commute_minutes !== null && !options.includes(p.commute_minutes)) {
        options.push(p.commute_minutes);
        options.sort((a, b) => a - b);
    }
    function save(clear = false) {
        const fields = pay
            ? {
                  minimum_pay: clear ? null : amount.replaceAll(',', ''),
                  pay_period: clear ? 'month' : period,
              }
            : {
                  city: clear ? p.city : city,
                  commute_minutes: clear || !minutes ? null : Number(minutes),
                  relocation: clear
                      ? null
                      : anywhere
                        ? 'Anywhere'
                        : destinations,
                  remote_preference: clear ? 'all' : remote,
              };
        setBusy(true);
        setError('');
        router.patch(
            '/profile/preferences',
            { ...fields, ...(filters ? { from: 'home', ...filters } : {}) },
            {
                preserveScroll: true,
                onSuccess: close,
                onError: (errors) => setError(Object.values(errors).join(' ')),
                onFinish: () => setBusy(false),
            },
        );
    }
    return (
        <PreferenceDialog
            title={pay ? 'Edit pay preference' : 'Edit location preferences'}
            close={close}
        >
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    save();
                }}
            >
                {pay ? (
                    <>
                        <p className="font-bold">
                            What’s the lowest pay you want JobLink.ma to show
                            you?
                        </p>
                        <label className="block font-bold">
                            Minimum base pay *
                            <span className="block text-sm font-normal text-neutral-600">
                                Not shown to employers.
                            </span>
                            <span className="pref-input flex items-center gap-1 font-normal">
                                <span className="text-neutral-500">MAD</span>
                                <input
                                    type="text"
                                    inputMode="decimal"
                                    required
                                    autoFocus
                                    value={amount}
                                    onFocus={() =>
                                        setAmount(amount.replaceAll(',', ''))
                                    }
                                    onChange={(event) =>
                                        setAmount(event.target.value)
                                    }
                                    pattern="[0-9]+(,[0-9]{3})*([.][0-9]{1,2})?"
                                    title="Enter a MAD amount with up to two decimal places"
                                    placeholder="2,000"
                                    className="min-w-0 flex-1 outline-none"
                                />
                            </span>
                        </label>
                        <fieldset>
                            <legend className="mb-2 font-bold">
                                Pay period *
                            </legend>
                            <div className="flex flex-wrap gap-2">
                                {(Object.keys(periods) as Period[]).map(
                                    (item, index) =>
                                        (more ||
                                            index < 3 ||
                                            period === item) && (
                                            <label
                                                key={item}
                                                className="period-choice"
                                            >
                                                <input
                                                    className="sr-only"
                                                    type="radio"
                                                    name="period"
                                                    value={item}
                                                    checked={period === item}
                                                    onChange={() =>
                                                        setPeriod(item)
                                                    }
                                                />
                                                Per {item}
                                            </label>
                                        ),
                                )}
                            </div>
                            <button
                                type="button"
                                aria-expanded={more}
                                className="mt-4 flex items-center gap-2 font-bold text-[#004ec4]"
                                onClick={() => setMore(!more)}
                            >
                                Show {more ? 'fewer' : 'more'} pay periods{' '}
                                <JobIcon name={more ? 'up' : 'down'} />
                            </button>
                        </fieldset>
                        <div className="flex items-center gap-3 rounded-2xl bg-[#edf2ff] p-4 text-sm">
                            <span className="text-[#004ec4]">
                                <JobIcon name="idea" />
                            </span>
                            <p>
                                Jobs that meet your minimum are prioritized.
                                Other matches may still appear. Pay comparisons
                                use a 40-hour, 5-day week.
                            </p>
                        </div>
                    </>
                ) : (
                    <>
                        <div className="flex items-start gap-3">
                            <JobIcon name="pin" />
                            <div className="min-w-0 flex-1">
                                <label
                                    htmlFor="pref-city"
                                    className="font-bold"
                                >
                                    Your location
                                </label>
                                {editing ? (
                                    <input
                                        id="pref-city"
                                        autoFocus
                                        className="pref-input"
                                        placeholder="City"
                                        value={city}
                                        maxLength={255}
                                        onChange={(event) =>
                                            setCity(event.target.value)
                                        }
                                    />
                                ) : (
                                    <p className="break-words text-neutral-600">
                                        {city}
                                    </p>
                                )}
                            </div>
                            {!editing && (
                                <button
                                    type="button"
                                    className="font-bold text-[#004ec4]"
                                    onClick={() => setEditing(true)}
                                >
                                    Edit →
                                </button>
                            )}
                        </div>
                        <label className="block">
                            <span className="flex items-center gap-3 font-bold">
                                <JobIcon name="car" />
                                Max commute time
                            </span>
                            <select
                                className="pref-input"
                                value={minutes}
                                onChange={(event) =>
                                    setMinutes(event.target.value)
                                }
                            >
                                <option value="">No limit</option>
                                {options.map((value) => (
                                    <option value={value} key={value}>
                                        {value} minutes each way
                                    </option>
                                ))}
                            </select>
                            <span className="mt-1 block text-sm text-neutral-600">
                                Set a limit, then add your one-way travel
                                estimate to each job card.
                            </span>
                        </label>
                        <fieldset>
                            <legend className="mb-2 font-bold">
                                Places you’d relocate to
                            </legend>
                            <label className="flex cursor-pointer items-center gap-3">
                                <input
                                    type="checkbox"
                                    role="switch"
                                    className="pref-switch"
                                    checked={anywhere}
                                    onChange={(event) =>
                                        setAnywhere(event.target.checked)
                                    }
                                />
                                Open to anywhere
                            </label>
                            {!anywhere && (
                                <input
                                    className="pref-input"
                                    aria-label="Relocation cities"
                                    placeholder="Other cities, separated by commas (optional)"
                                    maxLength={255}
                                    value={destinations}
                                    onChange={(event) =>
                                        setDestinations(event.target.value)
                                    }
                                />
                            )}
                        </fieldset>
                        <label className="block font-bold">
                            Remote preference
                            <select
                                className="pref-input font-normal"
                                value={remote}
                                onChange={(event) =>
                                    setRemote(
                                        event.target
                                            .value as Preferences['remote_preference'],
                                    )
                                }
                            >
                                <option value="all">Open to all jobs</option>
                                <option value="local">
                                    Only on-site or hybrid
                                </option>
                                <option value="remote">Only remote</option>
                            </select>
                        </label>
                    </>
                )}
                {error && (
                    <p role="alert" className="text-red-700">
                        {error}
                    </p>
                )}
                <footer className="flex flex-wrap items-center justify-end gap-3">
                    {(pay
                        ? p.minimum_pay !== null
                        : p.commute_minutes !== null ||
                          p.relocation ||
                          p.remote_preference !== 'all') && (
                        <button
                            type="button"
                            disabled={busy}
                            onClick={() => save(true)}
                            className="px-2 py-3 font-bold text-red-700"
                        >
                            Delete
                        </button>
                    )}
                    <button disabled={busy} className="job-primary">
                        {busy ? 'Saving…' : 'Save to profile'}
                    </button>
                </footer>
            </form>
        </PreferenceDialog>
    );
}
