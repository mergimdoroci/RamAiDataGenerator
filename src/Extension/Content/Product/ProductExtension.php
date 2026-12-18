<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Extension\Content\Product;

use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemDefinition;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityExtension;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * Adds the association product -> generation items to Shopware's product
 * definition, so products can be loaded or filtered by their generations
 * (e.g. "has an applied description").
 *
 * No CascadeDelete flag on purpose: deletion is handled by the database
 * foreign key, and the flag would copy our items when a product is
 * duplicated or versioned.
 */
class ProductExtension extends EntityExtension
{
    public const PROPERTY_NAME = 'ramAiGenerationItems';

    public function getEntityName(): string
    {
        return ProductDefinition::ENTITY_NAME;
    }

    public function extendFields(FieldCollection $collection): void
    {
        $collection->add(
            new OneToManyAssociationField(self::PROPERTY_NAME, GenerationItemDefinition::class, 'product_id')
        );
    }
}
