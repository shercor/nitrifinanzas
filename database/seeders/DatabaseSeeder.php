<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Usuario administrador único de la app (idempotente).
        User::firstOrCreate(
            ['email' => 'admin@nutricion.test'],
            ['name' => 'Admin', 'password' => Hash::make('password')],
        );

        $this->call(ProductoSeeder::class);
        $this->call(ComidaSeeder::class);
    }
}
