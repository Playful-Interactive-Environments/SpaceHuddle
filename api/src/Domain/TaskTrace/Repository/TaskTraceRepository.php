<?php

namespace App\Domain\TaskTrace\Repository;

use App\Data\AuthorisationData;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Level\Repository\TaskLevelResolverTrait;
use App\Domain\LevelTrace\Repository\LevelTraceRepository;
use App\Domain\Task\Repository\TaskRepository;
use App\Domain\TaskTrace\Data\TaskTraceData;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Task view of the participant tracking. The traces are stored in level_trace; the level is determined
 * when writing (same rules as the v1 data migration, see migrations/MAPPING.md):
 *  - "ideaId" of a designed level / game instance of the task -> that level
 *  - a run with parameter.levelId or parameter.level.id of a level of the task -> that level
 *  - parameter.vehicle {category, type} -> generated level of type "vehicle"
 *  - a step without own level -> level of its run
 *  - otherwise -> generated level of type "run" of the task
 * Other "ideaId" values are stored as idea_id (idea) or question_id (question).
 */
class TaskTraceRepository implements RepositoryInterface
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
            "level_trace",
            TaskTraceData::class,
            "task_id",
            TaskRepository::class
        );
    }

    /**
     * Role of the task.
     *
     * @param string|null $id The task id
     * @param string|null $detailEntity Detail entity
     * @param bool $checkReadRole If true, then determine the parent read role.
     * @return string|null The role
     */
    public function getAuthorisationRole(
        ?string $id,
        ?string $detailEntity = null,
        bool $checkReadRole = false,
    ): ?string {
        $parentRepository = new TaskRepository($this->queryFactory);
        $parentRepository->setAuthorisation($this->getAuthorisation());

        return $parentRepository->getAuthorisationRole($id, $detailEntity);
    }

    /**
     * Participants only see their own traces.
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
     * Select query with level type and participant avatar.
     *
     * @param array<string, mixed> $conditions Conditions
     * @param array<string, string> $sortConditions Sort conditions
     * @return SelectQuery<mixed> The query
     */
    protected function getQuery(array $conditions = [], array $sortConditions = []): SelectQuery
    {
        if (count($sortConditions) === 0) {
            $sortConditions = ["level_trace.run", "level_trace.step"];
        }

        return $this->queryFactory->newSelect("level_trace")
            ->select([
                "level_trace.*",
                "level_type" => "level.type",
                "participant.color",
                "participant.symbol",
                "participant.nickname",
                "participant.is_moderator",
            ])
            ->innerJoin("level", "level.id = level_trace.level_id")
            ->leftJoin("participant", "participant.id = level_trace.participant_id")
            ->andWhere($this->getAuthorisationCondition($this->getAuthorisation()))
            ->andWhere($conditions)
            ->orderBy($sortConditions);
    }

    /**
     * Runs (iterations) of the task.
     *
     * @param string $parentId The task id
     * @return array<TaskTraceData> Runs
     */
    public function getAll(string $parentId): array
    {
        return $this->getList(["level.task_id" => $parentId, "level_trace.step IS" => null]);
    }

    /**
     * Steps of the task.
     *
     * @param string $taskId The task id
     * @return array<TaskTraceData> Steps
     */
    public function getSteps(string $taskId): array
    {
        return $this->getList(["level.task_id" => $taskId, "level_trace.step IS NOT" => null]);
    }

    /**
     * Last step per participant and referenced idea (from the last run in which it occurs).
     *
     * @param string $taskId The task id
     * @return array<TaskTraceData> Steps
     */
    public function getFinalSteps(string $taskId): array
    {
        $steps = $this->getList(
            ["level.task_id" => $taskId, "level_trace.step IS NOT" => null],
            ["level_trace.run" => "DESC", "level_trace.step" => "DESC"]
        );
        $result = [];
        foreach ($steps as $step) {
            $key = $step->participantId . "|" . ($step->ideaId ?? "");
            if (!array_key_exists($key, $result)) {
                $result[$key] = $step;
            }
        }
        $result = array_values($result);
        usort($result, fn ($a, $b) => [$a->iteration, $a->step] <=> [$b->iteration, $b->step]);

        return $result;
    }

    /**
     * Get a trace by id.
     *
     * @param string $id Trace id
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
     * Insert a run (no "step") or a step (with "step", "iteration" defaults to the last run).
     *
     * @param object $data Data {taskId, iteration?, step?, ideaId?, state?, parameter?}
     * @param bool $insertDependencies Recalculate the level result
     * @return object|null The new trace
     */
    public function insert(object $data, bool $insertDependencies = true): ?object
    {
        $taskId = $data->taskId ?? "";
        $participantId = $this->getActingParticipantIdForTask($taskId);
        if (!$participantId) {
            throw new \DomainException("No participant for the task trace found.");
        }
        $parameter = (object)($data->parameter ?? []);
        // a step is requested with "step"; an empty step number gets the next number of the run
        $isStep = property_exists($data, "step");

        $lastRun = (int)$this->queryFactory->newSelect("level_trace")
            ->select(["MAX(level_trace.run)"])
            ->innerJoin("level", "level.id = level_trace.level_id")
            ->andWhere(["level.task_id" => $taskId, "level_trace.participant_id" => $participantId])
            ->execute()
            ->fetchColumn(0);
        $run = isset($data->iteration) ? (int)$data->iteration : ($isStep ? max($lastRun, 1) : $lastRun + 1);
        $step = $isStep ? (int)($data->step ?? 0) : null;
        if ($isStep && $step <= 0) {
            $step = 1 + (int)$this->queryFactory->newSelect("level_trace")
                ->select(["MAX(level_trace.step)"])
                ->innerJoin("level", "level.id = level_trace.level_id")
                ->andWhere([
                    "level.task_id" => $taskId,
                    "level_trace.participant_id" => $participantId,
                    "level_trace.run" => $run,
                ])
                ->execute()
                ->fetchColumn(0);
        }

        [$levelId, $ideaId, $questionId] = $this->resolveReference($taskId, $data->ideaId ?? null);
        if (!$levelId && !$isStep) {
            $levelId = $this->getTaskLevel($taskId, $parameter->levelId ?? ($parameter->level->id ?? null));
        }
        if (!$levelId && isset($parameter->vehicle)) {
            $levelId = $this->getVehicleLevel($taskId, (object)$parameter->vehicle);
        }
        if (!$levelId && $isStep) {
            $levelId = $this->queryFactory->newSelect("level_trace")
                ->select(["level_trace.level_id"])
                ->innerJoin("level", "level.id = level_trace.level_id")
                ->andWhere([
                    "level.task_id" => $taskId,
                    "level_trace.participant_id" => $participantId,
                    "level_trace.run" => $run,
                    "level_trace.step IS" => null,
                ])
                ->execute()
                ->fetchColumn(0) ?: null;
        }
        if (!$levelId) {
            $levelId = $this->getRunLevel($taskId);
        }

        $id = uuid_create();
        $row = array_merge(
            [
                "id" => $id,
                "level_id" => $levelId,
                "participant_id" => $participantId,
                "run" => $run,
                "step" => $step,
                "idea_id" => $ideaId,
                "question_id" => $questionId,
                "state" => strtolower($data->state ?? "in_progress"),
                "parameter" => json_encode($parameter),
            ],
            $this->derivedColumns($parameter, $data->state ?? null)
        );
        $this->queryFactory->newInsert("level_trace", $row)->execute();
        $this->refreshLevelResult($levelId, $participantId);

        return $this->getById($id);
    }

    /**
     * Update state and parameter of an own trace.
     *
     * @param object|array<string, mixed> $data Data {taskId, id, state?, parameter?}
     * @return object|null The updated trace
     */
    public function update(object|array $data): ?object
    {
        $data = (object)$data;
        $participantId = $this->getActingParticipantIdForTask($data->taskId ?? "");
        $row = $this->queryFactory->newSelect("level_trace")
            ->select(["id", "level_id", "state", "parameter"])
            ->andWhere(["id" => $data->id ?? "", "participant_id" => $participantId])
            ->execute()
            ->fetch("assoc");
        if (!$row) {
            throw new \DomainException("Entity $this->entityName not found");
        }
        $state = $data->state ?? $row["state"];
        $parameter = property_exists($data, "parameter")
            ? (object)$data->parameter
            : (object)json_decode($row["parameter"] ?? "{}");
        $update = array_merge(
            [
                "state" => strtolower($state),
                "parameter" => json_encode($parameter),
                "timestamp" => date("Y-m-d H:i:s"),
            ],
            $this->derivedColumns($parameter, $state)
        );
        $this->queryFactory->newUpdate("level_trace", $update)->andWhere(["id" => $row["id"]])->execute();
        $this->refreshLevelResult($row["level_id"], $participantId);

        return $this->getById($row["id"]);
    }

    /**
     * Columns derived from the tracking data (the complete data stays in parameter).
     *
     * @param object $parameter Tracking data
     * @param string|null $state State
     * @return array<string, mixed> Columns
     */
    private function derivedColumns(object $parameter, ?string $state): array
    {
        $gameplay = (object)($parameter->gameplayResult ?? []);
        $playtime = $parameter->time ?? ($parameter->playTime ?? null);
        $hasWon = match (strtolower($state ?? "")) {
            "win" => 1,
            "loos" => 0,
            default => null,
        };

        return [
            "stars" => is_numeric($gameplay->stars ?? null) ? (int)round($gameplay->stars)
                : (is_numeric($parameter->stars ?? null) ? (int)round($parameter->stars) : 0),
            "points" => is_numeric($gameplay->points ?? null) ? (int)round($gameplay->points) : 0,
            "playtime" => is_numeric($playtime) ? (int)round($playtime) : 0,
            "has_won" => $hasWon,
        ];
    }

    /**
     * Recalculate the level result of the participant.
     *
     * @param string $levelId Level id
     * @param string $participantId Participant id
     * @return void
     */
    private function refreshLevelResult(string $levelId, string $participantId): void
    {
        $levelTraceRepository = new LevelTraceRepository($this->queryFactory);
        $levelTraceRepository->setAuthorisation($this->getAuthorisation());
        $levelTraceRepository->refreshLevelResult($levelId, $participantId);
    }
}
