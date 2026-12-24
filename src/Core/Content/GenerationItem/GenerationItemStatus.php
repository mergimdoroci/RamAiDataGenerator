<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Core\Content\GenerationItem;

/**
 * The statuses a generation item moves through.
 *
 * pending → running → generated → applied | discarded
 *                   → failed
 *                   → skipped
 */
final class GenerationItemStatus
{
    public const PENDING = 'pending';
    public const RUNNING = 'running';
    public const GENERATED = 'generated';
    public const APPLIED = 'applied';
    public const DISCARDED = 'discarded';
    public const FAILED = 'failed';
    public const SKIPPED = 'skipped';
}
