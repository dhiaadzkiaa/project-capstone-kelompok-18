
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

    <!-- Skip Navigation -->
    <a class="skip" href="#main">
        Lewati ke konten
    </a>

    <div class="shell">

        <!-- Toggle Sidebar -->
        <button
            class="sidebar-toggle"
            type="button"
            aria-controls="sidebar"
            aria-expanded="true"
            aria-label="Tutup menu"
        >
            <svg
                viewBox="0 0 24 24"
                aria-hidden="true"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
            >
                <path d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>

        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">

            <!-- Logo CIRCLEST -->
            <div class="sidebar-brand">
                <a class="brand" href="#dashboard">
                <img
                    src="{{ asset('circlest-logo.svg') }}"
                    alt="CIRCLEST"
                    class="sidebar-logo"
                >
                
                </a>
            </div>

            <!-- Navigasi -->
            <nav
                aria-label="Navigasi utama"
                id="nav"
            ></nav>

            <!-- Identitas Admin -->
            <a class="identity" href="#profil">
                <span class="avatar">AD</span>

                <span>
                    <b>{{ $account->name }}</b>
                    <small>{{ $account->role }}</small>
                </span>
            </a>

        </aside>

        <!-- Workspace -->
        <div class="workspace">

            <!-- Header -->
            <header class="topbar">

                <!-- Judul Halaman -->
                <div class="topbar-title">
                    <strong id="header-title">
                        Dashboard Admin
                    </strong>

                    <small>
                        Administrasi pengajuan keuangan CoE CIRCLEST
                    </small>
                </div>

                <!-- Aksi Header -->
                <div class="header-actions">

                    <!-- Periode -->
                    <span class="period">
                        <span aria-hidden="true">▦</span>
                        {{ now()->format("m/Y") }}
                    </span>

                    <!-- Notifikasi -->
                    <span
                        class="notification-icon"
                        aria-label="Notifikasi"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            width="20"
                            height="20"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                            <path d="M10 21h4"/>
                        </svg>

                        <span class="notification-dot"></span>
                    </span>

                    <!-- Profil Admin -->
                    <a
                        class="avatar"
                        href="#profil"
                        aria-label="Profil admin"
                    >
                        AD
                    </a>

                    <!-- Logout -->
                    <form
                        method="post"
                        action="/logout"
                        class="logout-form"
                    >
                        @csrf

                        <button
                            class="btn"
                            type="submit"
                        >
                            Keluar
                        </button>
                    </form>

                </div>

            </header>

            <!-- Konten Halaman -->
            <main id="main" tabindex="-1"></main>

            <!-- Footer -->
            <footer>
                CIRCLEST · Database MySQL
            </footer>

        </div>

    </div>

    <!-- Notifikasi Sistem -->
    <p id="notice" role="status"></p>

    <!-- Dialog -->
    <dialog id="dialog"></dialog>

</body>
</html>
