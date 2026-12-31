<?php

namespace App\Filament\Petani\Pages;

use App\Models\Alokasi;
use App\Models\KelompokTani;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class KelompokSaya extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $navigationLabel = 'Kelompok saya';

    protected static ?string $title = 'Kelompok Saya';

    protected string $view = 'filament.petani.pages.kelompok-saya';

    public ?int $tahun = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('ketua_kelompok') ?? false;
    }

    public function mount(): void
    {
        $this->tahun = (int) now()->format('Y');
    }

    /**
     * @return Collection<int, KelompokTani>
     */
    public function daftarKelompok(): Collection
    {
        return KelompokTani::query()->where('ketua_id', auth()->user()->petani_id)->get();
    }

    /**
     * @return Collection<int, array{petani: string, luas: string, kebutuhan: array<string, int>}>
     */
    public function rekap(KelompokTani $kelompok): Collection
    {
        return $kelompok->keanggotaan()
            ->where('tahun', $this->tahun)
            ->with(['petani', 'rdkk.alokasi.jenisPupuk'])
            ->get()
            ->map(fn ($anggota) => [
                'petani' => $anggota->petani->nama,
                'luas' => (string) $anggota->rdkk->sum('luas_ha'),
                'kebutuhan' => $anggota->rdkk->flatMap->alokasi
                    ->groupBy(fn (Alokasi $a) => $a->jenisPupuk->nama)
                    ->map(fn ($g) => (int) $g->sum('kebutuhan_kg'))
                    ->all(),
            ]);
    }
}
