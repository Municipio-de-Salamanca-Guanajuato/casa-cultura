<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Solo deja pasar al SuperAdmin (rol 1, App role "superadmin" en Entra).
 * Se usa después de "auth": Route::...->middleware(['auth', 'superadmin']).
 */
class SoloSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->esSuperAdmin(), 403, 'Esta sección es solo para el SuperAdmin.');

        return $next($request);
    }
}
