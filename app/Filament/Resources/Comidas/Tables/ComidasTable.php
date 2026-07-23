<?php

namespace App\Filament\Resources\Comidas\Tables;

use App\Models\Comida;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ComidasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Eager load para que los totales calculados no disparen N+1.
            ->modifyQueryUsing(fn ($query) => $query->with('detalles.producto')->withCount('planes'))
            ->columns([
                TextColumn::make('nombre')
                    ->label('Plato')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('tipo')
                    ->label('Momento sugerido')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Comida::TIPOS[$state] ?? '—'),

                // Totales calculados (accessors), no persistidos.
                TextColumn::make('calorias_totales')
                    ->label('Calorías')
                    ->numeric(decimalPlaces: 0),

                TextColumn::make('proteinas_totales')
                    ->label('Proteínas (g)')
                    ->numeric(decimalPlaces: 1),

                TextColumn::make('costo_total')
                    ->label('Costo')
                    ->money(currency: 'CLP', locale: 'es_CL'),

                // Cuántas veces está asignado el plato en el plan semanal.
                TextColumn::make('planes_count')
                    ->label('En el plan')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'gray')
                    ->formatStateUsing(fn (int $state): string => $state === 0
                        ? 'Sin asignar'
                        : $state.' '.($state === 1 ? 'día' : 'días')),

                TextColumn::make('nota')
                    ->label('Nota')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Actualizado')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('nombre')
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
