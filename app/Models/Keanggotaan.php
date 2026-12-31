<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Keanggotaan extends Model
{
    protected $table = 'keanggotaan';

    protected $guarded = [];

    public function petani(): BelongsTo
    {
        return $this->belongsTo(Petani::class);
    }

    public function kelompokTani(): BelongsTo
    {
        return $this->belongsTo(KelompokTani::class);
    }

    public function rdkk(): HasMany
    {
        return $this->hasMany(Rdkk::class);
    }
}
