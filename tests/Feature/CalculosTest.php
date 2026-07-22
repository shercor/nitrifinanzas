<?php

namespace Tests\Feature;

use App\Models\Comida;
use App\Models\DetalleComida;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalculosTest extends TestCase
{
    use RefreshDatabase;

    public function test_calcula_calorias_y_proteinas_de_una_porcion_segun_la_cantidad(): void
    {
        $producto = Producto::create([
            'nombre' => 'Test', 'unidad' => 'g', 'porcion_nutricional' => 100,
            'calorias' => 165, 'proteinas' => 31, 'carbohidratos' => 0, 'grasas' => 3.6,
            'precio_total' => 6990, 'cantidad_comprada' => 1000,
        ]);
        $comida = Comida::create(['fecha' => now(), 'tipo' => 'almuerzo']);
        $detalle = DetalleComida::create([
            'comida_id' => $comida->id, 'producto_id' => $producto->id, 'cantidad' => 200,
        ]);

        // 200 g = 2 porciones de 100 g => 165*2 y 31*2
        $this->assertEqualsWithDelta(330.0, $detalle->calorias, 0.001);
        $this->assertEqualsWithDelta(62.0, $detalle->proteinas, 0.001);
    }

    public function test_calcula_el_costo_de_una_porcion_segun_el_precio_del_producto(): void
    {
        $producto = Producto::create([
            'nombre' => 'Test', 'unidad' => 'g', 'porcion_nutricional' => 100,
            'calorias' => 0, 'proteinas' => 0, 'carbohidratos' => 0, 'grasas' => 0,
            'precio_total' => 6990, 'cantidad_comprada' => 1000, // $6,99 por gramo
        ]);
        $comida = Comida::create(['fecha' => now(), 'tipo' => 'almuerzo']);
        $detalle = DetalleComida::create([
            'comida_id' => $comida->id, 'producto_id' => $producto->id, 'cantidad' => 200,
        ]);

        $this->assertEqualsWithDelta(1398.0, $detalle->costo, 0.001); // 6.99 * 200
    }

    public function test_calcula_costo_calorias_y_proteinas_por_porcion(): void
    {
        $producto = Producto::create([
            'nombre' => 'Test', 'unidad' => 'g',
            'porcion_nutricional' => 100, 'tamano_porcion' => 150, // macros por 100 g, ración 150 g
            'calorias' => 165, 'proteinas' => 31, 'carbohidratos' => 0, 'grasas' => 3.6,
            'precio_total' => 6990, 'cantidad_comprada' => 1000, // $6,99 por gramo
        ]);

        $this->assertEqualsWithDelta(1048.5, $producto->costo_por_porcion, 0.001);   // 6.99 * 150
        $this->assertEqualsWithDelta(247.5, $producto->calorias_por_porcion, 0.001); // 165 * 1.5
        $this->assertEqualsWithDelta(46.5, $producto->proteinas_por_porcion, 0.001); // 31 * 1.5
    }

    public function test_convierte_la_cantidad_consumida_a_numero_de_porciones(): void
    {
        $producto = Producto::create([
            'nombre' => 'Test', 'unidad' => 'g',
            'porcion_nutricional' => 100, 'tamano_porcion' => 150,
            'calorias' => 165, 'proteinas' => 31, 'carbohidratos' => 0, 'grasas' => 3.6,
            'precio_total' => 6990, 'cantidad_comprada' => 1000,
        ]);
        $comida = Comida::create(['fecha' => now(), 'tipo' => 'almuerzo']);

        // 225 g / (150 g por porción) = 1,5 porciones
        $detalle = DetalleComida::create([
            'comida_id' => $comida->id, 'producto_id' => $producto->id, 'cantidad' => 225,
        ]);

        $this->assertEqualsWithDelta(1.5, $detalle->porciones, 0.001);
        // El costo de esas 1,5 porciones = costo_por_porcion * porciones
        $this->assertEqualsWithDelta(1572.75, $detalle->costo, 0.001); // 1048.5 * 1.5
    }

    public function test_suma_los_totales_de_una_comida_a_partir_de_sus_detalles(): void
    {
        $comida = Comida::create(['fecha' => now(), 'tipo' => 'cena']);
        $a = Producto::create(['nombre' => 'A', 'unidad' => 'g', 'porcion_nutricional' => 100, 'calorias' => 100, 'proteinas' => 10, 'carbohidratos' => 0, 'grasas' => 0, 'precio_total' => 1000, 'cantidad_comprada' => 1000]);
        $b = Producto::create(['nombre' => 'B', 'unidad' => 'g', 'porcion_nutricional' => 100, 'calorias' => 200, 'proteinas' => 5,  'carbohidratos' => 0, 'grasas' => 0, 'precio_total' => 2000, 'cantidad_comprada' => 1000]);
        DetalleComida::create(['comida_id' => $comida->id, 'producto_id' => $a->id, 'cantidad' => 100]);
        DetalleComida::create(['comida_id' => $comida->id, 'producto_id' => $b->id, 'cantidad' => 100]);

        $comida->load('detalles.producto');
        $this->assertEqualsWithDelta(300.0, $comida->calorias_totales, 0.001);
        $this->assertEqualsWithDelta(15.0, $comida->proteinas_totales, 0.001);
        $this->assertEqualsWithDelta(300.0, $comida->costo_total, 0.001); // 1*100 + 2*100
    }
}
