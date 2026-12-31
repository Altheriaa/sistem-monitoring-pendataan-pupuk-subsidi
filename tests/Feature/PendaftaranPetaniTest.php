<?php

namespace Tests\Feature;

use App\Filament\Auth\RegisterPetani;
use App\Models\Petani;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MenyiapkanData;
use Tests\TestCase;

class PendaftaranPetaniTest extends TestCase
{
    use MenyiapkanData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanMaster();
        Filament::setCurrentPanel('petani');
    }

    public function test_pendaftaran_membuat_akun_nonaktif_terhubung_ke_petani_dengan_nik_sama(): void
    {
        $petani = Petani::factory()->create();

        Livewire::test(RegisterPetani::class)
            ->fillForm([
                'name' => $petani->nama,
                'username' => $petani->nik,
                'password' => 'rahasia123',
                'passwordConfirmation' => 'rahasia123',
            ])
            ->call('register')
            ->assertHasNoFormErrors();

        $user = User::query()->where('username', $petani->nik)->firstOrFail();

        $this->assertFalse($user->is_active);
        $this->assertSame($petani->id, $user->petani_id);
        $this->assertTrue($user->hasRole('petani'));
        $this->assertFalse($user->canAccessPanel(Filament::getPanel('petani')));
        $this->assertGuest();
    }

    public function test_nik_bukan_16_digit_ditolak(): void
    {
        Livewire::test(RegisterPetani::class)
            ->fillForm([
                'name' => 'Petani Contoh',
                'username' => '123',
                'password' => 'rahasia123',
                'passwordConfirmation' => 'rahasia123',
            ])
            ->call('register')
            ->assertHasFormErrors(['username']);
    }
}
