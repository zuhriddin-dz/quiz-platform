<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use Laravel\Socialite\Contracts\User as GoogleUser;

final class UpsertGoogleUser
{
    public function handle(GoogleUser $googleUser): User
    {
        $googleId = (string) $googleUser->getId();

        return User::updateOrCreate(
            ['google_id' => $googleId],
            [
                'name' => $this->resolveName($googleUser),
                'email' => (string) $googleUser->getEmail(),
                'avatar_url' => $googleUser->getAvatar(),
            ],
        );
    }

    private function resolveName(GoogleUser $googleUser): string
    {
        foreach ([$googleUser->getName(), $googleUser->getNickname()] as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return 'Player';
    }
}
