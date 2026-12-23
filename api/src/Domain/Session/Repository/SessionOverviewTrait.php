<?php

namespace App\Domain\Session\Repository;

use App\Domain\Session\Data\SessionData;
use App\Domain\Session\Data\SessionTaskData;
use Cake\Database\Expression\QueryExpression;

/**
 * Progress and member counts for the session overview, loaded for all sessions of the list at once.
 */
trait SessionOverviewTrait
{
    /**
     * Add the properties which only the session list contains.
     *
     * @param array<SessionData> $sessions The sessions of the list
     * @return void
     */
    private function addOverviewProperties(array $sessions): void
    {
        $sessionIds = array_map(fn (SessionData $session) => $session->id, $sessions);
        if (count($sessionIds) === 0) {
            return;
        }

        $tasks = $this->getOverviewTasks($sessionIds);
        $participantCounts = $this->countBySession("participant", $sessionIds, ["is_moderator" => 0]);
        $userCounts = $this->countBySession("session_role", $sessionIds);
        foreach ($sessions as $session) {
            $session->tasks = $tasks[$session->id] ?? [];
            $session->participantCount = $participantCounts[$session->id] ?? 0;
            $session->userCount = $userCounts[$session->id] ?? 0;
        }
    }

    /**
     * Get the tasks of the sessions in their order.
     *
     * @param array<string|null> $sessionIds The session IDs
     * @return array<string, array<SessionTaskData>> The tasks per session ID
     */
    private function getOverviewTasks(array $sessionIds): array
    {
        $rows = $this->queryFactory->newSelect("task")
            ->select([
                "session_id" => "topic.session_id",
                "task_type" => "task.task_type",
                "is_active" => new QueryExpression("topic.is_active = 1 AND participant_task.id IS NOT NULL"),
                // opening a task creates the task_state of the participant
                "has_results" => new QueryExpression("EXISTS (
                        SELECT 1 FROM task_state
                        INNER JOIN participant ON participant.id = task_state.participant_id
                        WHERE task_state.task_id = task.id
                          AND (participant.is_moderator = 0 OR task.include_moderator = 1)
                    ) OR EXISTS (
                        SELECT 1 FROM idea_selection WHERE idea_selection.task_id = task.id
                    ) OR EXISTS (
                        SELECT 1 FROM idea
                        INNER JOIN hierarchy ON hierarchy.category_idea_id = idea.id
                        WHERE idea.task_id = task.id
                    )"),
            ])
            ->innerJoin("topic", "topic.id = task.topic_id")
            ->leftJoin("participant_task", "participant_task.id = task.id")
            ->andWhere(["topic.session_id IN" => $sessionIds])
            ->orderBy(["topic.order", "topic.id", "task.order", "task.id"])
            ->execute()
            ->fetchAll("assoc");

        $result = [];
        foreach ($rows as $row) {
            $result[$row["session_id"]][] = new SessionTaskData($row);
        }

        return $result;
    }

    /**
     * Count the rows of a table per session.
     *
     * @param string $table Table with a session_id
     * @param array<string|null> $sessionIds The session IDs
     * @param array<string, mixed> $conditions Additional conditions
     * @return array<string, int> The count per session ID
     */
    private function countBySession(string $table, array $sessionIds, array $conditions = []): array
    {
        $rows = $this->queryFactory->newSelect($table)
            ->select(["session_id", "row_count" => "COUNT(*)"])
            ->andWhere(["session_id IN" => $sessionIds])
            ->andWhere($conditions)
            ->groupBy(["session_id"])
            ->execute()
            ->fetchAll("assoc");

        return array_map("intval", array_column($rows, "row_count", "session_id"));
    }
}
