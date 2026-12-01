<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Quiz\ToggleVote;
use App\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class VoteController
{
    public function __invoke(Request $request, Quiz $quiz, ToggleVote $toggleVote): RedirectResponse
    {
        // R8.1 — signed in, published and listed, not your own.
        abort_unless($request->user()->can('vote', $quiz), 403);

        $toggleVote->handle($request->user(), $quiz);

        return back();
    }
}
