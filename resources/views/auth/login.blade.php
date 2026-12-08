<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - {{ config('simonpc.short_name') }}</title>
    <meta name="description" content="{{ config('simonpc.app_name') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('simonpc.short_name') }}">
    <meta property="og:url" content="https://mashudicloud.me/">
    <meta property="og:title" content="{{ config('simonpc.short_name') }} - {{ config('simonpc.app_name') }}">
    <meta property="og:description" content="{{ config('simonpc.app_name') }}">
    <meta property="og:image" content="https://mashudicloud.me/img/og-logo.png">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ config('simonpc.short_name') }} - {{ config('simonpc.app_name') }}">
    <meta name="twitter:description" content="{{ config('simonpc.app_name') }}">
    <meta name="twitter:image" content="https://mashudicloud.me/img/og-logo.png">
    <meta name="theme-color" content="#2563eb">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ config('simonpc.short_name') }}">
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
            width: 100%;
            display: flex;
            padding: 0;
            position: relative;
            overflow-x: hidden;
            background: #ffffff;
        }

        .login-shell {
            position: relative;
            z-index: 1;
            width: 100%;
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1.08fr 1fr;
            background: #ffffff;
            padding: 20px;
            gap: 20px;
        }

        .login-banner-pane {
            background: linear-gradient(155deg, #eef4ff 0%, #e0ecff 100%);
            border-radius: 28px;
            padding: 3rem 3rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            overflow: hidden;
        }

        .login-banner-img {
            width: 82%;
            max-width: 480px;
            height: auto;
            display: block;
            object-fit: contain;
        }

        .login-banner-caption {
            margin-top: 1.25rem;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--clay-text-muted);
            max-width: 400px;
            line-height: 1.6;
        }

        .login-form-pane {
            background: #ffffff;
            padding: 3rem 2.5rem 2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .login-form-box {
            width: 100%;
            max-width: 400px;
            background: transparent;
            border: none;
            border-radius: 0;
            box-shadow: none;
            padding: 0;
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
            padding: 0.85rem 1rem 0.85rem 2.75rem;
            border-radius: 14px;
            border: 1px solid #dbe4f0;
            background: #f8fafc;
            box-shadow: none;
            font-size: 0.93rem;
            font-weight: 500;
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
            html,
            body {
                height: 100dvh;
                overflow: hidden;
            }

            .login-page {
                background: #ffffff;
                height: 100dvh;
                min-height: 100dvh;
                overflow: hidden;
            }

            .login-shell {
                display: flex;
                flex-direction: column;
                height: 100dvh;
                min-height: 100dvh;
                padding: 0;
                gap: 0;
                overflow: hidden;
            }

            .login-banner-pane {
                display: flex;
                width: 100%;
                height: 240px;
                border-radius: 0;
                padding: 0.85rem 1rem 2.1rem;
                flex-shrink: 0;
                overflow: hidden;
            }

            .login-banner-img {
                width: 225px;
                max-width: 66%;
                height: 100%;
                object-fit: contain;
                transform: none;
                border-radius: 0;
            }

            .login-banner-caption {
                display: none;
            }

            .login-form-pane {
                flex: 1;
                min-height: 0;
                position: relative;
                z-index: 2;
                margin-top: -26px;
                background: #ffffff;
                border-radius: 32px 32px 0 0;
                padding: 1.25rem 1.35rem 0.85rem;
                justify-content: flex-start;
                overflow-y: auto;
            }

            .login-form-box {
                max-width: 420px;
                padding: 0;
            }

            .brand-header {
                margin-bottom: 0.9rem;
            }

            .brand-badge {
                width: 48px;
                height: 48px;
                padding: 8px;
                border-radius: 14px;
                margin-bottom: 0.4rem;
                box-shadow: none;
                border: 1px solid #e2e8f0;
                background: #f8fafc;
            }

            .brand-title {
                font-size: 1.35rem;
                margin-bottom: 0.1rem;
            }

            .brand-subtitle {
                font-size: 0.8rem;
            }

            .form-label {
                font-size: 0.72rem;
                margin-bottom: 0.3rem;
            }

            .clay-input {
                padding: 0.7rem 0.95rem 0.7rem 2.55rem;
                font-size: 0.9rem;
            }

            .login-form-box .mb-3 {
                margin-bottom: 0.7rem !important;
            }

            .btn-clay-login {
                border-radius: 999px;
                padding: 0.82rem 1.25rem;
                font-size: 0.92rem;
            }

            .login-footer {
                margin-top: 1.1rem;
                padding-top: 0;
                font-size: 0.76rem;
            }
        }
    </style>
</head>

<body>
    <div class="login-page">
        <div class="login-shell">
            <div class="login-banner-pane">
                <img src="{{ asset('img/login.svg') }}" alt="Ilustrasi Login {{ config('simonpc.short_name') }}" class="login-banner-img">
                <p class="login-banner-caption">
                    Pantau status, performa, lokasi, dan kendali seluruh perangkat PC secara realtime dalam satu dashboard.
                </p>
            </div>

            <div class="login-form-pane">
                <div class="login-form-box">
                    <div class="brand-header">
                        <div class="brand-badge">
                            <img src="{{ asset('img/simon-pc-logo.png') }}" alt="{{ config('simonpc.short_name') }}">
                        </div>
                        <h1 class="brand-title">{{ config('simonpc.short_name') }}</h1>
                        <p class="brand-subtitle">{{ config('simonpc.app_name') }}</p>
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
                                    placeholder="&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;" required>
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

                <div class="login-footer">
                    &copy; {{ date('Y') }} {{ config('simonpc.short_name') }} &middot; {{ config('simonpc.app_name') }}
                </div>
            </div>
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
