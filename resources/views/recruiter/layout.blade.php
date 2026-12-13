<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title') · JobLink.ma</title>
<meta name="color-scheme" content="only light">
<link rel="stylesheet" href="{{ asset('recruiter.css') }}">
<link rel="stylesheet" href="{{ asset('employer-nav.css') }}?v={{ filemtime(public_path('employer-nav.css')) }}">
@stack('styles')</head>
<body>
@include('recruiter.navbar')
<main class="@yield('width')">@yield('content')</main>
</body></html>
