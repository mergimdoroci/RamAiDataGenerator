<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Core\Content\GenerationItem;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * A typed list of generation items, as returned by a repository search.
 *
 * @extends EntityCollection<GenerationItemEntity>
 */
class GenerationItemCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return GenerationItemEntity::class;
    }
}
