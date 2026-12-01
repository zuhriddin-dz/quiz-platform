<?php

declare(strict_types=1);

return [

    'scoring' => [
        'points_per_question' => (int) env('QUIZ_POINTS_PER_QUESTION', 20),
        'base_fraction' => (float) env('QUIZ_SCORE_BASE', 0.70),
    ],

    'suggestions' => [
        'weights' => [
            'author' => (float) env('QUIZ_SUGGEST_W_AUTHOR', 3),
            'stats' => (float) env('QUIZ_SUGGEST_W_STATS', 2),
            'votes' => (float) env('QUIZ_SUGGEST_W_VOTES', 1),
        ],

        // R8.5
        'neutral_stats_term' => 0.5,

        // R8.3 — up to 12 in one mixed list.
        'limit' => 12,

        // R8.6 — at most 3 from the same creator.
        'per_creator' => 3,

        'candidate_limit' => (int) env('QUIZ_SUGGEST_CANDIDATES', 500),
    ],

    'rate_limits' => [
        'start_run_per_minute' => (int) env('QUIZ_LIMIT_START_RUN', 30),
        'vote_per_minute' => (int) env('QUIZ_LIMIT_VOTE', 30),

        'generate_per_hour' => (int) env('QUIZ_LIMIT_GENERATE', 12),
    ],

    'sounds' => [
        'win' => '/sounds/win.wav',
        'fail' => '/sounds/fail.wav',
    ],

];
