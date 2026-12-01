<?php

/*
|--------------------------------------------------------------------------
| StudySmart algorithm configuration
|--------------------------------------------------------------------------
| These are proposed project defaults (spec §5–§9). They are versioned in ss_algorithm_configs
| and recorded on every generated plan, so changes never rewrite historical evidence.
*/

return [
    'algorithm_version' => env('STUDYSMART_ALGORITHM_VERSION', 'v1.0'),

    /** Where "stop viewing as student" returns the administrator. */
    'admin_url' => env('STUDYSMART_ADMIN_URL', 'http://localhost:5174/studysmart'),

    'mastery' => [
        'alpha' => (float) env('STUDYSMART_EWMA_ALPHA', 0.40),
        'developing_threshold' => 60.0,
        'mastered_threshold' => 80.0,
    ],

    'deadlines' => [
        'urgency_horizon_days' => 2,
    ],

    'revision' => [
        'share' => (float) env('STUDYSMART_REVISION_SHARE', 0.25),
        'minutes_per_card' => (int) env('STUDYSMART_MINUTES_PER_CARD', 2),
    ],

    'resources' => [
        'limit' => 5,
    ],
];
