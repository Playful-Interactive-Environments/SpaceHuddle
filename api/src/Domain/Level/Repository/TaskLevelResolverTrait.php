<?php

namespace App\Domain\Level\Repository;

/**
 * Determines the level of a task for tracking data and highscores (task trace, task level result).
 * Rules: designed level / game instance of the task, level of parameter.levelId / parameter.level.id,
 * generated vehicle level (parameter.vehicle), generated run level of the task.
 * Requires the RepositoryTrait (queryFactory).
 */
trait TaskLevelResolverTrait
{
    /**
     * Resolve an idea id of the frontend to level / idea / question.
     *
     * @param string $taskId Task id
     * @param string|null $ideaId Referenced id
     * @return array{0: string|null, 1: string|null, 2: string|null} level id, idea id, question id
     */
    protected function resolveReference(string $taskId, ?string $ideaId): array
    {
        if (!$ideaId) {
            return [null, null, null];
        }
        $levelId = $this->queryFactory->newSelect("level")->select(["id"])
            ->andWhere(["id" => $ideaId, "task_id" => $taskId])
            ->whereInList("type", ["design", "game"])
            ->execute()->fetchColumn(0);
        if ($levelId) {
            return [$levelId, null, null];
        }
        $isIdea = $this->queryFactory->newSelect("idea")->select(["id"])
            ->andWhere(["id" => $ideaId])->execute()->rowCount();
        if ($isIdea) {
            return [null, $ideaId, null];
        }
        $isQuestion = $this->queryFactory->newSelect("question")->select(["id"])
            ->andWhere(["id" => $ideaId])->execute()->rowCount();
        if ($isQuestion) {
            return [null, null, $ideaId];
        }

        return [null, null, null];
    }

    /**
     * A level of the task.
     *
     * @param string $taskId Task id
     * @param mixed $levelId Level id
     * @return string|null Level id if it belongs to the task
     */
    protected function getTaskLevel(string $taskId, mixed $levelId): ?string
    {
        if (!is_string($levelId) || !$levelId) {
            return null;
        }

        return $this->queryFactory->newSelect("level")->select(["id"])
            ->andWhere(["id" => $levelId, "task_id" => $taskId])
            ->execute()->fetchColumn(0) ?: null;
    }

    /**
     * Generated level for a vehicle type (moveit); created if it does not exist.
     *
     * @param string $taskId Task id
     * @param object $vehicle Vehicle data {category, type}
     * @return string|null Level id
     */
    protected function getVehicleLevel(string $taskId, object $vehicle): ?string
    {
        $name = trim(implode("/", array_filter([$vehicle->category ?? null, $vehicle->type ?? null])));
        if ($name === "") {
            return null;
        }

        return $this->getGeneratedLevel($taskId, "vehicle", $name, [
            "generated" => "tracking",
            "vehicle" => ["category" => $vehicle->category ?? null, "type" => $vehicle->type ?? null],
        ]);
    }

    /**
     * Generated level for all runs of a task without own level; created if it does not exist.
     *
     * @param string $taskId Task id
     * @return string Level id
     */
    protected function getRunLevel(string $taskId): string
    {
        $existing = $this->queryFactory->newSelect("level")->select(["id"])
            ->andWhere(["task_id" => $taskId, "type" => "run"])
            ->orderBy(["creation_date"])
            ->execute()->fetchColumn(0);
        if ($existing) {
            return $existing;
        }
        $moduleName = $this->queryFactory->newSelect("module")->select(["name"])
            ->andWhere(["task_id" => $taskId])
            ->orderBy(["is_main" => "DESC", "order" => "ASC"])
            ->execute()->fetchColumn(0);

        return (string)$this->getGeneratedLevel($taskId, "run", $moduleName ?: "run", ["generated" => "tracking"]);
    }

    /**
     * Find or create a generated level.
     *
     * @param string $taskId Task id
     * @param string $type Level type
     * @param string $name Level name
     * @param array<string, mixed> $parameter Level parameter
     * @return string|null Level id
     */
    protected function getGeneratedLevel(string $taskId, string $type, string $name, array $parameter): ?string
    {
        $existing = $this->queryFactory->newSelect("level")->select(["id"])
            ->andWhere(["task_id" => $taskId, "type" => $type, "name" => $name])
            ->execute()->fetchColumn(0);
        if ($existing) {
            return $existing;
        }
        $id = uuid_create();
        $this->queryFactory->newInsert("level", [
            "id" => $id,
            "task_id" => $taskId,
            "type" => $type,
            "name" => mb_substr($name, 0, 255),
            "is_active" => 1,
            "parameter" => json_encode($parameter),
        ])->execute();

        return $id;
    }
}
