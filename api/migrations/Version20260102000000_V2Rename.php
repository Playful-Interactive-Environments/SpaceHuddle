<?php

declare(strict_types=1);

namespace App\Migrations;

use App\Database\Migration\SqlScriptTrait;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * v2.0 step 1: keep the v1 data as v1_* tables.
 *
 * All v1 views are dropped (they would point to the renamed tables) and all v1 tables are renamed to v1_*.
 * The v1_* tables are the source of the data migration (Version20260102000200_V2Data) and are only removed
 * by a separate migration after the migration was accepted.
 */
final class Version20260102000000_V2Rename extends AbstractMigration
{
    use SqlScriptTrait;

    /** v1 tables (state of the baseline). */
    public const V1_TABLES = [
        "clone_helper", "hierarchy", "idea", "module", "module_state", "participant", "random_idea", "resource",
        "selection", "selection_idea", "session", "session_role", "task", "task_participant_iteration",
        "task_participant_iteration_step", "task_participant_state", "topic", "tutorial", "tutorial_participant",
        "user", "vote",
    ];

    public function getDescription(): string
    {
        return "v2.0: rename v1 tables to v1_* and drop v1 views";
    }

    public function up(Schema $schema): void
    {
        foreach (self::V1_TABLES as $table) {
            $this->abortIf(!$schema->hasTable($table), "v1 table '$table' is missing.");
            $this->abortIf($schema->hasTable("v1_$table"), "Table 'v1_$table' already exists.");
        }

        $views = $this->connection->fetchFirstColumn(
            "SELECT table_name FROM information_schema.views WHERE table_schema = DATABASE()"
        );
        foreach ($views as $view) {
            $this->addSql("DROP VIEW IF EXISTS `$view`");
        }

        $renames = array_map(fn(string $table) => "`$table` TO `v1_$table`", self::V1_TABLES);
        $this->addSql("RENAME TABLE " . implode(", ", $renames));
    }

    public function down(Schema $schema): void
    {
        $renames = array_map(fn(string $table) => "`v1_$table` TO `$table`", self::V1_TABLES);
        $this->addSql("RENAME TABLE " . implode(", ", $renames));

        // recreate the v1 views from the baseline script
        $statements = self::splitSql(
            (string)file_get_contents(__DIR__ . "/sql/Version20260101000000_Baseline.sql")
        );
        foreach ($statements as $statement) {
            if (preg_match('/^CREATE\s+(OR\s+REPLACE\s+)?(ALGORITHM\s*=\s*\w+\s+)?VIEW/i', $statement)) {
                $this->addSql($statement);
            }
        }
    }
}
