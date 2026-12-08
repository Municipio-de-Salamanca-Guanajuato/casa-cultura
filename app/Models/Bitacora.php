<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Bitácora de movimientos del sistema (solo la consulta el SuperAdmin).
 * Los modelos con el trait RegistraBitacora escriben aquí solos al registrar, editar, cambiar estatus o eliminar;
 * los inicios de sesión, descargas y bajas masivas se registran con Bitacora::registrar().
 */
class Bitacora extends Model
{
    protected $table = 'bitacora';
    protected $primaryKey = 'idbitacora';

    public const UPDATED_AT = null; // Los movimientos no se editan

    protected $fillable = [
        'user_id',
        'usuario',
        'modulo',
        'accion',
        'registro_id',
        'descripcion',
        'cambios',
        'ip',
    ];

    protected $casts = [
        'cambios' => 'array',
    ];

    // Acentos tal cual en el JSON (sin é) para que el buscador encuentre "Pérez" dentro de los cambios
    protected function asJson($value)
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Guarda un movimiento. Si algo falla solo se anota en el log de Laravel:
     * la bitácora nunca debe impedir que se guarde una inscripción, un pago, etc.
     *
     * @param array|null $cambios [['campo' => 'Teléfono', 'antes' => '464...', 'despues' => '462...'], ...]
     * @param User|null  $user    Para cuando todavía no hay sesión (ej. evento de inicio de sesión)
     */
    public static function registrar(string $modulo, string $accion, string $descripcion, ?int $registroId = null, ?array $cambios = null, ?User $user = null): void
    {
        try {
            $user ??= auth()->user();

            static::create([
                'user_id' => $user?->id,
                'usuario' => $user?->name ?? static::usuarioSistema(),
                'modulo' => $modulo,
                'accion' => $accion,
                'registro_id' => $registroId,
                'descripcion' => Str::limit($descripcion, 495),
                'cambios' => $cambios ?: null,
                'ip' => app()->runningInConsole() ? null : request()->ip(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Bitácora: no se pudo registrar el movimiento', [
                'modulo' => $modulo,
                'accion' => $accion,
                'error' => $e->getMessage(),
            ]);
        }
    }

    // Movimientos sin persona: pagos que registra Cajas/SUGA por la API, comandos de consola
    private static function usuarioSistema(): string
    {
        if (app()->runningInConsole()) {
            return 'Sistema (consola)';
        }

        return request()->is('api/*') ? 'Sistema (Cajas/SUGA)' : 'Sistema';
    }
}
