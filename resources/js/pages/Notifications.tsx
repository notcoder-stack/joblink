import { Link } from '@inertiajs/react';
import CandidateLayout from '@/components/CandidateLayout';

type Notice = { id: string; message: string; read: boolean; timestamp: string; age: string };
type Props = {
    notifications: { data: Notice[]; prev_page_url: string | null; next_page_url: string | null };
    unread: boolean;
    csrf: string;
};

export default function Notifications({ notifications, unread, csrf }: Props) {
    const filterClass = 'rounded-full border border-[#ccd7e6] px-5 py-2 aria-[current=page]:bg-[#172942] aria-[current=page]:text-white';
    return (
        <CandidateLayout title="Notifications">
            <main className="mx-auto max-w-3xl px-5 py-10">
                <h1 className="mb-6 text-3xl font-bold">Notifications</h1>
                <div role="group" aria-label="Filter notifications" className="mb-6 flex gap-3">
                    <Link href="/notifications" aria-current={!unread ? 'page' : undefined} className={filterClass}>All</Link>
                    <Link href="/notifications?filter=unread" aria-current={unread ? 'page' : undefined} className={filterClass}>Unread</Link>
                </div>
                {notifications.data.length === 0 && <p>{unread ? 'You’re all caught up.' : 'No notifications yet.'}</p>}
                {notifications.data.map(notice => (
                    <form key={notice.id} method="post" action={'/notifications/' + notice.id}
                        className="flex items-start gap-4 border-b border-[#dce4ef] py-5">
                        <input type="hidden" name="_token" value={csrf} />
                        <input type="hidden" name="filter" value={unread ? 'unread' : 'all'} />
                        <span aria-hidden="true" className="rounded-xl bg-blue-50 px-3 py-2 text-blue-800">↗</span>
                        <button name="action" value="open" className={'min-w-0 flex-1 cursor-pointer text-left break-words ' + (notice.read ? '' : 'font-bold')}>
                            {!notice.read && <span className="sr-only">Unread. </span>}{notice.message}
                        </button>
                        <div className="text-right text-sm text-[#506480]">
                            <time dateTime={notice.timestamp}>{notice.age}</time>
                            <details className="relative">
                                <summary aria-label="Notification options" className="cursor-pointer list-none p-1">•••</summary>
                                <div className="absolute right-0 z-10 grid w-40 rounded-lg border border-[#ccd7e6] bg-white p-2 text-left shadow-md">
                                    <button name="action" value={notice.read ? 'unread' : 'read'} className="p-2 hover:bg-blue-50">Mark as {notice.read ? 'unread' : 'read'}</button>
                                    <button name="action" value="dismiss" className="p-2 hover:bg-blue-50">Dismiss</button>
                                </div>
                            </details>
                        </div>
                    </form>
                ))}
                <div className="mt-5 flex gap-6 text-[#174ea6]">
                    {notifications.prev_page_url && <Link href={notifications.prev_page_url}>Previous</Link>}
                    {notifications.next_page_url && <Link href={notifications.next_page_url}>Next</Link>}
                </div>
            </main>
        </CandidateLayout>
    );
}
