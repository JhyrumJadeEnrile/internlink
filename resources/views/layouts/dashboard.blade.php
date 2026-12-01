<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'InternLink')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}?v={{ filemtime(public_path('css/dashboard.css')) }}">
</head>
<body>
    <header class="header">
        <a class="logo" href="{{ url('/' . $user->role) }}">InternLink</a>
        <nav class="navpill" aria-label="Main navigation">
            @hasSection('dashboard-nav')
                @yield('dashboard-nav')
            @else
                <a href="{{ url('/' . $user->role) }}">Dashboard</a>
                <a href="{{ url('/' . $user->role . '#messages') }}">Messages</a>
            @endif
        </nav>
        <div class="right">
            <span class="badge-role">{{ ucfirst($user->role) }}</span>
            <button class="circle" type="button" title="Notifications" aria-label="Notifications">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 01-3.4 0"/></svg>
                @if (isset($timeLogs) && $timeLogs->where('status', 'pending')->isNotEmpty())
                    <span class="dot"></span>
                @endif
            </button>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="circle" type="submit" title="Log out" aria-label="Log out">{{ collect(explode(' ', $user->name))->map(fn ($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('') }}</button>
            </form>
        </div>
    </header>
    <main class="page-container dashboard-page">
        @if (session('status'))
            <p class="success-message" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div class="error-message" role="alert">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
