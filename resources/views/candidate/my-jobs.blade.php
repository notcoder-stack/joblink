@extends('candidate.layout')
@section('title','My jobs')
@section('content')
<h1>My jobs</h1>
<nav class="job-tabs" aria-label="My job lists">
    @foreach(['saved'=>'Saved','applied'=>'Applied','interviews'=>'Interviews','archived'=>'Archived'] as $key=>$label)
        <a href="{{ route('my-jobs',['tab'=>$key]) }}" @if($key === $tab) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
@if(session('message'))<p role="status">{{ session('message') }}</p>@endif
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
@foreach($drafts as $posting)
    <article class="tracked-job">
        <div>
            <span class="job-state">Application draft</span>
            <h2>{{ $posting->details['title'] }}</h2>
            <p>{{ $posting->details['company'] }} · {{ $posting->details['location'] ?? '' }}</p>
        </div>
        <a class="button" href="{{ route('applications.review', $posting) }}">Continue application</a>
    </article>
@endforeach
@forelse($jobs as $entry)
    @php($details = json_decode($entry->details, true, flags: JSON_THROW_ON_ERROR))
    <article class="tracked-job">
        <div>
            <span class="job-state">{{ $entry->status }}</span>
            @if($entry->employer_viewed_at)
                <span class="job-state">Application viewed</span>
            @endif
            <h2>{{ $details['title'] }}</h2>
            <p>{{ $details['company'] }} · {{ $details['location'] }}</p>
            <p class="muted">{{ $entry->applied_at ? 'Applied' : 'Saved' }} on {{ \Illuminate\Support\Carbon::parse($entry->applied_at ?? $entry->created_at)->format('M j, Y') }}
                @if($entry->posting_status !== 'published') · Posting closed @endif
            </p>
        </div>
        <div class="actions">
            @if($entry->applied_at && !$entry->archived)
                <button type="button" data-open="status-{{ $entry->id }}">Update status</button>
            @endif
            <button type="button" data-open="manage-{{ $entry->id }}" aria-label="Manage {{ $details['title'] }}">Manage</button>
        </div>
        @if($entry->applied_at && !$entry->archived)
        <dialog id="status-{{ $entry->id }}" aria-labelledby="status-label-{{ $entry->id }}">
            <h2 id="status-label-{{ $entry->id }}">Update your application status</h2>
            <p class="muted">Only you can see these updates.</p>
            <form class="job-options" method="post" action="{{ route('my-jobs.update',$entry->job_posting_id) }}">
                @csrf<input type="hidden" name="action" value="status">
                @foreach(\App\Http\Controllers\MyJobsController::STATUSES as $status)
                    <button name="status" value="{{ $status }}">{{ $status }}{{ $entry->status === $status ? ' ✓' : '' }}</button>
                @endforeach
            </form>
            <form method="dialog"><button>Close</button></form>
        </dialog>
        @endif
        <dialog id="manage-{{ $entry->id }}" aria-labelledby="manage-label-{{ $entry->id }}">
            <h2 id="manage-label-{{ $entry->id }}">Manage {{ $entry->applied_at ? 'application' : 'saved job' }}</h2>
            <p>{{ $details['title'] }} · {{ $details['company'] }}</p>
            <details><summary>View job details</summary>@include('recruiter.ad')
                @if($entry->posting_status === 'published')<a href="{{ route('jobs.show',$entry->job_posting_id) }}">Open job and application instructions</a>@endif
            </details>
            <form class="job-options" method="post" action="{{ route('my-jobs.update',$entry->job_posting_id) }}">
                @csrf
                @if(!$entry->applied_at)
                    @if($entry->posting_status === 'published' && $entry->owner_id != $entry->user_id)
                        @if($details['method'] === 'Website')<button name="action" value="apply">Mark as applied</button>
                        @else<a href="{{ route('applications.review',$entry->job_posting_id) }}">Review application</a>@endif
                    @endif
                @endif
                @if($entry->bookmarked || !$entry->applied_at)
                    <button name="action" value="unsave">Remove saved job</button>
                @endif
                <button name="action" value="{{ $entry->archived ? 'restore' : 'archive' }}">{{ $entry->archived ? 'Restore' : 'Archive' }}</button>
                @if($entry->applied_at && $entry->status !== 'Withdrawn')
                    <details><summary>Withdraw application</summary>
                        <p>This records the withdrawal in My jobs. Contact the employer to withdraw your submitted application.</p>
                        <button name="action" value="withdraw">Mark as withdrawn</button>
                    </details>
                @endif
            </form>
            <details><summary>Report job</summary>
                <form method="post" action="{{ route('my-jobs.update',$entry->job_posting_id) }}">@csrf
                    <label>Reason for reporting<textarea name="reason" required minlength="5" maxlength="2000"></textarea></label>
                    <button name="action" value="report">Submit report</button>
                </form>
            </details>
            <form method="dialog"><button>Close</button></form>
        </dialog>
    </article>
@empty
    @if($drafts->isEmpty())<p>No jobs in this list yet.</p><a href="/">Browse jobs</a>@endif
@endforelse
<footer>
    @if($jobs->previousPageUrl())<a href="{{ $jobs->previousPageUrl() }}">Previous</a>@endif
    @if($jobs->nextPageUrl())<a href="{{ $jobs->nextPageUrl() }}">Next</a>@endif
</footer>
<script>
for (const trigger of document.querySelectorAll('[data-open]')) {
    trigger.addEventListener('click', () => document.getElementById(trigger.dataset.open).showModal());
}
</script>
@endsection
