<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FuelRecord;
use Illuminate\Http\Request;

class FuelController extends Controller
{
    public function index(Request $request)
    {
        $query = FuelRecord::with(['asset.category', 'operator']);

        if ($request->filled('asset_id'))    $query->where('asset_id', $request->asset_id);
        if ($request->filled('operator_id')) $query->where('operator_id', $request->operator_id);
        if ($request->filled('date_from'))   $query->whereDate('date', '>=', $request->date_from);
        if ($request->filled('date_to'))     $query->whereDate('date', '<=', $request->date_to);

        return response()->json($query->orderByDesc('date')->paginate(20));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'asset_id'        => 'required|exists:assets,id',
            'date'            => 'required|date',
            'shift'           => 'required|in:DIA,NOCHE',
            'fuel_type'       => 'nullable|in:DIESEL,GASOLINA,GAS',
            'gallons'         => 'required|numeric|min:0',
            'unit_price'      => 'nullable|numeric',
            'horometer'       => 'nullable|numeric',
            'odometer'        => 'nullable|numeric',
            'expected_gallons'=> 'nullable|numeric',
            'supplier'        => 'nullable|string',
            'invoice_number'  => 'nullable|string',
            'notes'           => 'nullable|string',
        ]);

        $data['operator_id'] = $request->user()->id;
        $data['synced']      = true;

        if (isset($data['unit_price'])) {
            $data['total_cost'] = $data['gallons'] * $data['unit_price'];
        }
        if (isset($data['expected_gallons'])) {
            $data['variance'] = $data['gallons'] - $data['expected_gallons'];
        }

        $record = FuelRecord::create($data);
        return response()->json($record->load(['asset', 'operator']), 201);
    }

    public function show(FuelRecord $fuelRecord)
    {
        return response()->json($fuelRecord->load(['asset.category', 'operator']));
    }

    public function summary(Request $request)
    {
        $query = FuelRecord::query();
        if ($request->filled('date_from')) $query->whereDate('date', '>=', $request->date_from);
        if ($request->filled('date_to'))   $query->whereDate('date', '<=', $request->date_to);
        if ($request->filled('asset_id'))  $query->where('asset_id', $request->asset_id);

        $summary = [
            'total_gallons'   => $query->sum('gallons'),
            'total_cost'      => $query->sum('total_cost'),
            'total_variance'  => $query->sum('variance'),
            'records_count'   => $query->count(),
            'by_asset'        => $query->selectRaw('asset_id, SUM(gallons) as gallons, SUM(total_cost) as cost')
                                       ->groupBy('asset_id')
                                       ->with('asset:id,name,internal_code')
                                       ->get(),
        ];

        return response()->json($summary);
    }
}
