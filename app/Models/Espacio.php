<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;

class Espacio extends Model
{
    use RegistraBitacora;

    protected string $bitacoraModulo = 'Espacios';
    protected array $bitacoraCampos = ['nameroom' => 'Nombre', 'cupo' => 'Cupo', 'costo' => 'Costo', 'estatus' => 'Estatus'];

    public function descripcionBitacora(): string
    {
        return (string) $this->nameroom;
    }
    protected $table = 'espacios';
    protected $primaryKey = 'idespacio';

    protected $fillable = [
        'nameroom',
        'cupo',
        'costo',
        'estatus'
    ];

    // Definir valores por defecto para los atributos 
    protected $attributes = [
        'estatus' => 1,
    ];
}
