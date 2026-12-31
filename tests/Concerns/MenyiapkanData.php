<?php

namespace Tests\Concerns;

use App\Models\Alokasi;
use App\Models\JenisPupuk;
use App\Models\Keanggotaan;
use App\Models\KelompokTani;
use App\Models\Petani;
use App\Models\Rdkk;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

trait MenyiapkanData
{
    protected function siapkanMaster(): void
    {
        $this->seed(DatabaseSeeder::class);
    }

    protected function buatAdmin(): User
    {
        return User::query()->where('username', 'admin')->firstOrFail();
    }

    protected function buatUserPetani(?Petani $petani = null, string $role = 'petani'): User
    {
        $petani ??= Petani::factory()->create();

        $user = User::query()->create([
            'name' => $petani->nama,
            'username' => $petani->nik,
            'password' => 'password',
            'petani_id' => $petani->id,
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }

    protected function buatAlokasi(?int $alokasiKg = 100, ?Petani $petani = null, int $tahun = 2026): Alokasi
    {
        $petani ??= Petani::factory()->create();
        $kelompok = KelompokTani::factory()->create(['desa_id' => $petani->desa_id]);
        $anggota = Keanggotaan::query()->create([
            'petani_id' => $petani->id,
            'kelompok_tani_id' => $kelompok->id,
            'tahun' => $tahun,
        ]);
        $dokumen = $kelompok->dokumenRdkk()->create(['tahun' => $tahun, 'komoditas' => 'Padi']);
        $rdkk = Rdkk::query()->create([
            'dokumen_id' => $dokumen->id,
            'keanggotaan_id' => $anggota->id,
            'komoditas' => 'Padi',
            'luas_ha' => 1,
        ]);

        return Alokasi::query()->create([
            'rdkk_id' => $rdkk->id,
            'jenis_pupuk_id' => JenisPupuk::query()->where('kode', 'UREA')->value('id'),
            'musim_tanam' => 1,
            'kebutuhan_kg' => 150,
            'alokasi_kg' => $alokasiKg,
        ]);
    }
}
