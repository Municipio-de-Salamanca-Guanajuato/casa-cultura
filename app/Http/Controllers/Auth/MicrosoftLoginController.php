<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MicrosoftEntra;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Inicio de sesión con Microsoft Entra ID (único método de acceso al sistema).
 * Solo llegan aquí las personas asignadas a la app en Azure ("Assignment required" = Sí).
 */
class MicrosoftLoginController extends Controller
{
    // GET /login/microsoft: manda a Microsoft para elegir la cuenta institucional
    public function redirigir(Request $request, MicrosoftEntra $entra)
    {
        if (!$entra->configurado()) {
            Log::error('Entra: faltan MICROSOFT_TENANT_ID, MICROSOFT_CLIENT_ID o MICROSOFT_CLIENT_SECRET en el .env');
            return redirect()->route('login')->with('error', 'El inicio de sesión con Microsoft no está configurado. Contacta al administrador.');
        }

        // state: protege contra CSRF; nonce: liga el token a este intento de inicio de sesión
        $state = Str::random(40);
        $nonce = Str::random(40);
        $request->session()->put('entra_state', $state);
        $request->session()->put('entra_nonce', $nonce);

        return redirect()->away($entra->urlInicio($state, $nonce, route('callbackMicrosoft')));
    }

    // GET /login/microsoft/callback: Microsoft regresa aquí con el code
    public function callback(Request $request, MicrosoftEntra $entra)
    {
        $state = (string) $request->session()->pull('entra_state', '');
        $nonce = (string) $request->session()->pull('entra_nonce', '');

        // Canceló, no está asignado a la app (AADSTS50105) u otro error de Microsoft
        if ($request->filled('error')) {
            Log::warning('Entra: Microsoft regresó un error', [
                'error' => $request->query('error'),
                'descripcion' => Str::limit((string) $request->query('error_description'), 300),
            ]);

            return redirect()->route('login')->with('error', $request->query('error') === 'access_denied'
                ? 'No tienes acceso al sistema o cancelaste el inicio de sesión. Si necesitas acceso, contacta al administrador.'
                : 'Microsoft no permitió el inicio de sesión. Si el problema sigue, contacta al administrador.');
        }

        if ($state === '' || $nonce === '' || !hash_equals($state, (string) $request->query('state')) || !$request->filled('code')) {
            return redirect()->route('login')->with('error', 'El inicio de sesión expiró o no es válido. Intenta de nuevo.');
        }

        try {
            $cuenta = $entra->cuenta((string) $request->query('code'), $nonce, route('callbackMicrosoft'));
        } catch (RuntimeException $e) {
            return redirect()->route('login')->with('error', $e->getMessage());
        }

        $user = User::desdeEntra($cuenta);
        if (!$user) {
            Log::warning('Entra: el correo ya está ligado a otra cuenta de Microsoft', ['correo' => $cuenta['correo']]);
            return redirect()->route('login')->with('error', 'Tu correo ya está ligado a otra cuenta en el sistema. Contacta al administrador.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        // roles_entra: los App roles que mandó Microsoft (vacío = sin App role asignado, entra como Administrador)
        Log::info('Entra: inicio de sesión', ['user_id' => $user->id, 'rol' => $user->rol, 'roles_entra' => $cuenta['roles']]);

        return redirect()->intended(route('home'));
    }
}
