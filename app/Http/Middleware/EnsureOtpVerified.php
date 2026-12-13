<?php

namespace App\Http\Middleware;

use App\Models\AttendanceSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureOtpVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if (! $user) {
            return $next($request);
        }

        $settings = AttendanceSetting::current();
        $needsOtp = $user->isAdmin() && ($settings->require_admin_otp || $user->otp_enabled);

        if ($needsOtp && ! $request->session()->get('otp_verified', false)) {
            if (! $request->routeIs('otp.*') && ! $request->routeIs('logout')) {
                return redirect()->route('otp.notice');
            }
        }

        return $next($request);
    }
}
