@extends('recruiter.layout')
@section('title','Hire with JobLink.ma')
@section('width','wide')
@section('content')
<section class="hero"><p>JobLink.ma for employers</p><h1>Find your next hire.</h1><p>Publish your opening and reach people looking for work.</p><a class="button" href="{{ route('recruiter.new') }}">Post a job →</a></section>
<h2>Manage your recruitment</h2><div class="cards">@foreach(['Create your posting' => 'Set the location, contract, salary and benefits.', 'Review the details' => 'Preview the listing as a candidate will see it.', 'Manage your jobs' => 'Return to drafts and close filled positions from your dashboard.'] as $heading => $copy)<article><h3>{{ $heading }}</h3><p>{{ $copy }}</p></article>@endforeach</div>
@endsection
