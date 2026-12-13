<?php

namespace App\Http\Controllers;

use App\Models\AttendanceSetting;
use App\Models\SchoolSetting;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $school = SchoolSetting::current();
        $settings = AttendanceSetting::current();

        return view('auth.login', compact('school', 'settings'));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $throttleKey = Str::lower(trim($credentials['login'])) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik."]);
        }

        $loginValue = trim($credentials['login']);
        $field = filter_var($loginValue, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::with('role')->where($field, $loginValue)->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            AuditLogService::record(
                'auth.login_failed',
                "Percobaan login gagal untuk identitas: {$loginValue}",
                null,
                null,
                ['login' => $loginValue],
                $user?->id
            );

            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Email/username atau kata sandi tidak sesuai.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('login'))
                ->withErrors(['login' => 'Akun Anda sedang dinonaktifkan. Hubungi Administrator madrasah.']);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        AuditLogService::record(
            'auth.login_success',
            "Pengguna {$user->name} ({$user->role?->display_name}) berhasil masuk.",
            $user
        );

        $settings = AttendanceSetting::current();
        if ($user->isAdmin() && ($settings->require_admin_otp || $user->otp_enabled)) {
            $request->session()->put('otp_verified', false);
            $this->issueOtpForUser($user);

            return redirect()->route('otp.notice');
        }

        $request->session()->put('otp_verified', true);

        return redirect()->intended(route('dashboard'));
    }

    public function showOtpNotice(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        if ($request->session()->get('otp_verified', false)) {
            return redirect()->route('dashboard');
        }

        if (! $user->otp_code_hash || ! $user->otp_expires_at || $user->otp_expires_at->isPast()) {
            $this->issueOtpForUser($user);
        }

        $school = SchoolSetting::current();
        $devOtpPreview = session('dev_otp_preview');

        return view('auth.otp', compact('school', 'user', 'devOtpPreview'));
    }

    public function resendOtp(): RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        $this->issueOtpForUser($user);

        return back()->with('success', 'Kode OTP baru telah dibuat dan dikirim sesuai konfigurasi sistem.');
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Kode OTP 6 digit wajib diisi.',
            'otp.digits' => 'Kode OTP harus berupa 6 angka.',
        ]);

        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        $throttleKey = 'otp-verify|' . $user->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors(['otp' => "Terlalu banyak percobaan OTP. Coba lagi dalam {$seconds} detik."]);
        }

        if (! $user->otp_code_hash || ! $user->otp_expires_at || $user->otp_expires_at->isPast()) {
            return back()->withErrors(['otp' => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode OTP.']);
        }

        if (! Hash::check($request->input('otp'), $user->otp_code_hash)) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors(['otp' => 'Kode OTP tidak valid.']);
        }

        RateLimiter::clear($throttleKey);
        $user->forceFill([
            'otp_code_hash' => null,
            'otp_expires_at' => null,
        ])->save();

        $request->session()->forget('dev_otp_preview');
        $request->session()->put('otp_verified', true);

        AuditLogService::record('auth.otp_verified', 'Verifikasi OTP admin berhasil.', $user);

        return redirect()->intended(route('dashboard'))->with('success', 'Verifikasi OTP berhasil. Selamat datang!');
    }

    public function showForgotPassword(): View|RedirectResponse
    {
        $settings = AttendanceSetting::current();
        $school = SchoolSetting::current();

        return view('auth.forgot-password', compact('settings', 'school'));
    }

    public function sendResetToken(Request $request): RedirectResponse
    {
        $settings = AttendanceSetting::current();
        if (! $settings->allow_forgot_password) {
            return back()->withErrors(['email' => 'Fitur lupa kata sandi mandiri dinonaktifkan oleh kebijakan Admin. Hubungi Operator Madrasah.']);
        }

        $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $request->email)->where('is_active', true)->first();
        if ($user) {
            $rawToken = Str::random(40);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($rawToken), 'created_at' => now()]
            );

            $resetUrl = route('password.reset', ['token' => $rawToken, 'email' => $user->email]);
            Log::info("[MIS DARUSSALAM] Link reset password untuk {$user->email}: {$resetUrl}");

            if (app()->environment('local') && config('mail.default') === 'log') {
                session()->flash('dev_reset_link', $resetUrl);
            }

            AuditLogService::record('auth.password_reset_requested', "Permintaan reset password untuk {$user->email}", $user, null, null, $user->id);
        }

        return back()->with('success', 'Jika email terdaftar dan aktif, instruksi pengaturan ulang kata sandi telah diproses.');
    }

    public function showResetPassword(Request $request, string $token): View
    {
        $school = SchoolSetting::current();
        $email = $request->query('email', '');

        return view('auth.reset-password', compact('school', 'token', 'email'));
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $settings = AttendanceSetting::current();
        if (! $settings->allow_forgot_password) {
            return redirect()->route('login')->with('error', 'Reset kata sandi dinonaktifkan oleh Admin.');
        }

        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();
        if (! $record || ! Hash::check($request->token, $record->token)) {
            return back()->withErrors(['email' => 'Token pengaturan ulang kata sandi tidak valid atau telah digunakan.']);
        }

        if (now()->subMinutes(60)->gt($record->created_at)) {
            return back()->withErrors(['email' => 'Token reset kata sandi telah kedaluwarsa.']);
        }

        $user = User::where('email', $request->email)->firstOrFail();
        $user->forceFill(['password' => Hash::make($request->password)])->save();
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        AuditLogService::record('auth.password_reset_completed', "Kata sandi untuk {$user->email} berhasil diperbarui.", $user, null, null, $user->id);

        return redirect()->route('login')->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            AuditLogService::record('auth.logout', "Pengguna {$user->name} keluar dari sistem.", $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dengan aman.');
    }

    private function issueOtpForUser(User $user): void
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $user->forceFill([
            'otp_code_hash' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(10),
        ])->save();

        Log::info("[MIS DARUSSALAM OTP] Kode OTP untuk {$user->email}: {$otp} (berlaku 10 menit)");

        if (app()->environment('local') && config('mail.default') === 'log') {
            session()->flash('dev_otp_preview', $otp);
        }
    }
}
