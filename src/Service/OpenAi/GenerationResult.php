<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Service\OpenAi;

final readonly class GenerationResult
{
    public function __construct(
        public string $text,
        public string $model,
        public int $inputTokens,
        public int $outputTokens
    )
    {
    }
}