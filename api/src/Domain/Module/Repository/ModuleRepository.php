<?php

namespace App\Domain\Module\Repository;

use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Module\Data\ModuleData;
use App\Domain\Task\Repository\TaskRepository;
use App\Factory\QueryFactory;

/**
 * Repository
 */
class ModuleRepository implements RepositoryInterface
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
            "module",
            ModuleData::class,
            "task_id",
            TaskRepository::class
        );
    }

    /**
     * Get list of entities for the parent ID.
     * @param string $parentId The entity parent ID.
     * @return array<object> The result entity list.
     */
    public function getAll(string $parentId): array
    {
        return $this->getList([$this->getParentIdName() => $parentId], ["order"]);
    }

    /**
     * Get list of used modules from the user for the task type.
     * @param string $taskType The module task type.
     * @return array<object> The result entity list.
     */
    public function getUserModules(string $taskType): array
    {
        $authorisation = $this->getAuthorisation();
        $conditions = ["task_type" => $taskType];
        if ($authorisation->isUser()) {
            $conditions["user_id"] = $authorisation->id;
        }

        $query = $this->queryFactory->newSelect("user_module");
        $query->select(["name"])
            ->andWhere($conditions)
            ->order("name")
            ->distinct("name");

        $rows = $query->execute()->fetchAll("assoc");
        if (is_array($rows) and sizeof($rows) > 0) {
            return array_column($rows, "name");
        }
        return [];
    }

    /**
     * Convert to array.
     * @param object $data The entity data
     * @return array<string, mixed> The array
     */
    protected function formatDatabaseInput(object $data): array
    {
        return [
            "id" => $data->id ?? null,
            "task_id" => $data->taskId ?? null,
            "name" => $data->name ?? null,
            "order" => $data->order ?? null,
            "sync_public_participant" =>
                isset($data->syncPublicParticipant)
                    ? $this->convertBoolToTinyInt($data->syncPublicParticipant)
                    : null,
            "parameter" => isset($data->parameter) ? json_encode($data->parameter) : null
        ];
    }

    /**
     * List of columns to be cloned
     * @return array<string> The array
     */
    protected function cloneColumns(): array
    {
        return [
            "name",
            "order",
            "is_main",
            "sync_public_participant",
            "parameter"
        ];
    }
}
