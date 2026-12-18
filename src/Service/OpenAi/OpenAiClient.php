<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Service\OpenAi;

use Ram\AiDataGenerator\Service\GenerationSettings;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Sends prompts to the OpenAI Responses API.
 */
class OpenAiClient
{
    private const ENDPOINT = 'https://api.openai.com/v1/responses';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly GenerationSettings $generationSettings
    ) {
    }

    /**
     * @throws OpenAiException
     */
    public function generate(string $instructions, string $input, ?string $salesChannelId = null): GenerationResult
    {
        $apiKey = $this->generationSettings->getApiKey($salesChannelId);
        $model = $this->generationSettings->getModel($salesChannelId);

        if ($apiKey === '') {
            throw new OpenAiException('No OpenAI API key configured');
        }

        try {
            $response = $this->httpClient->request('POST', self::ENDPOINT, [
                'auth_bearer' => $apiKey,
                'json' => [
                    'model' => $model,
                    'instructions' => $instructions,
                    'input' => $input,
                ],
                'timeout' => 60,
            ]);

            $statusCode = $response->getStatusCode();
            $data = $response->toArray(false);
        } catch (TransportExceptionInterface | DecodingExceptionInterface $e) {
            throw new OpenAiException('Could not reach OpenAI: ' . $e->getMessage(), 0, $e);
        }

        if ($statusCode !== 200) {
            $message = $data['error']['message'] ?? 'Unknown error';

            throw new OpenAiException(\sprintf('OpenAI error (%d): %s', $statusCode, $message));
        }

        $text = $this->extractText($data);

        if ($text === '') {
            $status = $data['status'] ?? 'unknown';
            $reason = $data['incomplete_details']['reason'] ?? 'none';

            throw new OpenAiException(\sprintf('OpenAI returned no text (status: %s, reason: %s)', $status, $reason));
        }

        return new GenerationResult(
            $text,
            $data['model'] ?? $model,
            $data['usage']['input_tokens'] ?? 0,
            $data['usage']['output_tokens'] ?? 0,
        );
    }

    /**
     * Collects the text parts of all message items. Reasoning models put a
     * "reasoning" item before the message, so the text is not always at output[0].
     *
     * @param array<string, mixed> $data
     */
    private function extractText(array $data): string
    {
        $text = '';

        foreach ($data['output'] ?? [] as $item) {
            if (($item['type'] ?? null) !== 'message') {
                continue;
            }

            foreach ($item['content'] ?? [] as $part) {
                if (($part['type'] ?? null) === 'output_text') {
                    $text .= $part['text'] ?? '';
                }
            }
        }

        return trim($text);
    }
}