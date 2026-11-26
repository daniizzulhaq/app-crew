<?php

namespace App\Providers;

use App\Models\CompanySetting;
use App\Models\Role;
use App\Support\Menu;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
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
        Paginator::useBootstrapFive();
        Carbon::setLocale(config('app.locale'));

        // Paksa https bila APP_URL https atau request datang lewat tunnel https (ngrok)
        if (str_starts_with((string) config('app.url'), 'https://')
            || request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }

        // Super Admin otomatis lolos semua pengecekan permission
        Gate::before(function ($user, $ability) {
            return $user->hasRole(Role::SUPER_ADMIN) ? true : null;
        });

        // Data perusahaan tersedia di semua view
        View::composer('*', function ($view) {
            static $company = null;
            $company ??= CompanySetting::current();
            $view->with('company', $company);
        });

        // Menu sidebar
        View::composer('layouts.partials.sidebar', function ($view) {
            $view->with('menus', Menu::build(auth()->user()));
        });
    }
}
