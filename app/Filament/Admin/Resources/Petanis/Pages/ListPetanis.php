<?php

namespace App\Filament\Admin\Resources\Petanis\Pages;

use App\Filament\Admin\Resources\Petanis\PetaniResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPetanis extends ListRecords
{
    protected static string $resource = PetaniResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
