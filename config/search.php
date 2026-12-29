<?php

return [
    'fusion' => env('SEARCH_FUSION', 'rrf'),
    'question_limits' => ['per_ip_in_five_minutes' => 100, 'per_day' => 1000],
    'limits' => [
        'search' => ['recall' => 0.91, 'mrr' => 0.83, 'p95_ms' => 600],
        'hyde search' => ['recall' => 0.94, 'mrr' => 0.95, 'p95_ms' => 5000],
        'openai answers' => ['recall' => 0.84, 'mrr' => 0.96, 'faithfulness' => 0.92, 'p95_ms' => 8000],
        'groq answers' => ['recall' => 0.85, 'mrr' => 0.92, 'faithfulness' => 0.78, 'p95_ms' => 6000],
        'openrouter answers' => ['recall' => 0.81, 'mrr' => 0.92, 'faithfulness' => 0.85, 'p95_ms' => 10000],
    ],
];
