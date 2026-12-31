<?php

namespace App\Filament\Admin\Resources\Penebusans\Pages;

use App\Filament\Admin\Resources\Penebusans\PenebusanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPenebusans extends ListRecords
{
    protected static string $resource = PenebusanResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Catat penebusan')];
    }
}
