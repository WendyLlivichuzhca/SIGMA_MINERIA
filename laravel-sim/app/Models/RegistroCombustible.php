<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistroCombustible extends Model
{
    protected $table = 'registros_combustible';

    protected $fillable = [
        'equipo_id', 'operador_id', 'fecha', 'turno', 'tipo_combustible',
        'galones', 'precio_unitario', 'costo_total', 'horometro', 'odometro',
        'galones_esperados', 'variacion', 'proveedor', 'numero_factura',
        'notas', 'sincronizado',
    ];

    protected $casts = [
        'fecha'            => 'date',
        'galones'          => 'decimal:2',
        'precio_unitario'  => 'decimal:4',
        'costo_total'      => 'decimal:2',
        'horometro'        => 'decimal:2',
        'galones_esperados'=> 'decimal:2',
        'variacion'        => 'decimal:2',
        'sincronizado'     => 'boolean',
        'creado_en'        => 'datetime',
        'actualizado_en'   => 'datetime',
    ];

    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    const TURNOS = ['DIA', 'NOCHE'];
    const TIPOS_COMBUSTIBLE = ['DIESEL', 'GASOLINA', 'GAS'];

    // ─── Boot: calcular automáticamente variación y costo ─────────
    protected static function booted(): void
    {
        static::creating(function (RegistroCombustible $reg) {
            // Calcular costo total
            if ($reg->galones && $reg->precio_unitario) {
                $reg->costo_total = $reg->galones * $reg->precio_unitario;
            }
            // Calcular variación vs esperado
            if ($reg->galones_esperados && $reg->galones_esperados > 0) {
                $reg->variacion = $reg->galones - $reg->galones_esperados;
            }
            // Actualizar horómetro del equipo si es mayor
            if ($reg->horometro && $reg->equipo_id) {
                $equipo = Equipo::find($reg->equipo_id);
                if ($equipo && $reg->horometro > $equipo->horometro_actual) {
                    $equipo->update(['horometro_actual' => $reg->horometro]);
                }
            }
        });
    }

    // ─── Relaciones ───────────────────────────────────────────────
    public function equipo()
    {
        return $this->belongsTo(Equipo::class, 'equipo_id');
    }

    public function operador()
    {
        return $this->belongsTo(Usuario::class, 'operador_id');
    }

    // ─── Helpers ──────────────────────────────────────────────────
    public function tieneAlertaSobreconsumo(float $umbral = 10): bool
    {
        return $this->variacion !== null && $this->variacion > $umbral;
    }

    public function porcentajeVariacion(): ?float
    {
        if (!$this->galones_esperados || $this->galones_esperados == 0) return null;
        return round(($this->variacion / $this->galones_esperados) * 100, 1);
    }

    public function colorVariacion(): string
    {
        $pct = $this->porcentajeVariacion();
        if ($pct === null) return 'gray';
        if ($pct > 15) return 'red';
        if ($pct > 5) return 'orange';
        if ($pct < -5) return 'blue';
        return 'green';
    }

    // Consumo en galones por hora
    public function galonesPorHora(): ?float
    {
        $previo = static::where('equipo_id', $this->equipo_id)
            ->where('id', '<', $this->id)
            ->orderByDesc('id')
            ->first();

        if (!$previo || !$this->horometro || !$previo->horometro) return null;
        $horas = $this->horometro - $previo->horometro;
        return $horas > 0 ? round($this->galones / $horas, 2) : null;
    }
}
