<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Panel de inicio (lo ven todos los roles).
 * - Tarjetas: números del periodo elegido (Hoy / 7 días / 30 días) y comparación con el periodo anterior.
 * - Gráficas por día: mínimo 7 días para que se vea la tendencia aunque el periodo sea "Hoy".
 * - Rentas: por FECHA DEL EVENTO (no por fecha de captura) y solo las activas.
 */
class HomeController extends Controller
{
    private const PERIODOS = ['hoy' => 1, '7' => 7, '30' => 30];
    private const DIAS_SEMANA = [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 7 => 'Dom'];

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $periodo = array_key_exists((string) $request->query('periodo'), self::PERIODOS) ? (string) $request->query('periodo') : '7';
        $dias = self::PERIODOS[$periodo];
        $diasGrafica = max($dias, 7);

        $hoy = Carbon::today();
        $inicio = $hoy->copy()->subDays($dias - 1);                 // Periodo actual: [inicio, hoy]
        $inicioPrevio = $inicio->copy()->subDays($dias);            // Periodo anterior del mismo tamaño
        $inicioGrafica = $hoy->copy()->subDays($diasGrafica - 1);

        // Alumnos
        $alumnosActivos = DB::table('alumnos')->where('estatus', 1)->count();
        $alumnosInactivos = DB::table('alumnos')->where('estatus', '!=', 1)->count();
        $alumnosNuevos = $this->contar('alumnos', 'created_at', $inicio, $hoy);
        $alumnosNuevosPrevio = $this->contar('alumnos', 'created_at', $inicioPrevio, $inicio->copy()->subDay());

        // Inscripciones (todas las que se hicieron en el periodo, aunque después se hayan dado de baja)
        $inscripciones = $this->contar('inscripciones', 'created_at', $inicio, $hoy);
        $inscripcionesPrevio = $this->contar('inscripciones', 'created_at', $inicioPrevio, $inicio->copy()->subDay());

        // Rentas activas por fecha del evento
        $rentas = $this->contar('rentas', 'fechaevento', $inicio, $hoy, true);
        $rentasPrevio = $this->contar('rentas', 'fechaevento', $inicioPrevio, $inicio->copy()->subDay(), true);
        $rentasProximas = $this->contar('rentas', 'fechaevento', $hoy->copy()->addDay(), $hoy->copy()->addDays(7), true);

        // Alumnos inscritos (inscripción activa) por taller activo: los 4 con más y el resto en "Otros"
        $porTaller = DB::table('inscripciones as i')
            ->join('talleres as t', 't.idtaller', '=', 'i.idtaller')
            ->where('i.estatus', 1)
            ->where('t.estatus', 1)
            ->groupBy('t.idtaller', 't.nametaller')
            ->orderByDesc('total')
            ->orderBy('t.nametaller')
            ->selectRaw('t.nametaller AS taller, COUNT(*) AS total')
            ->get();
        $talleres = $porTaller->take(4)->map(fn ($t) => ['taller' => $t->taller, 'total' => (int) $t->total])->values();
        if ($porTaller->count() > 4) {
            $talleres->push(['taller' => 'Otros (' . ($porTaller->count() - 4) . ' talleres)', 'total' => (int) $porTaller->skip(4)->sum('total')]);
        }

        // Espacios más rentados en la ventana de las gráficas
        $espacios = DB::table('rentas as r')
            ->join('espacios as e', 'e.idespacio', '=', 'r.idespacio')
            ->where('r.estatus', 1)
            ->whereBetween('r.fechaevento', [$inicioGrafica->toDateString(), $hoy->toDateString()])
            ->groupBy('e.idespacio', 'e.nameroom')
            ->orderByDesc('total')
            ->orderBy('e.nameroom')
            ->selectRaw('e.nameroom AS espacio, COUNT(*) AS total')
            ->limit(5)
            ->get();

        return view('home', [
            'periodo' => $periodo,
            'dias' => $dias,
            'diasGrafica' => $diasGrafica,
            'actualizado' => now()->format('d/m/Y H:i'),
            'tarjetas' => [
                'alumnos' => [
                    'activos' => $alumnosActivos,
                    'inactivos' => $alumnosInactivos,
                    'nuevos' => $alumnosNuevos,
                    'cambio' => $this->cambio($alumnosNuevos, $alumnosNuevosPrevio),
                ],
                'inscripciones' => [
                    'total' => $inscripciones,
                    'promedio' => round($inscripciones / $dias, 1),
                    'cambio' => $this->cambio($inscripciones, $inscripcionesPrevio),
                ],
                'rentas' => [
                    'total' => $rentas,
                    'proximas' => $rentasProximas,
                    'cambio' => $this->cambio($rentas, $rentasPrevio),
                ],
            ],
            'graficas' => [
                'etiquetas' => $this->etiquetasDias($inicioGrafica, $diasGrafica),
                'alumnos' => $this->porDia('alumnos', 'created_at', $inicioGrafica, $diasGrafica),
                'inscripciones' => $this->porDia('inscripciones', 'created_at', $inicioGrafica, $diasGrafica),
                'rentas' => $this->porDia('rentas', 'fechaevento', $inicioGrafica, $diasGrafica, true),
                'talleres' => $talleres,
                'totalInscritos' => (int) $porTaller->sum('total'),
                'espacios' => $espacios,
                'totalRentasGrafica' => $this->contar('rentas', 'fechaevento', $inicioGrafica, $hoy, true),
            ],
        ]);
    }

    private function contar(string $tabla, string $columna, Carbon $desde, Carbon $hasta, bool $soloActivos = false): int
    {
        return DB::table($tabla)
            ->when($soloActivos, fn ($q) => $q->where('estatus', 1))
            ->whereDate($columna, '>=', $desde->toDateString())
            ->whereDate($columna, '<=', $hasta->toDateString())
            ->count();
    }

    // Conteo por día, con 0 en los días sin registros
    private function porDia(string $tabla, string $columna, Carbon $desde, int $dias, bool $soloActivos = false): array
    {
        $conteos = DB::table($tabla)
            ->when($soloActivos, fn ($q) => $q->where('estatus', 1))
            ->whereDate($columna, '>=', $desde->toDateString())
            ->whereDate($columna, '<=', $desde->copy()->addDays($dias - 1)->toDateString())
            ->groupByRaw("DATE($columna)")
            ->selectRaw("DATE($columna) AS dia, COUNT(*) AS total")
            ->pluck('total', 'dia');

        return collect(range(0, $dias - 1))
            ->map(fn ($i) => (int) ($conteos[$desde->copy()->addDays($i)->toDateString()] ?? 0))
            ->all();
    }

    // 7 días: "Lun, Mar... Hoy"; 30 días: "dd/mm"
    private function etiquetasDias(Carbon $desde, int $dias): array
    {
        return collect(range(0, $dias - 1))->map(function ($i) use ($desde, $dias) {
            $dia = $desde->copy()->addDays($i);
            if ($dia->isToday()) {
                return 'Hoy';
            }

            return $dias > 7 ? $dia->format('d/m') : self::DIAS_SEMANA[$dia->dayOfWeekIso];
        })->all();
    }

    // % contra el periodo anterior (null si antes no hubo nada: no se puede comparar)
    private function cambio(int $actual, int $previo): ?int
    {
        return $previo > 0 ? (int) round(($actual - $previo) / $previo * 100) : null;
    }
}
