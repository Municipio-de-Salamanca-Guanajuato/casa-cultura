<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;

class General extends Model
{
    use RegistraBitacora;

    protected string $bitacoraModulo = 'Fundamento legal';
    protected array $bitacoraCampos = ['namearea' => 'Área', 'fundamentolegal' => 'Fundamento legal'];

    public function descripcionBitacora(): string
    {
        return \Illuminate\Support\Str::limit((string) $this->fundamentolegal, 120);
    }
    protected $table = 'generales';

    protected $primaryKey = 'idgeneral';

    protected $fillable = [
        'namearea', 
        'fundamentolegal', 
    ];
}
