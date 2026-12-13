import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import CandidateLayout from '@/components/CandidateLayout';

const topics = { app: 'App experience', posting: 'Job posting' };
type Topic = keyof typeof topics;
type Feedback = { topic: Topic; rating: number; comment: string };
type Review = Feedback & { id: number; author: string; mine: boolean; date: string };
type Props = {
    reviews: { data: Review[]; next_page_url: string | null; prev_page_url: string | null };
    topic: Topic | null;
    average: number | null;
    total: number;
    myReviews: Feedback[];
    notice: string | null;
};

const scores = [1, 2, 3, 4, 5];
const scoreLabels = ['Choose a rating', 'Poor', 'Fair', 'Good', 'Very good', 'Excellent'];

function Star({ filled }: { filled: boolean }) {
    return (
        <svg aria-hidden="true" viewBox="0 0 24 24" className="size-full" fill={filled ? 'currentColor' : 'none'}
            stroke="currentColor" strokeWidth="1.6" strokeLinejoin="round">
            <path d="m12 2 3.1 6.4 7 .99-5.05 4.96 1.2 7L12 18l-6.25 3.35 1.2-7L1.9 9.39l7-.99Z" />
        </svg>
    );
}

function ReviewForm({ topic, existing }: { topic: Topic; existing?: Feedback }) {
    const form = useForm<Feedback>(existing ?? { topic, rating: 0, comment: '' });
    const [hover, setHover] = useState(0);
    const rating = hover || form.data.rating;
    return (
        <form className="mt-6" onSubmit={event => {
            event.preventDefault();
            form.post('/rate-us');
        }}>
            <fieldset>
                <legend className="font-semibold">Your rating</legend>
                <div className="-ml-1 flex flex-wrap items-center gap-x-2">
                    <div className="flex" onMouseLeave={() => setHover(0)}>
                        {scores.map(score => (
                            <label key={score} className="cursor-pointer" onMouseEnter={() => setHover(score)}>
                                <input type="radio" name="rating" value={score} className="peer sr-only"
                                    checked={form.data.rating === score} required
                                    onChange={() => form.setData('rating', score)}
                                    aria-label={score + (score === 1 ? ' star' : ' stars')} />
                                <span className={'block size-11 rounded-lg p-1.5 peer-focus-visible:ring-2 peer-focus-visible:ring-blue-700 ' +
                                    (score <= rating ? 'text-amber-500' : 'text-slate-400')}>
                                    <Star filled={score <= rating} />
                                </span>
                            </label>
                        ))}
                    </div>
                    <span className="pl-1 text-sm text-slate-600">{scoreLabels[rating]}</span>
                </div>
                {form.errors.rating && <p role="alert" className="text-red-700">{form.errors.rating}</p>}
            </fieldset>
            <label className="mt-5 block font-semibold" htmlFor={'review-' + topic}>Your review</label>
            <textarea id={'review-' + topic} rows={5} required maxLength={1500}
                value={form.data.comment} onChange={event => form.setData('comment', event.target.value)}
                placeholder={topic === 'app' ? 'How was it finding jobs or applying on JobLink.ma?' : 'How was it creating and publishing your job post?'}
                className="mt-2 block w-full resize-y rounded-xl border border-slate-300 bg-white p-3 placeholder:text-slate-500" />
            <div className="mt-1 text-right text-xs text-slate-500">{form.data.comment.length} / 1500</div>
            {form.errors.comment && <p role="alert" className="text-red-700">{form.errors.comment}</p>}
            <p className="mt-2 text-sm leading-5 text-slate-600">Other members will see your first name and review. Leave out private contact details.</p>
            <div className="mt-5 flex flex-wrap items-center gap-4">
                <button disabled={form.processing || !form.data.rating || !form.data.comment.trim()}
                    className="min-h-11 flex-1 cursor-pointer rounded-xl bg-[#194fa8] px-4 py-3 font-semibold text-white hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-60">
                    {existing ? 'Update review' : 'Post review'}
                </button>
                {existing && (
                    <button type="button" className="cursor-pointer py-2 text-sm font-semibold text-red-700 hover:underline"
                        disabled={form.processing} onClick={() => {
                            if (window.confirm('Remove your review for ' + topics[topic] + '?')) {
                                form.delete('/rate-us/' + topic);
                            }
                        }}>
                        Delete review
                    </button>
                )}
            </div>
        </form>
    );
}

function ReviewItem({ review }: { review: Review }) {
    return (
        <article className="border-t border-slate-200 py-6">
            <header className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex min-w-0 items-center gap-3">
                    <span aria-hidden="true" className="grid size-10 shrink-0 place-items-center rounded-full bg-[#e8efff] text-lg font-bold text-[#194fa8]">
                        {Array.from(review.author)[0]?.toUpperCase()}
                    </span>
                    <div className="min-w-0">
                        <h3 className="font-bold break-words">{review.author}{review.mine && ' (you)'}</h3>
                        <p className="text-sm text-slate-600">{topics[review.topic]} · <time dateTime={review.date}>
                            {new Date(review.date).toLocaleDateString('en-GB', { dateStyle: 'medium', timeZone: 'UTC' })}
                        </time></p>
                    </div>
                </div>
                <div className="flex gap-0.5" role="img" aria-label={review.rating + ' out of 5 stars'}>
                    {scores.map(score => (
                        <span className={'size-5 ' + (score <= review.rating ? 'text-amber-500' : 'text-slate-300')} key={score}>
                            <Star filled={score <= review.rating} />
                        </span>
                    ))}
                </div>
            </header>
            <p dir="auto" className="mt-3 leading-7 break-words whitespace-pre-wrap text-slate-700">{review.comment}</p>
        </article>
    );
}

export default function RateUs({ reviews, topic, average, total, myReviews, notice }: Props) {
    const [selected, setSelected] = useState<Topic>(topic ?? 'app');
    const options = Object.keys(topics) as Topic[];
    return (
        <CandidateLayout title="Rate us">
            <main className="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
                <h1 className="text-4xl font-bold tracking-tight">Rate us</h1>
                <p className="mt-2 text-lg text-slate-600">Share your experience with JobLink.ma and <a href="#community" className="text-[#174ea6] underline underline-offset-4">read other members’ reviews</a>.</p>
                {notice && <p role="status" className="mt-5 rounded-xl bg-green-50 px-4 py-3 text-green-900">{notice}</p>}
                <div className="mt-8 grid items-start gap-9 lg:grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] lg:gap-14">
                    <section className="rounded-3xl border border-[#dce5f4] bg-[#f4f8ff] p-5 sm:p-7">
                        <h2 className="text-2xl font-bold">Your feedback</h2>
                        <div role="group" aria-label="Review topic" className="mt-5 grid grid-cols-2 rounded-xl bg-[#e3ecfa] p-1">
                            {options.map(option => (
                                <button key={option} type="button" aria-pressed={selected === option}
                                    onClick={() => setSelected(option)}
                                    className="min-h-11 cursor-pointer rounded-lg px-1 py-2 text-sm font-semibold text-slate-600 aria-pressed:bg-white aria-pressed:text-[#174ea6] aria-pressed:shadow-sm sm:text-base">
                                    {topics[option]}
                                </button>
                            ))}
                        </div>
                        {options.map(option => {
                            const existing = myReviews.find(item => item.topic === option);
                            return (
                                <div key={option} hidden={option !== selected}>
                                    <ReviewForm key={existing ? 'saved' : 'new'} topic={option} existing={existing} />
                                </div>
                            );
                        })}
                    </section>
                    <section id="community" className="scroll-mt-6" aria-label="Community reviews">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <h2 className="text-2xl font-bold">Community reviews</h2>
                            <div className="flex items-center gap-2">
                                {average !== null && <>
                                    <span className="size-6 text-amber-500"><Star filled /></span>
                                    <strong className="text-xl">{average.toFixed(1)} / 5</strong>
                                </>}
                                <span className="text-sm text-slate-600">{total} {total === 1 ? 'review' : 'reviews'}</span>
                            </div>
                        </div>
                        <div className="my-5 flex flex-wrap gap-2" role="group" aria-label="Filter reviews">
                            {[null, ...options].map(filter => (
                                <Link key={filter ?? 'all'} href={filter ? '/rate-us?topic=' + filter : '/rate-us'}
                                    preserveState preserveScroll aria-current={filter === topic ? 'page' : undefined}
                                    className="rounded-full border border-slate-200 px-2 py-2 text-xs font-semibold hover:bg-slate-50 sm:px-3 sm:text-sm aria-[current=page]:border-[#c2d7ff] aria-[current=page]:bg-[#e6efff] aria-[current=page]:text-[#174ea6]">
                                    {filter ? topics[filter] : 'All reviews'}
                                </Link>
                            ))}
                        </div>
                        {reviews.data.length === 0 && (
                            <div className="rounded-2xl border border-dashed border-slate-300 px-5 py-12 text-center">
                                <span className="mx-auto block size-10 text-[#4d77bc]"><Star filled={false} /></span>
                                <h3 className="mt-4 text-lg font-semibold">No reviews here yet</h3>
                                <p className="mt-1 text-slate-600">Be the first to share your experience.</p>
                            </div>
                        )}
                        {reviews.data.map(review => <ReviewItem key={review.id} review={review} />)}
                        <div className="flex justify-between font-semibold text-[#174ea6]">
                            {reviews.prev_page_url && <Link preserveState href={reviews.prev_page_url}>Previous</Link>}
                            {reviews.next_page_url && <Link preserveState className="ml-auto" href={reviews.next_page_url}>Next</Link>}
                        </div>
                    </section>
                </div>
            </main>
        </CandidateLayout>
    );
}
