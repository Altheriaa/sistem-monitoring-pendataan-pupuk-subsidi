<?php

namespace App\Filament\Admin\Resources\JenisPupuks\Pages;

use App\Filament\Admin\Resources\JenisPupuks\JenisPupukResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditJenisPupuk extends EditRecord
{
    protected static string $resource = JenisPupukResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
