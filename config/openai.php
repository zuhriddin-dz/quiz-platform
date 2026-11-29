<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Credentials
    |--------------------------------------------------------------------------
    |
    | R11.5 — the whole feature is OFF when there is no key. Nothing in the
    | Studio offers AI generation unless `QuizGenerator::isConfigured()` is true, and
    | the route refuses it as well, so a missing key degrades to "the button
    | is not there" rather than to a 500 from the API.
    |
    | The key is a secret: it belongs in the environment only. Never in a
    | committed .env, never in a prop sent to the browser, never logged. The
    | generator logs status codes and error types, not request bodies.
    |
    */

    'api_key' => env('OPENAI_API_KEY'),

    /*
    | Only set this for an organisation/project-scoped key that needs it.
    */
    'organization' => env('OPENAI_ORGANIZATION'),

    'base_url' => rtrim((string) env('OPENAI_BASE_URL', 'https://api.openai.com/v1'), '/'),

    /*
    |--------------------------------------------------------------------------
    | Model
    |--------------------------------------------------------------------------
    |
    | Configurable because model ids move faster than this app will. Checked
    | against OpenAI's models page on 2026-11-29:
    |
    |   gpt-6-luna    $0.10 / $0.50 per 1M tokens   cheapest, structured
    |                                               outputs supported
    |   gpt-6.1-terra $1 / $5                       fast, efficient
    |   gpt-6.2-sol   $2 / $10                      balanced
    |   gpt-6.2-astra $8 / $40                      flagship
    |
    | Luna is the default: writing ten four-option questions from a short
    | source text is not a reasoning problem, and at 1/80th of Astra's output
    | price a creator can regenerate freely. Raise it per environment if the
    | questions come back shallow.
    |
    | `reasoning_effort` is the dial to try FIRST if quality disappoints —
    | `medium` or `high` on Luna costs far less than moving up a tier.
    |
    */

    'model' => env('OPENAI_MODEL', 'gpt-6-luna'),

    'reasoning_effort' => env('OPENAI_REASONING_EFFORT', 'low'),

    /*
    |--------------------------------------------------------------------------
    | HTTP
    |--------------------------------------------------------------------------
    |
    | A generation is a foreground request: the creator is watching a spinner,
    | so this timeout is also the longest they will ever wait. No retries —
    | a retry doubles the bill and the user can press the button again.
    |
    */

    'timeout' => (int) env('OPENAI_TIMEOUT', 90),

    'connect_timeout' => (int) env('OPENAI_CONNECT_TIMEOUT', 10),

    /*
    |--------------------------------------------------------------------------
    | Generation limits
    |--------------------------------------------------------------------------
    |
    | R11.1 — what the creator may ask for, and how much source text is sent.
    |
    | `max_source_characters` is a COST ceiling as much as a context one. The
    | source text is truncated to it before the request is built, so a 300-page
    | PDF cannot quietly turn into a large bill. 24k characters is roughly
    | 6k tokens — about $0.0006 of input on Luna.
    |
    */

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
