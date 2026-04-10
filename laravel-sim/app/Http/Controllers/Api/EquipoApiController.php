<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipo;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * API para Flutter: Gestión de Equipos
 * Base URL: /api/equipos
 */
class EquipoApiController extends Controller
{
    // GET /api/equipos
    public function index(Request $request): JsonResponse
    {
        $query = Equipo::with(['categoria', 'ubicacion'])
            ->when($request->categoria_id, fn($q) => $q->where('categoria_id', $request->categoria_id))
            ->when($request->estado,       fn($q) => $q->where('estado', $request->estado))
            ->when($request->buscar,       fn($q) => $q->where(function ($q2) use ($request) {
                $q2->where('nombre', 'like', "%{$request->buscar}%")
                   ->orWhere('codigo_interno', 'like', "%{$request->buscar}%");
            }));

        $equipos = $query->orderBy('criticidad')->get()->map(function ($e) {
            return [
                'id'                 => $e->id,
                'codigo_interno'     => $e->codigo_interno,
                'nombre'             => $e->nombre,
                'marca'              => $e->marca,
                'modelo'             => $e->modelo,
                'estado'             => $e->estado,
                'criticidad'         => $e->criticidad,
                'horometro_actual'   => $e->horometro_actual,
                'odometro_actual'    => $e->odometro_actual,
                'categoria'          => $e->categoria?->nombre,
                'ubicacion'          => $e->ubicacion?->nombre,
                'foto_url'           => $e->foto_url,
                'estado_mantenimiento' => $e->estadoMantenimiento(),
                'horas_hasta_mant'   => $e->horasHastaMantenimiento(),
                'color_estado'       => $e->colorEstado(),
                'color_criticidad'   => $e->colorCriticidad(),
                'falla_activa'       => $e->fallaActiva()?->only(['id', 'codigo', 'titulo', 'prioridad']),
            ];
        });

        return response()->json(['success' => true, 'data' => $equipos, 'total' => $equipos->count()]);
    }

    // GET /api/equipos/{id}
    public function show(int $id): JsonResponse
    {
        $equipo = Equipo::with(['categoria', 'ubicacion', 'planesMantenimiento' => fn($q) => $q->where('activo', true)])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id'                           => $equipo->id,
                'codigo_interno'               => $equipo->codigo_interno,
                'nombre'                       => $equipo->nombre,
                'marca'                        => $equipo->marca,
                'modelo'                       => $equipo->modelo,
                'anio'                         => $equipo->anio,
                'numero_serie'                 => $equipo->numero_serie,
                'serie_motor'                  => $equipo->serie_motor,
                'estado'                       => $equipo->estado,
                'criticidad'                   => $equipo->criticidad,
                'horometro_actual'             => $equipo->horometro_actual,
                'odometro_actual'              => $equipo->odometro_actual,
                'horometro_ultimo_servicio'    => $equipo->horometro_ultimo_servicio,
                'intervalo_mantenimiento_horas'=> $equipo->intervalo_mantenimiento_horas,
                'intervalo_mantenimiento_km'   => $equipo->intervalo_mantenimiento_km,
                'categoria'                    => $equipo->categoria?->nombre,
                'ubicacion'                    => $equipo->ubicacion?->nombre,
                'foto_url'                     => $equipo->foto_url,
                'observaciones'                => $equipo->observaciones,
                'horas_hasta_mantenimiento'    => $equipo->horasHastaMantenimiento(),
                'estado_mantenimiento'         => $equipo->estadoMantenimiento(),
                'disponibilidad_mes'           => $equipo->disponibilidadMes(),
                'planes_activos'               => $equipo->planesMantenimiento->count(),
            ],
        ]);
    }

    // PUT /api/equipos/{id}/horometro  → Actualizar horómetro desde campo
    public function actualizarHorometro(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'horometro' => 'required|numeric|min:0',
            'odometro'  => 'nullable|numeric|min:0',
        ]);

        $equipo = Equipo::findOrFail($id);

        if ($request->horometro < $equipo->horometro_actual) {
            return response()->json([
                'success' => false,
                'message' => 'El horómetro no puede ser menor al valor actual (' . $equipo->horometro_actual . 'h)',
            ], 422);
        }

        $equipo->update([
            'horometro_actual' => $request->horometro,
            'odometro_actual'  => $request->odometro ?? $equipo->odometro_actual,
        ]);

        return response()->json([
            'success'  => true,
            'message'  => 'Horómetro actualizado.',
            'horometro_actual' => $equipo->horometro_actual,
            'estado_mantenimiento' => $equipo->estadoMantenimiento(),
        ]);
    }
}
