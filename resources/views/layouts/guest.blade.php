<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    @if (env('APP_URL') == 'http://localhost:8000')
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @else
        <link rel="stylesheet" href='https://events.henallux.be/css/app.css' />
    @endif
</head>
<body>
    <div class="auth-shell">
        <div class="auth-card">
            @php
                $brandInitials = collect(explode(' ', config('app.name')))
                    ->filter()
                    ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                    ->take(2)
                    ->implode('');
            @endphp
            <div class="logo-dot">{{ $brandInitials }}</div>
            <h1>{{ config('app.name') }}</h1>
            <p class="subtitle">@yield('subtitle', 'Gestion des évènements HENALLUX')</p>
            @include('partials.flash')
            @yield('content')
        </div>
    </div>
</body>
</html>
