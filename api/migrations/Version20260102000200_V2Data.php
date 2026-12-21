<?php

declare(strict_types=1);

namespace App\Migrations;

use App\Database\Migration\SqlScriptTrait;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * v2.0 step 3: migrate all data from the v1_* tables into the v2 schema.
 *
 * Mapping: migrations/MAPPING.md, SQL: sql/Version20260102000200_V2Data.sql.
 * postUp() verifies that every v1 row has a target (v2 row or migration_leftover) and aborts otherwise.
 * If the migration fails, it can simply be started again: an incomplete previous run is removed first.
 */
final class Version20260102000200_V2Data extends AbstractMigration
{
    use SqlScriptTrait;

    /** v2 tables that are filled by this migration. */
    private const DATA_TABLES = [
        "migration_leftover", "level_trace", "level_result", "task_state", "choice_answer", "choice_question",
        "answer", "task_input", "vote", "hierarchy", "idea_selection", "idea_media", "tutorial_participant",
        "session_role", "session_tag", "tutorial", "level", "question", "idea", "module", "task", "topic",
        "participant", "media", "session", "user",
    ];

    private const HELPER_TABLES = [
        "mig_seq", "mig_brainhex_task", "mig_task", "mig_idea", "mig_moderator", "mig_media", "mig_task_selection", "mig_selection",
        "mig_level_vote", "mig_last_step", "mig_choice", "mig_trace", "mig_run_first", "mig_run_level",
        "mig_generated_level", "mig_input", "mig_vehicle_vote",
    ];

    public function getDescription(): string
    {
        return "v2.0: migrate all v1 data into schema v2";
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$schema->hasTable("v1_session") || !$schema->hasTable("migration_leftover"),
            "Run the v2 rename and schema migrations first.");

        // remains of an aborted previous run
        $this->addCleanupSql(true);

        // The v1_* tables are only source/archive from now on. Their foreign keys are dropped,
        // because MariaDB does not allow converting the collation of columns used in foreign keys.
        $foreignKeys = $this->connection->fetchAllAssociative(
            "SELECT table_name, constraint_name FROM information_schema.referential_constraints
             WHERE constraint_schema = DATABASE() AND table_name LIKE 'v1\\_%'"
        );
        foreach ($foreignKeys as $foreignKey) {
            $this->addSql("ALTER TABLE `{$foreignKey["table_name"]}` DROP FOREIGN KEY `{$foreignKey["constraint_name"]}`");
        }

        $this->addSqlFile(__DIR__ . "/sql/Version20260102000200_V2Data.sql");
    }

    public function postUp(Schema $schema): void
    {
        $db = $this->connection;
        $count = fn(string $sql): int => (int)$db->fetchOne($sql);

        foreach (["resource", "random_idea", "module_state"] as $table) {
            $rows = $count("SELECT COUNT(*) FROM v1_$table");
            if ($rows > 0) {
                $this->warnIf(true, "Dropped table $table contained $rows rows (still available in v1_$table).");
            }
        }

        $checks = [
            "user" => ["SELECT COUNT(*) FROM v1_user", "SELECT COUNT(*) FROM user"],
            "tutorial" => ["SELECT COUNT(*) FROM v1_tutorial", "SELECT COUNT(*) FROM tutorial"],
            "session" => ["SELECT COUNT(*) FROM v1_session", "SELECT COUNT(*) FROM session"],
            "session_tag" => [
                "SELECT COUNT(*) FROM v1_session WHERE subject IS NOT NULL AND TRIM(subject) <> ''",
                "SELECT COUNT(*) FROM session_tag",
            ],
            "participant (+ moderators)" => [
                "SELECT (SELECT COUNT(*) FROM v1_participant) + (SELECT COUNT(*) FROM v1_session_role)",
                "SELECT COUNT(*) FROM participant",
            ],
            "session_role" => ["SELECT COUNT(*) FROM v1_session_role", "SELECT COUNT(*) FROM session_role"],
            "participant: moderator" => [
                "SELECT COUNT(*) FROM v1_session_role",
                "SELECT COUNT(*) FROM participant WHERE is_moderator = 1",
            ],
            "vote: points" => [
                "SELECT COUNT(*) FROM v1_vote v JOIN mig_idea k ON k.idea_id = v.idea_id AND k.kind = 'idea'
                 WHERE v.participant_id IS NOT NULL AND JSON_VALUE(v.parameter, '$.points') IS NOT NULL",
                "SELECT COUNT(*) FROM vote WHERE points IS NOT NULL",
            ],
            "tutorial_participant" => [
                "SELECT COUNT(*) FROM v1_tutorial_participant",
                "SELECT COUNT(*) FROM tutorial_participant",
            ],
            "topic" => ["SELECT COUNT(*) FROM v1_topic", "SELECT COUNT(*) FROM topic"],
            "task (+ tasks for selections)" => [
                "SELECT (SELECT COUNT(*) FROM v1_task) + (SELECT COUNT(*) FROM mig_selection WHERE created = 1)",
                "SELECT COUNT(*) FROM task",
            ],
            "module" => ["SELECT COUNT(*) FROM v1_module", "SELECT COUNT(*) FROM module"],
            "idea: classified" => ["SELECT COUNT(*) FROM v1_idea", "SELECT COUNT(*) FROM mig_idea"],
            "idea -> idea" => [
                "SELECT COUNT(*) FROM mig_idea WHERE kind = 'idea'",
                "SELECT COUNT(*) FROM idea",
            ],
            "idea -> question" => [
                "SELECT COUNT(*) FROM mig_idea WHERE kind = 'question'",
                "SELECT COUNT(*) FROM question",
            ],
            "idea -> answer" => [
                "SELECT COUNT(*) FROM mig_idea WHERE kind = 'answer'",
                "SELECT COUNT(*) FROM answer",
            ],
            "idea -> level (design, game)" => [
                "SELECT COUNT(*) FROM mig_idea WHERE kind IN ('level', 'game')",
                "SELECT COUNT(*) FROM level WHERE type IN ('design', 'game')",
            ],
            "idea -> choice_question (free answers)" => [
                "SELECT COUNT(*) FROM mig_idea WHERE kind = 'free_answer'",
                "SELECT COUNT(*) FROM choice_question c JOIN mig_choice m ON m.choice_id = c.id AND m.source = 'free'",
            ],
            "idea -> task_state / leftover (raffle)" => [
                "SELECT COUNT(*) FROM mig_idea WHERE kind = 'raffle'",
                "SELECT (SELECT COUNT(*) FROM task_state WHERE JSON_EXISTS(parameter, '$.v1RaffleIdeaId'))
                      + (SELECT COUNT(*) FROM migration_leftover WHERE table_name = 'raffle')",
            ],
            "media (image, link)" => [
                "SELECT (SELECT COUNT(*) FROM v1_idea WHERE image IS NOT NULL)
                      + (SELECT COUNT(*) FROM v1_idea WHERE link IS NOT NULL AND TRIM(link) <> '')",
                "SELECT COUNT(*) FROM media",
            ],
            "hierarchy" => [
                "SELECT COUNT(*) FROM v1_hierarchy",
                "SELECT (SELECT COUNT(*) FROM hierarchy)
                      + (SELECT COUNT(*) FROM v1_hierarchy h JOIN mig_idea s ON s.idea_id = h.sub_idea_id
                         WHERE s.kind IN ('answer', 'free_answer') AND s.parent_id = h.category_idea_id)
                      + (SELECT COUNT(*) FROM migration_leftover WHERE table_name = 'hierarchy')",
            ],
            "selection_idea" => [
                "SELECT COUNT(*) FROM v1_selection_idea",
                "SELECT (SELECT COUNT(*) FROM idea_selection)
                      + (SELECT COUNT(*) FROM migration_leftover WHERE table_name = 'selection_idea')",
            ],
            "vote" => [
                "SELECT COUNT(*) FROM v1_vote",
                "SELECT (SELECT COUNT(*) FROM vote)
                      + (SELECT COUNT(*) FROM choice_answer ca JOIN mig_choice c ON c.choice_id = ca.choice_id
                         WHERE c.source = 'vote')
                      + (SELECT COUNT(*) FROM mig_choice WHERE source = 'qvote')
                      + (SELECT COUNT(*) FROM mig_level_vote WHERE rn = 1)
                      + (SELECT COUNT(*) FROM mig_vehicle_vote WHERE rn = 1)
                      + (SELECT COUNT(*) FROM migration_leftover
                         WHERE table_name = 'vote' AND JSON_EXISTS(parameter, '$.reason'))",
            ],
            "iteration + step -> level_trace" => [
                "SELECT (SELECT COUNT(*) FROM v1_task_participant_iteration)
                      + (SELECT COUNT(*) FROM v1_task_participant_iteration_step)",
                "SELECT COUNT(*) FROM level_trace",
            ],
            "task_participant_state -> task_state" => [
                "SELECT COUNT(*) FROM v1_task_participant_state",
                "SELECT COUNT(*) FROM task_state ts JOIN v1_task_participant_state s
                     ON s.task_id = ts.task_id AND s.participant_id = ts.participant_id",
            ],
            "task_state: parameter kept" => [
                "SELECT COUNT(*) FROM v1_task_participant_state WHERE parameter IS NOT NULL",
                "SELECT COUNT(*) FROM task_state ts JOIN v1_task_participant_state s
                     ON s.task_id = ts.task_id AND s.participant_id = ts.participant_id
                     WHERE s.parameter IS NOT NULL AND ts.parameter IS NOT NULL",
            ],
            "task_state: stars / points" => [
                "SELECT COUNT(*) FROM v1_task_participant_state",
                "SELECT COUNT(*) FROM task_state ts JOIN v1_task_participant_state s
                     ON s.task_id = ts.task_id AND s.participant_id = ts.participant_id
                     WHERE ts.stars = COALESCE(ROUND(JSON_VALUE(s.parameter, '$.gameplayResult.stars')), 0)
                       AND ts.points = COALESCE(ROUND(JSON_VALUE(s.parameter, '$.gameplayResult.points')), 0)",
            ],
            "task input entries" => [
                "SELECT COUNT(*) FROM mig_input",
                "SELECT (SELECT COUNT(*) FROM mig_input WHERE input_task_id IS NOT NULL)
                      + (SELECT COUNT(*) FROM migration_leftover
                         WHERE table_name = 'task_input' AND JSON_EXISTS(parameter, '$.reason'))",
            ],
        ];

        $failed = [];
        foreach ($checks as $name => [$sourceSql, $targetSql]) {
            $source = $count($sourceSql);
            $target = $count($targetSql);
            $this->write(sprintf("  %-45s v1: %7d  v2: %7d  %s", $name, $source, $target, $source === $target ? "ok" : "DIFFERENT"));
            if ($source !== $target) {
                $failed[] = "$name (v1 $source, v2 $target)";
            }
        }

        $inputs = $count("SELECT COUNT(*) FROM mig_input WHERE input_task_id IS NOT NULL");
        $this->abortIf(
            $count("SELECT COUNT(*) FROM task_input") < $inputs,
            "task_input: not all resolved input entries were inserted."
        );

        $leftovers = $db->fetchAllAssociative(
            "SELECT table_name, COUNT(*) AS n FROM migration_leftover GROUP BY table_name ORDER BY table_name"
        );
        foreach ($leftovers as $row) {
            $this->write(sprintf("  leftover %-36s %7d rows", $row["table_name"], $row["n"]));
        }
        $missingType = $count("SELECT COUNT(*) FROM question WHERE JSON_EXISTS(parameter, '$.v1QuestionTypeMissing')");
        $this->warnIf($missingType > 0, "$missingType questions had no questionType (migrated as multiplechoice).");

        $this->abortIf(count($failed) > 0, "Data migration incomplete: " . implode(", ", $failed));

        foreach (self::HELPER_TABLES as $table) {
            $db->executeStatement("DROP TABLE IF EXISTS `$table`");
        }
    }

    public function down(Schema $schema): void
    {
        $this->addCleanupSql(false);
    }

    /**
     * Remove all migrated data and helper tables.
     * @param bool $helperOnlyIfIncomplete Called from up(): only clean up remains of an aborted run.
     */
    private function addCleanupSql(bool $helperOnlyIfIncomplete): void
    {
        foreach (self::HELPER_TABLES as $table) {
            $this->addSql("DROP TABLE IF EXISTS `$table`");
        }
        $hasData = (int)$this->connection->fetchOne("SELECT COUNT(*) FROM session")
            + (int)$this->connection->fetchOne("SELECT COUNT(*) FROM user") > 0;
        if (!$hasData) {
            return;
        }
        if ($helperOnlyIfIncomplete) {
            $this->write("Removing data of an incomplete previous run.");
        }
        $this->addSql("SET foreign_key_checks = 0");
        foreach (self::DATA_TABLES as $table) {
            $this->addSql("DELETE FROM `$table`");
        }
        $this->addSql("SET foreign_key_checks = 1");
    }
}
