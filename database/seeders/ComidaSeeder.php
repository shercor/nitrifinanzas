<?php

namespace Database\Seeders;

use App\Models\Comida;
use App\Models\DetalleComida;
use App\Models\Producto;
use Illuminate\Database\Seeder;

class ComidaSeeder extends Seeder
{
    public function run(): void
    {
        // Platos de ejemplo. Las cantidades van en PORCIONES del producto;
        // se convierten a la unidad de medida al guardar el detalle.
        $comidas = [
            [
                'nombre' => 'Pollo con arroz',
                'tipo' => 'almuerzo',
                'productos' => ['Pechuga de pollo' => 1, 'Arroz cocido' => 1],
            ],
            [
                'nombre' => 'Huevos revueltos',
                'tipo' => 'desayuno',
                'productos' => ['Huevo' => 2],
            ],
            [
                'nombre' => 'Leche con manzana',
                'tipo' => 'colacion_am',
                'productos' => ['Leche' => 1, 'Manzana' => 1],
            ],
            [
                'nombre' => 'Palta con huevo',
                'tipo' => 'cena',
                'productos' => ['Palta' => 1, 'Huevo' => 1],
            ],
            [
                'nombre' => 'Manzana',
                'tipo' => 'colacion_pm',
                'productos' => ['Manzana' => 1],
            ],
        ];

        foreach ($comidas as $datos) {
            // Idempotente: no duplica si el seeder se corre más de una vez.
            $comida = Comida::updateOrCreate(
                ['nombre' => $datos['nombre']],
                ['tipo' => $datos['tipo']],
            );

            foreach ($datos['productos'] as $nombreProducto => $porciones) {
                $producto = Producto::where('nombre', $nombreProducto)->first();

                if (! $producto) {
                    continue; // el producto de ejemplo fue renombrado o borrado
                }

                DetalleComida::updateOrCreate(
                    ['comida_id' => $comida->id, 'producto_id' => $producto->id],
                    ['cantidad' => $porciones * $producto->tamano_porcion],
                );
            }
        }
    }
}
