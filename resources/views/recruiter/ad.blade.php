<article class="ad"><h2>{{ $details['title'] }}</h2><p>{{ $details['company'] }} · {{ $details['location'] }}, {{ $details['country'] }}</p>
<p>{{ $details['mobility'] }} · {{ implode(' · ', $details['contracts'] ?? []) }}</p>
@if(($details['pay_mode'] ?? 'Undisclosed') !== 'Undisclosed')
<p><strong>Pay</strong> @include('recruiter.pay')</p>@endif
@if(!empty($details['duration']))<p>Contract duration · {{ $details['duration'] }}</p>@endif
@if(!empty($details['benefits']))<p>Benefits · {{ $details['benefits'] }}</p>@endif
<hr>@include('recruiter.description')</article>
