<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - {{ config('edmms.short_name') }}</title>
    <meta name="description" content="{{ config('edmms.app_name') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('edmms.short_name') }}">
    <meta property="og:url" content="https://mashudicloud.me/">
    <meta property="og:title" content="{{ config('edmms.short_name') }} - {{ config('edmms.app_name') }}">
    <meta property="og:description" content="{{ config('edmms.app_name') }}">
    <meta property="og:image" content="https://mashudicloud.me/img/og-logo.png">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ config('edmms.short_name') }} - {{ config('edmms.app_name') }}">
    <meta name="twitter:description" content="{{ config('edmms.app_name') }}">
    <meta name="twitter:image" content="https://mashudicloud.me/img/og-logo.png">
    <meta name="theme-color" content="#2563eb">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ config('edmms.short_name') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/pwa-192.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('img/simon-pc-logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    @if (config('services.turnstile.site_key') && config('services.turnstile.secret_key'))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
    <style>
        :root {
            --clay-bg: #eef2f7;
            --clay-white: #ffffff;
            --clay-text-main: #2d3748;
            --clay-text-muted: #718096;
            --clay-blue-gradient: linear-gradient(135deg, #4f46e5 0%, #2563eb 50%, #3b82f6 100%);
            --clay-shadow-card:
                16px 16px 32px rgba(166, 180, 200, 0.45),
                -16px -16px 32px #ffffff,
                inset 3px 3px 6px rgba(255, 255, 255, 0.85),
                inset -3px -3px 6px rgba(166, 180, 200, 0.18);
            --clay-shadow-inset:
                inset 4px 4px 8px rgba(166, 180, 200, 0.32),
                inset -4px -4px 8px #ffffff;
            --clay-shadow-button:
                8px 8px 18px rgba(37, 99, 235, 0.35),
                -4px -4px 12px rgba(255, 255, 255, 0.85),
                inset 2px 2px 4px rgba(255, 255, 255, 0.45),
                inset -2px -2px 4px rgba(0, 0, 0, 0.15);
        }

        * {
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', 'Segoe UI', sans-serif;
        }

        html,
        body {
            min-height: 100vh;
            margin: 0;
            background-color: var(--clay-bg);
            color: var(--clay-text-main);
            overflow-x: hidden;
        }

        .login-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.25rem;
            position: relative;
            overflow: hidden;
        }

        /* Subtle Claymorphism Ambient Orbs */
        .orb {
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        .orb-1 {
            width: 340px;
            height: 340px;
            top: -110px;
            left: -90px;
            background: radial-gradient(circle at 35% 35%, rgba(96, 165, 250, 0.28), rgba(37, 99, 235, 0.06));
        }

        .orb-2 {
            width: 380px;
            height: 380px;
            bottom: -140px;
            right: -110px;
            background: radial-gradient(circle at 35% 35%, rgba(79, 70, 229, 0.22), rgba(59, 130, 246, 0.05));
        }

        .login-shell {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 960px;
            background: var(--clay-white);
            border: 1px solid rgba(255, 255, 255, 0.9);
            border-radius: 32px;
            box-shadow: var(--clay-shadow-card);
            display: grid;
            grid-template-columns: 1.05fr 1fr;
            overflow: hidden;
        }

        .login-banner-pane {
            background: linear-gradient(145deg, #fdfdfd 0%, #f1f6ff 100%);
            padding: 2.5rem 2.25rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            border-right: 1px solid rgba(226, 232, 240, 0.75);
        }

        .login-banner-img {
            width: 100%;
            max-width: 380px;
            height: auto;
            display: block;
            border-radius: 22px;
            object-fit: contain;
        }

        .login-banner-caption {
            margin-top: 1.25rem;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--clay-text-muted);
            max-width: 320px;
            line-height: 1.5;
        }

        .login-form-pane {
            padding: 2.5rem 2.5rem 2.25rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .brand-header {
            text-align: center;
            margin-bottom: 1.75rem;
        }

        .brand-badge {
            width: 72px;
            height: 72px;
            margin: 0 auto 1rem;
            border-radius: 22px;
            background: var(--clay-bg);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 12px;
            box-shadow:
                8px 8px 16px rgba(166, 180, 200, 0.35),
                -8px -8px 16px #ffffff,
                inset 2px 2px 4px rgba(255, 255, 255, 0.9);
        }

        .brand-badge img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .brand-title {
            font-size: 1.6rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--clay-text-main);
            margin-bottom: 0.25rem;
        }

        .brand-subtitle {
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--clay-text-muted);
            margin: 0;
        }

        .clay-alert {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            border-radius: 16px;
            padding: 0.85rem 1rem;
            font-size: 0.85rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 1.25rem;
        }

        .form-label {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--clay-text-muted);
            margin-bottom: 0.45rem;
        }

        .input-shell {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #3b82f6;
            font-size: 1.05rem;
            pointer-events: none;
        }

        .clay-input {
            width: 100%;
            padding: 0.82rem 1rem 0.82rem 2.75rem;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.8);
            background: var(--clay-bg);
            box-shadow: var(--clay-shadow-inset);
            font-size: 0.93rem;
            font-weight: 600;
            color: var(--clay-text-main);
            transition: all 0.2s ease;
        }

        .clay-input::placeholder {
            color: #94a3b8;
            font-weight: 500;
        }

        .clay-input:focus {
            outline: none;
            background: #ffffff;
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.16);
        }

        .clay-input.has-toggle {
            padding-right: 3rem;
        }

        .password-toggle-btn {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--clay-text-muted);
            cursor: pointer;
            padding: 6px 8px;
            font-size: 1.05rem;
            border-radius: 10px;
            transition: color 0.2s ease;
        }

        .password-toggle-btn:hover {
            color: #2563eb;
        }

        .form-check-input {
            width: 1.1rem;
            height: 1.1rem;
            border-radius: 6px;
            border-color: #cbd5e1;
            cursor: pointer;
        }

        .form-check-input:checked {
            background-color: #2563eb;
            border-color: #2563eb;
        }

        .form-check-label {
            font-size: 0.86rem;
            font-weight: 600;
            color: var(--clay-text-muted);
            cursor: pointer;
        }

        .btn-clay-login {
            width: 100%;
            padding: 0.9rem 1.25rem;
            border: none;
            border-radius: 18px;
            background: var(--clay-blue-gradient);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.96rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: var(--clay-shadow-button);
            cursor: pointer;
            transition: all 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .btn-clay-login:hover {
            transform: translateY(-2px);
            box-shadow:
                10px 12px 24px rgba(37, 99, 235, 0.42),
                -4px -4px 12px rgba(255, 255, 255, 0.9),
                inset 2px 2px 4px rgba(255, 255, 255, 0.55);
        }

        .btn-clay-login:active {
            transform: translateY(0);
        }

        .login-footer {
            position: relative;
            z-index: 1;
            margin-top: 1.5rem;
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--clay-text-muted);
            text-align: center;
        }

        @media (max-width: 899.98px) {
            .login-shell {
                grid-template-columns: 1fr;
                max-width: 460px;
                border-radius: 26px;
            }

            .login-banner-pane {
                padding: 1.75rem 1.5rem 1.25rem;
                border-right: none;
                border-bottom: 1px solid rgba(226, 232, 240, 0.75);
            }

            .login-banner-img {
                max-width: 210px;
            }

            .login-banner-caption {
                display: none;
            }

            .login-form-pane {
                padding: 2rem 1.75rem 1.85rem;
            }
        }

        @media (max-width: 480px) {
            .login-form-pane {
                padding: 1.75rem 1.35rem 1.5rem;
            }
        }
    </style>
</head>

<body>
    <div class="login-page">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>

        <div class="login-shell">
            <div class="login-banner-pane">
                <img src="{{ asset('img/login.svg') }}" alt="Ilustrasi Login {{ config('edmms.short_name') }}" class="login-banner-img">
                <p class="login-banner-caption">
                    Pantau status, performa, lokasi, dan kendali seluruh perangkat PC secara realtime dalam satu dashboard.
                </p>
            </div>

            <div class="login-form-pane">
                <div class="brand-header">
                    <div class="brand-badge">
                        <img src="{{ asset('img/simon-pc-logo.png') }}" alt="{{ config('edmms.short_name') }}">
                    </div>
                    <h1 class="brand-title">{{ config('edmms.short_name') }}</h1>
                    <p class="brand-subtitle">{{ config('edmms.app_name') }}</p>
                </div>

                @if ($errors->any())
                    <div class="clay-alert" role="alert">
                        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" autocomplete="off">
                    @csrf

                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <div class="input-shell">
                            <i class="bi bi-person input-icon"></i>
                            <input type="text" class="clay-input" id="username" name="username"
                                value="{{ old('username') }}" placeholder="Masukkan username" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-shell">
                            <i class="bi bi-lock input-icon"></i>
                            <input type="password" class="clay-input has-toggle" id="password" name="password"
                                placeholder="••••••••" required>
                            <button type="button" class="password-toggle-btn" id="togglePassword"
                                aria-label="Toggle password visibility">
                                <i class="bi bi-eye-slash" id="toggleIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="form-check m-0">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember"
                                {{ old('remember') ? 'checked' : '' }}>
                            <label class="form-check-label" for="remember">Ingat selama 30 hari</label>
                        </div>
                    </div>

                    @if (config('services.turnstile.site_key') && config('services.turnstile.secret_key'))
                        <div class="d-flex justify-content-center mb-3">
                            <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="light"></div>
                        </div>
                    @endif

                    <button type="submit" class="btn-clay-login">
                        <i class="bi bi-box-arrow-in-right"></i> Masuk ke Dashboard
                    </button>
                </form>
            </div>
        </div>

        <div class="login-footer">
            &copy; {{ date('Y') }} {{ config('edmms.short_name') }} &middot; {{ config('edmms.app_name') }}
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            if (togglePassword && passwordInput && toggleIcon) {
                togglePassword.addEventListener('click', function () {
                    const isPassword = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                    toggleIcon.classList.toggle('bi-eye-slash', !isPassword);
                    toggleIcon.classList.toggle('bi-eye', isPassword);
                });
            }
        });
    </script>
    <script src="{{ asset('assets/js/pwa.js') }}"></script>
</body>

</html>
