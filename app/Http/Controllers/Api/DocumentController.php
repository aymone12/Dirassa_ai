<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StudentDocument;
use App\Services\StudentActivityService;
use App\Services\StudentPointsService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    use ApiResponse;

    public function upload(Request $request, StudentActivityService $activity, StudentPointsService $points): JsonResponse
    {
        $validated = $request->validate([
            'file'      => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'type'      => ['required', 'in:cours,exercice,résumé,annale'],
        ]);

        $student = auth()->user()->student;

        if (! $student) {
            return $this->error('Profil étudiant introuvable.', 404);
        }

        $file    = $request->file('file');
        $path    = "documents/{$student->id}/" . uniqid() . '_' . $file->getClientOriginalName();

        Storage::disk('private')->put($path, file_get_contents($file->getRealPath()));

        $document = StudentDocument::create([
            'student_id'    => $student->id,
            'course_id'     => $validated['course_id'] ?? null,
            'original_name' => $file->getClientOriginalName(),
            'stored_path'   => $path,
            'type'          => $validated['type'],
            'size_bytes'    => $file->getSize(),
        ]);

        $activity->record($student, 'document_uploaded', $document, 0, [
            'course_id' => $validated['course_id'] ?? null,
            'document_type' => $validated['type'],
        ]);
        $points->award($student, 'document_uploaded', 5, $document, [
            'message' => 'Document ajouté à ton espace.',
        ]);

        return $this->success($document, 'Document téléchargé avec succès.', 201);
    }

    public function index(Request $request): JsonResponse
    {
        $student = auth()->user()->student;

        if (! $student) {
            return $this->error('Profil étudiant introuvable.', 404);
        }

        $query = StudentDocument::where('student_id', $student->id)
            ->with('course:id,title');

        if ($request->filled('course_id')) {
            $query->where('course_id', $request->integer('course_id'));
        }

        $documents = $query->orderBy('created_at', 'desc')->get();

        return $this->success($documents);
    }

    public function destroy(int $id): JsonResponse
    {
        $student = auth()->user()->student;

        if (! $student) {
            return $this->error('Profil étudiant introuvable.', 404);
        }

        $document = StudentDocument::where('id', $id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        Storage::disk('private')->delete($document->stored_path);
        $document->delete();

        return $this->success(null, 'Document supprimé.');
    }
}
