<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Core\Content\GenerationJob;

use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\BoolField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\FkField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\PrimaryKey;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\Required;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IdField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\IntField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ListField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\OneToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StringField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;
use Shopware\Core\System\Language\LanguageDefinition;
use Shopware\Core\System\SalesChannel\SalesChannelDefinition;

/**
 * Describes the table ram_ai_generation_job to the DAL.
 *
 * One job is one generation request from the administration
 * ("write descriptions for these products in German").
 */
class GenerationJobDefinition extends EntityDefinition
{
    public const ENTITY_NAME = 'ram_ai_generation_job';

    public function getEntityName(): string
    {
        return self::ENTITY_NAME;
    }

    public function getEntityClass(): string
    {
        return GenerationJobEntity::class;
    }

    public function getCollectionClass(): string
    {
        return GenerationJobCollection::class;
    }

    protected function defineFields(): FieldCollection
    {
        return new FieldCollection([
            (new IdField('id', 'id'))->addFlags(new PrimaryKey(), new Required()),

            (new StringField('type', 'type'))->addFlags(new Required()),
            (new StringField('source_type', 'sourceType'))->addFlags(new Required()),
            (new ListField('source_ids', 'sourceIds', IdField::class))->addFlags(new Required()),

            (new FkField('language_id', 'languageId', LanguageDefinition::class))->addFlags(new Required()),
            new ManyToOneAssociationField('language', 'language_id', LanguageDefinition::class, 'id', false),

            new FkField('sales_channel_id', 'salesChannelId', SalesChannelDefinition::class),
            new ManyToOneAssociationField('salesChannel', 'sales_channel_id', SalesChannelDefinition::class, 'id', false),

            new BoolField('apply_automatically', 'applyAutomatically'),

            (new StringField('status', 'status'))->addFlags(new Required()),

            new IntField('total_count', 'totalCount'),
            new IntField('done_count', 'doneCount'),
            new IntField('failed_count', 'failedCount'),

            new OneToManyAssociationField('items', GenerationItemDefinition::class, 'job_id'),
        ]);
    }
}
