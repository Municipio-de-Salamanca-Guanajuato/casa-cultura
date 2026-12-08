<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;

class inscripcion extends Model
{
    use RegistraBitacora;

    protected string $bitacoraModulo = 'Inscripciones';
    protected array $bitacoraCampos = ['idalumno' => 'Alumno', 'idtaller' => 'Taller', 'fechainscripcion' => 'Fecha de inscripción', 'estatus' => 'Estatus'];
    protected array $bitacoraAcciones = ['created' => 'Inscribió'];

    public function descripcionBitacora(): string
    {
        return ($this->valorBitacora('idalumno', $this->idalumno) ?? 'Alumno #' . $this->idalumno)
            . ' en ' . ($this->valorBitacora('idtaller', $this->idtaller) ?? 'taller #' . $this->idtaller);
    }

    protected function valorBitacora(string $campo, $valor): ?string
    {
        if ($campo === 'idalumno' && ($a = Alumno::find($valor))) {
            return trim("{$a->name} {$a->apellidop} {$a->apellidom}");
        }

        return $campo === 'idtaller' ? Taller::find($valor)?->nametaller : null;
    }
    protected $table = 'inscripciones';

    protected $primaryKey = 'idinscripcion';

    protected $fillable = [
        'fechainscripcion', 
        'estatus', 
        'idalumno', 
        'idtaller', 
    ];

    // Definir valores por defecto para los atributos 
    protected $attributes = [ 
        'estatus' => 1, 
    ];

    // Relación con la tabla Alumnos
    public function alumno()
    {
        return $this->belongsTo(Alumno::class, 'idalumno', 'idalumno');
    }

    // Relación con la tabla Talleres
    public function taller()
    {
        return $this->belongsTo(Taller::class, 'idtaller', 'idtaller');
    }
}
