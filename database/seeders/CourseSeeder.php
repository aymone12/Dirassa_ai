<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Subject;
use App\Models\User;
use App\Services\CuratedYouTubeCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $teacherId = User::query()->where('role', 'admin')->value('id');
        $catalog = app(CuratedYouTubeCatalog::class);

        foreach ($this->courses() as $data) {
            $subject = Subject::query()->where('slug', $data['subject'])->first();

            if (! $subject) {
                continue;
            }

            $hasVideo = ! str_starts_with($data['video_id'], 'PLAYLIST_ID_') && ! str_starts_with($data['video_id'], 'VIDEO_ID_');
            $video = $hasVideo
                ? $catalog->buildFromVideoId(
                    $data['video_id'],
                    $data['language'] ?? 'ar',
                    $data['channel'] ?? null,
                    $data['title'],
                )
                : null;

            Course::updateOrCreate(
                ['subject_id' => $subject->id, 'title' => $data['title']],
                [
                    'teacher_id' => $teacherId,
                    'title_ar' => $data['title_ar'],
                    'description' => $data['description'],
                    'youtube_link' => $video['youtube_url'] ?? null,
                    'thumbnail_url' => $video['thumbnail'] ?? null,
                    'pdf_url' => $data['pdf_url'],
                    'level' => $data['level'] ?? 'BAC_PC',
                    'duration_minutes' => $data['duration_minutes'] ?? 25,
                    'duration_seconds' => ($data['duration_minutes'] ?? 25) * 60,
                    'difficulty' => $data['difficulty'],
                    'is_free' => $data['is_free'],
                    'is_published' => true,
                    'views_count' => $data['views_count'],
                    'youtube_metadata' => array_merge($video ?? [], [
                        'chapter' => $data['chapter'],
                        'language' => $data['language'] ?? 'ar',
                        'validation_status' => $video ? 'approved' : 'unverified',
                        'source' => $video ? 'approved_subject_video' : 'missing_exact_video',
                        'rejected_reason' => $video ? null : 'missing_real_video_or_playlist_id',
                    ]),
                ] + $this->videoValidationColumns($video !== null, $data['language'] ?? 'ar'),
            );
        }
    }

    private function videoValidationColumns(bool $hasVideo, string $language): array
    {
        if (! Schema::hasColumn('courses', 'video_validation_status')) {
            return [];
        }

        return [
            'video_validation_status' => $hasVideo ? 'approved' : 'unverified',
            'matched_query' => null,
            'video_language_detected' => $language,
        ];
    }

    private function courses(): array
    {
        return [
            [
                'subject' => 'svt',
                'chapter' => 'Génétique',
                'title' => 'Transmission de l’information génétique',
                'title_ar' => 'انتقال الخبر الوراثي',
                'description' => 'Comprendre ADN, chromosomes, méiose et brassage génétique.',
                'video_id' => 'zqVTmZCfZpY',
                'channel' => 'SVT BAC Maroc',
                'pdf_url' => '/documents/cours/svt-genetique.pdf',
                'duration_minutes' => 18,
                'difficulty' => 'moyen',
                'is_free' => true,
                'views_count' => 1240,
            ],
            [
                'subject' => 'svt',
                'chapter' => 'Immunologie',
                'title' => 'Réponse immunitaire spécifique',
                'title_ar' => 'الاستجابة المناعية النوعية',
                'description' => 'Anticorps, lymphocytes et mémoire immunitaire pour le Bac.',
                'video_id' => 'Xf7Pj0vZqZQ',
                'channel' => 'SVT BAC Maroc',
                'pdf_url' => '/documents/cours/svt-immunologie.pdf',
                'duration_minutes' => 22,
                'difficulty' => 'difficile',
                'is_free' => false,
                'views_count' => 980,
            ],
            [
                'subject' => 'pc',
                'chapter' => 'Ondes',
                'title' => 'Les ondes mécaniques progressives 2 bac',
                'title_ar' => 'الأمواج الميكانيكية التقدمية الثانية باك',
                'description' => 'Ondes mécaniques progressives, vitesse de propagation, relation λ = vT pour le 2ème BAC PC.',
                'video_id' => 'YCzE0EZvsC8',
                'channel' => 'Cours BAC Maroc',
                'pdf_url' => '/documents/cours/pc-ondes-mecaniques.pdf',
                'duration_minutes' => 28,
                'difficulty' => 'moyen',
                'is_free' => true,
                'views_count' => 2840,
            ],
            [
                'subject' => 'pc',
                'chapter' => 'Mécanique',
                'title' => 'Lois de Newton et mouvement',
                'title_ar' => 'قوانين نيوتن والحركة',
                'description' => 'Modéliser les forces et résoudre les exercices de dynamique.',
                'video_id' => '8d1qL7vHv_o',
                'channel' => 'Physique BAC Maroc',
                'pdf_url' => '/documents/cours/pc-newton.pdf',
                'duration_minutes' => 24,
                'difficulty' => 'moyen',
                'is_free' => true,
                'views_count' => 1510,
            ],
            [
                'subject' => 'pc',
                'chapter' => 'Chimie',
                'title' => 'Transformations acido-basiques',
                'title_ar' => 'التحولات حمض-قاعدة',
                'description' => 'pH, couples acide-base et tableaux d’avancement.',
                'video_id' => 'pH7QvZqZqZQ',
                'channel' => 'Chimie BAC Maroc',
                'pdf_url' => '/documents/cours/pc-acide-base.pdf',
                'duration_minutes' => 20,
                'difficulty' => 'difficile',
                'is_free' => false,
                'views_count' => 870,
            ],
            [
                'subject' => 'math',
                'chapter' => 'Analyse',
                'title' => 'Limites et continuité',
                'title_ar' => 'النهايات والاستمرارية',
                'description' => 'Méthodes rapides pour traiter les limites au Bac.',
                'video_id' => 'wT0ZqZpYqZQ',
                'channel' => 'Math BAC Maroc',
                'pdf_url' => '/documents/cours/math-limites.pdf',
                'duration_minutes' => 17,
                'difficulty' => 'facile',
                'is_free' => true,
                'views_count' => 1325,
            ],
            [
                'subject' => 'arabe',
                'chapter' => 'Méthodologie régionale',
                'title' => 'Méthode d’analyse du texte arabe',
                'title_ar' => 'منهجية تحليل النص العربي',
                'description' => 'Comprendre les étapes essentielles pour réussir le régional en arabe.',
                'video_id' => 'c0N2DTBSNVM',
                'channel' => 'Approved BAC video',
                'pdf_url' => '/documents/cours/arabe-regional.pdf',
                'duration_minutes' => 20,
                'difficulty' => 'facile',
                'is_free' => true,
                'views_count' => 930,
                'level' => 'ALL',
            ],
            [
                'subject' => 'francais',
                'chapter' => 'Production écrite',
                'title' => 'Réussir la production écrite régionale',
                'title_ar' => 'النجاح في الإنتاج الكتابي',
                'description' => 'Plan, arguments et exemples pour rédiger clairement en français.',
                'video_id' => '2G7sehnMvvs',
                'channel' => 'Approved BAC video',
                'pdf_url' => '/documents/cours/francais-production.pdf',
                'duration_minutes' => 21,
                'difficulty' => 'moyen',
                'is_free' => true,
                'views_count' => 820,
                'level' => 'ALL',
            ],
            [
                'subject' => 'islamic',
                'chapter' => 'Valeurs et textes',
                'title' => 'Comprendre les concepts clés en éducation islamique',
                'title_ar' => 'فهم المفاهيم الأساسية في التربية الإسلامية',
                'description' => 'Méthode simple pour analyser les textes et répondre aux questions.',
                'video_id' => 'EbPavI4WJHs',
                'channel' => 'Approved BAC video',
                'pdf_url' => '/documents/cours/islamic-regional.pdf',
                'duration_minutes' => 18,
                'difficulty' => 'facile',
                'is_free' => true,
                'views_count' => 760,
                'level' => 'ALL',
            ],
            [
                'subject' => 'philo',
                'chapter' => 'Méthodologie',
                'title' => 'Méthode de dissertation philosophique',
                'title_ar' => 'منهجية المقالة الفلسفية',
                'description' => 'Analyser un concept, construire une problématique et rédiger une dissertation claire.',
                'video_id' => 'WqpzKzS5rb0',
                'channel' => 'Approved BAC video',
                'pdf_url' => '/documents/cours/philo-methodologie.pdf',
                'duration_minutes' => 20,
                'difficulty' => 'moyen',
                'is_free' => true,
                'views_count' => 740,
                'level' => 'ALL',
            ],
            [
                'subject' => 'anglais',
                'chapter' => 'Exam English',
                'title' => 'English Reading and Writing for Bac',
                'title_ar' => 'الإنجليزية قراءة وكتابة للباك',
                'description' => 'Reading comprehension, grammar and essay writing for the national exam.',
                'video_id' => 'VIDEO_ID_ENGLISH_PENDING',
                'channel' => 'Pending verified video',
                'pdf_url' => '/documents/cours/english-bac-reading-writing.pdf',
                'duration_minutes' => 20,
                'difficulty' => 'moyen',
                'is_free' => true,
                'views_count' => 0,
                'level' => 'ALL',
            ],
            [
                'subject' => 'histoire-geographie',
                'chapter' => 'Régional',
                'title' => 'Méthode Histoire-Géographie pour le régional',
                'title_ar' => 'منهجية التاريخ والجغرافيا للجهوي',
                'description' => 'Analyser les documents, organiser les idées et répondre clairement au régional.',
                'video_id' => '6g-BVFH8kGA',
                'channel' => 'Approved BAC video',
                'pdf_url' => '/documents/cours/histoire-geographie-regional.pdf',
                'duration_minutes' => 18,
                'difficulty' => 'facile',
                'is_free' => true,
                'views_count' => 610,
                'level' => 'ALL',
            ],
        ];
    }
}
