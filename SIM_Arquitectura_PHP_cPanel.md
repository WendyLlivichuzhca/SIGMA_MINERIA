# SIM – Sistema Integral de Mantenimiento
## Arquitectura Técnica PHP + Laravel para cPanel
**Versión:** 1.0 | **Fecha:** Abril 2026 | **DB:** MariaDB (corporat_sigma_db)

---

## ✅ ¿Es posible con PHP en cPanel? SÍ, 100%

Tu base de datos ya tiene la tabla `personal_access_tokens`, que es exactamente la migración de **Laravel Sanctum** (autenticación API). Esto significa que el proyecto está diseñado para Laravel desde el inicio.

### Por qué Laravel es la elección correcta para SIM:
- **Funciona perfecto en cPanel** con hosting compartido o VPS
- **Eloquent ORM** conecta directamente con tu esquema MariaDB sin reescribir nada
- **Laravel Sanctum** ya está previsto en tu DB para autenticación de la app móvil
- **Laravel Queues** para envío de notificaciones y alertas asíncronas
- **Laravel Storage** para PDFs, fotos de fallas y documentos técnicos
- **Laravel Scheduler** para calcular KPIs diarios automáticamente

---

## Stack Tecnológico

```
Frontend Web → Blade + Alpine.js + Tailwind CSS
Backend API  → Laravel 11 + Sanctum (REST API para app Android)
Base de datos → MariaDB 10.11 (ya instalada en cPanel)
Autenticación → Laravel Sanctum (API tokens)
Notificaciones → Laravel Notifications (email/base de datos)
Archivos/PDFs → Laravel Storage (local + S3 futuro)
Tareas cron  → Laravel Scheduler (en cPanel cron jobs)
```

---

## Estructura del Proyecto Laravel

```
sim-app/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/LoginController.php
│   │   │   ├── EquipoController.php
│   │   │   ├── ReporteFallaController.php
│   │   │   ├── OrdenTrabajoController.php
│   │   │   ├── PlanMantenimientoController.php
│   │   │   ├── InventarioController.php
│   │   │   ├── CombustibleController.php
│   │   │   ├── ReporteDiarioController.php
│   │   │   ├── CompraController.php
│   │   │   ├── NeumaticoController.php
│   │   │   ├── DashboardController.php
│   │   │   └── DocumentoController.php
│   │   └── Requests/  (validaciones de formularios)
│   ├── Models/
│   │   ├── Usuario.php
│   │   ├── Equipo.php
│   │   ├── ReporteFalla.php
│   │   ├── OrdenTrabajo.php
│   │   ├── PlanMantenimiento.php
│   │   ├── Repuesto.php
│   │   ├── Inventario.php
│   │   ├── MovimientoInventario.php
│   │   ├── RegistroCombustible.php
│   │   ├── ReporteDiario.php
│   │   └── ... (un modelo por tabla)
│   └── Services/
│       ├── KpiService.php        (calcula disponibilidad, MTBF, MTTR)
│       ├── AlertaService.php     (genera notificaciones automáticas)
│       └── SincronizacionService.php
├── routes/
│   ├── web.php    (panel web - autenticación por sesión)
│   └── api.php    (API para app Android - autenticación Sanctum)
├── resources/views/  (vistas Blade del panel web)
└── public/           (← Esta carpeta va en public_html de cPanel)
```

---

## Configuración en cPanel

### Paso 1: Subir el proyecto
```
Tu hosting cPanel tiene esta estructura:
public_html/          ← Lo que ve internet
sim/                  ← Carpeta del proyecto Laravel (FUERA de public_html)
  ├── app/
  ├── config/
  ├── ...
  └── public/         ← Symlink o copia a public_html/
```

### Paso 2: Archivo .env (configuración)
```env
APP_NAME="SIM - Sistema Integral de Mantenimiento"
APP_ENV=production
APP_URL=https://tudominio.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=corporat_sigma_db
DB_USERNAME=tu_usuario_cpanel
DB_PASSWORD=tu_password

MAIL_MAILER=smtp
MAIL_HOST=mail.tudominio.com
MAIL_PORT=465
MAIL_USERNAME=notificaciones@tudominio.com
MAIL_PASSWORD=tu_password_correo
MAIL_ENCRYPTION=ssl

FILESYSTEM_DISK=local
```

### Paso 3: Cron Job en cPanel
```
* * * * * php /home/tuusuario/sim/artisan schedule:run >> /dev/null 2>&1
```
Este cron ejecuta automáticamente:
- Cálculo de KPIs diarios
- Alertas de mantenimiento próximo
- Alertas de stock bajo
- Notificaciones de OT vencidas

---

## Modelos Eloquent (conectan con tu DB)

### Equipo.php
```php
class Equipo extends Model {
    protected $table = 'equipos';
    protected $fillable = ['codigo_interno', 'nombre', 'categoria_id',
                           'estado', 'criticidad', 'horometro_actual', ...];

    public function categoria() { return $this->belongsTo(CategoriaEquipo::class); }
    public function fallas() { return $this->hasMany(ReporteFalla::class); }
    public function ordenesTrabajo() { return $this->hasMany(OrdenTrabajo::class); }
    public function planesMantenimiento() { return $this->hasMany(PlanMantenimiento::class); }
    public function registrosCombustible() { return $this->hasMany(RegistroCombustible::class); }

    // Calcular horas hasta próximo mantenimiento
    public function horasHastaMantenimiento() {
        return $this->horometro_ultimo_servicio + $this->intervalo_mantenimiento_horas - $this->horometro_actual;
    }
}
```

### ReporteFalla.php
```php
class ReporteFalla extends Model {
    protected $table = 'reportes_fallas';

    public function equipo() { return $this->belongsTo(Equipo::class); }
    public function reportadoPor() { return $this->belongsTo(Usuario::class, 'reportado_por_id'); }
    public function ordenTrabajo() { return $this->hasOne(OrdenTrabajo::class, 'reporte_falla_id'); }

    // Scope para fallas activas
    public function scopeActivas($query) {
        return $query->whereIn('estado', ['ABIERTA', 'EN_PROCESO']);
    }
    public function scopeCriticas($query) {
        return $query->where('prioridad', 'CRITICA');
    }
}
```

---

## API REST para App Android

### routes/api.php
```php
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    // Equipos
    Route::get('/equipos', [EquipoController::class, 'index']);
    Route::get('/equipos/{id}', [EquipoController::class, 'show']);

    // Fallas
    Route::get('/fallas', [ReporteFallaController::class, 'index']);
    Route::post('/fallas', [ReporteFallaController::class, 'store']);
    Route::patch('/fallas/{id}', [ReporteFallaController::class, 'update']);

    // Partes diarios
    Route::post('/partes-diarios', [ReporteDiarioController::class, 'store']);

    // Órdenes de trabajo
    Route::get('/ordenes-trabajo', [OrdenTrabajoController::class, 'index']);
    Route::patch('/ordenes-trabajo/{id}/completar', [OrdenTrabajoController::class, 'completar']);

    // Combustible
    Route::post('/combustible', [CombustibleController::class, 'store']);

    // Inventario
    Route::get('/repuestos/buscar', [InventarioController::class, 'buscar']);

    // Sincronización offline-first
    Route::post('/sync', [SincronizacionController::class, 'procesar']);

    // Notificaciones
    Route::get('/notificaciones', [NotificacionController::class, 'index']);
    Route::patch('/notificaciones/{id}/leer', [NotificacionController::class, 'marcarLeida']);
});
```

---

## Servicio de KPIs (KpiService.php)

```php
class KpiService {
    public function calcularDisponibilidad(Equipo $equipo, $fechaInicio, $fechaFin) {
        $horasTotal = Carbon::parse($fechaInicio)->diffInHours($fechaFin);
        $horasInactividad = OrdenTrabajo::where('equipo_id', $equipo->id)
            ->whereBetween('iniciado_en', [$fechaInicio, $fechaFin])
            ->sum('horas_inactividad');
        return round((($horasTotal - $horasInactividad) / $horasTotal) * 100, 2);
    }

    public function calcularMTBF(Equipo $equipo) {
        // Tiempo medio entre fallas (horas)
        $fallas = ReporteFalla::where('equipo_id', $equipo->id)
            ->where('estado', 'RESUELTA')->orderBy('detectado_en')->get();
        // Cálculo estadístico...
        return $mtbf;
    }

    public function calcularMTTR(Equipo $equipo) {
        // Tiempo medio de reparación
        return OrdenTrabajo::where('equipo_id', $equipo->id)
            ->where('estado', 'COMPLETADA')
            ->avg('horas_reales');
    }

    public function guardarKpiDiario() {
        // Se llama desde el scheduler diariamente
        Equipo::all()->each(function($equipo) {
            KpiDiario::create([
                'fecha' => today(),
                'equipo_id' => $equipo->id,
                'disponibilidad' => $this->calcularDisponibilidad($equipo, today()->startOfDay(), now()),
                'mtbf' => $this->calcularMTBF($equipo),
                'mttr' => $this->calcularMTTR($equipo),
                // ...
            ]);
        });
    }
}
```

---

## Alertas Automáticas

```php
// En app/Console/Kernel.php (cron scheduler)
protected function schedule(Schedule $schedule) {
    // Calcular KPIs diariamente a medianoche
    $schedule->call(fn() => app(KpiService::class)->guardarKpiDiario())
             ->dailyAt('00:01');

    // Verificar mantenimientos próximos cada hora
    $schedule->call(function () {
        Equipo::all()->each(function ($equipo) {
            $horasRestantes = $equipo->horasHastaMantenimiento();
            if ($horasRestantes <= config('sim.dias_aviso_preventivo') * 8) {
                // Crear notificación para supervisores
                Notificacion::create([
                    'usuario_id' => ...,
                    'tipo' => 'PREVENTIVO_PROXIMO',
                    'titulo' => "Mantenimiento próximo: {$equipo->nombre}",
                    'mensaje' => "Quedan {$horasRestantes}h para el próximo mantenimiento",
                ]);
            }
        });
    })->hourly();

    // Alertas de stock bajo cada 4 horas
    $schedule->call(function () {
        Repuesto::whereRaw('stock_actual <= stock_minimo')->each(function ($repuesto) {
            // Crear solicitud de compra automática si es crítico
            if ($repuesto->critico) {
                // Notificar a compras
            }
        });
    })->everyFourHours();
}
```

---

## Sincronización Offline-First (API Android)

```php
// POST /api/sync
class SincronizacionController {
    public function procesar(Request $request) {
        $pendientes = $request->input('registros', []);
        $resultados = [];

        DB::transaction(function () use ($pendientes, &$resultados) {
            foreach ($pendientes as $registro) {
                try {
                    match($registro['tabla']) {
                        'reportes_fallas'    => $this->procesarFalla($registro),
                        'reportes_diarios'   => $this->procesarParteDiario($registro),
                        'registros_combustible' => $this->procesarCombustible($registro),
                        'ordenes_trabajo'    => $this->procesarOrdenTrabajo($registro),
                    };
                    $resultados[] = ['id' => $registro['id_local'], 'status' => 'ok'];
                } catch (\Exception $e) {
                    $resultados[] = ['id' => $registro['id_local'], 'status' => 'error', 'msg' => $e->getMessage()];
                }
            }
        });

        return response()->json(['resultados' => $resultados]);
    }
}
```

---

## Dashboard en Blade (Panel Web)

```php
// DashboardController.php
public function index() {
    return view('dashboard', [
        'disponibilidadPromedio' => KpiDiario::latest()->avg('disponibilidad'),
        'otAbiertas' => OrdenTrabajo::whereIn('estado', ['PENDIENTE', 'EN_PROCESO'])->count(),
        'otCriticas' => OrdenTrabajo::where('prioridad', 'CRITICA')->where('estado', '!=', 'COMPLETADA')->count(),
        'fallasActivas' => ReporteFalla::activas()->count(),
        'stockBajo' => Repuesto::whereRaw('stock_actual <= stock_minimo')->count(),
        'ultimasFallas' => ReporteFalla::with(['equipo', 'reportadoPor'])->latest()->take(5)->get(),
        'alertas' => Notificacion::where('leido', false)->orderBy('creado_en', 'desc')->take(10)->get(),
    ]);
}
```

---

## Roadmap de Desarrollo

### Fase 1 – MVP (30-45 días)
- ✅ Setup Laravel en cPanel
- ✅ Conectar con tu DB existente (ya tienes el schema completo)
- ✅ Login y roles (Admin, Supervisor, Operador, Mecánico, Bodeguero)
- ✅ CRUD Equipos
- ✅ Registro de fallas + asignación
- ✅ Órdenes de trabajo básicas
- ✅ API REST para Android (Sanctum ya previsto)
- ✅ Dashboard con KPIs básicos

### Fase 2 – Operativo (30-45 días más)
- Planes preventivos + alertas automáticas
- Control de combustible con detección sobreconsumo
- Inventario + alertas de stock
- Partes diarios desde Android
- Gestión de compras y solicitudes
- Notificaciones por email

### Fase 3 – Escalamiento
- Neumáticos con control por posición
- Reportes exportables PDF/Excel
- Base de conocimientos (manuales PDF)
- Analítica avanzada con gráficos históricos
- Integración WhatsApp para alertas

---

## Ventajas de tu base de datos actual

Tu schema está muy bien diseñado. Algunas observaciones:

| Tabla | Uso | Estado |
|-------|-----|--------|
| `equipos` | Activos + horómetro | ✅ Completo |
| `reportes_fallas` | Registro fallas | ✅ Completo |
| `ordenes_trabajo` | OT con costos | ✅ Completo |
| `planes_mantenimiento` | Preventivo | ✅ Completo |
| `inventario` + `movimientos_inventario` | Kardex con trigger | ✅ Excelente |
| `registros_combustible` | Con variación | ✅ Completo |
| `sincronizacion_pendiente` | Offline-first | ✅ Ya previsto |
| `kpi_diarios` | Métricas | ✅ Ya previsto |
| `notificaciones` | Alertas | ✅ Completo |
| `personal_access_tokens` | Sanctum API | ✅ Ya migrado |

**El trigger `trg_inventario_after_insert_update`** que tienes en `movimientos_inventario` es excelente, actualiza automáticamente el stock al insertar movimientos.

---

## Notas finales para el desarrollador

1. **PHP mínimo requerido:** PHP 8.2+ (verifica en cPanel → Software → PHP versión)
2. **Laravel version:** Laravel 11.x
3. **Composer:** Disponible en cPanel → Terminal o SSH
4. **La tabla `usuarios` usa `nombre_usuario` como login**, no email (ajustar en AuthController)
5. **MariaDB 10.11** es 100% compatible con Laravel Eloquent
6. **El campo `sincronizado`** en varias tablas es clave para el modo offline-first Android
7. **Las fotos** se guardan como rutas en la DB – usar `storage/app/public/fotos/` en Laravel

---

*Documento generado para SIM – Sistema Integral de Mantenimiento*
*Base de datos: corporat_sigma_db | Hosting: cPanel + MariaDB | Stack: Laravel 11 + PHP 8.2*
