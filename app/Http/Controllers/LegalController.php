<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Ai\QuizGenerator;
use App\Support\GuestToken;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The privacy policy and terms, which Google's OAuth consent screen requires
 * as public URLs before an app can be published.
 *
 * A controller rather than route closures: `start-container.sh` runs
 * `route:cache` on every boot, and closures cannot be cached — a closure here
 * would fail every production boot. (That exact mistake already cost this
 * project one deploy, via an orphaned `routes/settings.php`.)
 *
 * The facts below are passed in rather than written into the page, so that
 * changing the real behaviour changes the published policy with it. A privacy
 * policy that drifts from the code is worse than none: it is a false promise.
 */
final class LegalController
{
    public function privacy(QuizGenerator $generator): Response
    {
        return Inertia::render('legal/Privacy', [
            'facts' => [
                ...$this->shared(),
                // Two years, stated in the unit a reader thinks in.
                'guest_cookie_years' => (int) round(GuestToken::LIFETIME_MINUTES / (60 * 24 * 365)),
                'guest_cookie_name' => GuestToken::COOKIE,
                /*
                 * Only disclose the OpenAI processing when it is actually
                 * switched on. With no API key the feature does not exist
                 * (R11.5), and claiming otherwise would describe a transfer
                 * that never happens.
                 */
                'ai_enabled' => $generator->isConfigured(),
                'ai_model' => (string) config('openai.model'),
            ],
        ]);
    }

    public function terms(): Response
    {
        return Inertia::render('legal/Terms', [
            'facts' => $this->shared(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function shared(): array
    {
        return [
            'app_name' => (string) config('app.name'),
            'site' => rtrim((string) config('app.url'), '/'),
            // Set SUPPORT_EMAIL in the hosting environment. Deliberately not
            // defaulted to a real address: this repository is public, and a
            // personal address committed to it is a spam target forever.
            'contact' => (string) config('app.support_email'),
            'updated' => '30 November 2026',
        ];
    }
}
