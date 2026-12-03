<?php

namespace App\Domain\LevelResult\Repository;

use App\Data\AuthorisationData;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Level\Repository\LevelRepository;
use App\Domain\Level\Repository\TaskLevelResolverTrait;
use App\Domain\LevelResult\Data\LevelResultData;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Repository.
 */
class LevelResultRepository implements RepositoryInterface
{
    use RepositoryTrait;
    use TaskLevelResolverTrait;

    /**
     * The constructor.
     *
     * @param QueryFactory $queryFactory The query factory
     */
    public function __construct(QueryFactory $queryFactory)
    {
        $this->setUp(
            $queryFactory,
            "level_result",
            LevelResultData::class,
            "level_id",
            LevelRepository::class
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
                "level_result.participant_id" => $authorisation->id,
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
        return $this->getAuthorisationQuery($conditions, $sortConditions);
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
        $conditions = ["level_id" => $parentId];
        $authorisation = $this->getAuthorisation();
        $result = $this->getList($conditions);
        if ($authorisation->isParticipant() && count($result) == 0) {
            $query = $this->queryFactory->newInsert($this->getEntityName(), [
                "level_id" => $parentId,
                "participant_id" => $authorisation->id,
                "count" => 0,
                "stars" => 0,
                "points" => 0,
                "parameter" => "{}",
            ]);
            $query->execute();
            $result = $this->getList($conditions);
        }

        return $result;
    }

    /**
     * Update entity row.
     *
     * @param object|array $data The entity to change.
     * @param string $taskId
     * @throws GenericException
     * @return object|null The result entity.
     */
    /**
     * Results of all levels of a task (participants: only their own), e.g. highscores.
     *
     * @param string $taskId The task id
     * @return array<LevelResultData> The results
     */
    public function getAllForTask(string $taskId): array
    {
        $query = $this->getQuery(["level.task_id" => $taskId], ["level_result.timestamp" => "ASC"])
            ->innerJoin("level", "level.id = level_result.level_id");

        return $this->fetchList($query);
    }

    /**
     * Update the result of the acting participant for a level of a task. The level is given by "levelId"
     * (or "ideaId") or determined like the task trace (parameter.levelId, parameter.vehicle, run level).
     *
     * @param object|array<string, mixed> $data The result data incl. taskId
     * @return object|null The result
     */
    public function updateForTask(object|array $data): ?object
    {
        $data = (object)$data;
        $taskId = $data->taskId ?? "";
        $parameter = (object)($data->parameter ?? []);
        $levelId = $this->getTaskLevel($taskId, $data->levelId ?? ($data->ideaId ?? null))
            ?? $this->getTaskLevel($taskId, $parameter->levelId ?? null)
            ?? (isset($parameter->vehicle) ? $this->getVehicleLevel($taskId, (object)$parameter->vehicle) : null)
            ?? $this->getRunLevel($taskId);
        $data->levelId = $levelId;
        unset($data->taskId, $data->ideaId);

        return $this->update($data);
    }

    /**
     * Update entity row.
     *
     * @param object|array $data The data to be updated
     *
     * @return object|null The updated entity
     */
    public function update(object|array $data): ?object
    {
        $data = (object)$data;
        $levelId = $data->levelId ?? null;
        $taskId = $levelId ? $this->queryFactory->newSelect("level")->select(["task_id"])
            ->andWhere(["id" => $levelId])->execute()->fetchColumn(0) : null;
        $participantId = $taskId ? $this->getActingParticipantIdForTask($taskId) : null;
        if (!$participantId) {
            throw new \DomainException("No participant for the level result found.");
        }

        // only the result of the acting participant is changed; the row is created if it does not exist yet
        $this->queryFactory->newInsert($this->getEntityName(), [
            "level_id" => $levelId,
            "participant_id" => $participantId,
            "count" => 0,
        ])->epilog("ON DUPLICATE KEY UPDATE level_id = level_id")->execute();

        $usedKeys = array_values($this->translateKeys((array)$data));
        $row = $this->unsetUnused($this->formatDatabaseUpdateInput($data), $usedKeys);
        unset($row["level_id"]);
        $row = array_filter($row, fn ($value) => !is_null($value));
        $row["timestamp"] = date("Y-m-d H:i:s");
        $this->queryFactory->newUpdate($this->getEntityName(), $row)
            ->andWhere(["level_id" => $levelId, "participant_id" => $participantId])
            ->execute();

        return $this->get(["level_result.level_id" => $levelId, "level_result.participant_id" => $participantId]);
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
            "level_id" => $data->levelId ?? null,
            // null = not changed
            "count" => $data->count ?? null,
            "stars" => $data->stars ?? null,
            "points" => $data->points ?? null,
            "playtime" => $data->playtime ?? null,
            "has_won" => isset($data->hasWon) ? $this->convertBoolToTinyInt((bool)$data->hasWon) : null,
            "parameter" => isset($data->parameter) ? json_encode($data->parameter) : null,
        ];

        return $result;
    }
}
