<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Service\Generation;

/**
 * Thrown when a generation item ID does not exist.
 *
 * It extends ApplyException, so code that catches ApplyException still catches it,
 * while the API can tell "not found" (404) apart from "not allowed now" (409).
 */
final class ItemNotFoundException extends ApplyException
{
}
