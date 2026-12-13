@extends('recruiter.layout')
@section('title','Applications')
@section('content')
<h1>{{ $unread ? 'New applications' : 'Applications' }}</h1>
@if($unread)<a href="{{ route('applications.inbox') }}">View all applications</a>@endif
@forelse($applications as $application)
<article class="listing">
    <h2><a href="{{ route('applications.show',$application) }}">{{ $application->profile['name'] }} · {{ $application->job->details['title'] }}</a></h2>
    <p>{{ $application->decision ?? ($application->seen_at ? 'Reviewed' : 'New application') }} · {{ $application->created_at->format('M j, Y') }}</p>
</article>
@empty<p>{{ $unread ? 'No new applications.' : 'No applications yet.' }}</p>@endforelse
{{ $applications->links() }}
@endsection
