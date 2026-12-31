<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rdkk extends Model
{
    protected $table = 'rdkk';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['luas_ha' => 'decimal:3'];
    }

    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(DokumenRdkk::class, 'dokumen_id');
    }

    public function keanggotaan(): BelongsTo
    {
        return $this->belongsTo(Keanggotaan::class);
    }

    public function alokasi(): HasMany
    {
        return $this->hasMany(Alokasi::class);
    }
}
