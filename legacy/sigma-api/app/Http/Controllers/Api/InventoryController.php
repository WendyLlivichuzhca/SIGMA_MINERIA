<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SparePart;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $query = SparePart::with(['stock', 'supplier']);

        if ($request->filled('is_critical'))  $query->where('is_critical', $request->boolean('is_critical'));
        if ($request->filled('category'))     $query->where('category', $request->category);
        if ($request->filled('low_stock'))    $query->whereColumn('stock_current', '<=', 'min_stock');
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) => $q->where('part_number', 'like', "%$s%")
                                      ->orWhere('name', 'like', "%$s%")
                                      ->orWhere('description', 'like', "%$s%"));
        }

        return response()->json($query->paginate(20));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'part_number'  => 'required|string|unique:spare_parts',
            'name'         => 'required|string|max:255',
            'description'  => 'nullable|string',
            'category'     => 'nullable|string',
            'brand'        => 'nullable|string',
            'unit_measure' => 'nullable|string',
            'min_stock'    => 'nullable|numeric',
            'max_stock'    => 'nullable|numeric',
            'is_critical'  => 'boolean',
            'unit_cost'    => 'nullable|numeric',
            'supplier_id'  => 'nullable|exists:suppliers,id',
        ]);

        $part = SparePart::create($data);

        // Crear stock inicial en bodega 1
        Stock::create(['spare_part_id' => $part->id, 'warehouse_id' => 1, 'quantity' => 0]);

        return response()->json($part->load(['stock', 'supplier']), 201);
    }

    public function show(SparePart $sparePart)
    {
        return response()->json($sparePart->load(['stock.warehouse', 'supplier', 'consumptions' => fn($q) => $q->orderByDesc('consumed_at')->limit(10)]));
    }

    public function update(Request $request, SparePart $sparePart)
    {
        $data = $request->validate([
            'name'        => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'category'    => 'nullable|string',
            'unit_cost'   => 'nullable|numeric',
            'min_stock'   => 'nullable|numeric',
            'max_stock'   => 'nullable|numeric',
            'is_critical' => 'boolean',
            'supplier_id' => 'nullable|exists:suppliers,id',
        ]);

        $sparePart->update($data);
        return response()->json($sparePart->fresh()->load(['stock', 'supplier']));
    }

    public function addStock(Request $request, SparePart $sparePart)
    {
        $data = $request->validate([
            'quantity'     => 'required|numeric|min:0.01',
            'unit_cost'    => 'nullable|numeric',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'notes'        => 'nullable|string',
        ]);

        $warehouseId = $data['warehouse_id'] ?? 1;
        $stock = Stock::firstOrCreate(
            ['spare_part_id' => $sparePart->id, 'warehouse_id' => $warehouseId],
            ['quantity' => 0]
        );

        $newQty = $stock->quantity + $data['quantity'];
        $stock->update(['quantity' => $newQty]);
        $sparePart->update(['stock_current' => $newQty]);

        StockMovement::create([
            'spare_part_id'  => $sparePart->id,
            'warehouse_id'   => $warehouseId,
            'type'           => 'INGRESO',
            'quantity'       => $data['quantity'],
            'unit_cost'      => $data['unit_cost'] ?? null,
            'total_cost'     => isset($data['unit_cost']) ? $data['quantity'] * $data['unit_cost'] : null,
            'balance'        => $newQty,
            'reference_type' => 'manual',
            'notes'          => $data['notes'] ?? null,
            'user_id'        => $request->user()->id,
        ]);

        return response()->json(['stock' => $stock->fresh(), 'part' => $sparePart->fresh()]);
    }

    public function movements(SparePart $sparePart)
    {
        $movements = StockMovement::where('spare_part_id', $sparePart->id)
                                  ->with(['warehouse', 'user'])
                                  ->orderByDesc('created_at')
                                  ->paginate(30);
        return response()->json($movements);
    }

    public function lowStockAlert()
    {
        $parts = SparePart::whereColumn('stock_current', '<=', 'min_stock')
                           ->with('supplier')
                           ->get();
        return response()->json($parts);
    }
}
