<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'role', 'last_login_at', 'last_login_ip', 'is_active', 'preferred_language', 'verification_code', 'verification_code_expires_at', 'subscription_plan', 'subscription_status', 'subscription_expires_at'])]
#[Hidden(['password', 'remember_token', 'verification_code'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function teachingCourses(): HasMany
    {
        return $this->hasMany(Course::class, 'teacher_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function parentStudents(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'parent_student', 'parent_user_id', 'student_id')
            ->withPivot(['relationship', 'is_primary', 'linked_at'])
            ->withTimestamps();
    }

    public function parentStudyGoals(): HasMany
    {
        return $this->hasMany(ParentStudyGoal::class, 'parent_user_id');
    }

    public function hasActiveSubscription(string $plan = 'pro'): bool
    {
        if ($this->subscription_plan !== $plan) {
            return false;
        }

        if ($this->subscription_plan === 'free') {
            return true;
        }

        return $this->subscription_status === 'active'
            && ($this->subscription_expires_at === null || $this->subscription_expires_at->isFuture());
    }

    /**
     * Send the email verification notification.
     *
     * @return void
     */
    public function sendEmailVerificationNotification()
    {
        $code = sprintf("%06d", mt_rand(1, 999999));
        
        $this->update([
            'verification_code' => \Illuminate\Support\Facades\Hash::make($code),
            'verification_code_expires_at' => now()->addMinutes(15),
        ]);

        \Illuminate\Support\Facades\Mail::to($this->email)->send(new \App\Mail\VerificationCodeMail($code, $this->name));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'verification_code_expires_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'subscription_expires_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
