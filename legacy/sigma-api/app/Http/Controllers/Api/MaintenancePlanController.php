<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MaintenancePlan;
use App\Models\WorkOrder;
use Illuminate\Http\Request;

class MaintenancePlanController extends Controller
{
    public function index(Request $request)
    {
        $query = MaintenancePlan::with(['asset.category', 'tasks']);

        if ($request->filled('asset_id'))    $query->where('asset_id', $request->asset_id);
        if ($request->filled('category_id')) $query->where('category_id', $request->category_id);
        if ($request->filled('is_active'))   $query->where('is_active', $request->boolean('is_active'));

        return response()->json($query->paginate(20));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'             => 'required|string|max:255',
            'asset_id'         => 'nullable|exists:assets,id',
            'category_id'      => 'nullable|exists:asset_categories,id',
            'type'             => 'required|in:HORAS,KILOMETRAJE,CALENDARIO,MIXTO',
            'interval_hours'   => 'nullable|numeric',
            'interval_km'      => 'nullable|numeric',
            'interval_days'    => 'nullable|integer',
            'description'      => 'nullable|string',
            'estimated_hours'  => 'nullable|numeric',
            'tasks'            => 'nullable|array',
            'tasks.*.task'     => 'required|string',
            'tasks.*.estimated_minutes' => 'nullable|integer',
            'tasks.*.spare_part_id'     => 'nullable|exists:spare_parts,id',
            'tasks.*.spare_part_qty'    => 'nullable|numeric',
        ]);

        $data['created_by'] = $request->user()->id;
        $tasks = $data['tasks'] ?? [];
        unset($data['tasks']);

        $plan = MaintenancePlan::create($data);

        foreach ($tasks as $i => $task) {
            $task['order'] = $i;
            $plan->tasks()->create($task);
        }

        return response()->json($plan->load('tasks'), 201);
    }

    public function show(MaintenancePlan $maintenancePlan)
    {
        return response()->json($maintenancePlan->load(['asset.category', 'tasks.sparePart']));
    }

    public function update(Request $request, MaintenancePlan $maintenancePlan)
    {
        $data = $request->validate([
            'name'           => 'sometimes|string|max:255',
            'interval_hours' => 'nullable|numeric',
            'interval_km'    => 'nullable|numeric',
            'interval_days'  => 'nullable|integer',
            'is_active'      => 'boolean',
            'next_due_at'    => 'nullable|date',
            'description'    => 'nullable|string',
        ]);

        $maintenancePlan->update($data);
        return response()->json($maintenancePlan->fresh()->load('tasks'));
    }

    public function generateWorkOrder(Request $request, MaintenancePlan $plan)
    {
        $wo = WorkOrder::create([
            'asset_id'            => $plan->asset_id,
            'maintenance_plan_id' => $plan->id,
            'type'                => 'PREVENTIVO',
            'priority'            => 'MEDIA',
            'title'               => $plan->name,
            'description'         => $plan->description,
            'estimated_hours'     => $plan->estimated_hours,
            'created_by'          => $request->user()->id,
            'status'              => 'PENDIENTE',
        ]);

        // Agregar tasks como checklist
        foreach ($plan->tasks as $i => $task) {
            $wo->checklists()->create(['task' => $task->task, 'order' => $i]);
        }

        $plan->update(['last_executed_at' => now()]);

        return response()->json($wo->load(['asset', 'checklists']), 201);
    }

    public function destroy(MaintenancePlan $maintenancePlan)
    {
        $maintenancePlan->update(['is_active' => false]);
        return response()->json(['message' => 'Plan desactivado.']);
    }
}
