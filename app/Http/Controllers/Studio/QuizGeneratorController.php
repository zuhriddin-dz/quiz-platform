<?php

declare(strict_types=1);

namespace App\Http\Controllers\Studio;

use App\Actions\Quiz\GenerateDraft;
use App\Enums\QuizMode;
use App\Exceptions\QuizGenerationException;
use App\Http\Requests\Studio\GenerateQuizRequest;
use App\Services\Ai\QuizGenerator;
use App\Support\SourceText;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * R11 — generate a draft from a description, a file, or both.
 *
 * A separate controller from QuizController rather than two more methods on
 * it: this one talks to a paid third-party service, can fail in eight ways
 * that have nothing to do with the database, and is the only thing in the
 * Studio that can be switched off by configuration. None of that belongs
 * mixed into the hand-authoring path.
 *
 * The generated draft lands in the ordinary editor, which is the whole point.
 * Generation is a faster way to fill a draft, not a second kind of quiz:
 * after this redirect there is nothing about the quiz that says it was
 * generated, and the publish rules (R4.1) judge it exactly as they judge a
 * typed one.
 */
final class QuizGeneratorController
{
    public function __construct(
        private readonly QuizGenerator $generator,
    ) {}

    /**
     * The generate form.
     */
    public function create(): Response
    {
        $this->abortUnlessAvailable();

        $generation = config('openai.generation');

        return Inertia::render('studio/Generate', [
            'modes' => array_map(
                static fn (QuizMode $mode): array => [
                    'value' => $mode->value,
                    'label' => $mode->label(),
                ],
                QuizMode::cases(),
            ),
            'limits' => [
                'default_questions' => $generation['default_questions'],
                'min_questions' => $generation['min_questions'],
                'max_questions' => $generation['max_questions'],
                'max_prompt_characters' => $generation['max_prompt_characters'],
                'max_upload_megabytes' => (int) round($generation['max_upload_kilobytes'] / 1024),
            ],
            /*
             * The accepted list is built from SourceText rather than written
             * out here, so the file picker can never offer something the
             * extractor would then refuse. PDF is reported separately because
             * it depends on a composer package being installed (R11.5).
             */
            'accepts' => array_map(
                static fn (string $extension): string => '.'.$extension,
                SourceText::supportsPdf()
                    ? SourceText::acceptedExtensions()
                    : SourceText::TEXT_EXTENSIONS,
            ),
            'supports_pdf' => SourceText::supportsPdf(),
        ]);
    }

    /**
     * R11.1 to R11.3 — generate, validate, store as a draft, open the editor.
     */
    public function store(
        GenerateQuizRequest $request,
        GenerateDraft $generateDraft,
    ): RedirectResponse {
        $this->abortUnlessAvailable();

        try {
            /*
             * Reading the file happens inside the try with the generation
             * itself, because an unreadable upload and a refused request are
             * the same thing to the creator: the attempt failed, here is why,
             * the form still has what they typed. Two catch sites would mean
             * two ways of saying that.
             */
            $source = $request->hasFile('source')
                ? SourceText::fromUpload($request->file('source'))
                : null;

            $draft = $this->generator->generate(
                brief: $request->validated('brief'),
                source: $source,
                count: (int) $request->validated('question_count'),
            );
        } catch (QuizGenerationException $exception) {
            /*
             * Back to the form with the message and the typed input. The file
             * cannot be restored — browsers do not allow it — so the message
             * never says "try again" without saying what to change.
             */
            return back()
                ->withInput($request->except('source'))
                ->withErrors(['generate' => $exception->getMessage()]);
        }

        $quiz = $generateDraft->handle(
            user: $request->user(),
            draft: $draft,
            mode: QuizMode::from($request->validated('mode')),
            secondsPerQuestion: (int) $request->validated('seconds_per_question'),
        );

        return redirect()
            ->route('studio.quizzes.edit', $quiz)
            ->with('status', $this->summary($draft->count(), $draft->notice()));
    }

    /**
     * R11.5 — with no API key the feature is not merely disabled, it is
     * absent: a 404, the same as any other route that does not exist. The
     * Studio hides its entry points for the same reason, so this is a
     * backstop for a bookmarked URL rather than the normal guard.
     */
    private function abortUnlessAvailable(): void
    {
        abort_unless($this->generator->isConfigured(), 404);
    }

    /**
     * What the creator reads on arriving in the editor. It always states the
     * two things they need to act on: how many questions are there, and that
     * nothing has been published.
     */
    private function summary(int $count, ?string $notice): string
    {
        $message = sprintf(
            '%d question%s drafted. Review them before publishing.',
            $count,
            $count === 1 ? '' : 's',
        );

        return $notice === null ? $message : $message.' '.$notice;
    }
}
