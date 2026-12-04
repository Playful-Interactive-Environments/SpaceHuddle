<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Topic activation AFTER_PREVIOUS_STARTED as in v1: a task of the previous topic counts as started
 * if the participant has finished a run (level_trace without step, state not in_progress).
 * task_state.result_count is only filled by the data migration and is not updated afterwards.
 */
final class Version20261204000100_ParticipantTopicRuns extends AbstractMigration
{
    /**
     * Description of the migration.
     *
     * @return string The description
     */
    public function getDescription(): string
    {
        return "participant_topic: AFTER_PREVIOUS_STARTED by finished runs (as v1)";
    }

    /**
     * Replace the view.
     *
     * @param Schema $schema The schema
     * @return void
     */
    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
CREATE OR REPLACE VIEW participant_topic (id, participant_id) AS
SELECT topic.id, participant.id AS participant_id
FROM topic
INNER JOIN session ON session.id = topic.session_id
INNER JOIN participant ON participant.session_id = session.id
WHERE topic.is_active = 1 AND (
    UPPER(session.topic_activation) = 'ALWAYS'
    OR NOT EXISTS (
        SELECT 1 FROM topic AS previous_topic
        WHERE previous_topic.is_active = 1 AND previous_topic.session_id = topic.session_id
          AND previous_topic.order < topic.order
    )
    OR (
        (SELECT COUNT(previous_topic.id) FROM topic AS previous_topic
         WHERE previous_topic.is_active = 1 AND previous_topic.session_id = topic.session_id
           AND previous_topic.order < topic.order)
        =
        (SELECT COUNT(previous_topic.id) FROM topic AS previous_topic
         WHERE previous_topic.is_active = 1 AND previous_topic.session_id = topic.session_id
           AND previous_topic.order < topic.order
           AND NOT EXISTS (
               SELECT 1 FROM task
               INNER JOIN participant_task ON participant_task.id = task.id
               WHERE task.topic_id = previous_topic.id AND NOT EXISTS (
                   SELECT 1 FROM task_state
                   WHERE task_state.participant_id = participant.id AND task_state.task_id = task.id
                     AND (task_state.is_finished = 1 OR (
                         UPPER(session.topic_activation) = 'AFTER_PREVIOUS_STARTED' AND EXISTS (
                             SELECT 1 FROM level_trace
                             INNER JOIN level ON level.id = level_trace.level_id
                             WHERE level.task_id = task.id AND level_trace.participant_id = participant.id
                               AND level_trace.step IS NULL AND level_trace.state <> 'in_progress')))
               )
           ))
    )
)
SQL);
    }

    /**
     * Restore the previous view.
     *
     * @param Schema $schema The schema
     * @return void
     */
    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
CREATE OR REPLACE VIEW participant_topic (id, participant_id) AS
SELECT topic.id, participant.id AS participant_id
FROM topic
INNER JOIN session ON session.id = topic.session_id
INNER JOIN participant ON participant.session_id = session.id
WHERE topic.is_active = 1 AND (
    UPPER(session.topic_activation) = 'ALWAYS'
    OR NOT EXISTS (
        SELECT 1 FROM topic AS previous_topic
        WHERE previous_topic.is_active = 1 AND previous_topic.session_id = topic.session_id
          AND previous_topic.order < topic.order
    )
    OR (
        (SELECT COUNT(previous_topic.id) FROM topic AS previous_topic
         WHERE previous_topic.is_active = 1 AND previous_topic.session_id = topic.session_id
           AND previous_topic.order < topic.order)
        =
        (SELECT COUNT(previous_topic.id) FROM topic AS previous_topic
         WHERE previous_topic.is_active = 1 AND previous_topic.session_id = topic.session_id
           AND previous_topic.order < topic.order
           AND NOT EXISTS (
               SELECT 1 FROM task
               INNER JOIN participant_task ON participant_task.id = task.id
               WHERE task.topic_id = previous_topic.id AND NOT EXISTS (
                   SELECT 1 FROM task_state
                   WHERE task_state.participant_id = participant.id AND task_state.task_id = task.id
                     AND (task_state.is_finished = 1 OR (
                         UPPER(session.topic_activation) = 'AFTER_PREVIOUS_STARTED' AND task_state.result_count > 0))
               )
           ))
    )
)
SQL);
    }
}
