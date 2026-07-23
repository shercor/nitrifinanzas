<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetalleComida extends Model
{
    protected $fillable = [
        'comida_id',
        'producto_id',
        'cantidad',
    ];

    protected $casts = [
        'cantidad' => 'float',
    ];

    public function comida(): BelongsTo
    {
        return $this->belongsTo(Comida::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /**
     * calorias/proteinas del producto están definidas POR PORCIÓN (tamano_porcion),
     * así que se escalan por el número de porciones consumidas.
     * Todos los accessors guardan contra división por cero y contra el producto ausente.
     */
    public function getCaloriasAttribute(): float
    {
        return ($this->producto?->calorias ?? 0) * $this->porciones;
    }

    public function getProteinasAttribute(): float
    {
        return ($this->producto?->proteinas ?? 0) * $this->porciones;
    }

    public function getCostoAttribute(): float
    {
        return ($this->producto?->costo_por_unidad ?? 0) * $this->cantidad;
    }

    /**
     * Cuántas porciones representa la cantidad consumida (admite decimales, ej. 1,5).
     * cantidad (en unidad de medida) / tamaño de una porción.
     */
    public function getPorcionesAttribute(): float
    {
        $tamano = $this->producto?->tamano_porcion ?? 0;

        return $tamano > 0 ? $this->cantidad / $tamano : 0.0;
    }
}
