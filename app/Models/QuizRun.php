<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RunStatus;
use Database\Factories\QuizRunFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One attempt at one quiz.
 *
 * @property string $id
 * @property int $quiz_id
 * @property int|null $user_id
 * @property string|null $guest_token
 * @property array<int, int> $question_order
 * @property string|null $salt
 * @property RunStatus $status
 * @property int $score
 * @property int $max_score
 * @property int $correct_count
 * @property Carbon $started_at
 * @property Carbon|null $finished_at
 */
class QuizRun extends Model
{
    /** @use HasFactory<QuizRunFactory> */
    use HasFactory;

    // R2.2 — the primary key is a ULID because it appears in run URLs.
    use HasUlids;

    /** `started_at` / `finished_at` are this row's clock (spec §4). */
    public $timestamps = false;

    protected $fillable = [
        'quiz_id',
        'user_id',
        'guest_token',
        'question_order',
        'salt',
        'status',
        'score',
        'max_score',
        'correct_count',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => RunStatus::class,
            'question_order' => 'array',
            'score' => 'integer',
            'max_score' => 'integer',
            'correct_count' => 'integer',
            // Millisecond precision: the timeout decision subtracts this from
            // the request's arrival time (R5.3).
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        /*
         * R2.3 — exactly one of user_id / guest_token.
         *
         * Enforced here rather than as a CHECK constraint: Postgres and SQLite
         * spell check constraints differently, and R0.4 bars driver-specific
         * SQL. A guard on save covers every code path that goes through
         * Eloquent, which is all of them.
         */
        static::saving(function (self $run): void {
            $hasUser = $run->user_id !== null;
            $hasGuest = $run->guest_token !== null && $run->guest_token !== '';

            if ($hasUser === $hasGuest) {
                throw new LogicException(
                    'A quiz run must belong to exactly one of a user or a guest token.'
                );
            }
        });
    }

    // ---------------------------------------------------------------- relations

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(RunAnswer::class);
    }

    // ----------------------------------------------------------------- state

    public function isGuestRun(): bool
    {
        return $this->user_id === null;
    }

    /**
     * R5.12 — run endpoints accept requests only from the run's owner.
     * A guest token is compared in constant time: it is a bearer secret.
     */
    public function isOwnedBy(?User $user, ?string $guestToken): bool
    {
        if ($this->user_id !== null) {
            return $user !== null && $user->id === $this->user_id;
        }

        return $guestToken !== null
            && $this->guest_token !== null
            && hash_equals($this->guest_token, $guestToken);
    }

    public function questionCount(): int
    {
        return count($this->question_order);
    }

}
