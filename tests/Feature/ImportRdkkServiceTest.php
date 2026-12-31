<?php

namespace Tests\Feature;

use App\Models\Alokasi;
use App\Models\KelompokTani;
use App\Services\ImportRdkkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\Concerns\MenyiapkanData;
use Tests\TestCase;

class ImportRdkkServiceTest extends TestCase
{
    use MenyiapkanData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanMaster();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function barisKelompok(int $jumlahPetani, int $totalHa): array
    {
        $baris = [];
        $sisaHa = $totalHa;

        for ($i = 1; $i <= $jumlahPetani; $i++) {
            $sisaPetani = $jumlahPetani - $i;
            $luas = $sisaPetani === 0 ? $sisaHa : max(1, min($sisaHa - $sisaPetani, 2));
            $sisaHa -= $luas;

            $baris[] = [
                'nik' => str_pad((string) (3300000000000000 + $i), 16, '0', STR_PAD_LEFT),
                'nama' => "Petani Contoh {$i}",
                'luas_ha' => $luas,
                'urea_mt1' => 150 * $luas,
                'npk_mt1' => 300 * $luas,
                'organik_mt1' => 1000 * $luas,
            ];
        }

        return $baris;
    }

    public function test_contoh_kelompok_1_menghasilkan_total_sesuai_lembar(): void
    {
        $service = app(ImportRdkkService::class);
        $baris = $service->normalisasi($this->barisKelompok(16, 21));
        $kelompok = KelompokTani::factory()->create();

        $dokumen = $service->simpan($kelompok, 2026, 'Padi', $baris, ['UREA' => 3150, 'NPK' => 6300, 'ORGANIK' => 21000]);

        $this->assertSame('final', $dokumen->status);
        $this->assertSame(['UREA' => 3150, 'NPK' => 6300, 'ORGANIK' => 21000], array_intersect_key($service->totalPerPupuk($baris), array_flip(['UREA', 'NPK', 'ORGANIK'])));
        $this->assertSame(16, $dokumen->rdkk()->count());
        $this->assertSame(3150, (int) Alokasi::query()->whereHas('jenisPupuk', fn ($q) => $q->where('kode', 'UREA'))->sum('kebutuhan_kg'));
    }

    public function test_contoh_kelompok_2_menghasilkan_total_sesuai_lembar(): void
    {
        $service = app(ImportRdkkService::class);
        $baris = $service->normalisasi($this->barisKelompok(18, 27));
        $total = $service->totalPerPupuk($baris);

        $this->assertSame(4050, $total['UREA']);
        $this->assertSame(8100, $total['NPK']);
        $this->assertSame(27000, $total['ORGANIK']);
    }

    public function test_total_berbeda_dengan_kertas_menyimpan_draf(): void
    {
        $service = app(ImportRdkkService::class);
        $baris = $service->normalisasi($this->barisKelompok(16, 21));

        $dokumen = $service->simpan(KelompokTani::factory()->create(), 2026, 'Padi', $baris, ['UREA' => 3000]);

        $this->assertSame('draf', $dokumen->status);
    }

    public function test_nik_bukan_16_digit_atau_dobel_ditolak(): void
    {
        $service = app(ImportRdkkService::class);
        $baris = $service->normalisasi([
            ['nik' => '123', 'nama' => 'A', 'luas_ha' => '1'],
            ['nik' => '3300000000000001', 'nama' => 'B', 'luas_ha' => '1'],
            ['nik' => '3300000000000001', 'nama' => 'C', 'luas_ha' => '1'],
        ]);

        $kesalahan = $service->validasi($baris);

        $this->assertCount(2, $kesalahan);

        $this->expectException(InvalidArgumentException::class);
        $service->simpan(KelompokTani::factory()->create(), 2026, 'Padi', $baris);
    }

    public function test_format_angka_indonesia(): void
    {
        $service = app(ImportRdkkService::class);

        $this->assertSame(1.0, $service->angkaDesimal('1,000'));
        $this->assertSame(1.5, $service->angkaDesimal('1,5'));
        $this->assertSame(1000, $service->angkaBulat('1.000'));
        $this->assertSame(3150, $service->angkaBulat('3.150'));
    }

    public function test_mt_bernilai_nol_tidak_disimpan_dan_impor_ulang_tidak_menghapus_alokasi_resmi(): void
    {
        $service = app(ImportRdkkService::class);
        $kelompok = KelompokTani::factory()->create();
        $baris = $service->normalisasi([
            ['nik' => '3300000000000001', 'nama' => 'A', 'luas_ha' => '1', 'urea_mt1' => '150', 'urea_mt2' => '0'],
        ]);

        $service->simpan($kelompok, 2026, 'Padi', $baris);
        $this->assertSame(1, Alokasi::query()->count());

        Alokasi::query()->update(['alokasi_kg' => 120]);
        $service->simpan($kelompok, 2026, 'Padi', $baris);

        $this->assertSame(1, Alokasi::query()->count());
        $this->assertSame(120, Alokasi::query()->first()->alokasi_kg);
    }
}
