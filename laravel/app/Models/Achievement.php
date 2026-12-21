<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id', 'type', 'name', 'sub', 'web_url', 'proof_path', 'proof_original_name', 'proof_size', 'scale', 'status', 'state', 'points', 'note', 'submitted_at', 'reviewed_at',
])]
class Achievement extends Model
{
    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'proof_size' => 'integer',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
