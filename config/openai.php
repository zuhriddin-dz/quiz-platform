<?php

declare(strict_types=1);

return [

    'api_key' => env('OPENAI_API_KEY'),

    'organization' => env('OPENAI_ORGANIZATION'),

    'base_url' => rtrim((string) env('OPENAI_BASE_URL', 'https://api.openai.com/v1'), '/'),

    'model' => env('OPENAI_MODEL', 'gpt-6-luna'),

    'reasoning_effort' => env('OPENAI_REASONING_EFFORT', 'low'),

    'timeout' => (int) env('OPENAI_TIMEOUT', 90),

    'connect_timeout' => (int) env('OPENAI_CONNECT_TIMEOUT', 10),

    'generation' => [
        'default_questions' => 10,
        'min_questions' => 5,
        'max_questions' => 15,

        'max_prompt_characters' => 2000,
        'max_source_characters' => (int) env('OPENAI_MAX_SOURCE_CHARACTERS', 24000),

        // Matches the upload limit the request validates, in kilobytes.
        'max_upload_kilobytes' => (int) env('OPENAI_MAX_UPLOAD_KB', 4096),
    ],

];
