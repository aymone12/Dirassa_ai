<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Subject;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExamManagementController extends Controller
{
    use ApiResponse;

    public function index(): JsonResponse
    {
        $exams = Exam::query()
            ->with('subject:id,name,slug,color,icon')
            ->orderBy('academic_level')
            ->orderByDesc('exam_year')
            ->get();

        return $this->success([
            'regional' => $exams->where('academic_level', '1ere_bac')->values(),
            'national' => $exams->where('academic_level', '2eme_bac')->values(),
            'subjects' => Subject::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'slug']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $exam = Exam::create($this->payload($request));

        return $this->success($exam->load('subject:id,name,slug,color,icon'), 'Examen créé.', 201);
    }

    public function update(Request $request, Exam $exam): JsonResponse
    {
        $exam->update($this->payload($request));

        return $this->success($exam->load('subject:id,name,slug,color,icon'), 'Examen mis à jour.');
    }

    public function destroy(Exam $exam): JsonResponse
    {
        $exam->delete();

        return $this->success(null, 'Examen supprimé.');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Request $request): array
    {
        $validated = $request->validate([
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'pdf_url' => ['nullable', 'string', 'max:500'],
            'correction_pdf_url' => ['nullable', 'string', 'max:500'],
            'academic_level' => ['required', Rule::in(['1ere_bac', '2eme_bac'])],
            'track' => ['nullable', 'string', 'max:80'],
            'exam_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'national_average' => ['nullable', 'numeric', 'min:0', 'max:20'],
            'session' => ['nullable', Rule::in(['normale', 'rattrapage'])],
            'file_path' => ['nullable', 'string', 'max:500'],
            'region' => ['nullable', 'string', 'max:100'],
            'exam_type' => ['required', Rule::in(['regionale', 'nationale', 'blanc'])],
        ]);

        $academicLevel = $validated['academic_level'];

        return [
            ...$validated,
            'level' => 'BAC_PC',
            'track' => $academicLevel === '1ere_bac' ? 'regional' : ($validated['track'] ?? null),
            'exam_type' => $academicLevel === '1ere_bac' ? 'regionale' : ($validated['exam_type'] ?? 'nationale'),
            'region' => $validated['region'] ?? ($academicLevel === '1ere_bac' ? 'Régional' : 'National'),
        ];
    }
}
