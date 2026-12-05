
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | CIRCLEST</title>

    <link rel="stylesheet" href="{{ asset('circlest.css') }}">

    <style>
        * {
            box-sizing: border-box;
        }

        body.login-screen {
            margin: 0;
            min-height: 100vh;
            font-family: Inter, Arial, sans-serif;
            background: #ffffff;
            color: #17251f;
        }

        .login-container {
            display: grid;
            grid-template-columns: 54.3% 45.7%;
            min-height: 100vh;
            width: 100%;
        }

        /* LEFT PANEL */
        .login-left {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 50px 35px;
            background: #ffffff;
        }

        .login-content {
            width: 100%;
            max-width: 390px;
        }

        .login-logo {
            display: block;
            width: 235px;
            height: auto;
            margin: 0 auto 28px;
            object-fit: contain;
        }

        .login-heading {
            font-size: 21px;
            font-weight: 750;
            text-align: center;
            color: #172033;
            margin: 0 0 9px;
        }

        .login-description {
            text-align: center;
            color: #8290a7;
            font-size: 12px;
            line-height: 1.8;
            margin: 0 0 27px;
        }

        .login-form {
            display: grid;
            gap: 17px;
        }

        .login-field label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #172033;
            margin-bottom: 7px;
        }

        .login-input-wrapper {
            display: flex;
            align-items: center;
            height: 44px;
            padding: 0 12px;
            background: #f2f5f8;
            border: 1px solid transparent;
            border-radius: 12px;
            transition: .2s;
        }

        .login-input-wrapper:focus-within {
            background: #ffffff;
            border-color: #21804c;
            box-shadow: 0 0 0 3px #21804c18;
        }

        .login-input-wrapper svg {
            width: 15px;
            height: 15px;
            stroke: #7b8da4;
            fill: none;
            stroke-width: 1.7;
            flex-shrink: 0;
        }

        .login-input-wrapper input {
            width: 100%;
            height: 100%;
            min-height: 0;
            border: none;
            outline: none;
            box-shadow: none;
            background: transparent;
            padding: 0 9px;
            color: #25372d;
            font-size: 12px;
        }

        .login-input-wrapper input:focus {
            outline: none;
            box-shadow: none;
        }

        .login-input-wrapper input::placeholder {
            color: #91a0b4;
        }

        .password-toggle {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4px;
            border: none;
            background: transparent;
            cursor: pointer;
        }

        .password-toggle svg {
            width: 17px;
            height: 17px;
        }

        .login-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 11px;
            margin-top: 1px;
        }

        .remember-option {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #738198;
        }

        .remember-option input {
            width: 13px;
            height: 13px;
            min-height: 13px;
            accent-color: #217747;
        }

        .forgot-link {
            color: #078b42;
            font-weight: 600;
            text-decoration: none;
        }

        .forgot-link:hover {
            text-decoration: underline;
        }

        .login-button {
            width: 100%;
            height: 44px;
            border: none;
            border-radius: 11px;
            background: #217747;
            color: #ffffff;
            font-size: 13px;
            font-weight: 650;
            cursor: pointer;
            box-shadow: 0 5px 10px #21774730;
            transition: .2s;
        }

        .login-button:hover {
            background: #165e36;
            transform: translateY(-1px);
        }

        .login-error {
            padding: 10px 12px;
            background: #fff0ef;
            border: 1px solid #f2cfcb;
            border-radius: 8px;
            color: #b3332c;
            font-size: 12px;
        }

        /* RIGHT PANEL */
        .login-right {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            background: #217747;
            color: #ffffff;
            text-align: center;
        }

        .promo-content {
            width: 100%;
            max-width: 430px;
        }

        .promo-content h2 {
            margin: 0 0 9px;
            font-size: 19px;
            font-weight: 750;
            color: #ffffff;
        }

        .promo-content > p {
            margin: 0 0 24px;
            font-size: 17px;
            font-weight: 400;
            color: #d8e9df;
        }

        .promo-features {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
        }

        .promo-feature {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 10px 13px;
            min-height: 43px;
            border: 1px solid #ffffff35;
            border-radius: 12px;
            background: #ffffff17;
            color: #ffffff;
            font-size: 11px;
            white-space: nowrap;
        }


        /* HOVER EFFECT - PROMO FEATURES */
        .promo-feature {
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition:
                transform 0.3s ease,
                background 0.3s ease,
                border-color 0.3s ease,
                box-shadow 0.3s ease;
        }

        /* Efek saat mouse diarahkan */
        .promo-feature:hover {
            background: rgba(255, 255, 255, 0.28);
            border-color: rgba(255, 255, 255, 0.75);
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        /* Efek ikon */
        .promo-feature .feature-icon {
            transition:
                transform 0.3s ease,
                background 0.3s ease;
        }

        .promo-feature:hover .feature-icon {
            background: #ffffff;
            color: #217747;
            transform: scale(1.12) rotate(8deg);
        }

        /* Efek ketika diklik */
        .promo-feature:active {
            transform: translateY(-1px) scale(0.97);
        }

        /* Keyboard accessibility */
        .promo-feature:focus-visible {
            outline: 2px solid #ffffff;
            outline-offset: 4px;
        }


        .feature-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 23px;
            height: 23px;
            border-radius: 50%;
            background: #ffffff35;
            font-size: 12px;
        }

        /* RESPONSIVE */
        @media (max-width: 760px) {
            .login-container {
                grid-template-columns: 1fr;
            }

            .login-left {
                min-height: 100vh;
                padding: 45px 25px;
            }

            .login-right {
                display: none;
            }

            .login-content {
                max-width: 400px;
            }

            .login-logo {
                width: 210px;
            }
        }
    </style>
</head>

<body class="login-screen">

<div class="login-container">

    <!-- PANEL KIRI: FORM LOGIN -->
    <section class="login-left">
        <div class="login-content">

            <img
                src="{{ asset('circlest-logo.svg') }}"
                alt="Logo CIRCLEST"
                class="login-logo"
            >

            <h1 class="login-heading">
                Selamat Datang Kembali
            </h1>

            <p class="login-description">
                Silakan masuk ke akun Anda untuk mengelola sistem keuangan
                CoE CIRCLEST.
            </p>

            <form
                class="login-form"
                action="{{ url('/login') }}"
                method="POST"
            >
                @csrf

                @if ($errors->any())
                    <div class="login-error" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="login-field">
                    <label for="email">Email Address</label>

                    <div class="login-input-wrapper">
                        <svg viewBox="0 0 20 20">
                            <rect x="3" y="5" width="14" height="10" rx="2"/>
                            <path d="m4 7 6 4 6-4"/>
                        </svg>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="name@example.com"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>
                </div>

                <div class="login-field">
                    <label for="password">Password</label>

                    <div class="login-input-wrapper">
                        <svg viewBox="0 0 20 20">
                            <rect x="4" y="8" width="12" height="9" rx="2"/>
                            <path d="M7 8V6a3 3 0 0 1 6 0v2"/>
                        </svg>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="••••••••"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="password-toggle"
                            id="togglePassword"
                            aria-label="Tampilkan password"
                        >
                            <svg viewBox="0 0 20 20">
                                <path d="M2.5 10s2.6-4.5 7.5-4.5 7.5 4.5 7.5 4.5-2.6 4.5-7.5 4.5S2.5 10 2.5 10Z"/>
                                <circle cx="10" cy="10" r="2"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="login-options">
                    <label class="remember-option">
                        <input type="checkbox" name="remember" value="1">
                        <span>Remember Me</span>
                    </label>

                    <a href="#" class="forgot-link"
                       onclick="return false;">
                        Forgot Password?
                    </a>
                </div>

                <button type="submit" class="login-button">
                    Masuk&nbsp; →
                </button>

            </form>
        </div>
    </section>

    <!-- PANEL KANAN: INFORMASI -->
    <section class="login-right">
        <div class="promo-content">

            <h2>Kelola Keuangan CoE CIRCLEST</h2>

            <p>dengan Lebih Mudah</p>

            <div class="promo-features">

                <div class="promo-feature">
                    <span class="feature-icon">◉</span>
                    Dashboard Real-time
                </div>

                <div class="promo-feature">
                    <span class="feature-icon">▣</span>
                    Pencatatan Keuangan
                </div>

                <div class="promo-feature">
                    <span class="feature-icon">⌁</span>
                    Laporan Otomatis
                </div>

            </div>
        </div>
    </section>

</div>

<script>
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');

    togglePassword.addEventListener('click', function () {
        const isHidden = passwordInput.type === 'password';

        passwordInput.type = isHidden ? 'text' : 'password';

        this.setAttribute(
            'aria-label',
            isHidden ? 'Sembunyikan password' : 'Tampilkan password'
        );
    });
</script>

</body>
</html>
