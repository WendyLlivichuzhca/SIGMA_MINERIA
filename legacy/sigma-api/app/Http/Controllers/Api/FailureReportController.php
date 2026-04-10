<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FailureReport;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;

class FailureReportController extends Controller
{
    public function index(Request $request)
    {
        $query = FailureReport::with(['asset.category', 'reporter', 'assignee', 'location']);

        if ($request->filled('status'))      $query->where('status', $request->status);
        if ($request->filled('priority'))    $query->where('priority', $request->priority);
        if ($request->filled('asset_id'))    $query->where('asset_id', $request->asset_id);
        if ($request->filled('assigned_to')) $query->where('assigned_to', $request->assigned_to);
        if ($request->filled('date_from'))   $query->whereDate('detected_at', '>=', $request->date_from);
        if ($request->filled('date_to'))     $query->whereDate('detected_at', '<=', $request->date_to);

        return response()->json($query->orderByDesc('created_at')->paginate(20));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_id'          => 'required|exists:assets,id',
            'title'             => 'required|string|max:255',
            'description'       => 'required|string',
            'failure_type'      => 'nullable|in:MECANICA,ELECTRICA,HIDRAULICA,NEUMATICA,ESTRUCTURAL,OTRO',
            'priority'          => 'nullable|in:BAJA,MEDIA,ALTA,CRITICA',
            'location_id'       => 'nullable|exists:locations,id',
            'production_impact' => 'nullable|in:NINGUNO,PARCIAL,TOTAL',
            'detected_at'       => 'nullable|date',
        ]);

        $data['reported_by'] = $request->user()->id;
        $data['status']      = 'ABIERTA';
        $data['detected_at'] = $data['detected_at'] ?? now();

        $failure = FailureReport::create($data);

        // Notificar a supervisores si es CRITICA o ALTA
        if (in_array($data['priority'], ['CRITICA', 'ALTA'])) {
            $supervisors = User::whereHas('role', fn ($q) => $q->whereIn('name', ['Supervisor', 'Admin', 'Gerencia']))->get();
            foreach ($supervisors as $sup) {
                Notification::create([
                    'user_id'        => $sup->id,
                    'type'           => 'falla_critica',
                    'title'          => "⚠️ Falla {$data['priority']}: {$data['title']}",
                    'message'        => "Se registró una falla en el equipo. Código: {$failure->code}",
                    'reference_type' => 'failure_report',
                    'reference_id'   => $failure->id,
                ]);
            }
        }

        return response()->json($failure->load(['asset', 'reporter']), 201);
    }

    public function show(FailureReport $failureReport)
    {
        return response()->json($failureReport->load(['asset.category', 'reporter', 'assignee', 'location', 'workOrder']));
    }

    public function update(Request $request, FailureReport $failureReport)
    {
        $data = $request->validate([
            'status'            => 'nullable|in:ABIERTA,EN_PROCESO,RESUELTA,CERRADA,CANCELADA',
            'priority'          => 'nullable|in:BAJA,MEDIA,ALTA,CRITICA',
            'assigned_to'       => 'nullable|exists:users,id',
            'root_cause'        => 'nullable|string',
            'corrective_action' => 'nullable|string',
            'downtime_hours'    => 'nullable|numeric',
            'resolved_at'       => 'nullable|date',
        ]);

        if (isset($data['status']) && $data['status'] === 'RESUELTA' && !$failureReport->resolved_at) {
            $data['resolved_at'] = now();
        }

        $failureReport->update($data);
        return response()->json($failureReport->fresh()->load(['asset', 'reporter', 'assignee']));
    }

    public function destroy(FailureReport $failureReport)
    {
        $failureReport->update(['status' => 'CANCELADA']);
        return response()->json(['message' => 'Falla cancelada.']);
    }
}
