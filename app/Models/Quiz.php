<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QuizStatus;
use App\Exceptions\ImmutableQuizException;
use Database\Factories\QuizFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $ulid
 * @property int $user_id
 * @property string $title
 * @property string|null $description
 * @property int $seconds_per_question
 * @property QuizStatus $status
 * @property bool $is_listed
 * @property Carbon|null $published_at
 * @property int $upvotes_count
 * @property int $runs_count
 * @property int $score_sum
 * @property int $max_score_sum
 */
class Quiz extends Model
{
    /** @use HasFactory<QuizFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'seconds_per_question',
        'status',
        'is_listed',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => QuizStatus::class,
            'is_listed' => 'boolean',
            'published_at' => 'datetime',
            'seconds_per_question' => 'integer',
            'upvotes_count' => 'integer',
            'runs_count' => 'integer',
            'score_sum' => 'integer',
            'max_score_sum' => 'integer',
        ];
    }

    /** @var list<string> */
    public const IMMUTABLE_ATTRIBUTES = [
        'title',
        'description',
        'seconds_per_question',
        'user_id',
        'ulid',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $quiz): void {
            $quiz->ulid ??= (string) Str::ulid();
        });

        static::updating(function (self $quiz): void {
            if ($quiz->statusBeforeSave()->isEditable()) {
                return;
            }

            $changed = array_keys(array_intersect_key(
                $quiz->getDirty(),
                array_flip(self::IMMUTABLE_ATTRIBUTES),
            ));

            if ($changed !== []) {
                throw ImmutableQuizException::forAttributes($changed);
            }
        });

        static::deleting(function (self $quiz): void {
            if (! $quiz->status->isDeletable()) {
                throw ImmutableQuizException::forDeletion();
            }
        });
    }

    public function statusBeforeSave(): QuizStatus
    {
        $original = $this->getOriginal('status');

        if ($original instanceof QuizStatus) {
            return $original;
        }

        return $original === null
            ? QuizStatus::Draft
            : QuizStatus::from((string) $original);
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    // ---------------------------------------------------------------- relations

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(QuizVote::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(QuizRun::class);
    }

    public function userStats(): HasMany
    {
        return $this->hasMany(QuizUserStat::class);
    }

    // --------------------------------------------------------------- derived

    public const MINIMUM_COUNTED_RUNS = 10;

    public function hasEnoughRuns(): bool
    {
        return $this->runs_count >= self::MINIMUM_COUNTED_RUNS;
    }

    public function averageScoreFraction(): ?float
    {
        if (! $this->hasEnoughRuns() || $this->max_score_sum === 0) {
            return null;
        }

        return $this->score_sum / $this->max_score_sum;
    }

    public function averageScore(): ?float
    {
        if (! $this->hasEnoughRuns() || $this->runs_count === 0) {
            return null;
        }

        return $this->score_sum / $this->runs_count;
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $user->id === $this->user_id;
    }
}
