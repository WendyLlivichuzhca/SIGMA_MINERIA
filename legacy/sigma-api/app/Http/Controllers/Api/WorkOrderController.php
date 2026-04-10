<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WorkOrder;
use App\Models\WorkOrderMaterial;
use App\Models\StockMovement;
use App\Models\Stock;
use App\Models\SparePartConsumption;
use App\Models\Notification;
use Illuminate\Http\Request;

class WorkOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = WorkOrder::with(['asset.category', 'assignee', 'creator']);

        if ($request->filled('status'))      $query->where('status', $request->status);
        if ($request->filled('type'))        $query->where('type', $request->type);
        if ($request->filled('priority'))    $query->where('priority', $request->priority);
        if ($request->filled('asset_id'))    $query->where('asset_id', $request->asset_id);
        if ($request->filled('assigned_to')) $query->where('assigned_to', $request->assigned_to);

        return response()->json($query->orderByDesc('created_at')->paginate(20));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_id'           => 'required|exists:assets,id',
            'failure_report_id'  => 'nullable|exists:failure_reports,id',
            'maintenance_plan_id'=> 'nullable|exists:maintenance_plans,id',
            'type'               => 'required|in:PREVENTIVO,CORRECTIVO,PREDICTIVO,MEJORA',
            'priority'           => 'nullable|in:BAJA,MEDIA,ALTA,CRITICA',
            'title'              => 'required|string|max:255',
            'description'        => 'nullable|string',
            'assigned_to'        => 'nullable|exists:users,id',
            'scheduled_at'       => 'nullable|date',
            'estimated_hours'    => 'nullable|numeric',
            'location_id'        => 'nullable|exists:locations,id',
        ]);

        $data['created_by'] = $request->user()->id;
        $data['status']     = 'PENDIENTE';

        $wo = WorkOrder::create($data);

        // Notificar al técnico asignado
        if (!empty($data['assigned_to'])) {
            Notification::create([
                'user_id'        => $data['assigned_to'],
                'type'           => 'ot_asignada',
                'title'          => "📋 OT Asignada: {$wo->code}",
                'message'        => "Se le asignó la orden de trabajo: {$wo->title}",
                'reference_type' => 'work_order',
                'reference_id'   => $wo->id,
            ]);
        }

        return response()->json($wo->load(['asset', 'assignee', 'creator']), 201);
    }

    public function show(WorkOrder $workOrder)
    {
        return response()->json($workOrder->load([
            'asset.category', 'assignee', 'creator',
            'failureReport', 'checklists', 'materials.sparePart',
        ]));
    }

    public function update(Request $request, WorkOrder $workOrder)
    {
        $data = $request->validate([
            'status'        => 'nullable|in:PENDIENTE,EN_PROCESO,PAUSADA,COMPLETADA,CANCELADA',
            'priority'      => 'nullable|in:BAJA,MEDIA,ALTA,CRITICA',
            'assigned_to'   => 'nullable|exists:users,id',
            'started_at'    => 'nullable|date',
            'completed_at'  => 'nullable|date',
            'actual_hours'  => 'nullable|numeric',
            'downtime_hours'=> 'nullable|numeric',
            'labor_cost'    => 'nullable|numeric',
            'root_cause'    => 'nullable|string',
            'notes'         => 'nullable|string',
        ]);

        if (isset($data['status']) && $data['status'] === 'EN_PROCESO' && !$workOrder->started_at) {
            $data['started_at'] = now();
        }
        if (isset($data['status']) && $data['status'] === 'COMPLETADA' && !$workOrder->completed_at) {
            $data['completed_at'] = now();
            // Recalcular costo total
            $matCost = $workOrder->materials()->sum('total_cost');
            $data['materials_cost'] = $matCost;
            $data['total_cost'] = ($data['labor_cost'] ?? $workOrder->labor_cost ?? 0) + $matCost;
        }

        $workOrder->update($data);
        return response()->json($workOrder->fresh()->load(['asset', 'assignee', 'checklists', 'materials.sparePart']));
    }

    public function addMaterial(Request $request, WorkOrder $workOrder)
    {
        $data = $request->validate([
            'spare_part_id' => 'nullable|exists:spare_parts,id',
            'description'   => 'required|string',
            'quantity'      => 'required|numeric|min:0.01',
            'unit_cost'     => 'nullable|numeric',
            'from_stock'    => 'boolean',
        ]);

        $data['total_cost'] = ($data['quantity'] * ($data['unit_cost'] ?? 0));
        $material = $workOrder->materials()->create($data);

        // Descontar del stock si viene de bodega
        if (!empty($data['spare_part_id']) && ($data['from_stock'] ?? false)) {
            $stock = Stock::where('spare_part_id', $data['spare_part_id'])->first();
            if ($stock) {
                $newQty = max(0, $stock->quantity - $data['quantity']);
                $stock->update(['quantity' => $newQty]);
                StockMovement::create([
                    'spare_part_id'  => $data['spare_part_id'],
                    'warehouse_id'   => $stock->warehouse_id,
                    'type'           => 'EGRESO',
                    'quantity'       => $data['quantity'],
                    'unit_cost'      => $data['unit_cost'] ?? null,
                    'total_cost'     => $data['total_cost'],
                    'balance'        => $newQty,
                    'reference_type' => 'work_order',
                    'reference_id'   => $workOrder->id,
                    'user_id'        => $request->user()->id,
                ]);
            }
        }

        return response()->json($material->load('sparePart'), 201);
    }

    public function addChecklist(Request $request, WorkOrder $workOrder)
    {
        $data = $request->validate([
            'tasks'   => 'required|array',
            'tasks.*' => 'required|string',
        ]);

        foreach ($data['tasks'] as $i => $task) {
            $workOrder->checklists()->create(['task' => $task, 'order' => $i]);
        }

        return response()->json($workOrder->checklists);
    }

    public function toggleChecklist(Request $request, WorkOrder $workOrder, $checklistId)
    {
        $item = $workOrder->checklists()->findOrFail($checklistId);
        $item->update([
            'is_done' => !$item->is_done,
            'done_at' => !$item->is_done ? now() : null,
        ]);
        return response()->json($item);
    }

    public function destroy(WorkOrder $workOrder)
    {
        $workOrder->update(['status' => 'CANCELADA']);
        return response()->json(['message' => 'Orden de trabajo cancelada.']);
    }
}
