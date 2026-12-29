<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\ColumnExistsTrait;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * @internal
 *
 * Adds the job option "apply automatically": when it is on, generated texts
 * are written to the products right away instead of waiting for a review.
 */
class Migration1798550208AddApplyAutomaticallyToJob extends MigrationStep
{
    use ColumnExistsTrait;

    public function getCreationTimestamp(): int
    {
        return 1798550208;
    }

    public function update(Connection $connection): void
    {
        // Safe to run twice: adding an existing column would fail
        if ($this->columnExists($connection, 'ram_ai_generation_job', 'apply_automatically')) {
            return;
        }

        $connection->executeStatement(<<<'SQL'
            ALTER TABLE `ram_ai_generation_job`
                ADD COLUMN `apply_automatically` TINYINT(1) NOT NULL DEFAULT 0 AFTER `sales_channel_id`
            SQL);
    }
}
