<?php
// ═══════════════════════════════════════════════════════
// ARCHIVO: Modelos auxiliares de SIM
// Cada modelo va en su propio archivo en producción.
// Aquí están agrupados para referencia rápida.
// ═══════════════════════════════════════════════════════

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// ─────────────────────────────────────────────────────────
class Rol extends Model
{
    protected $table = 'roles';
    public $timestamps = false;
    protected $fillable = ['nombre', 'descripcion'];

    public function usuarios() { return $this->hasMany(Usuario::class, 'rol_id'); }
}

// ─────────────────────────────────────────────────────────
class CategoriaEquipo extends Model
{
    protected $table = 'categorias_equipos';
    public $timestamps = false;
    protected $fillable = ['nombre'];

    public function equipos() { return $this->hasMany(Equipo::class, 'categoria_id'); }
}

// ─────────────────────────────────────────────────────────
class Ubicacion extends Model
{
    protected $table = 'ubicaciones';
    public $timestamps = false;
    protected $fillable = ['nombre', 'codigo', 'tipo', 'descripcion', 'activo'];
    protected $casts = ['activo' => 'boolean'];

    public function equipos() { return $this->hasMany(Equipo::class, 'ubicacion_id'); }
    public function bodegas() { return $this->hasMany(Bodega::class, 'ubicacion_id'); }
}

// ─────────────────────────────────────────────────────────
class Bodega extends Model
{
    protected $table = 'bodegas';
    public $timestamps = false;
    protected $fillable = ['nombre', 'codigo', 'ubicacion_id', 'responsable_id', 'activo'];
    protected $casts = ['activo' => 'boolean'];

    public function ubicacion() { return $this->belongsTo(Ubicacion::class, 'ubicacion_id'); }
    public function responsable() { return $this->belongsTo(Usuario::class, 'responsable_id'); }
    public function inventarios() { return $this->hasMany(Inventario::class, 'bodega_id'); }
    public function movimientos() { return $this->hasMany(MovimientoInventario::class, 'bodega_id'); }
}

// ─────────────────────────────────────────────────────────
class Inventario extends Model
{
    protected $table = 'inventario';
    public $timestamps = false;
    const UPDATED_AT = 'actualizado_en';
    protected $fillable = ['repuesto_id', 'bodega_id', 'cantidad', 'reservado', 'ubicacion_estante'];

    public function repuesto() { return $this->belongsTo(Repuesto::class, 'repuesto_id'); }
    public function bodega() { return $this->belongsTo(Bodega::class, 'bodega_id'); }

    public function stockDisponible(): float
    {
        return max(0, $this->cantidad - ($this->reservado ?? 0));
    }
}

// ─────────────────────────────────────────────────────────
class MovimientoInventario extends Model
{
    protected $table = 'movimientos_inventario';
    public $timestamps = false;
    const CREATED_AT = 'creado_en';
    protected $fillable = [
        'repuesto_id', 'bodega_id', 'tipo', 'cantidad',
        'costo_unitario', 'costo_total', 'saldo',
        'tipo_referencia', 'referencia_id', 'notas', 'usuario_id', 'sincronizado'
    ];
    protected $casts = ['creado_en' => 'datetime', 'sincronizado' => 'boolean'];

    public function repuesto() { return $this->belongsTo(Repuesto::class, 'repuesto_id'); }
    public function usuario() { return $this->belongsTo(Usuario::class, 'usuario_id'); }
}

// ─────────────────────────────────────────────────────────
class Proveedor extends Model
{
    protected $table = 'proveedores';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';
    protected $fillable = [
        'nombre', 'ruc', 'nombre_contacto', 'telefono', 'email',
        'direccion', 'categoria', 'calificacion', 'activo', 'notas'
    ];
    protected $casts = ['activo' => 'boolean', 'creado_en' => 'datetime'];

    public function repuestos() { return $this->hasMany(Repuesto::class, 'proveedor_id'); }
    public function ordenes() { return $this->hasMany(OrdenCompra::class, 'proveedor_id'); }
}

// ─────────────────────────────────────────────────────────
class SolicitudCompra extends Model
{
    protected $table = 'solicitudes_compra';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';
    protected $fillable = [
        'codigo', 'solicitado_por_id', 'aprobado_por_id', 'actualizado_por_id',
        'orden_trabajo_id', 'estado', 'prioridad', 'notas', 'aprobado_en', 'necesario_para'
    ];
    protected $casts = ['aprobado_en' => 'datetime', 'necesario_para' => 'date'];

    protected static function booted(): void
    {
        static::creating(function ($sc) {
            if (!$sc->codigo) {
                $sc->codigo = 'SC-' . str_pad((static::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function solicitadoPor() { return $this->belongsTo(Usuario::class, 'solicitado_por_id'); }
    public function aprobadoPor() { return $this->belongsTo(Usuario::class, 'aprobado_por_id'); }
    public function ordenTrabajo() { return $this->belongsTo(OrdenTrabajo::class, 'orden_trabajo_id'); }
    public function items() { return $this->hasMany(ItemSolicitudCompra::class, 'solicitud_id'); }
    public function ordenes() { return $this->hasMany(OrdenCompra::class, 'solicitud_id'); }
}

// ─────────────────────────────────────────────────────────
class OrdenCompra extends Model
{
    protected $table = 'ordenes_compra';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';
    protected $fillable = [
        'codigo', 'solicitud_id', 'proveedor_id', 'creado_por_id', 'actualizado_por_id',
        'estado', 'subtotal', 'impuestos', 'total', 'moneda',
        'terminos_pago', 'fecha_entrega', 'recibido_en', 'notas', 'numero_factura'
    ];
    protected $casts = ['fecha_entrega' => 'date', 'recibido_en' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function ($oc) {
            if (!$oc->codigo) {
                $oc->codigo = 'OC-' . str_pad((static::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function proveedor() { return $this->belongsTo(Proveedor::class, 'proveedor_id'); }
    public function solicitud() { return $this->belongsTo(SolicitudCompra::class, 'solicitud_id'); }
    public function items() { return $this->hasMany(ItemOrdenCompra::class, 'orden_id'); }
    public function creadoPor() { return $this->belongsTo(Usuario::class, 'creado_por_id'); }
}

// ─────────────────────────────────────────────────────────
class ReporteDiario extends Model
{
    protected $table = 'reportes_diarios';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';
    protected $fillable = [
        'equipo_id', 'operador_id', 'supervisor_turno_id', 'fecha', 'turno',
        'km_inicio', 'km_fin', 'horometro_inicio', 'horometro_fin',
        'incidentes', 'observaciones', 'fotos', 'sincronizado'
    ];
    protected $casts = [
        'fecha' => 'date',
        'sincronizado' => 'boolean',
        'creado_en' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (ReporteDiario $rd) {
            // Actualizar horómetro del equipo automáticamente
            if ($rd->horometro_fin && $rd->equipo_id) {
                Equipo::where('id', $rd->equipo_id)
                    ->where('horometro_actual', '<', $rd->horometro_fin)
                    ->update(['horometro_actual' => $rd->horometro_fin]);
            }
            // Actualizar odómetro si aplica
            if ($rd->km_fin && $rd->equipo_id) {
                Equipo::where('id', $rd->equipo_id)
                    ->where('odometro_actual', '<', $rd->km_fin)
                    ->update(['odometro_actual' => $rd->km_fin]);
            }
        });
    }

    public function equipo() { return $this->belongsTo(Equipo::class, 'equipo_id'); }
    public function operador() { return $this->belongsTo(Usuario::class, 'operador_id'); }
    public function supervisorTurno() { return $this->belongsTo(Usuario::class, 'supervisor_turno_id'); }

    public function horasOperadas(): float
    {
        return ($this->horometro_fin ?? 0) - ($this->horometro_inicio ?? 0);
    }
    public function kmRecorridos(): float
    {
        return ($this->km_fin ?? 0) - ($this->km_inicio ?? 0);
    }
}

// ─────────────────────────────────────────────────────────
class Notificacion extends Model
{
    protected $table = 'notificaciones';
    public $timestamps = false;
    const CREATED_AT = 'creado_en';
    protected $fillable = [
        'usuario_id', 'tipo', 'titulo', 'mensaje',
        'tipo_referencia', 'referencia_id', 'leido', 'leido_en'
    ];
    protected $casts = ['leido' => 'boolean', 'leido_en' => 'datetime', 'creado_en' => 'datetime'];

    public function usuario() { return $this->belongsTo(Usuario::class, 'usuario_id'); }

    public function marcarLeida(): void
    {
        $this->update(['leido' => true, 'leido_en' => now()]);
    }
}

// ─────────────────────────────────────────────────────────
class KpiDiario extends Model
{
    protected $table = 'kpi_diarios';
    public $timestamps = false;
    const CREATED_AT = 'creado_en';
    protected $fillable = [
        'fecha', 'turno', 'equipo_id', 'disponibilidad', 'mtbf', 'mttr',
        'horas_inactividad', 'horas_productivas', 'combustible_consumido',
        'costo_combustible', 'costo_mantenimiento',
        'ordenes_trabajo_abiertas', 'ordenes_trabajo_cerradas', 'fallas_reportadas'
    ];
    protected $casts = ['fecha' => 'date', 'creado_en' => 'datetime'];

    public function equipo() { return $this->belongsTo(Equipo::class, 'equipo_id'); }
}

// ─────────────────────────────────────────────────────────
class Neumatico extends Model
{
    protected $table = 'neumaticos';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';
    protected $fillable = [
        'numero_serie', 'marca', 'modelo', 'tamaño', 'dot',
        'fecha_compra', 'costo_compra', 'horas_totales', 'km_totales',
        'reencauches', 'estado', 'observaciones'
    ];
    protected $casts = ['fecha_compra' => 'date', 'creado_en' => 'datetime'];

    const ESTADOS = ['DISPONIBLE', 'MONTADO', 'REENCAUCHE', 'DESECHADO'];

    public function asignaciones() { return $this->hasMany(AsignacionNeumatico::class, 'neumatico_id'); }
    public function asignacionActual() {
        return $this->asignaciones()->whereNull('removido_en')->latest('instalado_en')->first();
    }
}

// ─────────────────────────────────────────────────────────
class AsignacionNeumatico extends Model
{
    protected $table = 'asignaciones_neumaticos';
    public $timestamps = false;
    protected $fillable = [
        'neumatico_id', 'equipo_id', 'posicion',
        'instalado_en', 'horometro_instalacion', 'removido_en', 'horometro_remocion', 'sincronizado'
    ];
    protected $casts = ['instalado_en' => 'date', 'removido_en' => 'date', 'sincronizado' => 'boolean'];

    public function neumatico() { return $this->belongsTo(Neumatico::class, 'neumatico_id'); }
    public function equipo() { return $this->belongsTo(Equipo::class, 'equipo_id'); }
    public function kmRecorridos(): float {
        return ($this->horometro_remocion ?? 0) - ($this->horometro_instalacion ?? 0);
    }
}

// ─────────────────────────────────────────────────────────
class Documento extends Model
{
    protected $table = 'documentos';
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';
    protected $fillable = [
        'titulo', 'categoria', 'equipo_id', 'categoria_equipo_id',
        'ruta_archivo', 'nombre_archivo', 'tamano_archivo', 'tipo_mime',
        'descripcion', 'etiquetas', 'subido_por_id'
    ];
    protected $casts = ['creado_en' => 'datetime'];

    public function equipo() { return $this->belongsTo(Equipo::class, 'equipo_id'); }
    public function subidoPor() { return $this->belongsTo(Usuario::class, 'subido_por_id'); }
    public function urlDescarga(): string { return asset('storage/' . $this->ruta_archivo); }
    public function esImagen(): bool { return str_starts_with($this->tipo_mime ?? '', 'image/'); }
    public function esPdf(): bool { return $this->tipo_mime === 'application/pdf'; }
}

// ─────────────────────────────────────────────────────────
class ChecklistOrdenTrabajo extends Model
{
    protected $table = 'checklists_ordenes_trabajo';
    public $timestamps = false;
    protected $fillable = ['orden_trabajo_id', 'tarea', 'completado', 'completado_en', 'notas', 'orden'];
    protected $casts = ['completado' => 'boolean', 'completado_en' => 'datetime'];

    public function ordenTrabajo() { return $this->belongsTo(OrdenTrabajo::class, 'orden_trabajo_id'); }
    public function completar(): void { $this->update(['completado' => true, 'completado_en' => now()]); }
}

// ─────────────────────────────────────────────────────────
class MaterialOrdenTrabajo extends Model
{
    protected $table = 'materiales_ordenes_trabajo';
    public $timestamps = false;
    protected $fillable = ['orden_trabajo_id', 'repuesto_id', 'descripcion', 'cantidad', 'costo_unitario', 'costo_total', 'de_inventario'];
    protected $casts = ['de_inventario' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(function ($m) {
            $m->costo_total = $m->cantidad * $m->costo_unitario;
        });
    }

    public function ordenTrabajo() { return $this->belongsTo(OrdenTrabajo::class, 'orden_trabajo_id'); }
    public function repuesto() { return $this->belongsTo(Repuesto::class, 'repuesto_id'); }
}

// ─────────────────────────────────────────────────────────
class TareaPlanMantenimiento extends Model
{
    protected $table = 'tareas_plan_mantenimiento';
    public $timestamps = false;
    protected $fillable = ['plan_id', 'tarea', 'descripcion', 'minutos_estimados', 'repuesto_id', 'repuesto_cantidad', 'orden'];

    public function plan() { return $this->belongsTo(PlanMantenimiento::class, 'plan_id'); }
    public function repuesto() { return $this->belongsTo(Repuesto::class, 'repuesto_id'); }
}

// ─────────────────────────────────────────────────────────
class ItemSolicitudCompra extends Model
{
    protected $table = 'items_solicitud_compra';
    public $timestamps = false;
    protected $fillable = ['solicitud_id', 'repuesto_id', 'descripcion', 'cantidad', 'unidad_medida', 'costo_estimado', 'notas'];
    public function solicitud() { return $this->belongsTo(SolicitudCompra::class, 'solicitud_id'); }
    public function repuesto() { return $this->belongsTo(Repuesto::class, 'repuesto_id'); }
}

// ─────────────────────────────────────────────────────────
class ItemOrdenCompra extends Model
{
    protected $table = 'items_orden_compra';
    public $timestamps = false;
    protected $fillable = ['orden_id', 'repuesto_id', 'descripcion', 'cantidad', 'unidad_medida', 'precio_unitario', 'precio_total', 'cantidad_recibida', 'notas'];
    protected $casts = ['precio_unitario' => 'decimal:4', 'precio_total' => 'decimal:2'];
    public function orden() { return $this->belongsTo(OrdenCompra::class, 'orden_id'); }
    public function repuesto() { return $this->belongsTo(Repuesto::class, 'repuesto_id'); }
}
