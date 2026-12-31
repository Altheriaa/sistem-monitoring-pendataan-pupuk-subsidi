<?php

namespace App\Models;

use App\Enums\JenisStatusPenebusan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Alokasi extends Model
{
    use LogsActivity;

    protected $table = 'alokasi';

    protected $guarded = [];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['kebutuhan_kg', 'alokasi_kg'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function rdkk(): BelongsTo
    {
        return $this->belongsTo(Rdkk::class);
    }

    public function jenisPupuk(): BelongsTo
    {
        return $this->belongsTo(JenisPupuk::class);
    }

    public function penebusan(): HasMany
    {
        return $this->hasMany(Penebusan::class);
    }

    public function terpakaiKg(): int
    {
        return (int) $this->penebusan()
            ->where('status', '!=', JenisStatusPenebusan::Dibatalkan->value)
            ->sum('jumlah_kg');
    }

    public function sisaKg(): ?int
    {
        if ($this->alokasi_kg === null) {
            return null;
        }

        return $this->alokasi_kg - $this->terpakaiKg();
    }
}
