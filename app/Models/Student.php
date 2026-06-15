<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'full_name', 'school', 'level', 'bac_year', 'track', 'is_biof', 'preferred_language', 'demo_account', 'selected_subjects', 'city', 'parent_name', 'parent_phone', 'parent_email', 'bio', 'avatar_url', 'profile_complete_percent', 'is_profile_complete', 'schedule_data', 'subject_levels', 'bac_readiness', 'onboarding_complete', 'weeks_until_bac', 'school_start_time', 'school_end_time', 'arrival_home_time', 'school_days', 'target_grade', 'daily_study_hours', 'preferred_study_start', 'break_duration_minutes'])]
class Student extends Model
{
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(StudentResult::class);
    }

    public function studyPlans(): HasMany
    {
        return $this->hasMany(StudyPlan::class);
    }

    public function homeworkQuestions(): HasMany
    {
        return $this->hasMany(HomeworkQuestion::class);
    }

    public function aiTutorProgress(): HasMany
    {
        return $this->hasMany(AiTutorProgress::class);
    }

    public function points(): HasOne
    {
        return $this->hasOne(StudentPoint::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function courseProgress(): HasMany
    {
        return $this->hasMany(CourseProgress::class);
    }

    public function topicMastery(): HasMany
    {
        return $this->hasMany(TopicMastery::class);
    }

    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function activityEvents(): HasMany
    {
        return $this->hasMany(StudentActivityEvent::class);
    }

    public function pointEvents(): HasMany
    {
        return $this->hasMany(StudentPointEvent::class);
    }

    public function readinessSnapshots(): HasMany
    {
        return $this->hasMany(StudentReadinessSnapshot::class);
    }

    public function competencyMastery(): HasMany
    {
        return $this->hasMany(StudentCompetencyMastery::class);
    }

    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_student', 'student_id', 'parent_user_id')
            ->withPivot(['relationship', 'is_primary', 'linked_at'])
            ->withTimestamps();
    }

    public function parentGoals(): HasMany
    {
        return $this->hasMany(ParentStudyGoal::class);
    }

    public function studySessions(): HasMany
    {
        return $this->hasMany(StudySession::class);
    }

    public function learningSessions(): HasMany
    {
        return $this->hasMany(StudentLearningSession::class);
    }

    public function plannerEvents(): HasMany
    {
        return $this->hasMany(PlannerEvent::class);
    }

    protected function casts(): array
    {
        return [
            'is_profile_complete' => 'boolean',
            'profile_complete_percent' => 'integer',
            'bac_year' => 'integer',
            'is_biof' => 'boolean',
            'demo_account' => 'boolean',
            'selected_subjects' => 'array',
            'schedule_data' => 'array',
            'subject_levels' => 'array',
            'bac_readiness' => 'integer',
            'onboarding_complete' => 'boolean',
            'weeks_until_bac' => 'integer',
            'school_days' => 'array',
            'target_grade' => 'decimal:1',
            'daily_study_hours' => 'integer',
            'break_duration_minutes' => 'integer',
        ];
    }

    public function contentLanguage(): string
    {
        if (in_array($this->preferred_language, ['ar', 'fr'], true)) {
            return $this->preferred_language;
        }

        return $this->is_biof ? 'fr' : 'ar';
    }
}
