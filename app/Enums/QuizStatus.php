<?php

declare(strict_types=1);

namespace App\Enums;

enum QuizStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Unpublished = 'unpublished';

    public function isEditable(): bool
    {
        return $this === self::Draft;
    }

    public function isDeletable(): bool
    {
        return $this === self::Draft;
    }

    public function isPubliclyPlayable(): bool
    {
        return $this === self::Published;
    }

    public function label(): string
    {
        return __('app.studio.status_'.$this->value);
    }
}
