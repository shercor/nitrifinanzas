<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    /** Qué ES el alimento. Etiquetas para los Select de Filament. */
    public const CATEGORIAS = [
        'proteina' => 'Proteína',
        'carbohidrato' => 'Carbohidrato',
        'verdura' => 'Verdura',
        'fruta' => 'Fruta',
        'lacteo' => 'Lácteo',
        'grasa' => 'Grasa',
        'bebida' => 'Bebida',
        'otro' => 'Otro',
    ];

    /** Unidad en que se mide el producto (coincide con el enum de la migración). */
    public const UNIDADES = [
        'g' => 'g',
        'ml' => 'ml',
        'unidad' => 'unidad',
    ];

    protected $fillable = [
        'nombre',
        'categoria',
        'unidad',
        'porcion_nutricional',
        'tamano_porcion',
        'calorias',
        'proteinas',
        'carbohidratos',
        'grasas',
        'precio_total',
        'cantidad_comprada',
    ];

    protected $casts = [
        'porcion_nutricional' => 'float',
        'tamano_porcion' => 'float',
        'calorias' => 'float',
        'proteinas' => 'float',
        'carbohidratos' => 'float',
        'grasas' => 'float',
        'precio_total' => 'float',
        'cantidad_comprada' => 'float',
    ];

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleComida::class);
    }

    /**
     * Costo de 1 unidad de medida del producto (ej. costo por gramo).
     * Base interna: precio_total / cantidad_comprada. Guarda contra división por cero.
     */
    public function getCostoPorUnidadAttribute(): float
    {
        return $this->cantidad_comprada > 0
            ? $this->precio_total / $this->cantidad_comprada
            : 0.0;
    }

    /**
     * Costo de UNA porción (ración) del producto.
     * = costo por unidad × tamaño de la porción.
     */
    public function getCostoPorPorcionAttribute(): float
    {
        return $this->costo_por_unidad * $this->tamano_porcion;
    }

    /**
     * Calorías de UNA porción, escalando los macros (que están por porcion_nutricional)
     * al tamaño de la porción.
     */
    public function getCaloriasPorPorcionAttribute(): float
    {
        return $this->porcion_nutricional > 0
            ? $this->calorias * ($this->tamano_porcion / $this->porcion_nutricional)
            : 0.0;
    }

    /** Proteínas de UNA porción (mismo escalado que las calorías). */
    public function getProteinasPorPorcionAttribute(): float
    {
        return $this->porcion_nutricional > 0
            ? $this->proteinas * ($this->tamano_porcion / $this->porcion_nutricional)
            : 0.0;
    }
}
