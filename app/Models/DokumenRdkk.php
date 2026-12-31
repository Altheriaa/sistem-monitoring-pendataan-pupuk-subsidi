<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DokumenRdkk extends Model
{
    protected $table = 'dokumen_rdkk';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['total_kertas' => 'array'];
    }

    public function kelompokTani(): BelongsTo
    {
        return $this->belongsTo(KelompokTani::class);
    }

    public function rdkk(): HasMany
    {
        return $this->hasMany(Rdkk::class, 'dokumen_id');
    }
}
