<?php

namespace App\Http\Controllers;

use App\Models\JobPosting;
use App\Models\User;
use App\Notifications\CandidateJobUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RecruiterController extends Controller
{
    public const CONTRACTS = ['Freelance', 'Fixed-term (CDD)', 'Permanent (CDI)', 'Part-time', 'Apprenticeship', 'Full-time', 'Temporary', 'Internship'];
    public const STEPS = [1 => 'Job basics', 'Hiring details', 'Pay and benefits', 'Job description', 'Application settings', 'Review your job'];
    private const NAME_RULES = ['first_name' => 'required|string|max:255', 'last_name' => 'required|string|max:255'];
    private const PHONE_RULES = ['dial_code' => 'nullable|regex:/^\+[0-9]{1,4}$/', 'phone' => 'nullable|regex:/^[0-9 ()-]{5,25}$/'];

    private function profile(Request $request)
    {
        return DB::table('employer_profiles')->where('user_id', $request->user()->id)->first();
    }

    public function account(Request $request)
    {
        return view('recruiter.account', ['profile' => $this->profile($request)]);
    }

    public function settings(Request $request)
    {
        if ($request->query('tab') === 'access') {
            return view('recruiter.access', ['profile' => $this->profile($request)]);
        }

        return view('recruiter.settings', [
            'profile' => $this->profile($request),
            'communications' => $request->query('tab') === 'communications',
        ]);
    }

    public function updateSettings(Request $request)
    {
        $user = $request->user();
        $field = $request->input('field');
        if ($field === 'email') {
            $data = $request->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user)],
            ]);
            if ($user->email !== $data['email']) {
                $user->email = $data['email'];
                $user->email_verified_at = null;
                $user->save();
            }
        } else {
            $rules = match ($field) {
                'name' => self::NAME_RULES,
                'phone' => self::PHONE_RULES,
                'role' => ['role' => 'present|nullable|string|max:255'],
                'hiring_responsibilities' => ['hiring_responsibilities' => 'present|nullable|string|max:1000'],
                'language' => ['language' => 'required|string|max:60'],
                default => abort(422),
            };
            abort_unless($this->profile($request), 404);
            DB::table('employer_profiles')->where('user_id', $user->id)->update($request->validate($rules));
        }

        return redirect()->route('recruiter.settings')->with('status', 'Changes saved.');
    }

    public function saveAccount(Request $request)
    {
        $fields = $request->validate([
            'company' => 'required|string|max:255', 'referral' => 'nullable|string|max:100',
            ...self::NAME_RULES, ...self::PHONE_RULES,
        ]);
        DB::table('employer_profiles')->updateOrInsert(['user_id' => $request->user()->id], $fields);
        return $request->input('return_to') === 'settings'
            ? redirect()->route('recruiter.settings')->with('status', 'Employer information saved.')
            : redirect()->route('recruiter.new');
    }

    public function dashboard(Request $request)
    {
        $jobs = JobPosting::where('user_id', $request->user()->id)->latest('updated_at')->get();
        return view('recruiter.dashboard', compact('jobs'));
    }

    public function start(Request $request)
    {
        $profile = $this->profile($request);
        if (!$profile) {
            return redirect()->route('recruiter.account');
        }
        return view('recruiter.wizard', ['job' => new JobPosting, 'step' => 1, 'details' => [
            'company' => $profile->company, 'language' => $profile->language,
        ]]);
    }

    private function checkDraft(Request $request, JobPosting $job, int $step): void
    {
        abort_unless($job->user_id == $request->user()->id, 404);
        abort_unless($job->status === 'draft' && $step >= 1 && $step <= $job->step, 409);
    }

    public function edit(Request $request, JobPosting $job, int $step)
    {
        $this->checkDraft($request, $job, $step);
        return view('recruiter.wizard', ['job' => $job, 'step' => $step, 'details' => $job->details]);
    }

    private function rules(int $step, Request $request): array
    {
        return match ($step) {
            1 => ['title' => 'required|string|max:160', 'company' => 'required|string|max:255', 'language' => 'required|string|max:60',
                'country' => 'required|string|max:100', 'mobility' => ['required', Rule::in(['On-site','Hybrid','Remote'])], 'location' => 'required|string|max:160'],
            2 => ['contracts' => 'required|array|min:1', 'contracts.*' => ['required', 'distinct', Rule::in(self::CONTRACTS)],
                'timeline' => 'required|string|max:100', 'openings' => 'required|integer|min:1|max:9999', 'duration' => 'nullable|string|max:100'],
            3 => ['pay_mode' => ['required', Rule::in(['Undisclosed','Range','Starting at','Up to','Exact'])],
                'pay' => 'exclude_if:pay_mode,Undisclosed|required|numeric|min:0|max:999999999',
                'maximum' => 'exclude_unless:pay_mode,Range|required|numeric|gte:pay|max:999999999',
                'frequency' => ['exclude_if:pay_mode,Undisclosed','required', Rule::in(['hour','day','week','month','year'])], 'benefits' => 'nullable|string|max:1500'],
            4 => ['description' => 'required|string|min:30|max:20000'],
            5 => ['method' => ['required', Rule::in(['Email','Website'])],
                'website' => 'exclude_unless:method,Website|required|url:http,https|max:1000', 'resume' => ['required',Rule::in(['Required','Optional'])], 'screening' => 'nullable|string|max:2000'],
        };
    }

    public function save(Request $request, int $step, ?JobPosting $job = null)
    {
        return DB::transaction(function () use ($request, $step, $job) {
            if ($job) {
                $job = JobPosting::lockForUpdate()->findOrFail($job->id);
                $this->checkDraft($request, $job, $step);
            } else {
                abort_unless($step === 1 && $this->profile($request), 403);
                $job = new JobPosting;
                $job->user_id = $request->user()->id;
            }
            if ($step === 6) {
                $job->status = 'published';
                $job->published_at = now();
            } else {
                $fields = $request->validate($this->rules($step, $request));
                $details = $job->details ?? [];
                foreach (array_keys($this->rules($step, $request)) as $key) {
                    unset($details[$key]);
                }
                $job->details = array_merge($details, $fields);
                $job->step = max($job->step ?? 1, $step + 1);
            }
            $job->save();
            return $step === 6 || $request->input('action') === 'exit'
                ? redirect()->route('recruiter.dashboard')
                : redirect()->route('recruiter.edit', [$job, $step + 1]);
        });
    }

    public function preview(Request $request, JobPosting $job)
    {
        $this->checkDraft($request, $job, 4);
        $details = $job->details;
        if ($request->has('description')) {
            $details['description'] = $request->validate(['description' => 'nullable|string|max:20000'])['description'] ?? '';
        }
        return view('recruiter.ad', compact('details'));
    }

    public function close(Request $request, JobPosting $job)
    {
        abort_unless($job->user_id == $request->user()->id, 404);
        DB::transaction(function () use ($job) {
            if (!JobPosting::whereKey($job->id)->where('status', 'published')->update(['status' => 'closed'])) {
                return;
            }
            User::join('candidate_jobs', 'users.id', '=', 'candidate_jobs.user_id')
                ->where('candidate_jobs.job_posting_id', $job->id)->where('candidate_jobs.archived', false)
                ->select('users.*', 'candidate_jobs.applied_at')
                ->chunkById(100, function ($candidates) use ($job) {
                    foreach ($candidates as $candidate) {
                        $candidate->notify(new CandidateJobUpdate(
                            $job->details['company'].' closed the posting for '.$job->details['title'].'.',
                            $candidate->applied_at ? 'applied' : 'saved'
                        ));
                    }
                }, 'users.id', 'id');
        });
        return redirect()->route('recruiter.dashboard');
    }
}
