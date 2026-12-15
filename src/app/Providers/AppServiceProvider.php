<?php

namespace App\Providers;

use App\Models\Notifikasi;
use App\Models\OpenCourseWare;
use App\Policies\OcwPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Gate::policy(OpenCourseWare::class, OcwPolicy::class);

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        View::composer('layouts.app', function ($view): void {
            $unreadCount = 0;

            if (Auth::check() && Schema::hasTable('notifikasi')) {
                $unreadCount = Notifikasi::untukPengguna((int) Auth::id())
                    ->belumDibaca()
                    ->count();
            }

            $view->with('unreadNotifikasiCount', $unreadCount);
        });
    }
}
