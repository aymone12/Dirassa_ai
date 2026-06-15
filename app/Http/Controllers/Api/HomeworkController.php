<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HomeworkQuestion;
use App\Services\BluesMindService;
use App\Services\StudentActivityService;
use App\Services\StudentPointsService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HomeworkController extends Controller
{
    use ApiResponse;

    public function store(Request $request, BluesMindService $ai, StudentActivityService $activity, StudentPointsService $points): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'min:10', 'max:2000'],
            'subject'  => ['required', 'string', 'max:100'],
        ]);

        $student = auth()->user()->student;

        if (! $student) {
            return $this->error('Profil étudiant introuvable.', 404);
        }

        try {
            $answer = $ai->askHomework(
                $validated['question'],
                $validated['subject'],
                $student->level,
            );
        } catch (\Exception $e) {
            return $this->error('Service IA indisponible. Réessaie dans quelques instants.', 503);
        }

        $hw = HomeworkQuestion::create([
            'student_id'  => $student->id,
            'subject'     => $validated['subject'],
            'level'       => $student->level,
            'question'    => $validated['question'],
            'ai_response' => $answer,
        ]);

        $activity->record($student, 'homework_ai_asked', $hw, 0, [
            'subject' => $validated['subject'],
        ]);
        $points->award($student, 'homework_ai_asked', 8, $hw, [
            'subject' => $validated['subject'],
            'message' => 'Question IA posée.',
        ]);

        return $this->success($hw, 'Réponse générée avec succès.', 201);
    }

    public function index(): JsonResponse
    {
        $student = auth()->user()->student;

        if (! $student) {
            return $this->error('Profil étudiant introuvable.', 404);
        }

        $history = HomeworkQuestion::where('student_id', $student->id)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return $this->paginated($history);
    }
}
