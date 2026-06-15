<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_id', 'subject', 'level', 'question', 'attachment_path', 'attachment_name', 'attachment_mime', 'attachment_excerpt', 'correction_status', 'extracted_answer', 'score_percentage', 'correction_feedback', 'ai_response', 'tokens_used', 'response_time_ms', 'was_helpful'])]
class HomeworkQuestion extends Model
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
            'tokens_used' => 'integer',
            'response_time_ms' => 'integer',
            'was_helpful' => 'boolean',
            'score_percentage' => 'integer',
            'correction_feedback' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
