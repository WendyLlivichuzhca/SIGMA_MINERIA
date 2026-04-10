<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\DailyLog;
use Illuminate\Http\Request;

class DailyLogController extends Controller
{
    public function index(Request $request)
    {
        $query = DailyLog::with(['asset.category', 'operator']);

        if ($request->filled('asset_id'))    $query->where('asset_id', $request->asset_id);
        if ($request->filled('operator_id')) $query->where('operator_id', $request->operator_id);
        if ($request->filled('shift'))       $query->where('shift', $request->shift);
        if ($request->filled('date_from'))   $query->whereDate('date', '>=', $request->date_from);
        if ($request->filled('date_to'))     $query->whereDate('date', '<=', $request->date_to);

        return response()->json($query->orderByDesc('date')->paginate(20));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_id'         => 'required|exists:assets,id',
            'date'             => 'required|date',
            'shift'            => 'required|in:DIA,NOCHE',
            'start_horometer'  => 'nullable|numeric',
            'end_horometer'    => 'nullable|numeric',
            'start_km'         => 'nullable|numeric',
            'end_km'           => 'nullable|numeric',
            'fuel_gallons'     => 'nullable|numeric',
            'fuel_unit_price'  => 'nullable|numeric',
            'fuel_type'        => 'nullable|in:DIESEL,GASOLINA,GAS',
            'incidents'        => 'nullable|string',
            'observations'     => 'nullable|string',
        ]);

        $data['operator_id'] = $request->user()->id;
        $data['synced']      = true;

        $log = DailyLog::create($data);

        // Actualizar horómetro del activo si se envió
        if (isset($data['end_horometer']) && $data['end_horometer'] > 0) {
            Asset::where('id', $data['asset_id'])
                 ->where('current_horometer', '<', $data['end_horometer'])
                 ->update(['current_horometer' => $data['end_horometer']]);
        }

        return response()->json($log->load(['asset', 'operator']), 201);
    }

    public function show(DailyLog $dailyLog)
    {
        return response()->json($dailyLog->load(['asset.category', 'operator', 'supervisor']));
    }

    public function update(Request $request, DailyLog $dailyLog)
    {
        $data = $request->validate([
            'start_horometer' => 'nullable|numeric',
            'end_horometer'   => 'nullable|numeric',
            'fuel_gallons'    => 'nullable|numeric',
            'incidents'       => 'nullable|string',
            'observations'    => 'nullable|string',
        ]);

        $dailyLog->update($data);
        return response()->json($dailyLog->fresh()->load(['asset', 'operator']));
    }

    public function destroy(DailyLog $dailyLog)
    {
        $dailyLog->delete();
        return response()->json(['message' => 'Parte diario eliminado.']);
    }
}
