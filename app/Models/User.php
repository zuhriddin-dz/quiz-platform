<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * @property int $id
 * @property string $google_id
 * @property string $name
 * @property string $email
 * @property string|null $avatar_url
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'google_id',
        'name',
        'email',
        'avatar_url',
    ];

    /** @var list<string> */
    protected $hidden = [
        'email',
        'google_id',
        'remember_token',
    ];

    // ---------------------------------------------------------------- relations

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(QuizVote::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(QuizRun::class);
    }

    public function quizStats(): HasMany
    {
        return $this->hasMany(QuizUserStat::class);
    }
}
