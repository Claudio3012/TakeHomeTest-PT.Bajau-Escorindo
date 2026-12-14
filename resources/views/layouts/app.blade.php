<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Bantuan Pendidikan') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="topbar">
    <div class="inner">
        <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="brand">
            <span class="logo">BP</span> SIBADIK <span class="muted small" style="font-weight:400">Sistem Bantuan Pendidikan</span>
        </a>
        <nav class="nav">
            @auth
                <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>Dashboard</a>
                <a href="{{ route('applications.index') }}" @class(['active' => request()->routeIs('applications.*')])>Pengajuan</a>
                @if(auth()->user()->role->value === 'operator')
                    <a href="{{ route('import.create') }}" @class(['active' => request()->routeIs('import.*')])>Import CSV</a>
                @endif
            @else
                <a href="{{ route('public.create') }}" @class(['active' => request()->routeIs('public.create')])>Ajukan Bantuan</a>
                <a href="{{ route('public.status') }}" @class(['active' => request()->routeIs('public.status*')])>Cek Status</a>
            @endauth
        </nav>
        <div class="user">
            @auth
                <span>{{ auth()->user()->name }} <span class="badge blue">{{ auth()->user()->role->label() }}</span></span>
                <form method="POST" action="{{ route('logout') }}">@csrf <button class="btn sm">Keluar</button></form>
            @else
                <a href="{{ route('login') }}" class="btn sm">Login Petugas</a>
            @endauth
        </div>
    </div>
</header>

<main class="container @yield('container-class')">
    @if (session('success'))
        <div class="alert success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert error">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert error">
            Periksa kembali isian berikut:
            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @yield('content')
</main>
</body>
</html>
