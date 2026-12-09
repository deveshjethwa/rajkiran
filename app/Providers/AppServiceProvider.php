<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('components.pagination');

        Gate::define('module', fn (User $user, string $permission): bool => $user->hasPermission($permission));
        Gate::define('admin', fn (User $user): bool => $user->isAdmin());
        Gate::define('super-admin', fn (User $user): bool => $user->isSuperAdmin());

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip()));
        RateLimiter::for('public-forms', fn (Request $request) => Limit::perMinute(6)->by($request->ip()));

        Blade::directive('money', fn (string $expression) => "<?php echo e(\App\Support\Money::format({$expression})); ?>");

        View::composer(['layouts.*', 'public.*', 'partials.*', 'components.*', 'admin.*', 'customer.*', 'staff.*', 'auth.*'], function ($view): void {
            $view->with('settings', $this->app->make(Settings::class));
        });

        View::composer('layouts.public', function ($view): void {
            try {
                $menu = Schema::hasTable('categories')
                    ? Category::query()->active()->where('show_in_menu', true)->ordered()->get(['name', 'slug'])
                    : collect();
            } catch (Throwable) {
                $menu = collect();
            }

            $view->with('menuCategories', $menu);
        });
    }
}
