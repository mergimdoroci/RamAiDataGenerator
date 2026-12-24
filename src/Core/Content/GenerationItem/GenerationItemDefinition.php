<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Core\Content\GenerationItem;

use Ram\AiDataGenerator\Core\Content\GenerationJob\GenerationJobDefinition;
use Shopware\Core\Content\Category\CategoryDefinition;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\AllowHtml;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\JsonField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\LongTextField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ReferenceVersionField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

/**
 * Describes the table ram_ai_generation_item to the DAL.
 *
 * One item is the work for exactly one product or one category
 * inside a generation job: its status, the generated text, the cost
 * and the facts the AI received.
 */
class GenerationItemDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'ram_ai_generation_item';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return GenerationItemEntity::class;
    }

    public function getCollectionClass(): string
    {
        return GenerationItemCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),

            (new FkField('job_id', 'jobId', GenerationJobDefinition::class))->addFlags(new Required()),
            new ManyToOneAssociationField('job', 'job_id', GenerationJobDefinition::class, 'id', false),

            new FkField('product_id', 'productId', ProductDefinition::class),
            (new ReferenceVersionField(ProductDefinition::class))->addFlags(new Required()),
            new ManyToOneAssociationField('product', 'product_id', ProductDefinition::class, 'id', false),

            new FkField('category_id', 'categoryId', CategoryDefinition::class),
            (new ReferenceVersionField(CategoryDefinition::class))->addFlags(new Required()),
            new ManyToOneAssociationField('category', 'category_id', CategoryDefinition::class, 'id', false),

            (new StringField('status', 'status'))->addFlags(new Required()),
            (new LongTextField('generated_text', 'generatedText'))->addFlags(new AllowHtml()),
            new StringField('model', 'model'),
            new IntField('prompt_tokens', 'promptTokens'),
            new IntField('completion_tokens', 'completionTokens'),
            new LongTextField('error_message', 'errorMessage'),
            new JsonField('input_data', 'inputData'),
        ]);
    }
}
