<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'type',
    'title',
    'body',
    'icon',
    'color',
    'action_url',
    'read_at',
])]
class StudentNotification extends Model
{
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function toStudentPayload(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->title,
            'body' => $this->body,
            'icon' => $this->icon,
            'color' => $this->color,
            'action_url' => $this->action_url,
            'time' => $this->created_at?->diffForHumans() ?? '',
            'read' => $this->read_at !== null,
        ];
    }

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }
}
