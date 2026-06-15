<?php

namespace Database\Seeders;

use App\Models\ExamNationalBenchmark;
use App\Models\MockExam;
use App\Models\MockExamQuestion;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class MockExamSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedRegionalExam();
        $this->seedNationalExam();
    }

    private function seedNationalExam(): void
    {
        $subject = Subject::query()->where('slug', 'svt')->first();

        if (! $subject) {
            return;
        }

        $exam = MockExam::updateOrCreate(
            ['subject_id' => $subject->id, 'title' => 'Simulation BAC SVT — Examen national complet'],
            [
                'academic_level' => '2eme_bac',
                'exam_type' => 'nationale',
                'track' => 'sciences_physiques',
                'description' => 'Épreuve blanche SVT de 3 heures inspirée du format national marocain.',
                'duration_seconds' => 10800,
                'total_points' => 20,
                'national_average' => $this->nationalAverageFor('svt'),
                'layout_json' => [
                    'session' => 'normale',
                    'format' => 'national',
                    'instructions' => 'Réponds clairement à toutes les parties. Les questions ouvertes peuvent nécessiter une revue manuelle.',
                ],
                'is_published' => true,
                'is_premium' => false,
            ],
        );

        $parts = [
            [
                'number' => 1,
                'title' => 'Génétique et transmission de l’information génétique',
                'instructions' => 'Analyse les documents et réponds aux questions de génétique.',
                'competency' => 'genetique',
                'points' => 7,
                'questions' => [
                    ['1.1', 'qcm', 'Lors de la méiose, la réduction chromatique se produit pendant :', ['Prophase I', 'Anaphase I', 'Métaphase II', 'Télophase II'], 'B', 1, true],
                    ['1.2', 'probleme', 'Explique comment le brassage interchromosomique augmente la diversité génétique.', null, 'Distribution aléatoire des chromosomes homologues en anaphase I.', 2, false],
                    ['1.3', 'qcm', 'Un individu hétérozygote pour deux gènes indépendants produit combien de types de gamètes équiprobables ?', ['2', '4', '6', '8'], 'B', 1, true],
                    ['1.4', 'schema', 'Interprète un arbre généalogique montrant une maladie récessive autosomique.', null, 'Identifier les porteurs sains et justifier le mode de transmission.', 3, false],
                ],
            ],
            [
                'number' => 2,
                'title' => 'Immunologie',
                'instructions' => 'Mobilise tes connaissances sur la réponse immunitaire spécifique.',
                'competency' => 'immunologie',
                'points' => 6,
                'questions' => [
                    ['2.1', 'qcm', 'Les anticorps sont produits par :', ['Les macrophages', 'Les plasmocytes', 'Les hématies', 'Les neurones'], 'B', 1, true],
                    ['2.2', 'probleme', 'Compare la réponse immunitaire primaire et secondaire.', null, 'La réponse secondaire est plus rapide, plus intense et repose sur les cellules mémoire.', 2, false],
                    ['2.3', 'qcm', 'La présentation de l’antigène active principalement :', ['Les lymphocytes T auxiliaires', 'Les plaquettes', 'Les cellules musculaires', 'Les ostéocytes'], 'A', 1, true],
                    ['2.4', 'probleme', 'Propose une explication à l’efficacité d’un vaccin contre un antigène donné.', null, 'Le vaccin crée une mémoire immunitaire spécifique sans provoquer la maladie.', 2, false],
                ],
            ],
            [
                'number' => 3,
                'title' => 'Géologie et dynamique interne',
                'instructions' => 'Exploite les données géologiques pour expliquer les phénomènes observés.',
                'competency' => 'geologie',
                'points' => 7,
                'questions' => [
                    ['3.1', 'qcm', 'Les dorsales océaniques sont associées à :', ['Une convergence', 'Une divergence', 'Une collision continentale', 'Une subduction'], 'B', 1, true],
                    ['3.2', 'probleme', 'Explique la formation d’un plan de subduction à partir de données sismiques.', null, 'Les foyers sismiques alignés en profondeur indiquent l’enfoncement d’une plaque lithosphérique.', 2, false],
                    ['3.3', 'qcm', 'Un volcanisme explosif est généralement lié à un magma :', ['Très fluide', 'Riche en gaz et visqueux', 'Sans gaz', 'Toujours basaltique'], 'B', 1, true],
                    ['3.4', 'schema', 'Analyse une coupe géologique montrant une limite convergente.', null, 'Identifier la plaque plongeante, la fosse et l’arc volcanique.', 3, false],
                ],
            ],
        ];

        foreach ($parts as $partData) {
            $part = $exam->parts()->updateOrCreate(
                ['part_number' => $partData['number']],
                [
                    'title' => $partData['title'],
                    'instructions' => $partData['instructions'],
                    'points_max' => $partData['points'],
                    'sort_order' => $partData['number'],
                ],
            );

            foreach ($partData['questions'] as $index => $question) {
                MockExamQuestion::updateOrCreate(
                    ['mock_exam_part_id' => $part->id, 'question_number' => $question[0]],
                    [
                        'type' => $question[1],
                        'question' => $question[2],
                        'options' => $question[3],
                        'correct_answer' => $question[4],
                        'rubric' => ['expected' => $question[4], 'manual_review_note' => 'À corriger selon la méthode et la précision scientifique.'],
                        'competency' => $partData['competency'],
                        'points' => $question[5],
                        'auto_gradable' => $question[6],
                        'sort_order' => $index + 1,
                    ],
                );
            }
        }

        foreach ($this->benchmarks($subject->id) as $benchmark) {
            ExamNationalBenchmark::updateOrCreate(
                [
                    'subject_id' => $subject->id,
                    'competency' => $benchmark['competency'],
                    'exam_year' => 2025,
                ],
                $benchmark + ['exam_year' => 2025],
            );
        }
    }

    private function seedRegionalExam(): void
    {
        $subject = Subject::query()->where('slug', 'arabe')->first();

        if (! $subject) {
            return;
        }

        $exam = MockExam::updateOrCreate(
            ['subject_id' => $subject->id, 'title' => 'Simulation Régional Arabe — 1ère Bac'],
            [
                'academic_level' => '1ere_bac',
                'exam_type' => 'regionale',
                'track' => 'regional',
                'description' => 'Épreuve blanche régionale pour entraîner la compréhension, l’analyse et la production écrite.',
                'duration_seconds' => 7200,
                'total_points' => 20,
                'national_average' => $this->nationalAverageFor('arabe'),
                'layout_json' => [
                    'session' => 'normale',
                    'format' => 'regional',
                    'instructions' => 'Lis le texte, réponds aux questions de compréhension puis rédige une production structurée.',
                ],
                'is_published' => true,
                'is_premium' => false,
            ],
        );

        $parts = [
            [
                'number' => 1,
                'title' => 'Compréhension du texte',
                'instructions' => 'Analyse les idées principales et le champ lexical du texte.',
                'competency' => 'comprehension',
                'points' => 8,
                'questions' => [
                    ['1.1', 'qcm', 'Le type dominant du texte est :', ['Narratif', 'Argumentatif', 'Descriptif', 'Injonctif'], 'B', 2, true],
                    ['1.2', 'probleme', 'Dégage l’idée principale du texte en deux phrases.', null, 'Identifier la thèse et reformuler clairement.', 3, false],
                    ['1.3', 'probleme', 'Relève deux procédés utilisés pour convaincre le lecteur.', null, 'Citer et expliquer deux procédés argumentatifs.', 3, false],
                ],
            ],
            [
                'number' => 2,
                'title' => 'Langue et analyse',
                'instructions' => 'Mobilise les notions de langue liées au texte.',
                'competency' => 'langue',
                'points' => 5,
                'questions' => [
                    ['2.1', 'qcm', 'Une phrase qui exprime la cause contient souvent :', ['لأن', 'لكن', 'ثم', 'أو'], 'A', 2, true],
                    ['2.2', 'probleme', 'Transforme une phrase simple en phrase argumentative en ajoutant un connecteur logique.', null, 'Utiliser un connecteur cohérent avec l’argument.', 3, false],
                ],
            ],
            [
                'number' => 3,
                'title' => 'Production écrite',
                'instructions' => 'Rédige un paragraphe argumentatif clair.',
                'competency' => 'production',
                'points' => 7,
                'questions' => [
                    ['3.1', 'probleme', 'Rédige un paragraphe de 10 lignes défendant ton point de vue avec deux arguments.', null, 'Respecter introduction, arguments, connecteurs et conclusion.', 7, false],
                ],
            ],
        ];

        foreach ($parts as $partData) {
            $part = $exam->parts()->updateOrCreate(
                ['part_number' => $partData['number']],
                [
                    'title' => $partData['title'],
                    'instructions' => $partData['instructions'],
                    'points_max' => $partData['points'],
                    'sort_order' => $partData['number'],
                ],
            );

            foreach ($partData['questions'] as $index => $question) {
                MockExamQuestion::updateOrCreate(
                    ['mock_exam_part_id' => $part->id, 'question_number' => $question[0]],
                    [
                        'type' => $question[1],
                        'question' => $question[2],
                        'options' => $question[3],
                        'correct_answer' => $question[4],
                        'rubric' => ['expected' => $question[4], 'manual_review_note' => 'À corriger selon la méthode régionale et la clarté de la réponse.'],
                        'competency' => $partData['competency'],
                        'points' => $question[5],
                        'auto_gradable' => $question[6],
                        'sort_order' => $index + 1,
                    ],
                );
            }
        }
    }

    private function benchmarks(int $subjectId): array
    {
        return [
            ['subject_id' => $subjectId, 'competency' => 'genetique', 'national_avg_score' => 4.2, 'national_avg_time_seconds' => 3300],
            ['subject_id' => $subjectId, 'competency' => 'immunologie', 'national_avg_score' => 3.4, 'national_avg_time_seconds' => 2700],
            ['subject_id' => $subjectId, 'competency' => 'geologie', 'national_avg_score' => 3.8, 'national_avg_time_seconds' => 3000],
        ];
    }

    private function nationalAverageFor(string $subject): float
    {
        return [
            'svt' => 10.2,
            'pc' => 9.8,
            'math' => 9.5,
            'francais' => 10.8,
            'arabe' => 11.2,
            'anglais' => 10.5,
            'philo' => 10.0,
        ][$subject] ?? 10.0;
    }
}
