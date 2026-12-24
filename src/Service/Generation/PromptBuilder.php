<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Service\Generation;

use Ram\AiDataGenerator\Service\GenerationSettings;

/**
 * Turns the settings and a product's facts into the instructions and input for the AI.
 */
class PromptBuilder
{
    public function __construct(
        private readonly GenerationSettings $generationSettings,
    ) {
    }

    /**
     * @param array<string, mixed> $facts
     */
    public function buildProductPrompt(array $facts, string $locale, ?string $salesChannelId = null): Prompt
    {
        $lines = [
            'You write product descriptions for an online shop.',
            'Write in the language with the locale code ' . $locale . '.',
            'Tone: ' . $this->toneDescription($this->generationSettings->getTone($salesChannelId)) . '.',
            'Length: at most ' . $this->generationSettings->getMaxWords($salesChannelId) . ' words.',
            'Use only the facts provided. Never invent materials, sizes, certifications or other details.',
            'Do not mention prices, stock, delivery times or discounts.',
            'Format: HTML using only <p>, <ul>, <li> and <strong>. No headings, no Markdown, no code fences.',
        ];

        $extra = trim($this->generationSettings->getExtraInstructions($salesChannelId));

        if ($extra !== '') {
            $lines[] = 'Additional instructions from the shop owner: ' . $extra;
        }

        $input = "Product facts as JSON:\n" . json_encode(
            $facts,
            \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
        );

        return new Prompt(implode("\n", $lines), $input);
    }

    /**
     * Translates the tone ID stored by config.xml into a sentence the AI understands.
     * Note: the option labelled "Premium" in the admin is stored as "luxury".
     */
    private function toneDescription(string $tone): string
    {
        return match ($tone) {
            'friendly' => 'friendly and warm, addressing the customer directly',
            'luxury' => 'elegant and premium, emphasising quality and exclusivity',
            'technical' => 'precise and technical, focused on specifications',
            default => 'professional and factual',
        };
    }
}
