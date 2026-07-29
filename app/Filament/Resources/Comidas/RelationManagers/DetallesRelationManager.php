<?php

namespace App\Filament\Resources\Comidas\RelationManagers;

use App\Models\Producto;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DetallesRelationManager extends RelationManager
{
    protected static string $relationship = 'detalles';

    protected static ?string $title = 'Productos consumidos';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('producto_id')
                    ->label('Producto')
                    // Solo productos propios o universales; no los privados de otros.
                    ->relationship(
                        'producto',
                        'nombre',
                        fn ($query) => $query->visiblesPara(auth()->id()),
                    )
                    ->searchable()
                    ->preload()
                    ->live()
                    ->required(),

                // Cómo ingresar lo consumido: por porciones o por cantidad exacta.
                ToggleButtons::make('modo')
                    ->label('Ingresar por')
                    ->options(['porciones' => 'Porciones', 'cantidad' => 'Cantidad exacta'])
                    ->default('porciones')
                    ->inline()
                    ->live(),

                TextInput::make('porciones')
                    ->label('N.º de porciones')
                    ->helperText(fn (Get $get): string => self::ayudaPorcion($get('producto_id')))
                    ->numeric()
                    ->minValue(0.01)
                    ->visible(fn (Get $get): bool => $get('modo') !== 'cantidad')
                    ->required(fn (Get $get): bool => $get('modo') !== 'cantidad'),

                TextInput::make('cantidad')
                    ->label('Cantidad exacta')
                    ->helperText('En la unidad de medida del producto (g, ml o unidad).')
                    ->numeric()
                    ->minValue(0.01)
                    ->visible(fn (Get $get): bool => $get('modo') === 'cantidad')
                    ->required(fn (Get $get): bool => $get('modo') === 'cantidad'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            // Eager load producto para los cálculos por fila (evita N+1).
            ->modifyQueryUsing(fn ($query) => $query->with('producto'))
            ->columns([
                TextColumn::make('producto.nombre')
                    ->label('Producto')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('porciones')
                    ->label('Porciones')
                    ->numeric(decimalPlaces: 2),

                TextColumn::make('cantidad')
                    ->label('Cantidad')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true),

                // Valores calculados (accessors de DetalleComida).
                TextColumn::make('calorias')
                    ->label('Calorías')
                    ->numeric(decimalPlaces: 0),

                TextColumn::make('proteinas')
                    ->label('Proteínas (g)')
                    ->numeric(decimalPlaces: 1),

                TextColumn::make('costo')
                    ->label('Costo')
                    ->money(currency: 'CLP', locale: 'es_CL'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->mutateFormDataUsing(fn (array $data): array => self::resolverCantidad($data)),
            ])
            ->recordActions([
                EditAction::make()
                    // Al editar, precarga el modo "porciones" con el equivalente actual.
                    ->mutateRecordDataUsing(function (array $data, $record): array {
                        $tamano = $record->producto?->tamano_porcion ?: 0;
                        $data['modo'] = 'porciones';
                        $data['porciones'] = $tamano > 0 ? round($record->cantidad / $tamano, 4) : null;

                        return $data;
                    })
                    ->mutateFormDataUsing(fn (array $data): array => self::resolverCantidad($data)),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Si el usuario ingresó por porciones, convierte a cantidad (unidad de medida).
     * cantidad es el dato canónico que se persiste.
     */
    protected static function resolverCantidad(array $data): array
    {
        if (($data['modo'] ?? 'porciones') !== 'cantidad') {
            $tamano = Producto::find($data['producto_id'] ?? null)?->tamano_porcion ?: 0;
            $data['cantidad'] = $tamano > 0 ? ($data['porciones'] ?? 0) * $tamano : 0;
        }

        unset($data['modo'], $data['porciones']);

        return $data;
    }

    protected static function ayudaPorcion(?int $productoId): string
    {
        $producto = $productoId ? Producto::find($productoId) : null;

        if (! $producto) {
            return 'Elige un producto para ver el tamaño de su porción.';
        }

        return "1 porción = {$producto->tamano_porcion} {$producto->unidad}. Admite decimales (ej. 1,5).";
    }
}
