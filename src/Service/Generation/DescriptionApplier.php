<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Service\Generation;

use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemEntity;
use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemStatus;
use Ram\AiDataGenerator\Service\GenerationSettings;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;

/**
 * The review step: copies a generated text into the product (applied ✓)
 * or records that the shop owner rejected it (discarded).
 */
readonly class DescriptionApplier
{
    public function __construct(
        private EntityRepository $itemRepository,
        private EntityRepository $productRepository,
        private GenerationSettings $settings,
    ) {
    }

    /**
     * @throws ApplyException
     */
    public function apply(string $itemId, Context $context): void
    {
        $item = $this->loadGeneratedItem($itemId, $context);
        $job = $item->getJob();
        $productId = $item->getProductId();
        $text = $item->getGeneratedText();

        if ($job === null || $productId === null || $text === null || $text === '') {
            throw new ApplyException('The item has no product or no text to apply.');
        }

        // Read and write the product in the job's language: the description is stored per language.
        $languageContext = GenerationContextFactory::forLanguage($job->getLanguageId());

        if (!$this->settings->shouldOverwriteExisting($job->getSalesChannelId())
            && $this->hasOwnDescription($productId, $languageContext)
        ) {
            throw new ApplyException(
                'The product already has a description in this language and "Overwrite existing descriptions" is off.'
            );
        }

        $this->productRepository->update([
            ['id' => $productId, 'description' => $text],
        ], $languageContext);

        $this->itemRepository->update([
            ['id' => $itemId, 'status' => GenerationItemStatus::APPLIED],
        ], $context);
    }

    /**
     * @throws ApplyException
     */
    public function discard(string $itemId, Context $context): void
    {
        $this->loadGeneratedItem($itemId, $context);

        $this->itemRepository->update([
            ['id' => $itemId, 'status' => GenerationItemStatus::DISCARDED],
        ], $context);
    }

    /**
     * Only a "generated" item can be reviewed: not one that is still running,
     * failed, or already applied or discarded.
     *
     * @throws ApplyException
     */
    private function loadGeneratedItem(string $itemId, Context $context): GenerationItemEntity
    {
        $criteria = new Criteria([$itemId]);
        $criteria->addAssociation('job');

        $item = $this->itemRepository->search($criteria, $context)->first();

        if (!$item instanceof GenerationItemEntity) {
            throw new ItemNotFoundException('Generation item not found.');
        }

        if ($item->getStatus() !== GenerationItemStatus::GENERATED) {
            throw new ApplyException(\sprintf('Only generated items can be reviewed (status: %s).', $item->getStatus()));
        }

        return $item;
    }

    /**
     * getDescription() holds the value of the context's own language only, without the
     * fallback to the system language. That is exactly the question: "does THIS language
     * already have a description?"
     */
    private function hasOwnDescription(string $productId, Context $languageContext): bool
    {
        $product = $this->productRepository->search(new Criteria([$productId]), $languageContext)->first();

        if (!$product instanceof ProductEntity) {
            throw new ApplyException('Product not found.');
        }

        return trim(strip_tags((string) $product->getDescription())) !== '';
    }
}
