<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Last used filter of the session overview, so that it is kept between visits and devices.
 */
final class Version20261223000000_UserSessionFilter extends AbstractMigration
{
    /**
     * Description of the migration.
     *
     * @return string The description
     */
    public function getDescription(): string
    {
        return "user.session_filter for the filter of the session overview";
    }

    /**
     * Add the column.
     *
     * @param Schema $schema The schema
     * @return void
     */
    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE `user` ADD `session_filter` longtext
            CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
            CHECK (`session_filter` IS NULL OR JSON_VALID(`session_filter`)) AFTER `language`");
    }

    /**
     * Remove the column.
     *
     * @param Schema $schema The schema
     * @return void
     */
    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE `user` DROP COLUMN `session_filter`");
    }
}
