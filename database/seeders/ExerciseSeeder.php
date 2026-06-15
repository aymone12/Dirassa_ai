<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Exercise;
use Illuminate\Database\Seeder;

class ExerciseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->exercises() as $courseTitle => $items) {
            $course = Course::query()->where('title', $courseTitle)->first();

            if (! $course) {
                continue;
            }

            foreach ($items as $index => $data) {
                Exercise::updateOrCreate(
                    ['course_id' => $course->id, 'question' => $data['question']],
                    [
                        'type' => $data['type'],
                        'question_ar' => $data['question_ar'],
                        'options' => $data['options'],
                        'correct_answer' => $data['correct_answer'],
                        'explanation' => $data['explanation'],
                        'explanation_ar' => $data['explanation_ar'],
                        'points' => $data['points'],
                        'difficulty' => $data['difficulty'],
                        'time_limit_seconds' => $data['time_limit_seconds'],
                        'sort_order' => $index + 1,
                    ],
                );
            }
        }
    }

    private function exercises(): array
    {
        return [
            'Transmission de l’information génétique' => [
                $this->qcm(
                    'Quel phénomène assure la réduction du nombre de chromosomes ?',
                    'ما الظاهرة التي تضمن اختزال عدد الصبغيات؟',
                    ['Mitose', 'Méiose', 'Fécondation', 'Réplication'],
                    'B',
                    'La méiose produit des gamètes haploïdes en divisant le nombre de chromosomes par deux.',
                ),
                $this->problem(
                    'Explique comment le brassage chromosomique augmente la diversité génétique.',
                    'اشرح كيف يزيد التخليط الصبغي من التنوع الوراثي.',
                    'Il combine différemment les chromosomes homologues et crée de nouvelles associations d’allèles.',
                    'يخلق التخليط الصبغي تراكيب جديدة للأليلات عبر توزيع مختلف للصبغيات المتماثلة.',
                ),
            ],
            'Réponse immunitaire spécifique' => [
                $this->qcm(
                    'Quelle cellule produit les anticorps ?',
                    'ما الخلية التي تنتج الأجسام المضادة؟',
                    ['Macrophage', 'Plasmocyte', 'Neurone', 'Hématie'],
                    'B',
                    'Les plasmocytes sont issus des lymphocytes B activés et sécrètent les anticorps.',
                ),
            ],
            'Lois de Newton et mouvement' => [
                $this->qcm(
                    'Si la somme des forces est nulle, le mouvement est :',
                    'إذا كانت محصلة القوى منعدمة، فالحركة تكون:',
                    ['Toujours circulaire', 'Uniforme ou repos', 'Toujours accélérée', 'Impossible'],
                    'B',
                    'Selon le principe d’inertie, le centre d’inertie reste au repos ou en mouvement rectiligne uniforme.',
                ),
                $this->problem(
                    'Un solide de masse 2 kg subit une force de 6 N. Calcule son accélération.',
                    'جسم كتلته 2kg يخضع لقوة 6N. احسب تسارعه.',
                    'Avec F = m × a, on obtient a = 6 / 2 = 3 m.s⁻².',
                    'حسب العلاقة F = m × a نحصل على a = 6 / 2 = 3 m.s⁻².',
                ),
            ],
            'Transformations acido-basiques' => [
                $this->qcm(
                    'Un pH inférieur à 7 indique une solution :',
                    'قيمة pH أصغر من 7 تدل على محلول:',
                    ['Basique', 'Neutre', 'Acide', 'Saturé'],
                    'C',
                    'Une solution acide possède un pH inférieur à 7 à 25 °C.',
                ),
            ],
            'Limites et continuité' => [
                $this->qcm(
                    'Une fonction continue en a vérifie :',
                    'دالة مستمرة عند a تحقق:',
                    ['lim f(x) = f(a)', 'f(a) = 0', 'f est constante', 'f est positive'],
                    'A',
                    'La continuité en a signifie que la limite de f(x) quand x tend vers a vaut f(a).',
                ),
            ],
            'Les ondes mécaniques progressives 2 bac' => [
                $this->qcm(
                    'Pour une onde mécanique progressive, la relation correcte est :',
                    'بالنسبة للموجة الميكانيكية التقدمية، العلاقة الصحيحة هي:',
                    ['λ = v / T', 'λ = v × T', 'v = λ × T²', 'T = λ / v²'],
                    'B',
                    'La longueur d\'onde est le produit de la vitesse de propagation par la période.',
                ),
                $this->problem(
                    'Une onde se propage à 10 m.s⁻¹ avec une période de 0,2 s. Calcule sa longueur d\'onde.',
                    'تنتشر موجة بسرعة 10 m.s⁻¹ ودورتها 0,2 s. احسب الطول الموجي.',
                    'λ = v × T = 10 × 0,2 = 2 m',
                    'λ = v × T = 10 × 0,2 = 2 m',
                ),
            ],
            'Méthode d’analyse du texte arabe' => [
                $this->qcm(
                    'Quel est le premier objectif de l’analyse du texte ?',
                    'ما الهدف الأول من تحليل النص؟',
                    ['Identifier le thème', 'Écrire la conclusion', 'Ignorer le titre', 'Changer de sujet'],
                    'A',
                    'On commence par identifier le thème, le type du texte et l’idée générale.',
                ),
            ],
            'Réussir la production écrite régionale' => [
                $this->problem(
                    'Rédige une introduction courte pour un sujet argumentatif régional.',
                    'اكتب مقدمة قصيرة لموضوع حجاجي جهوي.',
                    'Présenter le thème, annoncer la problématique et préparer les arguments.',
                    'ينبغي تقديم الموضوع وطرح الإشكالية والتمهيد للحجج.',
                ),
            ],
            'Comprendre les concepts clés en éducation islamique' => [
                $this->qcm(
                    'Pour analyser un texte d’éducation islamique, il faut d’abord :',
                    'لتحليل نص في التربية الإسلامية يجب أولا:',
                    ['Lire le texte attentivement', 'Répondre sans lire', 'Copier le cours', 'Ignorer le contexte'],
                    'A',
                    'La lecture attentive permet d’identifier les notions et les valeurs demandées.',
                ),
            ],
            'Méthode Histoire-Géographie pour le régional' => [
                $this->qcm(
                    'Dans une réponse d’histoire-géographie, les documents servent à :',
                    'في جواب التاريخ والجغرافيا تستعمل الوثائق من أجل:',
                    ['Justifier les idées', 'Remplacer le cours', 'Décorer la copie', 'Éviter la conclusion'],
                    'A',
                    'Les documents doivent être exploités pour justifier une réponse organisée.',
                ),
            ],
            'Méthode de dissertation philosophique' => [
                $this->qcm(
                    'La problématique en philosophie sert à :',
                    'ما دور الإشكالية في الفلسفة؟',
                    ['Poser le problème à traiter', 'Répéter le sujet', 'Donner directement la conclusion', 'Éviter les arguments'],
                    'A',
                    'La problématique transforme le sujet en problème philosophique à discuter.',
                ),
            ],
            'English Reading and Writing for Bac' => [
                $this->qcm(
                    'In a reading comprehension task, the first step is to:',
                    'في تمرين الفهم باللغة الإنجليزية، أول خطوة هي:',
                    ['Read the questions and scan the text', 'Write the essay first', 'Ignore keywords', 'Translate every word'],
                    'A',
                    'Reading the questions helps identify the information to find in the text.',
                ),
            ],
        ];
    }

    private function qcm(string $question, string $questionAr, array $options, string $answer, string $explanation): array
    {
        return [
            'type' => 'qcm',
            'question' => $question,
            'question_ar' => $questionAr,
            'options' => $options,
            'correct_answer' => $answer,
            'explanation' => $explanation,
            'explanation_ar' => null,
            'points' => 10,
            'difficulty' => 'moyen',
            'time_limit_seconds' => 300,
        ];
    }

    private function problem(string $question, string $questionAr, string $answer, string $answerAr): array
    {
        return [
            'type' => 'probleme',
            'question' => $question,
            'question_ar' => $questionAr,
            'options' => null,
            'correct_answer' => $answer,
            'explanation' => $answer,
            'explanation_ar' => $answerAr,
            'points' => 15,
            'difficulty' => 'difficile',
            'time_limit_seconds' => 480,
        ];
    }
}
