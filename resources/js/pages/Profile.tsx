import { Link, router, useForm, usePage } from '@inertiajs/react';
import { useRef, useState } from 'react';
import CandidateLayout from '@/components/CandidateLayout';

import JobPreferences, {
    type ProfileDocuments,
} from '@/components/JobPreferences';
import ResumePanel from '@/components/ResumePanel';

export default function Profile({
    preferences,
    jobTypes,
    resume,
}: ProfileDocuments) {
    const { auth } = usePage().props;
    const user = auth.user!;
    const [editing, setEditing] = useState(false);
    const [tab, setTab] = useState('Resume');
    const [photoError, setPhotoError] = useState('');
    const picker = useRef<HTMLInputElement>(null);
    const form = useForm({
        name: user.name,
        city: user.city ?? '',
        phone: user.phone ?? '',
    });
    const initials = user.name
        .trim()
        .split(/\s+/u)
        .filter((_, i, words) => i === 0 || i === words.length - 1)
        .map((word) => Array.from(word)[0])
        .join('')
        .toUpperCase();

    return (
        <CandidateLayout title="My profile">
            <main className="mx-auto max-w-4xl px-5 py-12 text-center text-neutral-800 sm:py-20">
                <div className="relative mx-auto flex size-40 items-center justify-center rounded-full border-4 border-white bg-blue-50 text-5xl font-bold text-blue-700 ring-4 ring-neutral-200 sm:size-44">
                    {user.profile_photo ? (
                        <img
                            src={
                                '/profile/photo?v=' +
                                encodeURIComponent(user.profile_photo)
                            }
                            alt=""
                            className="size-full rounded-full object-cover"
                        />
                    ) : (
                        initials
                    )}
                    <button
                        type="button"
                        aria-label="Change profile photo"
                        onClick={() => picker.current?.click()}
                        className="absolute bottom-0 left-0 grid size-11 place-items-center rounded-full bg-blue-700 text-white ring-4 ring-white"
                    >
                        <svg
                            aria-hidden="true"
                            viewBox="0 0 24 24"
                            className="size-6"
                            fill="currentColor"
                        >
                            <path d="M8 5l1.5-2h5L16 5h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2zm4 3a5 5 0 1 0 0 10 5 5 0 0 0 0-10zm0 2a3 3 0 1 1 0 6 3 3 0 0 1 0-6z" />
                        </svg>
                    </button>
                    <input
                        ref={picker}
                        type="file"
                        hidden
                        accept="image/jpeg,image/png,image/webp"
                        onChange={(event) => {
                            const photo = event.target.files?.[0];
                            event.target.value = '';
                            if (photo)
                                router.post(
                                    '/profile/photo',
                                    { photo },
                                    {
                                        preserveScroll: true,
                                        onStart: () => setPhotoError(''),
                                        onError: (errors) =>
                                            setPhotoError(errors.photo),
                                    },
                                );
                        }}
                    />
                </div>
                {photoError && (
                    <p role="alert" className="mt-3 text-red-700">
                        {photoError}
                    </p>
                )}
                <div className="mt-9 flex items-center justify-center gap-3">
                    <h1 className="text-3xl font-bold break-words uppercase sm:text-4xl">
                        {user.name}
                    </h1>
                    <button
                        type="button"
                        aria-label="Edit contact details"
                        aria-expanded={editing}
                        onClick={() => {
                            if (!editing) form.setData('city', user.city ?? '');
                            setEditing(!editing);
                        }}
                        className="p-1"
                    >
                        <svg
                            aria-hidden="true"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2.5"
                            className="size-6"
                        >
                            <path d="m4 16 12-12 4 4L8 20H4zM14 6l4 4" />
                        </svg>
                    </button>
                </div>
                {editing ? (
                    <form
                        className="mx-auto my-5 grid max-w-sm gap-3 text-left"
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.patch('/profile', {
                                preserveScroll: true,
                                onSuccess: () => setEditing(false),
                            });
                        }}
                    >
                        {(['name', 'city', 'phone'] as const).map((field) => (
                            <label
                                key={field}
                                className="grid gap-1 capitalize"
                            >
                                {field}
                                <input
                                    className="rounded border border-neutral-300 px-3 py-2 normal-case"
                                    required={field === 'name'}
                                    type={field === 'phone' ? 'tel' : 'text'}
                                    value={form.data[field]}
                                    onChange={(e) =>
                                        form.setData(field, e.target.value)
                                    }
                                />
                                {form.errors[field] && (
                                    <span className="text-sm text-red-700 normal-case">
                                        {form.errors[field]}
                                    </span>
                                )}
                            </label>
                        ))}
                        <button
                            disabled={form.processing}
                            className="rounded bg-blue-700 px-4 py-2 text-white"
                        >
                            Save details
                        </button>
                    </form>
                ) : (
                    <>
                        {user.city && (
                            <p className="mt-3 text-2xl text-neutral-600">
                                {user.city}
                            </p>
                        )}
                        <p className="mt-3 text-xl break-words text-neutral-600">
                            {user.phone && <>{user.phone} · </>}
                            {user.email}
                        </p>
                    </>
                )}
                <div className="mt-5 inline-flex items-center gap-2 rounded-full border border-green-300 bg-green-50 px-5 py-2.5 font-semibold text-green-900">
                    <svg
                        aria-hidden="true"
                        viewBox="0 0 24 24"
                        className="size-5"
                        fill="currentColor"
                    >
                        <path
                            fillRule="evenodd"
                            d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12zm11 4a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm0-2a2 2 0 1 1 0-4 2 2 0 0 1 0 4z"
                        />
                    </svg>
                    <select
                        aria-label="Employer visibility"
                        value={String(user.discoverable)}
                        onChange={(e) =>
                            router.patch(
                                '/profile',
                                { discoverable: e.target.value === 'true' },
                                { preserveScroll: true },
                            )
                        }
                    >
                        <option value="true">Employers can find you</option>
                        <option value="false">Hidden from employers</option>
                    </select>
                </div>
                <div className="mt-12 flex justify-center border-b border-neutral-300">
                    {['Resume', 'Preferences'].map((item) => (
                        <button
                            key={item}
                            aria-pressed={item === tab}
                            onClick={() => setTab(item)}
                            className={
                                'border-b-2 px-7 py-4 text-xl ' +
                                (item === tab
                                    ? 'border-neutral-800 font-semibold'
                                    : 'border-transparent')
                            }
                        >
                            {item}
                        </button>
                    ))}
                </div>
                {tab === 'Resume' ? (
                    <ResumePanel resume={resume} />
                ) : (
                    <JobPreferences
                        preferences={preferences}
                        jobTypes={jobTypes}
                    />
                )}
                <Link
                    href="/"
                    className="text-sm text-blue-700 hover:underline"
                >
                    Back to JobLink.ma
                </Link>
            </main>
        </CandidateLayout>
    );
}
