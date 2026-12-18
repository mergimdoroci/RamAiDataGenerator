<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Extension\Content\Category;

use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemDefinition;
use Shopware\Core\Content\Category\CategoryDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityExtension;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * Adds the association category -> generation items to Shopware's category
 * definition. See ProductExtension for why there is no CascadeDelete flag.
 */
class CategoryExtension extends EntityExtension
{
    public const PROPERTY_NAME = 'ramAiGenerationItems';

    public function getEntityName(): string
    {
        return CategoryDefinition::ENTITY_NAME;
    }

    public function extendFields(FieldCollection $collection): void
    {
        $collection->add(
            new OneToManyAssociationField(self::PROPERTY_NAME, GenerationItemDefinition::class, 'category_id')
        );
    }
}
