<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · JobLink.ma</title>
    <link rel="stylesheet" href="{{ asset('recruiter.css') }}">
    @if(request()->routeIs('applications.*'))
        <meta name="color-scheme" content="light">
        <link rel="stylesheet" href="{{ asset('application.css') }}?v={{ filemtime(public_path('application.css')) }}">
    @endif
</head>
<body>
    @if(request()->routeIs('my-jobs', 'applications.*'))
        @include('candidate.my-jobs-navbar')
    @else
    <header class="top">
        <a class="brand" href="/">JobLink.ma</a>
        <nav aria-label="Candidate navigation">
            <a href="/">Home</a>
            @auth
                <a href="{{ route('reviews.index') }}">Rate us</a>
                <a href="{{ route('my-jobs') }}" aria-label="Saved jobs" title="Saved jobs" style="display:grid;place-items:center;width:40px;height:40px">
                    <svg aria-hidden="true" viewBox="0 0 24 24" width="24" height="24" fill="currentColor">
                        <path d="M6 2h12a2 2 0 0 1 2 2v17a1 1 0 0 1-1.5.86L12 18l-6.5 3.86A1 1 0 0 1 4 21V4a2 2 0 0 1 2-2Z"/>
                    </svg>
                </a>
                <a href="/profile">My profile</a>
                @php($unreadCount = auth()->user()->unreadNotifications()->count())
                <a class="inbox-bell" href="{{ route('candidate.notifications') }}" title="Notifications" aria-label="Notifications, {{ $unreadCount }} unread" @if(request()->routeIs('candidate.notifications')) aria-current="page" @endif>
                    <svg aria-hidden="true" viewBox="0 0 24 24" width="24" height="24" fill="currentColor"><path d="M12 2a2 2 0 0 1 2 2c4 1 5 4 5 8v4l2 2v1H3v-1l2-2v-4c0-4 1-7 5-8a2 2 0 0 1 2-2zm-3 19h6a3 3 0 0 1-6 0z"/></svg>
                    @if($unreadCount)<small>{{ $unreadCount }}</small>@endif
                </a>
            @else
                <a href="{{ route('login') }}">Sign in</a>
            @endauth
        </nav>
    </header>
    @endif
    <main>@yield('content') @yield('application-tracking')</main>
</body>
</html>
