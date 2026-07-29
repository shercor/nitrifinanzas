<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un plan SIEMPRE es de alguien (no hay planes universales). Se agrega
        // nullable solo para poder rellenar las filas existentes; a nivel de app
        // el user_id se asigna siempre.
        Schema::table('plan_comidas', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->cascadeOnDelete();
        });

        // Filas previas (app monousuario): se asignan al primer usuario existente.
        $primerUsuario = DB::table('users')->min('id');

        if ($primerUsuario !== null) {
            DB::table('plan_comidas')->whereNull('user_id')->update(['user_id' => $primerUsuario]);
        }

        // El casillero único deja de ser (fecha, slot) global y pasa a ser por
        // usuario: cada persona puede tener su propio desayuno del martes.
        Schema::table('plan_comidas', function (Blueprint $table) {
            $table->dropUnique(['fecha', 'slot']);
            $table->unique(['user_id', 'fecha', 'slot']);
        });
    }

    public function down(): void
    {
        Schema::table('plan_comidas', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'fecha', 'slot']);
            $table->unique(['fecha', 'slot']);
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
