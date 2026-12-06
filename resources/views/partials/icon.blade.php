@php
    $name = $name ?? 'circle';
@endphp
<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('home')
            <path d="M3 11.5 12 4l9 7.5" />
            <path d="M5.5 10v9h13v-9" />
            <rect x="10" y="14" width="4" height="5" />
            @break

        @case('calendar')
            <rect x="3.5" y="5" width="17" height="15" rx="2" />
            <line x1="3.5" y1="9.5" x2="20.5" y2="9.5" />
            <line x1="8" y1="3" x2="8" y2="7" />
            <line x1="16" y1="3" x2="16" y2="7" />
            @break

        @case('users')
            <circle cx="9" cy="8" r="3" />
            <path d="M3.5 20c0-3.5 2.5-6 5.5-6s5.5 2.5 5.5 6" />
            <circle cx="17.5" cy="9" r="2.3" />
            <path d="M15.7 20c0-2.6 1.7-4.6 4-5" />
            @break

        @case('building')
            <rect x="4.5" y="3" width="15" height="18" rx="1" />
            <line x1="4.5" y1="9" x2="19.5" y2="9" />
            <line x1="4.5" y1="15" x2="19.5" y2="15" />
            <line x1="10" y1="21" x2="10" y2="15" />
            <line x1="14" y1="21" x2="14" y2="15" />
            @break

        @case('logout')
            <path d="M9 4H5.5a1.5 1.5 0 0 0-1.5 1.5v13A1.5 1.5 0 0 0 5.5 20H9" />
            <line x1="20" y1="12" x2="10.5" y2="12" />
            <polyline points="16.5 8 20 12 16.5 16" />
            @break

        @case('plus')
            <line x1="12" y1="5" x2="12" y2="19" />
            <line x1="5" y1="12" x2="19" y2="12" />
            @break

        @case('check-circle')
            <circle cx="12" cy="12" r="9" />
            <polyline points="8 12.5 11 15.5 16 9" />
            @break

        @case('alert-triangle')
            <path d="M10.9 4.5 2.9 18a1.7 1.7 0 0 0 1.5 2.5h15.2a1.7 1.7 0 0 0 1.5-2.5L13.1 4.5a1.3 1.3 0 0 0-2.2 0Z" />
            <line x1="12" y1="10" x2="12" y2="13.5" />
            <circle cx="12" cy="16.8" r="0.15" fill="currentColor" />
            @break

        @case('clock')
            <circle cx="12" cy="12" r="9" />
            <polyline points="12 7 12 12 16 14" />
            @break

        @case('menu')
            <line x1="4" y1="7" x2="20" y2="7" />
            <line x1="4" y1="12" x2="20" y2="12" />
            <line x1="4" y1="17" x2="20" y2="17" />
            @break

        @case('x')
            <line x1="6" y1="6" x2="18" y2="18" />
            <line x1="18" y1="6" x2="6" y2="18" />
            @break

        @case('mail')
            <rect x="3.5" y="5.5" width="17" height="13" rx="1.5" />
            <polyline points="4 6.5 12 13 20 6.5" />
            @break

        @case('chevron-right')
            <polyline points="9 6 15 12 9 18" />
            @break

        @case('arrow-right')
            <line x1="5" y1="12" x2="19" y2="12" />
            <polyline points="13 6 19 12 13 18" />
            @break

        @case('chart-bar')
            <line x1="5" y1="20" x2="5" y2="12" />
            <line x1="12" y1="20" x2="12" y2="7" />
            <line x1="19" y1="20" x2="19" y2="15" />
            @break

        @case('arrow-up')
            <line x1="12" y1="19" x2="12" y2="5" />
            <polyline points="6 11 12 5 18 11" />
            @break

        @case('arrow-down')
            <line x1="12" y1="5" x2="12" y2="19" />
            <polyline points="6 13 12 19 18 13" />
            @break

        @case('swap-vertical')
            <polyline points="8 4 8 18" />
            <polyline points="5 7 8 4 11 7" />
            <polyline points="16 20 16 6" />
            <polyline points="13 17 16 20 19 17" />
            @break

        @case('upload')
            <path d="M12 15V4" />
            <polyline points="7.5 8.5 12 4 16.5 8.5" />
            <path d="M4.5 14.5v3a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3" />
            @break

        @case('download')
            <path d="M12 4v11" />
            <polyline points="7.5 10.5 12 15 16.5 10.5" />
            <path d="M4.5 14.5v3a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3" />
            @break

        @case('user')
            <circle cx="12" cy="8.5" r="3.5" />
            <path d="M5 20c0-3.9 3.1-7 7-7s7 3.1 7 7" />
            @break

        @case('lock')
            <rect x="5.5" y="10.5" width="13" height="9.5" rx="1.5" />
            <path d="M8 10.5V7.5a4 4 0 0 1 8 0v3" />
            @break

        @case('settings')
            <circle cx="12" cy="12" r="3.2" />
            <line x1="12" y1="2.5" x2="12" y2="5.5" />
            <line x1="12" y1="18.5" x2="12" y2="21.5" />
            <line x1="2.5" y1="12" x2="5.5" y2="12" />
            <line x1="18.5" y1="12" x2="21.5" y2="12" />
            <line x1="5.3" y1="5.3" x2="7.4" y2="7.4" />
            <line x1="16.6" y1="16.6" x2="18.7" y2="18.7" />
            <line x1="5.3" y1="18.7" x2="7.4" y2="16.6" />
            <line x1="16.6" y1="7.4" x2="18.7" y2="5.3" />
            @break

        @case('layers')
            <polygon points="12 3 21 8 12 13 3 8 12 3" />
            <polyline points="3 13 12 18 21 13" />
            <polyline points="3 17.5 12 22.5 21 17.5" />
            @break

        @case('send')
            <line x1="21" y1="3" x2="10.5" y2="13.5" />
            <polygon points="21 3 14 21 10.5 13.5 3 10 21 3" />
            @break

        @case('repeat')
            <path d="M4 7.5h12a3.5 3.5 0 0 1 3.5 3.5v1" />
            <polyline points="13 4.5 16 7.5 13 10.5" />
            <path d="M20 16.5H8A3.5 3.5 0 0 1 4.5 13v-1" />
            <polyline points="11 19.5 8 16.5 11 13.5" />
            @break

        @case('user-plus')
            <circle cx="9" cy="8.5" r="3.5" />
            <path d="M2.5 20c0-3.9 3.1-7 7-7s7 3.1 7 7" />
            <line x1="18.5" y1="5.5" x2="18.5" y2="11.5" />
            <line x1="15.5" y1="8.5" x2="21.5" y2="8.5" />
            @break

        @case('user-minus')
            <circle cx="9" cy="8.5" r="3.5" />
            <path d="M2.5 20c0-3.9 3.1-7 7-7s7 3.1 7 7" />
            <line x1="15.5" y1="8.5" x2="21.5" y2="8.5" />
            @break

        @case('flask')
            <path d="M10 3.5h4" />
            <path d="M11 3.5v6l-5.3 8.7a1.7 1.7 0 0 0 1.5 2.6h9.6a1.7 1.7 0 0 0 1.5-2.6L13 9.5v-6" />
            <line x1="7.8" y1="15" x2="16.2" y2="15" />
            @break

        @case('link')
            <path d="M10 14a4.5 4.5 0 0 0 6.1.3l3-3a4.2 4.2 0 0 0-6-6l-1.6 1.6" />
            <path d="M14 10a4.5 4.5 0 0 0-6.1-.3l-3 3a4.2 4.2 0 0 0 6 6l1.6-1.6" />
            @break

        @case('table')
            <rect x="3.5" y="4.5" width="17" height="15" rx="1.5" />
            <line x1="3.5" y1="10" x2="20.5" y2="10" />
            <line x1="3.5" y1="15" x2="20.5" y2="15" />
            <line x1="10.5" y1="4.5" x2="10.5" y2="19.5" />
            @break

        @case('database')
            <ellipse cx="12" cy="5.5" rx="7.5" ry="2.7" />
            <path d="M4.5 5.5v6.3c0 1.5 3.4 2.7 7.5 2.7s7.5-1.2 7.5-2.7V5.5" />
            <path d="M4.5 11.8v6.3c0 1.5 3.4 2.7 7.5 2.7s7.5-1.2 7.5-2.7v-6.3" />
            @break

        @default
            <circle cx="12" cy="12" r="9" />
    @endswitch
</svg>
