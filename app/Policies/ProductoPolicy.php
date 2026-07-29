<?php

namespace App\Policies;

use App\Models\Producto;
use App\Models\User;

/**
 * Reglas de acceso a productos:
 * - Ver: los propios y los universales (sin dueño).
 * - Crear: cualquier usuario autenticado (queda como dueño).
 * - Editar / borrar: SOLO los propios. Los universales son de solo lectura para
 *   los usuarios normales (los gestiona el admin vía seeder).
 */
class ProductoPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Producto $producto): bool
    {
        return $producto->esUniversal() || $this->esDueno($user, $producto);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Producto $producto): bool
    {
        return $this->esDueno($user, $producto);
    }

    public function delete(User $user, Producto $producto): bool
    {
        return $this->esDueno($user, $producto);
    }

    public function restore(User $user, Producto $producto): bool
    {
        return $this->esDueno($user, $producto);
    }

    public function forceDelete(User $user, Producto $producto): bool
    {
        return $this->esDueno($user, $producto);
    }

    private function esDueno(User $user, Producto $producto): bool
    {
        return $producto->user_id === $user->id;
    }
}
