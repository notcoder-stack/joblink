<?php

namespace App\Http\Controllers;

use App\Mail\ApplicationConfirmation;
use App\Models\ApplicationDraft;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Models\User;
use App\Notifications\CandidateJobUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class JobApplicationController extends Controller
{
    private function profile(User $user): array
    {
        return $user->only(['name', 'email', 'phone', 'city', 'job_titles', 'job_types', 'relocation', 'available_now']);
    }

    private function version(User $user, JobPosting $job, ?ApplicationDraft $draft): string
    {
        return hash('sha256', serialize([$this->profile($user), $user->resume_path, $job->details, $draft?->getAttributes()]));
    }

    private function checkPosting(JobPosting $job, User $applicant): void
    {
        abort_unless($job->status === 'published' && $job->details['method'] === 'Email', 404);
        abort_if($job->user_id == $applicant->id, 403, 'You cannot apply to your own job posting.');
    }

    public function review(Request $request, JobPosting $job)
    {
        $this->checkPosting($job, $request->user());
        $user = $request->user()->fresh();
        $key = ['user_id' => $user->id, 'job_posting_id' => $job->id];
        if ($submitted = JobApplication::where($key)->first()) {
            return redirect()->route('applications.submitted', $submitted);
        }

        $draft = ApplicationDraft::where($key)->first();
        $path = $draft?->resume_path ?: $user->resume_path;
        $hasResume = $path && Storage::disk('local')->exists($path);

        return view('candidate.apply', [
            'job' => $job,
            'profile' => ($draft?->contact ?? []) + $this->profile($user),
            'answers' => $draft?->answers,
            'version' => $this->version($user, $job, $draft),
            'resumeName' => $hasResume ? ($draft?->resume_name ?: $user->resume_name ?: 'resume.pdf') : null,
            'resumeUrl' => $draft?->resume_path ? route('applications.draft-resume', $job) : route('profile.resume'),
        ]);
    }

    public function draftResume(Request $request, JobPosting $job)
    {
        $draft = ApplicationDraft::where('user_id', $request->user()->id)
            ->where('job_posting_id', $job->id)->whereNotNull('resume_path')->firstOrFail();

        return Storage::disk('local')->response($draft->resume_path, 'resume.pdf', [
            'Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], $request->boolean('preview') ? 'inline' : 'attachment');
    }

    public function saveDraft(Request $request, JobPosting $job)
    {
        return $this->persist($request, $job, true);
    }

    public function submit(Request $request, JobPosting $job)
    {
        return $this->persist($request, $job, false);
    }

    private function persist(Request $request, JobPosting $job, bool $saveDraft)
    {
        $disk = Storage::disk('local');
        $newFile = $replacedFile = null;
        try {
            $application = DB::transaction(function () use ($request, $job, $saveDraft, $disk, &$newFile, &$replacedFile) {
                $job = JobPosting::lockForUpdate()->findOrFail($job->id);
                $this->checkPosting($job, $request->user());
                $user = User::lockForUpdate()->findOrFail($request->user()->id);
                $key = ['user_id' => $user->id, 'job_posting_id' => $job->id];
                if ($existing = JobApplication::where($key)->first()) {
                    return $existing;
                }

                $draft = ApplicationDraft::where($key)->first();
                $data = $request->validate([
                    'version' => 'required|string',
                    'name' => 'sometimes|required|string|max:255',
                    'phone' => 'nullable|string|max:40',
                    'city' => 'nullable|string|max:255',
                    'resume' => 'nullable|file|mimes:pdf|max:5120',
                    'answers' => [$saveDraft || empty($job->details['screening']) ? 'nullable' : 'required', 'string', 'max:5000'],
                ]);
                if ($data['version'] !== $this->version($user, $job, $draft)) {
                    throw ValidationException::withMessages(['profile' => 'Your profile, draft or job changed. Review the details again before submitting.']);
                }

                $contact = array_intersect_key($data, array_flip(['name', 'phone', 'city'])) + ($draft?->contact ?? []);
                $path = $draft?->resume_path;
                $name = $draft?->resume_name;
                if ($upload = $request->file('resume')) {
                    $replacedFile = $path;
                    $path = $newFile = $upload->store('applications', 'local');
                    abort_unless($path, 500, 'Unable to save your resume.');
                    $name = Str::limit($upload->getClientOriginalName(), 255, '');
                }

                if ($saveDraft) {
                    ($draft ?? new ApplicationDraft)->forceFill($key + [
                        'contact' => $contact, 'answers' => $data['answers'] ?? null,
                        'resume_path' => $path, 'resume_name' => $name,
                    ])->save();

                    return null;
                }

                // A draft upload belongs only to this application. Snapshot shared profile files.
                if (!$path && $user->resume_path && $disk->exists($user->resume_path)) {
                    $newFile = 'applications/'.Str::uuid().'.pdf';
                    abort_unless($disk->copy($user->resume_path, $newFile), 500, 'Unable to copy your resume.');
                    $path = $newFile;
                    $name = $user->resume_name;
                }
                if (($path && !$disk->exists($path)) || (!$path && $job->details['resume'] === 'Required')) {
                    throw ValidationException::withMessages(['resume' => 'Upload your PDF resume before submitting.']);
                }

                $application = JobApplication::forceCreate($key + [
                    'profile' => $contact + $this->profile($user), 'resume_path' => $path,
                    'resume_name' => $name, 'answers' => $data['answers'] ?? null,
                ]);
                $draft?->delete();
                DB::table('candidate_jobs')->upsert([$key + ['applied_at' => now(), 'status' => 'Applied',
                    'archived' => false, 'created_at' => now(), 'updated_at' => now()]], array_keys($key),
                    ['applied_at', 'status', 'archived', 'updated_at']);

                return $application;
            });
        } catch (\Throwable $error) {
            if ($newFile) {
                $disk->delete($newFile);
            }
            throw $error;
        }

        if ($replacedFile) {
            $disk->delete($replacedFile);
        }
        if (!$application) {
            return redirect()->route('my-jobs')->with('message', 'Draft saved. Continue your application below.');
        }
        if ($application->wasRecentlyCreated) {
            $this->sendConfirmation($application, $job);
        }

        return redirect()->route('applications.submitted', $application);
    }

    private function sendConfirmation(JobApplication $application, JobPosting $job): void
    {
        try {
            $sent = Mail::to($application->profile['email'])->send(
                new ApplicationConfirmation($job->details['title'], $job->details['company'])
            );
            $transport = config('mail.mailers.'.config('mail.default').'.transport');
            if ($sent && !in_array($transport, ['log', 'array'], true)) {
                $application->confirmation_sent_at = now();
                $application->save();
            }
        } catch (\Throwable $error) {
            // Delivery failures must never invalidate a committed application.
            report($error);
        }
    }

    public function submitted(Request $request, JobApplication $application)
    {
        abort_unless($application->user_id == $request->user()->id, 404);

        return view('candidate.submitted', compact('application'));
    }

    public function feedback(Request $request, JobApplication $application)
    {
        abort_unless($application->user_id == $request->user()->id, 404);
        $application->ease = $request->validate(['ease' => 'required|in:Difficult,Neutral,Easy'])['ease'];
        $application->save();

        return redirect()->route('applications.submitted', $application);
    }

    public function inbox(Request $request)
    {
        $unread = $request->query('filter') === 'unread';
        $applications = JobApplication::with('job')->whereHas('job', fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($unread, fn ($query) => $query->whereNull('seen_at'))
            ->latest('id')->simplePaginate(20)->withQueryString();
        return view('recruiter.applications', compact('applications', 'unread'));
    }

    private function checkOwner(Request $request, JobApplication $application): void
    {
        abort_unless($application->job->user_id == $request->user()->id, 404);
    }

    public function show(Request $request, JobApplication $application)
    {
        $this->checkOwner($request, $application);
        JobApplication::whereKey($application->id)->whereNull('seen_at')->update(['seen_at' => now()]);
        return view('recruiter.application', compact('application'));
    }

    public function resume(Request $request, JobApplication $application)
    {
        $this->checkOwner($request, $application);
        abort_unless($application->resume_path, 404);
        return Storage::disk('local')->response($application->resume_path, 'resume.pdf', ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store']);
    }

    public function decide(Request $request, JobApplication $application)
    {
        $this->checkOwner($request, $application);
        $decision = $request->validate(['decision' => 'required|in:Accepted,Refused'])['decision'];
        DB::transaction(function () use ($application, $decision) {
            if (JobApplication::whereKey($application->id)->whereNull('decision')->update(['decision' => $decision])) {
                User::findOrFail($application->user_id)->notify(new CandidateJobUpdate(
                    'Your application for '.$application->job->details['title'].' was '.strtolower($decision).'.', 'applied'));
            }
        });
        return redirect()->route('applications.show', $application);
    }
}
