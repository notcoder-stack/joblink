@extends('recruiter.layout')
@section('title','Recruiter dashboard')
@section('width','wide')
@section('content')
<div class="heading"><h1>Your jobs</h1><a class="button" href="{{ route('recruiter.new') }}">Post a job →</a></div>
<div class="search"><label>Title or location<input id="query" type="search"></label><label>Status<select id="status"><option value="">All statuses</option>@foreach(['draft','published','closed'] as $status)<option value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach</select></label></div>
<div class="table"><table><thead><tr><th>Job title</th><th>Location</th><th>Status</th><th>Published</th><th>Actions</th></tr></thead><tbody>
@foreach($jobs as $job)<tr data-status="{{ $job->status }}" data-search="{{ $job->details['title'].' '.$job->details['location'] }}"><td>{{ $job->details['title'] }}<br><small>Job ID {{ $job->id }}</small></td><td>{{ $job->details['location'] }}</td><td>{{ ucfirst($job->status) }}</td><td>{{ $job->published_at?->format('d M Y') ?? '—' }}</td><td>
@if($job->status === 'draft')<a href="{{ route('recruiter.edit',[$job,$job->step]) }}">Finish posting</a>
@elseif($job->status === 'published')<form class="inline" action="{{ route('recruiter.close',$job) }}" method="post">@csrf<button>Close job</button></form>@endif</td></tr>@endforeach
</tbody></table></div><p id="count" aria-live="polite"></p>
<script>
const query=document.querySelector('#query'), statusFilter=document.querySelector('#status');
function filterJobs(){let count=0; for(const row of document.querySelectorAll('tbody tr')){row.hidden=!(row.dataset.search.toLowerCase().includes(query.value.trim().toLowerCase()) && (!statusFilter.value || statusFilter.value===row.dataset.status)); if(!row.hidden) count++;}document.querySelector('#count').textContent=count+' matching jobs';}
query.oninput=statusFilter.onchange=filterJobs;filterJobs();
</script>
@endsection
