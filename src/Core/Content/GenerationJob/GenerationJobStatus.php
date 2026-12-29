<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Core\Content\GenerationJob;

/**
 * The statuses a generation job moves through.
 *
 * pending → running → finished
 */
final class GenerationJobStatus
{
    public const PENDING = 'pending';
    public const RUNNING = 'running';
    public const FINISHED = 'finished';
}
