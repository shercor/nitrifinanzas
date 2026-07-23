<?php

namespace App\Filament\Resources\Productos\Schemas;

use App\Models\Producto;
use Filament\Forms\Components\FileUpload;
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

                FileUpload::make('imagen')
                    ->label('Imagen')
                    ->helperText('Opcional. Se recorta a cuadrado antes de guardar.')
                    ->image()
                    ->disk('public')
                    ->directory('productos')
                    ->visibility('public')
                    ->imageEditor()
                    ->imageAspectRatio('1:1')
                    ->automaticallyOpenImageEditorForAspectRatio()
                    ->imagePreviewHeight('150'),

                TextInput::make('link_referencia')
                    ->label('Link de referencia')
                    ->helperText('Opcional. URL externa donde ver/comprar el producto.')
                    ->url()
                    ->maxLength(2048),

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

                TextInput::make('tamano_porcion')
                    ->label('Tamaño de una porción')
                    ->helperText('Tu ración habitual, en la unidad del producto. Los macros de abajo son POR esta porción.')
                    ->numeric()
                    ->minValue(0.01)
                    ->default(100)
                    ->required(),

                TextInput::make('calorias')
                    ->label('Calorías (por porción)')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),

                TextInput::make('proteinas')
                    ->label('Proteínas (g, por porción)')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),

                TextInput::make('carbohidratos')
                    ->label('Carbohidratos (g, por porción)')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),

                TextInput::make('grasas')
                    ->label('Grasas (g, por porción)')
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
