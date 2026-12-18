<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Service;

use Shopware\Core\System\SystemConfig\SystemConfigService;

/**
 * Typed access to the plugin configuration (config.xml).
 */
class GenerationSettings
{
    private const PREFIX = 'RamAiDataGenerator.config.';

    public function __construct(
        private readonly SystemConfigService $configService
    ) {
    }

    public function getTone(?string $salesChannelId = null): string
    {
        return $this->configService->getString(self::PREFIX . 'tone', $salesChannelId);
    }

    public function getApiKey(?string $salesChannelId = null): string
    {
        return $this->configService->getString(self::PREFIX . 'apiKey', $salesChannelId);
    }

    public function getModel(?string $salesChannelId = null): string
    {
        $model = $this->configService->getString(self::PREFIX . 'model', $salesChannelId);
        return $model !== '' ? $model : 'gpt-5.4-mini';
    }

    public function getMaxWords(?string $salesChannelId = null): int
    {
        return $this->configService->getInt(self::PREFIX . 'maxWords', $salesChannelId);
    }

    public function getExtraInstructions(?string $salesChannelId = null): string
    {
        return $this->configService->getString(self::PREFIX . 'extraInstructions', $salesChannelId);
    }

    public function shouldOverwriteExisting(?string $salesChannelId = null): bool
    {
        return $this->configService->getBool(self::PREFIX . 'overwriteExisting', $salesChannelId);
    }

}