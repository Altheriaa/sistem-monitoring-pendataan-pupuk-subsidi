<?php

namespace App\Enums;

enum StatusPengajuan: string
{
    case Diajukan = 'diajukan';
    case DisetujuiKetua = 'disetujui_ketua';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::DisetujuiKetua => 'Disetujui ketua',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Diajukan => 'gray',
            self::DisetujuiKetua => 'info',
            self::Disetujui => 'success',
            self::Ditolak => 'danger',
        };
    }
}
