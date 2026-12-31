<?php

namespace Tests\Feature;

use App\Models\Pengajuan;
use App\Services\LaporanService;
use App\Services\PenebusanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MenyiapkanData;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use MenyiapkanData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanMaster();
    }

    public function test_laporan_menghitung_terpakai_dan_sisa_tanpa_penebusan_batal(): void
    {
        $alokasi = $this->buatAlokasi(100);
        $service = app(PenebusanService::class);
        $service->catat(['alokasi_id' => $alokasi->id, 'tanggal_tebus' => '2026-03-01', 'jumlah_kg' => 30], $this->buatAdmin());
        $batal = $service->catat(['alokasi_id' => $alokasi->id, 'tanggal_tebus' => '2026-03-02', 'jumlah_kg' => 20], $this->buatAdmin());
        $service->batalkan($batal, 'Salah input');

        $baris = app(LaporanService::class)->baris(2026);

        $this->assertCount(1, $baris);
        $this->assertSame(30, $baris[0]['terpakai_kg']);
        $this->assertSame(70, $baris[0]['sisa_kg']);
        $this->assertStringContainsString('****', $baris[0]['nik']);
    }

    public function test_halaman_laporan_dan_pengajuan_admin_terbuka(): void
    {
        $this->actingAs($this->buatAdmin());

        $this->get('/admin/laporan')->assertOk();
        $this->get('/admin/pengajuans')->assertOk();
    }

    public function test_halaman_petani_ketua_dan_pengajuan_terbuka(): void
    {
        $ketua = $this->buatUserPetani(null, 'ketua_kelompok');
        $this->actingAs($ketua);

        foreach (['pengajuan', 'pengajuan/create', 'persetujuan', 'kelompok-saya', 'riwayat'] as $path) {
            $this->get("/petani/{$path}")->assertOk();
        }

        $this->assertSame(0, Pengajuan::query()->count());
    }

    public function test_petani_biasa_tidak_bisa_membuka_halaman_ketua(): void
    {
        $this->actingAs($this->buatUserPetani());

        $this->get('/petani/persetujuan')->assertForbidden();
        $this->get('/petani/kelompok-saya')->assertForbidden();
    }
}
