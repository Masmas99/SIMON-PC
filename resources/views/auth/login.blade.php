<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - {{ config('edmms.app_name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('img/simon-pc-logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-blue: #2563eb;
            --primary-blue-hover: #1d4ed8;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --bg-light: #f8fafc;
        }
        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
        body, html { height: 100%; margin: 0; background-color: #ffffff; color: var(--text-dark); overflow-x: hidden; }
        .login-wrapper { min-height: 100vh; display: flex; }
        .login-form-side { flex: 1; display: flex; flex-direction: column; justify-content: space-between; padding: 3rem 4rem; background: #ffffff; z-index: 2; }
        .brand-logo { display: flex; align-items: center; gap: 0.75rem; font-weight: 800; font-size: 1.35rem; color: var(--text-dark); text-decoration: none; }
        .brand-logo i { color: var(--primary-blue); font-size: 1.6rem; }
        .form-content { max-width: 400px; width: 100%; margin: 0 auto; }
        .welcome-heading { font-size: 2.25rem; font-weight: 800; color: var(--text-dark); letter-spacing: -0.025em; margin-bottom: 0.5rem; }
        .welcome-subheading { color: var(--text-muted); font-size: 0.95rem; margin-bottom: 2rem; font-weight: 500; }
        .form-label { font-weight: 600; font-size: 0.875rem; color: #334155; margin-bottom: 0.4rem; }
        .form-control-custom { width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: 10px; font-size: 0.925rem; transition: all 0.2s ease; background-color: #ffffff; color: var(--text-dark); }
        .form-control-custom:focus { outline: none; border-color: var(--primary-blue); box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12); }
        .password-input-group { position: relative; }
        .password-toggle-btn { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--text-muted); cursor: pointer; padding: 4px 8px; font-size: 1.1rem; display: flex; align-items: center; justify-content: center; transition: color 0.2s; }
        .password-toggle-btn:hover { color: var(--primary-blue); }
        .form-check-input { width: 1.1rem; height: 1.1rem; border-radius: 4px; border-color: #cbd5e1; cursor: pointer; }
        .form-check-input:checked { background-color: var(--primary-blue); border-color: var(--primary-blue); }
        .form-check-label { font-size: 0.875rem; color: var(--text-muted); font-weight: 500; cursor: pointer; }
        .btn-submit { width: 100%; padding: 0.8rem; background-color: var(--primary-blue); color: #ffffff; border: none; border-radius: 10px; font-weight: 700; font-size: 0.95rem; transition: all 0.2s ease; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25); cursor: pointer; }
        .btn-submit:hover { background-color: var(--primary-blue-hover); box-shadow: 0 6px 16px rgba(37, 99, 235, 0.35); transform: translateY(-1px); }
        .btn-submit:active { transform: translateY(0); }
        .footer-copyright { color: var(--text-muted); font-size: 0.85rem; text-align: center; }
        .login-illustration-side { flex: 1.2; position: relative; background-color: #0f172a; overflow: hidden; }
        .carousel-container, .carousel-inner, .carousel-item { width: 100%; height: 100%; }
        .bg-full-img { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; object-position: center; }
        .carousel-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(180deg, rgba(15, 23, 42, 0.2) 0%, rgba(15, 23, 42, 0.75) 100%); display: flex; flex-direction: column; justify-content: flex-end; padding: 4rem; color: #ffffff; z-index: 1; }
        .illustration-title { font-size: 1.85rem; font-weight: 800; margin-bottom: 0.5rem; letter-spacing: -0.02em; text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3); }
        .carousel-indicators { justify-content: flex-start; margin-left: 0; margin-right: 0; margin-bottom: 0; position: relative; }
        .carousel-indicators [data-bs-target] { width: 8px; height: 8px; border-radius: 50%; background-color: rgba(255, 255, 255, 0.5); border: none; margin: 0 4px; transition: all 0.3s ease; }
        .carousel-indicators .active { width: 24px; border-radius: 12px; background-color: #ffffff; }
        @media (max-width: 991.98px) {
            .login-illustration-side { display: none; }
            .login-form-side { padding: 2.5rem 1.5rem; }
        }
    </style>
</head>

<body>
    <div class="login-wrapper">
        <div class="login-form-side">
            <div>
                <a href="{{ url('/') }}" class="brand-logo">
                    <img src="{{ asset('img/simon-pc-logo.png') }}" alt="{{ config('edmms.short_name') }}"
                        style="width: 42px; height: 42px; object-fit: contain;">
                    <span>{{ config('edmms.short_name') }}</span>
                </a>
            </div>

            <div class="form-content my-auto py-4">
                <h1 class="welcome-heading">Welcome back</h1>
                <p class="welcome-subheading">Silakan masukkan detail akun Anda untuk masuk.</p>

                @if ($errors->any())
                    <div class="alert alert-danger border-0 shadow-sm d-flex align-items-center rounded-3 mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                        <div class="small fw-semibold">{{ $errors->first() }}</div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" autocomplete="off">
                    @csrf

                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control-custom" id="username" name="username"
                            value="{{ old('username') }}" placeholder="Masukkan username" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="password-input-group">
                            <input type="password" class="form-control-custom pe-5" id="password" name="password"
                                placeholder="••••••••" required>
                            <button type="button" class="password-toggle-btn" id="togglePassword"
                                aria-label="Toggle password visibility">
                                <i class="bi bi-eye-slash" id="toggleIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div class="form-check m-0">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember"
                                {{ old('remember') ? 'checked' : '' }}>
                            <label class="form-check-label" for="remember">Ingat selama 30 hari</label>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Sign in
                    </button>
                </form>
            </div>

            <div class="footer-copyright">
                <small>&copy; {{ date('Y') }} {{ config('edmms.app_name') }}. All rights reserved.</small>
            </div>
        </div>

        <div class="login-illustration-side">
            <div id="loginCarousel" class="carousel slide carousel-fade carousel-container" data-bs-ride="carousel" data-bs-interval="4000">
                <div class="carousel-inner">
                    <div class="carousel-item active">
                        <img src="{{ asset('img/gambar1.png') }}" alt="Slide 1" class="bg-full-img">
                        <div class="carousel-overlay">
                            <div class="carousel-indicators">
                                <button type="button" data-bs-target="#loginCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
                                <button type="button" data-bs-target="#loginCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
                                <button type="button" data-bs-target="#loginCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
                            </div>
                        </div>
                    </div>
                    <div class="carousel-item">
                        <img src="{{ asset('img/gambar2.png') }}" alt="Slide 2" class="bg-full-img">
                        <div class="carousel-overlay">
                            <div class="carousel-indicators">
                                <button type="button" data-bs-target="#loginCarousel" data-bs-slide-to="0" aria-label="Slide 1"></button>
                                <button type="button" data-bs-target="#loginCarousel" data-bs-slide-to="1" class="active" aria-current="true" aria-label="Slide 2"></button>
                                <button type="button" data-bs-target="#loginCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
                            </div>
                        </div>
                    </div>
                    <div class="carousel-item">
                        <img src="{{ asset('img/gambar3.png') }}" alt="Slide 3" class="bg-full-img">
                        <div class="carousel-overlay">
                            <h2 class="illustration-title">Centralized Management</h2>
                            <div class="carousel-indicators">
                                <button type="button" data-bs-target="#loginCarousel" data-bs-slide-to="0" aria-label="Slide 1"></button>
                                <button type="button" data-bs-target="#loginCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
                                <button type="button" data-bs-target="#loginCarousel" data-bs-slide-to="2" class="active" aria-current="true" aria-label="Slide 3"></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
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
</body>

</html>
