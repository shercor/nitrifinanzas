<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Productos que el usuario decidió OMITIR de la compra de una semana
        // concreta (los que ya tiene en casa). Por defecto no hay filas: todo lo
        // planificado se compra. Una fila = ese producto queda desmarcado esa semana.
        Schema::create('compra_omisiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('inicio_semana'); // lunes de la semana (Y-m-d)
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->timestamps();

            // Una sola omisión por usuario, semana y producto.
            $table->unique(['user_id', 'inicio_semana', 'producto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compra_omisiones');
    }
};
