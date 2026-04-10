<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\WorkOrder;
use App\Models\FailureReport;
use App\Models\FuelRecord;
use App\Models\SparePart;
use App\Models\DailyLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function dashboard(Request $request)
    {
        $dateFrom = $request->get('date_from', now()->startOfMonth()->toDateString());
        $dateTo   = $request->get('date_to', now()->toDateString());

        // KPIs generales
        $totalAssets     = Asset::where('status', '!=', 'BAJA')->count();
        $operative       = Asset::where('status', 'OPERATIVO')->count();
        $inMaintenance   = Asset::where('status', 'EN_MANTENIMIENTO')->count();

        $openWOs         = WorkOrder::whereIn('status', ['PENDIENTE','EN_PROCESO'])->count();
        $closedWOs       = WorkOrder::where('status', 'COMPLETADA')
                                    ->whereBetween('completed_at', [$dateFrom, $dateTo])->count();

        $openFailures    = FailureReport::where('status', 'ABIERTA')->count();
        $criticalFailures = FailureReport::where('status', 'ABIERTA')->where('priority', 'CRITICA')->count();

        $fuelCost        = FuelRecord::whereBetween('date', [$dateFrom, $dateTo])->sum('total_cost');
        $fuelGallons     = FuelRecord::whereBetween('date', [$dateFrom, $dateTo])->sum('gallons');

        $maintenanceCost = WorkOrder::where('status', 'COMPLETADA')
                                    ->whereBetween('completed_at', [$dateFrom, $dateTo])
                                    ->sum('total_cost');

        $lowStock        = SparePart::whereColumn('stock_current', '<=', 'min_stock')->count();

        // Top 5 equipos con más fallas
        $topFailures = FailureReport::select('asset_id', DB::raw('COUNT(*) as failures'))
                                    ->whereBetween('detected_at', [$dateFrom, $dateTo])
                                    ->groupBy('asset_id')
                                    ->with('asset:id,name,internal_code')
                                    ->orderByDesc('failures')
                                    ->limit(5)
                                    ->get();

        // Disponibilidad mecánica
        $availability = $totalAssets > 0
            ? round(($operative / $totalAssets) * 100, 2)
            : 0;

        return response()->json([
            'period'           => ['from' => $dateFrom, 'to' => $dateTo],
            'assets'           => ['total' => $totalAssets, 'operative' => $operative, 'in_maintenance' => $inMaintenance, 'availability_pct' => $availability],
            'work_orders'      => ['open' => $openWOs, 'closed_period' => $closedWOs],
            'failures'         => ['open' => $openFailures, 'critical' => $criticalFailures],
            'fuel'             => ['gallons' => $fuelGallons, 'cost' => $fuelCost],
            'maintenance_cost' => $maintenanceCost,
            'low_stock_parts'  => $lowStock,
            'top_failures'     => $topFailures,
        ]);
    }

    public function fuelReport(Request $request)
    {
        $dateFrom = $request->get('date_from', now()->startOfMonth()->toDateString());
        $dateTo   = $request->get('date_to', now()->toDateString());

        $byAsset = FuelRecord::select(
                        'asset_id',
                        DB::raw('SUM(gallons) as total_gallons'),
                        DB::raw('SUM(total_cost) as total_cost'),
                        DB::raw('SUM(variance) as total_variance'),
                        DB::raw('COUNT(*) as records')
                    )
                    ->whereBetween('date', [$dateFrom, $dateTo])
                    ->groupBy('asset_id')
                    ->with('asset:id,name,internal_code,category_id')
                    ->orderByDesc('total_gallons')
                    ->get();

        return response()->json(['period' => compact('dateFrom', 'dateTo'), 'by_asset' => $byAsset]);
    }

    public function maintenanceReport(Request $request)
    {
        $dateFrom = $request->get('date_from', now()->startOfMonth()->toDateString());
        $dateTo   = $request->get('date_to', now()->toDateString());

        $summary = WorkOrder::select(
                        'type', 'status',
                        DB::raw('COUNT(*) as count'),
                        DB::raw('SUM(total_cost) as total_cost'),
                        DB::raw('SUM(actual_hours) as total_hours'),
                        DB::raw('SUM(downtime_hours) as total_downtime')
                    )
                    ->whereBetween('created_at', [$dateFrom, $dateTo])
                    ->groupBy('type', 'status')
                    ->get();

        return response()->json(['period' => compact('dateFrom', 'dateTo'), 'summary' => $summary]);
    }

    public function inventoryReport()
    {
        $parts = SparePart::with('stock')
                           ->orderByRaw('stock_current <= min_stock DESC')
                           ->get();

        return response()->json([
            'total_parts'      => $parts->count(),
            'critical_parts'   => $parts->where('is_critical', true)->count(),
            'low_stock'        => $parts->filter(fn($p) => $p->stock_current <= $p->min_stock)->count(),
            'parts'            => $parts,
        ]);
    }
}
