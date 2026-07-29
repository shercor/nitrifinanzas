<?php

namespace Tests\Feature;

use App\Filament\Pages\CompraSemanal;
use App\Models\Comida;
use App\Models\CompraOmision;
use App\Models\DetalleComida;
use App\Models\PlanComida;
use App\Models\Producto;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompraSemanalTest extends TestCase
{
    use RefreshDatabase;

    private function lunes(): string
    {
        return Carbon::today()->startOfWeek(Carbon::MONDAY)->toDateString();
    }

    /** Crea un producto y lo asigna a un slot del plan de $user en la semana actual. */
    private function planificar(
        User $user,
        string $slot,
        float $cantidadDetalle,
        array $productoAttrs = [],
    ): Producto {
        $producto = Producto::create(array_merge([
            'nombre' => 'Producto '.$slot, 'unidad' => 'g', 'tamano_porcion' => 100,
            'calorias' => 100, 'proteinas' => 10, 'carbohidratos' => 0, 'grasas' => 0,
            'precio_total' => 6990, 'cantidad_comprada' => 1000, 'user_id' => $user->id,
        ], $productoAttrs));

        $comida = Comida::create(['nombre' => 'Comida '.$slot, 'tipo' => $slot, 'user_id' => $user->id]);
        DetalleComida::create([
            'comida_id' => $comida->id, 'producto_id' => $producto->id, 'cantidad' => $cantidadDetalle,
        ]);
        PlanComida::create([
            'user_id' => $user->id, 'fecha' => $this->lunes(), 'slot' => $slot, 'comida_id' => $comida->id,
        ]);

        return $producto;
    }

    public function test_la_pagina_carga(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/compra-semanal')->assertOk();
    }

    public function test_agrega_las_cantidades_del_mismo_producto_en_la_semana(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Mismo producto en dos comidas distintas: 600 g + 700 g = 1300 g.
        $producto = Producto::create([
            'nombre' => 'Pollo', 'unidad' => 'g', 'tamano_porcion' => 100,
            'calorias' => 100, 'proteinas' => 10, 'carbohidratos' => 0, 'grasas' => 0,
            'precio_total' => 6990, 'cantidad_comprada' => 1000, 'user_id' => $user->id,
        ]);

        foreach (['almuerzo' => 600, 'cena' => 700] as $slot => $cantidad) {
            $comida = Comida::create(['nombre' => 'C '.$slot, 'user_id' => $user->id]);
            DetalleComida::create(['comida_id' => $comida->id, 'producto_id' => $producto->id, 'cantidad' => $cantidad]);
            PlanComida::create(['user_id' => $user->id, 'fecha' => $this->lunes(), 'slot' => $slot, 'comida_id' => $comida->id]);
        }

        $items = Livewire::test(CompraSemanal::class)->instance()->lista();

        $this->assertCount(1, $items);
        $this->assertEqualsWithDelta(1300.0, $items[0]['cantidad'], 0.001);
        // 1300 g con paquetes de 1000 g => 2 paquetes.
        $this->assertSame(2, $items[0]['paquetes']);
        // Gasto real = 2 × 6990; consumido = 1300 × (6990/1000).
        $this->assertEqualsWithDelta(13980.0, $items[0]['gasto_real'], 0.001);
        $this->assertEqualsWithDelta(9087.0, $items[0]['costo_proporcional'], 0.001);
    }

    public function test_el_resumen_suma_el_gasto_real_y_el_consumido(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // 1200 g con paquete de 1000 => 2 paquetes (13980); consumido 1200×6.99 = 8388.
        $this->planificar($user, 'almuerzo', 1200);
        // 500 g con paquete de 1000 => 1 paquete (6990); consumido 500×6.99 = 3495.
        $this->planificar($user, 'cena', 500);

        $resumen = Livewire::test(CompraSemanal::class)->instance()->resumen();

        // 13980 + 6990.
        $this->assertEqualsWithDelta(20970.0, $resumen['gasto_real'], 0.001);
        $this->assertEqualsWithDelta(11883.0, $resumen['costo_proporcional'], 0.001);
        $this->assertSame(3, $resumen['paquetes']);
        $this->assertSame(2, $resumen['a_comprar']);
        $this->assertSame(2, $resumen['total']);
    }

    public function test_omitir_un_producto_lo_saca_del_total(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->planificar($user, 'almuerzo', 1200); // 13980, se conserva
        $omitir = $this->planificar($user, 'cena', 500);         // 6990, se omite

        $componente = Livewire::test(CompraSemanal::class);
        $componente->call('alternar', $omitir->id);

        $this->assertDatabaseHas('compra_omisiones', [
            'user_id' => $user->id, 'inicio_semana' => $this->lunes(), 'producto_id' => $omitir->id,
        ]);

        $resumen = $componente->instance()->resumen();
        $this->assertEqualsWithDelta(13980.0, $resumen['gasto_real'], 0.001);
        $this->assertSame(1, $resumen['a_comprar']);
        $this->assertSame(1, $resumen['omitidos']);
        $this->assertSame(2, $resumen['total']); // sigue visible, solo desmarcado
    }

    public function test_alternar_dos_veces_vuelve_a_incluir(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $producto = $this->planificar($user, 'almuerzo', 1200);

        $componente = Livewire::test(CompraSemanal::class);
        $componente->call('alternar', $producto->id)->call('alternar', $producto->id);

        $this->assertDatabaseMissing('compra_omisiones', [
            'user_id' => $user->id, 'producto_id' => $producto->id,
        ]);
    }

    public function test_incluir_todos_borra_las_omisiones_de_la_semana(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $a = $this->planificar($user, 'almuerzo', 1200);
        $b = $this->planificar($user, 'cena', 500);

        $componente = Livewire::test(CompraSemanal::class);
        $componente->call('alternar', $a->id)->call('alternar', $b->id);
        $this->assertSame(2, CompraOmision::count());

        $componente->call('incluirTodos');
        $this->assertSame(0, CompraOmision::count());
    }

    public function test_la_omision_es_por_semana(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $producto = $this->planificar($user, 'almuerzo', 1200);

        // Omitir en la semana actual.
        Livewire::test(CompraSemanal::class)->call('alternar', $producto->id);

        // En la semana siguiente el mismo producto no está omitido (si estuviera planificado).
        $omitidoOtraSemana = CompraOmision::where('producto_id', $producto->id)
            ->where('inicio_semana', Carbon::parse($this->lunes())->addWeek()->toDateString())
            ->exists();

        $this->assertFalse($omitidoOtraSemana);
    }

    public function test_solo_ve_el_plan_propio(): void
    {
        $ana = User::factory()->create();
        $beto = User::factory()->create();

        // Plan de Beto en la semana actual.
        $this->actingAs($beto);
        $this->planificar($beto, 'almuerzo', 1200);

        // Ana no ve nada.
        $this->actingAs($ana);
        $items = Livewire::test(CompraSemanal::class)->instance()->lista();

        $this->assertCount(0, $items);
    }

    public function test_producto_sin_cantidad_comprada_no_rompe_el_calculo(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->planificar($user, 'almuerzo', 300, ['cantidad_comprada' => 0]);

        $items = Livewire::test(CompraSemanal::class)->instance()->lista();

        $this->assertSame(0, $items[0]['paquetes']);
        $this->assertEqualsWithDelta(0.0, $items[0]['gasto_real'], 0.001);
        $this->assertEqualsWithDelta(0.0, $items[0]['costo_proporcional'], 0.001);
    }
}
