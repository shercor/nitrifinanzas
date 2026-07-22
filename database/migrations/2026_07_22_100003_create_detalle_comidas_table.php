<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalle_comidas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comida_id')->constrained('comidas')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
            $table->decimal('cantidad', 10, 2); // cuánto se consumió, en la unidad del producto
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_comidas');
    }
};
