<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Quiz;
use App\Models\User;

final class QuizPolicy
{
    public function view(?User $user, Quiz $quiz): bool
    {
        if ($quiz->status->isPubliclyPlayable()) {
            return true;
        }

        return $quiz->isOwnedBy($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Quiz $quiz): bool
    {
        return $quiz->isOwnedBy($user) && $quiz->status->isEditable();
    }

    public function delete(User $user, Quiz $quiz): bool
    {
        return $quiz->isOwnedBy($user) && $quiz->status->isDeletable();
    }

    public function publish(User $user, Quiz $quiz): bool
    {
        return $quiz->isOwnedBy($user) && ! $quiz->status->isPubliclyPlayable();
    }

    public function unpublish(User $user, Quiz $quiz): bool
    {
        return $quiz->isOwnedBy($user) && $quiz->status->isPubliclyPlayable();
    }

    public function duplicate(User $user, Quiz $quiz): bool
    {
        return $quiz->isOwnedBy($user) && ! $quiz->status->isEditable();
    }

    public function vote(User $user, Quiz $quiz): bool
    {
        return $quiz->status->isPubliclyPlayable()
            && $quiz->is_listed
            && ! $quiz->isOwnedBy($user);
    }

    public function viewStats(User $user, Quiz $quiz): bool
    {
        return $quiz->isOwnedBy($user);
    }
}
