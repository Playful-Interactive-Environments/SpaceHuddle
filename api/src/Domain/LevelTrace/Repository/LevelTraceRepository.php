<?php

namespace App\Domain\LevelTrace\Repository;

use App\Data\AuthorisationData;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Level\Repository\LevelRepository;
use App\Domain\LevelTrace\Data\LevelTraceData;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Repository for the tracking of participants per level (table level_trace).
 *
 * A run is a row with step = null, steps of a run have the same run number and step >= 1.
 * Runs and steps are always written for the acting participant (participant or moderator participant).
 * After each change the aggregate in level_result is recalculated.
 */
class LevelTraceRepository implements RepositoryInterface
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
            "level_trace",
            LevelTraceData::class,
            "level_id",
            LevelRepository::class
        );
    }

    /**
     * Get the authorisation condition.
     *
     * @param AuthorisationData $authorisation Authorisation data
     * @return array<string, mixed> Condition
     */
    protected function getAuthorisationCondition(AuthorisationData $authorisation): array
    {
        if ($authorisation->isParticipant()) {
            return ["level_trace.participant_id" => $authorisation->id];
        }

        return [];
    }

    /**
     * Get the select query (with the participant avatar).
     *
     * @param array<string, mixed> $conditions The WHERE conditions
     * @param array<string, string> $sortConditions The ORDER BY conditions
     * @return SelectQuery<mixed> The query
     */
    protected function getQuery(array $conditions = [], array $sortConditions = []): SelectQuery
    {
        if (count($sortConditions) === 0) {
            $sortConditions = ["level_trace.run", "level_trace.step"];
        }

        return $this->getAuthorisationQuery($conditions, $sortConditions);
    }

    /**
     * Mark the own traces.
     *
     * @param object $data The trace
     * @return void
     */
    protected function addResultProperties(object $data): void
    {
        $authorisation = $this->getAuthorisation();
        if ($authorisation->isParticipant() && $data instanceof LevelTraceData) {
            $data->isOwn = ($data->participantId == $authorisation->id);
        }
    }

    /**
     * Get a trace by its id.
     *
     * @param string $id The trace id
     * @return object|null The trace
     */
    public function getById(string $id): ?object
    {
        $result = $this->get(["level_trace.id" => $id]);
        if (!is_object($result)) {
            throw new \DomainException("Entity $this->entityName not found");
        }

        return $result;
    }

    /**
     * Get the last run of every participant for the level.
     *
     * @param string $parentId The level id
     * @return array<LevelTraceData> The runs
     */
    public function getAllFinal(string $parentId): array
    {
        $authorisationConditions = $this->getAuthorisationCondition($this->getAuthorisation());
        $subQueryMaxRun = $this->queryFactory->newSelect($this->getEntityName())
            ->select(["level_id", "participant_id", "MAX(run) AS run"])
            ->andWhere($authorisationConditions)
            ->andWhere(["level_trace.level_id" => $parentId, "level_trace.step IS" => null])
            ->groupBy(["level_id", "participant_id"]);

        $query = $this->getQuery(["level_trace.level_id" => $parentId, "level_trace.step IS" => null])
            ->join([
                "last_level_trace" => [
                    "table" => $subQueryMaxRun,
                    "type" => "INNER",
                    "conditions" => [
                        "last_level_trace.level_id = level_trace.level_id",
                        "last_level_trace.participant_id = level_trace.participant_id",
                        "last_level_trace.run = level_trace.run",
                    ],
                ],
            ]);

        return $this->fetchList($query);
    }

    /**
     * Get the last run of the acting participant.
     *
     * @param string $parentId The level id
     * @return object|null The run or null if the participant did not play the level yet
     */
    public function getLast(string $parentId): ?object
    {
        $participantId = $this->getActingParticipantIdForLevel($parentId);
        if (!$participantId) {
            return null;
        }
        $query = $this->getQuery(
            [
                "level_trace.level_id" => $parentId,
                "level_trace.participant_id" => $participantId,
                "level_trace.step IS" => null,
            ],
            ["level_trace.run" => "DESC"]
        )->limit(1);
        $result = $this->fetchData($query);

        return is_object($result) ? $result : null;
    }

    /**
     * Insert a new run (no step in the data) or a step of a run (step and optional run in the data).
     *
     * @param object $data The trace data
     * @param bool $insertDependencies Recalculate the level result
     * @return object|null The new trace
     */
    public function insert(object $data, bool $insertDependencies = true): ?object
    {
        $participantId = $this->getActingParticipantIdForLevel($data->levelId);
        if (!$participantId) {
            throw new \DomainException("No participant for the level trace found.");
        }
        $data->participantId = $participantId;
        $data->id = uuid_create();

        $isStep = isset($data->step);
        if (!isset($data->run)) {
            $lastRun = (int)$this->queryFactory->newSelect($this->getEntityName())
                ->select(["MAX(run)"])
                ->andWhere(["level_id" => $data->levelId, "participant_id" => $participantId])
                ->execute()
                ->fetchColumn(0);
            // a step belongs to the last run, a run gets the next number
            $data->run = $isStep ? max($lastRun, 1) : $lastRun + 1;
        }

        $usedKeys = array_values($this->translateKeys((array)$data));
        $row = $this->unsetUnused($this->formatDatabaseInput($data), $usedKeys);
        $this->queryFactory->newInsert($this->getEntityName(), $row)->execute();

        if ($insertDependencies) {
            $this->refreshLevelResult($data->levelId, $participantId);
        }

        return $this->getById($data->id);
    }

    /**
     * Update a run or a step of the acting participant (only the given fields).
     * The trace is identified by id, or by run (default: last run) and step (default: the run itself).
     *
     * @param object|array<string, mixed> $data The trace data
     * @return object|null The updated trace
     */
    public function update(object|array $data): ?object
    {
        $data = (object)$data;
        $participantId = $this->getActingParticipantIdForLevel($data->levelId);
        if (!$participantId) {
            throw new \DomainException("No participant for the level trace found.");
        }

        $conditions = ["level_id" => $data->levelId, "participant_id" => $participantId];
        if (isset($data->id)) {
            $conditions["id"] = $data->id;
        } else {
            $last = $this->getLast($data->levelId);
            $conditions["run"] = $data->run ?? ($last->run ?? 0);
            if (isset($data->step)) {
                $conditions["step"] = $data->step;
            } else {
                $conditions["step IS"] = null;
            }
        }
        $id = $this->queryFactory->newSelect($this->getEntityName())
            ->select(["id"])
            ->andWhere($conditions)
            ->execute()
            ->fetchColumn(0);
        if (!$id) {
            // nothing to update yet: start the run resp. step
            return $this->insert($data);
        }

        $usedKeys = array_values($this->translateKeys((array)$data));
        $row = $this->unsetUnused($this->formatDatabaseInput($data), $usedKeys);
        unset($row["id"], $row["level_id"], $row["participant_id"], $row["run"], $row["step"]);
        $row = array_filter($row, fn ($value) => !is_null($value));
        $row["timestamp"] = date("Y-m-d H:i:s");
        $this->queryFactory->newUpdate($this->getEntityName(), $row)
            ->andWhere(["id" => $id])
            ->execute();

        $this->refreshLevelResult($data->levelId, $participantId);

        return $this->getById($id);
    }

    /**
     * Recalculate the level result of a participant from its runs.
     * count: number of runs, stars / points: best run, playtime: total, has_won: won at least once.
     * Columns that were set without runs (e.g. migrated highscores) are only raised, never lowered.
     *
     * @param string $levelId The level id
     * @param string $participantId The participant id
     * @return void
     */
    public function refreshLevelResult(string $levelId, string $participantId): void
    {
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $aggregate = $query
            ->select([
                "count" => $query->expr("COUNT(*)"),
                "stars" => $query->expr("COALESCE(MAX(stars), 0)"),
                "points" => $query->expr("COALESCE(MAX(points), 0)"),
                "playtime" => $query->expr("COALESCE(SUM(playtime), 0)"),
                "has_won" => $query->expr("MAX(has_won)"),
            ])
            ->andWhere(["level_id" => $levelId, "participant_id" => $participantId, "step IS" => null])
            ->execute()
            ->fetch("assoc");

        $this->queryFactory->newInsert("level_result", [
            "level_id" => $levelId,
            "participant_id" => $participantId,
            "count" => (int)$aggregate["count"],
            "stars" => (int)$aggregate["stars"],
            "points" => (int)$aggregate["points"],
            "playtime" => (int)$aggregate["playtime"],
            "has_won" => $aggregate["has_won"],
        ])->epilog(
            "ON DUPLICATE KEY UPDATE count = VALUES(count), stars = GREATEST(stars, VALUES(stars)), " .
            "points = GREATEST(points, VALUES(points)), playtime = VALUES(playtime), " .
            "has_won = VALUES(has_won), timestamp = CURRENT_TIMESTAMP()"
        )->execute();
    }

    /**
     * Get the acting participant for a level.
     *
     * @param string|null $levelId The level id
     * @return string|null The participant id
     */
    private function getActingParticipantIdForLevel(?string $levelId): ?string
    {
        if (!$levelId) {
            return null;
        }
        $taskId = $this->queryFactory->newSelect("level")
            ->select(["task_id"])
            ->andWhere(["id" => $levelId])
            ->execute()
            ->fetchColumn(0);

        return $taskId ? $this->getActingParticipantIdForTask($taskId) : null;
    }

    /**
     * Convert to array.
     *
     * @param object $data The entity data
     * @return array<string, mixed> The array
     */
    protected function formatDatabaseInput(object $data): array
    {
        return [
            "id" => $data->id ?? null,
            "level_id" => $data->levelId ?? null,
            "participant_id" => $data->participantId ?? null,
            "run" => $data->run ?? null,
            "step" => $data->step ?? null,
            "idea_id" => $data->ideaId ?? null,
            "question_id" => $data->questionId ?? null,
            "state" => isset($data->state) ? strtolower($data->state) : null,
            "stars" => $data->stars ?? null,
            "points" => $data->points ?? null,
            "playtime" => $data->playtime ?? null,
            "has_won" => isset($data->hasWon) ? $this->convertBoolToTinyInt((bool)$data->hasWon) : null,
            "parameter" => isset($data->parameter) ? json_encode($data->parameter) : null,
        ];
    }
}
