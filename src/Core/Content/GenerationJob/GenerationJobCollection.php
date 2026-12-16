<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Core\Content\GenerationJob;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * A typed list of generation jobs, as returned by a repository search.
 *
 * @extends EntityCollection<GenerationJobEntity>
 */
class GenerationJobCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return GenerationJobEntity::class;
    }
}
