<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username dan password wajib diisi.',
            'password.required' => 'Username dan password wajib diisi.',
        ]);

        $turnstileSiteKey = trim((string) config('services.turnstile.site_key', ''));
        $turnstileSecret = trim((string) config('services.turnstile.secret_key', ''));
        if ($turnstileSiteKey !== '' && $turnstileSecret !== '') {
            $token = trim((string) $request->input('cf-turnstile-response', ''));
            if ($token === '') {
                return back()
                    ->withInput($request->only('username', 'remember'))
                    ->withErrors(['captcha' => 'Silakan selesaikan verifikasi Cloudflare terlebih dahulu.']);
            }

            try {
                $verify = Http::asForm()->timeout(6)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $turnstileSecret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);

                if (! $verify->ok() || ! $verify->json('success')) {
                    return back()
                        ->withInput($request->only('username', 'remember'))
                        ->withErrors(['captcha' => 'Verifikasi Cloudflare tidak valid atau kadaluarsa. Silakan coba lagi.']);
                }

                $verifiedHost = strtolower(trim((string) $verify->json('hostname', '')));
                $allowedHosts = array_filter([
                    strtolower((string) $request->getHost()),
                    strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
                ]);
                if ($verifiedHost !== '' && ! empty($allowedHosts) && ! in_array($verifiedHost, $allowedHosts, true)) {
                    return back()
                        ->withInput($request->only('username', 'remember'))
                        ->withErrors(['captcha' => 'Token verifikasi Cloudflare tidak cocok dengan domain ini.']);
                }
            } catch (\Throwable) {
                return back()
                    ->withInput($request->only('username', 'remember'))
                    ->withErrors(['captcha' => 'Gagal terhubung ke server verifikasi Cloudflare. Silakan coba lagi.']);
            }
        }

        $username = trim($credentials['username']);
        $password = $credentials['password'];
        $remember = $request->boolean('remember');

        $user = User::with('role')->where('username', $username)->first();

        if (! $user || ! $user->is_active || $user->isLocked()) {
            return back()
                ->withInput($request->only('username', 'remember'))
                ->withErrors(['username' => 'Username atau password salah, atau akun terkunci sementara.']);
        }

        if (! Hash::check($password, $user->password)) {
            // Reset expired lockout counter so user gets fresh attempts after lock window passes
            if ($user->locked_until !== null && $user->locked_until->isPast()) {
                $user->failed_attempts = 0;
                $user->locked_until = null;
            }

            $attempts = $user->failed_attempts + 1;
            $maxAttempts = (int) config('simonpc.auth.max_login_attempts', 5);
            $lockMinutes = (int) config('simonpc.auth.lockout_minutes', 15);

            $user->failed_attempts = $attempts;
            if ($attempts >= $maxAttempts) {
                $user->locked_until = now()->addMinutes($lockMinutes);
            }
            $user->save();

            return back()
                ->withInput($request->only('username', 'remember'))
                ->withErrors(['username' => 'Username atau password salah, atau akun terkunci sementara.']);
        }

        $user->update([
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->flash('just_logged_in', true);

        ActivityLog::record($user->id, null, 'login', 'User logged in', $request->ip());

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $userId = Auth::id();
        if ($userId !== null) {
            ActivityLog::record($userId, null, 'logout', 'User logged out', $request->ip());
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
