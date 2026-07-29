<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUsuario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un plato con nombre y sus productos (ej. "Arroz con pollo").
 * No tiene fecha: se asigna a días concretos desde el plan semanal (PlanComida).
 */
class Comida extends Model
{
    use PerteneceAUsuario;

    /**
     * Momento sugerido para el plato. Es solo una ayuda para filtrar al armar el
     * plan; el momento real lo define el slot en PlanComida. Ver PlanComida::SLOTS.
     */
    public const TIPOS = PlanComida::SLOTS;

    protected $fillable = [
        'user_id',
        'nombre',
        'tipo',
        'nota',
    ];

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleComida::class);
    }

    /** Días del plan en que este plato está asignado. */
    public function planes(): HasMany
    {
        return $this->hasMany(PlanComida::class);
    }

    /**
     * Totales calculados (no persistidos) a partir de los detalles.
     * Para evitar N+1, la relación 'detalles.producto' debería venir eager-loaded
     * cuando se usan estos accessors en listados (ver ComidaResource / RelationManager).
     */
    public function getCaloriasTotalesAttribute(): float
    {
        return $this->detalles->sum(fn (DetalleComida $d) => $d->calorias);
    }

    public function getProteinasTotalesAttribute(): float
    {
        return $this->detalles->sum(fn (DetalleComida $d) => $d->proteinas);
    }

    public function getCostoTotalAttribute(): float
    {
        return $this->detalles->sum(fn (DetalleComida $d) => $d->costo);
    }

    /** Listado corto de productos, para tooltips y tarjetas del plan. */
    public function getResumenProductosAttribute(): string
    {
        return $this->detalles
            ->map(fn (DetalleComida $d) => trim(sprintf(
                '%s ×%s',
                $d->producto?->nombre ?? '(producto eliminado)',
                rtrim(rtrim(number_format($d->porciones, 2, ',', ''), '0'), ','),
            )))
            ->implode(', ');
    }
}
