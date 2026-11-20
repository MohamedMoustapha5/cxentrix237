<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\Utilisateur;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Model::preventLazyLoading(! $this->app->isProduction());

        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (Utilisateur $utilisateur): bool => $utilisateur->role->autorise($permission));
        }

        RateLimiter::for('connexion', fn (Request $request): Limit => Limit::perMinute(10)->by(
            Str::transliterate(Str::lower($request->string('email')).'|'.$request->ip())
        ));

        // Questionnaire QR public : protège contre l'envoi massif automatisé (le doublon humain est géré à part).
        RateLimiter::for('questionnaire', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));
    }
}
