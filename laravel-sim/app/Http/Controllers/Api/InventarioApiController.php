<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Repuesto;
use App\Models\MovimientoInventario;
use App\Models\Bodega;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * API para Flutter: Gestión de Inventario / Repuestos
 * Base URL: /api/inventario
 */
class InventarioApiController extends Controller
{
    // GET /api/inventario/repuestos
    public function repuestos(Request $request): JsonResponse
    {
        $query = Repuesto::with(['categoria', 'bodega'])
            ->when($request->buscar, fn($q) => $q->where(function ($q2) use ($request) {
                $q2->where('nombre', 'like', "%{$request->buscar}%")
                   ->orWhere('numero_parte', 'like', "%{$request->buscar}%")
                   ->orWhere('codigo_interno', 'like', "%{$request->buscar}%");
            }))
            ->when($request->categoria_id, fn($q) => $q->where('categoria_id', $request->categoria_id))
            ->when($request->bodega_id,    fn($q) => $q->where('bodega_id', $request->bodega_id))
            ->when($request->solo_criticos, fn($q) => $q->whereRaw('stock_actual <= stock_minimo'));

        $repuestos = $query->orderBy('nombre')->paginate(30);

        $items = collect($repuestos->items())->map(fn($r) => [
            'id'              => $r->id,
            'codigo_interno'  => $r->codigo_interno,
            'numero_parte'    => $r->numero_parte,
            'nombre'          => $r->nombre,
            'descripcion'     => $r->descripcion,
            'marca'           => $r->marca,
            'unidad_medida'   => $r->unidad_medida,
            'stock_actual'    => $r->stock_actual,
            'stock_minimo'    => $r->stock_minimo,
            'stock_maximo'    => $r->stock_maximo,
            'precio_unitario' => $r->precio_unitario,
            'estado_stock'    => $r->estadoStock(),       // AGOTADO/CRITICO/BAJO/NORMAL
            'color_stock'     => $r->colorStock(),
            'bodega'          => $r->bodega?->nombre,
            'categoria'       => $r->categoria?->nombre,
            'ubicacion_bodega'=> $r->ubicacion_bodega,
        ]);

        return response()->json([
            'success' => true,
            'data'    => $items,
            'total'   => $repuestos->total(),
            'pagina'  => $repuestos->currentPage(),
        ]);
    }

    // GET /api/inventario/repuestos/{id}
    public function showRepuesto(int $id): JsonResponse
    {
        $repuesto = Repuesto::with(['categoria', 'bodega'])->findOrFail($id);

        // Últimos 10 movimientos
        $movimientos = MovimientoInventario::where('repuesto_id', $id)
            ->with('realizadoPor:id,nombre')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(fn($m) => [
                'id'           => $m->id,
                'tipo'         => $m->tipo,
                'cantidad'     => $m->cantidad,
                'stock_antes'  => $m->stock_antes,
                'stock_despues'=> $m->stock_despues,
                'referencia'   => $m->referencia,
                'realizado_por'=> $m->realizadoPor?->nombre,
                'fecha'        => $m->created_at->toDateTimeString(),
            ]);

        return response()->json([
            'success'    => true,
            'data'       => array_merge($repuesto->toArray(), [
                'estado_stock'  => $repuesto->estadoStock(),
                'color_stock'   => $repuesto->colorStock(),
                'movimientos'   => $movimientos,
            ]),
        ]);
    }

    // POST /api/inventario/repuestos/{id}/egreso  → Descontar del stock
    public function registrarEgreso(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'cantidad'         => 'required|numeric|min:0.01',
            'referencia'       => 'nullable|string|max:100',
            'tipo_referencia'  => 'nullable|string|max:50',
            'referencia_id'    => 'nullable|integer',
            'notas'            => 'nullable|string',
        ]);

        $repuesto = Repuesto::findOrFail($id);

        if ($repuesto->stock_actual < $request->cantidad) {
            return response()->json([
                'success' => false,
                'message' => "Stock insuficiente. Disponible: {$repuesto->stock_actual} {$repuesto->unidad_medida}",
            ], 422);
        }

        $repuesto->registrarEgreso(
            $request->cantidad,
            $request->user()->id,
            $request->tipo_referencia ?? 'manual',
            $request->referencia_id
        );

        return response()->json([
            'success'      => true,
            'message'      => 'Egreso registrado.',
            'stock_actual' => $repuesto->fresh()->stock_actual,
        ]);
    }

    // POST /api/inventario/repuestos/{id}/ingreso  → Ingreso de stock
    public function registrarIngreso(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'cantidad'      => 'required|numeric|min:0.01',
            'costo_unitario'=> 'nullable|numeric|min:0',
            'referencia'    => 'nullable|string|max:100',
            'notas'         => 'nullable|string',
        ]);

        $repuesto = Repuesto::findOrFail($id);
        $stockAntes = $repuesto->stock_actual;

        // El trigger de MariaDB actualizará el stock_actual automáticamente
        MovimientoInventario::create([
            'repuesto_id'    => $repuesto->id,
            'bodega_id'      => $repuesto->bodega_id,
            'tipo'           => 'INGRESO',
            'cantidad'       => $request->cantidad,
            'stock_antes'    => $stockAntes,
            'stock_despues'  => $stockAntes + $request->cantidad,
            'costo_unitario' => $request->costo_unitario ?? $repuesto->precio_unitario,
            'referencia'     => $request->referencia ?? 'Ingreso manual',
            'realizado_por_id' => $request->user()->id,
            'notas'          => $request->notas,
        ]);

        return response()->json([
            'success'      => true,
            'message'      => 'Ingreso registrado.',
            'stock_actual' => $repuesto->fresh()->stock_actual,
        ]);
    }

    // GET /api/inventario/alertas  → Repuestos bajo stock mínimo
    public function alertasStock(): JsonResponse
    {
        $criticos = Repuesto::whereRaw('stock_actual <= stock_minimo')
            ->where('activo', true)
            ->with('categoria')
            ->orderByRaw('stock_actual / NULLIF(stock_minimo, 1) ASC')
            ->get()
            ->map(fn($r) => [
                'id'             => $r->id,
                'nombre'         => $r->nombre,
                'numero_parte'   => $r->numero_parte,
                'stock_actual'   => $r->stock_actual,
                'stock_minimo'   => $r->stock_minimo,
                'unidad_medida'  => $r->unidad_medida,
                'estado_stock'   => $r->estadoStock(),
                'color_stock'    => $r->colorStock(),
            ]);

        return response()->json([
            'success' => true,
            'data'    => $criticos,
            'total'   => $criticos->count(),
        ]);
    }

    // GET /api/inventario/bodegas
    public function bodegas(): JsonResponse
    {
        $bodegas = Bodega::where('activo', true)
            ->withCount('repuestos')
            ->get(['id', 'nombre', 'ubicacion', 'responsable']);

        return response()->json(['success' => true, 'data' => $bodegas]);
    }
}
