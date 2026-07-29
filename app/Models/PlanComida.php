<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Una comida asignada a un casillero del plan: día + momento.
 * Solo referencia a la comida; los cálculos viven en Comida.
 */
class PlanComida extends Model
{
    protected $table = 'plan_comidas';

    /**
     * Los 5 momentos de un día, en orden cronológico.
     * La regla de negocio (1 desayuno, 1 almuerzo, 1 once/cena, 2 colaciones) se
     * garantiza con el índice único (fecha, slot) de la migración.
     */
    public const SLOTS = [
        'desayuno' => 'Desayuno',
        'colacion_am' => 'Colación AM',
        'almuerzo' => 'Almuerzo',
        'colacion_pm' => 'Colación PM',
        'cena' => 'Once / Cena',
    ];

    /** Abreviaturas para la grilla, donde el ancho de columna es escaso. */
    public const SLOTS_CORTOS = [
        'desayuno' => 'Desayuno',
        'colacion_am' => 'Col. AM',
        'almuerzo' => 'Almuerzo',
        'colacion_pm' => 'Col. PM',
        'cena' => 'Once/Cena',
    ];

    protected $fillable = [
        'user_id',
        'fecha',
        'slot',
        'comida_id',
    ];

    /**
     * Un plan siempre pertenece al usuario que lo arma (nunca es universal).
     * Se asigna el usuario autenticado al crear si no viene explícito.
     */
    protected static function booted(): void
    {
        static::creating(function (PlanComida $plan): void {
            if (empty($plan->user_id) && auth()->check()) {
                $plan->user_id = auth()->id();
            }
        });
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Se guarda siempre como 'Y-m-d'. El cast 'date' de Eloquent escribiría
     * 'Y-m-d H:i:s': MariaDB lo trunca, pero SQLite lo guarda literal y entonces
     * todas las búsquedas por fecha (y el índice único) dejan de coincidir.
     */
    protected function fecha(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $valor): Carbon => Carbon::parse($valor)->startOfDay(),
            set: fn (mixed $valor): string => Carbon::parse($valor)->toDateString(),
        );
    }

    public function comida(): BelongsTo
    {
        return $this->belongsTo(Comida::class);
    }

    public static function etiquetaSlot(string $slot): string
    {
        return self::SLOTS[$slot] ?? $slot;
    }

    /**
     * Totales del casillero = totales de la comida referenciada.
     * Guardan contra la comida ausente (referencia rota).
     */
    public function getCaloriasAttribute(): float
    {
        return $this->comida?->calorias_totales ?? 0.0;
    }

    public function getProteinasAttribute(): float
    {
        return $this->comida?->proteinas_totales ?? 0.0;
    }

    public function getCostoAttribute(): float
    {
        return $this->comida?->costo_total ?? 0.0;
    }
}
