<?php

namespace Tests\Feature;

use App\Models\Penebusan;
use App\Models\Petani;
use App\Services\PenebusanService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MenyiapkanData;
use Tests\TestCase;

class AksesTest extends TestCase
{
    use MenyiapkanData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanMaster();
    }

    private function penebusanMilik(Petani $petani): Penebusan
    {
        $alokasi = $this->buatAlokasi(100, $petani);

        return app(PenebusanService::class)->catat([
            'alokasi_id' => $alokasi->id,
            'tanggal_tebus' => '2026-03-01',
            'jumlah_kg' => 10,
        ], $this->buatAdmin());
    }

    public function test_petani_tidak_bisa_membuka_penebusan_petani_lain(): void
    {
        $a = $this->buatUserPetani();
        $b = $this->buatUserPetani();
        $penebusanB = $this->penebusanMilik($b->petani);

        $this->assertTrue($b->can('view', $penebusanB));
        $this->assertFalse($a->can('view', $penebusanB));
        $this->assertFalse($a->can('respond', $penebusanB));
        $this->assertFalse($a->can('view', $b->petani));
    }

    public function test_petani_tidak_bisa_mengubah_data_penebusan(): void
    {
        $a = $this->buatUserPetani();
        $penebusan = $this->penebusanMilik($a->petani);

        $this->assertFalse($a->can('update', $penebusan));
        $this->assertFalse($a->can('delete', $penebusan));
        $this->assertFalse($a->can('create', Penebusan::class));
    }

    public function test_akses_panel_mengikuti_role_dan_status_aktif(): void
    {
        $petani = $this->buatUserPetani();
        $admin = $this->buatAdmin();

        $this->assertTrue($admin->canAccessPanel(Filament::getPanel('admin')));
        $this->assertFalse($admin->canAccessPanel(Filament::getPanel('petani')));
        $this->assertTrue($petani->canAccessPanel(Filament::getPanel('petani')));
        $this->assertFalse($petani->canAccessPanel(Filament::getPanel('admin')));

        $petani->update(['is_active' => false]);
        $this->assertFalse($petani->canAccessPanel(Filament::getPanel('petani')));
    }

    public function test_halaman_panel_menolak_tamu_dan_role_salah(): void
    {
        $petani = $this->buatUserPetani();

        $this->get('/admin')->assertRedirect();
        $this->actingAs($petani)->get('/admin')->assertForbidden();
        $this->actingAs($petani)->get('/petani')->assertOk();
    }

    public function test_admin_bisa_membuka_panel_admin(): void
    {
        $this->actingAs($this->buatAdmin())->get('/admin')->assertOk();
    }
}
