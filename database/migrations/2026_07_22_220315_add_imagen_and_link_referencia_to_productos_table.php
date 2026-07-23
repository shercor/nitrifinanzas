<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            // Ambos opcionales. 'imagen' guarda la ruta relativa en el disco 'public'.
            $table->string('imagen')->nullable()->after('nombre');
            $table->string('link_referencia')->nullable()->after('imagen');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['imagen', 'link_referencia']);
        });
    }
};
