import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { ProfileDocuments } from './JobPreferences';

const actionClass = 'flex w-full items-center gap-3 rounded-lg px-4 py-3 text-left hover:bg-neutral-100 focus-visible:bg-neutral-100';

function ActionIcon({ path }: { path: string }) {
    return <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" className="size-5"><path d={path} /></svg>;
}

export default function ResumePanel({ resume }: Pick<ProfileDocuments, 'resume'>) {
    const picker = useRef<HTMLInputElement>(null);
    const menu = useRef<HTMLDetailsElement>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    useEffect(() => {
        function dismiss(event: PointerEvent) {
            if (menu.current && event.target instanceof Node && !menu.current.contains(event.target)) menu.current.open = false;
        }
        document.addEventListener('pointerdown', dismiss);
        return () => document.removeEventListener('pointerdown', dismiss);
    }, []);
    function closeMenu() {
        if (menu.current) {
            menu.current.open = false;
            menu.current.querySelector('summary')?.focus();
        }
    }
    const options = {
        preserveScroll: true,
        onStart: () => { setBusy(true); setError(''); },
        onFinish: () => setBusy(false),
        onError: (errors: Record<string, string>) => setError(errors.resume || 'Please try again.'),
    };
    return <section aria-label="Your resume" aria-busy={busy} className="mx-auto my-5 max-w-3xl rounded-3xl border border-neutral-200 bg-white p-4 text-left shadow-lg sm:p-5">
        <input ref={picker} type="file" hidden accept=".pdf,application/pdf" onChange={event => {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (file) router.post('/profile/resume', { resume: file }, options);
        }} />
        {resume ? <>
            <header className="mb-4 flex items-start justify-between gap-4">
                <div className="min-w-0">
                    <h2 className="break-words text-lg font-semibold">{resume.name}</h2>
                    <time dateTime={resume.uploadedAt} className="text-neutral-500">{new Date(resume.uploadedAt).toLocaleString(undefined, {dateStyle:'medium', timeStyle:'short'})}</time>
                </div>
                <details ref={menu} className="relative" onKeyDown={event => {if (event.key === 'Escape') closeMenu();}}>
                    <summary aria-label="Resume actions" className="grid size-10 cursor-pointer list-none place-items-center rounded-lg text-xl font-bold hover:bg-neutral-100 [&::-webkit-details-marker]:hidden">•••</summary>
                    <div className="absolute right-0 top-full z-10 mt-1 w-52 rounded-xl border border-neutral-200 bg-white p-2 shadow-lg">
                        <a className={actionClass} href="/profile/resume" onClick={closeMenu}><ActionIcon path="M12 3v12m-5-5 5 5 5-5M4 17v4h16v-4" />Download</a>
                        <button className={actionClass} disabled={busy} onClick={() => { closeMenu(); picker.current?.click(); }}><ActionIcon path="M4 10a8 8 0 0 1 14-4l2 2m0-5v5h-5M20 14a8 8 0 0 1-14 4l-2-2m0 5v-5h5" />Replace file</button>
                        <button className={actionClass + ' text-red-700'} disabled={busy} onClick={() => {closeMenu(); router.delete('/profile/resume', options);}}><ActionIcon path="M3 6h18M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7"/>Delete</button>
                    </div>
                </details>
            </header>
            <object key={resume.version} type="application/pdf" data={'/profile/resume?preview=1&v=' + resume.version + '#page=1&toolbar=0&navpanes=0&view=FitH'} aria-label="Resume preview" className="block h-56 w-full overflow-hidden rounded-xl border border-neutral-200 sm:h-64">
                <a className="inline-block p-4 text-blue-700 underline" href="/profile/resume?preview=1">Open resume preview</a>
            </object>
        </> : <>
            <h2 className="text-lg font-semibold">Your resume</h2>
            <p className="my-2 text-neutral-600">PDF, up to 2 MB</p>
            <button disabled={busy} onClick={() => picker.current?.click()} className="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white">Upload resume</button>
        </>}
        {busy && <p role="status" className="mt-2 text-neutral-600">Updating resume…</p>}
        {error && <p role="alert" className="mt-2 text-red-700">{error}</p>}
    </section>;
}
