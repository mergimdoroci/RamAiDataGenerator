<?php declare(strict_types=1);

namespace Ram\AiDataGenerator;

use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;

/**
 * The plugin's "front door": Shopware finds this class through
 * composer.json (extra.shopware-plugin-class) and uses it to boot the plugin.
 *
 * It extends Plugin, which itself extends Symfony's Bundle class.
 * That is why our plugin automatically gets Symfony features later
 * (services, routes, migrations) without extra wiring.
 */
class RamAiDataGenerator extends Plugin
{
    /**
     * Called when an admin uninstalls the plugin.
     * Shopware asks: "keep the plugin's data?" and passes the answer in keepUserData().
     */
    public function uninstall(UninstallContext $uninstallContext): void
    {
        parent::uninstall($uninstallContext);

        if ($uninstallContext->keepUserData()) {
            return;
        }

        // Remove the plugin's own database tables here once they exist.
    }
}
