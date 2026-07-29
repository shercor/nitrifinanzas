<?php

namespace App\Filament\Resources\Comidas;

use App\Filament\Resources\Comidas\Pages\CreateComida;
use App\Filament\Resources\Comidas\Pages\EditComida;
use App\Filament\Resources\Comidas\Pages\ListComidas;
use App\Filament\Resources\Comidas\RelationManagers\DetallesRelationManager;
use App\Filament\Resources\Comidas\Schemas\ComidaForm;
use App\Filament\Resources\Comidas\Tables\ComidasTable;
use App\Models\Comida;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ComidaResource extends Resource
{
    protected static ?string $model = Comida::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'nombre';

    protected static ?string $navigationLabel = 'Comidas (platos)';

    public static function form(Schema $schema): Schema
    {
        return ComidaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ComidasTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            DetallesRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        // Eager load para los totales calculados (calorías/proteínas/costo).
        // Scope: solo las comidas del usuario actual y las universales (sin dueño).
        return parent::getEloquentQuery()
            ->visiblesPara(auth()->id())
            ->with('detalles.producto');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListComidas::route('/'),
            'create' => CreateComida::route('/create'),
            'edit' => EditComida::route('/{record}/edit'),
        ];
    }
}
