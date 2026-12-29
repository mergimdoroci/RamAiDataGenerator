<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Service\Generation;

use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemCollection;
use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemEntity;
use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemStatus;
use Ram\AiDataGenerator\Core\Content\GenerationJob\GenerationJobEntity;
use Ram\AiDataGenerator\Core\Content\GenerationJob\GenerationJobStatus;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

/**
 * Runs a job: generates a text for each of its pending items,
 * applies it right away when the job asks for that,
 * then stores the counters and marks the job as finished.
 */
readonly class JobRunner
{
    private const SUCCESS_STATUSES = [
        GenerationItemStatus::GENERATED,
        GenerationItemStatus::APPLIED,
        GenerationItemStatus::DISCARDED,
    ];

    private const FAILURE_STATUSES = [
        GenerationItemStatus::FAILED,
        GenerationItemStatus::SKIPPED,
    ];

    /**
     * @param EntityRepository<GenerationItemCollection> $itemRepository
     */
    public function __construct(
        private EntityRepository $jobRepository,
        private EntityRepository $itemRepository,
        private ProductDescriptionGenerator $generator,
        private DescriptionApplier $applier,
    ) {
    }

    public function run(string $jobId, Context $context): void
    {
        $job = $this->jobRepository->search(new Criteria([$jobId]), $context)->first();

        if (!$job instanceof GenerationJobEntity) {
            throw new \InvalidArgumentException('Unknown job ID: ' . $jobId);
        }

        $this->updateJob($jobId, ['status' => GenerationJobStatus::RUNNING], $context);

        foreach ($this->findPendingItemIds($jobId, $context) as $itemId) {
            $this->generator->process($itemId, $context);

            if ($job->getApplyAutomatically()) {
                $this->applyIfGenerated($itemId, $context);
            }
        }

        $this->finish($jobId, $context);
    }

    /**
     * When applying is refused (for example: the product already has a description
     * and overwriting is off), the item stays "generated" for a manual review
     * and the reason is stored on it.
     */
    private function applyIfGenerated(string $itemId, Context $context): void
    {
        $item = $this->itemRepository->search(new Criteria([$itemId]), $context)->first();

        if (!$item instanceof GenerationItemEntity || $item->getStatus() !== GenerationItemStatus::GENERATED) {
            return;
        }

        try {
            $this->applier->apply($itemId, $context);
        } catch (ApplyException $e) {
            $this->itemRepository->update([[
                'id' => $itemId,
                'errorMessage' => 'Not applied automatically: ' . $e->getMessage(),
            ]], $context);
        }
    }

    /**
     * @return list<string>
     */
    private function findPendingItemIds(string $jobId, Context $context): array
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('jobId', $jobId));
        $criteria->addFilter(new EqualsFilter('status', GenerationItemStatus::PENDING));

        /** @var list<string> $ids */
        $ids = $this->itemRepository->searchIds($criteria, $context)->getIds();

        return $ids;
    }

    private function finish(string $jobId, Context $context): void
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('jobId', $jobId));

        $doneCount = 0;
        $failedCount = 0;

        foreach ($this->itemRepository->search($criteria, $context)->getEntities() as $item) {
            if (\in_array($item->getStatus(), self::SUCCESS_STATUSES, true)) {
                ++$doneCount;
            } elseif (\in_array($item->getStatus(), self::FAILURE_STATUSES, true)) {
                ++$failedCount;
            }
        }

        $this->updateJob($jobId, [
            'status' => GenerationJobStatus::FINISHED,
            'doneCount' => $doneCount,
            'failedCount' => $failedCount,
        ], $context);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function updateJob(string $jobId, array $data, Context $context): void
    {
        $this->jobRepository->update([['id' => $jobId] + $data], $context);
    }
}
