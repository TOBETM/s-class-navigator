<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class Angkatan extends Model
{
    protected $table = 'angkatans';

    public function clubs(): HasMany
    {
        return $this->hasMany(Club::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class)->where('role', 'student');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TrainingEvent::class);
    }
}
