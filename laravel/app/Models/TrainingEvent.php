<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title', 'date', 'time', 'speaker', 'angkatan_id', 'club_id', 'clock_in_open', 'clock_out_open',
])]
class TrainingEvent extends Model
{
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'clock_in_open' => 'boolean',
            'clock_out_open' => 'boolean',
        ];
    }

    public function angkatan(): BelongsTo
    {
        return $this->belongsTo(Angkatan::class);
    }

    public function club(): BelongsTo
    {
        return $this->belongsTo(Club::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(EventQuestion::class, 'event_id')->orderBy('position');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(EventAttendance::class, 'event_id');
    }
}
