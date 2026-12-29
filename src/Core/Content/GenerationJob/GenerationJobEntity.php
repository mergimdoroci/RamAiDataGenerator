<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Core\Content\GenerationJob;

use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemCollection;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;
use Shopware\Core\System\Language\LanguageEntity;
use Shopware\Core\System\SalesChannel\SalesChannelEntity;

/**
 * One row of ram_ai_generation_job as a PHP object.
 *
 * Property names must match the property names in GenerationJobDefinition:
 * the DAL fills them by name.
 */
class GenerationJobEntity extends Entity
{
    use EntityIdTrait;

    protected string $type;

    protected string $sourceType;

    /**
     * @var list<string>
     */
    protected array $sourceIds = [];

    protected string $languageId;

    protected ?LanguageEntity $language = null;

    protected ?string $salesChannelId = null;

    protected ?SalesChannelEntity $salesChannel = null;

    protected bool $applyAutomatically = false;

    protected string $status;

    protected int $totalCount = 0;

    protected int $doneCount = 0;

    protected int $failedCount = 0;

    protected ?GenerationItemCollection $items = null;

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): void
    {
        $this->type = $type;
    }

    public function getSourceType(): string
    {
        return $this->sourceType;
    }

    public function setSourceType(string $sourceType): void
    {
        $this->sourceType = $sourceType;
    }

    /**
     * @return list<string>
     */
    public function getSourceIds(): array
    {
        return $this->sourceIds;
    }

    /**
     * @param list<string> $sourceIds
     */
    public function setSourceIds(array $sourceIds): void
    {
        $this->sourceIds = $sourceIds;
    }

    public function getLanguageId(): string
    {
        return $this->languageId;
    }

    public function setLanguageId(string $languageId): void
    {
        $this->languageId = $languageId;
    }

    public function getLanguage(): ?LanguageEntity
    {
        return $this->language;
    }

    public function setLanguage(?LanguageEntity $language): void
    {
        $this->language = $language;
    }

    public function getSalesChannelId(): ?string
    {
        return $this->salesChannelId;
    }

    public function setSalesChannelId(?string $salesChannelId): void
    {
        $this->salesChannelId = $salesChannelId;
    }

    public function getSalesChannel(): ?SalesChannelEntity
    {
        return $this->salesChannel;
    }

    public function setSalesChannel(?SalesChannelEntity $salesChannel): void
    {
        $this->salesChannel = $salesChannel;
    }

    public function getApplyAutomatically(): bool
    {
        return $this->applyAutomatically;
    }

    public function setApplyAutomatically(bool $applyAutomatically): void
    {
        $this->applyAutomatically = $applyAutomatically;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getTotalCount(): int
    {
        return $this->totalCount;
    }

    public function setTotalCount(int $totalCount): void
    {
        $this->totalCount = $totalCount;
    }

    public function getDoneCount(): int
    {
        return $this->doneCount;
    }

    public function setDoneCount(int $doneCount): void
    {
        $this->doneCount = $doneCount;
    }

    public function getFailedCount(): int
    {
        return $this->failedCount;
    }

    public function setFailedCount(int $failedCount): void
    {
        $this->failedCount = $failedCount;
    }

    public function getItems(): ?GenerationItemCollection
    {
        return $this->items;
    }

    public function setItems(?GenerationItemCollection $items): void
    {
        $this->items = $items;
    }
}
