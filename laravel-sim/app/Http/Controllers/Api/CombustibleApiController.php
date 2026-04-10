<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RegistroCombustible;
use App\Models\Equipo;
use App\Models\Notificacion;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * API para Flutter: Registros de Combustible
 * Base URL: /api/combustible
 */
class CombustibleApiController extends Controller
{
    // GET /api/combustible
    public function index(Request $request): JsonResponse
    {
        $query = RegistroCombustible::with(['equipo:id,nombre,codigo_interno', 'operador:id,nombre'])
            ->when($request->equipo_id,   fn($q) => $q->where('equipo_id', $request->equipo_id))
            ->when($request->desde,       fn($q) => $q->whereDate('fecha_registro', '>=', $request->desde))
            ->when($request->hasta,       fn($q) => $q->whereDate('fecha_registro', '<=', $request->hasta))
            ->when($request->sobreconsumo, fn($q) => $q->where('variacion', '<', -10)); // 10% sobre lo esperado

        // Operador solo ve sus registros
        if ($request->user()->esOperador() && !$request->user()->esSupervisor()) {
            $query->where('operador_id', $request->user()->id);
        }

        $registros = $query->orderBy('fecha_registro', 'desc')->paginate(25);

        return response()->json([
            'success' => true,
            'data'    => $registros->items(),
            'total'   => $registros->total(),
        ]);
    }

    // POST /api/combustible  → Registrar abastecimiento desde campo
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'equipo_id'        => 'required|exists:equipos,id',
            'tipo_combustible'  => 'required|in:DIESEL,GASOLINA,GAS_NATURAL,OTRO',
            'galones'          => 'required|numeric|min:0.1',
            'precio_galon'     => 'required|numeric|min:0',
            'horometro'        => 'nullable|numeric|min:0',
            'odometro'         => 'nullable|numeric|min:0',
            'proveedor'        => 'nullable|string|max:150',
            'numero_factura'   => 'nullable|string|max:100',
            'turno'            => 'nullable|in:MAÑANA,TARDE,NOCHE',
            'notas'            => 'nullable|string',
            'fecha_registro'   => 'nullable|date',
            'sincronizado'     => 'boolean',
        ]);

        $registro = RegistroCombustible::create([
            'equipo_id'       => $request->equipo_id,
            'operador_id'     => $request->user()->id,
            'tipo_combustible' => $request->tipo_combustible,
            'galones'         => $request->galones,
            'precio_galon'    => $request->precio_galon,
            // costo_total y variacion se calculan en el boot() del modelo
            'horometro'       => $request->horometro,
            'odometro'        => $request->odometro,
            'proveedor'       => $request->proveedor,
            'numero_factura'  => $request->numero_factura,
            'turno'           => $request->turno ?? 'MAÑANA',
            'notas'           => $request->notas,
            'fecha_registro'  => $request->fecha_registro ?? now(),
            'sincronizado'    => $request->boolean('sincronizado', true),
        ]);

        // Alerta de sobreconsumo (variación < -15%)
        if ($registro->variacion !== null && $registro->variacion < -15) {
            $this->alertarSobreconsumo($registro);
        }

        return response()->json([
            'success' => true,
            'message' => 'Registro de combustible guardado.',
            'data'    => [
                'id'          => $registro->id,
                'costo_total' => $registro->costo_total,
                'variacion'   => $registro->variacion,
            ],
        ], 201);
    }

    // GET /api/combustible/resumen  → KPIs de consumo por equipo
    public function resumen(Request $request): JsonResponse
    {
        $request->validate([
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date',
        ]);

        $desde = $request->desde ?? now()->startOfMonth()->toDateString();
        $hasta = $request->hasta ?? now()->toDateString();

        $resumen = RegistroCombustible::selectRaw('
                equipo_id,
                SUM(galones) as total_galones,
                SUM(costo_total) as total_costo,
                AVG(variacion) as variacion_promedio,
                COUNT(*) as total_registros,
                COUNT(CASE WHEN variacion < -10 THEN 1 END) as alertas_sobreconsumo
            ')
            ->whereBetween('fecha_registro', [$desde, $hasta])
            ->groupBy('equipo_id')
            ->with('equipo:id,nombre,codigo_interno')
            ->get()
            ->map(fn($r) => [
                'equipo_id'           => $r->equipo_id,
                'equipo'              => $r->equipo?->nombre,
                'codigo_equipo'       => $r->equipo?->codigo_interno,
                'total_galones'       => round($r->total_galones, 2),
                'total_costo'         => round($r->total_costo, 2),
                'variacion_promedio'  => round($r->variacion_promedio, 1),
                'total_registros'     => $r->total_registros,
                'alertas_sobreconsumo'=> $r->alertas_sobreconsumo,
            ]);

        return response()->json([
            'success' => true,
            'desde'   => $desde,
            'hasta'   => $hasta,
            'data'    => $resumen,
        ]);
    }

    // GET /api/combustible/equipo/{id}  → Historial por equipo
    public function porEquipo(Request $request, int $equipoId): JsonResponse
    {
        $equipo = Equipo::findOrFail($equipoId);

        $registros = RegistroCombustible::where('equipo_id', $equipoId)
            ->with('operador:id,nombre')
            ->orderBy('fecha_registro', 'desc')
            ->limit(30)
            ->get();

        $stats = [
            'promedio_galones_dia' => round($registros->avg('galones'), 2),
            'total_galones_mes'    => round(
                RegistroCombustible::where('equipo_id', $equipoId)
                    ->whereMonth('fecha_registro', now()->month)
                    ->sum('galones'), 2
            ),
            'alertas_mes'          => RegistroCombustible::where('equipo_id', $equipoId)
                ->whereMonth('fecha_registro', now()->month)
                ->where('variacion', '<', -10)
                ->count(),
        ];

        return response()->json([
            'success'  => true,
            'equipo'   => ['id' => $equipo->id, 'nombre' => $equipo->nombre],
            'stats'    => $stats,
            'data'     => $registros,
        ]);
    }

    // ─── Alerta interna de sobreconsumo ──────────────────────────
    private function alertarSobreconsumo(RegistroCombustible $registro): void
    {
        $supervisores = Usuario::whereHas('rol', fn($q) => $q->whereIn('nombre', ['Admin', 'Supervisor']))
            ->where('activo', true)
            ->pluck('id');

        foreach ($supervisores as $supId) {
            Notificacion::create([
                'usuario_id'      => $supId,
                'tipo'            => 'SOBRECONSUMO_COMBUSTIBLE',
                'titulo'          => "Sobreconsumo: {$registro->equipo?->nombre}",
                'mensaje'         => "Variación: {$registro->variacion}% · {$registro->galones} gal · " . $registro->fecha_registro->toDateString(),
                'tipo_referencia' => 'registros_combustible',
                'referencia_id'   => $registro->id,
            ]);
        }
    }
}
