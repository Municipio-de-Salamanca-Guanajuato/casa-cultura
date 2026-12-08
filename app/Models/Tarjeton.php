<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;

class Tarjeton extends Model
{
    use RegistraBitacora;

    protected string $bitacoraModulo = 'Reposición de tarjetón';
    protected array $bitacoraIgnorar = ['idopago'];
    protected array $bitacoraCampos = ['idinscripcion' => 'Inscripción', 'estatus' => 'Estatus'];
    protected array $bitacoraAcciones = ['created' => 'Solicitó reposición'];

    public function descripcionBitacora(): string
    {
        return Inscripcion::find($this->idinscripcion)?->descripcionBitacora() ?? 'Inscripción #' . $this->idinscripcion;
    }

    protected function valorBitacora(string $campo, $valor): ?string
    {
        return $campo === 'idinscripcion' ? Inscripcion::find($valor)?->descripcionBitacora() : null;
    }
    protected $table = 'tarjetones';

    protected $primaryKey = 'idtarjeton';

    protected $fillable = [
        'idinscripcion', 
        'idopago', 
        'estatus'
    ];

    // Definir valores por defecto para los atributos 
    protected $attributes = [ 
        'estatus' => 1, 
    ];

    // Relación inversa: Un tarjeton pertenece a una inscripcion
    public function inscripcion()
    {
        return $this->belongsTo(Inscripcion::class, 'idinscripcion', 'idinscripcion');
    }

    // Relación inversa: Un tarjeton pertenece a un opago
    public function opago()
    {
        return $this->belongsTo(Opago::class, 'idopago', 'idopago');
    }
}
