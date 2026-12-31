<?php

namespace Tests\Feature;

use App\Enums\JenisStatusPenebusan;
use App\Filament\Admin\Pages\InputRdkk;
use App\Filament\Petani\Resources\RiwayatPenebusans\Pages\ListRiwayatPenebusans;
use App\Models\Desa;
use App\Models\KelompokTani;
use App\Models\Petani;
use App\Services\PenebusanService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MenyiapkanData;
use Tests\TestCase;

class PanelFilamentTest extends TestCase
{
    use MenyiapkanData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanMaster();
    }

    public function test_semua_halaman_admin_terbuka(): void
    {
        $this->actingAs($this->buatAdmin());

        foreach (['desas', 'jenis-pupuks', 'kelompok-tanis', 'petanis', 'users', 'alokasis', 'penebusans', 'penebusans/create', 'log-perubahan', 'input-rdkk', 'import-rdkk'] as $path) {
            $this->get("/admin/{$path}")->assertOk();
        }
    }

    public function test_input_rdkk_manual_menyimpan_data_dan_alokasi(): void
    {
        Filament::setCurrentPanel('admin');
        $desa = Desa::factory()->create();
        $kelompok = KelompokTani::factory()->create(['desa_id' => $desa->id]);

        Livewire::actingAs($this->buatAdmin())
            ->test(InputRdkk::class)
            ->fillForm([
                'tahun' => 2026,
                'desa_id' => $desa->id,
                'kelompok_tani_id' => $kelompok->id,
                'komoditas' => 'Padi',
                'total_kertas' => ['UREA' => 150],
                'baris' => [
                    ['nik' => '3300000000000001', 'nama' => 'Petani Contoh', 'luas_ha' => 1, 'urea_mt1' => 150],
                ],
            ])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('dokumen_rdkk', ['kelompok_tani_id' => $kelompok->id, 'status' => 'final']);
        $this->assertDatabaseHas('alokasi', ['kebutuhan_kg' => 150, 'musim_tanam' => 1]);
    }

    public function test_petani_melihat_beranda_dan_riwayat_serta_menyanggah(): void
    {
        $user = $this->buatUserPetani();
        $alokasi = $this->buatAlokasi(100, $user->petani);
        $penebusan = app(PenebusanService::class)->catat([
            'alokasi_id' => $alokasi->id,
            'tanggal_tebus' => '2026-03-01',
            'jumlah_kg' => 25,
        ], $this->buatAdmin());

        $this->actingAs($user)->get('/petani')->assertOk()->assertSee('75');

        Filament::setCurrentPanel('petani');
        Livewire::actingAs($user)
            ->test(ListRiwayatPenebusans::class)
            ->assertCanSeeTableRecords([$penebusan])
            ->callTableAction('tidakSesuai', $penebusan, ['alasan' => 'Jumlah salah']);

        $this->assertSame(JenisStatusPenebusan::Disanggah, $penebusan->fresh()->status);
    }

    public function test_riwayat_petani_tidak_memuat_data_petani_lain(): void
    {
        $a = $this->buatUserPetani();
        $b = Petani::factory()->create();
        $alokasiB = $this->buatAlokasi(100, $b);
        $penebusanB = app(PenebusanService::class)->catat([
            'alokasi_id' => $alokasiB->id,
            'tanggal_tebus' => '2026-03-01',
            'jumlah_kg' => 10,
        ], $this->buatAdmin());

        Filament::setCurrentPanel('petani');
        Livewire::actingAs($a)
            ->test(ListRiwayatPenebusans::class)
            ->assertCanNotSeeTableRecords([$penebusanB]);
    }
}
