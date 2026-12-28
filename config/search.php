<?php

return [
    'fusion' => env('SEARCH_FUSION', 'rrf'),
    'limits' => [
        'search' => ['recall' => 0.92, 'mrr' => 0.87, 'p95_ms' => 600],
        'openai answers' => ['recall' => 0.85, 'mrr' => 0.95, 'faithfulness' => 0.93, 'p95_ms' => 4000],
        'groq answers' => ['recall' => 0.85, 'mrr' => 0.92, 'faithfulness' => 0.78, 'p95_ms' => 4000],
    ],
];
