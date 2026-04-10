@extends('layouts.app')
@section('title', 'Fallas')
@section('page-title', 'Reporte de Fallas')

@section('content')

{{-- Filtros --}}
<div class="card card-kpi mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <input type="text" name="buscar" class="form-control form-control-sm"
                   placeholder="Buscar código, equipo..." value="{{ request('buscar') }}">
        </div>
        <div class="col-md-2">
            <select name="estado" class="form-select form-select-sm">
                <option value="">Estado</option>
                @foreach(['ABIERTA','EN_PROCESO','RESUELTA','CERRADA','CANCELADA'] as $e)
                    <option value="{{ $e }}" @selected(request('estado') == $e)>{{ str_replace('_',' ',$e) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="prioridad" class="form-select form-select-sm">
                <option value="">Prioridad</option>
                @foreach(['CRITICA','ALTA','MEDIA','BAJA'] as $p)
                    <option value="{{ $p }}" @selected(request('prioridad') == $p)>{{ $p }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i> Filtrar</button>
            <a href="{{ route('fallas.index') }}" class="btn btn-sm btn-outline-secondary">Limpiar</a>
        </div>
        <div class="col-auto ms-auto">
            <a href="{{ route('fallas.create') }}" class="btn btn-sm btn-danger">
                <i class="bi bi-plus-circle"></i> Reportar Falla
            </a>
        </div>
    </form>
</div>

{{-- Tabla --}}
<div class="card card-kpi">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Código</th>
                    <th>Equipo</th>
                    <th>Tipo</th>
                    <th>Descripción</th>
                    <th>Prioridad</th>
                    <th>Estado</th>
                    <th>Asignado a</th>
                    <th>Detectado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($fallas as $falla)
                @php $vencida = $falla->estaVencida() @endphp
                <tr class="{{ $vencida ? 'table-danger' : '' }}">
                    <td class="font-monospace">{{ $falla->codigo }}</td>
                    <td>
                        <a href="{{ route('equipos.show', $falla->equipo_id) }}" class="text-decoration-none fw-semibold">
                            {{ $falla->equipo?->nombre }}
                        </a>
                        <div class="text-muted" style="font-size:.75rem">{{ $falla->equipo?->codigo_interno }}</div>
                    </td>
                    <td>{{ str_replace('_',' ',$falla->tipo_falla) }}</td>
                    <td>{{ Str::limit($falla->titulo, 35) }}</td>
                    <td>
                        @php $pcolors = ['CRITICA'=>'danger','ALTA'=>'warning','MEDIA'=>'info','BAJA'=>'success'] @endphp
                        <span class="badge bg-{{ $pcolors[$falla->prioridad] ?? 'secondary' }}">{{ $falla->prioridad }}</span>
                        @if($vencida)<div class="text-danger" style="font-size:.7rem">⚠ Vencida</div>@endif
                    </td>
                    <td>
                        @php $scolors = ['ABIERTA'=>'danger','EN_PROCESO'=>'primary','RESUELTA'=>'success','CERRADA'=>'secondary','CANCELADA'=>'dark'] @endphp
                        <span class="badge bg-{{ $scolors[$falla->estado] ?? 'secondary' }}">
                            {{ str_replace('_',' ',$falla->estado) }}
                        </span>
                    </td>
                    <td>{{ $falla->asignadoA?->nombre ?? '<span class="text-muted">Sin asignar</span>' }}</td>
                    <td>{{ $falla->detectado_en?->format('d/m H:i') }}</td>
                    <td>
                        <a href="{{ route('fallas.show', $falla->id) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-4 text-muted">
                        <i class="bi bi-check-circle fs-2 d-block mb-2 text-success"></i>
                        Sin fallas registradas
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($fallas->hasPages())
    <div class="card-footer d-flex justify-content-between align-items-center">
        <small class="text-muted">Mostrando {{ $fallas->firstItem() }}–{{ $fallas->lastItem() }} de {{ $fallas->total() }}</small>
        {{ $fallas->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
