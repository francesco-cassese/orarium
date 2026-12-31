<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Al massimo 60 richieste al minuto per ogni indirizzo IP sulle rotte dell'API.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        // Al massimo 5 tentativi di accesso al minuto per ogni coppia email e indirizzo IP.
        // Questo limite è usato dalla rotta di login (routes/api.php, middleware throttle:login).
        RateLimiter::for('login', function (Request $request) {
            // Se l'email manca o non è un testo (per esempio un array) uso una chiave vuota: l'errore lo darà la validazione.
            $email = $request->input('email');
            $email = is_string($email) ? strtolower($email) : '';

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });
    }
}
