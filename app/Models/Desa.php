<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Desa extends Model
{
    use HasFactory;

    protected $table = 'desa';

    protected $guarded = [];

    public function kelompokTani(): HasMany
    {
        return $this->hasMany(KelompokTani::class);
    }

    public function petani(): HasMany
    {
        return $this->hasMany(Petani::class);
    }
}
