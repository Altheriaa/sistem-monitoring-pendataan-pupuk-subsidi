<?php

namespace App\Services;

use App\Models\Alokasi;
use App\Models\DokumenRdkk;
use App\Models\JenisPupuk;
use App\Models\Keanggotaan;
use App\Models\KelompokTani;
use App\Models\Petani;
use App\Models\Rdkk;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class ImportRdkkService
{
    /**
     * Baca file Excel menjadi baris mentah (semua sel dibaca sebagai teks).
     *
     * @return list<array<string, mixed>>
     */
    public function bacaExcel(string $path): array
    {
        $import = new class extends DefaultValueBinder implements WithCustomValueBinder, WithHeadingRow
        {
            public function bindValue(Cell $cell, mixed $value): bool
            {
                $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

                return true;
            }
        };

        $baris = Excel::toArray($import, $path)[0] ?? [];

        return array_values(array_filter($baris, fn (array $row) => filled($row['nik'] ?? null) || filled($row['nama'] ?? null)));
    }

    /**
     * @param  list<array<string, mixed>>  $barisMentah
     * @return list<array<string, mixed>>
     */
    public function normalisasi(array $barisMentah): array
    {
        $kolom = $this->kolomPupuk();

        return array_map(function (array $row) use ($kolom): array {
            $hasil = [
                'nik' => preg_replace('/\s+/', '', (string) ($row['nik'] ?? '')),
                'nama' => trim((string) ($row['nama'] ?? '')),
                'luas_ha' => $this->angkaDesimal($row['luas_ha'] ?? 0),
                'subsektor' => filled($row['subsektor'] ?? null) ? trim((string) $row['subsektor']) : null,
            ];

            foreach (array_keys($kolom) as $key) {
                $hasil[$key] = $this->angkaBulat($row[$key] ?? 0);
            }

            return $hasil;
        }, $barisMentah);
    }

    /**
     * @param  list<array<string, mixed>>  $baris  baris yang sudah dinormalisasi
     * @return list<string>
     */
    public function validasi(array $baris): array
    {
        $kesalahan = [];
        $sudahAda = [];

        if ($baris === []) {
            return ['Tidak ada baris petani.'];
        }

        foreach ($baris as $i => $row) {
            $no = $i + 1;
            $nik = $row['nik'] ?? '';

            if (! preg_match('/^\d{16}$/', $nik)) {
                $kesalahan[] = "Baris {$no}: NIK harus 16 digit.";
            } elseif (isset($sudahAda[$nik])) {
                $kesalahan[] = "Baris {$no}: NIK dobel dengan baris {$sudahAda[$nik]}.";
            } else {
                $sudahAda[$nik] = $no;
            }

            if (($row['nama'] ?? '') === '') {
                $kesalahan[] = "Baris {$no}: nama kosong.";
            }

            if (! is_numeric($row['luas_ha'] ?? null) || (float) $row['luas_ha'] <= 0) {
                $kesalahan[] = "Baris {$no}: luas harus lebih dari 0.";
            }
        }

        return $kesalahan;
    }

    /**
     * Jumlah kebutuhan per kode pupuk (semua MT).
     *
     * @param  list<array<string, mixed>>  $baris
     * @return array<string, int>
     */
    public function totalPerPupuk(array $baris): array
    {
        $total = [];

        foreach ($this->kolomPupuk() as $key => $info) {
            $total[$info['kode']] = ($total[$info['kode']] ?? 0) + array_sum(array_column($baris, $key));
        }

        return $total;
    }

    /**
     * Bandingkan total hitungan dengan total di lembar kertas. Kosong berarti cocok.
     *
     * @param  array<string, int>  $hitung
     * @param  array<string, int|string>  $kertas
     * @return list<string>
     */
    public function selisihTotal(array $hitung, array $kertas): array
    {
        $selisih = [];

        foreach ($kertas as $kode => $nilai) {
            if (! filled($nilai)) {
                continue;
            }

            if ((int) $nilai !== (int) ($hitung[$kode] ?? 0)) {
                $selisih[] = "{$kode}: kertas {$nilai} kg, hitungan ".($hitung[$kode] ?? 0).' kg.';
            }
        }

        return $selisih;
    }

    /**
     * @param  list<array<string, mixed>>  $baris  baris yang sudah dinormalisasi
     * @param  array<string, int|string>|null  $totalKertas
     */
    public function simpan(
        KelompokTani $kelompok,
        int $tahun,
        string $komoditas,
        array $baris,
        ?array $totalKertas = null,
        string $sumber = 'manual',
        ?User $oleh = null,
        ?string $fileFoto = null,
    ): DokumenRdkk {
        $kesalahan = $this->validasi($baris);

        if ($kesalahan !== []) {
            throw new \InvalidArgumentException(implode("\n", $kesalahan));
        }

        $totalKertas = array_filter($totalKertas ?? [], fn ($v) => filled($v));
        $cocok = $this->selisihTotal($this->totalPerPupuk($baris), $totalKertas) === [];
        $kolom = $this->kolomPupuk();
        $pupukIds = JenisPupuk::query()->pluck('id', 'kode');

        return DB::transaction(function () use ($kelompok, $tahun, $komoditas, $baris, $totalKertas, $sumber, $oleh, $fileFoto, $cocok, $kolom, $pupukIds): DokumenRdkk {
            $dokumen = DokumenRdkk::query()->updateOrCreate(
                ['kelompok_tani_id' => $kelompok->id, 'tahun' => $tahun, 'komoditas' => $komoditas],
                array_filter([
                    'sumber' => $sumber,
                    'status' => $cocok ? 'final' : 'draf',
                    'total_kertas' => $totalKertas ?: null,
                    'file_foto' => $fileFoto,
                    'created_by' => $oleh?->id,
                ], fn ($v) => $v !== null) + ['status' => $cocok ? 'final' : 'draf'],
            );

            foreach ($baris as $row) {
                $petani = Petani::query()->firstOrCreate(
                    ['nik' => $row['nik']],
                    ['nama' => $row['nama'], 'desa_id' => $kelompok->desa_id],
                );

                $keanggotaan = Keanggotaan::query()->firstOrCreate([
                    'petani_id' => $petani->id,
                    'kelompok_tani_id' => $kelompok->id,
                    'tahun' => $tahun,
                ]);

                $rdkk = Rdkk::query()->updateOrCreate(
                    ['keanggotaan_id' => $keanggotaan->id, 'komoditas' => $komoditas],
                    ['dokumen_id' => $dokumen->id, 'subsektor' => $row['subsektor'] ?? null, 'luas_ha' => $row['luas_ha']],
                );

                foreach ($kolom as $key => $info) {
                    $kg = (int) ($row[$key] ?? 0);

                    if ($kg <= 0 || ! isset($pupukIds[$info['kode']])) {
                        continue;
                    }

                    Alokasi::query()->updateOrCreate(
                        ['rdkk_id' => $rdkk->id, 'jenis_pupuk_id' => $pupukIds[$info['kode']], 'musim_tanam' => $info['mt']],
                        ['kebutuhan_kg' => $kg],
                    );
                }
            }

            return $dokumen;
        });
    }

    /**
     * @return array<string, array{kode: string, mt: int}>
     */
    public function kolomPupuk(): array
    {
        $kolom = [];

        foreach (JenisPupuk::query()->orderBy('id')->pluck('kode') as $kode) {
            foreach ([1, 2, 3] as $mt) {
                $kolom[strtolower($kode).'_mt'.$mt] = ['kode' => $kode, 'mt' => $mt];
            }
        }

        return $kolom;
    }

    /** "1,000" berarti 1 ha. */
    public function angkaDesimal(mixed $nilai): float
    {
        $teks = str_replace(',', '.', trim((string) $nilai));

        return is_numeric($teks) ? (float) $teks : 0.0;
    }

    /** "1.000" berarti 1000 kg. */
    public function angkaBulat(mixed $nilai): int
    {
        $teks = str_replace(['.', ','], '', trim((string) $nilai));

        return ctype_digit($teks) ? (int) $teks : 0;
    }
}
