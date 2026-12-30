<?php

namespace App\Providers;

use App\Models\AppNotification;
use App\Models\AttendanceSetting;
use App\Models\SchoolSetting;
use App\Models\SchoolYear;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        Paginator::useTailwind();

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        if (! $this->app->runningInConsole() && request()->getHost()) {
            config([
                'app.url' => request()->getSchemeAndHttpHost() . request()->getBaseUrl(),
            ]);
        }

        View::composer(['layouts.app', 'layouts.guest'], function ($view) {
            if (! Schema::hasTable('school_settings')) {
                return;
            }

            $schoolSetting = SchoolSetting::current();
            $activeYear = SchoolYear::active();
            $attSetting = AttendanceSetting::current();
            $unreadNotifications = collect();
            $unreadCount = 0;

            if (Auth::check() && Schema::hasTable('notifications')) {
                $unreadNotifications = AppNotification::where(function ($q) {
                    $q->whereNull('user_id')->orWhere('user_id', Auth::id());
                })
                    ->orderByDesc('id')
                    ->limit(8)
                    ->get();

                $unreadCount = $unreadNotifications->where('is_read', false)->count();
            }

            $view->with(compact('schoolSetting', 'activeYear', 'attSetting', 'unreadNotifications', 'unreadCount'));
        });
    }
}
