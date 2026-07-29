<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Un producto que el usuario omite de la compra de una semana (ya lo tiene en casa).
 * La ausencia de fila = producto a comprar; su presencia = desmarcado esa semana.
 */
class CompraOmision extends Model
{
    protected $table = 'compra_omisiones';

    protected $fillable = [
        'user_id',
        'inicio_semana',
        'producto_id',
    ];

    /**
     * Se guarda siempre como 'Y-m-d' (el lunes de la semana). Mismo motivo que
     * PlanComida::fecha: el cast 'date' rompería el índice único en SQLite.
     */
    protected function inicioSemana(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $valor): Carbon => Carbon::parse($valor)->startOfDay(),
            set: fn (mixed $valor): string => Carbon::parse($valor)->toDateString(),
        );
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
