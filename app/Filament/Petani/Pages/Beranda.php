<?php

namespace App\Filament\Petani\Pages;

use App\Models\Alokasi;
use App\Models\Keanggotaan;
use BackedEnum;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class Beranda extends Dashboard
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $navigationLabel = 'Beranda';

    protected static ?string $title = 'Sisa Pupuk Subsidi';

    protected string $view = 'filament.petani.pages.beranda';

    public ?int $tahun = null;

    public function mount(): void
    {
        $this->tahun = $this->daftarTahun()->first() ?? (int) now()->format('Y');
    }

    /**
     * @return Collection<int, int>
     */
    public function daftarTahun(): Collection
    {
        return Keanggotaan::query()
            ->where('petani_id', auth()->user()->petani_id)
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->unique()
            ->values();
    }

    /**
     * @return Collection<int, Alokasi>
     */
    public function daftarAlokasi(): Collection
    {
        return Alokasi::query()
            ->whereHas('rdkk.keanggotaan', fn ($q) => $q
                ->where('petani_id', auth()->user()->petani_id)
                ->where('tahun', $this->tahun))
            ->with('jenisPupuk')
            ->withSum(['penebusan as terpakai' => fn ($q) => $q->where('status', '!=', 'dibatalkan')], 'jumlah_kg')
            ->orderBy('jenis_pupuk_id')
            ->orderBy('musim_tanam')
            ->get();
    }
}
