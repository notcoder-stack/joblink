@extends('recruiter.layout')
@section('title','Candidate application')
@section('content')
<a href="{{ route('applications.inbox') }}">Back to applications</a>
<h1>{{ $application->profile['name'] }}</h1>
<p>Application for {{ $application->job->details['title'] }}</p>
@include('candidate.application-profile',['profile'=>$application->profile])
<h2>Submitted CV</h2>
@if($application->resume_path)<a href="{{ route('applications.resume',$application) }}" target="_blank" rel="noopener">{{ $application->resume_name ?: 'View CV' }}</a>@else<p>No CV submitted.</p>@endif
@if($application->answers)<h2>Screening answers</h2><p class="pre">{{ $application->answers }}</p>@endif
<h2>Decision</h2>
@if($application->decision)<p role="status">{{ $application->decision }}</p>
@else
<form method="post" action="{{ route('applications.decide',$application) }}">@csrf
    <button name="decision" value="Accepted">Accept</button>
    <button name="decision" value="Refused">Refuse</button>
</form>
@endif
@endsection
