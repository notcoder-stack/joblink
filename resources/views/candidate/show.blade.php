@extends(request()->boolean('panel') ? 'candidate.panel' : 'candidate.layout')
@section('title',$details['title'])
@section('content')
@php
    $owner = auth()->check() && $job->user_id == auth()->id();
    $external = $details['method'] === 'Website';
@endphp
@unless(request()->boolean('panel'))
<a href="{{ route('home', request()->only('q','location','page')) }}">← Back to jobs</a>
@endunless
<div id="hidden-job" hidden>Job hidden. <button type="button" id="restore-job">Undo</button></div>
<article class="job-post">
    <header>
        <h1>{{ $details['title'] }}</h1>
        <a class="post-company" href="{{ route('home', ['q' => $details['company']]) }}" target="_blank" rel="noopener">
            {{ $details['company'] }} @include('candidate.job-icon', ['icon'=>'external'])
        </a>
        <div>{{ $details['location'] }}</div>
        @if($owner)<p>You cannot apply to your own job posting.</p>@endif
        <div class="post-actions">
            @unless($owner)
                @guest
                    <a class="post-apply" href="{{ route('login') }}">Sign in to apply</a>
                @else
                    @if($external)
                        <a class="post-apply" href="{{ $details['website'] }}" target="_blank" rel="noopener">
                            Apply on company site @include('candidate.job-icon', ['icon'=>'external'])
                        </a>
                    @else
                        <a class="post-apply" href="{{ route('applications.review', $job) }}">Review application</a>
                    @endif
                @endguest
            @endunless
            <div class="post-tools">
                @guest
                    <a href="{{ route('login') }}" aria-label="Sign in to save this job" title="Sign in to save this job">@include('candidate.job-icon', ['icon'=>'save'])</a>
                @else
                    @php($saved = (bool) $entry?->bookmarked)
                    <form method="post" id="job-bookmark" action="{{ route('my-jobs.update', $job) }}">
                        @csrf
                        <input type="hidden" name="from" value="job">
                        <button name="action" value="{{ $saved ? 'unsave' : 'save' }}"
                            aria-pressed="{{ $saved ? 'true' : 'false' }}"
                            aria-label="{{ $saved ? 'Unsave job' : 'Save job' }}" title="{{ $saved ? 'Unsave job' : 'Save job' }}">
                            @include('candidate.job-icon', ['icon'=>'save'])
                        </button>
                    </form>
                @endguest
                <button type="button" id="hide-job" aria-label="Hide job" title="Hide job">@include('candidate.job-icon', ['icon'=>'hide'])</button>
                <button type="button" id="share-job" aria-label="Share job" title="Share job" data-url="{{ route('jobs.show', $job) }}">@include('candidate.job-icon', ['icon'=>'share'])</button>
            </div>
        </div>
        <div role="status" id="share-status"></div>
    </header>
    <section class="post-facts">
        <h2>Job details</h2>
        <p>@include('candidate.job-icon', ['icon'=>'pay'])
            @if(($details['pay_mode'] ?? 'Undisclosed') === 'Undisclosed')
                Pay information not provided
            @else
                @include('recruiter.pay')
            @endif
        </p>
        <p>@include('candidate.job-icon', ['icon'=>'location']) {{ $details['location'] }}, {{ $details['country'] }}</p>
        <div>{{ implode(' · ', [$details['mobility'], ...($details['contracts'] ?? [])]) }}</div>
        @if(!empty($details['duration']))<div>Contract duration · {{ $details['duration'] }}</div>@endif
        @if(!empty($details['benefits']))<div>Benefits · {{ $details['benefits'] }}</div>@endif
    </section>
    <section>
        <h2>Full job description</h2>
        @include('recruiter.description')
        @unless($owner)
            <h3>How to apply</h3><p>Resume · {{ $details['resume'] }}</p>
            @auth
                @if(!empty($details['screening']))<p>Include your answers with your application.</p><p class="pre">{{ $details['screening'] }}</p>@endif
                @if(!$entry?->applied_at && $external)
                    <form method="post" action="{{ route('my-jobs.update', $job) }}">@csrf
                        <p>Already sent your application?</p><button name="action" value="apply">Mark as applied</button>
                    </form>
                @endif
            @endauth
        @endunless
    </section>
</article>
<script>
    const bookmark = document.getElementById('job-bookmark');
    if (bookmark && window.parent !== window) {
        const button = bookmark.querySelector('button');
        window.addEventListener('message', event => {
            if (event.origin !== location.origin || event.source !== window.parent || event.data?.type !== 'bookmark-state') return;
            const { saved, pending } = event.data;
            button.disabled = pending;
            button.value = saved ? 'unsave' : 'save';
            button.title = saved ? 'Unsave job' : 'Save job';
            button.setAttribute('aria-label', button.title);
            button.setAttribute('aria-pressed', String(saved));
        });
        bookmark.addEventListener('submit', event => {
            event.preventDefault();
            window.parent.postMessage('toggle-bookmark', location.origin);
        });
    }
    const post = document.querySelector('.job-post');
    const notice = document.getElementById('hidden-job');
    function hidePost(hidden) {
        post.hidden = hidden;
        notice.hidden = !hidden;
        document.getElementById(hidden ? 'restore-job' : 'hide-job').focus();
    }
    document.getElementById('hide-job').onclick = () => hidePost(true);
    document.getElementById('restore-job').onclick = () => hidePost(false);
    const share = document.getElementById('share-job');
    share.onclick = async () => {
        const url = share.dataset.url;
        try {
            if (navigator.share) {
                await navigator.share({ title: document.title, url });
                return;
            }
        } catch (error) {
            if (error.name === 'AbortError') return;
        }
        try {
            await navigator.clipboard.writeText(url);
            document.getElementById('share-status').textContent = 'Job link copied';
        } catch {
            window.prompt('Copy this job link', url);
        }
    };
</script>
@endsection
