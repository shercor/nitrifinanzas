<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comida extends Model
{
    /** Ocasión de consumo. Etiquetas para los Select de Filament. */
    public const TIPOS = [
        'desayuno' => 'Desayuno',
        'almuerzo' => 'Almuerzo',
        'once' => 'Once',
        'cena' => 'Cena',
        'snack' => 'Snack',
    ];

    protected $fillable = [
        'fecha',
        'tipo',
        'nota',
    ];

    protected $casts = [
        'fecha' => 'date',
    ];

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleComida::class);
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
}
