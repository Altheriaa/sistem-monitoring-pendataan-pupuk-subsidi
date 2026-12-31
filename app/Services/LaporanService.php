<?php

namespace App\Services;

use App\Models\Alokasi;
use Illuminate\Support\Collection;

class LaporanService
{
    /**
     * Ringkasan per petani dan jenis pupuk (semua MT dijumlahkan).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function baris(?int $tahun = null, ?int $desaId = null, ?int $kelompokId = null, ?int $petaniId = null): Collection
    {
        $alokasi = Alokasi::query()
            ->with(['jenisPupuk', 'rdkk.keanggotaan.petani.desa', 'rdkk.keanggotaan.kelompokTani'])
            ->withSum(['penebusan as terpakai' => fn ($q) => $q->where('status', '!=', 'dibatalkan')], 'jumlah_kg')
            ->whereHas('rdkk.keanggotaan', function ($q) use ($tahun, $desaId, $kelompokId, $petaniId) {
                $q->when($tahun, fn ($q) => $q->where('tahun', $tahun))
                    ->when($kelompokId, fn ($q) => $q->where('kelompok_tani_id', $kelompokId))
                    ->when($petaniId, fn ($q) => $q->where('petani_id', $petaniId))
                    ->when($desaId, fn ($q) => $q->whereHas('petani', fn ($p) => $p->where('desa_id', $desaId)));
            })
            ->get();

        return $alokasi
            ->groupBy(fn (Alokasi $a) => $a->rdkk->keanggotaan->tahun.'|'.$a->rdkk->keanggotaan->petani_id.'|'.$a->jenis_pupuk_id)
            ->map(function (Collection $grup): array {
                $pertama = $grup->first();
                $anggota = $pertama->rdkk->keanggotaan;
                $ditetapkan = $grup->whereNotNull('alokasi_kg');
                $terpakai = (int) $grup->sum('terpakai');

                return [
                    'tahun' => $anggota->tahun,
                    'desa' => $anggota->petani->desa->nama,
                    'kelompok' => $anggota->kelompokTani->nama,
                    'petani' => $anggota->petani->nama,
                    'nik' => $anggota->petani->nikTersamar(),
                    'pupuk' => $pertama->jenisPupuk->nama,
                    'kebutuhan_kg' => (int) $grup->sum('kebutuhan_kg'),
                    'alokasi_kg' => $ditetapkan->isEmpty() ? null : (int) $ditetapkan->sum('alokasi_kg'),
                    'terpakai_kg' => $terpakai,
                    'sisa_kg' => $ditetapkan->isEmpty() ? null : (int) $ditetapkan->sum('alokasi_kg') - $terpakai,
                ];
            })
            ->sortBy(['desa', 'kelompok', 'petani', 'pupuk'])
            ->values();
    }
}
