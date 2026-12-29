<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Service\Generation;

use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemStatus;
use Ram\AiDataGenerator\Core\Content\GenerationJob\GenerationJobStatus;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Creates a generation job with one pending item per product.
 * It does not call OpenAI; running the job is the JobRunner's task.
 */
readonly class JobCreator
{
    public function __construct(
        private EntityRepository $jobRepository,
        private EntityRepository $productRepository,
    ) {
    }

    /**
     * @param list<string> $productIds
     */
    public function createProductDescriptionJob(array $productIds, string $languageId, Context $context): string
    {
        $productIds = array_values(array_unique(array_map('strtolower', $productIds)));

        if ($productIds === []) {
            throw new \InvalidArgumentException('No product IDs given.');
        }

        $unknownIds = $this->findUnknownProductIds($productIds, $context);

        if ($unknownIds !== []) {
            throw new \InvalidArgumentException('Unknown product IDs: ' . implode(', ', $unknownIds));
        }

        $items = [];
        foreach ($productIds as $productId) {
            $items[] = [
                'id' => Uuid::randomHex(),
                'productId' => $productId,
                'status' => GenerationItemStatus::PENDING,
            ];
        }

        $jobId = Uuid::randomHex();

        // The job and all its items are written in one call (nested write)
        $this->jobRepository->create([[
            'id' => $jobId,
            'type' => 'product_description',
            'sourceType' => \count($productIds) === 1 ? 'single' : 'selection',
            'sourceIds' => $productIds,
            'languageId' => strtolower($languageId),
            'status' => GenerationJobStatus::PENDING,
            'totalCount' => \count($productIds),
            'doneCount' => 0,
            'failedCount' => 0,
            'items' => $items,
        ]], $context);

        return $jobId;
    }

    /**
     * Returns the IDs that are not valid or do not belong to an existing product.
     *
     * @param list<string> $productIds
     *
     * @return list<string>
     */
    private function findUnknownProductIds(array $productIds, Context $context): array
    {
        $validIds = array_values(array_filter($productIds, Uuid::isValid(...)));
        $foundIds = $validIds === []
            ? []
            : $this->productRepository->searchIds(new Criteria($validIds), $context)->getIds();

        return array_values(array_diff($productIds, $foundIds));
    }
}
