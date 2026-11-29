<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Exceptions\QuizGenerationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * R11.1 — one request to OpenAI, one validated draft back.
 *
 * Laravel's `Http` facade rather than an SDK, for two reasons: the request is
 * a single POST with a hand-written JSON schema and an SDK would add a
 * dependency to save about ten lines, and `Http::fake()` makes the whole
 * feature testable without a key or a network.
 *
 * Deliberately NOT retried. A retry on a model call doubles the bill for the
 * same answer, and the creator is sitting in front of a button they can press
 * again themselves. The only thing a retry would genuinely help with — a 429
 * from the provider — is exactly the case where retrying immediately is
 * wrong.
 *
 * What is logged: status codes, error types, token usage. Never the request
 * body and never the reply text, because both contain the creator's source
 * material, which may be someone else's copyrighted work.
 */
final class QuizGenerator
{
    public function __construct(
        private readonly NormaliseQuestions $normalise,
    ) {}

    /**
     * R11.5 — with no key the feature does not exist: the Studio hides it and
     * the route refuses it.
     */
    public function isConfigured(): bool
    {
        return is_string(config('openai.api_key')) && config('openai.api_key') !== '';
    }

    /**
     * @throws QuizGenerationException
     */
    public function generate(?string $brief, ?string $source, int $count): GeneratedDraft
    {
        if (! $this->isConfigured()) {
            throw QuizGenerationException::notConfigured();
        }

        if (($brief === null || trim($brief) === '') && ($source === null || trim($source) === '')) {
            throw QuizGenerationException::noInput();
        }

        $response = $this->send(DraftRequest::body(
            model: (string) config('openai.model'),
            brief: $brief,
            source: $source,
            count: $count,
            reasoningEffort: (string) config('openai.reasoning_effort'),
        ));

        $payload = $this->decode($response);

        return $this->toDraft($payload, $count);
    }

    /**
     * @param  array<string, mixed>  $body
     *
     * @throws QuizGenerationException
     */
    private function send(array $body): Response
    {
        $headers = ['Authorization' => 'Bearer '.config('openai.api_key')];

        $organization = config('openai.organization');

        if (is_string($organization) && $organization !== '') {
            $headers['OpenAI-Organization'] = $organization;
        }

        try {
            $response = Http::withHeaders($headers)
                ->timeout((int) config('openai.timeout'))
                ->connectTimeout((int) config('openai.connect_timeout'))
                ->asJson()
                ->acceptJson()
                ->post(config('openai.base_url').'/responses', $body);
        } catch (ConnectionException $exception) {
            Log::warning('Quiz generation could not reach OpenAI.', [
                'reason' => $exception->getMessage(),
            ]);

            throw QuizGenerationException::connectionFailed();
        }

        if ($response->failed()) {
            /*
             * The provider's own error message is logged but never shown: an
             * error body can echo the request, and the request contains the
             * creator's source text. QuizGenerationException picks the wording
             * from the status code alone.
             */
            Log::warning('Quiz generation was refused by OpenAI.', [
                'status' => $response->status(),
                'type' => data_get($response->json(), 'error.type'),
                'code' => data_get($response->json(), 'error.code'),
            ]);

            throw QuizGenerationException::requestFailed($response->status());
        }

        return $response;
    }

    /**
     * Pull the JSON object out of a Responses API reply.
     *
     * The reply is an `output` LIST, not a single message: a reasoning model
     * puts a reasoning item in it before the message, so the text cannot be
     * read from a fixed index. `output_text` is an SDK convenience and is not
     * guaranteed on the wire, so the list is walked instead.
     *
     * @return array<string, mixed>
     *
     * @throws QuizGenerationException
     */
    private function decode(Response $response): array
    {
        $json = $response->json();

        if (! is_array($json)) {
            throw QuizGenerationException::unreadableResponse();
        }

        /*
         * `incomplete` means the model stopped early, almost always on the
         * output token ceiling. Whatever text it produced is a truncated JSON
         * document, so there is nothing to salvage — say so rather than fail
         * on a parse error further down.
         */
        if (($json['status'] ?? null) === 'incomplete') {
            $reason = data_get($json, 'incomplete_details.reason');

            Log::warning('Quiz generation stopped early.', ['reason' => $reason]);

            throw QuizGenerationException::incomplete(is_string($reason) ? $reason : null);
        }

        $text = null;

        foreach ((array) ($json['output'] ?? []) as $item) {
            foreach ((array) (is_array($item) ? ($item['content'] ?? []) : []) as $part) {
                if (! is_array($part)) {
                    continue;
                }

                // A refusal outranks any text: the model declined, and the
                // schema guarantee does not apply to a refusal.
                if (($part['type'] ?? null) === 'refusal') {
                    Log::info('Quiz generation was declined by the model.');

                    throw QuizGenerationException::refused();
                }

                if ($text === null && ($part['type'] ?? null) === 'output_text' && is_string($part['text'] ?? null)) {
                    $text = $part['text'];
                }
            }
        }

        if ($text === null || trim($text) === '') {
            Log::warning('Quiz generation returned no text.', [
                'status' => $json['status'] ?? null,
            ]);

            throw QuizGenerationException::unreadableResponse();
        }

        $decoded = json_decode($text, associative: true);

        if (! is_array($decoded)) {
            Log::warning('Quiz generation returned text that is not JSON.', [
                'json_error' => json_last_error_msg(),
            ]);

            throw QuizGenerationException::unreadableResponse();
        }

        Log::info('Quiz generation succeeded.', [
            'model' => $json['model'] ?? null,
            'input_tokens' => data_get($json, 'usage.input_tokens'),
            'output_tokens' => data_get($json, 'usage.output_tokens'),
        ]);

        return $decoded;
    }

    /**
     * @param  array<string, mixed>  $payload
     *
     * @throws QuizGenerationException
     */
    private function toDraft(array $payload, int $count): GeneratedDraft
    {
        $rows = $payload['questions'] ?? null;

        if (! is_array($rows)) {
            throw QuizGenerationException::unreadableResponse();
        }

        /*
         * The cap is what the creator asked for, not the schema maximum: a
         * model that returns fifteen when ten were requested has not given
         * the creator a bonus, it has given them five rows to delete.
         */
        $result = $this->normalise->handle($rows, $count);

        if ($result['questions'] === []) {
            throw QuizGenerationException::nothingUsable($result['dropped']);
        }

        return new GeneratedDraft(
            title: $this->title($payload['title'] ?? null),
            description: $this->clamp($payload['description'] ?? null, 500),
            questions: $result['questions'],
            dropped: $result['dropped'],
            reasons: $result['reasons'],
        );
    }

    /**
     * The title is NOT allowed to be empty: `title` is required when the
     * creator later saves the draft, so an empty one would make the editor's
     * first save fail on a field they never filled in.
     */
    private function title(mixed $value): string
    {
        $title = $this->clamp($value, 80);

        return $title === '' ? 'Untitled quiz' : $title;
    }

    private function clamp(mixed $value, int $length): string
    {
        if (! is_string($value)) {
            return '';
        }

        // `limit` adds an ellipsis, which would push the result back over the
        // column limit, so the cut is plain.
        return trim(Str::substr(trim($value), 0, $length));
    }
}
