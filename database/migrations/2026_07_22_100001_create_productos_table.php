<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');

            // Qué ES el alimento (una sola categoría por producto, nullable).
            // Valores usados en la UI: proteina, carbohidrato, verdura, fruta,
            // lacteo, grasa, bebida, otro.
            $table->string('categoria')->nullable()->index();

            $table->enum('unidad', ['g', 'ml', 'unidad'])->default('g');

            // Valores nutricionales POR esta porción de referencia (ej. por 100 g).
            $table->decimal('porcion_nutricional', 10, 2)->default(100);

            // Tamaño de UNA porción (ración) en la unidad de medida del producto.
            // Base para costo/calorías/proteínas por porción. Puede diferir de la
            // porción de referencia nutricional (ej. macros por 100 g, pero ración = 150 g).
            $table->decimal('tamano_porcion', 10, 2)->default(100);

            $table->decimal('calorias', 10, 2)->default(0);
            $table->decimal('proteinas', 10, 2)->default(0);
            $table->decimal('carbohidratos', 10, 2)->default(0);
            $table->decimal('grasas', 10, 2)->default(0);

            // Precio actual único: lo pagado (precio_total) por una cantidad
            // (cantidad_comprada). Ej: $6.990 por 1000 g => costo/g = 6990 / 1000.
            $table->decimal('precio_total', 10, 2)->default(0);
            $table->decimal('cantidad_comprada', 10, 2)->default(1);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
