<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} | CIRCLEST</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">C</span><span>CIRCLEST</span></a>
        <div class="sidebar-label">MENU UTAMA</div>
        <nav class="side-nav" aria-label="Navigasi utama">
            <a class="side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="nav-icon">⌂</span>Dashboard</a>
            <a class="side-link {{ request()->routeIs('transactions') ? 'active' : '' }}" href="{{ route('transactions') }}"><span class="nav-icon">↔</span>Transaksi</a>
            <a class="side-link {{ request()->routeIs('reports') ? 'active' : '' }}" href="{{ route('reports') }}"><span class="nav-icon">▤</span>Laporan</a>
        </nav>
        <div class="sidebar-label sidebar-label-bottom">PREFERENSI</div>
        <nav class="side-nav">
            <a class="side-link {{ request()->routeIs('settings') ? 'active' : '' }}" href="{{ route('settings') }}"><span class="nav-icon">⚙</span>Pengaturan</a>
        </nav>
        <div class="sidebar-bottom"><div class="help-card"><div class="help-icon">?</div><strong>Butuh bantuan?</strong><span>Hubungi tim kami jika ada kendala.</span><a href="mailto:bantuan@circlest.id">Hubungi kami <span>→</span></a></div></div>
    </aside>

    <div class="main-column">
        <header class="topbar">
            <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false" data-menu-toggle>☰</button>
            <div class="breadcrumb"><span>Workspace</span><span class="breadcrumb-divider">/</span><strong>{{ $title ?? 'Dashboard' }}</strong></div>
            <div class="topbar-actions"><button class="icon-button notification-button" aria-label="Notifikasi">♧<i></i></button><div class="profile"><div class="avatar">AD</div><div class="profile-copy"><strong>Admin Demo</strong><span>Administrator</span></div><span class="chevron">⌄</span></div></div>
        </header>
        <main class="page-content">@yield('content')</main>
        <footer class="app-footer">© {{ date('Y') }} CIRCLEST <span>•</span> Kelola keuangan dengan lebih mudah.</footer>
    </div>
    <div class="sidebar-overlay" data-menu-close></div>
</body>
</html>
