@extends('candidate.layout')
@section('title','Application submitted')
@section('content')
<section class="receipt">
    <h1>Your application has been submitted!</h1>
    <div class="confirmation panel">
        <svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="10.5" fill="#20692f"/>
            <path d="m7.8 12 3 3 5.5-5.7" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
        </svg>
        <p>
            @if($application->confirmation_sent_at)
                We sent a confirmation email to
            @else
                Contact email for this application
            @endif
            <strong>{{ $application->profile['email'] }}</strong>
        </p>
    </div>
    <h2>Keep track of your applications</h2>
    <p>Check your application status in <a href="{{ route('my-jobs', ['tab'=>'applied']) }}">My Jobs
        <svg width="14" height="14" aria-hidden="true" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7">
            <path d="M7 2H2v12h12V9M10 2h4v4m0-4L7 9"/>
        </svg></a>.</p>
    <form class="feedback" action="{{ route('applications.feedback', $application) }}" method="post">
        @csrf
        <h3>How easy was this application process?</h3>
        <div>
            @foreach(['Difficult'=>'M7.5 16Q12 11 16.5 16', 'Neutral'=>'M9 15h6', 'Easy'=>'M7.5 14Q12 19 16.5 14'] as $label=>$mouth)
                <button name="ease" value="{{ $label }}" aria-pressed="{{ $application->ease === $label ? 'true' : 'false' }}">
                    <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="10.75"/>
                        <path stroke-linecap="round" d="M9 9h.1m5.8 0h.1 {{ $mouth }}"/>
                    </svg>
                    {{ $label }}
                </button>
            @endforeach
        </div>
        @if($application->ease)<p role="status">Thanks for your feedback!</p>@endif
    </form>
    <a class="return-search panel" href="{{ url('/') }}">Return to job search</a>
</section>
@endsection
