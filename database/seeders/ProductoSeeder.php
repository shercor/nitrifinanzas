<?php

namespace Database\Seeders;

use App\Models\Producto;
use Illuminate\Database\Seeder;

class ProductoSeeder extends Seeder
{
    public function run(): void
    {
        // Valores aproximados, YA ESCALADOS a la ración (tamano_porcion) de cada producto
        // (reemplazar luego por los reales; precios en CLP).
        $productos = [
            ['nombre' => 'Pechuga de pollo', 'categoria' => 'proteina',     'unidad' => 'g',      'tamano_porcion' => 150, 'calorias' => 247.5, 'proteinas' => 46.5, 'carbohidratos' => 0,  'grasas' => 5.4, 'precio_total' => 6990, 'cantidad_comprada' => 1000],
            ['nombre' => 'Huevo',            'categoria' => 'proteina',     'unidad' => 'unidad', 'tamano_porcion' => 1,   'calorias' => 72,    'proteinas' => 6.3,  'carbohidratos' => 0.4, 'grasas' => 4.8, 'precio_total' => 3500, 'cantidad_comprada' => 12],
            ['nombre' => 'Arroz cocido',     'categoria' => 'carbohidrato', 'unidad' => 'g',      'tamano_porcion' => 150, 'calorias' => 195,   'proteinas' => 4.05, 'carbohidratos' => 42,  'grasas' => 0.45, 'precio_total' => 1490, 'cantidad_comprada' => 1000],
            ['nombre' => 'Palta',            'categoria' => 'grasa',        'unidad' => 'g',      'tamano_porcion' => 50,  'calorias' => 80,    'proteinas' => 1,    'carbohidratos' => 4.5, 'grasas' => 7.5,  'precio_total' => 2500, 'cantidad_comprada' => 500],
            ['nombre' => 'Leche',            'categoria' => 'lacteo',       'unidad' => 'ml',     'tamano_porcion' => 200, 'calorias' => 124,   'proteinas' => 6.4,  'carbohidratos' => 9.6, 'grasas' => 6.6,  'precio_total' => 1200, 'cantidad_comprada' => 1000],
            ['nombre' => 'Manzana',          'categoria' => 'fruta',        'unidad' => 'g',      'tamano_porcion' => 150, 'calorias' => 78,    'proteinas' => 0.45, 'carbohidratos' => 21,  'grasas' => 0.3,  'precio_total' => 1990, 'cantidad_comprada' => 1000],
        ];

        foreach ($productos as $p) {
            // Idempotente: no duplica si el seeder se corre más de una vez.
            Producto::updateOrCreate(['nombre' => $p['nombre']], $p);
        }
    }
}
