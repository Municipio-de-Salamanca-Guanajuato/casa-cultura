<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;

class ConceptoXRenta extends Model
{
    use RegistraBitacora;

    protected string $bitacoraModulo = 'Conceptos por renta';
    protected array $bitacoraCampos = ['namecxrenta' => 'Concepto', 'costo' => 'Costo', 'estatus' => 'Estatus'];

    public function descripcionBitacora(): string
    {
        return (string) $this->namecxrenta;
    }
    protected $table = 'conceptosxrenta';
    protected $primaryKey = 'idcxrenta';

    protected $fillable = [
        'namecxrenta',
        'costo',
        'estatus'
    ];

    // Definir valores por defecto para los atributos
    protected $attributes = [
        'estatus' => 1,
    ];
}
