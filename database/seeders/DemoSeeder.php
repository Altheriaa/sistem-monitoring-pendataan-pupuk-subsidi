<?php

namespace Database\Seeders;

use App\Models\Desa;
use App\Models\KelompokTani;
use App\Models\User;
use App\Services\ImportRdkkService;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Data samaran untuk demo. Jangan memasukkan data asli petani.
     */
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $desa = Desa::query()->firstOrCreate(['kode' => 'DS-001'], ['nama' => 'Desa Contoh', 'kecamatan' => 'Kecamatan Contoh']);
        $kelompok = KelompokTani::query()->firstOrCreate(['kode' => 'KT-001'], ['desa_id' => $desa->id, 'nama' => 'Kelompok Tani Contoh']);

        $baris = [];

        for ($i = 1; $i <= 5; $i++) {
            $baris[] = [
                'nik' => '33000000000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'nama' => "Petani Contoh {$i}",
                'luas_ha' => 1,
                'urea_mt1' => 150,
                'npk_mt1' => 300,
                'organik_mt1' => 1000,
            ];
        }

        $service = app(ImportRdkkService::class);
        $service->simpan($kelompok, (int) now()->format('Y'), 'Padi', $service->normalisasi($baris), null, 'manual');

        $petani = $kelompok->keanggotaan()->first()?->petani;

        if ($petani !== null) {
            $user = User::query()->firstOrCreate(
                ['username' => $petani->nik],
                ['name' => $petani->nama, 'password' => 'password', 'petani_id' => $petani->id, 'is_active' => true],
            );
            $user->assignRole('petani');
        }
    }
}
