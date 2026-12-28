<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Lead;
use App\Models\User;
use App\Models\Vehicle;
use App\Policies\LeadPolicy;
use App\Policies\UserPolicy;
use App\Policies\VehiclePolicy;
use App\Storage\SupabaseStorageAdapter;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use League\Flysystem\Filesystem;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::policy(Vehicle::class, VehiclePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Lead::class, LeadPolicy::class);

        Storage::extend('supabase', function ($app, array $config): FilesystemAdapter {
            $adapter = new SupabaseStorageAdapter(
                proxyUrl: (string) ($config['proxy_url'] ?? ''),
                token: (string) ($config['token'] ?? ''),
                publicBaseUrl: (string) ($config['url'] ?? ''),
            );

            return new FilesystemAdapter(
                new Filesystem($adapter, $config),
                $adapter,
                $config,
            );
        });

        Password::defaults(function () {
            $rule = Password::min(12)->mixedCase()->numbers();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });

        if ($this->app->isProduction()) {
            config(['session.secure' => true]);
        }

        // Derrière un proxy qui n'envoie pas X-Forwarded-Proto (ex. Back4app / Vercel),
        // on force les liens et assets en HTTPS dès que APP_URL est en https://.
        $appUrl = (string) config('app.url');
        if ($this->app->isProduction() && str_starts_with($appUrl, 'https://')) {
            URL::forceScheme('https');
            URL::forceRootUrl(rtrim($appUrl, '/'));
        }

        ResetPassword::createUrlUsing(function (User $user, string $token): string {
            return route('admin.password.reset', [
                'token' => $token,
                'email' => $user->email,
            ]);
        });
    }
}
