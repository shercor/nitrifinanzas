<?php

namespace Tests\Feature;

use App\Filament\Pages\PlanificacionSemanal;
use App\Models\Comida;
use App\Models\DetalleComida;
use App\Models\PlanComida;
use App\Models\Producto;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlanSemanalTest extends TestCase
{
    use RefreshDatabase;

    private function comida(string $nombre = 'Pollo con arroz', float $cantidad = 200): Comida
    {
        $producto = Producto::create([
            'nombre' => 'Pollo '.$nombre, 'unidad' => 'g', 'tamano_porcion' => 100,
            'calorias' => 165, 'proteinas' => 31, 'carbohidratos' => 0, 'grasas' => 3.6,
            'precio_total' => 6990, 'cantidad_comprada' => 1000,
        ]);

        $comida = Comida::create(['nombre' => $nombre, 'tipo' => 'almuerzo']);

        DetalleComida::create([
            'comida_id' => $comida->id, 'producto_id' => $producto->id, 'cantidad' => $cantidad,
        ]);

        return $comida;
    }

    private function lunes(): string
    {
        return Carbon::today()->startOfWeek(Carbon::MONDAY)->toDateString();
    }

    public function test_la_pagina_del_plan_semanal_carga(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/planificacion-semanal')->assertOk();
    }

    public function test_la_grilla_renderiza_las_comidas_asignadas(): void
    {
        $this->actingAs(User::factory()->create());
        $comida = $this->comida('Pollo con arroz', 200); // 330 kcal, 62 g
        $lunes = $this->lunes();

        $plan = PlanComida::create([
            'fecha' => $lunes, 'slot' => 'almuerzo', 'comida_id' => $comida->id,
        ]);

        $this->get('/admin/planificacion-semanal')
            ->assertOk()
            ->assertSee('Pollo con arroz')
            ->assertSee('330 kcal')
            // El botón de quitar solo existe en un casillero ocupado.
            ->assertSee('quitar('.$plan->id.')', escape: false)
            // Y el casillero debe ser arrastrable para poder moverlo.
            ->assertSee("iniciar(\$event, 'plan', {$plan->id})", escape: false);
    }

    public function test_asignar_ocupa_el_casillero_del_dia_y_slot(): void
    {
        $this->actingAs(User::factory()->create());
        $comida = $this->comida();
        $lunes = $this->lunes();

        Livewire::test(PlanificacionSemanal::class)
            ->call('asignarEn', $lunes, 'almuerzo', $comida->id);

        $this->assertDatabaseHas('plan_comidas', [
            'fecha' => $lunes, 'slot' => 'almuerzo', 'comida_id' => $comida->id,
        ]);
    }

    public function test_un_casillero_solo_admite_una_comida(): void
    {
        $this->actingAs(User::factory()->create());
        $primera = $this->comida('Primera');
        $segunda = $this->comida('Segunda');
        $lunes = $this->lunes();

        Livewire::test(PlanificacionSemanal::class)
            ->call('asignarEn', $lunes, 'almuerzo', $primera->id)
            ->call('asignarEn', $lunes, 'almuerzo', $segunda->id);

        // La segunda reemplaza a la primera: sigue habiendo una sola fila.
        $this->assertSame(1, PlanComida::where('fecha', $lunes)->where('slot', 'almuerzo')->count());
        $this->assertDatabaseHas('plan_comidas', [
            'fecha' => $lunes, 'slot' => 'almuerzo', 'comida_id' => $segunda->id,
        ]);
    }

    public function test_la_base_de_datos_impide_dos_comidas_en_el_mismo_casillero(): void
    {
        // El índice único es (user_id, fecha, slot): sin dueño no colisiona.
        $this->actingAs(User::factory()->create());
        $primera = $this->comida('Primera');
        $segunda = $this->comida('Segunda');
        $lunes = $this->lunes();

        PlanComida::create(['fecha' => $lunes, 'slot' => 'almuerzo', 'comida_id' => $primera->id]);

        $this->expectException(QueryException::class);
        PlanComida::create(['fecha' => $lunes, 'slot' => 'almuerzo', 'comida_id' => $segunda->id]);
    }

    public function test_los_cinco_slots_del_dia_conviven(): void
    {
        $this->actingAs(User::factory()->create());
        $comida = $this->comida();
        $lunes = $this->lunes();

        $componente = Livewire::test(PlanificacionSemanal::class);

        foreach (array_keys(PlanComida::SLOTS) as $slot) {
            $componente->call('asignarEn', $lunes, $slot, $comida->id);
        }

        // 1 desayuno + 2 colaciones + 1 almuerzo + 1 once/cena
        $this->assertSame(5, PlanComida::where('fecha', $lunes)->count());
    }

    public function test_mover_traslada_el_casillero_cuando_el_destino_esta_libre(): void
    {
        $this->actingAs(User::factory()->create());
        $comida = $this->comida();
        $lunes = $this->lunes();
        $martes = Carbon::parse($lunes)->addDay()->toDateString();

        $plan = PlanComida::create(['fecha' => $lunes, 'slot' => 'almuerzo', 'comida_id' => $comida->id]);

        Livewire::test(PlanificacionSemanal::class)
            ->call('mover', $plan->id, $martes, 'cena');

        $plan->refresh();
        $this->assertSame($martes, $plan->fecha->toDateString());
        $this->assertSame('cena', $plan->slot);
        $this->assertSame(1, PlanComida::count());
    }

    public function test_mover_intercambia_cuando_el_destino_esta_ocupado(): void
    {
        $this->actingAs(User::factory()->create());
        $a = $this->comida('A');
        $b = $this->comida('B');
        $lunes = $this->lunes();

        $origen = PlanComida::create(['fecha' => $lunes, 'slot' => 'almuerzo', 'comida_id' => $a->id]);
        $destino = PlanComida::create(['fecha' => $lunes, 'slot' => 'cena', 'comida_id' => $b->id]);

        Livewire::test(PlanificacionSemanal::class)
            ->call('mover', $origen->id, $lunes, 'cena');

        $this->assertSame($b->id, $origen->refresh()->comida_id);
        $this->assertSame($a->id, $destino->refresh()->comida_id);
        $this->assertSame(2, PlanComida::count());
    }

    public function test_mover_con_copiar_mantiene_el_origen(): void
    {
        $this->actingAs(User::factory()->create());
        $comida = $this->comida();
        $lunes = $this->lunes();
        $miercoles = Carbon::parse($lunes)->addDays(2)->toDateString();

        $plan = PlanComida::create(['fecha' => $lunes, 'slot' => 'almuerzo', 'comida_id' => $comida->id]);

        Livewire::test(PlanificacionSemanal::class)
            ->call('mover', $plan->id, $miercoles, 'almuerzo', true);

        $this->assertSame(2, PlanComida::count());
        $this->assertDatabaseHas('plan_comidas', ['fecha' => $lunes, 'slot' => 'almuerzo']);
        $this->assertDatabaseHas('plan_comidas', ['fecha' => $miercoles, 'slot' => 'almuerzo']);
    }

    public function test_los_totales_del_dia_y_de_la_semana_suman_las_comidas_asignadas(): void
    {
        $this->actingAs(User::factory()->create());
        // 200 g de un producto de 165 kcal / 31 g por porción de 100 g => 330 kcal, 62 g.
        $comida = $this->comida('Doble', 200);
        $lunes = $this->lunes();
        $martes = Carbon::parse($lunes)->addDay()->toDateString();

        PlanComida::create(['fecha' => $lunes, 'slot' => 'almuerzo', 'comida_id' => $comida->id]);
        PlanComida::create(['fecha' => $martes, 'slot' => 'cena', 'comida_id' => $comida->id]);

        $datos = Livewire::test(PlanificacionSemanal::class)->instance()->datosSemana();

        $this->assertEqualsWithDelta(330.0, $datos['dias'][0]['totales']['calorias'], 0.001);
        $this->assertEqualsWithDelta(330.0, $datos['dias'][1]['totales']['calorias'], 0.001);
        $this->assertEqualsWithDelta(660.0, $datos['semana']['calorias'], 0.001);
        $this->assertEqualsWithDelta(124.0, $datos['semana']['proteinas'], 0.001);
        $this->assertSame(2, $datos['semana']['asignadas']);
        // El promedio ignora los días sin nada planificado.
        $this->assertEqualsWithDelta(330.0, $datos['semana']['promedioCalorias'], 0.001);
    }

    public function test_quitar_libera_el_casillero(): void
    {
        $this->actingAs(User::factory()->create());
        $comida = $this->comida();
        $lunes = $this->lunes();

        $plan = PlanComida::create(['fecha' => $lunes, 'slot' => 'almuerzo', 'comida_id' => $comida->id]);

        Livewire::test(PlanificacionSemanal::class)->call('quitar', $plan->id);

        $this->assertSame(0, PlanComida::count());
    }

    public function test_limpiar_dia_borra_solo_ese_dia(): void
    {
        $this->actingAs(User::factory()->create());
        $comida = $this->comida();
        $lunes = $this->lunes();
        $martes = Carbon::parse($lunes)->addDay()->toDateString();

        PlanComida::create(['fecha' => $lunes, 'slot' => 'almuerzo', 'comida_id' => $comida->id]);
        PlanComida::create(['fecha' => $lunes, 'slot' => 'cena', 'comida_id' => $comida->id]);
        PlanComida::create(['fecha' => $martes, 'slot' => 'almuerzo', 'comida_id' => $comida->id]);

        Livewire::test(PlanificacionSemanal::class)->call('limpiarDia', $lunes);

        $this->assertSame(0, PlanComida::where('fecha', $lunes)->count());
        $this->assertSame(1, PlanComida::where('fecha', $martes)->count());
    }

    public function test_copiar_a_semana_siguiente_replica_los_casilleros(): void
    {
        $this->actingAs(User::factory()->create());
        $comida = $this->comida();
        $lunes = $this->lunes();

        PlanComida::create(['fecha' => $lunes, 'slot' => 'almuerzo', 'comida_id' => $comida->id]);

        Livewire::test(PlanificacionSemanal::class)->call('copiarASemanaSiguiente');

        $this->assertDatabaseHas('plan_comidas', [
            'fecha' => Carbon::parse($lunes)->addWeek()->toDateString(),
            'slot' => 'almuerzo',
            'comida_id' => $comida->id,
        ]);
        $this->assertSame(2, PlanComida::count());
    }

    public function test_la_navegacion_cambia_la_semana_en_pantalla(): void
    {
        $this->actingAs(User::factory()->create());
        $lunes = $this->lunes();

        Livewire::test(PlanificacionSemanal::class)
            ->assertSet('inicioSemana', $lunes)
            ->call('semanaSiguiente')
            ->assertSet('inicioSemana', Carbon::parse($lunes)->addWeek()->toDateString())
            ->call('semanaAnterior')
            ->assertSet('inicioSemana', $lunes)
            ->call('semanaAnterior')
            ->assertSet('inicioSemana', Carbon::parse($lunes)->subWeek()->toDateString())
            ->call('irAHoy')
            ->assertSet('inicioSemana', $lunes);
    }

    public function test_no_asigna_un_slot_inexistente(): void
    {
        $this->actingAs(User::factory()->create());
        $comida = $this->comida();

        Livewire::test(PlanificacionSemanal::class)
            ->call('asignarEn', $this->lunes(), 'brunch', $comida->id);

        $this->assertSame(0, PlanComida::count());
    }
}
