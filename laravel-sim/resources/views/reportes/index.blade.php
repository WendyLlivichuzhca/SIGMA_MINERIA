@extends('layouts.app')
@section('title', 'Reportes')
@section('page-title', 'Reportes y KPIs')

@section('content')

{{-- KPI resumen del mes --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-2">
        <div class="card card-kpi p-3 text-center">
            <h4 class="fw-bold text-primary mb-0">{{ $resumenMes['disponibilidad_promedio'] }}%</h4>
            <small class="text-muted">Disponibilidad</small>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card card-kpi p-3 text-center">
            <h4 class="fw-bold text-success mb-0">{{ $resumenMes['mtbf_promedio'] }}h</h4>
            <small class="text-muted">MTBF</small>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card card-kpi p-3 text-center">
            <h4 class="fw-bold text-info mb-0">{{ $resumenMes['mttr_promedio'] }}h</h4>
            <small class="text-muted">MTTR</small>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card card-kpi p-3 text-center">
            <h4 class="fw-bold text-danger mb-0">{{ $resumenMes['total_fallas'] }}</h4>
            <small class="text-muted">Fallas mes</small>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card card-kpi p-3 text-center">
            <h4 class="fw-bold text-secondary mb-0">{{ $resumenMes['total_ot_completadas'] }}</h4>
            <small class="text-muted">OTs completadas</small>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card card-kpi p-3 text-center">
            <h4 class="fw-bold text-warning mb-0">${{ number_format($resumenMes['costo_total_mant'], 0) }}</h4>
            <small class="text-muted">Costo mant.</small>
        </div>
    </div>
</div>

{{-- Gráficos --}}
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card card-kpi p-3">
            <h6 class="fw-semibold mb-3">Disponibilidad de Flota — Últimos 30 días</h6>
            <canvas id="chartDisp" height="120"></canvas>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-kpi p-3">
            <h6 class="fw-semibold mb-3">Fallas por día — Últimos 30 días</h6>
            <canvas id="chartFallas" height="120"></canvas>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card card-kpi p-3">
            <h6 class="fw-semibold mb-3">Costo de Mantenimiento — Últimos 30 días</h6>
            <canvas id="chartCostos" height="120"></canvas>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-kpi p-3">
            <h6 class="fw-semibold mb-3">OTs Completadas — Últimos 30 días</h6>
            <canvas id="chartOT" height="120"></canvas>
        </div>
    </div>
</div>

{{-- Exportar --}}
<div class="card card-kpi p-3">
    <h6 class="fw-semibold mb-3"><i class="bi bi-download me-2"></i>Exportar Reportes</h6>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('reportes.exportar', 'disponibilidad') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i>Disponibilidad
        </a>
        <a href="{{ route('reportes.exportar', 'fallas') }}" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i>Fallas
        </a>
        <a href="{{ route('reportes.exportar', 'costos') }}" class="btn btn-outline-warning btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i>Costos
        </a>
        <a href="{{ route('reportes.exportar', 'combustible') }}" class="btn btn-outline-info btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i>Combustible
        </a>
        <a href="{{ route('reportes.exportar', 'kpis') }}" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i>KPIs Completos
        </a>
    </div>
</div>

@endsection

@section('scripts')
<script>
const kpis = @json($kpiHistorico);
const labels = kpis.map(k => k.fecha);

const chartOpts = {
    plugins: { legend: { display: false } },
    scales: { x: { ticks: { maxTicksLimit: 10 } } }
};

new Chart('chartDisp', {
    type: 'line',
    data: {
        labels,
        datasets: [{ data: kpis.map(k => k.disponibilidad_pct), borderColor: '#1a237e',
            backgroundColor: 'rgba(26,35,126,.1)', fill: true, tension: .3 }]
    },
    options: { ...chartOpts, scales: { ...chartOpts.scales, y: { min:0, max:100 } } }
});

new Chart('chartFallas', {
    type: 'bar',
    data: {
        labels,
        datasets: [{ data: kpis.map(k => k.fallas_nuevas), backgroundColor: '#e53935' }]
    },
    options: { ...chartOpts }
});

new Chart('chartCostos', {
    type: 'bar',
    data: {
        labels,
        datasets: [{ data: kpis.map(k => k.costo_mantenimiento), backgroundColor: '#ffd600' }]
    },
    options: { ...chartOpts }
});

new Chart('chartOT', {
    type: 'bar',
    data: {
        labels,
        datasets: [{ data: kpis.map(k => k.ot_completadas), backgroundColor: '#43a047' }]
    },
    options: { ...chartOpts }
});
</script>
@endsection
