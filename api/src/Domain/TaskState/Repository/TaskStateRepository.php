<?php

namespace App\Domain\TaskState\Repository;

use App\Data\AuthorisationData;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Task\Repository\TaskRepository;
use App\Domain\TaskState\Data\TaskStateData;
use App\Domain\TaskState\Data\TaskStateGroupData;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Repository.
 */
class TaskStateRepository implements RepositoryInterface
{
    use RepositoryTrait;

    /**
     * The constructor.
     *
     * @param QueryFactory $queryFactory The query factory
     */
    public function __construct(QueryFactory $queryFactory)
    {
        $this->setUp(
            $queryFactory,
            "task_state",
            TaskStateData::class,
            "task_id",
            TaskRepository::class
        );
    }

    /**
     * Checks the access role via which the logged-in user may access the entry with the specified primary key.
     *
     * @param string|null $id Primary key to be checked.
     * @param string|null $detailEntity Detail entity which should be modified
     * @param bool $checkReadRole If true, then determine the parent read role.
     * @throws GenericException
     * @return string|null Role with which the user is authorised to access the entry.
     */
    public function getAuthorisationRole(
        ?string $id,
        ?string $detailEntity = null,
        bool $checkReadRole = false,
    ): ?string {
        $parentRepository = new TaskRepository($this->queryFactory);
        $parentRepository->setAuthorisation($this->getAuthorisation());

        return $parentRepository->getAuthorisationRole(
            $id,
            $detailEntity
        );
    }

    /**
     * Gets the authorisation condition for the entity.
     *
     * @param AuthorisationData $authorisation Current authorisation data.
     * @return array authorisation condition
     */
    protected function getAuthorisationCondition(AuthorisationData $authorisation): array
    {
        $authorisation_conditions = [];
        if ($authorisation->isParticipant()) {
            $authorisation_conditions = [
                "task_state.participant_id" => $authorisation->id,
            ];
        }

        return $authorisation_conditions;
    }

    /**
     * Get entity.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @throws GenericException
     * @return SelectQuery<mixed> The result Query.
     */
    protected function getQuery(array $conditions = [], array $sortConditions = []): SelectQuery
    {
        $query = $this->getAuthorisationQuery($conditions, $sortConditions);
        // runs of the participant in this task, counted live (v1: iteration_count / iteration_done_count)
        $runs = "SELECT COUNT(*) FROM level_trace
            INNER JOIN level ON level.id = level_trace.level_id
            WHERE level.task_id = task_state.task_id
              AND level_trace.participant_id = task_state.participant_id
              AND level_trace.step IS NULL";
        $query->select([
            "run_count" => $query->newExpr("($runs)"),
            "run_done_count" => $query->newExpr("($runs AND level_trace.state <> 'in_progress')"),
        ]);

        return $query;
    }

    /**
     * Get entity.
     *
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @throws GenericException
     * @return SelectQuery<mixed> The result Query.
     */
    protected function getQueryGrouped(array $conditions = [], array $sortConditions = []): SelectQuery
    {
        $authorisation = $this->getAuthorisation();
        $authorisation_conditions = $this->getAuthorisationCondition($authorisation);

        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select([
            "task_state.task_id",
            "task.name",
            "task.keywords",
            "task.task_type",
            "SUM(task_state.call_count) as call_count",
            "SUM(task_state.result_count) as result_count",
            'participant_count' => $query->func()->count('DISTINCT task_state.participant_id'),
            "SUM(task_state.stars) as stars_sum",
            "AVG(task_state.stars) as stars_avg",
            "SUM(task_state.points) as points_sum",
            "AVG(task_state.points) as points_avg",
            'is_finished_count' => $query->func()->count('CASE WHEN task_state.is_finished = 1 THEN 1 END'),
            'has_won_count' => $query->func()->count('CASE WHEN task_state.has_won = 1 THEN 1 END'),
        ])
            ->innerJoin("task", "task_state.task_id = task.id")
            ->innerJoin("participant", "participant.id = task_state.participant_id")
            // moderator test data only count if the task includes them
            ->andWhere(["OR" => ["participant.is_moderator" => 0, "task.include_moderator" => 1]])
            ->andWhere($authorisation_conditions)
            ->andWhere($conditions)
            ->groupBy(["task_state.task_id"])
            ->orderBy($sortConditions);

        return $query;
    }

    /**
     * Get entity by ID.
     *
     * @param string $id The entity ID.
     * @throws GenericException
     * @return object|null The result entity.
     */
    public function getById(string $id): ?object
    {
        $tableName = $this->getEntityName();
        $result = $this->get(["$tableName.task_id" => $id]);
        if (!is_object($result)) {
            throw new \DomainException("Entity $this->entityName not found");
        }

        return $result;
    }

    /**
     * Get list of entities for the parent ID.
     *
     * @param string $parentId The entity parent ID.
     * @throws GenericException
     * @return array<object> The result entity list.
     */
    public function getAll(string $parentId): array
    {
        $conditions = ["task_id" => $parentId];
        $authorisation = $this->getAuthorisation();
        $result = $this->getList($conditions);
        if ($authorisation->isParticipant() && count($result) == 0) {
            $query = $this->queryFactory->newInsert($this->getEntityName(), [
                "task_id" => $parentId,
                "participant_id" => $authorisation->id,
                "call_count" => 0,
                "result_count" => 0,
                "stars" => 0,
                "points" => 0,
                "is_finished" => 0,
                "has_won" => 0,
                "parameter" => "{}",
            ]);
            $query->execute();
            $result = $this->getList($conditions);
        }

        return $result;
    }

    /**
     * Get list of entities for the topic ID.
     *
     * @param string $topicId The topic ID.
     * @throws GenericException
     * @return array<object> The result entity list.
     */
    public function getAllFromTopic(string $topicId): array
    {
        $conditions = ["task.topic_id" => $topicId];

        return $this->fetchList($this->getQueryGrouped($conditions, ["task.order"]), TaskStateGroupData::class);
    }

    /**
     * Get list of entities for the session ID.
     *
     * @param string $sessionId The session ID.
     * @throws GenericException
     * @return array<object> The result entity list.
     */
    public function getAllFromSession(string $sessionId): array
    {
        $conditions = ["topic.session_id" => $sessionId];
        $query = $this->getQuery($conditions)
            ->innerJoin("task", "task_state.task_id = task.id")
            ->innerJoin("topic", "task.topic_id = topic.id");

        return $this->fetchList($query);
    }

    /**
     * Update entity row.
     *
     * @param object|array $data The entity to change.
     * @return object|null The result entity.
     */
    public function update(object|array $data): ?object
    {
        $data = (object)$data;
        $taskId = $data->taskId ?? null;
        $participantId = $taskId ? $this->getActingParticipantIdForTask($taskId) : null;
        if (!$participantId) {
            throw new \DomainException("No participant for the task state found.");
        }

        // only the state of the acting participant is changed; the row is created if it does not exist yet
        $this->queryFactory->newInsert($this->getEntityName(), [
            "task_id" => $taskId,
            "participant_id" => $participantId,
        ])->epilog("ON DUPLICATE KEY UPDATE task_id = task_id")->execute();

        $usedKeys = array_values($this->translateKeys((array)$data));
        $row = $this->unsetUnused($this->formatDatabaseUpdateInput($data), $usedKeys);
        unset($row["task_id"]);
        $row = array_filter($row, fn ($value) => !is_null($value));
        $row["timestamp"] = date("Y-m-d H:i:s");
        $this->queryFactory->newUpdate($this->getEntityName(), $row)
            ->andWhere(["task_id" => $taskId, "participant_id" => $participantId])
            ->execute();

        return $this->get(["task_state.task_id" => $taskId, "task_state.participant_id" => $participantId]);
    }

    /**
     * Winners of a task (e.g. raffle), visible to all members of the session.
     * Sorted by the winning order (parameter.count) and the time of the win.
     *
     * @param string $taskId The task ID.
     * @throws GenericException
     * @return array<object> The task states of the winners.
     */
    public function getWinners(string $taskId): array
    {
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select([
            "task_state.*",
            "participant.symbol",
            "participant.color",
        ])
            ->innerJoin("participant", "participant.id = task_state.participant_id")
            ->andWhere(["task_state.task_id" => $taskId, "task_state.has_won" => 1])
            ->orderBy([
                $query->expr("CAST(JSON_VALUE(task_state.parameter, '$.count') AS SIGNED)"),
                "task_state.timestamp",
            ]);

        return $this->fetchList($query);
    }

    /**
     * Mark a participant as winner of a task (e.g. raffle). Only moderators may set winners.
     *
     * @param string $taskId The task ID.
     * @param string $participantId The winning participant.
     * @param object|array|null $parameter Additional data of the win (merged into the state parameter).
     * @param bool $hasWon Win state.
     * @throws GenericException
     * @return object|null The task state of the participant.
     */
    public function setWinner(
        string $taskId,
        string $participantId,
        object|array|null $parameter,
        bool $hasWon = true,
    ): ?object {
        $sameSession = $this->queryFactory->newSelect("participant")
            ->select(["participant.id"])
            ->innerJoin("topic", "topic.session_id = participant.session_id")
            ->innerJoin("task", "task.topic_id = topic.id")
            ->andWhere(["participant.id" => $participantId, "task.id" => $taskId])
            ->execute()->fetch("assoc");
        if (!$sameSession) {
            throw new \DomainException("The participant does not belong to the session of the task.");
        }

        $this->queryFactory->newInsert($this->getEntityName(), [
            "task_id" => $taskId,
            "participant_id" => $participantId,
            "parameter" => "{}",
        ])->epilog("ON DUPLICATE KEY UPDATE task_id = task_id")->execute();

        $row = [
            "has_won" => $this->convertBoolToTinyInt($hasWon),
            "timestamp" => date("Y-m-d H:i:s"),
        ];
        $conditions = ["task_id" => $taskId, "participant_id" => $participantId];
        if (!is_null($parameter)) {
            $current = $this->queryFactory->newSelect($this->getEntityName())
                ->select(["parameter"])->andWhere($conditions)
                ->execute()->fetch("assoc");
            $merged = json_decode($current["parameter"] ?? "{}", true);
            if (!is_array($merged)) {
                $merged = [];
            }
            $row["parameter"] = json_encode(array_merge($merged, (array)$parameter));
        }
        $this->queryFactory->newUpdate($this->getEntityName(), $row)
            ->andWhere($conditions)
            ->execute();

        $result = $this->queryFactory->newSelect($this->getEntityName())
            ->select(["task_state.*", "participant.symbol", "participant.color"])
            ->innerJoin("participant", "participant.id = task_state.participant_id")
            ->andWhere(["task_state.task_id" => $taskId, "task_state.participant_id" => $participantId]);

        return $this->fetchData($result);
    }

    /**
     * Convert to array.
     *
     * @param object $data The entity data
     * @return array<string, mixed> The array
     */
    protected function formatDatabaseInput(object $data): array
    {
        $result = [
            "task_id" => $data->taskId ?? null,
            // null = not changed (update) resp. database default (insert)
            "call_count" => $data->callCount ?? null,
            "result_count" => $data->resultCount ?? null,
            "stars" => $data->stars ?? null,
            "points" => $data->points ?? null,
            "is_finished" => isset($data->isFinished) ? $this->convertBoolToTinyInt((bool)$data->isFinished) : null,
            "has_won" => isset($data->hasWon) ? $this->convertBoolToTinyInt((bool)$data->hasWon) : null,
            "parameter" => isset($data->parameter) ? json_encode($data->parameter) : null,
        ];

        return $result;
    }
}
