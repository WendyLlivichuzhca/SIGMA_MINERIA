@extends('layouts.app')
@section('title', 'Órdenes de Trabajo')
@section('page-title', 'Órdenes de Trabajo — Kanban')

@section('styles')
<style>
    .kanban-col { min-height: 400px; }
    .ot-card {
        border-left: 4px solid #ccc;
        border-radius: .5rem; cursor: pointer;
        transition: box-shadow .2s;
    }
    .ot-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,.12); }
    .ot-card.CRITICA { border-left-color: #b71c1c; }
    .ot-card.ALTA    { border-left-color: #e53935; }
    .ot-card.MEDIA   { border-left-color: #f57c00; }
    .ot-card.BAJA    { border-left-color: #388e3c; }
</style>
@endsection

@section('content')

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="d-flex gap-2">
        <a href="{{ route('ordenes.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-list-ul"></i> Vista lista
        </a>
    </div>
    @can('admin')
    <a href="{{ route('ordenes.create') }}" class="btn btn-sm btn-primary">
        <i class="bi bi-plus-circle"></i> Nueva OT
    </a>
    @endcan
</div>

{{-- Kanban board --}}
<div class="row g-3">
    @foreach([
        'PENDIENTE'   => ['label'=>'Pendiente',   'color'=>'secondary', 'icon'=>'clock'],
        'EN_PROCESO'  => ['label'=>'En Proceso',  'color'=>'primary',   'icon'=>'play-circle'],
        'COMPLETADA'  => ['label'=>'Completada',  'color'=>'success',   'icon'=>'check-circle'],
        'CANCELADA'   => ['label'=>'Cancelada',   'color'=>'danger',    'icon'=>'x-circle'],
    ] as $estado => $meta)
    <div class="col-md-3">
        <div class="card card-kpi h-100">
            <div class="card-header bg-{{ $meta['color'] }} bg-opacity-10 border-bottom d-flex align-items-center justify-content-between">
                <span class="fw-semibold text-{{ $meta['color'] }}">
                    <i class="bi bi-{{ $meta['icon'] }} me-1"></i>{{ $meta['label'] }}
                </span>
                <span class="badge bg-{{ $meta['color'] }}">{{ $ordenes[$estado]->count() }}</span>
            </div>
            <div class="kanban-col p-2 d-flex flex-column gap-2">
                @forelse($ordenes[$estado] as $ot)
                <div class="ot-card bg-white p-2 shadow-sm {{ $ot->prioridad }}"
                     onclick="location.href='{{ route('ordenes.show', $ot->id) }}'">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="font-monospace text-muted" style="font-size:.75rem">{{ $ot->codigo }}</span>
                        @php $pcolors = ['CRITICA'=>'danger','ALTA'=>'warning','MEDIA'=>'info','BAJA'=>'success'] @endphp
                        <span class="badge bg-{{ $pcolors[$ot->prioridad] ?? 'secondary' }}" style="font-size:.65rem">{{ $ot->prioridad }}</span>
                    </div>
                    <div class="fw-semibold mt-1" style="font-size:.9rem">{{ Str::limit($ot->titulo, 40) }}</div>
                    <div class="text-muted" style="font-size:.8rem">
                        <i class="bi bi-truck me-1"></i>{{ $ot->equipo?->nombre }}
                    </div>
                    @if($ot->asignadoA)
                    <div class="text-muted" style="font-size:.75rem">
                        <i class="bi bi-person me-1"></i>{{ $ot->asignadoA->nombre }}
                    </div>
                    @endif
                    @if($ot->porcentajeChecklist() !== null && $ot->porcentajeChecklist() > 0)
                    <div class="mt-1">
                        <div class="progress" style="height:3px">
                            <div class="progress-bar bg-success" style="width:{{ $ot->porcentajeChecklist() }}%"></div>
                        </div>
                        <span style="font-size:.7rem" class="text-muted">{{ $ot->porcentajeChecklist() }}% checklist</span>
                    </div>
                    @endif
                </div>
                @empty
                <div class="text-center text-muted py-4" style="font-size:.85rem">
                    <i class="bi bi-inbox fs-3 d-block mb-1"></i>Sin órdenes
                </div>
                @endforelse
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection
