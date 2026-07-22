<?php

namespace App\Filament\Resources\Productos\Schemas;

use App\Models\Producto;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProductoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nombre')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(255),

                Select::make('categoria')
                    ->label('Categoría')
                    ->options(Producto::CATEGORIAS)
                    ->searchable()
                    ->native(false)
                    ->placeholder('Sin categoría'), // nullable

                Select::make('unidad')
                    ->label('Unidad de medida')
                    ->options(Producto::UNIDADES)
                    ->default('g')
                    ->native(false)
                    ->required(),

                // Valores nutricionales POR la porción de referencia.
                TextInput::make('porcion_nutricional')
                    ->label('Porción de referencia (macros)')
                    ->helperText('Los macros de abajo son POR esta cantidad (ej. por 100 g).')
                    ->numeric()
                    ->minValue(1)
                    ->default(100)
                    ->required(),

                TextInput::make('tamano_porcion')
                    ->label('Tamaño de una porción')
                    ->helperText('Tu ración habitual, en la unidad del producto. Base del costo y las calorías por porción.')
                    ->numeric()
                    ->minValue(0.01)
                    ->default(100)
                    ->required(),

                TextInput::make('calorias')
                    ->label('Calorías')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),

                TextInput::make('proteinas')
                    ->label('Proteínas (g)')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),

                TextInput::make('carbohidratos')
                    ->label('Carbohidratos (g)')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),

                TextInput::make('grasas')
                    ->label('Grasas (g)')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),

                // Precio actual único: lo pagado por una cantidad comprada.
                TextInput::make('precio_total')
                    ->label('Precio pagado (CLP)')
                    ->helperText('Total pagado por la cantidad comprada.')
                    ->prefix('$')
                    ->numeric()
                    ->minValue(0)
                    ->step(1)
                    ->default(0)
                    ->required(),

                TextInput::make('cantidad_comprada')
                    ->label('Cantidad comprada')
                    ->helperText('En la unidad de medida del producto.')
                    ->numeric()
                    ->minValue(0.01)
                    ->default(1)
                    ->required(),
            ]);
    }
}
