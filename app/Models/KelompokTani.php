<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KelompokTani extends Model
{
    use HasFactory;

    protected $table = 'kelompok_tani';

    protected $guarded = [];

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class);
    }

    public function ketua(): BelongsTo
    {
        return $this->belongsTo(Petani::class, 'ketua_id');
    }

    public function keanggotaan(): HasMany
    {
        return $this->hasMany(Keanggotaan::class);
    }

    public function dokumenRdkk(): HasMany
    {
        return $this->hasMany(DokumenRdkk::class);
    }
}
