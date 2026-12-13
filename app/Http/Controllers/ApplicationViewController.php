<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use App\Models\User;
use App\Notifications\CandidateJobUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApplicationViewController extends Controller
{
    public function issueKey(Request $request)
    {
        $token = Str::random(64);
        $updated = DB::table('employer_profiles')->where('user_id', $request->user()->id)
            ->update(['view_token_hash' => hash('sha256', $token)]);
        abort_unless($updated, 404);

        return response()->view('recruiter.integration-key', compact('token'))
            ->header('Cache-Control', 'no-store');
    }

    public function revokeKey(Request $request)
    {
        DB::table('employer_profiles')->where('user_id', $request->user()->id)->update(['view_token_hash' => null]);
        return redirect()->route('recruiter.settings', ['tab' => 'communications'])->with('status', 'Integration key revoked.');
    }

    public function confirm(Request $request)
    {
        $token = $request->bearerToken();
        abort_unless($token, 401);
        $owner = DB::table('employer_profiles')->where('view_token_hash', hash('sha256', $token))->value('user_id');
        abort_unless($owner, 401);
        $fields = $request->validate(['job_id' => 'required|integer|min:1', 'candidate_email' => 'required|email|max:255']);
        $job = JobPosting::where('user_id', $owner)->findOrFail($fields['job_id']);

        DB::transaction(function () use ($fields, $job) {
            $candidate = User::where('email', $fields['candidate_email'])->first();
            $query = DB::table('candidate_jobs')->where('job_posting_id', $job->id)
                ->where('user_id', $candidate?->id)->whereNotNull('applied_at');
            $entry = $query->lockForUpdate()->first();
            abort_unless($entry, 409, 'No matching tracked application yet.');
            if ($query->whereNull('employer_viewed_at')->update(['employer_viewed_at' => now()])) {
                $candidate->notify(new CandidateJobUpdate(
                    $job->details['company'].' viewed your application for '.$job->details['title'].'.',
                    $entry->archived ? 'archived' : 'applied'
                ));
            }
        }, 3);

        return response()->noContent();
    }
}
