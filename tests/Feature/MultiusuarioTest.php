<?php

namespace Tests\Feature;

use App\Filament\Pages\PlanificacionSemanal;
use App\Filament\Resources\Productos\Pages\ListProductos;
use App\Models\Comida;
use App\Models\PlanComida;
use App\Models\Producto;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Pertenencia de productos/comidas por usuario y visibilidad de los universales
 * (sin dueño). Ver App\Models\Concerns\PerteneceAUsuario y las policies.
 */
class MultiusuarioTest extends TestCase
{
    use RefreshDatabase;

    private function producto(array $overrides = []): Producto
    {
        return Producto::create(array_merge([
            'nombre' => 'Producto', 'unidad' => 'g', 'tamano_porcion' => 100,
            'calorias' => 165, 'proteinas' => 31, 'carbohidratos' => 0, 'grasas' => 3.6,
            'precio_total' => 6990, 'cantidad_comprada' => 1000,
        ], $overrides));
    }

    public function test_al_crear_un_producto_autenticado_queda_como_dueno(): void
    {
        $ana = User::factory()->create();
        $this->actingAs($ana);

        $producto = $this->producto();

        $this->assertSame($ana->id, $producto->user_id);
        $this->assertFalse($producto->esUniversal());
    }

    public function test_un_producto_creado_sin_sesion_es_universal(): void
    {
        // Como en el seeder: sin usuario autenticado no tiene dueño.
        $producto = $this->producto();

        $this->assertNull($producto->user_id);
        $this->assertTrue($producto->esUniversal());
    }

    public function test_el_scope_visibles_muestra_lo_propio_y_lo_universal_pero_no_lo_ajeno(): void
    {
        $ana = User::factory()->create();
        $beto = User::factory()->create();

        $universal = $this->producto(['nombre' => 'Huevo', 'user_id' => null]);
        $deAna = $this->producto(['nombre' => 'De Ana', 'user_id' => $ana->id]);
        $deBeto = $this->producto(['nombre' => 'De Beto', 'user_id' => $beto->id]);

        $visibles = Producto::visiblesPara($ana->id)->pluck('id');

        $this->assertTrue($visibles->contains($universal->id));
        $this->assertTrue($visibles->contains($deAna->id));
        $this->assertFalse($visibles->contains($deBeto->id));
    }

    public function test_el_listado_de_productos_de_filament_oculta_lo_ajeno(): void
    {
        $ana = User::factory()->create();
        $beto = User::factory()->create();
        $this->producto(['nombre' => 'Manzana universal', 'user_id' => null]);
        $this->producto(['nombre' => 'Secreto de Beto', 'user_id' => $beto->id]);

        $this->actingAs($ana);

        Livewire::test(ListProductos::class)
            ->assertSee('Manzana universal')
            ->assertDontSee('Secreto de Beto');
    }

    public function test_el_universal_es_de_solo_lectura_para_un_usuario_normal(): void
    {
        $ana = User::factory()->create();
        $universal = $this->producto(['user_id' => null]);
        $propio = $this->producto(['nombre' => 'Propio', 'user_id' => $ana->id]);

        $this->assertTrue($ana->can('view', $universal));
        $this->assertFalse($ana->can('update', $universal));
        $this->assertFalse($ana->can('delete', $universal));

        $this->assertTrue($ana->can('update', $propio));
        $this->assertTrue($ana->can('delete', $propio));
    }

    public function test_un_usuario_no_puede_editar_ni_borrar_lo_de_otro(): void
    {
        $ana = User::factory()->create();
        $beto = User::factory()->create();
        $deBeto = $this->producto(['user_id' => $beto->id]);

        $this->assertFalse($ana->can('view', $deBeto));
        $this->assertFalse($ana->can('update', $deBeto));
        $this->assertFalse($ana->can('delete', $deBeto));
    }

    public function test_dos_usuarios_pueden_ocupar_el_mismo_dia_y_slot(): void
    {
        $ana = User::factory()->create();
        $beto = User::factory()->create();
        $lunes = Carbon::today()->startOfWeek(Carbon::MONDAY)->toDateString();

        $comidaAna = Comida::create(['nombre' => 'Plato Ana', 'tipo' => 'almuerzo', 'user_id' => $ana->id]);
        $comidaBeto = Comida::create(['nombre' => 'Plato Beto', 'tipo' => 'almuerzo', 'user_id' => $beto->id]);

        $this->actingAs($ana);
        Livewire::test(PlanificacionSemanal::class)
            ->call('asignarEn', $lunes, 'almuerzo', $comidaAna->id);

        $this->actingAs($beto);
        Livewire::test(PlanificacionSemanal::class)
            ->call('asignarEn', $lunes, 'almuerzo', $comidaBeto->id);

        // El casillero (lunes, almuerzo) coexiste para ambos: una fila por usuario.
        $this->assertSame(2, PlanComida::where('fecha', $lunes)->where('slot', 'almuerzo')->count());
        $this->assertSame(1, PlanComida::where('user_id', $ana->id)->count());
        $this->assertSame(1, PlanComida::where('user_id', $beto->id)->count());
    }

    public function test_el_plan_de_un_usuario_no_ve_ni_toca_el_de_otro(): void
    {
        $ana = User::factory()->create();
        $beto = User::factory()->create();
        $lunes = Carbon::today()->startOfWeek(Carbon::MONDAY)->toDateString();

        $comidaBeto = Comida::create(['nombre' => 'Plato Beto', 'tipo' => 'almuerzo', 'user_id' => $beto->id]);
        $planBeto = PlanComida::create([
            'user_id' => $beto->id, 'fecha' => $lunes, 'slot' => 'almuerzo', 'comida_id' => $comidaBeto->id,
        ]);

        // Ana no puede quitar el casillero de Beto.
        $this->actingAs($ana);
        Livewire::test(PlanificacionSemanal::class)->call('quitar', $planBeto->id);

        $this->assertDatabaseHas('plan_comidas', ['id' => $planBeto->id]);

        // Y no aparece en la semana de Ana.
        $datosAna = Livewire::test(PlanificacionSemanal::class)->instance()->datosSemana();
        $this->assertSame(0, $datosAna['semana']['asignadas']);
    }

    public function test_no_se_puede_asignar_una_comida_ajena_al_plan_propio(): void
    {
        $ana = User::factory()->create();
        $beto = User::factory()->create();
        $lunes = Carbon::today()->startOfWeek(Carbon::MONDAY)->toDateString();

        $comidaBeto = Comida::create(['nombre' => 'Plato Beto', 'tipo' => 'almuerzo', 'user_id' => $beto->id]);

        $this->actingAs($ana);
        Livewire::test(PlanificacionSemanal::class)
            ->call('asignarEn', $lunes, 'almuerzo', $comidaBeto->id);

        // No se asignó nada: la comida no es visible para Ana.
        $this->assertSame(0, PlanComida::count());
    }
}
