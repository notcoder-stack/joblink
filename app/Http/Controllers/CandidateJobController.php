<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CandidateJobController extends Controller
{
    public function home(Request $request)
    {
        $query = JobPosting::where('status', 'published');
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
        $jobs = $query->latest('published_at')->orderByDesc('id')->simplePaginate(20)
            ->appends(array_filter($filters, fn ($term) => $term !== ''))
            ->through(fn (JobPosting $job) => [
                'id' => $job->id,
                'title' => $job->details['title'],
                'company' => $job->details['company'],
                'location' => $job->details['location'],
                'mobility' => $job->details['mobility'],
            ]);

        return inertia('Home', compact('jobs', 'filters'));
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
