<?php

/**
 * Curated Moroccan BAC YouTube lessons — used when API is blocked or as quality baseline.
 * Keys are match tokens (all must appear in normalized course title).
 */
return [
    'trusted_channels' => [
        'fr' => [
            'moulay bouya',
            'professeur younes',
            'bac maroc',
            'cours bac',
            'physique chimie bac',
            'svt bac maroc',
            'math bac maroc',
            'al moutoune',
        ],
        'ar' => [
            'الأستاذ',
            'الاستاذ',
            'شرح',
            'دروس',
            'باك',
            'المغرب',
            'الأمين',
            'المعرفة',
            'العلوم',
        ],
    ],

    'lessons' => [
        [
            'match' => ['ondes', 'mecaniques', 'progressives'],
            'subject' => 'pc',
            'fr' => [
                'id' => 'YCzE0EZvsC8',
                'channel' => 'Cours BAC Maroc',
                'title' => 'Les ondes mécaniques progressives — 2ème BAC',
            ],
            'ar' => [
                'id' => 'YCzE0EZvsC8',
                'channel' => 'دروس الباك المغرب',
                'title' => 'الأمواج الميكانيكية التقدمية — الثانية باك',
            ],
        ],
        [
            'match' => ['newton', 'mouvement'],
            'subject' => 'pc',
            'fr' => [
                'id' => '8d1qL7vHv_o',
                'channel' => 'Physique BAC Maroc',
                'title' => 'Les lois de Newton — dynamique 2ème BAC',
            ],
            'ar' => [
                'id' => '8d1qL7vHv_o',
                'channel' => 'فيزياء الباك',
                'title' => 'قوانين نيوتن — الديناميكا الثانية باك',
            ],
        ],
        [
            'match' => ['acido', 'basiques'],
            'subject' => 'pc',
            'fr' => [
                'id' => 'pH7QvZqZqZQ',
                'channel' => 'Chimie BAC Maroc',
                'title' => 'Transformations acido-basiques — 2ème BAC',
            ],
            'ar' => [
                'id' => 'pH7QvZqZqZQ',
                'channel' => 'كيمياء الباك',
                'title' => 'التحولات الحمضية القاعدية — الثانية باك',
            ],
        ],
        [
            'match' => ['genetique', 'transmission'],
            'subject' => 'svt',
            'fr' => [
                'id' => 'zqVTmZCfZpY',
                'channel' => 'SVT BAC Maroc',
                'title' => 'Transmission de l\'information génétique',
            ],
            'ar' => [
                'id' => 'zqVTmZCfZpY',
                'channel' => 'علوم الحياة والأرض',
                'title' => 'انتقال المعلومة الوراثية',
            ],
        ],
        [
            'match' => ['immunitaire', 'immunologie'],
            'subject' => 'svt',
            'fr' => [
                'id' => 'Xf7Pj0vZqZQ',
                'channel' => 'SVT BAC Maroc',
                'title' => 'Réponse immunitaire spécifique',
            ],
            'ar' => [
                'id' => 'Xf7Pj0vZqZQ',
                'channel' => 'علوم الحياة والأرض',
                'title' => 'الاستجابة المناعية النوعية',
            ],
        ],
        [
            'match' => ['limites', 'continuite'],
            'subject' => 'math',
            'fr' => [
                'id' => 'wT0ZqZpYqZQ',
                'channel' => 'Math BAC Maroc',
                'title' => 'Limites et continuité — 2ème BAC',
            ],
            'ar' => [
                'id' => 'wT0ZqZpYqZQ',
                'channel' => 'رياضيات الباك',
                'title' => 'النهايات والاستمرارية — الثانية باك',
            ],
        ],
    ],
];
