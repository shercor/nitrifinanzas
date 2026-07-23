<?php

namespace Tests\Feature;

use App\Filament\Resources\Comidas\Pages\EditComida;
use App\Filament\Resources\Comidas\RelationManagers\DetallesRelationManager;
use App\Models\Comida;
use App\Models\DetalleComida;
use App\Models\Producto;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    private function producto(array $overrides = []): Producto
    {
        return Producto::create(array_merge([
            'nombre' => 'Pollo', 'categoria' => 'proteina', 'unidad' => 'g',
            'calorias' => 165, 'proteinas' => 31,
            'carbohidratos' => 0, 'grasas' => 3.6, 'precio_total' => 6990,
            'cantidad_comprada' => 1000,
        ], $overrides));
    }

    public function test_la_pagina_de_login_del_panel_carga(): void
    {
        $this->get('/admin/login')->assertOk();
    }

    public function test_el_listado_de_productos_renderiza_con_datos(): void
    {
        $this->actingAs($this->admin());
        $this->producto();

        $this->get('/admin/productos')
            ->assertOk()
            ->assertSee('Pollo');
    }

    public function test_el_formulario_de_producto_con_imagen_y_link_carga(): void
    {
        $this->actingAs($this->admin());
        $producto = $this->producto(['link_referencia' => 'https://example.com/pollo']);

        $this->get('/admin/productos/create')->assertOk();
        $this->get("/admin/productos/{$producto->id}/edit")->assertOk();
    }

    public function test_el_listado_de_comidas_renderiza_con_totales(): void
    {
        $this->actingAs($this->admin());
        $producto = $this->producto();
        $comida = Comida::create(['nombre' => 'Plato de prueba', 'tipo' => 'almuerzo']);
        DetalleComida::create([
            'comida_id' => $comida->id, 'producto_id' => $producto->id, 'cantidad' => 200,
        ]);

        // Ejercita los accessors calorias_totales / proteinas_totales / costo_total (CLP).
        $this->get('/admin/comidas')->assertOk();
    }

    public function test_editar_una_comida_muestra_el_relation_manager_de_detalles(): void
    {
        $this->actingAs($this->admin());
        $producto = $this->producto();
        $comida = Comida::create(['nombre' => 'Plato de prueba', 'tipo' => 'cena']);
        DetalleComida::create([
            'comida_id' => $comida->id, 'producto_id' => $producto->id, 'cantidad' => 150,
        ]);

        $this->get("/admin/comidas/{$comida->id}/edit")->assertOk();
    }

    public function test_agregar_detalle_por_porciones_convierte_a_cantidad(): void
    {
        $this->actingAs($this->admin());
        $producto = $this->producto(['tamano_porcion' => 150]);
        $comida = Comida::create(['nombre' => 'Plato de prueba', 'tipo' => 'almuerzo']);

        Livewire::test(DetallesRelationManager::class, [
            'ownerRecord' => $comida,
            'pageClass' => EditComida::class,
        ])->callAction(TestAction::make('create')->table(), data: [
            'producto_id' => $producto->id,
            'modo' => 'porciones',
            'porciones' => 1.5,
        ]);

        $detalle = $comida->detalles()->first();
        $this->assertNotNull($detalle);
        $this->assertEqualsWithDelta(225.0, $detalle->cantidad, 0.001); // 1,5 × 150
    }

    public function test_agregar_detalle_por_cantidad_exacta(): void
    {
        $this->actingAs($this->admin());
        $producto = $this->producto(['tamano_porcion' => 150]);
        $comida = Comida::create(['nombre' => 'Plato de prueba', 'tipo' => 'cena']);

        Livewire::test(DetallesRelationManager::class, [
            'ownerRecord' => $comida,
            'pageClass' => EditComida::class,
        ])->callAction(TestAction::make('create')->table(), data: [
            'producto_id' => $producto->id,
            'modo' => 'cantidad',
            'cantidad' => 200,
        ]);

        $detalle = $comida->detalles()->first();
        $this->assertNotNull($detalle);
        $this->assertEqualsWithDelta(200.0, $detalle->cantidad, 0.001);
    }
}
