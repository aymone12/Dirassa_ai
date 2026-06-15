<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateExerciseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->student !== null;
    }

    public function rules(): array
    {
        return [
            'course_id'  => ['required', 'integer', 'exists:courses,id'],
            'type'       => ['required', 'in:quiz,problem'],
            'difficulty' => ['required', 'in:facile,moyen,difficile,adaptive'],
            'count'      => ['required', 'integer', 'min:1', 'max:10'],
            'lesson_id' => ['sometimes', 'nullable', 'string', 'max:120'],
            'planner_event_id' => ['sometimes', 'nullable', 'integer'],
            'lesson_title' => ['sometimes', 'nullable', 'string', 'max:220'],
            'chapter' => ['sometimes', 'nullable', 'string', 'max:220'],
            'video_title' => ['sometimes', 'nullable', 'string', 'max:220'],
            // SVT-specific options
            'source'     => ['sometimes', 'in:course_documents,svt_exams'],
            'session'    => ['sometimes', 'nullable', 'in:normale,rattrapage'],
        ];
    }

    public function messages(): array
    {
        return [
            'course_id.required'  => 'Le cours est requis.',
            'course_id.exists'    => 'Ce cours n\'existe pas.',
            'type.required'       => 'Le type d\'exercice est requis.',
            'type.in'             => 'Le type doit être "quiz" ou "problem".',
            'difficulty.required' => 'La difficulté est requise.',
            'difficulty.in'       => 'La difficulté doit être "facile", "moyen", "difficile" ou "adaptive".',
            'count.required'      => 'Le nombre d\'exercices est requis.',
            'count.min'           => 'Génère au moins 1 exercice.',
            'count.max'           => 'Maximum 10 exercices par génération.',
            'source.in'           => 'La source doit être "course_documents" ou "svt_exams".',
            'session.in'          => 'La session doit être "normale" ou "rattrapage".',
        ];
    }
}
