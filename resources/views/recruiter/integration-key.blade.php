@extends('recruiter.layout')
@section('title', 'Application system key')
@section('content')
<h1>Application system key</h1>
<label>Copy this key into your application system’s secret settings.
    <input readonly value="{{ $token }}" autocomplete="off">
</label>
<p>You can replace or revoke the key in Employer settings.</p>
<a href="{{ route('recruiter.settings', ['tab' => 'communications']) }}">Return to Communications</a>
@endsection
