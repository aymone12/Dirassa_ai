<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'name_ar', 'slug', 'description', 'icon', 'color', 'tracks', 'is_active', 'sort_order'])]
class Subject extends Model
{
    use HasFactory;

    public $timestamps = false;

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    public function topicMastery(): HasMany
    {
        return $this->hasMany(TopicMastery::class);
    }

    public function mockExams(): HasMany
    {
        return $this->hasMany(MockExam::class);
    }

    public function examNationalBenchmarks(): HasMany
    {
        return $this->hasMany(ExamNationalBenchmark::class);
    }

    public function competencyMastery(): HasMany
    {
        return $this->hasMany(StudentCompetencyMastery::class);
    }

    protected function casts(): array
    {
        return [
            'tracks' => 'array',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
        ];
    }
}
