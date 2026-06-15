<?php

return [
    'plans' => [
        'free' => [
            'id' => 'free',
            'name' => 'gratuit',
            'label' => 'entry',
            'price' => 0,
            'period' => null,
            'features' => [
                '5 ai tutor questions / day',
                'access to 10 standard modules',
                'community leaderboard',
            ],
            'cta' => 'start for free',
            'limits' => [
                'planner_youtube_daily' => 5,
                'planner_quiz_daily' => 10,
                'exam_attempts_monthly' => 3,
            ],
        ],
        'pro' => [
            'id' => 'pro',
            'name' => 'pro',
            'label' => 'standard',
            'price' => 79,
            'period' => 'month',
            'features' => [
                'unlimited ai tutor access',
                'all 120+ modules & courses',
                'adaptive study planner',
                '50 notes scans per month',
            ],
            'cta' => 'unlock full potential',
            'recommended' => true,
            'limits' => [
                'planner_youtube_daily' => null,
                'planner_quiz_daily' => null,
                'exam_attempts_monthly' => 20,
            ],
        ],
        'premium' => [
            'id' => 'premium',
            'name' => 'premium',
            'label' => 'complete',
            'price' => 149,
            'period' => 'month',
            'features' => [
                'everything in pro',
                'unlimited notes scanning',
                'priority 1-on-1 human support',
                'offline access mode',
            ],
            'cta' => 'get premium access',
            'limits' => [
                'planner_youtube_daily' => null,
                'planner_quiz_daily' => null,
                'exam_attempts_monthly' => null,
            ],
        ],
        'famille' => [
            'id' => 'famille',
            'name' => 'famille',
            'label' => 'parents',
            'price' => 199,
            'period' => 'month',
            'features' => [
                'everything in premium',
                'parent monitoring dashboard',
                'weekly progress summary emails',
                '48h inactivity alerts',
                'study goals for your child',
            ],
            'cta' => 'activer le suivi parent',
            'limits' => [
                'planner_youtube_daily' => null,
                'planner_quiz_daily' => null,
                'exam_attempts_monthly' => null,
            ],
        ],
    ],
];
