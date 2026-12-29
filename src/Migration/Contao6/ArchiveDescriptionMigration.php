<?php

declare(strict_types=1);

/*
 * This file is part of ContaoComponentStyleManager.
 * (c) https://www.oveleon.de/
 */

namespace Oveleon\ContaoComponentStyleManager\Migration\Contao6;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationInterface;
use Contao\CoreBundle\Migration\MigrationResult;
use Doctrine\DBAL\Connection;

/**
 * @internal
 */
final class ArchiveDescriptionMigration extends AbstractMigration
{
    public function __construct(
        private readonly MigrationInterface $inner,
        private readonly Connection $connection,
    ) {
    }

    public function getName(): string
    {
        return $this->inner->getName();
    }

    public function shouldRun(): bool
    {
        return $this->inner->shouldRun();
    }

    public function run(): MigrationResult
    {
        // Contao 6.0.10 does not quote column names when updating output encoding.
        // Handle the reserved column name here, then let Contao migrate the other fields.
        if ($this->connection->createSchemaManager()->tablesExist(['tl_style_manager_archive']))
        {
            $this->connection->transactional(static function (Connection $connection): void
            {
                $target = $connection->fetchOne(
                    'SELECT encoding_options FROM prepare_for_output_encoding
                     WHERE table_name = ? AND column_name = ? AND virtual_target_name IS NULL AND performed_migration = 0 FOR UPDATE',
                    ['tl_style_manager_archive', 'desc'],
                );

                if ($target === false || json_decode($target, true, flags: JSON_THROW_ON_ERROR) !== ['decodeEntities'])
                {
                    return;
                }

                $connection->executeStatement(
                    'UPDATE tl_style_manager_archive SET `desc` = REPLACE(REPLACE(`desc`, ?, ?), ?, ?)',
                    ['&#60;', '<', '&#92;0', '\\0'],
                );
                $connection->update(
                    'prepare_for_output_encoding',
                    ['performed_migration' => 1],
                    ['table_name' => 'tl_style_manager_archive', 'column_name' => 'desc'],
                );
            });
        }

        return $this->inner->shouldRun() ? $this->inner->run() : $this->createResult(true);
    }
}
