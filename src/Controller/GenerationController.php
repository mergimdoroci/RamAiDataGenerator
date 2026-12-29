<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Controller;

use Ram\AiDataGenerator\Core\Content\GenerationItem\GenerationItemEntity;
use Ram\AiDataGenerator\Core\Content\GenerationJob\GenerationJobEntity;
use Ram\AiDataGenerator\Service\Generation\ApplyException;
use Ram\AiDataGenerator\Service\Generation\DescriptionApplier;
use Ram\AiDataGenerator\Service\Generation\ItemNotFoundException;
use Ram\AiDataGenerator\Service\Generation\JobCreator;
use Ram\AiDataGenerator\Service\Generation\JobRunner;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Routing\ApiRouteScope;
use Shopware\Core\PlatformRequest;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Admin API endpoints to generate product descriptions and to review the results.
 */
#[Route(defaults: [PlatformRequest::ATTRIBUTE_ROUTE_SCOPE => [ApiRouteScope::ID]])]
class GenerationController extends AbstractController
{
    /**
     * Products are generated within the request for now, one OpenAI call each,
     * so a request has to stay small. Background processing lifts this limit.
     */
    private const MAX_PRODUCTS_PER_REQUEST = 10;

    private const ITEM_ID_PATTERN = '[0-9a-f]{32}';

    public function __construct(
        private readonly JobCreator $jobCreator,
        private readonly JobRunner $jobRunner,
        private readonly DescriptionApplier $applier,
        private readonly EntityRepository $jobRepository,
    ) {
    }

    /**
     * Body: {"productIds": ["…"], "languageId": "…" (optional), "applyAutomatically": false (optional)}
     */
    #[Route(
        path: '/api/_action/ram-ai/generate',
        name: 'api.action.ram_ai.generate',
        methods: ['POST'],
    )]
    public function generate(Request $request, Context $context): JsonResponse
    {
        $productIds = $request->request->all()['productIds'] ?? null;

        if (!\is_array($productIds) || $productIds === [] || !array_is_list($productIds)) {
            return $this->error('"productIds" must be a non-empty list of product IDs.', Response::HTTP_BAD_REQUEST);
        }

        foreach ($productIds as $productId) {
            if (!\is_string($productId)) {
                return $this->error('Every entry in "productIds" must be a string.', Response::HTTP_BAD_REQUEST);
            }
        }

        if (\count($productIds) > self::MAX_PRODUCTS_PER_REQUEST) {
            return $this->error(
                \sprintf('At most %d products can be generated in one request.', self::MAX_PRODUCTS_PER_REQUEST),
                Response::HTTP_BAD_REQUEST,
            );
        }

        // Without a languageId the language the admin is currently editing in is used
        $languageId = $request->request->getString('languageId') ?: $context->getLanguageId();

        try {
            $jobId = $this->jobCreator->createProductDescriptionJob(
                $productIds,
                $languageId,
                $context,
                applyAutomatically: $request->request->getBoolean('applyAutomatically'),
            );
        } catch (\InvalidArgumentException $e) {
            return $this->error($e->getMessage(), Response::HTTP_BAD_REQUEST);
        }

        $this->jobRunner->run($jobId, $context);

        return new JsonResponse(['success' => true] + $this->describeJob($jobId, $context));
    }

    #[Route(
        path: '/api/_action/ram-ai/items/{itemId}/apply',
        name: 'api.action.ram_ai.item.apply',
        requirements: ['itemId' => self::ITEM_ID_PATTERN],
        methods: ['POST'],
    )]
    public function apply(string $itemId, Context $context): JsonResponse
    {
        try {
            $this->applier->apply($itemId, $context);
        } catch (ItemNotFoundException $e) {
            return $this->error($e->getMessage(), Response::HTTP_NOT_FOUND);
        } catch (ApplyException $e) {
            return $this->error($e->getMessage(), Response::HTTP_CONFLICT);
        }

        return new JsonResponse(['success' => true, 'itemId' => $itemId, 'status' => 'applied']);
    }

    #[Route(
        path: '/api/_action/ram-ai/items/{itemId}/discard',
        name: 'api.action.ram_ai.item.discard',
        requirements: ['itemId' => self::ITEM_ID_PATTERN],
        methods: ['POST'],
    )]
    public function discard(string $itemId, Context $context): JsonResponse
    {
        try {
            $this->applier->discard($itemId, $context);
        } catch (ItemNotFoundException $e) {
            return $this->error($e->getMessage(), Response::HTTP_NOT_FOUND);
        } catch (ApplyException $e) {
            return $this->error($e->getMessage(), Response::HTTP_CONFLICT);
        }

        return new JsonResponse(['success' => true, 'itemId' => $itemId, 'status' => 'discarded']);
    }

    /**
     * @return array<string, mixed>
     */
    private function describeJob(string $jobId, Context $context): array
    {
        $criteria = new Criteria([$jobId]);
        $criteria->addAssociation('items');

        $job = $this->jobRepository->search($criteria, $context)->first();

        if (!$job instanceof GenerationJobEntity) {
            return ['job' => null, 'items' => []];
        }

        $items = [];
        foreach ($job->getItems() ?? [] as $item) {
            /** @var GenerationItemEntity $item */
            $items[] = [
                'id' => $item->getId(),
                'productId' => $item->getProductId(),
                'status' => $item->getStatus(),
                'generatedText' => $item->getGeneratedText(),
                'errorMessage' => $item->getErrorMessage(),
            ];
        }

        return [
            'job' => [
                'id' => $job->getId(),
                'status' => $job->getStatus(),
                'languageId' => $job->getLanguageId(),
                'applyAutomatically' => $job->getApplyAutomatically(),
                'totalCount' => $job->getTotalCount(),
                'doneCount' => $job->getDoneCount(),
                'failedCount' => $job->getFailedCount(),
            ],
            'items' => $items,
        ];
    }

    private function error(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['success' => false, 'message' => $message], $status);
    }
}
