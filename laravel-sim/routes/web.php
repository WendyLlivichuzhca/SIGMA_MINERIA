<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\EquipoController;
use App\Http\Controllers\Web\FallaController;
use App\Http\Controllers\Web\OrdenTrabajoController;
use App\Http\Controllers\Web\InventarioController;
use App\Http\Controllers\Web\CombustibleController;
use App\Http\Controllers\Web\PlanMantenimientoController;
use App\Http\Controllers\Web\ComprasController;
use App\Http\Controllers\Web\ReporteController;
use App\Http\Controllers\Web\UsuarioController;

/*
|--------------------------------------------------------------------------
| SIM — Rutas Web (Panel Blade)
|--------------------------------------------------------------------------
*/

// ── Login / Logout ─────────────────────────────────────────────────────
Route::get ('/',       fn() => redirect()->route('login'));
Route::get ('login',   fn() => view('auth.login'))->name('login')->middleware('guest');
Route::post('login',   [AuthController::class, 'loginWeb'])->name('login.post');
Route::post('logout',  [AuthController::class, 'logoutWeb'])->name('logout');

// ── Panel web protegido ─────────────────────────────────────────────────
Route::middleware(['auth'])->group(function () {

    // Dashboard
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Equipos
    Route::resource('equipos', EquipoController::class);
    Route::patch('equipos/{equipo}/horometro', [EquipoController::class, 'actualizarHorometro'])
        ->name('equipos.horometro');

    // Fallas
    Route::resource('fallas', FallaController::class);
    Route::patch('fallas/{falla}/asignar',  [FallaController::class, 'asignar'])->name('fallas.asignar');
    Route::patch('fallas/{falla}/resolver', [FallaController::class, 'resolver'])->name('fallas.resolver');

    // Órdenes de Trabajo
    Route::resource('ordenes', OrdenTrabajoController::class);
    Route::patch('ordenes/{orden}/iniciar',   [OrdenTrabajoController::class, 'iniciar'])->name('ordenes.iniciar');
    Route::patch('ordenes/{orden}/completar', [OrdenTrabajoController::class, 'completar'])->name('ordenes.completar');
    Route::get ('ordenes/kanban',             [OrdenTrabajoController::class, 'kanban'])->name('ordenes.kanban');

    // Inventario / Repuestos
    Route::resource('inventario', InventarioController::class);
    Route::post('inventario/{repuesto}/ingreso', [InventarioController::class, 'ingreso'])->name('inventario.ingreso');
    Route::post('inventario/{repuesto}/egreso',  [InventarioController::class, 'egreso'])->name('inventario.egreso');
    Route::get ('inventario/alertas',            [InventarioController::class, 'alertas'])->name('inventario.alertas');

    // Combustible
    Route::resource('combustible', CombustibleController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('combustible/resumen', [CombustibleController::class, 'resumen'])->name('combustible.resumen');

    // Planes de Mantenimiento
    Route::resource('planes', PlanMantenimientoController::class);
    Route::post('planes/{plan}/generar-ot', [PlanMantenimientoController::class, 'generarOT'])
        ->name('planes.generar-ot');

    // Compras
    Route::resource('solicitudes-compra', ComprasController::class, ['as' => 'compras.solicitudes']);
    Route::post('solicitudes-compra/{solicitud}/aprobar',   [ComprasController::class, 'aprobar'])->name('compras.aprobar');
    Route::post('solicitudes-compra/{solicitud}/rechazar',  [ComprasController::class, 'rechazar'])->name('compras.rechazar');
    Route::post('solicitudes-compra/{solicitud}/convertir', [ComprasController::class, 'convertirOC'])->name('compras.convertir');
    Route::resource('ordenes-compra', ComprasController::class, ['as' => 'compras.oc'])
        ->only(['index', 'show']);

    // Reportes y KPIs
    Route::prefix('reportes')->name('reportes.')->group(function () {
        Route::get('/',               [ReporteController::class, 'index'])->name('index');
        Route::get('disponibilidad',  [ReporteController::class, 'disponibilidad'])->name('disponibilidad');
        Route::get('kpis',            [ReporteController::class, 'kpis'])->name('kpis');
        Route::get('fallas',          [ReporteController::class, 'fallas'])->name('fallas');
        Route::get('costos',          [ReporteController::class, 'costos'])->name('costos');
        Route::get('combustible',     [ReporteController::class, 'combustible'])->name('combustible');
        Route::get('exportar/{tipo}', [ReporteController::class, 'exportar'])->name('exportar');
    });

    // Usuarios (solo Admin)
    Route::middleware('can:admin')->group(function () {
        Route::resource('usuarios', UsuarioController::class);
        Route::patch('usuarios/{usuario}/toggle-activo', [UsuarioController::class, 'toggleActivo'])
            ->name('usuarios.toggle');
    });
});
