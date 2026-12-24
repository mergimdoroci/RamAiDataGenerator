<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Service\Generation;

use Shopware\Core\Defaults;
use Shopware\Core\Framework\Api\Context\SystemSource;
use Shopware\Core\Framework\Context;

/**
 * Builds the Context a generation runs in: the job's language with the
 * system language as fallback, live data, and variants inheriting from their parent.
 */
final class GenerationContextFactory
{
    public static function forLanguage(string $languageId): Context
    {
        return new Context(
            new SystemSource(),
            [],
            Defaults::CURRENCY,
            array_values(array_unique([strtolower($languageId), Defaults::LANGUAGE_SYSTEM])),
            Defaults::LIVE_VERSION,
            1.0,
            true,
        );
    }
}
