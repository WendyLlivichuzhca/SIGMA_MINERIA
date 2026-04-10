@extends('layouts.app')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')

{{-- ── Fila 1: KPI Cards ─────────────────────────────────────────────── --}}
<div class="row g-3 mb-4">
    {{-- Equipos Operativos --}}
    <div class="col-6 col-md-3">
        <div class="card card-kpi h-100 p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <p class="text-muted small mb-1">Equipos Operativos</p>
                    <h3 class="fw-bold mb-0 text-success">{{ $kpis['equipos']['operativos'] }}</h3>
                    <small class="text-muted">de {{ $kpis['equipos']['total'] }} totales</small>
                </div>
                <span class="rounded-circle bg-success bg-opacity-10 p-2">
                    <i class="bi bi-truck text-success fs-4"></i>
                </span>
            </div>
            <div class="progress mt-2" style="height:4px;">
                @php $pct = $kpis['equipos']['total'] > 0 ? round(($kpis['equipos']['operativos']/$kpis['equipos']['total'])*100) : 0 @endphp
                <div class="progress-bar bg-success" style="width:{{ $pct }}%"></div>
            </div>
        </div>
    </div>

    {{-- Fallas Activas --}}
    <div class="col-6 col-md-3">
        <div class="card card-kpi h-100 p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <p class="text-muted small mb-1">Fallas Activas</p>
                    <h3 class="fw-bold mb-0 text-danger">{{ $kpis['fallas']['abiertas'] + $kpis['fallas']['en_proceso'] }}</h3>
                    @if($kpis['fallas']['criticas'] > 0)
                        <small class="text-danger fw-semibold">{{ $kpis['fallas']['criticas'] }} críticas</small>
                    @else
                        <small class="text-muted">Sin críticas</small>
                    @endif
                </div>
                <span class="rounded-circle bg-danger bg-opacity-10 p-2">
                    <i class="bi bi-exclamation-triangle text-danger fs-4"></i>
                </span>
            </div>
        </div>
    </div>

    {{-- OTs en curso --}}
    <div class="col-6 col-md-3">
        <div class="card card-kpi h-100 p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <p class="text-muted small mb-1">OTs en Curso</p>
                    <h3 class="fw-bold mb-0 text-primary">{{ $kpis['ot']['pendientes'] + $kpis['ot']['en_proceso'] }}</h3>
                    <small class="text-muted">{{ $kpis['ot']['completadas_hoy'] }} completadas hoy</small>
                </div>
                <span class="rounded-circle bg-primary bg-opacity-10 p-2">
                    <i class="bi bi-tools text-primary fs-4"></i>
                </span>
            </div>
        </div>
    </div>

    {{-- Disponibilidad --}}
    <div class="col-6 col-md-3">
        <div class="card card-kpi h-100 p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <p class="text-muted small mb-1">Disponibilidad Mes</p>
                    <h3 class="fw-bold mb-0 text-info">{{ $kpis['disponibilidad_mes_pct'] ?? '—' }}%</h3>
                    <small class="text-muted">Promedio flota</small>
                </div>
                <span class="rounded-circle bg-info bg-opacity-10 p-2">
                    <i class="bi bi-activity text-info fs-4"></i>
                </span>
            </div>
        </div>
    </div>
</div>

{{-- ── Fila 2: Alertas + Fallas recientes ───────────────────────────── --}}
<div class="row g-3 mb-4">

    {{-- Alertas de inventario y mantenimiento --}}
    <div class="col-md-4">
        <div class="card card-kpi h-100">
            <div class="card-header bg-white fw-semibold border-bottom">
                <i class="bi bi-bell-fill text-warning me-2"></i>Alertas del Sistema
            </div>
            <ul class="list-group list-group-flush">
                @if($kpis['inventario']['criticos'] > 0)
                <li class="list-group-item d-flex align-items-center gap-2 py-2">
                    <span class="badge bg-danger">{{ $kpis['inventario']['criticos'] }}</span>
                    <span class="small">Repuestos agotados</span>
                    <a href="{{ route('inventario.alertas') }}" class="ms-auto small text-danger">Ver</a>
                </li>
                @endif
                @if($kpis['inventario']['bajo_minimo'] > 0)
                <li class="list-group-item d-flex align-items-center gap-2 py-2">
                    <span class="badge bg-warning text-dark">{{ $kpis['inventario']['bajo_minimo'] }}</span>
                    <span class="small">Bajo stock mínimo</span>
                    <a href="{{ route('inventario.alertas') }}" class="ms-auto small text-warning">Ver</a>
                </li>
                @endif
                @if($kpis['equipos']['mant_proximo'] > 0)
                <li class="list-group-item d-flex align-items-center gap-2 py-2">
                    <span class="badge bg-orange text-white" style="background:#ff6f00!important">{{ $kpis['equipos']['mant_proximo'] }}</span>
                    <span class="small">Mantenimientos próximos</span>
                    <a href="{{ route('planes.index') }}" class="ms-auto small" style="color:#ff6f00">Ver</a>
                </li>
                @endif
                @if($kpis['fallas']['vencidas'] > 0)
                <li class="list-group-item d-flex align-items-center gap-2 py-2">
                    <span class="badge bg-dark">{{ $kpis['fallas']['vencidas'] }}</span>
                    <span class="small">Fallas sin atender (vencidas)</span>
                    <a href="{{ route('fallas.index') }}" class="ms-auto small text-dark">Ver</a>
                </li>
                @endif
                @if($kpis['inventario']['criticos'] == 0 && $kpis['equipos']['mant_proximo'] == 0 && $kpis['fallas']['vencidas'] == 0)
                <li class="list-group-item text-center text-success py-3">
                    <i class="bi bi-check-circle fs-4"></i>
                    <p class="mb-0 small mt-1">Sin alertas activas</p>
                </li>
                @endif
            </ul>
        </div>
    </div>

    {{-- Fallas recientes --}}
    <div class="col-md-8">
        <div class="card card-kpi h-100">
            <div class="card-header bg-white fw-semibold border-bottom d-flex justify-content-between">
                <span><i class="bi bi-exclamation-triangle text-danger me-2"></i>Fallas Recientes</span>
                <a href="{{ route('fallas.index') }}" class="btn btn-sm btn-outline-secondary">Ver todas</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Código</th><th>Equipo</th><th>Título</th>
                            <th>Prioridad</th><th>Estado</th><th>Hace</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($fallaRecientes as $f)
                        <tr onclick="location.href='{{ route('fallas.show', $f['id']) }}'" style="cursor:pointer">
                            <td class="font-monospace">{{ $f['codigo'] }}</td>
                            <td>{{ $f['equipo'] }}</td>
                            <td>{{ Str::limit($f['titulo'], 30) }}</td>
                            <td>
                                <span class="badge badge-{{ strtolower($f['prioridad']) }}">{{ $f['prioridad'] }}</span>
                            </td>
                            <td><span class="badge bg-secondary">{{ $f['estado'] }}</span></td>
                            <td class="text-muted">{{ $f['hace'] }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center py-3 text-muted">Sin fallas recientes</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- ── Fila 3: Gráfico disponibilidad ───────────────────────────────── --}}
<div class="row g-3">
    <div class="col-md-8">
        <div class="card card-kpi p-3">
            <h6 class="fw-semibold mb-3"><i class="bi bi-graph-up me-2"></i>Disponibilidad Últimos 30 Días</h6>
            <canvas id="chartDisponibilidad" height="100"></canvas>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-kpi p-3">
            <h6 class="fw-semibold mb-3"><i class="bi bi-pie-chart me-2"></i>Estado de Equipos</h6>
            <canvas id="chartEquipos" height="160"></canvas>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
// Datos KPI desde PHP
const kpiHistorico = @json($kpiHistorico);
const equiposData  = @json($kpis['equipos']);

// Gráfico de disponibilidad
new Chart(document.getElementById('chartDisponibilidad'), {
    type: 'line',
    data: {
        labels: kpiHistorico.map(k => k.fecha),
        datasets: [{
            label: 'Disponibilidad %',
            data: kpiHistorico.map(k => k.disponibilidad_pct),
            borderColor: '#1a237e',
            backgroundColor: 'rgba(26,35,126,.1)',
            tension: .3, fill: true,
        }]
    },
    options: {
        scales: { y: { min: 0, max: 100, ticks: { callback: v => v + '%' } } },
        plugins: { legend: { display: false } },
    }
});

// Gráfico de estado de equipos
new Chart(document.getElementById('chartEquipos'), {
    type: 'doughnut',
    data: {
        labels: ['Operativos', 'En Mantenimiento'],
        datasets: [{
            data: [equiposData.operativos, equiposData.en_mantenimiento],
            backgroundColor: ['#43a047', '#e53935'],
        }]
    },
    options: { plugins: { legend: { position: 'bottom' } }, cutout: '65%' }
});
</script>
@endsection
