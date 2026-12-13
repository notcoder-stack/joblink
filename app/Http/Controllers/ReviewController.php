<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Response;

class ReviewController extends Controller
{
    private const TOPICS = ['app', 'posting'];

    public function index(Request $request): Response
    {
        $userId = $request->user()->id;
        $topic = $request->query('topic');
        abort_unless($topic === null || in_array($topic, self::TOPICS, true), 404);

        $query = DB::table('reviews')->when($topic, fn ($query) => $query->where('topic', $topic));
        $summary = (clone $query)->selectRaw('COUNT(*) as total, AVG(rating) as average')->first();
        $reviews = $query->join('users', 'users.id', '=', 'reviews.user_id')
            ->select('reviews.id', 'reviews.user_id', 'reviews.rating', 'reviews.comment', 'reviews.topic', 'reviews.updated_at', 'users.name')
            ->orderByDesc('reviews.updated_at')->orderByDesc('reviews.id')
            ->simplePaginate(10)->appends(['topic' => $topic])
            ->through(function ($review) use ($userId) {
                $firstName = str($review->name)->trim()->before(' ')->toString();

                return [
                    'id' => $review->id,
                    'author' => str_contains($firstName, '@') || $firstName === '' ? 'Member' : $firstName,
                    'mine' => $review->user_id == $userId,
                    'topic' => $review->topic,
                    'rating' => (int) $review->rating,
                    'comment' => $review->comment,
                    'date' => substr($review->updated_at, 0, 10),
                ];
            });

        return inertia('RateUs', [
            'reviews' => $reviews,
            'topic' => $topic,
            'total' => (int) $summary->total,
            'average' => $summary->total ? round($summary->average, 1) : null,
            'myReviews' => DB::table('reviews')->where('user_id', $userId)->get(['topic', 'rating', 'comment']),
            'notice' => $request->session()->get('review_notice'),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'topic' => ['required', 'string', Rule::in(self::TOPICS)],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'max:1500'],
        ]);
        $now = now();
        DB::table('reviews')->upsert(
            [$data + ['user_id' => $request->user()->id, 'created_at' => $now, 'updated_at' => $now]],
            ['user_id', 'topic'], ['rating', 'comment', 'updated_at']
        );

        return to_route('reviews.index')->with('review_notice', 'Your review is now visible to other members.');
    }

    public function destroy(Request $request, string $topic): RedirectResponse
    {
        abort_unless(in_array($topic, self::TOPICS, true), 404);
        DB::table('reviews')->where('user_id', $request->user()->id)->where('topic', $topic)->delete();

        return to_route('reviews.index')->with('review_notice', 'Your review was removed.');
    }
}
