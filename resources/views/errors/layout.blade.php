<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code') - @yield('title') | {{ config('simonpc.short_name', 'SIMON-PC') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('img/simon-pc-logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            background: linear-gradient(155deg, #eef4ff 0%, #f8fafd 60%, #e8eefb 100%);
            color: #1e293b;
        }

        .error-card {
            width: 100%;
            max-width: 480px;
            background: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.9);
            border-radius: 30px;
            padding: 2.5rem 2.25rem;
            text-align: center;
            box-shadow:
                16px 16px 32px rgba(166, 180, 200, 0.35),
                -14px -14px 30px rgba(255, 255, 255, 0.95),
                inset 2px 2px 6px rgba(255, 255, 255, 0.85);
        }

        .error-brand {
            width: 64px;
            height: 64px;
            margin: 0 auto 1.15rem;
            border-radius: 20px;
            background: #f4f7fc;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 10px;
            box-shadow: 6px 6px 14px rgba(166, 180, 200, 0.3), -6px -6px 14px #ffffff;
        }

        .error-brand img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .error-code {
            font-size: 4.25rem;
            font-weight: 800;
            line-height: 1;
            letter-spacing: -0.04em;
            background: linear-gradient(135deg, #4f46e5 0%, #2563eb 55%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.65rem;
        }

        .error-title {
            font-size: 1.35rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 0.6rem;
        }

        .error-desc {
            font-size: 0.92rem;
            font-weight: 500;
            color: #64748b;
            line-height: 1.6;
            margin-bottom: 1.75rem;
        }

        .error-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
        }

        .btn-primary-clay {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.8rem 1.4rem;
            border-radius: 16px;
            border: none;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 700;
            color: #ffffff;
            background: linear-gradient(135deg, #4f46e5 0%, #2563eb 55%, #3b82f6 100%);
            box-shadow: 8px 8px 18px rgba(37, 99, 235, 0.3), -4px -4px 10px #ffffff;
            cursor: pointer;
            transition: transform 0.2s ease;
        }

        .btn-primary-clay:hover {
            transform: translateY(-2px);
        }

        .btn-soft-clay {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.8rem 1.25rem;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 700;
            color: #475569;
            background: #f8fafc;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .btn-soft-clay:hover {
            background: #eef2f9;
        }

        .error-footer {
            margin-top: 1.75rem;
            font-size: 0.78rem;
            font-weight: 600;
            color: #94a3b8;
        }
    </style>
</head>

<body>
    <div class="error-card">
        <div class="error-brand">
            <img src="{{ asset('img/simon-pc-logo.png') }}" alt="{{ config('simonpc.short_name', 'SIMON-PC') }}">
        </div>

        <div class="error-code">@yield('code')</div>
        <h1 class="error-title">@yield('title')</h1>
        <p class="error-desc">@yield('message')</p>

        <div class="error-actions">
            @auth
                <a href="{{ route('dashboard') }}" class="btn-primary-clay">
                    <i class="bi bi-speedometer2"></i> Ke Dashboard
                </a>
            @else
                <a href="{{ route('login') }}" class="btn-primary-clay">
                    <i class="bi bi-box-arrow-in-right"></i> Halaman Login
                </a>
            @endauth

            @hasSection('extra_action')
                @yield('extra_action')
            @else
                <button type="button" class="btn-soft-clay" onclick="window.history.back()">
                    <i class="bi bi-arrow-left"></i> Kembali
                </button>
            @endif
        </div>

        <div class="error-footer">
            &copy; {{ date('Y') }} {{ config('simonpc.short_name', 'SIMON-PC') }} &middot; {{ config('simonpc.app_name', 'Sistem Informasi Monitoring PC') }}
        </div>
    </div>
</body>

</html>
