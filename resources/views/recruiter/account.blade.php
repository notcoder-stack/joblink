@extends('recruiter.layout')
@section('title','Employer account')
@section('content')
<h1>{{ $profile ? 'Edit employer information' : 'Create your employer account' }}</h1>
<form method="post">@csrf
@if(request('return_to') === 'settings')
<input type="hidden" name="return_to" value="settings">
@endif
@php($details = (array) $profile)
@include('recruiter.field',['name'=>'company','label'=>'Company name','required'=>true])
<div class="row">@include('recruiter.field',['name'=>'first_name','label'=>'First name','default'=>str(auth()->user()->name)->before(' ')->toString(),'required'=>true])
@include('recruiter.field',['name'=>'last_name','label'=>'Last name','required'=>true])</div>
@include('recruiter.field',['name'=>'referral','label'=>'How did you hear about us?','options'=>['','Search engine','Recommendation','Social media','Other']])
<div class="row">@include('recruiter.field',['name'=>'dial_code','label'=>'Calling code','default'=>'+212','limit'=>5])
@include('recruiter.field',['name'=>'phone','label'=>'Phone number','type'=>'tel','limit'=>25])</div>
<p class="muted">Your phone number is private and used for account communications.</p>
<footer>
@if(request('return_to') === 'settings')
<a href="{{ route('recruiter.settings') }}">Cancel</a><button class="button">Save employer information</button>
@else
<a href="/">I’m looking for a job</a><button class="button">Continue →</button>
@endif
</footer></form>
@endsection
