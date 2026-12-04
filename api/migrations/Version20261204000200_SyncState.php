<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Change feed for the synchronisation of the frontends (participants, moderators, public screen).
 *
 * sync_state holds one revision (microseconds timestamp of the last change) per session and scope:
 * - "session": session, participants, roles, topics of the session
 * - "topic:{id}": topic and the list of its tasks (task rows, modules, participant task states)
 * - "task:{id}": all data of a task (ideas, votes, questions, choices, levels, traces, ...)
 *   and in addition "task:{id}:{group}" for the changed data group:
 *   config (task, modules, inputs, questions, answers, levels, media), idea (ideas, categories, tags,
 *   selections), vote, choice (answers of the participants), trace (runs, steps, level results), state
 *   tasks which use the task as input are marked as changed as well (same group)
 *
 * The revisions are maintained by triggers, so every write access is recorded regardless of the code path.
 * The frontend asks GET /sync/?since=... for changed scopes and only reloads the affected data.
 */
final class Version20261204000200_SyncState extends AbstractMigration
{
    private const REVISION = "CAST(UNIX_TIMESTAMP(NOW(6)) * 1000000 AS UNSIGNED)";

    /**
     * Description of the migration.
     *
     * @return string The description
     */
    public function getDescription(): string
    {
        return "sync_state: change feed for the frontend synchronisation";
    }

    /**
     * Trigger definitions: table => [scope type, id expression with {R} for NEW / OLD, key column].
     * The key column is used to also mark the old scope if a row is moved (update).
     *
     * @return array<string, array{0: string, 1: string, 2: string|null, 3?: string}>
     */
    private function definitions(): array
    {
        return [
            "session" => ["session", "{R}.id", null],
            "session_role" => ["session", "{R}.session_id", "session_id"],
            "session_tag" => ["session", "{R}.session_id", "session_id"],
            "participant" => ["session", "{R}.session_id", "session_id"],
            "room" => ["session", "{R}.session_id", "session_id"],
            "chat" => ["session", "{R}.session_id", "session_id"],
            "room_member" => ["session", "(SELECT session_id FROM room WHERE id = {R}.room_id)", "room_id"],
            "room_task" => ["session", "(SELECT session_id FROM room WHERE id = {R}.room_id)", "room_id"],
            "topic" => ["topic", "{R}.id", "session_id", "{R}.session_id"],
            "task" => ["structure", "{R}.id", "topic_id", "{R}.topic_id"],
            "module" => ["structure", "{R}.task_id", "task_id"],
            "task_state" => ["structure", "{R}.task_id", "task_id"],
            "task_input" => ["task", "{R}.task_id", "task_id"],
            "idea_selection" => ["task", "{R}.task_id", "task_id"],
            "idea" => ["task", "{R}.task_id", "task_id"],
            "vote" => ["task", "{R}.task_id", "task_id"],
            "question" => ["task", "{R}.task_id", "task_id"],
            "level" => ["task", "{R}.task_id", "task_id"],
            "idea_media" => ["task", "(SELECT task_id FROM idea WHERE id = {R}.idea_id)", "idea_id"],
            "idea_tag" => ["task", "(SELECT task_id FROM idea WHERE id = {R}.idea_id)", "idea_id"],
            "hierarchy" => ["task", "(SELECT task_id FROM idea WHERE id = {R}.category_idea_id)", "category_idea_id"],
            "answer" => ["task", "(SELECT task_id FROM question WHERE id = {R}.question_id)", "question_id"],
            "choice_question" => ["task", "(SELECT task_id FROM question WHERE id = {R}.question_id)", "question_id"],
            "choice_answer" => [
                "task",
                "(SELECT question.task_id FROM choice_question
                  INNER JOIN question ON question.id = choice_question.question_id
                  WHERE choice_question.id = {R}.choice_id)",
                "choice_id",
            ],
            "level_trace" => ["task", "(SELECT task_id FROM level WHERE id = {R}.level_id)", "level_id"],
            "level_result" => ["task", "(SELECT task_id FROM level WHERE id = {R}.level_id)", "level_id"],
        ];
    }

    /**
     * Data group of the task tables (see class comment).
     *
     * @var array<string, string>
     */
    private const GROUPS = [
        "task" => "config",
        "module" => "config",
        "task_input" => "config",
        "question" => "config",
        "answer" => "config",
        "level" => "config",
        "idea" => "idea",
        "idea_media" => "idea",
        "idea_tag" => "idea",
        "hierarchy" => "idea",
        "idea_selection" => "idea",
        "vote" => "vote",
        "choice_question" => "choice",
        "choice_answer" => "choice",
        "level_trace" => "trace",
        "level_result" => "trace",
        "task_state" => "state",
    ];

    /**
     * SQL statement which marks the scope(s) of one row as changed.
     *
     * @param string $type Scope type (session, topic, task, structure).
     * @param string $id Id expression of the scope entity.
     * @param string|null $parent Expression of the parent id (topic: session id, task: topic id), if known.
     * @param string $group Data group of task scopes.
     * @return string SQL statement
     */
    private function mark(string $type, string $id, ?string $parent, string $group = ""): string
    {
        $upsert = "ON DUPLICATE KEY UPDATE revision = VALUES(revision)";
        if ($type === "session") {
            return "INSERT INTO sync_state (session_id, scope, revision)
                SELECT session.id, 'session', v_revision FROM session WHERE session.id = $id
                $upsert;";
        }
        if ($type === "topic") {
            $session = $parent ?? "(SELECT session_id FROM topic WHERE id = $id)";

            return "INSERT INTO sync_state (session_id, scope, revision)
                SELECT session.id, CONCAT('topic:', $id), v_revision FROM session WHERE session.id = $session
                UNION ALL SELECT session.id, 'session', v_revision FROM session WHERE session.id = $session
                $upsert;";
        }
        // task / structure (structure: the task list of the topic is affected as well)
        $topic = $parent ?? "(SELECT topic_id FROM task WHERE id = $id)";
        $dependent = "FROM task_input
              INNER JOIN task ON task.id = task_input.task_id
              INNER JOIN topic ON topic.id = task.topic_id
              WHERE task_input.input_task_id = $id";
        $sql = "INSERT INTO sync_state (session_id, scope, revision)
            SELECT topic.session_id, CONCAT('task:', $id), v_revision FROM topic WHERE topic.id = $topic
            UNION ALL SELECT topic.session_id, CONCAT('task:', $id, ':$group'), v_revision
              FROM topic WHERE topic.id = $topic
            UNION ALL SELECT topic.session_id, CONCAT('task:', task_input.task_id), v_revision $dependent
            UNION ALL SELECT topic.session_id, CONCAT('task:', task_input.task_id, ':$group'), v_revision $dependent";
        if ($type === "structure") {
            $sql .= "
            UNION ALL SELECT topic.session_id, CONCAT('topic:', topic.id), v_revision FROM topic WHERE topic.id = $topic";
        }

        return "$sql
            $upsert;";
    }

    /**
     * Create the trigger statements.
     *
     * @return array<string> SQL statements
     */
    private function triggers(): array
    {
        $result = [];
        foreach ($this->definitions() as $table => $definition) {
            [$type, $id, $key] = $definition;
            $parent = $definition[3] ?? null;
            foreach (["INSERT" => ["NEW"], "UPDATE" => ["NEW", "OLD"], "DELETE" => ["OLD"]] as $event => $rows) {
                $statements = [];
                foreach ($rows as $row) {
                    $statement = $this->mark(
                        $type,
                        str_replace("{R}", $row, $id),
                        $parent ? str_replace("{R}", $row, $parent) : null,
                        self::GROUPS[$table] ?? ""
                    );
                    if ($row === "OLD" && $event === "UPDATE") {
                        // a moved row also changes the old scope
                        if (!$key) {
                            continue;
                        }
                        $statement = "IF NOT (OLD.`$key` <=> NEW.`$key`) THEN $statement END IF;";
                    }
                    $statements[] = $statement;
                }
                $name = "sync_" . $table . "_" . strtolower($event);
                $body = implode("\n", $statements);
                $result[] = "DROP TRIGGER IF EXISTS `$name`";
                $result[] = "CREATE TRIGGER `$name` AFTER $event ON `$table` FOR EACH ROW
                    BEGIN
                        DECLARE v_revision BIGINT UNSIGNED DEFAULT " . self::REVISION . ";
                        $body
                    END";
            }
        }

        // media: tasks of the questions, answer options, ideas and levels which use the media
        $mediaTasks = "SELECT task_id FROM question WHERE media_id = {R}.id
            UNION SELECT question.task_id FROM answer
              INNER JOIN question ON question.id = answer.question_id WHERE answer.media_id = {R}.id
            UNION SELECT task_id FROM level WHERE media_id = {R}.id
            UNION SELECT idea.task_id FROM idea_media
              INNER JOIN idea ON idea.id = idea_media.idea_id WHERE idea_media.media_id = {R}.id";
        foreach (["UPDATE" => "NEW", "DELETE" => "OLD"] as $event => $row) {
            $tasks = str_replace("{R}", $row, $mediaTasks);
            $name = "sync_media_" . strtolower($event);
            $result[] = "DROP TRIGGER IF EXISTS `$name`";
            $result[] = "CREATE TRIGGER `$name` AFTER $event ON `media` FOR EACH ROW
                BEGIN
                    DECLARE v_revision BIGINT UNSIGNED DEFAULT " . self::REVISION . ";
                    INSERT INTO sync_state (session_id, scope, revision)
                        SELECT topic.session_id, CONCAT('task:', task.id), v_revision
                          FROM ($tasks) AS media_task
                          INNER JOIN task ON task.id = media_task.task_id
                          INNER JOIN topic ON topic.id = task.topic_id
                        UNION ALL SELECT topic.session_id, CONCAT('task:', task.id, ':config'), v_revision
                          FROM ($tasks) AS media_task
                          INNER JOIN task ON task.id = media_task.task_id
                          INNER JOIN topic ON topic.id = task.topic_id
                        UNION ALL SELECT participant.session_id, 'session', v_revision
                          FROM participant WHERE participant.media_id = $row.id
                    ON DUPLICATE KEY UPDATE revision = VALUES(revision);
                END";
        }

        return $result;
    }

    /**
     * Create the table and the triggers.
     *
     * @param Schema $schema The schema
     * @return void
     */
    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE sync_state (
            session_id char(36) NOT NULL,
            scope varchar(48) NOT NULL,
            revision bigint unsigned NOT NULL,
            PRIMARY KEY (session_id, scope),
            KEY sync_state_revision (session_id, revision),
            CONSTRAINT sync_state_session FOREIGN KEY (session_id) REFERENCES session (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        foreach ($this->triggers() as $sql) {
            $this->addSql($sql);
        }
    }

    /**
     * Remove the triggers and the table.
     *
     * @param Schema $schema The schema
     * @return void
     */
    public function down(Schema $schema): void
    {
        foreach ([...array_keys($this->definitions()), "media"] as $table) {
            foreach (["insert", "update", "delete"] as $event) {
                $this->addSql("DROP TRIGGER IF EXISTS `sync_{$table}_$event`");
            }
        }
        $this->addSql("DROP TABLE IF EXISTS sync_state");
    }
}
