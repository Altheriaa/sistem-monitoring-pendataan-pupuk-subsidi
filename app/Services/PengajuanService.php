<?php

namespace App\Services;

use App\Enums\StatusPengajuan;
use App\Models\Keanggotaan;
use App\Models\KelompokTani;
use App\Models\Pengajuan;
use App\Models\Petani;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengajuanService
{
    public function ajukanMasukKelompok(Petani $petani, KelompokTani $kelompok, int $tahun): Pengajuan
    {
        $sudahAnggota = Keanggotaan::query()
            ->where(['petani_id' => $petani->id, 'kelompok_tani_id' => $kelompok->id, 'tahun' => $tahun])
            ->exists();

        $menunggu = Pengajuan::query()
            ->where(['petani_id' => $petani->id, 'jenis' => 'kelompok', 'kelompok_tani_id' => $kelompok->id, 'tahun' => $tahun])
            ->whereIn('status', [StatusPengajuan::Diajukan->value, StatusPengajuan::DisetujuiKetua->value])
            ->exists();

        if ($sudahAnggota || $menunggu) {
            $this->tolak('kelompok_tani_id', 'Anda sudah menjadi anggota atau masih punya pengajuan yang berjalan untuk kelompok ini.');
        }

        return $this->buat($petani, 'kelompok', $kelompok, $tahun, null);
    }

    /**
     * @param  array{komoditas: string, luas_ha: float|int|string, kebutuhan?: list<array{jenis_pupuk_id: int, kg: int}>}  $detail
     */
    public function ajukanKuota(Petani $petani, ?KelompokTani $kelompok, int $tahun, array $detail): Pengajuan
    {
        if (! is_numeric($detail['luas_ha'] ?? null) || (float) $detail['luas_ha'] <= 0) {
            $this->tolak('luas_ha', 'Luas lahan harus lebih dari 0.');
        }

        return $this->buat($petani, 'kuota', $kelompok, $tahun, $detail);
    }

    public function setujuiKetua(Pengajuan $pengajuan, User $ketua, ?string $catatan = null): Pengajuan
    {
        return DB::transaction(function () use ($pengajuan, $ketua, $catatan): Pengajuan {
            $baru = Pengajuan::query()->lockForUpdate()->findOrFail($pengajuan->id);

            if ($baru->status !== StatusPengajuan::Diajukan) {
                $this->tolak('status', 'Pengajuan tidak berada pada tahap ketua.');
            }

            $this->pastikanKetuaKelompok($baru, $ketua);

            $baru->verifikasi()->create(['user_id' => $ketua->id, 'tahap' => 'ketua', 'keputusan' => 'setuju', 'catatan' => $catatan]);
            $baru->update(['status' => StatusPengajuan::DisetujuiKetua]);

            return $baru;
        });
    }

    public function setujuiAdmin(Pengajuan $pengajuan, User $admin, ?string $catatan = null): Pengajuan
    {
        $baru = DB::transaction(function () use ($pengajuan, $admin, $catatan): Pengajuan {
            $baru = Pengajuan::query()->lockForUpdate()->findOrFail($pengajuan->id);

            $tanpaKetua = $baru->kelompokTani?->ketua_id === null;
            $bolehLangsung = $baru->status === StatusPengajuan::Diajukan && $tanpaKetua;

            if ($baru->status !== StatusPengajuan::DisetujuiKetua && ! $bolehLangsung) {
                $this->tolak('status', 'Pengajuan belum disetujui ketua kelompok.');
            }

            $baru->verifikasi()->create(['user_id' => $admin->id, 'tahap' => 'admin', 'keputusan' => 'setuju', 'catatan' => $catatan]);
            $baru->update(['status' => StatusPengajuan::Disetujui]);

            if ($baru->jenis === 'kelompok') {
                Keanggotaan::query()->firstOrCreate([
                    'petani_id' => $baru->petani_id,
                    'kelompok_tani_id' => $baru->kelompok_tani_id,
                    'tahun' => $baru->tahun,
                ]);
            }

            return $baru;
        });

        $this->beritahu($baru, 'Pengajuan disetujui');

        return $baru;
    }

    public function tolakPengajuan(Pengajuan $pengajuan, User $pemeriksa, string $tahap, string $alasan): Pengajuan
    {
        $alasan = trim($alasan);

        if ($alasan === '') {
            $this->tolak('catatan', 'Alasan penolakan wajib diisi.');
        }

        $baru = DB::transaction(function () use ($pengajuan, $pemeriksa, $tahap, $alasan): Pengajuan {
            $baru = Pengajuan::query()->lockForUpdate()->findOrFail($pengajuan->id);

            if (in_array($baru->status, [StatusPengajuan::Disetujui, StatusPengajuan::Ditolak], true)) {
                $this->tolak('status', 'Pengajuan sudah selesai diproses.');
            }

            if ($tahap === 'ketua') {
                $this->pastikanKetuaKelompok($baru, $pemeriksa);
            }

            $baru->verifikasi()->create(['user_id' => $pemeriksa->id, 'tahap' => $tahap, 'keputusan' => 'tolak', 'catatan' => $alasan]);
            $baru->update(['status' => StatusPengajuan::Ditolak]);

            return $baru;
        });

        $this->beritahu($baru, 'Pengajuan ditolak');

        return $baru;
    }

    /**
     * @param  array<string, mixed>|null  $detail
     */
    private function buat(Petani $petani, string $jenis, ?KelompokTani $kelompok, int $tahun, ?array $detail): Pengajuan
    {
        $pengajuan = Pengajuan::query()->create([
            'petani_id' => $petani->id,
            'jenis' => $jenis,
            'kelompok_tani_id' => $kelompok?->id,
            'tahun' => $tahun,
            'detail' => $detail,
            'status' => StatusPengajuan::Diajukan,
        ]);

        $penerima = $kelompok?->ketua?->user ?? null;

        if ($penerima !== null) {
            Notification::make()->title('Pengajuan baru menunggu persetujuan')->sendToDatabase($penerima);
        }

        return $pengajuan;
    }

    private function pastikanKetuaKelompok(Pengajuan $pengajuan, User $ketua): void
    {
        $kelompok = $pengajuan->kelompokTani;

        if ($kelompok === null || $ketua->petani_id === null || $kelompok->ketua_id !== $ketua->petani_id) {
            $this->tolak('status', 'Anda bukan ketua kelompok ini.');
        }
    }

    private function beritahu(Pengajuan $pengajuan, string $judul): void
    {
        $user = $pengajuan->petani->user;
        $catatan = $pengajuan->verifikasi()->latest('id')->value('catatan');

        if ($user !== null) {
            Notification::make()->title($judul)->body($catatan)->sendToDatabase($user);
        }
    }

    private function tolak(string $field, string $pesan): never
    {
        throw ValidationException::withMessages([$field => $pesan]);
    }
}
