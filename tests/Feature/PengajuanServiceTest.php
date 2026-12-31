<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\KelompokTani;
use App\Models\Petani;
use App\Services\PengajuanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\MenyiapkanData;
use Tests\TestCase;

class PengajuanServiceTest extends TestCase
{
    use MenyiapkanData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanMaster();
    }

    public function test_alur_masuk_kelompok_dari_ketua_sampai_admin_membuat_keanggotaan(): void
    {
        $ketua = $this->buatUserPetani(null, 'ketua_kelompok');
        $kelompok = KelompokTani::factory()->create(['ketua_id' => $ketua->petani_id]);
        $pemohon = Petani::factory()->create();
        $service = app(PengajuanService::class);

        $pengajuan = $service->ajukanMasukKelompok($pemohon, $kelompok, 2026);
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->status);

        $service->setujuiKetua($pengajuan, $ketua);
        $this->assertSame(StatusPengajuan::DisetujuiKetua, $pengajuan->fresh()->status);

        $service->setujuiAdmin($pengajuan, $this->buatAdmin(), 'Sudah diperiksa PPL');

        $this->assertSame(StatusPengajuan::Disetujui, $pengajuan->fresh()->status);
        $this->assertDatabaseHas('keanggotaan', ['petani_id' => $pemohon->id, 'kelompok_tani_id' => $kelompok->id, 'tahun' => 2026]);
        $this->assertSame(2, $pengajuan->verifikasi()->count());
    }

    public function test_admin_tidak_bisa_menyetujui_sebelum_ketua_jika_kelompok_punya_ketua(): void
    {
        $ketua = $this->buatUserPetani(null, 'ketua_kelompok');
        $kelompok = KelompokTani::factory()->create(['ketua_id' => $ketua->petani_id]);
        $pengajuan = app(PengajuanService::class)->ajukanMasukKelompok(Petani::factory()->create(), $kelompok, 2026);

        $this->expectException(ValidationException::class);

        app(PengajuanService::class)->setujuiAdmin($pengajuan, $this->buatAdmin());
    }

    public function test_ketua_kelompok_lain_ditolak(): void
    {
        $ketua = $this->buatUserPetani(null, 'ketua_kelompok');
        $lain = $this->buatUserPetani(null, 'ketua_kelompok');
        $kelompok = KelompokTani::factory()->create(['ketua_id' => $ketua->petani_id]);
        $pengajuan = app(PengajuanService::class)->ajukanMasukKelompok(Petani::factory()->create(), $kelompok, 2026);

        $this->assertFalse($lain->can('verifikasiKetua', $pengajuan));
        $this->assertTrue($ketua->can('verifikasiKetua', $pengajuan));

        $this->expectException(ValidationException::class);

        app(PengajuanService::class)->setujuiKetua($pengajuan, $lain);
    }

    public function test_penolakan_wajib_beralasan_dan_mengakhiri_pengajuan(): void
    {
        $ketua = $this->buatUserPetani(null, 'ketua_kelompok');
        $kelompok = KelompokTani::factory()->create(['ketua_id' => $ketua->petani_id]);
        $service = app(PengajuanService::class);
        $pengajuan = $service->ajukanMasukKelompok(Petani::factory()->create(), $kelompok, 2026);

        try {
            $service->tolakPengajuan($pengajuan, $ketua, 'ketua', ' ');
            $this->fail('Penolakan tanpa alasan seharusnya ditolak.');
        } catch (ValidationException) {
        }

        $service->tolakPengajuan($pengajuan, $ketua, 'ketua', 'Lahan di luar desa');

        $this->assertSame(StatusPengajuan::Ditolak, $pengajuan->fresh()->status);
        $this->assertDatabaseMissing('keanggotaan', ['petani_id' => $pengajuan->petani_id]);
    }

    public function test_pengajuan_ganda_untuk_kelompok_sama_ditolak(): void
    {
        $kelompok = KelompokTani::factory()->create();
        $petani = Petani::factory()->create();
        $service = app(PengajuanService::class);
        $service->ajukanMasukKelompok($petani, $kelompok, 2026);

        $this->expectException(ValidationException::class);

        $service->ajukanMasukKelompok($petani, $kelompok, 2026);
    }

    public function test_pengajuan_kuota_tersimpan_dengan_detail(): void
    {
        $pengajuan = app(PengajuanService::class)->ajukanKuota(Petani::factory()->create(), null, 2026, [
            'komoditas' => 'Padi',
            'luas_ha' => 1.5,
        ]);

        $this->assertSame('kuota', $pengajuan->jenis);
        $this->assertSame('Padi', $pengajuan->fresh()->detail['komoditas']);
    }
}
