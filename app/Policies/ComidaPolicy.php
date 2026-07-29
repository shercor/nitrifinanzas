<?php

namespace App\Policies;

use App\Models\Comida;
use App\Models\User;

/**
 * Reglas de acceso a comidas (platos):
 * - Ver: las propias y las universales (sin dueño).
 * - Crear: cualquier usuario autenticado (queda como dueño).
 * - Editar / borrar: SOLO las propias. Las universales son de solo lectura.
 */
class ComidaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Comida $comida): bool
    {
        return $comida->esUniversal() || $this->esDueno($user, $comida);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Comida $comida): bool
    {
        return $this->esDueno($user, $comida);
    }

    public function delete(User $user, Comida $comida): bool
    {
        return $this->esDueno($user, $comida);
    }

    public function restore(User $user, Comida $comida): bool
    {
        return $this->esDueno($user, $comida);
    }

    public function forceDelete(User $user, Comida $comida): bool
    {
        return $this->esDueno($user, $comida);
    }

    private function esDueno(User $user, Comida $comida): bool
    {
        return $comida->user_id === $user->id;
    }
}
