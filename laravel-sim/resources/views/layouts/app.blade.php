<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIM') — Sistema Integral de Mantenimiento</title>

    {{-- Bootstrap 5 + Icons --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --sim-primary: #1a237e;
            --sim-accent:  #ffd600;
        }
        body { background: #f4f6fb; }
        .sidebar {
            width: 250px; min-height: 100vh;
            background: var(--sim-primary);
            color: #fff; position: fixed; top: 0; left: 0; z-index: 1000;
            display: flex; flex-direction: column;
        }
        .sidebar .brand {
            padding: 1.2rem 1rem; font-size: 1.1rem; font-weight: 700;
            border-bottom: 1px solid rgba(255,255,255,.15);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,.8); padding: .55rem 1rem;
            border-radius: .375rem; margin: .1rem .5rem; transition: .2s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,.15); color: #fff;
        }
        .sidebar .nav-link i { width: 1.4rem; }
        .main-content { margin-left: 250px; min-height: 100vh; }
        .topbar {
            background: #fff; border-bottom: 1px solid #e0e0e0;
            padding: .75rem 1.5rem; display: flex;
            align-items: center; justify-content: space-between;
        }
        .badge-critica { background: #b71c1c; }
        .badge-alta    { background: #e53935; }
        .badge-media   { background: #f57c00; }
        .badge-baja    { background: #388e3c; }
        .card-kpi { border: none; border-radius: .75rem; box-shadow: 0 2px 8px rgba(0,0,0,.07); }
        @yield('styles')
    </style>
</head>
<body>

{{-- ── Sidebar ──────────────────────────────────────────────────────────── --}}
<nav class="sidebar">
    <div class="brand">
        <i class="bi bi-gear-wide-connected text-warning me-2"></i> SIM Minería
    </div>
    <ul class="nav flex-column py-2 flex-grow-1">
        <li class="nav-item">
            <a href="{{ route('dashboard') }}" class="nav-link @active('dashboard')">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('equipos.index') }}" class="nav-link @active('equipos.*')">
                <i class="bi bi-truck"></i> Equipos
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('fallas.index') }}" class="nav-link @active('fallas.*')">
                <i class="bi bi-exclamation-triangle"></i> Fallas
                @php $fallasPend = \App\Models\ReporteFalla::where('estado','ABIERTA')->count() @endphp
                @if($fallasPend > 0)
                    <span class="badge bg-danger ms-1">{{ $fallasPend }}</span>
                @endif
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('ordenes.kanban') }}" class="nav-link @active('ordenes.*')">
                <i class="bi bi-kanban"></i> Órdenes de Trabajo
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('planes.index') }}" class="nav-link @active('planes.*')">
                <i class="bi bi-calendar-check"></i> Planes Mant.
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('inventario.index') }}" class="nav-link @active('inventario.*')">
                <i class="bi bi-boxes"></i> Inventario
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('combustible.index') }}" class="nav-link @active('combustible.*')">
                <i class="bi bi-fuel-pump"></i> Combustible
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('compras.solicitudes.index') }}" class="nav-link @active('compras.*')">
                <i class="bi bi-cart3"></i> Compras
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('reportes.index') }}" class="nav-link @active('reportes.*')">
                <i class="bi bi-bar-chart-line"></i> Reportes
            </a>
        </li>
        @can('admin')
        <li class="nav-item mt-auto">
            <a href="{{ route('usuarios.index') }}" class="nav-link @active('usuarios.*')">
                <i class="bi bi-people"></i> Usuarios
            </a>
        </li>
        @endcan
    </ul>

    {{-- Usuario logueado --}}
    <div class="p-3 border-top border-secondary">
        <div class="d-flex align-items-center gap-2">
            <div class="rounded-circle bg-warning d-flex align-items-center justify-content-center"
                 style="width:32px;height:32px;font-size:.8rem;font-weight:700;">
                {{ strtoupper(substr(auth()->user()->nombre, 0, 2)) }}
            </div>
            <div class="overflow-hidden">
                <div class="text-white text-truncate" style="font-size:.85rem;font-weight:600;">
                    {{ auth()->user()->nombre }}
                </div>
                <div class="text-white-50" style="font-size:.75rem;">
                    {{ auth()->user()->rol?->nombre }}
                </div>
            </div>
        </div>
        <form action="{{ route('logout') }}" method="POST" class="mt-2">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-light w-100">
                <i class="bi bi-box-arrow-right"></i> Salir
            </button>
        </form>
    </div>
</nav>

{{-- ── Contenido principal ──────────────────────────────────────────────── --}}
<div class="main-content">
    <div class="topbar">
        <h5 class="mb-0 fw-semibold">@yield('page-title', 'Panel')</h5>
        <div class="d-flex align-items-center gap-3">
            @php $notif = auth()->user()->notificacionesSinLeer() @endphp
            <a href="#" class="text-secondary position-relative">
                <i class="bi bi-bell fs-5"></i>
                @if($notif > 0)
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.65rem;">
                        {{ $notif > 99 ? '99+' : $notif }}
                    </span>
                @endif
            </a>
            <span class="text-muted" style="font-size:.85rem;">{{ now()->format('d/m/Y') }}</span>
        </div>
    </div>

    <div class="p-4">
        {{-- Mensajes flash --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-x-circle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
@yield('scripts')
</body>
</html>
