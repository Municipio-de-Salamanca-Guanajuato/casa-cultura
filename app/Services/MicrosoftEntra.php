<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Inicio de sesión con Microsoft Entra ID (OpenID Connect, flujo "authorization code").
 *
 * 1. urlInicio(): manda al usuario a Microsoft para que elija su cuenta institucional.
 * 2. cuenta(): con el "code" que regresa Microsoft pide el token y devuelve los datos de la persona.
 *
 * El id_token llega directo del endpoint de Microsoft por HTTPS (no del navegador), por eso no se verifica
 * su firma; sí se valida que sea de nuestro tenant (tid), para nuestra app (aud), que no haya expirado
 * y que traiga el mismo nonce que se mandó.
 */
class MicrosoftEntra
{
    private string $tenantId;
    private string $clientId;
    private string $clientSecret;
    private int $timeout;

    public function __construct()
    {
        $this->tenantId = (string) config('services.microsoft.tenant_id');
        $this->clientId = (string) config('services.microsoft.client_id');
        $this->clientSecret = (string) config('services.microsoft.client_secret');
        $this->timeout = (int) config('services.microsoft.timeout', 10);
    }

    // Faltan datos en el .env
    public function configurado(): bool
    {
        return $this->tenantId !== '' && $this->clientId !== '' && $this->clientSecret !== '';
    }

    public function urlInicio(string $state, string $nonce, string $redirectUri): string
    {
        return $this->endpoint('authorize') . '?' . http_build_query([
            'client_id' => $this->clientId,
            'response_type' => 'code',
            'redirect_uri' => $redirectUri,
            'response_mode' => 'query',
            'scope' => 'openid profile email',
            'state' => $state,
            'nonce' => $nonce,
            'prompt' => 'select_account',
        ]);
    }

    /**
     * Cambia el code por el token y regresa: oid, nombre, correo, roles.
     *
     * @throws RuntimeException con un mensaje para mostrar al usuario
     */
    public function cuenta(string $code, string $nonce, string $redirectUri): array
    {
        try {
            $respuesta = Http::asForm()->timeout($this->timeout)->post($this->endpoint('token'), [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $redirectUri,
                'scope' => 'openid profile email',
            ]);
        } catch (\Throwable $e) {
            Log::error('Entra: no se pudo conectar con Microsoft', ['error' => $e->getMessage()]);
            throw new RuntimeException('No se pudo conectar con Microsoft. Intenta de nuevo en unos minutos.');
        }

        if ($respuesta->failed() || !$respuesta->json('id_token')) {
            // Ej. AADSTS7000215 (secreto inválido) o AADSTS7000222 (secreto vencido): se registra para el administrador
            Log::error('Entra: error al obtener el token', [
                'status' => $respuesta->status(),
                'error' => $respuesta->json('error'),
                'descripcion' => $respuesta->json('error_description'),
            ]);
            throw new RuntimeException('Microsoft no aceptó el inicio de sesión. Si el problema sigue, contacta al administrador.');
        }

        $datos = $this->leerToken($respuesta->json('id_token'));

        // Los IDs de Azure (UUID) no distinguen mayúsculas: en el .env pueden venir en MAYÚSCULAS y en el token en minúsculas
        if (strcasecmp((string) ($datos['tid'] ?? ''), $this->tenantId) !== 0
            || strcasecmp((string) ($datos['aud'] ?? ''), $this->clientId) !== 0) {
            Log::warning('Entra: token de otro tenant o de otra aplicación', ['tid' => $datos['tid'] ?? null, 'aud' => $datos['aud'] ?? null]);
            throw new RuntimeException('La cuenta no pertenece a la organización.');
        }

        if (($datos['nonce'] ?? null) === null || !hash_equals($nonce, (string) $datos['nonce'])) {
            throw new RuntimeException('El inicio de sesión no es válido. Intenta de nuevo.');
        }

        if (($datos['exp'] ?? 0) < time()) {
            throw new RuntimeException('El inicio de sesión expiró. Intenta de nuevo.');
        }

        // Correo institucional: "email" si viene, si no el usuario de Microsoft (UPN)
        $correo = mb_strtolower(trim((string) ($datos['email'] ?? $datos['preferred_username'] ?? $datos['upn'] ?? '')));

        if (empty($datos['oid']) || $correo === '') {
            throw new RuntimeException('Microsoft no regresó los datos de la cuenta.');
        }

        return [
            'oid' => (string) $datos['oid'],
            'nombre' => (string) ($datos['name'] ?? $correo),
            'correo' => $correo,
            'roles' => (array) ($datos['roles'] ?? []), // App roles asignados en Entra (ej. ["superadmin"])
        ];
    }

    // Parte central (payload) del JWT, en base64url
    private function leerToken(string $token): array
    {
        $partes = explode('.', $token);
        if (count($partes) !== 3) {
            throw new RuntimeException('Microsoft regresó una respuesta inválida.');
        }

        $json = base64_decode(strtr($partes[1], '-_', '+/') . str_repeat('=', (4 - strlen($partes[1]) % 4) % 4));
        $datos = json_decode((string) $json, true);

        if (!is_array($datos)) {
            throw new RuntimeException('Microsoft regresó una respuesta inválida.');
        }

        return $datos;
    }

    private function endpoint(string $tipo): string
    {
        return 'https://login.microsoftonline.com/' . rawurlencode($this->tenantId) . '/oauth2/v2.0/' . $tipo;
    }
}
