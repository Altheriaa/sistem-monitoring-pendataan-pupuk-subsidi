<?php

namespace Tests\Feature;

use App\Enums\JenisStatusPenebusan;
use App\Models\Penebusan;
use App\Services\PenebusanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\MenyiapkanData;
use Tests\TestCase;

class PenebusanServiceTest extends TestCase
{
    use MenyiapkanData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanMaster();
    }

    private function catat(int $alokasiId, int $jumlah, ?string $bukti = null): Penebusan
    {
        return app(PenebusanService::class)->catat([
            'alokasi_id' => $alokasiId,
            'tanggal_tebus' => '2026-03-01',
            'jumlah_kg' => $jumlah,
            'no_bukti' => $bukti,
        ], $this->buatAdmin());
    }

    public function test_penebusan_dalam_batas_tersimpan_dan_mengurangi_sisa(): void
    {
        $alokasi = $this->buatAlokasi(100);

        $penebusan = $this->catat($alokasi->id, 40);

        $this->assertSame(JenisStatusPenebusan::Tercatat, $penebusan->status);
        $this->assertSame(60, $alokasi->fresh()->sisaKg());
    }

    public function test_penebusan_melebihi_sisa_ditolak(): void
    {
        $alokasi = $this->buatAlokasi(100);
        $this->catat($alokasi->id, 70);

        $this->expectException(ValidationException::class);

        $this->catat($alokasi->id, 31);
    }

    public function test_total_tidak_pernah_melampaui_alokasi_pada_input_beruntun(): void
    {
        $alokasi = $this->buatAlokasi(100);
        $diterima = 0;

        foreach ([60, 30, 30, 20] as $jumlah) {
            try {
                $this->catat($alokasi->id, $jumlah);
                $diterima += $jumlah;
            } catch (ValidationException) {
            }
        }

        $this->assertLessThanOrEqual(100, $diterima);
        $this->assertSame(100 - $diterima, $alokasi->fresh()->sisaKg());
    }

    public function test_alokasi_belum_ditetapkan_tidak_bisa_ditebus(): void
    {
        $alokasi = $this->buatAlokasi(null);

        $this->expectException(ValidationException::class);

        $this->catat($alokasi->id, 10);
    }

    public function test_jumlah_nol_ditolak(): void
    {
        $alokasi = $this->buatAlokasi(100);

        $this->expectException(ValidationException::class);

        $this->catat($alokasi->id, 0);
    }

    public function test_nomor_bukti_dobel_pada_alokasi_sama_ditolak(): void
    {
        $alokasi = $this->buatAlokasi(100);
        $this->catat($alokasi->id, 10, 'INV-1');

        $this->expectException(ValidationException::class);

        $this->catat($alokasi->id, 10, 'INV-1');
    }

    public function test_nomor_bukti_milik_penebusan_batal_boleh_dipakai_lagi(): void
    {
        $alokasi = $this->buatAlokasi(100);
        $pertama = $this->catat($alokasi->id, 10, 'INV-1');
        app(PenebusanService::class)->batalkan($pertama, 'Salah input');

        $kedua = $this->catat($alokasi->id, 10, 'INV-1');

        $this->assertSame('INV-1', $kedua->no_bukti);
    }

    public function test_pembatalan_mengembalikan_sisa_dan_wajib_beralasan(): void
    {
        $alokasi = $this->buatAlokasi(100);
        $penebusan = $this->catat($alokasi->id, 40);

        try {
            app(PenebusanService::class)->batalkan($penebusan, '  ');
            $this->fail('Pembatalan tanpa alasan seharusnya ditolak.');
        } catch (ValidationException) {
        }

        app(PenebusanService::class)->batalkan($penebusan, 'Salah input');

        $this->assertSame(100, $alokasi->fresh()->sisaKg());
        $this->assertSame(JenisStatusPenebusan::Dibatalkan, $penebusan->fresh()->status);
    }

    public function test_penebusan_disanggah_tetap_mengurangi_sisa_sampai_diselesaikan(): void
    {
        $alokasi = $this->buatAlokasi(100);
        $penebusan = $this->catat($alokasi->id, 40);

        app(PenebusanService::class)->sanggah($penebusan, 'Saya hanya menerima 30 kg');

        $this->assertSame(60, $alokasi->fresh()->sisaKg());
        $this->assertSame('Saya hanya menerima 30 kg', $penebusan->fresh()->alasan_sanggah);

        app(PenebusanService::class)->selesaikanSanggahan($penebusan, 'Sudah dicek, jumlah benar.');

        $this->assertSame(JenisStatusPenebusan::Tercatat, $penebusan->fresh()->status);
    }

    public function test_sanggahan_wajib_beralasan(): void
    {
        $penebusan = $this->catat($this->buatAlokasi(100)->id, 10);

        $this->expectException(ValidationException::class);

        app(PenebusanService::class)->sanggah($penebusan, '');
    }

    public function test_perubahan_penebusan_tercatat_di_log(): void
    {
        $penebusan = $this->catat($this->buatAlokasi(100)->id, 10);

        app(PenebusanService::class)->batalkan($penebusan, 'Salah input');

        $this->assertDatabaseHas('activity_log', ['subject_type' => Penebusan::class, 'subject_id' => $penebusan->id, 'event' => 'updated']);
    }
}
