<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Service\Generation;

use RuntimeException;

/**
 * Thrown when a generated text cannot be applied or discarded, with the reason as message.
 */
final class ApplyException extends RuntimeException
{
}
