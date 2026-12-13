@extends('recruiter.layout')
@section('title', 'Employer settings')
@section('width', 'employer-settings')
@push('styles')
<link rel="stylesheet" href="{{ asset('employer-settings.css') }}?v={{ filemtime(public_path('employer-settings.css')) }}">
@endpush
@section('content')
@php
    $accountUrl = route('recruiter.account', ['return_to' => 'settings']);
@endphp
<header class="account-banner">
    <h1>Your employer account</h1>
    <p>Options to manage your personal info and preferences</p>
</header>
<div class="account-body">
    <nav class="account-tabs" aria-label="Employer settings">
        <a href="{{ route('recruiter.settings') }}" @unless($communications) aria-current="page" @endunless>Profile</a>
        <a href="{{ route('recruiter.settings', ['tab'=>'communications']) }}" @if($communications) aria-current="page" @endif>Communications</a>
    </nav>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($communications)
        @if($profile)
            @include('recruiter.communications')
        @else
            <p><a href="{{ $accountUrl }}">Add employer information</a> to manage application notifications.</p>
        @endif
    @else
        @php
            $user = auth()->user();
            $rows = [
                'name' => ['Name', $profile ? $profile->first_name.' '.$profile->last_name : $user->name],
                'email' => ['Email', $user->email, 'Change email address'],
                'phone' => ['Phone', $profile?->phone ? trim($profile->dial_code.' '.$profile->phone) : 'Not provided', 'Change phone number'],
                'role' => ['Role', $profile?->role],
                'hiring_responsibilities' => ['Hiring responsibilities', $profile?->hiring_responsibilities],
            ];
        @endphp
        <section class="account-card">
            <div class="account-heading">
                <h2>
                    <svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true">
                        <rect width="32" height="32" rx="9" fill="#edf3ff"/>
                        <circle cx="16" cy="12" r="3.5" fill="currentColor"/>
                        <path fill="currentColor" d="M9 22v-1c0-5.2 14-5.2 14 0v1q0 1-1 1H10q-1 0-1-1Z"/>
                    </svg>
                    Personal info
                </h2>
                <a href="{{ $accountUrl }}">{{ $profile ? $profile->company.' · Edit employer information' : 'Add employer information' }}</a>
            </div>
            <p>Your name and/or role may be visible to job seekers and other members of your organization.</p>
            @foreach($rows as $field => $row)
                @include('recruiter.setting-row')
            @endforeach
        </section>
        <section class="account-card" aria-label="Language">
            @include('recruiter.setting-row', ['field'=>'language', 'row'=>['Language', $profile?->language ?? 'French']])
        </section>
        <script>
            document.querySelectorAll('[data-editor]').forEach(button => {
                button.addEventListener('click', () => document.getElementById(button.dataset.editor).showModal());
            });
            document.querySelectorAll('.account-editor').forEach(dialog => {
                dialog.querySelector('[data-cancel]').addEventListener('click', () => dialog.close());
                if (dialog.querySelector('[role="alert"]')) dialog.showModal();
            });
        </script>
    @endif
</div>
@endsection
