<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class LaporanExport implements FromArray, WithHeadings
{
    /**
     * @param  Collection<int, array<string, mixed>>  $baris
     */
    public function __construct(private Collection $baris) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Tahun', 'Desa', 'Kelompok', 'Petani', 'NIK', 'Pupuk', 'Kebutuhan (kg)', 'Alokasi (kg)', 'Terpakai (kg)', 'Sisa (kg)'];
    }

    /**
     * @return list<list<mixed>>
     */
    public function array(): array
    {
        return $this->baris->map(fn (array $b) => [
            $b['tahun'], $b['desa'], $b['kelompok'], $b['petani'], $b['nik'], $b['pupuk'],
            $b['kebutuhan_kg'], $b['alokasi_kg'] ?? 'belum ditetapkan', $b['terpakai_kg'], $b['sisa_kg'] ?? '-',
        ])->all();
    }
}
