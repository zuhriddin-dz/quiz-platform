<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The quiz lifecycle: draft -> published <-> unpublished.
 *
 * The three predicates below are the spec's lifecycle table (§5) expressed
 * once, so Phase 3's policies and Phase 4's guards cannot drift apart.
 */
enum QuizStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Unpublished = 'unpublished';

    /**
     * Only drafts can be edited. Published quizzes are immutable permanently,
     * and an unpublished quiz is a published quiz that is merely hidden.
     */
    public function isEditable(): bool
    {
        return $this === self::Draft;
    }

    /**
     * Only drafts can be deleted (R4.6). Published and unpublished quizzes can
     * never be deleted, because other players' history points at them.
     */
    public function isDeletable(): bool
    {
        return $this === self::Draft;
    }

    /**
     * Everyone, guests included, may play a published quiz. Drafts and
     * unpublished quizzes are playable only by their creator.
     */
    public function isPubliclyPlayable(): bool
    {
        return $this === self::Published;
    }

    /**
     * R14.1 — the word a creator sees, in their language.
     *
     * The key is built from the case value, so the three cases and the three
     * `studio.status_*` keys cannot drift apart without `lang_check.py`
     * noticing. The Studio pills read the same strings through `t()`, so a
     * draft is called the same thing on the server and in the browser.
     */
    public function label(): string
    {
        return __('app.studio.status_'.$this->value);
    }
}
