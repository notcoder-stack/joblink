<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CandidateJobController extends Controller
{
    public function home(Request $request)
    {
        $query = JobPosting::select('job_postings.*')->where('job_postings.status', 'published');
        $user = $request->user();
        $filters = [];
        foreach (['q' => ['title','company','description'], 'location' => ['location','country','mobility']] as $param => $keys) {
            $term = trim($request->string($param)->toString());
            $filters[$param] = $term;
            if ($term !== '') {
                $query->where(function ($query) use ($keys, $term) {
                    foreach ($keys as $key) {
                        $query->orWhereLike('details->'.$key, '%'.$term.'%');
                    }
                });
            }
        }
        if ($user) {
            $this->personalize($query, $user);
        }
        $jobs = $query->latest('published_at')->orderByDesc('job_postings.id')->simplePaginate(20)
            ->appends(array_filter($filters, fn ($term) => $term !== ''))
            ->through(fn (JobPosting $job) => [
                'id' => $job->id,
                'title' => $job->details['title'],
                'company' => $job->details['company'],
                'location' => $job->details['location'],
                'mobility' => $job->details['mobility'],
                'easy_apply' => ($job->details['method'] ?? null) === 'Email',
                'multiple' => ($job->details['openings'] ?? 1) > 1,
                'pay' => JobPosting::payLabel($job->details),
                'saved' => (bool) $job->bookmarked,
                'minutes' => $job->minutes,
            ]);

        return inertia('Home', [
            'jobs' => $jobs, 'filters' => $filters, 'preferences' => $user?->searchPreferences(),
        ]);
    }

    private function personalize(Builder $query, User $user): void
    {
        $query->addSelect(['bookmarked' => DB::table('candidate_jobs')->select('bookmarked')
            ->whereColumn('job_posting_id', 'job_postings.id')->where('user_id', $user->id)]);

        if ($user->remote_preference === 'remote') {
            $query->where('details->mobility', 'Remote');
        } elseif ($user->remote_preference === 'local') {
            $query->whereIn('details->mobility', ['On-site', 'Hybrid']);
        }

        $grammar = $query->getQuery()->getGrammar();
        if ($user->commute_minutes !== null) {
            $query->leftJoin('candidate_commutes as trip', function ($join) use ($user) {
                $join->on('trip.job_posting_id', '=', 'job_postings.id')->where('trip.user_id', $user->id);
            })->addSelect('trip.minutes');
            $mobility = $grammar->wrap('details->mobility');
            $query->orderByRaw("CASE WHEN $mobility = 'Remote' OR trip.minutes <= ? THEN 0
                WHEN trip.minutes IS NULL THEN 1 ELSE 2 END", [$user->commute_minutes]);
        }

        if ($user->minimum_pay !== null) {
            // Compare annual equivalents before pagination. A range can match at its upper end.
            $periods = ['hour' => 2080, 'day' => 260, 'week' => 52, 'month' => 12, 'year' => 1];
            $annual = $user->minimum_pay * $periods[$user->pay_period];
            $mode = $grammar->wrap('details->pay_mode');
            $amount = $grammar->wrap('details->pay');
            $max = $grammar->wrap('details->maximum');
            $frequency = $grammar->wrap('details->frequency');
            $factor = "CASE $frequency";
            foreach ($periods as $period => $count) {
                $factor .= " WHEN '$period' THEN $count";
            }
            $factor .= ' END';
            $query->orderByRaw("CASE WHEN $mode IS NULL OR $mode = 'Undisclosed' THEN 1
                WHEN CAST(CASE WHEN $mode = 'Range' THEN $max ELSE $amount END AS DECIMAL(16,2))
                    * ($factor) >= CAST(? AS DECIMAL(18,2)) THEN 0 ELSE 2 END", [$annual]);
        }

        if ($user->relocation !== 'Anywhere' && $user->remote_preference !== 'remote') {
            $cities = collect(explode(',', $user->relocation ?? ''))->push($user->city)
                ->map(fn ($city) => mb_strtolower(trim((string) $city)))->filter()->unique()->values();
            if ($cities->isNotEmpty()) {
                $location = $grammar->wrap('details->location');
                $bindings = $cities->map(fn () => '?')->implode(',');
                $query->orderByRaw("CASE WHEN LOWER($location) IN ($bindings) THEN 0 ELSE 1 END", $cities->all());
            }
        }
    }

    public function commute(Request $request, JobPosting $job)
    {
        abort_unless($job->status === 'published' && $job->details['mobility'] !== 'Remote', 404);
        $minutes = $request->validate(['minutes' => 'present|nullable|integer|between:0,1440'])['minutes'];
        $key = ['user_id' => $request->user()->id, 'job_posting_id' => $job->id];
        if ($minutes === null) {
            DB::table('candidate_commutes')->where($key)->delete();
        } else {
            DB::table('candidate_commutes')->upsert([$key + ['minutes' => $minutes]], array_keys($key), ['minutes']);
        }

        return back();
    }

    public function listings(Request $request)
    {
        return redirect()->route('home', $request->only('q', 'location', 'page'));
    }

    public function show(Request $request, JobPosting $job)
    {
        abort_unless($job->status === 'published', 404);
        $entry = $request->user() ? DB::table('candidate_jobs')->where('user_id', $request->user()->id)
            ->where('job_posting_id', $job->id)->first() : null;
        return view('candidate.show', ['details' => $job->details, 'job' => $job, 'entry' => $entry]);
    }
}
