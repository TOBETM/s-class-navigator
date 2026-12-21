<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>@yield('title', 'S-Class Navigator')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        try { var t = localStorage.getItem('sclass-theme'); if (t) document.documentElement.setAttribute('data-theme', t); } catch (e) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('scripts')
</head>
<body>
@php
    $u = auth()->user();
    $isAdmin = $u->isAdmin();
    $nav = $isAdmin
        ? [
            ['Achievement Summary', 'chart', route('admin.summary'), request()->routeIs('admin.summary')],
            ['Angkatan & Club', 'layers', route('admin.angkatans.index'), request()->routeIs('admin.angkatans.*', 'admin.clubs.*')],
            ['Users', 'users', route('admin.users.index'), request()->routeIs('admin.users.*')],
            ['Event Training', 'calendar', route('admin.events.index'), request()->routeIs('admin.events.*')],
            ['Achievement Request', 'inbox', route('admin.requests.index'), request()->routeIs('admin.requests.*', 'admin.achievements.*')],
            ['Attendance', 'clock', route('admin.attendance.index'), request()->routeIs('admin.attendance.*')],
        ]
        : [
            ['Home', 'home', route('student.home'), request()->routeIs('student.home')],
            ['Achievement', 'trophy', route('student.achievements.index'), request()->routeIs('student.achievements.*')],
            ['Training', 'book', route('student.trainings.index'), request()->routeIs('student.trainings.*')],
        ];
    $pendingCount = $isAdmin ? \App\Models\Achievement::where('state', 'pending')->count() : 0;
@endphp

<div class="shell">
    <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
        <div class="brand">
            @include('partials.icon', ['name' => 'compass'])
            <div>S-Class <span>Navigator</span><small>{{ $isAdmin ? 'Admin' : 'Mahasiswa' }}</small></div>
        </div>
        <nav>
            <div class="navgroup-label">{{ $isAdmin ? 'Admin' : 'Mahasiswa' }}</div>
            @foreach ($nav as $item)
                <a class="navlink" href="{{ $item[2] }}" @if($item[3]) aria-current="page" @endif>
                    @include('partials.icon', ['name' => $item[1]]){{ $item[0] }}
                </a>
            @endforeach
            <div class="navgroup-label">Umum</div>
            <a class="navlink" href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif>
                @include('partials.icon', ['name' => 'user'])Profil
            </a>
        </nav>
        <div class="side-foot">
            <div class="who">{{ $u->name }}<small>{{ $u->nim }} · {{ $isAdmin ? 'Admin' : 'Mahasiswa' }}</small></div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn danger block">Logout</button>
            </form>
        </div>
    </aside>
    <div class="scrim" data-action="nav-close"></div>

    <div class="main">
        <header class="topbar">
            <button type="button" class="iconbtn burger" data-action="nav-toggle" aria-label="Buka menu">
                @include('partials.icon', ['name' => 'menu'])
            </button>
            <h1>@yield('page-title', 'S-Class Navigator')</h1>
            @if ($pendingCount > 0)
                <a href="{{ route('admin.requests.index') }}" class="badge warn pillbtn">{{ $pendingCount }} permintaan</a>
            @endif
            <button type="button" class="iconbtn" data-action="theme" aria-label="Ganti tema">
                @include('partials.icon', ['name' => 'moon'])
            </button>
        </header>
        <main class="content" id="main" tabindex="-1">
            @if (session('status'))
                <div class="toast" role="status">{{ session('status') }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
