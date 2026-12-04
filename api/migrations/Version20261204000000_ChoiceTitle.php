<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Title of long free answers (e.g. survey text answers), displayed like the keywords of an idea.
 */
final class Version20261204000000_ChoiceTitle extends AbstractMigration
{
    /**
     * Description of the migration.
     *
     * @return string The description
     */
    public function getDescription(): string
    {
        return "choice_question.title for long free answers";
    }

    /**
     * Add the column.
     *
     * @param Schema $schema The schema
     * @return void
     */
    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE `choice_question` ADD `title` varchar(255) DEFAULT NULL AFTER `question_id`");
    }

    /**
     * Remove the column.
     *
     * @param Schema $schema The schema
     * @return void
     */
    public function down(Schema $schema): void
    {
        $this->addSql("ALTER TABLE `choice_question` DROP COLUMN `title`");
    }
}
