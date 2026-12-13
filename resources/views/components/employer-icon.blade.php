@props(['name'])
@php
    $paths = [
        'help' => 'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0ZM9 9a3 3 0 1 1 4.6 2.5Q12 12.5 12 14m0 3v.2',
        'bell' => 'M4 19h16l-2-3v-6a6 6 0 0 0-12 0v6zM12 4V2m-1 20h2',
        'mail' => 'M4 4h16q2 0 2 2v12q0 2-2 2H4q-2 0-2-2V6q0-2 2-2ZM2 6l10 7L22 6',
        'user' => 'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM4 20v-2c0-5 16-5 16 0v2q0 1-1 1H5q-1 0-1-1Z',
        'chevron' => 'm6 9 6 6 6-6',
        'billing' => 'M6 4h16v12H6zM2 8v12h16M17 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0Z',
        'settings' => 'M10 2h4l.6 2.8 2 .9 2.6-1.1 2 3.5-2 2v3.8l2 2-2 3.5-2.6-1.1-2 .9L14 22h-4l-.6-2.8-2-.9-2.6 1.1-2-3.5 2-2v-3.8l-2-2 2-3.5 2.6 1.1 2-.9ZM15.5 12a3.5 3.5 0 1 1-7 0 3.5 3.5 0 1 1 7 0Z',
        'company' => 'M2 4h20v16H2zM2 8h20M16 8v12M2 14h14',
        'star' => 'M12 2l3.1 6.5 7.1 1-5.1 5 1.2 7-6.3-3.3-6.3 3.3 1.2-7-5.1-5 7.1-1Z',
        'search' => 'M16 10a6.5 6.5 0 1 1-13 0 6.5 6.5 0 1 1 13 0Zm-2 5 7 7',
        'logout' => 'M10 3H3v18h7m-1-9h12m-5-5 5 5-5 5',
        'external' => 'M14 3h7v7m0-7L10 14M9 3H4q-1 0-1 1v16q0 1 1 1h16q1 0 1-1v-5',
    ];
@endphp
<svg class="employer-icon icon-{{ $name }}" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
    <path d="{{ $paths[$name] }}"/>
</svg>
