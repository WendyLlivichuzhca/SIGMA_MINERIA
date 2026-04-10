<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\AssetController;
use App\Http\Controllers\Api\DailyLogController;
use App\Http\Controllers\Api\FailureReportController;
use App\Http\Controllers\Api\WorkOrderController;
use App\Http\Controllers\Api\MaintenancePlanController;
use App\Http\Controllers\Api\FuelController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\TireController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\ReportController;

/*
|--------------------------------------------------------------------------
| SIM – Sistema Integral de Mantenimiento | API Routes
|--------------------------------------------------------------------------
*/

// ── Rutas públicas (sin autenticación) ─────────────────────────────────────
Route::post('/auth/login', [AuthController::class, 'login']);

// ── Rutas protegidas (requieren token Sanctum) ─────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // AUTH
    Route::prefix('auth')->group(function () {
        Route::post('/logout',          [AuthController::class, 'logout']);
        Route::get('/me',               [AuthController::class, 'me']);
        Route::put('/me',               [AuthController::class, 'updateProfile']);
    });

    // USUARIOS
    Route::apiResource('users', UserController::class);

    // ACTIVOS Y EQUIPOS
    Route::prefix('assets')->group(function () {
        Route::get('/categories',               [AssetController::class, 'categories']);
        Route::put('/{asset}/horometer',        [AssetController::class, 'updateHorometer']);
    });
    Route::apiResource('assets', AssetController::class);

    // PARTES DIARIOS
    Route::apiResource('daily-logs', DailyLogController::class);

    // REGISTRO DE FALLAS
    Route::apiResource('failures', FailureReportController::class);

    // ÓRDENES DE TRABAJO
    Route::prefix('work-orders')->group(function () {
        Route::post('/{workOrder}/materials',           [WorkOrderController::class, 'addMaterial']);
        Route::post('/{workOrder}/checklist',           [WorkOrderController::class, 'addChecklist']);
        Route::put('/{workOrder}/checklist/{checklistId}', [WorkOrderController::class, 'toggleChecklist']);
    });
    Route::apiResource('work-orders', WorkOrderController::class);

    // PLANES DE MANTENIMIENTO PREVENTIVO
    Route::post('/maintenance-plans/{maintenancePlan}/generate-ot', [MaintenancePlanController::class, 'generateWorkOrder']);
    Route::apiResource('maintenance-plans', MaintenancePlanController::class);

    // COMBUSTIBLE
    Route::get('/fuel/summary',         [FuelController::class, 'summary']);
    Route::apiResource('fuel',          FuelController::class)->except(['update', 'destroy']);

    // INVENTARIO / REPUESTOS
    Route::prefix('inventory')->group(function () {
        Route::get('/low-stock',                        [InventoryController::class, 'lowStockAlert']);
        Route::post('/{sparePart}/add-stock',           [InventoryController::class, 'addStock']);
        Route::get('/{sparePart}/movements',            [InventoryController::class, 'movements']);
    });
    Route::apiResource('inventory', InventoryController::class)->parameters(['inventory' => 'sparePart']);

    // COMPRAS Y PROVEEDORES
    Route::prefix('purchases')->group(function () {
        // Solicitudes de compra
        Route::get('/requests',                         [PurchaseController::class, 'requests']);
        Route::post('/requests',                        [PurchaseController::class, 'createRequest']);
        Route::put('/requests/{purchaseRequest}/approve',[PurchaseController::class, 'approveRequest']);

        // Órdenes de compra
        Route::get('/orders',                           [PurchaseController::class, 'orders']);
        Route::post('/orders',                          [PurchaseController::class, 'createOrder']);
        Route::put('/orders/{purchaseOrder}/receive',   [PurchaseController::class, 'receiveOrder']);

        // Proveedores
        Route::get('/suppliers',                        [PurchaseController::class, 'suppliers']);
        Route::post('/suppliers',                       [PurchaseController::class, 'storeSupplier']);
    });

    // NEUMÁTICOS
    Route::prefix('tires')->group(function () {
        Route::post('/{tire}/assign',                   [TireController::class, 'assignToAsset']);
        Route::post('/{tire}/remove',                   [TireController::class, 'removeFromAsset']);
    });
    Route::apiResource('tires', TireController::class)->except(['update', 'destroy']);

    // NOTIFICACIONES
    Route::prefix('notifications')->group(function () {
        Route::get('/',                                 [NotificationController::class, 'index']);
        Route::get('/unread-count',                     [NotificationController::class, 'unreadCount']);
        Route::put('/mark-all-read',                    [NotificationController::class, 'markAllRead']);
        Route::put('/{notification}/read',              [NotificationController::class, 'markRead']);
    });

    // BASE DE CONOCIMIENTOS / DOCUMENTOS
    Route::apiResource('documents', DocumentController::class)->except(['update']);

    // REPORTES Y ANALÍTICA
    Route::prefix('reports')->group(function () {
        Route::get('/dashboard',                        [ReportController::class, 'dashboard']);
        Route::get('/fuel',                             [ReportController::class, 'fuelReport']);
        Route::get('/maintenance',                      [ReportController::class, 'maintenanceReport']);
        Route::get('/inventory',                        [ReportController::class, 'inventoryReport']);
    });

    // CATÁLOGOS / MAESTROS
    Route::get('/locations', fn() => \App\Models\Location::where('is_active', true)->get());
    Route::get('/roles',     fn() => \App\Models\Role::all());
    Route::get('/warehouses',fn() => \App\Models\Warehouse::where('is_active', true)->get());
});
