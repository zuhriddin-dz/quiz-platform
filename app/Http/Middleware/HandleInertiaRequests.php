<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Ai\QuizGenerator;
use App\Support\Locales;
use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),

            // Used by the footer and the legal pages.
            'app_name' => config('app.name'),

            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->id,
                    'name' => $user->name,
                    'avatar_url' => $user->avatar_url,
                ],
            ],

            'ai' => [
                'enabled' => $user !== null && app(QuizGenerator::class)->isConfigured(),
            ],

            'i18n' => fn (): array => [
                'locale' => app()->getLocale(),
                'locales' => Locales::options(),
                'messages' => Locales::messages(),
            ],

            // One-off messages from a redirect (a failed Google callback, say).
            'flash' => [
                'error' => fn (): ?string => $request->session()->get('error'),
                'status' => fn (): ?string => $request->session()->get('status'),
            ],

        ];
    }
}
