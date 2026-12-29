<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Controller;

use Ram\AiDataGenerator\Service\OpenAi\OpenAiClient;
use Ram\AiDataGenerator\Service\OpenAi\OpenAiException;
use Shopware\Core\Framework\Routing\ApiRouteScope;
use Shopware\Core\PlatformRequest;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Admin API endpoint to check that the OpenAI settings work.
 */
#[Route(defaults: [PlatformRequest::ATTRIBUTE_ROUTE_SCOPE => [ApiRouteScope::ID]])]
class ConnectionController extends AbstractController
{
    public function __construct(private readonly OpenAiClient $openAiClient)
    {
    }

    #[Route(
        path: '/api/_action/ram-ai/test-connection',
        name: 'api.action.ram_ai.test_connection',
        methods: ['POST'],
    )]
    public function testConnection(): JsonResponse
    {
        try {
            $result = $this->openAiClient->generate(
                'You are a connection test. Answer in one short sentence.',
                'Reply with: Connection OK',
            );
        } catch (OpenAiException $exception) {
            return new JsonResponse(
                [
                    'success' => false,
                    'message' => $exception->getMessage(),
                ],
                Response::HTTP_BAD_GATEWAY,
            );
        }

        return new JsonResponse([
            'success' => true,
            'model' => $result->model,
            'inputTokens' => $result->inputTokens,
            'outputTokens' => $result->outputTokens,
        ]);
    }
}
