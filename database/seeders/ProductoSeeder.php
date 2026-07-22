<?php

namespace Database\Seeders;

use App\Models\Producto;
use Illuminate\Database\Seeder;

class ProductoSeeder extends Seeder
{
    public function run(): void
    {
        // Valores aproximados: reemplazar luego por los reales (precios en CLP).
        $productos = [
            ['nombre' => 'Pechuga de pollo', 'categoria' => 'proteina',     'unidad' => 'g',      'porcion_nutricional' => 100, 'tamano_porcion' => 150, 'calorias' => 165, 'proteinas' => 31,  'carbohidratos' => 0,   'grasas' => 3.6, 'precio_total' => 6990, 'cantidad_comprada' => 1000],
            ['nombre' => 'Huevo',            'categoria' => 'proteina',     'unidad' => 'unidad', 'porcion_nutricional' => 1,   'tamano_porcion' => 1,   'calorias' => 72,  'proteinas' => 6.3, 'carbohidratos' => 0.4, 'grasas' => 4.8, 'precio_total' => 3500, 'cantidad_comprada' => 12],
            ['nombre' => 'Arroz cocido',     'categoria' => 'carbohidrato', 'unidad' => 'g',      'porcion_nutricional' => 100, 'tamano_porcion' => 150, 'calorias' => 130, 'proteinas' => 2.7, 'carbohidratos' => 28,  'grasas' => 0.3, 'precio_total' => 1490, 'cantidad_comprada' => 1000],
            ['nombre' => 'Palta',            'categoria' => 'grasa',        'unidad' => 'g',      'porcion_nutricional' => 100, 'tamano_porcion' => 50,  'calorias' => 160, 'proteinas' => 2,   'carbohidratos' => 9,   'grasas' => 15,  'precio_total' => 2500, 'cantidad_comprada' => 500],
            ['nombre' => 'Leche',            'categoria' => 'lacteo',       'unidad' => 'ml',     'porcion_nutricional' => 100, 'tamano_porcion' => 200, 'calorias' => 62,  'proteinas' => 3.2, 'carbohidratos' => 4.8, 'grasas' => 3.3, 'precio_total' => 1200, 'cantidad_comprada' => 1000],
            ['nombre' => 'Manzana',          'categoria' => 'fruta',        'unidad' => 'g',      'porcion_nutricional' => 100, 'tamano_porcion' => 150, 'calorias' => 52,  'proteinas' => 0.3, 'carbohidratos' => 14,  'grasas' => 0.2, 'precio_total' => 1990, 'cantidad_comprada' => 1000],
        ];

        foreach ($productos as $p) {
            // Idempotente: no duplica si el seeder se corre más de una vez.
            Producto::updateOrCreate(['nombre' => $p['nombre']], $p);
        }
    }
}
