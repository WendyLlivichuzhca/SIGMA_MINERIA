<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Repuesto extends Model
{
    protected $table = 'repuestos';

    protected $fillable = [
        'numero_parte', 'codigo_barras', 'nombre', 'categoria',
        'descripcion', 'marca', 'proveedor_id', 'unidad_medida',
        'costo_unitario', 'stock_minimo', 'stock_maximo', 'stock_actual',
        'ubicacion_estante', 'critico', 'foto',
    ];

    protected $casts = [
        'costo_unitario' => 'decimal:2',
        'stock_minimo'   => 'decimal:2',
        'stock_maximo'   => 'decimal:2',
        'stock_actual'   => 'decimal:2',
        'critico'        => 'boolean',
        'creado_en'      => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    // ─── Relaciones ───────────────────────────────────────────────
    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function inventarios()
    {
        return $this->hasMany(Inventario::class, 'repuesto_id');
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoInventario::class, 'repuesto_id');
    }

    public function materialesOT()
    {
        return $this->hasMany(MaterialOrdenTrabajo::class, 'repuesto_id');
    }

    // ─── Scopes ───────────────────────────────────────────────────
    public function scopeBajoStock(Builder $query): Builder
    {
        return $query->whereRaw('stock_actual <= stock_minimo');
    }

    public function scopeCriticos(Builder $query): Builder
    {
        return $query->where('critico', true);
    }

    public function scopeBuscar(Builder $query, string $termino): Builder
    {
        return $query->where(function ($q) use ($termino) {
            $q->where('nombre', 'like', "%{$termino}%")
              ->orWhere('numero_parte', 'like', "%{$termino}%")
              ->orWhere('codigo_barras', 'like', "%{$termino}%")
              ->orWhere('marca', 'like', "%{$termino}%");
        });
    }

    // ─── Helpers ──────────────────────────────────────────────────
    public function estadoStock(): string
    {
        if ($this->stock_actual <= 0) return 'AGOTADO';
        if ($this->stock_actual <= $this->stock_minimo) return 'CRITICO';
        if ($this->stock_actual <= ($this->stock_minimo * 1.5)) return 'BAJO';
        return 'NORMAL';
    }

    public function colorStock(): string
    {
        return match($this->estadoStock()) {
            'AGOTADO' => 'red',
            'CRITICO' => 'red',
            'BAJO'    => 'orange',
            'NORMAL'  => 'green',
            default   => 'gray',
        };
    }

    public function valorInventario(): float
    {
        return round($this->stock_actual * $this->costo_unitario, 2);
    }

    public function necesitaReposicion(): bool
    {
        return $this->stock_actual <= $this->stock_minimo;
    }

    // Registrar egreso de bodega (cuando se usa en una OT)
    public function registrarEgreso(float $cantidad, int $usuarioId, string $referencia = null, int $referenciaId = null): bool
    {
        if ($this->stock_actual < $cantidad) return false;

        MovimientoInventario::create([
            'repuesto_id'     => $this->id,
            'bodega_id'       => 1, // Bodega principal
            'tipo'            => 'EGRESO',
            'cantidad'        => $cantidad,
            'costo_unitario'  => $this->costo_unitario,
            'costo_total'     => $cantidad * $this->costo_unitario,
            'tipo_referencia' => $referencia,
            'referencia_id'   => $referenciaId,
            'usuario_id'      => $usuarioId,
        ]);

        // El trigger de MariaDB actualiza stock_actual automáticamente
        return true;
    }

    // Registrar ingreso a bodega
    public function registrarIngreso(float $cantidad, float $costoUnitario, int $usuarioId): void
    {
        MovimientoInventario::create([
            'repuesto_id'    => $this->id,
            'bodega_id'      => 1,
            'tipo'           => 'INGRESO',
            'cantidad'       => $cantidad,
            'costo_unitario' => $costoUnitario,
            'costo_total'    => $cantidad * $costoUnitario,
            'usuario_id'     => $usuarioId,
        ]);
    }
}
