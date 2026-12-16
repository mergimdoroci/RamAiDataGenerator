<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Core\Content\GenerationItem;

use Ram\AiDataGenerator\Core\Content\GenerationJob\GenerationJobEntity;
use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

/**
 * One row of ram_ai_generation_item as a PHP object.
 *
 * Property names must match the property names in GenerationItemDefinition:
 * the DAL fills them by name.
 */
class GenerationItemEntity extends Entity
{
    use EntityIdTrait;

    protected string $jobId;

    protected ?GenerationJobEntity $job = null;

    protected ?string $productId = null;

    protected ?string $productVersionId = null;

    protected ?ProductEntity $product = null;

    protected ?string $categoryId = null;

    protected ?string $categoryVersionId = null;

    protected ?CategoryEntity $category = null;

    protected string $status;

    protected ?string $generatedText = null;

    protected ?string $model = null;

    protected ?int $promptTokens = null;

    protected ?int $completionTokens = null;

    protected ?string $errorMessage = null;

    /**
     * @var array<string, mixed>|null
     */
    protected ?array $inputData = null;

    public function getJobId(): string
    {
        return $this->jobId;
    }

    public function setJobId(string $jobId): void
    {
        $this->jobId = $jobId;
    }

    public function getJob(): ?GenerationJobEntity
    {
        return $this->job;
    }

    public function setJob(?GenerationJobEntity $job): void
    {
        $this->job = $job;
    }

    public function getProductId(): ?string
    {
        return $this->productId;
    }

    public function setProductId(?string $productId): void
    {
        $this->productId = $productId;
    }

    public function getProductVersionId(): ?string
    {
        return $this->productVersionId;
    }

    public function setProductVersionId(?string $productVersionId): void
    {
        $this->productVersionId = $productVersionId;
    }

    public function getProduct(): ?ProductEntity
    {
        return $this->product;
    }

    public function setProduct(?ProductEntity $product): void
    {
        $this->product = $product;
    }

    public function getCategoryId(): ?string
    {
        return $this->categoryId;
    }

    public function setCategoryId(?string $categoryId): void
    {
        $this->categoryId = $categoryId;
    }

    public function getCategoryVersionId(): ?string
    {
        return $this->categoryVersionId;
    }

    public function setCategoryVersionId(?string $categoryVersionId): void
    {
        $this->categoryVersionId = $categoryVersionId;
    }

    public function getCategory(): ?CategoryEntity
    {
        return $this->category;
    }

    public function setCategory(?CategoryEntity $category): void
    {
        $this->category = $category;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getGeneratedText(): ?string
    {
        return $this->generatedText;
    }

    public function setGeneratedText(?string $generatedText): void
    {
        $this->generatedText = $generatedText;
    }

    public function getModel(): ?string
    {
        return $this->model;
    }

    public function setModel(?string $model): void
    {
        $this->model = $model;
    }

    public function getPromptTokens(): ?int
    {
        return $this->promptTokens;
    }

    public function setPromptTokens(?int $promptTokens): void
    {
        $this->promptTokens = $promptTokens;
    }

    public function getCompletionTokens(): ?int
    {
        return $this->completionTokens;
    }

    public function setCompletionTokens(?int $completionTokens): void
    {
        $this->completionTokens = $completionTokens;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function setErrorMessage(?string $errorMessage): void
    {
        $this->errorMessage = $errorMessage;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getInputData(): ?array
    {
        return $this->inputData;
    }

    /**
     * @param array<string, mixed>|null $inputData
     */
    public function setInputData(?array $inputData): void
    {
        $this->inputData = $inputData;
    }
}
