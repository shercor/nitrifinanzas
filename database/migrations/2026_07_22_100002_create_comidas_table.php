<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comidas', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->index(); // se consulta por rango (semana en curso)
            $table->enum('tipo', ['desayuno', 'almuerzo', 'once', 'cena', 'snack']);
            $table->string('nota')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comidas');
    }
};
