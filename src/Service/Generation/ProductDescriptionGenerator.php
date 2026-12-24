<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Service\Generation;

use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemEntity;
use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemStatus;
use Ram\AiDataGenerator\Service\OpenAi\OpenAiClient;
use Ram\AiDataGenerator\Service\OpenAi\OpenAiException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;

/**
 * Runs the whole generation for one product item:
 * facts → minimum data check → prompt → OpenAI → result saved on the item.
 */
class ProductDescriptionGenerator
{
    public function __construct(
        private readonly EntityRepository $itemRepository,
        private readonly ProductFactsCollector $factsCollector,
        private readonly PromptBuilder $promptBuilder,
        private readonly OpenAiClient $openAiClient,
    ) {
    }

    public function process(string $itemId, Context $context): void
    {
        $item = $this->loadItem($itemId, $context);

        // Only pending items are processed. If the same item is handed in twice,
        // the second call does nothing (important for the message queue, Lesson 8).
        if ($item === null || $item->getStatus() !== GenerationItemStatus::PENDING) {
            return;
        }

        $job = $item->getJob();
        $productId = $item->getProductId();

        if ($job === null || $productId === null) {
            $this->markItem($itemId, [
                'status' => GenerationItemStatus::FAILED,
                'errorMessage' => 'Only product items are supported so far.',
            ], $context);

            return;
        }

        // TODO 1: mark the item as running

        // TODO 2: collect the facts through the job's language glasses.
        //         If the product no longer exists: skipped, errorMessage 'Product not found.'

        // TODO 3: minimum data check with hasEnoughData().
        //         If not enough: skipped, errorMessage 'Not enough product data to write a description.',
        //         and save the facts in inputData, so the shop owner can see what was missing

        // TODO 4: the locale code of the job's language. If missing: failed, errorMessage 'Language has no locale.'

        // TODO 5: build the prompt (pass the job's sales channel ID)

        // TODO 6: ask OpenAI. On OpenAiException: failed, with the exception's message and the inputData

        // TODO 7: success: generated, with generatedText, model, promptTokens, completionTokens and inputData
    }

    /**
     * @param array<string, mixed> $facts
     */
    private function hasEnoughData(array $facts): bool
    {
        // TODO 8: a name is required, plus at least one other fact
    }

    private function loadItem(string $itemId, Context $context): ?GenerationItemEntity
    {
        $criteria = new Criteria([$itemId]);
        $criteria->addAssociation('job.language.locale');

        $item = $this->itemRepository->search($criteria, $context)->first();

        return $item instanceof GenerationItemEntity ? $item : null;
    }

    /**
     * Writes a partial update: only the fields in $data change, everything else stays.
     *
     * @param array<string, mixed> $data
     */
    private function markItem(string $itemId, array $data, Context $context): void
    {
        $this->itemRepository->update([['id' => $itemId] + $data], $context);
    }
}
