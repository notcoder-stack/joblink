<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    private const JOB_TYPES = ['Temporary', 'Apprenticeship', 'Freelance contract', 'Part-time', 'Internship', 'Contract', 'Full-time', 'Permanent'];

    public function show(Request $request): Response
    {
        $user = $request->user();
        $path = $user->getAttribute('resume_path');

        return inertia('Profile', [
            'preferences' => $user->searchPreferences() + $user->only(['job_titles', 'job_types', 'available_now']),
            'jobTypes' => self::JOB_TYPES,
            'resume' => $path && Storage::disk('local')->exists($path) ? [
                'name' => $user->getAttribute('resume_name') ?? 'resume.pdf',
                'uploadedAt' => gmdate(DATE_ATOM, Storage::disk('local')->lastModified($path)),
                'version' => sha1($path),
            ] : null,
        ]);
    }

    public function preferences(Request $request): RedirectResponse
    {
        // Accept submissions from older monthly-only profile forms.
        if ($request->has('monthly_pay')) {
            $request->merge(['minimum_pay' => $request->input('monthly_pay'), 'pay_period' => 'month']);
        }
        $data = $request->validate([
            'job_titles' => ['sometimes', 'array', 'list', 'max:20'],
            'job_titles.*' => ['required', 'string', 'max:120', 'distinct:ignore_case'],
            'minimum_pay' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'pay_period' => ['required_with:minimum_pay', Rule::in(['hour', 'day', 'week', 'month', 'year'])],
            'city' => ['nullable', 'string', 'max:255'],
            'remote_preference' => ['sometimes', 'required', Rule::in(['all', 'local', 'remote'])],
            'commute_minutes' => ['nullable', 'integer', 'between:0,1440'],
            'job_types' => ['sometimes', 'array', 'list', 'max:8'],
            'job_types.*' => ['required', 'string', Rule::in(self::JOB_TYPES), 'distinct'],
            'relocation' => ['nullable', 'string', 'max:255'],
            'available_now' => ['sometimes', 'boolean'],
        ]);
        $request->user()->forceFill($data)->save();

        if ($request->input('from') === 'home') {
            return to_route('home', $request->only('q', 'location'));
        }

        return to_route('profile');
    }

    public function uploadResume(Request $request): RedirectResponse
    {
        $request->validate(['resume' => ['required', 'file', 'mimes:pdf', 'extensions:pdf', 'max:5120']]);
        $path = $request->file('resume')->store('resumes', 'local');
        abort_if($path === false, 500);

        return $this->replaceResume($request, $path, mb_substr($request->file('resume')->getClientOriginalName(), 0, 255));
    }

    public function removeResume(Request $request): RedirectResponse
    {
        return $this->replaceResume($request, null);
    }

    private function replaceResume(Request $request, ?string $path, ?string $name = null): RedirectResponse
    {
        try {
            $old = DB::transaction(function () use ($request, $path, $name) {
                $user = $request->user()->newQuery()->whereKey($request->user()->getKey())->lockForUpdate()->firstOrFail();
                $previous = $user->getAttribute('resume_path');
                $user->forceFill(['resume_path' => $path, 'resume_name' => $name])->save();

                return $previous;
            }, attempts: 3);
        } catch (\Throwable $e) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return to_route('profile');
    }

    public function downloadResume(Request $request): StreamedResponse
    {
        $path = $request->user()->getAttribute('resume_path');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'resume.pdf', [
            'Cache-Control' => 'private, no-store',
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ], $request->boolean('preview') ? 'inline' : 'attachment');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'discoverable' => ['sometimes', 'boolean'],
        ]);
        $request->user()->forceFill($data)->save();

        return to_route('profile');
    }

    public function photo(Request $request): RedirectResponse
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
        $user = $request->user();
        $old = $user->getAttribute('profile_photo');
        $path = $request->file('photo')->store('profile-photos', 'local');
        abort_if($path === false, 500);
        $user->forceFill(['profile_photo' => $path])->save();
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return to_route('profile');
    }

    public function showPhoto(Request $request): StreamedResponse
    {
        $path = $request->user()->getAttribute('profile_photo');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: ['Cache-Control' => 'private, no-store']);
    }
}
