@extends(request()->boolean('panel') ? 'candidate.panel' : 'candidate.layout')
@section('title',$details['title'])
@section('content')
@unless(request()->boolean('panel'))
<a href="{{ route('home', request()->only('q','location','page')) }}">← Back to jobs</a>
@endunless
@auth
<form method="post" action="{{ route('my-jobs.update', $job) }}" class="actions">
    @csrf
    @if(!$entry)
        <button name="action" value="save">Save job</button>
    @else
        <a href="{{ route('my-jobs', ['tab' => $entry->archived ? 'archived' : ($entry->applied_at ? 'applied' : 'saved')]) }}">View in My jobs</a>
    @endif
</form>
@else
<a href="{{ route('login') }}">Sign in to save this job</a>
@endauth
@include('recruiter.ad')
<h3>How to apply</h3><p>Resume · {{ $details['resume'] }}</p>
@if(!empty($details['screening']))<p>Include your answers with your application.</p><p class="pre">{{ $details['screening'] }}</p>@endif
<a class="button" href="{{ $details['method'] === 'Website' ? $details['website'] : 'mailto:'.$details['application_email'].'?subject='.rawurlencode($details['title']) }}">Apply {{ $details['method'] === 'Website' ? 'on company website' : 'by email' }} →</a>
@endsection
@auth
@if(!$entry?->applied_at)
@section('application-tracking')
<form method="post" action="{{ route('my-jobs.update', $job) }}">@csrf
    <p>Already sent your application?</p><button name="action" value="apply">Mark as applied</button>
</form>
@endsection
@endif
@endauth
