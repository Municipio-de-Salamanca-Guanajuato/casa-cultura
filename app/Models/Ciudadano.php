<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;

class Ciudadano extends Model
{
    use RegistraBitacora;

    protected string $bitacoraModulo = 'Ciudadanos';
    protected array $bitacoraCampos = ['name' => 'Nombre', 'telefono' => 'Teléfono', 'estatus' => 'Estatus'];

    public function descripcionBitacora(): string
    {
        return (string) $this->name;
    }
    protected $table = 'ciudadanos';
    protected $primaryKey = 'idciudadano';

    protected $fillable = [
        'name',
        'telefono',
        'estatus'
    ];

    // Definir valores por defecto para los atributos
    protected $attributes = [
        'estatus' => 1,
    ];
}
