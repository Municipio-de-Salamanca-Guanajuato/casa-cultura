<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;

class Opago extends Model
{
    use RegistraBitacora;

    // Las órdenes se generan solas al inscribir, rentar o pedir reposición (eso ya queda en la bitácora);
    // aquí solo se registran los cambios, como el pago que manda Cajas/SUGA
    protected string $bitacoraModulo = 'Órdenes de pago';
    protected array $bitacoraEventos = ['updated'];
    protected array $bitacoraCampos = [
        'mespago' => 'Mes',
        'estatuspago' => 'Estatus de pago',
        'fechalimite' => 'Fecha límite',
        'montototal' => 'Monto',
        'foliocc' => 'Folio',
        'foliocajas' => 'Folio de Cajas',
        'fechapago' => 'Fecha de pago',
        'rfc' => 'RFC',
        'idconcepto' => 'Concepto',
    ];

    public function descripcionBitacora(): string
    {
        $concepto = Concepto::find($this->idconcepto)?->concepto ?? 'Concepto #' . $this->idconcepto;

        if ($this->idinscripcion && ($ins = Inscripcion::find($this->idinscripcion))) {
            $quien = $ins->descripcionBitacora();
        } elseif ($this->idrenta && ($renta = Renta::find($this->idrenta))) {
            $quien = $renta->descripcionBitacora();
        } else {
            $quien = 'sin referencia';
        }

        return "Folio {$this->foliocc} ({$concepto}) de {$quien}";
    }

    protected function accionBitacora(string $evento, array $campos): string
    {
        if (in_array('estatuspago', $campos, true)) {
            return (string) $this->estatuspago === '1' ? 'Registró pago' : 'Quitó pago';
        }

        return 'Editó';
    }

    protected function valorBitacora(string $campo, $valor): ?string
    {
        return match ($campo) {
            'estatuspago' => (string) $valor === '1' ? 'Pagado' : 'Pendiente',
            'idconcepto' => Concepto::find($valor)?->concepto,
            default => null,
        };
    }
    protected $table = 'opagos';
    protected $primaryKey = 'idopago';

    protected $fillable = [
        'mespago',
        'estatuspago',
        'fechalimite',
        'montototal',
        'foliocc',
        'foliocajas',
        'fechapago',
        'rfc',
        'idinscripcion',
        'idrenta',
        'idconcepto',
        'idgeneral'
    ];

    // Definir valores por defecto para los atributos
    protected $attributes = [
        'estatuspago' => 0,
    ];
}
