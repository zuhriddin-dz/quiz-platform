<?php

declare(strict_types=1);

namespace App\Actions\Quiz;

use App\Models\Quiz;
use App\Models\QuizVote;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ToggleVote
{
    /** @return bool true if the user has now voted, false if the vote was removed */
    public function handle(User $user, Quiz $quiz): bool
    {
        return DB::transaction(function () use ($user, $quiz): bool {
            $existing = QuizVote::query()
                ->where('user_id', $user->id)
                ->where('quiz_id', $quiz->id)
                ->first();

            if ($existing !== null) {
                $existing->delete();
                $voted = false;
            } else {
                QuizVote::create([
                    'user_id' => $user->id,
                    'quiz_id' => $quiz->id,
                ]);

                $voted = true;
            }

            // Derived from the rows, in this transaction.
            $quiz->upvotes_count = $quiz->votes()->count();
            $quiz->save();

            return $voted;
        });
    }
}
