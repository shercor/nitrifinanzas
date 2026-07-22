<?php

namespace App\Filament\Resources\Comidas\Schemas;

use App\Models\Comida;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ComidaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('fecha')
                    ->label('Fecha')
                    ->default(now())
                    ->required(),

                Select::make('tipo')
                    ->label('Tipo')
                    ->options(Comida::TIPOS)
                    ->native(false)
                    ->required(),

                TextInput::make('nota')
                    ->label('Nota')
                    ->maxLength(255),
            ]);
    }
}
