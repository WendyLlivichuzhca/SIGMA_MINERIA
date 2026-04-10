<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PurchaseRequest;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    // ── Solicitudes de compra ──────────────────────────────
    public function requests(Request $request)
    {
        $query = PurchaseRequest::with(['requester', 'items.sparePart']);
        if ($request->filled('status')) $query->where('status', $request->status);
        return response()->json($query->orderByDesc('created_at')->paginate(20));
    }

    public function createRequest(Request $request)
    {
        $data = $request->validate([
            'priority'      => 'nullable|in:BAJA,MEDIA,ALTA,URGENTE',
            'notes'         => 'nullable|string',
            'needed_by'     => 'nullable|date',
            'work_order_id' => 'nullable|exists:work_orders,id',
            'items'         => 'required|array|min:1',
            'items.*.spare_part_id'  => 'nullable|exists:spare_parts,id',
            'items.*.description'    => 'required|string',
            'items.*.quantity'       => 'required|numeric|min:0.01',
            'items.*.unit_measure'   => 'nullable|string',
            'items.*.estimated_cost' => 'nullable|numeric',
        ]);

        $items = $data['items'];
        unset($data['items']);
        $data['requested_by'] = $request->user()->id;

        $pr = PurchaseRequest::create($data);
        foreach ($items as $item) {
            $pr->items()->create($item);
        }

        return response()->json($pr->load(['requester', 'items.sparePart']), 201);
    }

    public function approveRequest(Request $request, PurchaseRequest $purchaseRequest)
    {
        $data = $request->validate(['status' => 'required|in:APROBADA,RECHAZADA']);
        $purchaseRequest->update([
            'status'      => $data['status'],
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);
        return response()->json($purchaseRequest->fresh()->load(['requester', 'approver']));
    }

    // ── Órdenes de compra ─────────────────────────────────
    public function orders(Request $request)
    {
        $query = PurchaseOrder::with(['supplier', 'items.sparePart', 'creator']);
        if ($request->filled('status'))      $query->where('status', $request->status);
        if ($request->filled('supplier_id')) $query->where('supplier_id', $request->supplier_id);
        return response()->json($query->orderByDesc('created_at')->paginate(20));
    }

    public function createOrder(Request $request)
    {
        $data = $request->validate([
            'request_id'    => 'nullable|exists:purchase_requests,id',
            'supplier_id'   => 'nullable|exists:suppliers,id',
            'payment_terms' => 'nullable|string',
            'delivery_date' => 'nullable|date',
            'notes'         => 'nullable|string',
            'items'         => 'required|array|min:1',
            'items.*.spare_part_id' => 'nullable|exists:spare_parts,id',
            'items.*.description'   => 'required|string',
            'items.*.quantity'      => 'required|numeric|min:0.01',
            'items.*.unit_price'    => 'required|numeric|min:0',
        ]);

        $items = $data['items'];
        unset($data['items']);
        $data['created_by'] = $request->user()->id;

        $po = PurchaseOrder::create($data);
        $subtotal = 0;
        foreach ($items as $item) {
            $item['total_price'] = $item['quantity'] * $item['unit_price'];
            $subtotal += $item['total_price'];
            $po->items()->create($item);
        }

        $po->update(['subtotal' => $subtotal, 'total' => $subtotal]);
        return response()->json($po->load(['supplier', 'items.sparePart']), 201);
    }

    public function receiveOrder(Request $request, PurchaseOrder $purchaseOrder)
    {
        $data = $request->validate([
            'items'                  => 'required|array',
            'items.*.id'             => 'required|exists:purchase_order_items,id',
            'items.*.received_qty'   => 'required|numeric|min:0',
        ]);

        foreach ($data['items'] as $itemData) {
            $item = $purchaseOrder->items()->find($itemData['id']);
            if ($item) {
                $item->update(['received_qty' => $itemData['received_qty']]);

                // Ingresar al stock si tiene spare_part
                if ($item->spare_part_id && $itemData['received_qty'] > 0) {
                    $stock = Stock::firstOrCreate(
                        ['spare_part_id' => $item->spare_part_id, 'warehouse_id' => 1],
                        ['quantity' => 0]
                    );
                    $newQty = $stock->quantity + $itemData['received_qty'];
                    $stock->update(['quantity' => $newQty]);

                    StockMovement::create([
                        'spare_part_id'  => $item->spare_part_id,
                        'warehouse_id'   => 1,
                        'type'           => 'INGRESO',
                        'quantity'       => $itemData['received_qty'],
                        'unit_cost'      => $item->unit_price,
                        'total_cost'     => $itemData['received_qty'] * $item->unit_price,
                        'balance'        => $newQty,
                        'reference_type' => 'purchase_order',
                        'reference_id'   => $purchaseOrder->id,
                        'user_id'        => $request->user()->id,
                    ]);
                }
            }
        }

        $purchaseOrder->update(['status' => 'RECIBIDA', 'received_at' => now()]);
        return response()->json($purchaseOrder->fresh()->load(['items.sparePart']));
    }

    // ── Proveedores ───────────────────────────────────────
    public function suppliers(Request $request)
    {
        $query = Supplier::where('is_active', true);
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) => $q->where('name', 'like', "%$s%")->orWhere('ruc', 'like', "%$s%"));
        }
        return response()->json($query->paginate(20));
    }

    public function storeSupplier(Request $request)
    {
        $data = $request->validate([
            'name'         => 'required|string|max:255',
            'ruc'          => 'nullable|string|unique:suppliers',
            'contact_name' => 'nullable|string',
            'phone'        => 'nullable|string',
            'email'        => 'nullable|email',
            'address'      => 'nullable|string',
            'category'     => 'nullable|string',
        ]);

        return response()->json(Supplier::create($data), 201);
    }
}
