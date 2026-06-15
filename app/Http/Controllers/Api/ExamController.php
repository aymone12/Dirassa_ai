<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Services\ExamAccessService;
use App\Traits\ApiResponse;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ExamController extends Controller
{
    use ApiResponse;

    public function index(Request $request, ExamAccessService $access): JsonResponse
    {
        $student = $this->studentOrFail($request);
        $query = Exam::with('subject:id,name,color,icon')
            ->orderBy('exam_year', 'desc');
        $access->applyExamScope($query, $student);

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }

        if ($request->filled('year')) {
            $query->where('exam_year', $request->integer('year'));
        }

        if ($request->filled('session')) {
            $query->where('session', $request->input('session'));
        }

        $exams = $query->paginate(20);

        return $this->success([
            'profile' => $access->profile($student),
            'exams' => $exams->items(),
            'meta' => [
                'current_page' => $exams->currentPage(),
                'last_page' => $exams->lastPage(),
                'per_page' => $exams->perPage(),
                'total' => $exams->total(),
            ],
        ]);
    }

    public function show(Request $request, Exam $exam, ExamAccessService $access): JsonResponse
    {
        $exam->load('subject:id,name,color,icon');
        $student = $this->studentOrFail($request);
        abort_unless($access->canAccessExam($student, $exam), 403);

        /** @var FilesystemAdapter $privateDisk */
        $privateDisk = Storage::disk('private');

        $downloadUrl = $exam->file_path
            ? $privateDisk->temporaryUrl($exam->file_path, now()->addMinutes(30))
            : null;

        return $this->success(array_merge($exam->toArray(), ['download_url' => $downloadUrl]));
    }

    private function studentOrFail(Request $request)
    {
        $student = $request->user()->student;

        abort_unless($student, 404, 'Profil étudiant introuvable.');

        return $student;
    }
}
