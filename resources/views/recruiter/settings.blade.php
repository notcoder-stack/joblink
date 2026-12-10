@extends('recruiter.layout')
@section('title', 'Employer settings')
@section('content')
<h1>Employer settings</h1>
@if(session('status'))
    <p role="status">{{ session('status') }}</p>
@endif
<section class="review">
    <h2>Employer information</h2>
    <dl>
        <dt>Contact name</dt>
        <dd>{{ $profile ? $profile->first_name.' '.$profile->last_name : auth()->user()->name }}</dd>
        <dt>Account email</dt>
        <dd>{{ auth()->user()->email }}</dd>
        @if($profile)
            <dt>Company</dt><dd>{{ $profile->company }}</dd>
            <dt>Phone number</dt><dd>{{ $profile->phone ? trim($profile->dial_code.' '.$profile->phone) : 'Not provided' }}</dd>
            <dt>How you heard about JobLink</dt><dd>{{ $profile->referral ?? 'Not provided' }}</dd>
        @endif
    </dl>
    <a class="button" href="{{ route('recruiter.account', ['return_to' => 'settings']) }}">
        {{ $profile ? 'Edit employer information' : 'Add employer information' }}
    </a>
</section>
@if($profile)
<section class="review">
    <h2>Application view notifications</h2>
    <p>Connect your application system to notify candidates when your team opens their application.</p>
    <details><summary>Connection instructions</summary>
        <p>From your server, send an HTTPS POST to <code>{{ route('application-views.confirm') }}</code> when an application is first viewed. Use <code>Authorization: Bearer YOUR_KEY</code> and <code>Content-Type: application/json</code>.</p>
        <pre>{"job_id": 123, "candidate_email": "candidate@example.com"}</pre>
        <p>Use the JobLink job ID shown on your dashboard and the applicant’s JobLink account email. A 204 response confirms receipt, including repeat deliveries. A 409 means there is no matching tracked application yet. Retry after the candidate marks it as applied.</p>
    </details>
    @if($profile->view_token_hash)
        <p>An integration key is active. Replacing it disconnects the old key.</p>
    @endif
    <div class="actions">
        <form method="post" action="{{ route('recruiter.key.issue') }}">@csrf
            <button>{{ $profile->view_token_hash ? 'Replace integration key' : 'Generate integration key' }}</button>
        </form>
        @if($profile->view_token_hash)
        <form method="post" action="{{ route('recruiter.key.revoke') }}">@csrf @method('DELETE')
            <button>Revoke key</button>
        </form>
        @endif
    </div>
</section>
@endif
@endsection
