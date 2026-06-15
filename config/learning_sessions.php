<?php

return [
    'subjects' => [
        'Mathematics' => [
            'key' => 'math',
            'planner' => 'Mathématiques',
            'slug' => 'math',
            'description' => 'Analyse, limites, dérivation et intégrales pour le Bac.',
            'chapters' => [
                'Limits and Continuity' => [
                    ['session' => 1, 'lesson_id' => 'math-limits-1', 'title' => 'Introduction to Limits', 'video_id' => 'JNtJM-0jAQs'],
                    ['session' => 2, 'lesson_id' => 'math-limits-2', 'title' => 'Calculating Limits', 'video_id' => 'JNtJM-0jAQs'],
                    ['session' => 3, 'lesson_id' => 'math-limits-3', 'title' => 'Continuity and Properties', 'video_id' => 'JNtJM-0jAQs'],
                    ['session' => 4, 'lesson_id' => 'math-limits-4', 'title' => 'Intermediate Value Theorem', 'video_id' => 'JNtJM-0jAQs'],
                    ['session' => 5, 'lesson_id' => 'math-limits-5', 'title' => 'Practice Problems and Assessment', 'video_id' => 'JNtJM-0jAQs', 'type' => 'practice'],
                ],
                'Differentiation' => [
                    ['session' => 1, 'lesson_id' => 'math-derivatives-1', 'title' => 'Derivative Definition', 'video_id' => 'JNtJM-0jAQs'],
                    ['session' => 2, 'lesson_id' => 'math-derivatives-2', 'title' => 'Derivative Rules', 'video_id' => 'JNtJM-0jAQs'],
                    ['session' => 3, 'lesson_id' => 'math-derivatives-3', 'title' => 'Higher Derivatives', 'video_id' => 'JNtJM-0jAQs'],
                    ['session' => 4, 'lesson_id' => 'math-derivatives-4', 'title' => 'Derivative Applications', 'video_id' => 'JNtJM-0jAQs'],
                    ['session' => 5, 'lesson_id' => 'math-derivatives-5', 'title' => 'Differentiation Practice', 'video_id' => 'JNtJM-0jAQs', 'type' => 'practice'],
                ],
                'Integral Calculus' => [
                    ['session' => 1, 'lesson_id' => 'math-integrals-1', 'title' => 'Antiderivatives', 'video_id' => 'JNtJM-0jAQs'],
                    ['session' => 2, 'lesson_id' => 'math-integrals-2', 'title' => 'Definite Integrals', 'video_id' => 'JNtJM-0jAQs'],
                    ['session' => 3, 'lesson_id' => 'math-integrals-3', 'title' => 'Integration Techniques', 'video_id' => 'JNtJM-0jAQs'],
                    ['session' => 4, 'lesson_id' => 'math-integrals-4', 'title' => 'Integral Applications', 'video_id' => 'JNtJM-0jAQs'],
                    ['session' => 5, 'lesson_id' => 'math-integrals-5', 'title' => 'Integral Practice', 'video_id' => 'JNtJM-0jAQs', 'type' => 'practice'],
                ],
            ],
        ],
        'Physics & Chemistry' => [
            'key' => 'pc',
            'planner' => 'Physique-Chimie',
            'slug' => 'pc',
            'description' => 'Ondes, mécanique, électricité et chimie pour Sciences Physiques.',
            'chapters' => [
                'Mechanical Waves' => [
                    ['session' => 1, 'lesson_id' => 'pc-waves-1', 'title' => 'Progressive Mechanical Waves', 'video_id' => 'YCzE0EZvsC8'],
                    ['session' => 2, 'lesson_id' => 'pc-waves-2', 'title' => 'Wave Speed and Period', 'video_id' => 'YCzE0EZvsC8'],
                    ['session' => 3, 'lesson_id' => 'pc-waves-3', 'title' => 'Light Waves and Diffraction', 'video_id' => 'YCzE0EZvsC8'],
                    ['session' => 4, 'lesson_id' => 'pc-waves-4', 'title' => 'Wave Exercises', 'video_id' => 'YCzE0EZvsC8', 'type' => 'practice'],
                    ['session' => 5, 'lesson_id' => 'pc-waves-5', 'title' => 'Waves Assessment', 'video_id' => 'YCzE0EZvsC8', 'type' => 'practice'],
                ],
            ],
        ],
        'Life & Earth Sciences' => [
            'key' => 'svt',
            'planner' => 'SVT',
            'slug' => 'svt',
            'description' => 'Génétique, immunologie, géologie et biologie pour le Bac.',
            'chapters' => [
                'Genetics' => [
                    ['session' => 1, 'lesson_id' => 'svt-genetics-1', 'title' => 'DNA and Chromosomes', 'video_id' => 'YyyOP9paZXU'],
                    ['session' => 2, 'lesson_id' => 'svt-genetics-2', 'title' => 'Meiosis and Genetic Mixing', 'video_id' => 'YyyOP9paZXU'],
                    ['session' => 3, 'lesson_id' => 'svt-genetics-3', 'title' => 'Mendel Laws', 'video_id' => 'YyyOP9paZXU'],
                    ['session' => 4, 'lesson_id' => 'svt-genetics-4', 'title' => 'Genetics Exercises', 'video_id' => 'YyyOP9paZXU', 'type' => 'practice'],
                    ['session' => 5, 'lesson_id' => 'svt-genetics-5', 'title' => 'Genetics Assessment', 'video_id' => 'YyyOP9paZXU', 'type' => 'practice'],
                ],
            ],
        ],
        'Arabic Language & Literature' => [
            'key' => 'arabic',
            'planner' => 'Langue Arabe',
            'slug' => 'arabe',
            'description' => 'Textes, langue et expression écrite pour le régional.',
            'chapters' => [
                'Reading and Expression' => [
                    ['session' => 1, 'lesson_id' => 'ar-reading-1', 'title' => 'Text Reading Method', 'video_id' => 'c0N2DTBSNVM'],
                    ['session' => 2, 'lesson_id' => 'ar-reading-2', 'title' => 'Literary Analysis', 'video_id' => 'c0N2DTBSNVM'],
                    ['session' => 3, 'lesson_id' => 'ar-reading-3', 'title' => 'Writing Practice', 'video_id' => 'c0N2DTBSNVM', 'type' => 'practice'],
                ],
            ],
        ],
        'Islamic Education' => [
            'key' => 'islamic',
            'planner' => 'Éducation Islamique',
            'slug' => 'islamic',
            'description' => 'Valeurs, textes et analyse pour le régional.',
            'chapters' => [
                'Regional Review' => [
                    ['session' => 1, 'lesson_id' => 'islamic-1', 'title' => 'Core Concepts', 'video_id' => 'EbPavI4WJHs'],
                    ['session' => 2, 'lesson_id' => 'islamic-2', 'title' => 'Text Analysis', 'video_id' => 'EbPavI4WJHs'],
                    ['session' => 3, 'lesson_id' => 'islamic-3', 'title' => 'Practice and Assessment', 'video_id' => 'EbPavI4WJHs', 'type' => 'practice'],
                ],
            ],
        ],
        'French' => [
            'key' => 'french',
            'planner' => 'Français',
            'slug' => 'francais',
            'description' => 'Langue française, lecture et production écrite.',
            'chapters' => [
                'Regional French' => [
                    ['session' => 1, 'lesson_id' => 'fr-reading-1', 'title' => 'Reading Comprehension', 'video_id' => '2G7sehnMvvs'],
                    ['session' => 2, 'lesson_id' => 'fr-writing-1', 'title' => 'Writing Method', 'video_id' => '2G7sehnMvvs'],
                    ['session' => 3, 'lesson_id' => 'fr-practice-1', 'title' => 'Practice and Assessment', 'video_id' => '2G7sehnMvvs', 'type' => 'practice'],
                ],
            ],
        ],
        'History-Geography' => [
            'key' => 'history_geography',
            'planner' => 'Histoire-Géographie',
            'slug' => 'histoire-geographie',
            'description' => 'Histoire et géographie pour le régional de 1ère Bac.',
            'chapters' => [
                'Regional History and Geography' => [
                    ['session' => 1, 'lesson_id' => 'hg-1', 'title' => 'History Method and Key Concepts', 'video_id' => '6g-BVFH8kGA'],
                    ['session' => 2, 'lesson_id' => 'hg-2', 'title' => 'Geography Documents Analysis', 'video_id' => '6g-BVFH8kGA'],
                    ['session' => 3, 'lesson_id' => 'hg-3', 'title' => 'Regional Exam Practice', 'video_id' => '6g-BVFH8kGA', 'type' => 'practice'],
                ],
            ],
        ],
        'English' => [
            'key' => 'english',
            'planner' => 'Anglais',
            'slug' => 'anglais',
            'description' => 'Reading, grammar and writing for the national exam.',
            'chapters' => [
                'Exam English' => [
                    ['session' => 1, 'lesson_id' => 'en-reading-1', 'title' => 'Reading Comprehension', 'video_id' => null],
                    ['session' => 2, 'lesson_id' => 'en-writing-1', 'title' => 'Essay Writing', 'video_id' => null],
                    ['session' => 3, 'lesson_id' => 'en-practice-1', 'title' => 'Practice and Assessment', 'video_id' => null, 'type' => 'practice'],
                ],
            ],
        ],
        'Philosophy' => [
            'key' => 'philosophy',
            'planner' => 'Philosophie',
            'slug' => 'philo',
            'description' => 'Concepts, problématiques et dissertation philosophique.',
            'chapters' => [
                'Philosophy Method' => [
                    ['session' => 1, 'lesson_id' => 'phi-method-1', 'title' => 'Concept Analysis', 'video_id' => 'WqpzKzS5rb0'],
                    ['session' => 2, 'lesson_id' => 'phi-method-2', 'title' => 'Building Arguments', 'video_id' => 'WqpzKzS5rb0'],
                    ['session' => 3, 'lesson_id' => 'phi-practice-1', 'title' => 'Dissertation Practice', 'video_id' => 'WqpzKzS5rb0', 'type' => 'practice'],
                ],
            ],
        ],
        'Computer Science' => [
            'key' => 'computer_science',
            'planner' => 'Informatique',
            'slug' => 'informatique',
            'description' => 'Algorithmique et bases informatiques pour candidats officiels.',
            'chapters' => [
                'Computer Science Basics' => [
                    ['session' => 1, 'lesson_id' => 'cs-basics-1', 'title' => 'Algorithms', 'video_id' => null],
                    ['session' => 2, 'lesson_id' => 'cs-basics-2', 'title' => 'Variables and Conditions', 'video_id' => null],
                    ['session' => 3, 'lesson_id' => 'cs-practice-1', 'title' => 'Practice', 'video_id' => null, 'type' => 'practice'],
                ],
            ],
        ],
    ],
    'week_pattern' => [
        1 => ['subject' => 'Mathematics', 'type' => 'lesson', 'label' => 'Mathematics'],
        2 => ['subject' => 'Physics & Chemistry', 'type' => 'lesson', 'label' => 'Physics'],
        3 => ['subject' => 'Life & Earth Sciences', 'type' => 'lesson', 'label' => 'SVT'],
        4 => ['subject' => 'Mathematics', 'type' => 'practice', 'label' => 'Mathematics Practice'],
        5 => ['subject' => 'Physics & Chemistry', 'type' => 'practice', 'label' => 'Physics Exercises'],
        6 => ['subject' => null, 'type' => 'mixed_review', 'label' => 'Mixed Review'],
        7 => ['subject' => null, 'type' => 'exam_simulation', 'label' => 'Full Exam Simulation'],
    ],
    'regional_week_pattern' => [
        1 => ['subject' => 'Arabic Language & Literature', 'type' => 'lesson', 'label' => 'Arabic Language & Literature'],
        2 => ['subject' => 'Islamic Education', 'type' => 'lesson', 'label' => 'Islamic Education'],
        3 => ['subject' => 'French', 'type' => 'lesson', 'label' => 'French'],
        4 => ['subject' => 'History-Geography', 'type' => 'lesson', 'label' => 'History and Geography'],
        5 => ['subject' => 'Arabic Language & Literature', 'type' => 'practice', 'label' => 'Arabic Practice'],
        6 => ['subject' => null, 'type' => 'mixed_review', 'label' => 'Mixed Regional Review'],
        7 => ['subject' => null, 'type' => 'exam_simulation', 'label' => 'Regional Exam Simulation'],
    ],
];
