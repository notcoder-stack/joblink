@extends('candidate.layout')
@section('title','Review application')
@section('content')
<header class="application-job panel">
    <strong>{{ $job->details['title'] }}</strong>
    <p>{{ $job->details['company'] }} @if(!empty($job->details['location'])) &ndash; {{ $job->details['location'] }} @endif</p>
</header>
<form class="application-review panel" method="post" enctype="multipart/form-data" action="{{ route('applications.submit', $job) }}">
    @csrf
    <input type="hidden" name="version" value="{{ $version }}">
    <button class="text-action save-close" formaction="{{ route('applications.draft', $job) }}" formnovalidate>Save and close</button>
    <div class="completion"><progress aria-label="Application progress" max="100" value="100"></progress>100%</div>
    @unless($errors->any())
        <div id="preparing" role="status" hidden>
            <svg width="200" height="188" viewBox="0 0 200 188" aria-hidden="true">
                <circle cx="100" cy="92" r="76" fill="#eeece9"/>
                <g class="paper">
                    <path fill="white" d="M86 13l85 19q-10 48-9 101l-88-20z"/>
                    <circle cx="124" cy="72" r="20" fill="#396ac1"/>
                    <path fill="#f59d79" d="M116 85a10 10 0 0 1 19 4 20 20 0 0 1-19-4"/>
                    <circle cx="124" cy="70" r="8" fill="#f59d79"/>
                </g>
                <g class="paper">
                    <path fill="white" d="M14 79l79-37q24 45 53 85l-82 41z"/>
                    <path stroke="#afd6f1" stroke-width="3.5" transform="rotate(-26 41 95)" d="M41 95h27m-27 9h56m-56 9h56m-56 9h56m-56 9h56m-56 9h56"/>
                </g>
            </svg>
            <strong>Preparing review</strong>
            <div class="loading-track"></div>
        </div>
        <script>
            // Show the preparation state while the browser loads the review and PDF.
            const preparing = document.getElementById('preparing');
            if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
                preparing.hidden = false;
                const reveal = () => { preparing.hidden = true; };
                window.addEventListener('load', () => setTimeout(reveal, Math.max(0, 850 - performance.now())), { once: true });
                setTimeout(reveal, 2400);
            }
        </script>
    @endunless
    <div id="review-fields">
        <h1>Review your application</h1>
        <p>You won’t be able to edit your application after you submit.</p>
        @foreach($errors->all() as $error)
            <p class="error" role="alert">{{ $error }}</p>
        @endforeach

        <div class="section-title">
            <h2>Contact information</h2>
            <button type="button" class="text-action" id="edit-contact" aria-controls="contact" hidden>Edit</button>
        </div>
        <div class="contact panel" id="contact">
            @foreach(['name' => 'Full name', 'email' => 'Email', 'phone' => 'Phone number', 'city' => 'City'] as $key => $label)
                @php
                    $value = $profile[$key] ?? '';
                    if ($key !== 'email' && is_string(old($key, ''))) {
                        $value = old($key, $value);
                    }
                @endphp
                <div>
                    <span>{{ $label }}</span>
                    <strong>{{ filled($value) ? $value : 'Not provided' }}</strong>
                    @if($key === 'email')
                        <small>Employers can contact you at this email address.</small>
                    @else
                        <input aria-label="{{ $label }}" name="{{ $key }}" type="{{ $key === 'phone' ? 'tel' : 'text' }}"
                            maxlength="{{ $key === 'phone' ? 40 : 255 }}" value="{{ $value }}" @required($key === 'name')>
                    @endif
                </div>
            @endforeach
            <small id="contact-hint">Changes apply only to this application.</small>
        </div>

        <div class="section-title">
            <h2>Resume</h2>
            <a id="download" href="{{ $resumeUrl }}" download="{{ $resumeName }}" @if(!$resumeName) hidden @endif>Download</a>
            <label class="text-action file-action" for="resume">{{ $resumeName ? 'Edit' : 'Upload' }}</label>
        </div>
        <div class="resume panel">
            <input id="resume" type="file" name="resume" accept=".pdf,application/pdf" aria-label="Choose PDF resume">
            <p id="resume-hint" @if($resumeName) hidden @endif>A resume is {{ strtolower($job->details['resume']) }} for this job. Choose a PDF up to 5 MB.</p>
            <div id="resume-content" @if(!$resumeName) hidden @endif>
                <a class="file-name" href="{{ $resumeUrl }}?preview=1" target="_blank" rel="noopener">
                    <svg width="18" height="20" aria-hidden="true" viewBox="0 0 18 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M2 0h9l6 6v12q0 2-2 2H2q-2 0-2-2V2Q0 0 2 0m8 2v5h5zM4 10v1.5h9V10zm0 4v1.5h9V14z"/>
                    </svg>
                    <span>{{ $resumeName }}</span>
                </a>
                <div id="resume-preview" aria-live="polite">
                    Open the file above to preview your resume.
                </div>
            </div>
            <p id="file-status" role="status"></p>
        </div>
        <div class="section-title"><h2>Profile details</h2></div>
        <dl class="panel contact">
            @foreach(['job_titles'=>'Preferred job titles', 'job_types'=>'Job types', 'relocation'=>'Relocation', 'available_now'=>'Available now'] as $key => $label)
                @php($value = $profile[$key] ?? null)
                <div>
                    <dt>{{ $label }}</dt>
                    <dd>{{ is_bool($value) ? ($value ? 'Yes' : 'No') : (is_array($value) ? (implode(', ', $value) ?: 'Unspecified') : ($value ?? 'Unspecified')) }}</dd>
                </div>
            @endforeach
        </dl>
        @if(!empty($job->details['screening']))
            <div class="section-title"><h2>Screening questions</h2></div>
            <label class="questions" for="answers">{{ $job->details['screening'] }}</label>
            <textarea name="answers" id="answers" maxlength="5000" rows="5" required>{{ is_string(old('answers')) ? old('answers') : $answers }}</textarea>
        @endif
        <p class="sharing">The employer will receive the information shown above.</p>
        <button type="submit" class="primary-action">Submit application</button>
    </div>
</form>
@vite('resources/js/application.js')
@endsection
