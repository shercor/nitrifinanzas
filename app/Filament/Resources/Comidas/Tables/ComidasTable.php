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
            ->modifyQueryUsing(fn ($query) => $query->with('detalles.producto'))
            ->columns([
                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date()
                    ->sortable(),

                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Comida::TIPOS[$state] ?? $state),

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
            ->defaultSort('fecha', 'desc')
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
