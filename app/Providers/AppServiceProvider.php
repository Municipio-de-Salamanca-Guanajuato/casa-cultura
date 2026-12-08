<?php

namespace App\Providers;

use App\Models\Bitacora;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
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
        // Bitácora: inicios y cierres de sesión (al momento del evento todavía/ya no hay usuario en sesión, por eso se pasa)
        Event::listen(Login::class, function (Login $evento) {
            Bitacora::registrar('Sesión', 'Inició sesión', (string) $evento->user->email, $evento->user->id, null, $evento->user);
        });

        Event::listen(Logout::class, function (Logout $evento) {
            if ($evento->user) {
                Bitacora::registrar('Sesión', 'Cerró sesión', (string) $evento->user->email, $evento->user->id, null, $evento->user);
            }
        });
    }
}
