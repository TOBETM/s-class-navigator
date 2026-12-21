<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'event_attendance_id', 'event_id', 'user_id', 'mode',
    'scale_objectives', 'scale_applicable', 'scale_structured', 'scale_engaged', 'scale_materials',
    'comment_content', 'comment_facility', 'topic_recommendation',
])]
class EventFeedback extends Model
{
    protected function casts(): array
    {
        return [
            'scale_objectives' => 'integer',
            'scale_applicable' => 'integer',
            'scale_structured' => 'integer',
            'scale_engaged' => 'integer',
            'scale_materials' => 'integer',
        ];
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(EventAttendance::class, 'event_attendance_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(TrainingEvent::class, 'event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function averageScale(): float
    {
        return round((
            $this->scale_objectives
                + $this->scale_applicable
                + $this->scale_structured
                + $this->scale_engaged
                + $this->scale_materials
        ) / 5, 2);
    }
}
