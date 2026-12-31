<?php

namespace App\Filament\Admin\Resources\JenisPupuks\Pages;

use App\Filament\Admin\Resources\JenisPupuks\JenisPupukResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListJenisPupuks extends ListRecords
{
    protected static string $resource = JenisPupukResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
