<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Autoriza el acceso al panel de Filament.
     * App de un solo usuario: cualquier usuario autenticado (solo existe el admin)
     * puede entrar. Explícito para que también funcione fuera de 'local'.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    /** Productos propios (no incluye los universales, que no tienen dueño). */
    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }

    /** Comidas propias (no incluye las universales). */
    public function comidas(): HasMany
    {
        return $this->hasMany(Comida::class);
    }

    /** Casilleros del plan semanal de este usuario. */
    public function planComidas(): HasMany
    {
        return $this->hasMany(PlanComida::class);
    }

    /** Productos que este usuario omitió de alguna compra semanal. */
    public function compraOmisiones(): HasMany
    {
        return $this->hasMany(CompraOmision::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
