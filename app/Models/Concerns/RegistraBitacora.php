<?php

namespace App\Models\Concerns;

use App\Models\Bitacora;

/**
 * Registra en la bitácora cada alta, edición, cambio de estatus o eliminación del modelo,
 * con lo que cambió (antes → después).
 *
 * Opciones en el modelo:
 *  - protected string $bitacoraModulo = 'Alumnos';                       Nombre del módulo
 *  - protected array  $bitacoraCampos = ['telefono' => 'Teléfono'];      Nombre de cada campo
 *  - protected array  $bitacoraIgnorar = ['disponibles'];                Campos que no se registran
 *  - protected array  $bitacoraEventos = ['updated'];                    Solo esos eventos (default: todos)
 *  - protected array  $bitacoraAcciones = ['created' => 'Inscribió'];    Textos de la acción (created, editado, baja, alta, deleted)
 *  - public function descripcionBitacora(): string                       Qué registro es (ej. nombre del alumno)
 *  - protected function valorBitacora(string $campo, $valor): ?string    Texto de un valor (ej. idaula → nombre del aula)
 *
 * Ojo: los update() masivos (Modelo::where(...)->update()) y DB::table() no pasan por aquí;
 * esos se registran a mano con Bitacora::registrar().
 */
trait RegistraBitacora
{
    public static function bootRegistraBitacora(): void
    {
        static::created(fn ($modelo) => $modelo->registrarEnBitacora('created'));
        static::updated(fn ($modelo) => $modelo->registrarEnBitacora('updated'));
        static::deleted(fn ($modelo) => $modelo->registrarEnBitacora('deleted'));
    }

    protected function registrarEnBitacora(string $evento): void
    {
        if (!in_array($evento, $this->bitacoraEventos ?? ['created', 'updated', 'deleted'], true)) {
            return;
        }

        $ignorar = array_merge([$this->getKeyName(), 'created_at', 'updated_at'], $this->bitacoraIgnorar ?? []);

        // [campo => [antes, después]]
        $diferencias = match ($evento) {
            'created' => collect($this->getAttributes())->except($ignorar)
                ->reject(fn ($v) => $v === null || $v === '')
                ->map(fn ($v) => [null, $v]),
            'updated' => collect($this->getChanges())->except($ignorar)
                ->map(fn ($v, $campo) => [$this->getRawOriginal($campo), $v])
                ->reject(fn ($par) => (string) $par[0] === (string) $par[1]),
            'deleted' => collect($this->getAttributes())->except($ignorar)
                ->reject(fn ($v) => $v === null || $v === '')
                ->map(fn ($v) => [$v, null]),
        };

        // Ej. el taller solo cambió "disponibles" (ignorado) por una inscripción: no se registra nada
        if ($evento === 'updated' && $diferencias->isEmpty()) {
            return;
        }

        $cambios = $diferencias->map(fn ($par, $campo) => [
            'campo' => $this->nombreCampoBitacora($campo),
            'antes' => $this->textoValorBitacora($campo, $par[0]),
            'despues' => $this->textoValorBitacora($campo, $par[1]),
        ])->values()->all();

        Bitacora::registrar(
            $this->bitacoraModulo ?? class_basename($this),
            $this->accionBitacora($evento, $diferencias->keys()->all()),
            $this->descripcionBitacora(),
            (int) $this->getKey() ?: null,
            $cambios
        );
    }

    protected function accionBitacora(string $evento, array $campos): string
    {
        $acciones = array_merge([
            'created' => 'Registró',
            'editado' => 'Editó',
            'baja' => 'Dio de baja',
            'alta' => 'Reactivó',
            'deleted' => 'Eliminó',
        ], $this->bitacoraAcciones ?? []);

        if ($evento !== 'updated') {
            return $acciones[$evento];
        }

        // Solo cambió el estatus: baja o reactivación
        if ($campos === ['estatus']) {
            return (string) $this->estatus === '0' ? $acciones['baja'] : $acciones['alta'];
        }

        return $acciones['editado'];
    }

    public function descripcionBitacora(): string
    {
        return ($this->bitacoraModulo ?? class_basename($this)) . ' #' . $this->getKey();
    }

    private function nombreCampoBitacora(string $campo): string
    {
        return $this->bitacoraCampos[$campo] ?? ucfirst(str_replace('_', ' ', $campo));
    }

    private function textoValorBitacora(string $campo, $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (method_exists($this, 'valorBitacora') && ($texto = $this->valorBitacora($campo, $valor)) !== null) {
            return $texto;
        }

        if ($campo === 'estatus') {
            return (string) $valor === '1' ? 'Activo' : 'Inactivo';
        }

        return (string) $valor;
    }
}
