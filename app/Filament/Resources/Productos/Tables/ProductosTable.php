<?php

namespace App\Filament\Resources\Productos\Tables;

use App\Models\Producto;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('imagen')
                    ->label('')
                    ->disk('public')
                    ->imageSize(48)
                    ->square()
                    ->defaultImageUrl(Producto::imagenPorDefectoUrl()),

                TextColumn::make('nombre')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('categoria')
                    ->label('Categoría')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Producto::CATEGORIAS[$state] ?? '—')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('unidad')
                    ->label('Unidad')
                    ->badge(),

                TextColumn::make('tamano_porcion')
                    ->label('Porción')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('calorias')
                    ->label('Calorías / porción')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('proteinas')
                    ->label('Proteínas')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('carbohidratos')
                    ->label('Carbohidratos')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('grasas')
                    ->label('Grasas')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('precio_total')
                    ->label('Precio')
                    ->money(currency: 'CLP', locale: 'es_CL')
                    ->sortable(),

                // Valor calculado (accessor): costo de UNA porción (dato principal).
                TextColumn::make('costo_por_porcion')
                    ->label('Costo / porción')
                    ->money(currency: 'CLP', locale: 'es_CL'),

                // Costo por unidad de medida (base del cálculo), disponible pero oculto.
                TextColumn::make('costo_por_unidad')
                    ->label('Costo / unidad')
                    ->money(currency: 'CLP', locale: 'es_CL')
                    ->toggleable(isToggledHiddenByDefault: true),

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
                Action::make('abrirReferencia')
                    ->label('Referencia')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->visible(fn (Producto $record): bool => filled($record->link_referencia))
                    ->url(fn (Producto $record): ?string => $record->link_referencia)
                    ->openUrlInNewTab()
                    ->requiresConfirmation()
                    ->modalHeading('Vas a salir del sitio')
                    ->modalDescription('Este enlace abre una página externa que no controlamos. ¿Quieres continuar?')
                    ->modalSubmitActionLabel('Sí, abrir'),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
