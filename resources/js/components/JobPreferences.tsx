import { router } from '@inertiajs/react';
import { useState } from 'react';

type Preferences = {
    job_titles: string[] | null;
    monthly_pay: string | number | null;
    commute_minutes: number | null;
    job_types: string[] | null;
    relocation: string | null;
    available_now: boolean;
};

export type ProfileDocuments = {
    preferences: Preferences;
    jobTypes: string[];
    resume: { name: string; uploadedAt: string; version: string } | null;
};

export default function JobPreferences({
    preferences: p,
    jobTypes,
}: Pick<ProfileDocuments, 'preferences' | 'jobTypes'>) {
    const [editing, setEditing] = useState<keyof Preferences | null>(null);
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const inputClass = 'w-full rounded-lg border border-neutral-300 px-3 py-2';
    function save(
        field: keyof Preferences,
        value: string | string[] | boolean,
    ) {
        router.patch(
            '/profile/preferences',
            { [field]: value },
            {
                preserveScroll: true,
                onStart: () => {
                    setBusy(true);
                    setError('');
                },
                onError: (errors) => setError(Object.values(errors).join(' ')),
                onSuccess: () => setEditing(null),
                onFinish: () => setBusy(false),
            },
        );
    }
    function row(
        field: Exclude<keyof Preferences, 'available_now'>,
        label: string,
        value: string | string[] | null,
    ) {
        return (
            <section className="my-5">
                <div className="flex items-center justify-between">
                    <h2 className="font-semibold">{label}</h2>
                    <button
                        disabled={busy}
                        aria-label={'Edit ' + label}
                        aria-expanded={editing === field}
                        onClick={() => {
                            setEditing(field);
                            setError('');
                        }}
                        className="rounded px-3 py-1 text-lg hover:bg-neutral-100"
                    >
                        {value?.length ? '✎' : '+'}
                    </button>
                </div>
                {editing === field ? (
                    <form
                        className="mt-2 space-y-3 rounded-xl border border-neutral-200 p-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            const data = new FormData(e.currentTarget);
                            const entry = data.get('value');
                            const raw =
                                typeof entry === 'string' ? entry.trim() : '';
                            save(
                                field,
                                field === 'job_types'
                                    ? data.getAll('value').map(String)
                                    : field === 'job_titles'
                                      ? raw
                                            .split('\n')
                                            .map((t) => t.trim())
                                            .filter(Boolean)
                                      : raw,
                            );
                        }}
                    >
                        {field === 'job_types' ? (
                            <fieldset className="grid grid-cols-2 gap-2">
                                <legend className="sr-only">Job types</legend>
                                {jobTypes.map((t) => (
                                    <label key={t}>
                                        <input
                                            type="checkbox"
                                            name="value"
                                            value={t}
                                            defaultChecked={p.job_types?.includes(
                                                t,
                                            )}
                                        />{' '}
                                        {t}
                                    </label>
                                ))}
                            </fieldset>
                        ) : field === 'job_titles' ? (
                            <label className="block">
                                One job title per line
                                <textarea
                                    className={inputClass}
                                    name="value"
                                    defaultValue={p.job_titles?.join('\n')}
                                />
                            </label>
                        ) : (
                            <label className="block">
                                {field === 'monthly_pay'
                                    ? 'Monthly pay in MAD'
                                    : field === 'commute_minutes'
                                      ? 'Maximum one-way commute in minutes'
                                      : 'Relocation preference'}
                                <input
                                    name="value"
                                    className={inputClass}
                                    type={
                                        field === 'relocation'
                                            ? 'text'
                                            : 'number'
                                    }
                                    min="0"
                                    step={
                                        field === 'monthly_pay' ? '0.01' : '1'
                                    }
                                    defaultValue={p[field] ?? ''}
                                />
                            </label>
                        )}
                        <button
                            disabled={busy}
                            className="rounded-md bg-blue-700 px-4 py-2 font-semibold text-white"
                        >
                            Save
                        </button>
                        <button
                            type="button"
                            disabled={busy}
                            className="ml-3"
                            onClick={() => {
                                setEditing(null);
                                setError('');
                            }}
                        >
                            Cancel
                        </button>
                    </form>
                ) : (
                    !!value?.length && (
                        <div className="mt-2 flex flex-wrap gap-2 rounded-2xl border border-neutral-200 p-4">
                            {Array.isArray(value)
                                ? value.map((item) => (
                                      <span
                                          key={item}
                                          className="rounded-lg bg-neutral-100 px-2 py-1 text-sm"
                                      >
                                          {item}
                                      </span>
                                  ))
                                : value}
                        </div>
                    )
                )}
            </section>
        );
    }
    return (
        <div className="mx-auto my-5 max-w-2xl text-left">
            <p className="rounded-2xl bg-blue-50 px-5 py-4 text-sm text-blue-950">
                Employers can’t see these preferences.
            </p>
            {row('job_titles', 'Job titles', p.job_titles)}
            {row(
                'monthly_pay',
                'Minimum base pay',
                p.monthly_pay == null
                    ? null
                    : 'MAD ' +
                          Number(p.monthly_pay).toLocaleString() +
                          ' per month',
            )}
            {row(
                'commute_minutes',
                'Commute',
                p.commute_minutes == null
                    ? null
                    : p.commute_minutes + ' minutes each way',
            )}
            {row('job_types', 'Job types', p.job_types)}
            <p className="mt-7 rounded-2xl bg-blue-50 px-5 py-4 text-sm text-blue-950">
                Employers can see these preferences on a discoverable profile.
            </p>
            {row('relocation', 'Relocation', p.relocation)}
            <h2 className="font-semibold">Availability</h2>
            <label className="mt-2 flex items-center justify-between gap-4 rounded-2xl border border-neutral-200 p-4">
                I’m available to start immediately
                <input
                    type="checkbox"
                    role="switch"
                    checked={p.available_now}
                    disabled={busy}
                    onChange={(e) => save('available_now', e.target.checked)}
                />
            </label>
            {error && (
                <p role="alert" className="mt-2 text-red-700">
                    {error}
                </p>
            )}
        </div>
    );
}
