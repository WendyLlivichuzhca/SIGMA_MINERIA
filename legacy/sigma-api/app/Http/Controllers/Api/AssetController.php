<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use Illuminate\Http\Request;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $query = Asset::with(['category', 'location']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('criticity')) {
            $query->where('criticity', $request->criticity);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%$s%")
                  ->orWhere('internal_code', 'like', "%$s%")
                  ->orWhere('serial_number', 'like', "%$s%");
            });
        }

        return response()->json($query->paginate(20));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'internal_code'   => 'required|string|unique:assets',
            'name'            => 'required|string|max:255',
            'category_id'     => 'required|exists:asset_categories,id',
            'brand'           => 'nullable|string',
            'model'           => 'nullable|string',
            'year'            => 'nullable|integer',
            'serial_number'   => 'nullable|string|unique:assets',
            'engine_serial'   => 'nullable|string',
            'status'          => 'nullable|in:OPERATIVO,EN_MANTENIMIENTO,BAJA,STAND_BY',
            'criticity'       => 'nullable|in:BAJA,MEDIA,ALTA,CRITICA',
            'location_id'     => 'nullable|exists:locations,id',
            'acquisition_date'=> 'nullable|date',
            'acquisition_cost'=> 'nullable|numeric',
            'maintenance_interval_hours' => 'nullable|numeric',
            'maintenance_interval_km'    => 'nullable|numeric',
            'observations'    => 'nullable|string',
        ]);

        $asset = Asset::create($data);
        return response()->json($asset->load(['category', 'location']), 201);
    }

    public function show(Asset $asset)
    {
        return response()->json($asset->load([
            'category', 'location',
            'maintenancePlans', 'tireAssignments.tire',
            'documents',
        ]));
    }

    public function update(Request $request, Asset $asset)
    {
        $data = $request->validate([
            'name'            => 'sometimes|string|max:255',
            'category_id'     => 'sometimes|exists:asset_categories,id',
            'brand'           => 'nullable|string',
            'model'           => 'nullable|string',
            'year'            => 'nullable|integer',
            'status'          => 'nullable|in:OPERATIVO,EN_MANTENIMIENTO,BAJA,STAND_BY',
            'criticity'       => 'nullable|in:BAJA,MEDIA,ALTA,CRITICA',
            'location_id'     => 'nullable|exists:locations,id',
            'current_horometer' => 'nullable|numeric',
            'current_odometer'  => 'nullable|numeric',
            'maintenance_interval_hours' => 'nullable|numeric',
            'maintenance_interval_km'    => 'nullable|numeric',
            'observations'    => 'nullable|string',
        ]);

        $asset->update($data);
        return response()->json($asset->fresh()->load(['category', 'location']));
    }

    public function destroy(Asset $asset)
    {
        $asset->update(['status' => 'BAJA']);
        return response()->json(['message' => 'Activo dado de baja.']);
    }

    public function updateHorometer(Request $request, Asset $asset)
    {
        $data = $request->validate([
            'horometer' => 'required|numeric|min:0',
            'odometer'  => 'nullable|numeric|min:0',
        ]);

        $asset->update([
            'current_horometer' => $data['horometer'],
            'current_odometer'  => $data['odometer'] ?? $asset->current_odometer,
        ]);

        return response()->json(['message' => 'Horómetro actualizado.', 'asset' => $asset->fresh()]);
    }

    public function categories()
    {
        return response()->json(\App\Models\AssetCategory::all());
    }
}
