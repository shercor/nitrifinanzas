<?php

namespace App\Filament\Resources\Comidas\Schemas;

use App\Models\Comida;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ComidaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nombre')
                    ->label('Nombre del plato')
                    ->placeholder('Ej. Arroz con pollo')
                    ->required()
                    ->maxLength(255),

                // La fecha no vive aquí: el plato se asigna a días desde el plan semanal.
                Select::make('tipo')
                    ->label('Momento sugerido')
                    ->helperText('Opcional. Solo ayuda a filtrar al armar el plan semanal.')
                    ->options(Comida::TIPOS)
                    ->native(false)
                    ->placeholder('Cualquiera'),

                TextInput::make('nota')
                    ->label('Nota')
                    ->maxLength(255),
            ]);
    }
}
