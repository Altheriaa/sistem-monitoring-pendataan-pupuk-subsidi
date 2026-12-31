<?php

namespace App\Models;

use App\Enums\JenisStatusPenebusan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Penebusan extends Model
{
    use LogsActivity;

    protected $table = 'penebusan';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tanggal_tebus' => 'date',
            'status' => JenisStatusPenebusan::class,
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['jumlah_kg', 'status', 'alasan', 'alasan_sanggah', 'penjelasan', 'no_bukti'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function alokasi(): BelongsTo
    {
        return $this->belongsTo(Alokasi::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
