<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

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
        Carbon::setLocale(config('app.locale'));

        if (is_string($socket = config('inertia.ssr.socket')) && $socket !== '') {
            Inertia::configureSsrRequestUsing(
                fn (PendingRequest $request): PendingRequest => $request->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $socket]]),
            );
        }

        // Deteksi N+1 query sejak development; tidak aktif di production.
        Model::preventLazyLoading(! $this->app->isProduction());

        // Hanya staf (admin/editor) yang boleh masuk panel admin.
        Gate::define('access-admin', fn (User $user): bool => $user->isStaff());

        // Audit log memuat aktivitas semua staf (termasuk IP), jadi hanya admin.
        // Data order memuat email pelanggan dan nominal, jadi hanya admin.
        Gate::define('view-orders', fn (User $user): bool => $user->isAdmin());

        // Refund mengubah uang dan mencabut lisensi pembeli: hanya admin (RTD-045).
        Gate::define('refund-orders', fn (User $user): bool => $user->isAdmin());

        Gate::define('view-licenses', fn (User $user): bool => $user->isAdmin());

        Gate::define('view-audit-log', fn (User $user): bool => $user->isAdmin());

        // Alias pendek untuk kolom polymorphic (mis. `audit_logs.subject_type`), bukan nama class.
        Relation::enforceMorphMap([
            'article' => Article::class,
            'category' => Category::class,
            'order' => Order::class,
            'product' => Product::class,
            'user' => User::class,
        ]);

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(10)->letters()->numbers()->uncompromised()
            : Password::min(10)->letters()->numbers());
    }
}
