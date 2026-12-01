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
 * Calls the model and returns a draft, or throws QuizGenerationException.
 *
 * Structured Outputs guarantees the SHAPE of the response, not that the
 * content is usable, so NormaliseQuestions is the layer that decides.
 */
final class QuizGenerator
{
    public function __construct(
        private readonly NormaliseQuestions $normalise,
    ) {}

    public function isConfigured(): bool
    {
        return is_string(config('openai.api_key')) && config('openai.api_key') !== '';
    }

    /** @throws QuizGenerationException */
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
     * @return array<string, mixed>
     * @throws QuizGenerationException
     */
    private function decode(Response $response): array
    {
        $json = $response->json();

        if (! is_array($json)) {
            throw QuizGenerationException::unreadableResponse();
        }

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
     * @throws QuizGenerationException
     */
    private function toDraft(array $payload, int $count): GeneratedDraft
    {
        $rows = $payload['questions'] ?? null;

        if (! is_array($rows)) {
            throw QuizGenerationException::unreadableResponse();
        }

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

        return trim(Str::substr(trim($value), 0, $length));
    }
}
