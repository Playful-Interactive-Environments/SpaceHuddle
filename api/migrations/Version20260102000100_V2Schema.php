<?php

declare(strict_types=1);

namespace App\Migrations;

use App\Database\Migration\SqlScriptTrait;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * v2.0 step 2: create the v2 schema (tables, foreign keys, views).
 * See sql/Version20260102000100_V2Schema.sql and MAPPING.md.
 */
final class Version20260102000100_V2Schema extends AbstractMigration
{
    use SqlScriptTrait;

    /** v2 tables in an order that can be dropped one after the other. */
    public const V2_TABLES = [
        "migration_leftover", "clone_helper", "level_trace", "level_result", "task_state", "choice_answer",
        "choice_question", "answer", "task_input", "vote", "hierarchy", "idea_selection", "idea_tag", "idea_media",
        "chat", "room_task", "room_member", "room", "tutorial_participant", "session_role", "folder_session",
        "session_tag", "tutorial", "folder", "level", "question", "idea", "module", "task", "topic", "participant",
        "media", "session", "user",
    ];

    public function getDescription(): string
    {
        return "v2.0: create schema v2";
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$schema->hasTable("v1_session"), "Run the v1 rename migration first.");
        $this->abortIf($schema->hasTable("session"), "Table 'session' already exists.");

        $this->addSqlFile(__DIR__ . "/sql/Version20260102000100_V2Schema.sql");
    }

    public function down(Schema $schema): void
    {
        $views = $this->connection->fetchFirstColumn(
            "SELECT table_name FROM information_schema.views WHERE table_schema = DATABASE()"
        );
        foreach ($views as $view) {
            $this->addSql("DROP VIEW IF EXISTS `$view`");
        }
        $this->addSql("SET foreign_key_checks = 0");
        foreach (self::V2_TABLES as $table) {
            $this->addSql("DROP TABLE IF EXISTS `$table`");
        }
        $this->addSql("SET foreign_key_checks = 1");
    }
}
