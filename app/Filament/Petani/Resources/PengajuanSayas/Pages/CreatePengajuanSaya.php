<?php

namespace App\Filament\Petani\Resources\PengajuanSayas\Pages;

use App\Filament\Petani\Resources\PengajuanSayas\PengajuanSayaResource;
use App\Models\KelompokTani;
use App\Services\PengajuanService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePengajuanSaya extends CreateRecord
{
    protected static string $resource = PengajuanSayaResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $petani = auth()->user()->petani;
        $kelompok = filled($data['kelompok_tani_id'] ?? null) ? KelompokTani::query()->find($data['kelompok_tani_id']) : null;
        $service = app(PengajuanService::class);

        if ($data['jenis'] === 'kelompok') {
            return $service->ajukanMasukKelompok($petani, $kelompok, (int) $data['tahun']);
        }

        return $service->ajukanKuota($petani, $kelompok, (int) $data['tahun'], [
            'komoditas' => $data['komoditas'],
            'luas_ha' => $data['luas_ha'],
            'kebutuhan' => array_values($data['kebutuhan'] ?? []),
            'catatan' => $data['catatan'] ?? null,
        ]);
    }
}
