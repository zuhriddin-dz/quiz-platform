<?php

declare(strict_types=1);
use App\Providers\AppServiceProvider;
use App\Providers\RateLimitServiceProvider;

/*
 * NOTE: if the starter kit's own `bootstrap/providers.php` listed providers
 * beyond AppServiceProvider, MERGE them into this list rather than letting
 * this file replace theirs.
 */

return [
    AppServiceProvider::class,
    RateLimitServiceProvider::class,
];
