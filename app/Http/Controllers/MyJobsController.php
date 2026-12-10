<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use App\Notifications\CandidateJobUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MyJobsController extends Controller
{
    public const STATUSES = ['Applied', 'Interviewing', 'Offer received', 'Hired', 'Not selected by employer', 'No longer interested'];

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'saved');
        abort_unless(in_array($tab, ['saved', 'applied', 'interviews', 'archived'], true), 404);
        $query = DB::table('candidate_jobs as tracked')
            ->join('job_postings as job', 'job.id', '=', 'tracked.job_posting_id')
            ->where('tracked.user_id', $request->user()->id)
            ->where('tracked.archived', $tab === 'archived');
        match ($tab) {
            'saved' => $query->whereNull('tracked.applied_at'),
            'applied' => $query->whereNotNull('tracked.applied_at'),
            'interviews' => $query->where('tracked.status', 'Interviewing'),
            default => null,
        };
        $jobs = $query->select('tracked.*', 'job.details', 'job.status as posting_status')
            ->orderByDesc('tracked.updated_at')->orderByDesc('tracked.id')->simplePaginate(20)->withQueryString();
        return view('candidate.my-jobs', compact('jobs', 'tab'));
    }

    public function update(Request $request, JobPosting $job)
    {
        $action = $request->validate(['action' => ['required', Rule::in(['save', 'unsave', 'apply', 'status', 'archive', 'restore', 'withdraw', 'report'])]])['action'];
        $key = ['user_id' => $request->user()->id, 'job_posting_id' => $job->id];
        $tab = DB::transaction(function () use ($request, $job, $key, $action) {
            $query = DB::table('candidate_jobs')->where($key);
            if (in_array($action, ['save', 'apply'], true)) {
                abort_unless($job->status === 'published', 404);
                DB::table('candidate_jobs')->insertOrIgnore($key + ['created_at' => now(), 'updated_at' => now()]);
            }
            $entry = $query->lockForUpdate()->first();
            abort_unless($entry, 404);
            $tab = $entry->applied_at ? 'applied' : 'saved';
            switch ($action) {
                case 'save':
                    break;
                case 'unsave':
                    abort_if($entry->applied_at, 409);
                    $query->delete();
                    break;
                case 'apply':
                    if (!$entry->applied_at) {
                        $query->update(['applied_at' => now(), 'status' => 'Applied', 'archived' => false, 'updated_at' => now()]);
                        $request->user()->notify(new CandidateJobUpdate(
                            'Your application to '.$job->details['company'].' for '.$job->details['title'].' was added to My jobs.',
                            'applied'
                        ));
                    }
                    $tab = 'applied';
                    break;
                case 'status':
                    abort_unless($entry->applied_at, 409);
                    $status = $request->validate(['status' => ['required', Rule::in(self::STATUSES)]])['status'];
                    $query->update(['status' => $status, 'updated_at' => now()]);
                    $tab = $status === 'Interviewing' ? 'interviews' : 'applied';
                    break;
                case 'withdraw':
                    abort_unless($entry->applied_at, 409);
                    $query->update(['status' => 'Withdrawn', 'archived' => true, 'updated_at' => now()]);
                    $tab = 'archived';
                    break;
                case 'archive':
                case 'restore':
                    $query->update(['archived' => $action === 'archive', 'updated_at' => now()]);
                    if ($action === 'archive') {
                        $tab = 'archived';
                    }
                    break;
                case 'report':
                    $reason = $request->validate(['reason' => 'required|string|min:5|max:2000'])['reason'];
                    DB::table('job_reports')->upsert([$key + ['reason' => $reason, 'created_at' => now(), 'updated_at' => now()]], array_keys($key), ['reason', 'updated_at']);
                    $tab = $entry->archived ? 'archived' : $tab;
                    break;
            }
            return $tab;
        }, 3);
        return redirect()->route('my-jobs', ['tab' => $tab])->with('message', $action === 'report' ? 'Job report recorded.' : 'My jobs updated.');
    }
}
