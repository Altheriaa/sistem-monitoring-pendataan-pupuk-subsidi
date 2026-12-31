<?php

namespace App\Filament\Admin\Resources\Petanis\Pages;

use App\Filament\Admin\Resources\Petanis\PetaniResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPetani extends EditRecord
{
    protected static string $resource = PetaniResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
