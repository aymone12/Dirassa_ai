<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'total_points', 'coins', 'weekly_points', 'monthly_points', 'rank_global', 'rank_level', 'rank_city', 'streak_days', 'longest_streak', 'last_activity_date', 'badge_data'])]
class StudentPoint extends Model
{
    use HasFactory;

    public $timestamps = false;

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    protected function casts(): array
    {
        return [
            'badge_data' => 'array',
            'last_activity_date' => 'date',
            'last_updated_at' => 'datetime',
            'total_points' => 'integer',
            'coins' => 'integer',
            'weekly_points' => 'integer',
            'monthly_points' => 'integer',
            'streak_days' => 'integer',
            'longest_streak' => 'integer',
        ];
    }
}
