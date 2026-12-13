<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <base target="_top">
    <title>@yield('title') · JobLink.ma</title>
    <link rel="stylesheet" href="{{ asset('recruiter.css') }}">
</head>
<body><main class="job-detail-panel">@yield('content') @yield('application-tracking')</main></body>
</html>
