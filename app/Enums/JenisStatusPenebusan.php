<?php

namespace App\Enums;

enum JenisStatusPenebusan: string
{
    case Tercatat = 'tercatat';
    case Dikonfirmasi = 'dikonfirmasi';
    case Disanggah = 'disanggah';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Tercatat => 'Tercatat',
            self::Dikonfirmasi => 'Dikonfirmasi',
            self::Disanggah => 'Disanggah',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Tercatat => 'gray',
            self::Dikonfirmasi => 'success',
            self::Disanggah => 'warning',
            self::Dibatalkan => 'danger',
        };
    }
}
