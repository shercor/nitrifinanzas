<?php

namespace App\Filament\Resources\Comidas\Pages;

use App\Filament\Resources\Comidas\ComidaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListComidas extends ListRecords
{
    protected static string $resource = ComidaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
