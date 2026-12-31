<?php

namespace App\Filament\Admin\Resources\KelompokTanis\Pages;

use App\Filament\Admin\Resources\KelompokTanis\KelompokTaniResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKelompokTanis extends ListRecords
{
    protected static string $resource = KelompokTaniResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
