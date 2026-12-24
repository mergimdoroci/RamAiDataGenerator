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
readonly class ProductDescriptionGenerator
{
    public function __construct(
        private EntityRepository $itemRepository,
        private ProductFactsCollector $factsCollector,
        private PromptBuilder $promptBuilder,
        private OpenAiClient $openAiClient,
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

        // ① running
        $this->markItem($itemId, ['status' => GenerationItemStatus::RUNNING], $context);

        // ② facts, read through the job's language glasses
        $facts = $this->factsCollector->collect($productId, GenerationContextFactory::forLanguage($job->getLanguageId()));

        if ($facts === null) {
            $this->markItem($itemId, [
                'status' => GenerationItemStatus::SKIPPED,
                'errorMessage' => 'Product not found.',
            ], $context);

            return;
        }

        // ③ minimum data check
        if (!$this->hasEnoughData($facts)) {
            $this->markItem($itemId, [
                'status' => GenerationItemStatus::SKIPPED,
                'errorMessage' => 'Not enough product data to write a description.',
                'inputData' => ['facts' => $facts],
            ], $context);

            return;
        }

        // ④ locale code of the job's language, e.g. de-DE
        $locale = $job->getLanguage()?->getLocale()?->getCode();

        if ($locale === null) {
            $this->markItem($itemId, [
                'status' => GenerationItemStatus::FAILED,
                'errorMessage' => 'Language has no locale.',
            ], $context);

            return;
        }

        // ⑤ prompt, with the settings of the job's sales channel
        $prompt = $this->promptBuilder->buildProductPrompt($facts, $locale, $job->getSalesChannelId());

        // The audit trail: exactly what the AI was told
        $inputData = [
            'facts' => $facts,
            'locale' => $locale,
            'instructions' => $prompt->instructions,
        ];

        // ⑥ OpenAI
        try {
            $result = $this->openAiClient->generate($prompt->instructions, $prompt->input, $job->getSalesChannelId());
        } catch (OpenAiException $e) {
            $this->markItem($itemId, [
                'status' => GenerationItemStatus::FAILED,
                'errorMessage' => $e->getMessage(),
                'inputData' => $inputData,
            ], $context);

            return;
        }

        // ⑦ generated
        $this->markItem($itemId, [
            'status' => GenerationItemStatus::GENERATED,
            'generatedText' => $result->text,
            'model' => $result->model,
            'promptTokens' => $result->inputTokens,
            'completionTokens' => $result->outputTokens,
            'inputData' => $inputData,
        ], $context);
    }

    /**
     * @param array<string, mixed> $facts
     */
    private function hasEnoughData(array $facts): bool
    {
        // collect() already removed empty facts, so counting keys is enough
        return isset($facts['name']) && \count($facts) >= 2;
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
