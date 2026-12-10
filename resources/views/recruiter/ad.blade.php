<article class="ad"><h2>{{ $details['title'] }}</h2><p>{{ $details['company'] }} · {{ $details['location'] }}, {{ $details['country'] }}</p>
<p>{{ $details['mobility'] }} · {{ implode(' · ', $details['contracts'] ?? []) }}</p>
@if(($details['pay_mode'] ?? 'Undisclosed') !== 'Undisclosed')
<p><strong>Pay</strong> {{ in_array($details['pay_mode'], ['Up to','Starting at']) ? $details['pay_mode'] : '' }} {{ number_format($details['pay'],2) }}@if($details['pay_mode'] === 'Range') – {{ number_format($details['maximum'],2) }}@endif MAD per {{ $details['frequency'] }}</p>@endif
@if(!empty($details['duration']))<p>Contract duration · {{ $details['duration'] }}</p>@endif
@if(!empty($details['benefits']))<p>Benefits · {{ $details['benefits'] }}</p>@endif
<hr><div class="description">{!! Illuminate\Support\Str::markdown($details['description'] ?? '', ['html_input'=>'strip','allow_unsafe_links'=>false, 'max_nesting_level'=>20]) !!}</div></article>
