<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Migration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * @internal
 */
class Migration1797268338CreateGenerationTables extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1797268338;
    }

    /**
     * @throws Exception
     */
    public function update(Connection $connection): void
    {
        $connection->executeStatement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `ram_ai_generation_job` (
                `id`               BINARY(16)   NOT NULL,
                `type`             VARCHAR(64)  NOT NULL,
                `source_type`      VARCHAR(64)  NOT NULL,
                `source_ids`       JSON         NOT NULL,
                `language_id`      BINARY(16)   NOT NULL,
                `sales_channel_id` BINARY(16)   NULL,
                `status`           VARCHAR(32)  NOT NULL,
                `total_count`      INT UNSIGNED NOT NULL DEFAULT 0,
                `done_count`       INT UNSIGNED NOT NULL DEFAULT 0,
                `failed_count`     INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at`       DATETIME(3)  NOT NULL,
                `updated_at`       DATETIME(3)  NULL,
                PRIMARY KEY (`id`),
                KEY `idx.ram_ai_generation_job.created_at` (`created_at`),
                CONSTRAINT `json.ram_ai_generation_job.source_ids` CHECK (JSON_VALID(`source_ids`)),
                CONSTRAINT `fk.ram_ai_generation_job.language_id` FOREIGN KEY (`language_id`)
                    REFERENCES `language` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk.ram_ai_generation_job.sales_channel_id` FOREIGN KEY (`sales_channel_id`)
                    REFERENCES `sales_channel` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL);

        $connection->executeStatement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS `ram_ai_generation_item` (
                `id`                    BINARY(16)   NOT NULL,
                `job_id`                BINARY(16)   NOT NULL,
                `product_id`            BINARY(16)   NULL,
                `product_version_id`    BINARY(16)   NULL,
                `category_id`           BINARY(16)   NULL,
                `category_version_id`   BINARY(16)   NULL,
                `status`                VARCHAR(32)  NOT NULL,
                `generated_text`        LONGTEXT     NULL,
                `model`                 VARCHAR(255) NULL,
                `prompt_tokens`         INT UNSIGNED NULL,
                `completion_tokens`     INT UNSIGNED NULL,
                `error_message`         LONGTEXT     NULL,
                `input_data`            JSON         NULL,
                `created_at`            DATETIME(3)  NOT NULL,
                `updated_at`            DATETIME(3)  NULL,
                PRIMARY KEY (`id`),
                KEY `idx.ram_ai_generation_item.status` (`status`),
                CONSTRAINT `fk.ram_ai_generation_item.job_id` FOREIGN KEY (`job_id`)
                    REFERENCES `ram_ai_generation_job` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk.ram_ai_generation_item.product_id` FOREIGN KEY (`product_id`, `product_version_id`)
                    REFERENCES `product` (`id`, `version_id` ) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `fk.ram_ai_generation_item.category_id` FOREIGN KEY (`category_id`, `category_version_id`)
                    REFERENCES `category` (`id`, `version_id`) ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT `json.ram_ai_generation_item.input_data` CHECK (JSON_VALID(`input_data`))
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            SQL);
    }
}
