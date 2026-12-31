<?php

namespace App\Filament\Petani\Resources\PengajuanSayas\Pages;

use App\Filament\Petani\Resources\PengajuanSayas\PengajuanSayaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPengajuanSayas extends ListRecords
{
    protected static string $resource = PengajuanSayaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Buat pengajuan')];
    }
}
