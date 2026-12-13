@extends('recruiter.layout')
@section('title', 'Access & permissions')
@section('content')
<h1>Access &amp; permissions</h1>
<h2>Users</h2>
<p>Only the owner of this employer account can manage its postings and review applications.</p>
<article class="listing">
    <h3>{{ auth()->user()->name }} · Owner</h3>
    <p>{{ auth()->user()->email }}</p>
</article>
@if($profile)
    <h2>Application integration</h2>
    <p>{{ $profile->view_token_hash ? 'An integration key is active.' : 'No integration key is active.' }}</p>
    <a href="{{ route('recruiter.settings', ['tab'=>'communications']) }}">Manage integration keys</a>
@endif
@endsection
