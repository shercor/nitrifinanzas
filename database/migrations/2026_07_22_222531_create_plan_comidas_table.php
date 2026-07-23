<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabla de días del plan: "este martes, en el almuerzo, va la comida X".
        // La misma comida puede referenciarse en varios días/slots.
        Schema::create('plan_comidas', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->index(); // se consulta por rango (semana)
            $table->string('slot'); // desayuno, colacion_am, almuerzo, colacion_pm, cena
            $table->foreignId('comida_id')->constrained('comidas')->cascadeOnDelete();
            $table->timestamps();

            // Regla de negocio: un solo plato por casillero (día + momento).
            // Con 5 slots esto da 1 desayuno, 1 almuerzo, 1 once/cena y 2 colaciones.
            $table->unique(['fecha', 'slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_comidas');
    }
};
