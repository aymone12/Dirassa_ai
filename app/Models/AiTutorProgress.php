<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'subject', 'chapter', 'current_session', 'completed_sessions', 'last_summary', 'last_interaction_at'])]
class AiTutorProgress extends Model
{
    use HasFactory;

    protected $table = 'ai_tutor_progress';

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    protected function casts(): array
    {
        return [
            'current_session' => 'integer',
            'completed_sessions' => 'array',
            'last_interaction_at' => 'datetime',
        ];
    }
}
