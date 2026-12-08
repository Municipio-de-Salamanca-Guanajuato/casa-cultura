<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;

class Renta extends Model
{
    use RegistraBitacora;

    protected string $bitacoraModulo = 'Rentas';
    protected array $bitacoraCampos = [
        'fechaevento' => 'Fecha del evento',
        'horainicio' => 'Hora inicio',
        'horafin' => 'Hora fin',
        'cantidadxrenta' => 'Cantidades',
        'conceptosxrenta' => 'Conceptos',
        'estatus' => 'Estatus',
        'idciudadano' => 'Ciudadano',
        'idespacio' => 'Espacio',
    ];

    public function descripcionBitacora(): string
    {
        $espacio = Espacio::find($this->idespacio)?->nameroom ?? 'Espacio #' . $this->idespacio;
        $ciudadano = Ciudadano::find($this->idciudadano)?->name ?? 'Ciudadano #' . $this->idciudadano;

        return "{$espacio} para {$ciudadano}, evento del " . \Carbon\Carbon::parse($this->fechaevento)->format('d/m/Y');
    }

    protected function valorBitacora(string $campo, $valor): ?string
    {
        return match ($campo) {
            'idespacio' => Espacio::find($valor)?->nameroom,
            'idciudadano' => Ciudadano::find($valor)?->name,
            'conceptosxrenta' => ConceptoXRenta::whereIn('idcxrenta', explode(',', (string) $valor))->pluck('namecxrenta')->implode(', ') ?: null,
            default => null,
        };
    }
    protected $table = 'rentas';
    protected $primaryKey = 'idrenta';

    protected $fillable = [
        'fechaevento',
        'horainicio',
        'horafin',
        'cantidadxrenta',
        'conceptosxrenta',
        'estatus',
        'idciudadano',
        'idespacio'
    ];

    // Definir valores por defecto para los atributos
    protected $attributes = [
        'estatus' => 1,
    ];

    // Relación con la tabla Ciudadanos
    public function ciudadano()
    {
        return $this->belongsTo(Ciudadano::class, 'idciudadano', 'idciudadano');
    }

    // Relación con la tabla Espacios
    public function espacio()
    {
        return $this->belongsTo(Espacio::class, 'idespacio', 'idespacio');
    }
}
