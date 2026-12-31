<?php

namespace App\Services;

use App\Enums\JenisStatusPenebusan;
use App\Models\Alokasi;
use App\Models\Penebusan;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenebusanService
{
    /**
     * @param  array{alokasi_id: int, tanggal_tebus: mixed, jumlah_kg: int, no_bukti?: ?string, foto_nota?: ?string}  $data
     */
    public function catat(array $data, ?User $oleh = null): Penebusan
    {
        $penebusan = DB::transaction(function () use ($data, $oleh): Penebusan {
            $alokasi = Alokasi::query()->lockForUpdate()->findOrFail($data['alokasi_id']);

            if ($alokasi->alokasi_kg === null) {
                $this->tolak('alokasi_id', 'Alokasi belum ditetapkan sehingga belum bisa ditebus.');
            }

            $jumlah = (int) $data['jumlah_kg'];
            $sisa = $alokasi->sisaKg();

            if ($jumlah < 1) {
                $this->tolak('jumlah_kg', 'Jumlah penebusan minimal 1 kg.');
            }

            if ($jumlah > $sisa) {
                $this->tolak('jumlah_kg', "Jumlah melebihi sisa alokasi ({$sisa} kg).");
            }

            $noBukti = filled($data['no_bukti'] ?? null) ? trim($data['no_bukti']) : null;

            if ($noBukti !== null) {
                $dobel = $alokasi->penebusan()
                    ->where('no_bukti', $noBukti)
                    ->where('status', '!=', JenisStatusPenebusan::Dibatalkan->value)
                    ->exists();

                if ($dobel) {
                    $this->tolak('no_bukti', 'Nomor bukti sudah dipakai pada alokasi ini.');
                }
            }

            return $alokasi->penebusan()->create([
                'tanggal_tebus' => $data['tanggal_tebus'],
                'jumlah_kg' => $jumlah,
                'no_bukti' => $noBukti,
                'foto_nota' => $data['foto_nota'] ?? null,
                'status' => JenisStatusPenebusan::Tercatat,
                'created_by' => $oleh?->id,
            ]);
        });

        $this->beritahuPetani(
            $penebusan,
            'Penebusan baru dicatat',
            "Penebusan {$penebusan->jumlah_kg} kg tercatat. Mohon periksa dan konfirmasi.",
        );

        return $penebusan;
    }

    public function batalkan(Penebusan $penebusan, string $alasan): Penebusan
    {
        $alasan = trim($alasan);

        if ($alasan === '') {
            $this->tolak('alasan', 'Alasan pembatalan wajib diisi.');
        }

        return DB::transaction(function () use ($penebusan, $alasan): Penebusan {
            $baru = $this->kunci($penebusan);

            if ($baru->status === JenisStatusPenebusan::Dibatalkan) {
                $this->tolak('alasan', 'Penebusan sudah dibatalkan.');
            }

            $baru->update(['status' => JenisStatusPenebusan::Dibatalkan, 'alasan' => $alasan]);

            return $baru;
        });
    }

    public function konfirmasi(Penebusan $penebusan): Penebusan
    {
        return DB::transaction(function () use ($penebusan): Penebusan {
            $baru = $this->kunci($penebusan);

            if ($baru->status !== JenisStatusPenebusan::Tercatat) {
                $this->tolak('status', 'Hanya penebusan berstatus tercatat yang bisa dikonfirmasi.');
            }

            $baru->update(['status' => JenisStatusPenebusan::Dikonfirmasi]);

            return $baru;
        });
    }

    public function sanggah(Penebusan $penebusan, string $alasan): Penebusan
    {
        $alasan = trim($alasan);

        if ($alasan === '') {
            $this->tolak('alasan_sanggah', 'Alasan sanggahan wajib diisi.');
        }

        $baru = DB::transaction(function () use ($penebusan, $alasan): Penebusan {
            $baru = $this->kunci($penebusan);

            if ($baru->status !== JenisStatusPenebusan::Tercatat) {
                $this->tolak('status', 'Hanya penebusan berstatus tercatat yang bisa disanggah.');
            }

            $baru->update(['status' => JenisStatusPenebusan::Disanggah, 'alasan_sanggah' => $alasan]);

            return $baru;
        });

        User::role('admin_kios')->get()->each(function (User $admin) use ($baru): void {
            Notification::make()
                ->title('Penebusan disanggah petani')
                ->body("Penebusan #{$baru->id} disanggah. Mohon diperiksa.")
                ->warning()
                ->sendToDatabase($admin);
        });

        return $baru;
    }

    public function selesaikanSanggahan(Penebusan $penebusan, string $penjelasan): Penebusan
    {
        $penjelasan = trim($penjelasan);

        if ($penjelasan === '') {
            $this->tolak('penjelasan', 'Penjelasan wajib diisi.');
        }

        $baru = DB::transaction(function () use ($penebusan, $penjelasan): Penebusan {
            $baru = $this->kunci($penebusan);

            if ($baru->status !== JenisStatusPenebusan::Disanggah) {
                $this->tolak('status', 'Penebusan ini tidak sedang disanggah.');
            }

            $baru->update(['status' => JenisStatusPenebusan::Tercatat, 'penjelasan' => $penjelasan]);

            return $baru;
        });

        $this->beritahuPetani($baru, 'Sanggahan ditanggapi', $penjelasan);

        return $baru;
    }

    private function kunci(Penebusan $penebusan): Penebusan
    {
        Alokasi::query()->lockForUpdate()->findOrFail($penebusan->alokasi_id);

        return Penebusan::query()->lockForUpdate()->findOrFail($penebusan->id);
    }

    private function beritahuPetani(Penebusan $penebusan, string $judul, string $isi): void
    {
        $user = $penebusan->alokasi->rdkk->keanggotaan->petani->user;

        if ($user === null) {
            return;
        }

        Notification::make()->title($judul)->body($isi)->sendToDatabase($user);
    }

    private function tolak(string $field, string $pesan): never
    {
        throw ValidationException::withMessages([$field => $pesan]);
    }
}
