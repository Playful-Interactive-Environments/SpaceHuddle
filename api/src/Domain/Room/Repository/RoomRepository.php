<?php

namespace App\Domain\Room\Repository;

use App\Data\AuthorisationData;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Room\Data\RoomData;
use App\Domain\Session\Repository\SessionRepository;
use App\Domain\Task\Data\TaskData;
use App\Factory\QueryFactory;
use Cake\Database\Query\SelectQuery;

/**
 * Repository.
 */
class RoomRepository implements RepositoryInterface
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
            "room",
            RoomData::class,
            "session_id",
            SessionRepository::class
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
        if ($authorisation->isParticipant()) {
            $subQueryMember = $this->queryFactory->newSelect("room_member")
                ->select(["room_member.participant_id"])
                ->where(function ($exp, $q) {
                    return $exp->equalFields("room.id", "room_member.room_id");
                })
                ->andWhere(["room_member.participant_id" => $authorisation->id]);

            return [
                "OR" => [
                    "room.is_public" => 1,
                    function ($exp, $q) use ($subQueryMember) {
                        return $exp->exists($subQueryMember);
                    },
                ],
            ];
        } else {
            return [
                "room.is_private" => 0,
            ];
        }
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
        $authorisation = $this->getAuthorisation();
        $authorisation_conditions = $this->getAuthorisationCondition($authorisation);

        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["*"])
            ->andWhere($authorisation_conditions)
            ->andWhere($conditions)
            ->orderBy($sortConditions);

        return $query;
    }

    /**
     * Add additional result properties.
     *
     * @param RoomData $data Idea data
     */
    protected function addResultProperties(RoomData $data): void
    {
        $query = $this->queryFactory->newSelect("room_task");
        $query->select([
            "task.id",
            "task.topic_id",
            "task.task_type",
            "task.name",
            "task.description",
            "task.keywords",
            "task.parameter",
            "room_task.order",
            "task.is_active",
            "task.dependence_start",
            "task.dependence_duration",
            "task.active_user_id",
            "task.expiration_time",
        ])
            ->innerJoin("task", "room_task.task_id = task.id")
            ->andWhere(["room_id" => $data->id])
            ->orderBy(["room_task.order" => "ASC"]);

        $data->tasks = $this->fetchList($query, TaskData::class);
    }

    /**
     * Include dependent data.
     *
     * @param string $id Primary key of the linked table entry
     * @param array|object|null $parameter Dependent data to be included.
     * @return void
     */
    protected function insertDependencies(string $id, array|object|null $parameter): void
    {
        if (is_object($parameter)) {
            $tasks = $parameter->tasks ?? [];
            foreach ($tasks as $order => $taskId) {
                $this->queryFactory->newInsert("room_task", [
                    "room_id" => $id,
                    "task_id" => $taskId,
                    "order" => $order,
                ])->execute();
            }
        }

        $authorisation = $this->getAuthorisation();
        if ($authorisation->isParticipant()) {
            $this->queryFactory->newUpdate("room", [
                "is_private" => 1,
                "is_public" => 0,
            ])->andWhere([
                "id" => $id,
            ])->execute();

            $this->queryFactory->newInsert("room_member", [
                "room_id" => $id,
                "participant_id" => $authorisation->id,
            ])->execute();
        }
    }

    /**
     * Update dependent data.
     *
     * @param string $id Primary key of the linked table entry
     * @param array|object|null $parameter Dependent data to be included.
     * @return void
     */
    protected function updateDependencies(string $id, array|object|null $parameter): void
    {
        if (is_object($parameter) && property_exists($parameter, "tasks")) {
            $tasks = $parameter->tasks ?? [];
            $query = $this->queryFactory->newDelete("room_task")
                ->andWhere(["room_id" => $id]);
            if (sizeof($tasks) > 0) {
                $query->whereNotInList("task_id", $tasks);
            }
            $query->execute();

            $query = $this->queryFactory->newSelect("room_task")
                ->select(["task_id"])
                ->andWhere(["room_id" => $id]);
            if (sizeof($tasks) > 0) {
                $query->whereInList("task_id", $tasks);
            }
            $rows = $query->execute()
                ->fetchAll("assoc");
            $existingTasks = array_column($rows, "task_id");

            foreach ($tasks as $order => $taskId) {
                if (in_array($taskId, $existingTasks)) {
                    $this->queryFactory->newUpdate("room_task", [
                        "order" => $order,
                    ])
                        ->andWhere([
                            "room_id" => $id,
                            "task_id" => $taskId,
                        ])->execute();
                } else {
                    $this->queryFactory->newInsert("room_task", [
                        "room_id" => $id,
                        "task_id" => $taskId,
                        "order" => $order,
                    ])->execute();
                }
            }
        }
    }

    /**
     * Delete dependent data.
     *
     * @param string $id Primary key of the linked table entry.
     * @return void
     */
    protected function deleteDependencies(string $id): void
    {
        // room_task, room_member and chat are deleted by the foreign keys (ON DELETE CASCADE)
    }

    /**
     * Clone the task list of the room. Tasks cloned in the same batch are mapped to their copy.
     *
     * @param string $oldId Old room id
     * @param string $newId New room id
     * @param string $batchId Clone batch
     * @return void
     */
    protected function cloneDependencies(string $oldId, string $newId, string $batchId): void
    {
        $rows = $this->queryFactory->newSelect("room_task")
            ->select(["room_task.task_id", "room_task.order", "clone_helper.target_id"])
            ->leftJoin("clone_helper", [
                "clone_helper.source_id = room_task.task_id",
                "clone_helper.table_name" => "task",
                "clone_helper.batch_id" => $batchId,
            ])
            ->andWhere(["room_task.room_id" => $oldId])
            ->execute()
            ->fetchAll("assoc");
        foreach ($rows as $row) {
            $this->queryFactory->newInsert("room_task", [
                "room_id" => $newId,
                "task_id" => $row["target_id"] ?? $row["task_id"],
                "order" => $row["order"],
            ])->execute();
        }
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
            "session_id" => $data->sessionId ?? null,
            "name" => $data->name ?? null,
            "description" => $data->description ?? null,
            "is_public" => isset($data->isPublic) ? $this->convertBoolToTinyInt((bool)$data->isPublic) : null,
            "is_private" => isset($data->isPrivate) ? $this->convertBoolToTinyInt((bool)$data->isPrivate) : null,
            "parameter" => isset($data->parameter) ? json_encode($data->parameter) : null,
        ];
    }

    /**
     * List of columns to be cloned.
     *
     * @return array<string> The array
     */
    protected function cloneColumns(): array
    {
        return [
            "name",
            "description",
            "is_public",
            "is_private",
            "parameter",
        ];
    }
}
