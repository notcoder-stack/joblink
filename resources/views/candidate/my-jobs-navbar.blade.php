<nav class="jobs-navbar" aria-label="Main navigation">
    <div class="jobs-nav-links">
        <a class="jobs-logo" href="/" aria-label="JobLink.ma home"><img src="{{ asset('joblink-mark.svg') }}" width="32" height="32" alt="">JobLink.ma</a>
        <a href="/">Home</a>
        <a href="{{ route('reviews.index') }}">Rate us</a>
    </div>
    <div class="jobs-nav-actions">
        <a class="jobs-nav-icon" href="{{ route('my-jobs') }}" @if(request()->routeIs('my-jobs')) aria-current="page" @endif aria-label="Saved jobs" title="Saved jobs">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 2h12a2 2 0 0 1 2 2v17a1 1 0 0 1-1.5.86L12 18l-6.5 3.86A1 1 0 0 1 4 21V4a2 2 0 0 1 2-2Z"/></svg>
        </a>
        <button class="jobs-nav-icon" disabled aria-label="Messages" title="Messages unavailable">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill-rule="evenodd" d="M2 3h20v15H8l-5 5v-5H2zm4 5v2h12V8zm0 4v2h8v-2z"/></svg>
        </button>
        @php($unreadCount = auth()->user()->unreadNotifications()->count())
        <a class="jobs-nav-icon inbox-bell" href="{{ route('candidate.notifications') }}" aria-label="Notifications, {{ $unreadCount }} unread" title="Notifications">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a2 2 0 0 1 2 2c4 1 5 4 5 8v4l2 2v1H3v-1l2-2v-4c0-4 1-7 5-8a2 2 0 0 1 2-2zm-3 19h6a3 3 0 0 1-6 0z"/></svg>
            @if($unreadCount)<small>{{ $unreadCount }}</small>@endif
        </a>
        <details>
            <summary class="jobs-nav-icon" aria-label="Account options"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7" r="5"/><path d="M2 21v-2c0-7 20-7 20 0v2q0 1-2 1H4q-2 0-2-1Z"/></svg></summary>
            <div class="menu">
                <a href="{{ route('profile') }}">My profile</a>
                <form method="post" action="{{ route('logout') }}">@csrf<button>Sign out</button></form>
            </div>
        </details>
        <a class="jobs-employers" href="{{ route('recruiter.home') }}">Employers / Post Job</a>
    </div>
</nav>
