<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title') · JobLink</title>
<link rel="stylesheet" href="{{ asset('recruiter.css') }}"></head>
<body><header class="top"><a class="brand" href="/employers">JobLink <small>Employers</small></a><nav>@auth <a href="{{ route('recruiter.dashboard') }}">Dashboard</a>
<details><summary>{{ auth()->user()->name }}</summary><div class="menu"><a href="{{ route('recruiter.settings') }}">Employer settings</a><a href="/profile">My profile</a><form action="/logout" method="post">@csrf<button>Sign out</button></form></div></details>@endauth
</nav></header><main class="@yield('width')">@yield('content')</main></body></html>
