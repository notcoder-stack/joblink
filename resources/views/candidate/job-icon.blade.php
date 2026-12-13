<svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
    @switch($icon)
        @case('external')
            <path d="M14 3h7v7m0-7L10 14M9 4H4a1 1 0 0 0-1 1v15a1 1 0 0 0 1 1h15a1 1 0 0 0 1-1v-5"/>
            @break
        @case('save')
            <path d="M5 4q0-1 1-1h12q1 0 1 1v17l-7-4-7 4z"/>
            @break
        @case('share')
            <path d="M8 9H5q-1 0-1 1v10q0 1 1 1h14q1 0 1-1V10q0-1-1-1h-3M12 14V2m-4 4 4-4 4 4"/>
            @break
        @case('hide')
            <path d="M17 14h4V3h-4zm0-11H6q-1 0-1.5 1.5L2 12q-.5 2 1.5 2H9l-1 5q0 2 2 2l7-7"/>
            @break
        @case('pay')
            <rect x="2" y="5" width="20" height="14" rx="1" fill="currentColor"/>
            <circle cx="12" cy="12" r="3" fill="white"/><path stroke="white" stroke-width="1.4" d="M5 11V8h2m10 8h2v-3"/>
            @break
        @case('location')
            <path fill="currentColor" d="M12 22S4 14 4 10a8 8 0 1 1 16 0q0 4-8 12Z"/>
            <circle cx="12" cy="10" r="2.5" fill="white"/>
    @endswitch
</svg>
