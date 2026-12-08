<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;

class Concepto extends Model
{
    use RegistraBitacora;

    protected string $bitacoraModulo = 'Conceptos';
    protected array $bitacoraCampos = ['concepto' => 'Concepto', 'costo' => 'Costo', 'estatus' => 'Estatus'];

    public function descripcionBitacora(): string
    {
        return (string) $this->concepto;
    }
    protected $table = 'conceptos';
    protected $primaryKey = 'idconcepto';

    protected $fillable = [
        'concepto', 
        'costo',
        'estatus',
    ];

    // Definir valores por defecto para los atributos 
    protected $attributes = [ 
        'estatus' => 1, 
        'costo' => 0
    ];
}
