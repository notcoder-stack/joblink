<header class="employer-bar">
    <a class="employer-logo" href="{{ route('recruiter.home') }}">
        <img src="{{ asset('joblink-mark.svg') }}" width="32" height="32" alt="">
        JobLink.ma <small>Employers</small>
    </a>
    @auth
        @php
            $employer = auth()->user();
            $company = DB::table('employer_profiles')->where('user_id', $employer->id)->value('company');
            $newApplications = \App\Models\JobApplication::whereNull('seen_at')
                ->whereHas('job', fn ($query) => $query->where('user_id', $employer->id))->count();
            $organizationUrl = route('recruiter.account', ['return_to' => 'settings']);
            $accessUrl = route('recruiter.settings', ['tab' => 'access']);
        @endphp
        <nav class="employer-main" aria-label="Recruitment">
            <a href="{{ route('recruiter.dashboard') }}" @if(request()->routeIs('recruiter.dashboard')) aria-current="page" @endif>Dashboard</a>
            <a href="{{ route('applications.inbox') }}" @if(request()->routeIs('applications.inbox','applications.show')) aria-current="page" @endif>Applications</a>
        </nav>
        <nav class="employer-tools" aria-label="Employer tools">
            <details name="employer-tools">
                <summary aria-label="Help" title="Help"><x-employer-icon name="help"/><span>Help</span></summary>
                <div class="employer-popup employer-help">
                    <h2>Hiring help</h2>
                    <p>Start a job post, finish a draft from your dashboard, or review candidates in Applications.</p>
                    <a href="{{ route('recruiter.new') }}">Post a job</a>
                    <a href="{{ route('recruiter.dashboard') }}">Manage job postings</a>
                    <a href="{{ route('recruiter.settings', ['tab'=>'communications']) }}">Manage application notifications</a>
                </div>
            </details>
            <a class="employer-alerts" href="{{ route('applications.inbox', ['filter'=>'unread']) }}" aria-label="Notifications, {{ $newApplications }} new applications" title="Notifications">
                <x-employer-icon name="bell"/><span>Notifications</span>
                @if($newApplications)<strong>{{ $newApplications }} new</strong>@endif
            </a>
            <button type="button" disabled aria-label="Messages" title="Messaging is unavailable"><x-employer-icon name="mail"/><span>Messages</span></button>
            <details class="employer-account" name="employer-tools">
                <summary title="{{ $employer->email }}" aria-label="Account options for {{ $employer->email }}">
                    <x-employer-icon name="user"/><span>{{ $employer->email }}</span><x-employer-icon name="chevron"/>
                </summary>
                <div class="employer-popup">
                    <section>
                        <h2>{{ $company ?: 'Employer account' }}</h2>
                        <button type="button" disabled title="Billing is unavailable"><x-employer-icon name="billing"/>Billing and invoices</button>
                        <a href="{{ route('recruiter.settings') }}"><x-employer-icon name="settings"/>Employer settings</a>
                        @if($company)
                            <a href="{{ route('home', ['q'=>$company]) }}" target="_blank" rel="noopener" title="Search jobs for {{ $company }}">
                                <x-employer-icon name="company"/>Company page<x-employer-icon name="external"/>
                            </a>
                        @else
                            <a href="{{ $organizationUrl }}"><x-employer-icon name="company"/>Set up company</a>
                        @endif
                        <a href="{{ $accessUrl }}"><x-employer-icon name="user"/>Users</a>
                        <a href="{{ route('reviews.index') }}"><x-employer-icon name="star"/>Rate us</a>
                    </section>
                    <section>
                        <h2>{{ $employer->email }}</h2>
                        <a href="{{ route('profile') }}" title="My profile"><x-employer-icon name="settings"/>Account settings</a>
                        <a href="{{ route('home') }}" target="_blank" rel="noopener"><x-employer-icon name="search"/>Visit JobLink.ma for job seekers<x-employer-icon name="external"/></a>
                        <form action="{{ route('logout') }}" method="post">@csrf<button><x-employer-icon name="logout"/>Sign out</button></form>
                    </section>
                </div>
            </details>
        </nav>
        <script>
            (() => {
                const tools = document.querySelector('.employer-tools');
                const closeOutside = event => {
                    for (const menu of tools.querySelectorAll('details[open]')) {
                        if (!menu.contains(event.target)) menu.open = false;
                    }
                };
                document.addEventListener('click', closeOutside);
                document.addEventListener('focusin', closeOutside);
                tools.addEventListener('keydown', event => {
                    const menu = event.target.closest('details[open]');
                    if (event.key === 'Escape' && menu) {
                        menu.open = false;
                        menu.querySelector('summary').focus();
                    }
                });
            })();
        </script>
    @endauth
</header>
@if(request()->routeIs('recruiter.settings') || (request()->routeIs('recruiter.account') && request('return_to') === 'settings'))
    <nav class="employer-sections" aria-label="Settings">
        <strong>Settings</strong>
        <a href="{{ route('recruiter.settings') }}" @if(request()->routeIs('recruiter.settings') && request('tab') !== 'access') aria-current="page" @endif>Your account</a>
        <a href="{{ $organizationUrl }}" @if(request()->routeIs('recruiter.account')) aria-current="page" @endif>Organization</a>
        <a href="{{ $accessUrl }}" @if(request('tab') === 'access') aria-current="page" @endif>Access &amp; permissions</a>
    </nav>
@endif
