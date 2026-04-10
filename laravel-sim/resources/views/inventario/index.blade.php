@extends('layouts.app')
@section('title', 'Inventario')
@section('page-title', 'Inventario de Repuestos')

@section('content')

{{-- KPI Cards --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="card card-kpi p-3 text-center">
            <h4 class="fw-bold text-primary mb-0">{{ $stats['total'] }}</h4>
            <small class="text-muted">Total repuestos</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-kpi p-3 text-center">
            <h4 class="fw-bold text-success mb-0">{{ $stats['normal'] }}</h4>
            <small class="text-muted">Stock normal</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-kpi p-3 text-center">
            <h4 class="fw-bold text-warning mb-0">{{ $stats['bajo'] }}</h4>
            <small class="text-muted">Bajo mínimo</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-kpi p-3 text-center">
            <h4 class="fw-bold text-danger mb-0">{{ $stats['agotado'] }}</h4>
            <small class="text-muted">Agotados</small>
        </div>
    </div>
</div>

{{-- Filtros --}}
<div class="card card-kpi mb-3 p-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <input type="text" name="buscar" class="form-control form-control-sm"
                   placeholder="Nombre, N° parte, código..." value="{{ request('buscar') }}">
        </div>
        <div class="col-md-2">
            <select name="estado_stock" class="form-select form-select-sm">
                <option value="">Stock</option>
                <option value="agotado"  @selected(request('estado_stock')=='agotado')>Agotado</option>
                <option value="critico"  @selected(request('estado_stock')=='critico')>Crítico</option>
                <option value="bajo"     @selected(request('estado_stock')=='bajo')>Bajo mínimo</option>
                <option value="normal"   @selected(request('estado_stock')=='normal')>Normal</option>
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i> Filtrar</button>
            <a href="{{ route('inventario.index') }}" class="btn btn-sm btn-outline-secondary">Limpiar</a>
        </div>
        @can('admin')
        <div class="col-auto ms-auto">
            <a href="{{ route('inventario.create') }}" class="btn btn-sm btn-success">
                <i class="bi bi-plus-circle"></i> Nuevo Repuesto
            </a>
        </div>
        @endcan
    </form>
</div>

{{-- Tabla --}}
<div class="card card-kpi">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Código</th>
                    <th>N° Parte</th>
                    <th>Nombre</th>
                    <th>Marca</th>
                    <th>Bodega</th>
                    <th>Stock</th>
                    <th>Mínimo</th>
                    <th>Estado</th>
                    <th>Precio Unit.</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($repuestos as $r)
                <tr class="{{ $r->estadoStock() === 'AGOTADO' ? 'table-danger' : ($r->estadoStock() === 'CRITICO' ? 'table-warning' : '') }}">
                    <td class="font-monospace text-muted">{{ $r->codigo_interno }}</td>
                    <td class="font-monospace">{{ $r->numero_parte }}</td>
                    <td>
                        <div class="fw-semibold">{{ $r->nombre }}</div>
                        <div class="text-muted" style="font-size:.75rem">{{ Str::limit($r->descripcion, 30) }}</div>
                    </td>
                    <td>{{ $r->marca ?? '—' }}</td>
                    <td>{{ $r->bodega?->nombre ?? '—' }}</td>
                    <td>
                        <span class="fw-bold">{{ $r->stock_actual }}</span>
                        <span class="text-muted ms-1">{{ $r->unidad_medida }}</span>
                    </td>
                    <td class="text-muted">{{ $r->stock_minimo }}</td>
                    <td>
                        @php $sc = ['NORMAL'=>'success','BAJO'=>'info','CRITICO'=>'warning','AGOTADO'=>'danger'] @endphp
                        <span class="badge bg-{{ $sc[$r->estadoStock()] ?? 'secondary' }}">{{ $r->estadoStock() }}</span>
                    </td>
                    <td>${{ number_format($r->precio_unitario, 2) }}</td>
                    <td>
                        <a href="{{ route('inventario.show', $r->id) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="{{ route('inventario.ingreso', $r->id) }}" class="btn btn-sm btn-outline-success">
                            <i class="bi bi-plus"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="text-center py-4 text-muted">
                        <i class="bi bi-boxes fs-2 d-block mb-2"></i>Sin repuestos registrados
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($repuestos->hasPages())
    <div class="card-footer d-flex justify-content-between align-items-center">
        <small class="text-muted">Mostrando {{ $repuestos->firstItem() }}–{{ $repuestos->lastItem() }} de {{ $repuestos->total() }}</small>
        {{ $repuestos->withQueryString()->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
