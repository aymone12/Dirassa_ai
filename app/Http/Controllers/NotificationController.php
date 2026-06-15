<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentNotification;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    use ApiResponse;

    public function index(Request $request): Response
    {
        $student = $this->studentOrFail($request);
        $this->ensureStarterNotifications($student);

        return Inertia::render('Notifications/Index', [
            'notifications' => $this->notificationsFor($student),
        ]);
    }

    public function markRead(Request $request, StudentNotification $notification): JsonResponse
    {
        $student = $this->studentOrFail($request);
        abort_unless($notification->student_id === $student->id, 403);

        $notification->update(['read_at' => now()]);

        return $this->success($notification->fresh()->toStudentPayload(), 'Notification lue.');
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $student = $this->studentOrFail($request);

        StudentNotification::query()
            ->where('student_id', $student->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return $this->success($this->notificationsFor($student), 'Notifications lues.');
    }

    public function destroy(Request $request, StudentNotification $notification): JsonResponse
    {
        $student = $this->studentOrFail($request);
        abort_unless($notification->student_id === $student->id, 403);

        $notification->delete();

        return $this->success($this->notificationsFor($student), 'Notification supprimée.');
    }

    public function destroyAll(Request $request): JsonResponse
    {
        $student = $this->studentOrFail($request);

        StudentNotification::query()
            ->where('student_id', $student->id)
            ->delete();

        return $this->success([], 'Notifications supprimées.');
    }

    private function notificationsFor(Student $student): array
    {
        return StudentNotification::query()
            ->where('student_id', $student->id)
            ->latest()
            ->get()
            ->map->toStudentPayload()
            ->values()
            ->all();
    }

    private function ensureStarterNotifications(Student $student): void
    {
        if (StudentNotification::query()->where('student_id', $student->id)->exists()) {
            return;
        }

        $now = now();
        StudentNotification::insert([
            [
                'student_id' => $student->id,
                'type' => 'mission',
                'title' => 'Mission prête',
                'body' => 'Commence une session focus dans le planificateur pour gagner tes premiers XP.',
                'icon' => 'target',
                'color' => '#2D8FFF',
                'action_url' => route('courses.planner-lessons.show', ['lessonId' => 'svt-1']),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'student_id' => $student->id,
                'type' => 'coach',
                'title' => 'Coach IA',
                'body' => 'Ta prochaine meilleure action: vidéo, résumé, quiz puis exercices.',
                'icon' => 'sparkles',
                'color' => '#7C6AF7',
                'action_url' => route('planner.index'),
                'created_at' => $now->copy()->subMinutes(8),
                'updated_at' => $now->copy()->subMinutes(8),
            ],
        ]);
    }

    private function studentOrFail(Request $request): Student
    {
        $student = $request->user()?->student;
        abort_unless($student, 404, 'Profil étudiant introuvable.');

        return $student;
    }
}
