<?php

namespace App\Providers;

use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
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
        // Render serves the site over HTTPS behind a proxy; without this, CSS/JS links
        // can be generated as http:// and the browser blocks them.
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        // Role check used by `can:admin` route middleware and @can('admin') in views.
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        // @peso($amount) -> ₱1,234.50
        Blade::directive('peso', fn ($expression) => "<?php echo '₱'.number_format((float) ({$expression}), 2); ?>");

        // Bell count in the sidebar, computed from real data on each page load.
        View::composer('partials.sidebar', function ($view) {
            $view->with('alertCount', Auth::check() ? app(DashboardService::class)->alertCount() : 0);
        });
    }
}