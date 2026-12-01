<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Ai\QuizGenerator;
use App\Support\GuestToken;
use Inertia\Inertia;
use Inertia\Response;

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

    /** @return array<string, mixed> */
    private function shared(): array
    {
        return [
            'app_name' => (string) config('app.name'),
            'site' => rtrim((string) config('app.url'), '/'),
            'contact' => (string) config('app.support_email'),
            'updated' => '30 November 2026',
        ];
    }
}
