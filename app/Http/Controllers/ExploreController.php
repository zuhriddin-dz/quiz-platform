<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Queries\ExploreQuizzes;
use App\Support\QuizCardPayload;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ExploreController
{
    public function index(Request $request, ExploreQuizzes $exploreQuizzes): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'sort' => ['nullable', 'string', 'in:'.implode(',', ExploreQuizzes::SORTS)],
        ]);

        $search = $filters['q'] ?? null;
        $sort = $exploreQuizzes->normaliseSort($filters['sort'] ?? null);

        $quizzes = $exploreQuizzes->paginate($search, $sort);

        return Inertia::render('Explore', [
            'filters' => [
                'q' => $search,
                'sort' => $sort,
            ],
            'quizzes' => [
                'data' => collect($quizzes->items())
                    ->map(fn (Quiz $quiz): array => QuizCardPayload::from($quiz))
                    ->all(),
                'links' => $quizzes->linkCollection()->toArray(),
                'total' => $quizzes->total(),
                'current_page' => $quizzes->currentPage(),
                'last_page' => $quizzes->lastPage(),
            ],
        ]);
    }
}
