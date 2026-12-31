<?php

namespace App\Filament\Admin\Resources\Penebusans\Pages;

use App\Filament\Admin\Resources\Penebusans\PenebusanResource;
use App\Services\PenebusanService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePenebusan extends CreateRecord
{
    protected static string $resource = PenebusanResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(PenebusanService::class)->catat($data, auth()->user());
    }
}
