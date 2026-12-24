<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Service\Generation;

/**
 * The two texts sent to the AI: the rules (instructions) and the task (input).
 */
final readonly class Prompt
{
    public function __construct(
        public string $instructions,
        public string $input,
    ) {
    }
}
