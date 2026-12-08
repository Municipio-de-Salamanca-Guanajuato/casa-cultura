<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Bitácora de movimientos (solo SuperAdmin, ver rutas).
 * La tabla crece para siempre, por eso DataTables pide los datos por página (server-side).
 */
class BitacoraController extends Controller
{
    public function index()
    {
        return view('bitacora', [
            'usuarios' => Bitacora::select('usuario')->distinct()->orderBy('usuario')->pluck('usuario'),
            'modulos' => Bitacora::select('modulo')->distinct()->orderBy('modulo')->pluck('modulo'),
            'acciones' => Bitacora::select('accion')->distinct()->orderBy('accion')->pluck('accion'),
        ]);
    }

    // GET /bitacora/datos: formato de DataTables (draw, recordsTotal, recordsFiltered, data)
    public function datos(Request $request)
    {
        $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
        ]);

        $total = Bitacora::count();

        $consulta = Bitacora::query()
            ->when($request->filled('usuario'), fn ($q) => $q->where('usuario', $request->usuario))
            ->when($request->filled('modulo'), fn ($q) => $q->where('modulo', $request->modulo))
            ->when($request->filled('accion'), fn ($q) => $q->where('accion', $request->accion))
            ->when($request->filled('desde'), fn ($q) => $q->where('created_at', '>=', Carbon::parse($request->desde)->startOfDay()))
            ->when($request->filled('hasta'), fn ($q) => $q->where('created_at', '<=', Carbon::parse($request->hasta)->endOfDay()));

        // Buscador de DataTables: en descripción, usuario y en los cambios (ej. un teléfono o una CURP)
        $buscar = trim((string) $request->input('search.value'));
        if ($buscar !== '') {
            $consulta->where(function ($q) use ($buscar) {
                $q->where('descripcion', 'like', "%{$buscar}%")
                    ->orWhere('usuario', 'like', "%{$buscar}%")
                    ->orWhere('cambios', 'like', "%{$buscar}%");
            });
        }

        $filtrados = (clone $consulta)->count();

        // Orden: solo por fecha (columna 0); por defecto lo más reciente primero
        $direccion = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        $largo = min(max((int) $request->input('length', 25), 1), 100);

        $filas = $consulta->orderBy('idbitacora', $direccion)
            ->skip(max((int) $request->input('start', 0), 0))
            ->take($largo)
            ->get()
            ->map(fn (Bitacora $b) => [
                'fecha' => $b->created_at?->format('d/m/Y H:i:s'),
                'usuario' => $b->usuario,
                'modulo' => $b->modulo,
                'accion' => $b->accion,
                'descripcion' => $b->descripcion,
                'cambios' => $b->cambios ?? [],
                'ip' => $b->ip,
            ]);

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $total,
            'recordsFiltered' => $filtrados,
            'data' => $filas,
        ]);
    }
}
