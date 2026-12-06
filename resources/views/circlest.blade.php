<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>CIRCLEST — Administrasi Pengajuan</title>
<link rel="stylesheet" href="{{ asset('circlest.css') }}">
<script defer src="{{ asset('circlest.js') }}"></script>
</head>
<body>
<a class="skip" href="#main">Lewati ke konten</a>
<div class="shell">
<button class="sidebar-toggle" type="button" aria-controls="sidebar" aria-expanded="true" aria-label="Tutup menu">
<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
</button>
<aside class="sidebar" id="sidebar">
<div class="sidebar-brand">
<a class="brand" href="#dashboard"><img src="{{ asset('circlest-logo.png') }}" width="220" height="50" alt="CIRCLEST"></a>
<span class="role">{{ $account->role }}</span>
</div>
<nav aria-label="Navigasi utama" id="nav"></nav>
<a class="identity" href="#profil"><span class="avatar">AD</span><span><b>{{ $account->name }}</b><small>{{ $account->role }}</small></span></a>
</aside>
<div class="workspace">
<header><div><strong id="header-title">Dashboard Admin</strong><small>Administrasi pengajuan keuangan CoE CIRCLEST</small></div>
<div class="header-actions"><span class="period">▦ {{ now()->format("m/Y") }}</span><a class="avatar" href="#profil" aria-label="Profil admin">AD</a></div><form method="post" action="/logout">@csrf<button class="btn">Keluar</button></form></header>
<main id="main" tabindex="-1"></main>
<footer>CIRCLEST · Database MySQL</footer>
</div>
</div>
<p id="notice" role="status"></p>
<dialog id="dialog"></dialog>
</body>
</html>
