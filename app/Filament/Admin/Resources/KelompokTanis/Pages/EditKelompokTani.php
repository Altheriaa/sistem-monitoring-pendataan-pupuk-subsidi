<?php

namespace App\Filament\Admin\Resources\KelompokTanis\Pages;

use App\Filament\Admin\Resources\KelompokTanis\KelompokTaniResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKelompokTani extends EditRecord
{
    protected static string $resource = KelompokTaniResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
