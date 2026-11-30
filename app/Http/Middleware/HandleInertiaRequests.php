<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Ai\QuizGenerator;
use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /**
     * Props shared with every page.
     *
     * R1.4 — this is an explicit allowlist, not a serialised model. The Google
     * display name and avatar are public; the email is never shown to anyone,
     * so it must not be here even though `$hidden` on the model would also
     * catch it. Two layers, because one leak is permanent.
     *
     * @return array<string, mixed>
     */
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

            /*
             * R11.5 — whether the Studio may offer AI generation.
             *
             * Shared rather than passed per page because two pages need it
             * (the Studio list and the new-quiz form) and a third will when
             * the editor grows a "generate more questions" action. It carries
             * no key, no model name and no quota — only the one bit the UI
             * needs, so nothing about the provider reaches the browser.
             *
             * This is NOT the authorization. `QuizGeneratorController` 404s
             * on its own check; this only decides whether a button is drawn.
             */
            'ai' => [
                'enabled' => $user !== null && app(QuizGenerator::class)->isConfigured(),
            ],

            // One-off messages from a redirect (a failed Google callback, say).
            'flash' => [
                'error' => fn (): ?string => $request->session()->get('error'),
                'status' => fn (): ?string => $request->session()->get('status'),
            ],

        ];
    }
}
