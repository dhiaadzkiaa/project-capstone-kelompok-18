<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | CIRCLEST</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page login-reference">
    <main class="reference-login">
        <section class="reference-form-panel">
            <div class="reference-form-inner">
                <a class="reference-logo" href="{{ route('login') }}" aria-label="CIRCLEST">
                    <svg class="reference-logo-mark" viewBox="0 0 54 54" fill="none" aria-hidden="true"><path d="M27 4c5 0 8 5 7 9-1 3-4 5-7 6 5-1 10 1 12 5 2 4 0 9-4 10-4 1-8-1-10-5 2 5 1 10-3 12-4 2-9 0-10-4-1-4 1-8 5-10-5 2-10 1-12-3-2-4 0-9 4-10 4-1 8 1 10 5-2-5-1-10 3-12 2-2 3-2 5-3Z" fill="currentColor"/><path d="M27 13c8 0 14 6 14 14s-6 14-14 14-14-6-14-14" stroke="#fff" stroke-width="3.5" stroke-linecap="round"/><circle cx="27" cy="27" r="4" fill="#fff"/></svg>
                    <span>CIRCLEST</span>
                </a>
                <h1>Selamat Datang Kembali</h1>
                <p class="reference-intro">Silakan masuk ke akun Anda untuk mengelola sistem keuangan<br class="desktop-break"> CoE CIRCLEST.</p>

                <form class="reference-form" action="{{ route('dashboard') }}" method="GET">
                    <div class="reference-field">
                        <label for="email">Email Address</label>
                        <div class="reference-input-wrap"><svg viewBox="0 0 20 20" aria-hidden="true"><rect x="3" y="5" width="14" height="10" rx="2"/><path d="m4 7 6 4 6-4"/></svg><input id="email" name="email" type="email" autocomplete="username" placeholder="name@example.com"></div>

                    </div>
                    <div class="reference-field">
                        <label for="password">Password</label>
                        <div class="reference-input-wrap"><svg viewBox="0 0 20 20" aria-hidden="true"><rect x="4" y="8" width="12" height="9" rx="2"/><path d="M7 8V6a3 3 0 0 1 6 0v2"/><circle cx="10" cy="12" r="1"/></svg><input id="password" name="password" type="password" autocomplete="current-password" placeholder="••••••••"><button class="password-toggle" type="button" aria-label="Tampilkan kata sandi" data-password-toggle><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2.5 10s2.6-4.5 7.5-4.5 7.5 4.5 7.5 4.5-2.6 4.5-7.5 4.5S2.5 10 2.5 10Z"/><circle cx="10" cy="10" r="2"/></svg></button></div>
                    </div>
                    <div class="reference-options"><label class="reference-remember"><input type="checkbox" name="remember"><span>Remember Me</span></label><a href="#forgot-password">Forgot Password?</a></div>
                    <button class="reference-submit" type="submit">Masuk <span aria-hidden="true">→</span></button>
                </form>
            </div>
        </section>
        <section class="reference-promo" aria-label="Tentang CIRCLEST">
            <div class="reference-promo-content">
                <h2>Kelola Keuangan CoE CIRCLEST</h2>
                <p>dengan Lebih Mudah</p>
                <div class="reference-features"><span><i>◉</i>Dashboard Real-time</span><span><i>▣</i>Pencatatan Keuangan</span><span><i>⌁</i>Laporan Otomatis</span></div>
            </div>
            <div class="reference-promo-orbit orbit-a"></div><div class="reference-promo-orbit orbit-b"></div>
        </section>
    </main>
</body>
</html>
