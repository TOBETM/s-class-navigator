<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['event_id', 'user_id', 'clock_in', 'clock_out', 'pre_answers', 'post_answers', 'pre_score', 'pre_submitted_at', 'post_score', 'post_submitted_at', 'clock_out_form', 'clock_out_form_submitted_at'])]
class EventAttendance extends Model
{
    protected function casts(): array
    {
        return [
            'clock_in' => 'datetime',
            'clock_out' => 'datetime',
            'pre_answers' => 'array',
            'post_answers' => 'array',
            'pre_score' => 'integer',
            'post_score' => 'integer',
            'pre_submitted_at' => 'datetime',
            'post_submitted_at' => 'datetime',
            'clock_out_form' => 'array',
            'clock_out_form_submitted_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(TrainingEvent::class, 'event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function feedback(): HasOne
    {
        return $this->hasOne(EventFeedback::class);
    }
}
