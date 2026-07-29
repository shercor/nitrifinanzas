<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Contenido propio de un usuario que además puede ser "universal".
 *
 * - `user_id` con dueño: solo ese usuario lo ve, edita y borra.
 * - `user_id` NULL: universal, visible para todos (ej. huevo, manzana). Se crea
 *   desde el seeder o por el admin; los usuarios normales solo lo consultan.
 *
 * Al crear un registro con un usuario autenticado, se le asigna como dueño
 * automáticamente. Durante el seeding no hay sesión, así que queda NULL (universal).
 */
trait PerteneceAUsuario
{
    public static function bootPerteneceAUsuario(): void
    {
        static::creating(function ($modelo): void {
            if (empty($modelo->user_id) && auth()->check()) {
                $modelo->user_id = auth()->id();
            }
        });
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** ¿Es un registro universal (sin dueño), disponible para todos? */
    public function esUniversal(): bool
    {
        return $this->user_id === null;
    }

    /** Lo que un usuario puede ver: lo suyo y lo universal. */
    public function scopeVisiblesPara(Builder $query, ?int $userId): Builder
    {
        return $query->where(function (Builder $q) use ($userId): void {
            $q->whereNull('user_id');

            if ($userId !== null) {
                $q->orWhere('user_id', $userId);
            }
        });
    }
}
