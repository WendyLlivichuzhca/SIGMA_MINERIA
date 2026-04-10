<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Api\EquipoApiController;
use App\Http\Controllers\Api\FallaApiController;
use App\Http\Controllers\Api\OrdenTrabajoApiController;
use App\Http\Controllers\Api\InventarioApiController;
use App\Http\Controllers\Api\CombustibleApiController;
use App\Http\Controllers\Api\ReporteDiarioApiController;
use App\Http\Controllers\Api\SincronizacionApiController;
use App\Http\Controllers\Api\DashboardApiController;
use App\Http\Controllers\Api\NotificacionApiController;
use App\Http\Controllers\Api\PlanMantenimientoApiController;

/*
|--------------------------------------------------------------------------
| SIM — Rutas API para Flutter (Laravel Sanctum)
|--------------------------------------------------------------------------
| Todas las rutas protegidas requieren el header:
|   Authorization: Bearer {token}
|
| El token se obtiene en POST /api/auth/login
*/

// ── Autenticación (pública) ──────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('login',  [AuthController::class, 'loginApi']);
});

// ── Rutas protegidas con Sanctum ─────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // ── Perfil / Sesión ──────────────────────────────────────────────────
    Route::get ('auth/me',     [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logoutApi']);

    // ── Dashboard / Home ─────────────────────────────────────────────────
    Route::prefix('dashboard')->group(function () {
        Route::get('/',               [DashboardApiController::class, 'index']);
        Route::get('kpis-historicos', [DashboardApiController::class, 'kpisHistoricos']);
        Route::get('equipos-criticos',[DashboardApiController::class, 'equiposCriticos']);
    });

    // ── Sincronización Offline-First ──────────────────────────────────────
    Route::prefix('sync')->group(function () {
        Route::get ('status', [SincronizacionApiController::class, 'status']);
        Route::post('push',   [SincronizacionApiController::class, 'push']);
        Route::get ('pull',   [SincronizacionApiController::class, 'pull']);
    });

    // ── Equipos ───────────────────────────────────────────────────────────
    Route::prefix('equipos')->group(function () {
        Route::get ('/',                          [EquipoApiController::class, 'index']);
        Route::get ('/{id}',                      [EquipoApiController::class, 'show']);
        Route::put ('/{id}/horometro',            [EquipoApiController::class, 'actualizarHorometro']);
    });

    // ── Fallas ────────────────────────────────────────────────────────────
    Route::prefix('fallas')->group(function () {
        Route::get ('/',       [FallaApiController::class, 'index']);
        Route::post('/',       [FallaApiController::class, 'store']);
        Route::get ('/{id}',   [FallaApiController::class, 'show']);
        Route::patch('/{id}',  [FallaApiController::class, 'update']);
    });

    // ── Órdenes de Trabajo ────────────────────────────────────────────────
    Route::prefix('ordenes-trabajo')->group(function () {
        Route::get ('/',                              [OrdenTrabajoApiController::class, 'index']);
        Route::get ('/{id}',                          [OrdenTrabajoApiController::class, 'show']);
        Route::patch('/{id}/iniciar',                 [OrdenTrabajoApiController::class, 'iniciar']);
        Route::patch('/{id}/completar',               [OrdenTrabajoApiController::class, 'completar']);
        Route::post ('/{id}/materiales',              [OrdenTrabajoApiController::class, 'agregarMaterial']);
        Route::patch('/{id}/checklist/{itemId}',      [OrdenTrabajoApiController::class, 'completarChecklist']);
    });

    // ── Inventario / Repuestos ────────────────────────────────────────────
    Route::prefix('inventario')->group(function () {
        Route::get ('repuestos',              [InventarioApiController::class, 'repuestos']);
        Route::get ('repuestos/{id}',         [InventarioApiController::class, 'showRepuesto']);
        Route::post('repuestos/{id}/egreso',  [InventarioApiController::class, 'registrarEgreso']);
        Route::post('repuestos/{id}/ingreso', [InventarioApiController::class, 'registrarIngreso']);
        Route::get ('alertas',                [InventarioApiController::class, 'alertasStock']);
        Route::get ('bodegas',                [InventarioApiController::class, 'bodegas']);
    });

    // ── Combustible ───────────────────────────────────────────────────────
    Route::prefix('combustible')->group(function () {
        Route::get ('/',               [CombustibleApiController::class, 'index']);
        Route::post('/',               [CombustibleApiController::class, 'store']);
        Route::get ('resumen',         [CombustibleApiController::class, 'resumen']);
        Route::get ('equipo/{id}',     [CombustibleApiController::class, 'porEquipo']);
    });

    // ── Reportes Diarios (Partes) ─────────────────────────────────────────
    Route::prefix('reportes-diarios')->group(function () {
        Route::get ('/',                        [ReporteDiarioApiController::class, 'index']);
        Route::post('/',                        [ReporteDiarioApiController::class, 'store']);
        Route::get ('/{id}',                    [ReporteDiarioApiController::class, 'show']);
        Route::get ('/disponibilidad/{equipoId}',[ReporteDiarioApiController::class, 'disponibilidad']);
    });

    // ── Planes de Mantenimiento ───────────────────────────────────────────
    Route::prefix('planes-mantenimiento')->group(function () {
        Route::get ('/',               [PlanMantenimientoApiController::class, 'index']);
        Route::get ('/proximos',       [PlanMantenimientoApiController::class, 'proximos']);
        Route::get ('/{id}',           [PlanMantenimientoApiController::class, 'show']);
        Route::post('/{id}/generar-ot',[PlanMantenimientoApiController::class, 'generarOT']);
    });

    // ── Notificaciones ────────────────────────────────────────────────────
    Route::prefix('notificaciones')->group(function () {
        Route::get ('/',              [NotificacionApiController::class, 'index']);
        Route::patch('/{id}/leer',    [NotificacionApiController::class, 'marcarLeida']);
        Route::patch('/leer-todas',   [NotificacionApiController::class, 'marcarTodasLeidas']);
    });
});
