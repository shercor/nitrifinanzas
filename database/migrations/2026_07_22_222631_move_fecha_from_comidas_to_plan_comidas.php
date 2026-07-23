<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tipos antiguos (enum original) => slot del plan. */
    private const MAPA_SLOTS = [
        'desayuno' => 'desayuno',
        'almuerzo' => 'almuerzo',
        'once' => 'cena',
        'cena' => 'cena',
        'snack' => 'colacion_am',
    ];

    private const ETIQUETAS = [
        'desayuno' => 'Desayuno',
        'almuerzo' => 'Almuerzo',
        'once' => 'Once',
        'cena' => 'Cena',
        'snack' => 'Colación',
    ];

    public function up(): void
    {
        // La comida pasa a ser un plato con nombre, reutilizable en cualquier día.
        // La fecha vive ahora en plan_comidas.
        Schema::table('comidas', function (Blueprint $table) {
            $table->string('nombre')->nullable()->after('id');
        });

        // Nombre provisorio para las comidas que ya existían (ej. "Almuerzo 23-07").
        foreach (DB::table('comidas')->whereNull('nombre')->get() as $comida) {
            DB::table('comidas')->where('id', $comida->id)->update([
                'nombre' => trim(sprintf(
                    '%s %s',
                    self::ETIQUETAS[$comida->tipo] ?? 'Comida',
                    $comida->fecha ? date('d-m', strtotime($comida->fecha)) : '',
                )),
            ]);
        }

        // El enum antiguo no acepta los slots nuevos, así que se relaja primero.
        Schema::table('comidas', function (Blueprint $table) {
            $table->string('tipo')->nullable()->change();
        });

        // Cada comida fechada se convierte en una entrada del plan.
        foreach (DB::table('comidas')->whereNotNull('fecha')->orderBy('id')->get() as $comida) {
            $slot = self::MAPA_SLOTS[$comida->tipo] ?? 'almuerzo';

            $ocupado = DB::table('plan_comidas')
                ->where('fecha', $comida->fecha)
                ->where('slot', $slot)
                ->exists();

            if ($ocupado) {
                continue; // el casillero ya se llenó con otra comida del mismo día
            }

            DB::table('plan_comidas')->insert([
                'fecha' => $comida->fecha,
                'slot' => $slot,
                'comida_id' => $comida->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 'tipo' queda solo como momento sugerido (opcional) y usa los slots nuevos.
        foreach (self::MAPA_SLOTS as $viejo => $nuevo) {
            DB::table('comidas')->where('tipo', $viejo)->update(['tipo' => $nuevo]);
        }

        Schema::table('comidas', function (Blueprint $table) {
            $table->string('nombre')->nullable(false)->change();
        });

        // SQLite no permite borrar una columna indexada: hay que soltar el índice
        // primero, y en llamadas separadas porque recrea la tabla en cada ALTER.
        Schema::table('comidas', function (Blueprint $table) {
            $table->dropIndex(['fecha']);
        });

        Schema::table('comidas', function (Blueprint $table) {
            $table->dropColumn('fecha');
        });
    }

    public function down(): void
    {
        Schema::table('comidas', function (Blueprint $table) {
            $table->date('fecha')->nullable()->index()->after('id');
        });

        // Devuelve a cada comida la primera fecha en que estaba planificada.
        foreach (DB::table('plan_comidas')->orderBy('fecha')->get() as $plan) {
            DB::table('comidas')
                ->where('id', $plan->comida_id)
                ->whereNull('fecha')
                ->update(['fecha' => $plan->fecha]);
        }

        DB::table('comidas')->where('tipo', 'colacion_am')->update(['tipo' => 'snack']);
        DB::table('comidas')->where('tipo', 'colacion_pm')->update(['tipo' => 'snack']);
        DB::table('comidas')->whereNull('tipo')->update(['tipo' => 'almuerzo']);

        Schema::table('comidas', function (Blueprint $table) {
            $table->dropColumn('nombre');
        });
    }
};
