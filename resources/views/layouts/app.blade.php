<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · CartonFlow</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
@php($mobileTrackingView = request()->routeIs('tracking.index') && request()->boolean('mobile'))
<body class="{{ $mobileTrackingView ? 'mobile-tracking-view' : '' }}">
<div class="app-shell">
    @unless($mobileTrackingView)
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark">CF</span>
            <span><strong>CartonFlow</strong><small>WAREHOUSE TRACKING</small></span>
        </a>
        <div class="nav-caption">WORKSPACE</div>
        <nav class="main-nav" aria-label="Navigasi utama">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><span>▦</span> Dashboard</a>
            <a href="{{ route('cartons.index') }}" class="{{ request()->routeIs('cartons.*') ? 'active' : '' }}"><span>▤</span> Data Karton</a>
            <a href="{{ route('tracking.index') }}" class="{{ request()->routeIs('tracking.*') ? 'active' : '' }}"><span>⌕</span> Scan & Tracking</a>
            <a href="{{ route('inspections.index') }}" class="{{ request()->routeIs('inspections.*') ? 'active' : '' }}"><span>✓</span> Final Inspection</a>
            <a href="{{ route('shipments.index') }}" class="{{ request()->routeIs('shipments.*') ? 'active' : '' }}"><span>⇧</span> Pengiriman</a>
        </nav>
        <div class="sidebar-note">
            <span class="note-icon">i</span>
            <div><strong>Catatan data</strong><p>Status menunjukkan scan terakhir yang tercatat, bukan posisi real-time.</p></div>
        </div>
        <div class="sidebar-bottom">
            <div class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
            <div class="account"><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }}</small></div>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="icon-button" title="Keluar" aria-label="Keluar">↗</button></form>
        </div>
    </aside>
    @endunless
    <main class="main-area">
        @unless($mobileTrackingView)
        <header class="topbar">
            <div class="breadcrumb">Warehouse <span>/</span> @yield('section', 'Overview')</div>
            <div class="topbar-right"><span class="live-dot"></span> Local tracking system <span class="topbar-date">{{ now()->translatedFormat('l, d F Y') }}</span></div>
        </header>
        @endunless
        <div class="page-content">
            @if(session('success'))<div class="alert success" role="status">{{ session('success') }}</div>@endif
            @if($errors->any())
                <div class="alert danger" role="alert">
                    <strong>Data belum dapat disimpan.</strong>
                    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </div>
    </main>
</div>
@stack('scripts')
</body>
</html>
