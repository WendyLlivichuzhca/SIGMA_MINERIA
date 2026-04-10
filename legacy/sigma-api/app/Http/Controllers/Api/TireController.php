<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tire;
use App\Models\TireAssignment;
use Illuminate\Http\Request;

class TireController extends Controller
{
    public function index(Request $request)
    {
        $query = Tire::with('currentAssignment.asset');
        if ($request->filled('status')) $query->where('status', $request->status);
        return response()->json($query->paginate(20));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'serial_number' => 'required|string|unique:tires',
            'brand'         => 'nullable|string',
            'model'         => 'nullable|string',
            'size'          => 'nullable|string',
            'dot'           => 'nullable|string',
            'purchase_date' => 'nullable|date',
            'purchase_cost' => 'nullable|numeric',
        ]);

        return response()->json(Tire::create($data), 201);
    }

    public function show(Tire $tire)
    {
        return response()->json($tire->load(['assignments.asset', 'currentAssignment.asset']));
    }

    public function assignToAsset(Request $request, Tire $tire)
    {
        $data = $request->validate([
            'asset_id'               => 'required|exists:assets,id',
            'position'               => 'required|string',
            'installed_at'           => 'required|date',
            'installation_horometer' => 'nullable|numeric',
        ]);

        // Retirar asignación anterior si existe
        TireAssignment::where('tire_id', $tire->id)->whereNull('removed_at')->update([
            'removed_at'        => $data['installed_at'],
            'removal_horometer' => $data['installation_horometer'] ?? null,
        ]);

        $assignment = TireAssignment::create(array_merge($data, ['tire_id' => $tire->id]));
        $tire->update(['status' => 'MONTADO']);

        return response()->json($assignment->load(['tire', 'asset']), 201);
    }

    public function removeFromAsset(Request $request, Tire $tire)
    {
        $data = $request->validate([
            'removed_at'        => 'required|date',
            'removal_horometer' => 'nullable|numeric',
            'new_status'        => 'nullable|in:DISPONIBLE,REENCAUCHE,DESECHADO',
        ]);

        TireAssignment::where('tire_id', $tire->id)->whereNull('removed_at')->update([
            'removed_at'        => $data['removed_at'],
            'removal_horometer' => $data['removal_horometer'] ?? null,
        ]);

        $tire->update(['status' => $data['new_status'] ?? 'DISPONIBLE']);
        return response()->json(['message' => 'Neumático retirado correctamente.']);
    }
}
