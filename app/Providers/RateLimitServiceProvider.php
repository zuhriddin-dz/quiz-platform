<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\GuestToken;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class RateLimitServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->limitStartingRuns();
        $this->limitVoting();
        $this->limitGenerating();
    }

    private function limitStartingRuns(): void
    {
        RateLimiter::for('start-run', function (Request $request): Limit {
            $perMinute = (int) config('quiz.rate_limits.start_run_per_minute');

            if ($user = $request->user()) {
                return Limit::perMinute($perMinute)->by('run:user:'.$user->id);
            }

            $token = GuestToken::fromRequest($request) ?? 'no-token';

            return Limit::perMinute($perMinute)->by('run:guest:'.$token.'|'.$request->ip());
        });
    }

    private function limitVoting(): void
    {
        RateLimiter::for('vote', function (Request $request): Limit {
            $perMinute = (int) config('quiz.rate_limits.vote_per_minute');

            return Limit::perMinute($perMinute)->by('vote:user:'.$request->user()?->id);
        });
    }

    private function limitGenerating(): void
    {
        RateLimiter::for('generate-quiz', function (Request $request): Limit {
            $perHour = (int) config('quiz.rate_limits.generate_per_hour');

            $key = ($user = $request->user()) !== null
                ? 'generate:user:'.$user->id
                : 'generate:guest:'.$request->ip();

            return Limit::perHour($perHour)->by($key);
        });
    }
}
