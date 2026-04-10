@extends('layouts.app')
@section('title', 'Equipos')
@section('page-title', 'Gestión de Equipos')

@section('content')

{{-- Filtros --}}
<div class="card card-kpi mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <input type="text" name="buscar" class="form-control form-control-sm"
                   placeholder="Buscar por nombre o código..." value="{{ request('buscar') }}">
        </div>
        <div class="col-md-2">
            <select name="estado" class="form-select form-select-sm">
                <option value="">Estado</option>
                @foreach(['OPERATIVO','EN_MANTENIMIENTO','PARADO','INOPERATIVO','DADO_DE_BAJA'] as $est)
                    <option value="{{ $est }}" @selected(request('estado') == $est)>{{ str_replace('_',' ',$est) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="criticidad" class="form-select form-select-sm">
                <option value="">Criticidad</option>
                @foreach(['CRITICA','ALTA','MEDIA','BAJA'] as $c)
                    <option value="{{ $c }}" @selected(request('criticidad') == $c)>{{ $c }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i> Filtrar</button>
            <a href="{{ route('equipos.index') }}" class="btn btn-sm btn-outline-secondary">Limpiar</a>
        </div>
        @can('admin')
        <div class="col-auto ms-auto">
            <a href="{{ route('equipos.create') }}" class="btn btn-sm btn-success">
                <i class="bi bi-plus-circle"></i> Nuevo Equipo
            </a>
        </div>
        @endcan
    </form>
</div>

{{-- Tabla de equipos --}}
<div class="card card-kpi">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Código</th>
                    <th>Equipo</th>
                    <th>Categoría / Ubicación</th>
                    <th>Horómetro</th>
                    <th>Mantenimiento</th>
                    <th>Estado</th>
                    <th>Criticidad</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($equipos as $equipo)
                <tr>
                    <td class="font-monospace text-muted small">{{ $equipo->codigo_interno }}</td>
                    <td>
                        <div class="fw-semibold">{{ $equipo->nombre }}</div>
                        <div class="text-muted small">{{ $equipo->marca }} {{ $equipo->modelo }}</div>
                        @if($equipo->fallaActiva())
                            <span class="badge bg-danger mt-1" style="font-size:.7rem;">
                                <i class="bi bi-exclamation-triangle-fill"></i> Falla activa
                            </span>
                        @endif
                    </td>
                    <td>
                        <div class="small">{{ $equipo->categoria?->nombre ?? '—' }}</div>
                        <div class="text-muted small">{{ $equipo->ubicacion?->nombre ?? '—' }}</div>
                    </td>
                    <td>
                        <div class="fw-semibold">{{ number_format($equipo->horometro_actual) }}h</div>
                        @if($equipo->odometro_actual)
                            <div class="text-muted small">{{ number_format($equipo->odometro_actual) }} km</div>
                        @endif
                    </td>
                    <td>
                        @php $estMant = $equipo->estadoMantenimiento() @endphp
                        @php $horasHasta = $equipo->horasHastaMantenimiento() @endphp
                        <span class="badge
                            @if($estMant=='VENCIDO') bg-danger
                            @elseif($estMant=='CRITICO') bg-warning text-dark
                            @elseif($estMant=='PROXIMO') bg-info text-dark
                            @else bg-success @endif">
                            {{ $estMant }}
                        </span>
                        @if($horasHasta !== null)
                            <div class="text-muted small">
                                {{ $horasHasta >= 0 ? 'Faltan '.$horasHasta.'h' : abs($horasHasta).'h vencido' }}
                            </div>
                        @endif
                    </td>
                    <td>
                        @php $colors = ['OPERATIVO'=>'success','EN_MANTENIMIENTO'=>'warning','PARADO'=>'secondary','INOPERATIVO'=>'danger'] @endphp
                        <span class="badge bg-{{ $colors[$equipo->estado] ?? 'secondary' }}">
                            {{ str_replace('_',' ',$equipo->estado) }}
                        </span>
                    </td>
                    <td>
                        @php $crit = ['CRITICA'=>'danger','ALTA'=>'warning','MEDIA'=>'info','BAJA'=>'secondary'] @endphp
                        <span class="badge bg-{{ $crit[$equipo->criticidad] ?? 'secondary' }}">
                            {{ $equipo->criticidad }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('equipos.show', $equipo->id) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye"></i>
                        </a>
                        @can('admin')
                        <a href="{{ route('equipos.edit', $equipo->id) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-pencil"></i>
                        </a>
                        @endcan
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-4 text-muted">
                        <i class="bi bi-truck fs-2 d-block mb-2"></i>No hay equipos que mostrar
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($equipos->hasPages())
    <div class="card-footer d-flex justify-content-between align-items-center">
        <small class="text-muted">Mostrando {{ $equipos->firstItem() }}–{{ $equipos->lastItem() }} de {{ $equipos->total() }}</small>
        {{ $equipos->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
