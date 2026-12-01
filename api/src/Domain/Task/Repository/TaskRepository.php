<?php

namespace App\Domain\Task\Repository;

use App\Domain\Base\Data\ModificationData;
use App\Domain\Base\Repository\GenericException;
use App\Domain\Base\Repository\RepositoryInterface;
use App\Domain\Base\Repository\RepositoryTrait;
use App\Domain\Idea\Repository\IdeaRepository;
use App\Domain\Level\Repository\LevelRepository;
use App\Domain\Module\Repository\ModuleRepository;
use App\Domain\Question\Repository\QuestionRepository;
use App\Domain\Room\Repository\RoomRepository;
use App\Domain\Task\Data\InputData;
use App\Domain\Task\Data\TaskData;
use App\Domain\Topic\Repository\TopicRepository;
use App\Factory\QueryFactory;
use App\Domain\Task\Type\TaskType;
use Cake\Database\Query;
use Selective\ArrayReader\ArrayReader;

/**
 * Repository
 */
class TaskRepository implements RepositoryInterface
{
    use RepositoryTrait {
        RepositoryTrait::update as private genericUpdate;
    }

    /**
     * The constructor.
     *
     * @param QueryFactory $queryFactory The query factory
     */
    public function __construct(QueryFactory $queryFactory)
    {
        $this->setUp(
            $queryFactory,
            "task",
            TaskData::class,
            "topic_id",
            TopicRepository::class
        );
    }

    /**
     * Checks the access role via which the logged-in user may access the entry with the specified primary key.
     * @param string|null $id Primary key to be checked.
     * @param bool $checkIsActive If true, then check if the task is active.
     * @param string|null $detailEntity Detail entity which should be modified
     * @return string|null Role with which the user is authorised to access the entry.
     * @throws GenericException
     */
    private function getAuthorisationRoleForState(
        ?string $id,
        bool $checkIsActive = true,
        string | null $detailEntity = null
    ): ?string {
        $authorisation = $this->getAuthorisation();
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["topic_id"])
            ->andWhere(["id" => $id]);

        if ($checkIsActive && $authorisation->isParticipant() &&
            (is_null($detailEntity) || !in_array($detailEntity, ["task_state"]))
        ) {
            $query->andWhere(["is_active" => 1]);
        }

        return $this->getAuthorisationRoleFromQuery($id, $query);
    }

    /**
     * Checks the access role via which the logged-in user may access the entry with the specified primary key.
     * @param string|null $id Primary key to be checked.
     * @param string|null $detailEntity Detail entity which should be modified
     * @return string|null Role with which the user is authorised to access the entry.
     * @throws GenericException
     */
    public function getAuthorisationRole(
        ?string $id,
        string | null $detailEntity = null
    ): ?string {
        return $this->getAuthorisationRoleForState(
            $id,
            true,
            $detailEntity
        );
    }

    /**
     * Checks whether the user is authorised to read the entry with the specified primary key.
     * @param string|null $id Primary key to be checked.
     * @return string|null Role with which the user is authorised to access the entry.
     * @throws GenericException
     */
    public function getAuthorisationReadRole(?string $id): ?string
    {
        return $this->getAuthorisationRoleForState(
            $id,
            false
        );
    }

    /**
     * Get entity.
     * @param array $conditions The WHERE conditions to add with AND.
     * @param array $sortConditions The ORDER BY conditions.
     * @return Query The result query.
     * @throws GenericException
     */
    protected function getQuery(array $conditions = [], array $sortConditions = []): Query
    {
        if (count($sortConditions) == 0) {
            $sortConditions = ["order"];
        }
        $authorisation = $this->getAuthorisation();
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $columns = [
            "task.*",
            "topic.session_id",
            "topic.order as topic_order"
        ];

        if ($authorisation->isUser() && !array_key_exists("task.id", $conditions)) {
            array_push(
                $columns,
                "synchro_task.id AS synchro_task",
                "IFNULL(task_info.participant_count, 0) AS participant_count"
            );
            $query->leftJoin("task_info", "task_info.task_id = task.id")
                ->leftJoin("synchro_task", "synchro_task.id = task.id");
        }
        $query->select($columns)
            ->innerJoin("topic", "topic.id = task.topic_id")
            ->andWhere($conditions)
            ->order($sortConditions);

        if ($authorisation->isParticipant() && !array_key_exists("task.id", $conditions)) {
            $voting = strtoupper(TaskType::VOTING);
            $query->leftJoin("task_state", [
                "task_state.task_id = task.id",
                "task_state.participant_id" => $authorisation->id
            ])
                ->innerJoin("module", ["module.task_id = task.id", "module.order = 0"])
                ->andWhere([
                    "(task_state.is_finished IS NULL OR task_state.is_finished != 1 OR
                    module.name = 'personalityTest' OR
                    task.task_type = '$voting')"
                ]);
        }

        return $query;
    }

    /**
     * Get list of entities for the parent ID.
     * @param string $parentId The entity parent ID.
     * @return array<object> The result entity list.
     * @throws GenericException
     */
    public function getAll(string $parentId): array
    {
        $conditions = [$this->getParentIdName() => $parentId];
        $authorisation = $this->getAuthorisation();
        $query = $this->getQuery($conditions);
        if ($authorisation->isParticipant()) {
            $query->innerJoin("participant_task", "participant_task.id = task.id");
        }
        return $this->fetchList($query);
    }

    /**
     * Has changes for the parent ID
     * @param string $parentId The entity parent ID.
     * @return ModificationData Modification Data
     * @throws GenericException
     */
    public function lastModificationByParentId(string $parentId): ModificationData
    {
        $conditions = [$this->getParentIdName() => $parentId];
        $authorisation = $this->getAuthorisation();
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select(["timestamp"])
            ->andWhere($conditions)
            ->order(["timestamp" => "DESC"]);
        if ($authorisation->isParticipant()) {
            $query->innerJoin("participant_task", "participant_task.id = task.id");
        }

        return $this->getLastModificationTimestamp($query);
    }

    /**
     * Get list of dependent entities for the task ID.
     * @param string $id The entity dependent task ID.
     * @return array<object> The result entity list.
     */
    public function getDependent(string $id): array
    {
        $subQueryInput = $this->queryFactory->newSelect("task_input")
            ->select(["id"])
            ->where(function ($exp, $q) {
                return $exp->equalFields("task_input.task_id", "task.id");
            })
            ->andWhere(["task_input.input_task_id" => $id]);

        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select([
            "task.*"
        ])
            ->where(function ($exp, $q) use ($subQueryInput) {
                return $exp->exists($subQueryInput);
            });

        return $this->fetchList($query);
    }

    /**
     * Get last modification date of dependent entities for the task ID.
     * @param string $id The entity dependent task ID.
     * @return ModificationData Modification Data
     * @throws GenericException
     */
    public function getDependentModification(string $id): ModificationData
    {
        $query = $this->queryFactory->newSelect($this->getEntityName());
        $query->select([
            "task.timestamp"
        ])
            ->innerJoin("task_input", "task_input.task_id = task.id")
            ->andWhere(["task_input.input_task_id" => $id])
            ->order(["timestamp" => "DESC"]);

        return $this->getLastModificationTimestamp($query);
    }

    /**
     * Get list of connected modules
     * @param TaskData $data Task data
     */
    protected function addResultProperties(TaskData $data): void
    {
        $moduleRepository = new ModuleRepository($this->queryFactory);
        $data->modules = $moduleRepository->getAll($data->id);

        $data->input = $this->fetchList(
            $this->queryFactory->newSelect("task_input")
                ->select([
                    "task_input.*",
                    "input_task_type" => "input_task.task_type"
                ])
                ->leftJoin(["input_task" => "task"], "input_task.id = task_input.input_task_id")
                ->andWhere(["task_input.task_id" => $data->id])
                ->order(["task_input.timestamp"]),
            InputData::class
        );
    }

    /**
     * Update entity row.
     * @param object|array $data The entity to change.
     * @return object|null The result entity.
     * @throws GenericException
     */
    public function update(object|array $data): ?object
    {
        if (is_object($data) && property_exists($data, "remainingTime")) {
            $data->expirationTime = $this->expirationTime($data->remainingTime);
            unset($data->remainingTime);
        } elseif (is_array($data) && array_key_exists("remaining_time", $data)) {
            $data["expiration_time"] = $this->expirationTime($data["remaining_time"]);
            unset($data["remaining_time"]);
        }
        return $this->genericUpdate($data);
    }

    /**
     * Calculate expiration time
     * @param int $remindingTime How long should the timer run?
     * @return string|null Expiration date
     */
    private function expirationTime(int|null $remindingTime): string|null
    {
        if (isset($remindingTime) && $remindingTime > 0) {
            $now = strtotime("now");
            return date("Y-m-d\TH:i:s", $now + $remindingTime);
        }
        return null;
    }

    /**
     * Include dependent data.
     * @param string $id Primary key of the linked table entry
     * @param array|object|null $parameter Dependent data to be included.
     * @return void
     */
    protected function insertDependencies(string $id, array|object|null $parameter): void
    {
        if (is_object($parameter)) {
            if (!isset($parameter->modules)) {
                $parameter->modules = ["default"];
            }
            foreach ($parameter->modules as $key => $value) {
                $moduleId = uuid_create();
                $this->queryFactory->newInsert("module", [
                    "id" => $moduleId,
                    "task_id" => $id,
                    "name" => $value,
                    "order" => $key,
                    "is_main" => $key == 0 ? 1 : 0
                ])->execute();
            }
            if (isset($parameter->input)) {
                foreach ((array)$parameter->input as $value) {
                    $this->queryFactory->newInsert("task_input", $this->inputRow($id, $value))->execute();
                }
            }
        }
    }

    /**
     * Convert an input entry of the request to a row of task_input.
     * @param string $taskId The task id
     * @param mixed $value Input entry {id?, taskId, ideaId?, maxCount?, filter?, order?}
     * @return array<string, mixed> The row (without timestamp)
     */
    private function inputRow(string $taskId, mixed $value): array
    {
        $value = (array)$value;
        $inputIdeaId = $value["ideaId"] ?? null;
        $inputTaskId = $value["taskId"] ?? null;
        if (!$inputTaskId && $inputIdeaId) {
            // HIERARCHY input: the task of the category idea
            $inputTaskId = $this->queryFactory->newSelect("idea")->select(["task_id"])
                ->andWhere(["id" => $inputIdeaId])->execute()->fetchColumn(0) ?: null;
        }
        return [
            "id" => (isset($value["id"]) && $value["id"]) ? $value["id"] : uuid_create(),
            "task_id" => $taskId,
            "input_task_id" => $inputTaskId,
            "input_idea_id" => $inputIdeaId,
            "max_count" => $value["maxCount"] ?? null,
            "filter" => isset($value["filter"]) ? json_encode($value["filter"]) : null,
            "order" => $value["order"] ?? null,
        ];
    }

    /**
     * Update dependent data.
     * @param string $id Primary key of the linked table entry
     * @param array|object|null $parameter Dependent data to be included.
     * @return void
     */
    protected function updateDependencies(string $id, array|object|null $parameter): void
    {
        if (is_object($parameter)) {
            if (isset($parameter->modules)) {
                $existQuery = $this->queryFactory->newSelect("module");
                $existQuery->select(["name"])
                    ->andWhere([
                        "task_id" => $id
                    ]);
                $existModules = array_column($existQuery->execute()
                    ->fetchAll("assoc"), "name");
                foreach ($parameter->modules as $key => $value) {
                    if (!in_array($value, $existModules)) {
                        $moduleId = uuid_create();
                        $this->queryFactory->newInsert("module", [
                            "id" => $moduleId,
                            "task_id" => $id,
                            "name" => $value,
                            "order" => $key,
                        ])->execute();
                    } else {
                        $this->queryFactory->newUpdate(
                            "module",
                            [
                                "order" => $key,
                                "timestamp" => date('Y-m-d H:i:s')
                            ]
                        )
                            ->andWhere([
                                "task_id" => $id,
                                "name" => $value
                            ])->execute();
                    }
                }

                if (count((array)$parameter->modules) > 0) {
                    $this->queryFactory->newDelete("module")
                        ->whereNotInList("name", (array)$parameter->modules)
                        ->andWhere(["task_id" => $id])
                        ->execute();
                }
            }

            if (isset($parameter->input)) {
                // the request contains the complete list of inputs
                $rows = array_map(fn($value) => $this->inputRow($id, $value), (array)$parameter->input);
                $deleteQuery = $this->queryFactory->newDelete("task_input")->andWhere(["task_id" => $id]);
                if (count($rows) > 0) {
                    $deleteQuery->whereNotInList("id", array_column($rows, "id"));
                }
                $deleteQuery->execute();
                foreach ($rows as $row) {
                    $exists = $this->queryFactory->newSelect("task_input")->select(["id"])
                        ->andWhere(["id" => $row["id"], "task_id" => $id])->execute()->rowCount() > 0;
                    if ($exists) {
                        $row["timestamp"] = date("Y-m-d H:i:s");
                        $this->queryFactory->newUpdate("task_input", $row)->andWhere(["id" => $row["id"]])->execute();
                    } else {
                        $this->queryFactory->newInsert("task_input", $row)->execute();
                    }
                }
            }
        }
    }

    /**
     * Remove task dependencies.
     * @param string|null $inputTaskId Dependent input task id.
     * @param string|null $inputIdeaId Dependent input idea id.
     * @return void
     */
    public function removeInputDependency(string|null $inputTaskId, string|null $inputIdeaId = null): void
    {
        $query = $this->queryFactory->newSelect("task_input");
        $query->select(["task.id", "task.task_type"])
            ->innerJoin("task", "task.id = task_input.task_id");

        if ($inputTaskId && $inputIdeaId) {
            $query->andWhere(["OR" => ["input_idea_id" => $inputIdeaId, "input_task_id" => $inputTaskId]]);
        } elseif ($inputTaskId) {
            $query->andWhere(["input_task_id" => $inputTaskId]);
        } else {
            $query->andWhere(["input_idea_id" => $inputIdeaId]);
        }

        $inputs = $query->execute()->fetchAll("assoc");
        if (is_array($inputs)) {
            if ($inputTaskId) {
                $this->queryFactory->newDelete("task_input")
                    ->andWhere(["input_task_id" => $inputTaskId])
                    ->execute();
            }
            if ($inputIdeaId) {
                $this->queryFactory->newDelete("task_input")
                    ->andWhere(["input_idea_id" => $inputIdeaId])
                    ->execute();
            }
            foreach ($inputs as $input) {
                $outputTaskId = $input["id"];
                $taskType = strtolower($input["task_type"]);
                if ($outputTaskId) {
                    $query = $this->queryFactory->newSelect("task_input");
                    $query->select(["task_id"]);
                    $query->andWhere(["task_id" => $outputTaskId]);

                    $inputCount = $query->execute()->rowCount();
                    if (in_array($taskType, [TaskType::SELECTION, TaskType::CATEGORISATION, TaskType::VOTING]) and
                        $inputCount == 0
                    ) {
                        $this->deleteById($outputTaskId);
                    }
                }
            }
        }
    }

    /**
     * Delete dependent data.
     * @param string $id Primary key of the linked table entry.
     * @return void
     */
    protected function deleteDependencies(string $id): void
    {
        $this->queryFactory->newDelete("task_state")
            ->andWhere(["task_id" => $id])
            ->execute();

        $this->queryFactory->newDelete("task_input")
            ->andWhere(["task_id" => $id])
            ->execute();

        $this->removeInputDependency($id);

        $this->queryFactory->newDelete("module")
            ->andWhere(["task_id" => $id])
            ->execute();

        $this->queryFactory->newDelete("vote")
            ->andWhere(["task_id" => $id])
            ->execute();

        $this->queryFactory->newDelete("idea_selection")
            ->andWhere(["task_id" => $id])
            ->execute();

        $query = $this->queryFactory->newSelect("idea");
        $query->select(["id"]);
        $query->andWhere(["task_id" => $id]);
        $ideas = array_column($query->execute()->fetchAll("assoc"), "id");
        if (count($ideas) > 0) {
            $idea = new IdeaRepository($this->queryFactory);
            foreach ($ideas as $ideaId) {
                $idea->deleteById($ideaId);
            }
        }

        $query = $this->queryFactory->newSelect("question");
        $query->select(["id"]);
        $query->andWhere(["task_id" => $id]);
        $questions = array_column($query->execute()->fetchAll("assoc"), "id");
        if (count($questions) > 0) {
            $question = new QuestionRepository($this->queryFactory);
            foreach ($questions as $questionId) {
                $question->deleteById($questionId);
            }
        }

        $query = $this->queryFactory->newSelect("level");
        $query->select(["id"]);
        $query->andWhere(["task_id" => $id]);
        $levels = array_column($query->execute()->fetchAll("assoc"), "id");
        if (count($levels) > 0) {
            $level = new LevelRepository($this->queryFactory);
            foreach ($levels as $levelId) {
                $level->deleteById($levelId);
            }
        }

        $query = $this->queryFactory->newSelect("room_task");
        $query->select(["room_id"]);
        $query->andWhere(["task_id" => $id]);
        $rooms = array_column($query->execute()->fetchAll("assoc"), "room_id");

        $this->queryFactory->newDelete("room_task")
            ->andWhere(["task_id" => $id])
            ->execute();
        if (count($rooms) > 0) {
            $room = new RoomRepository($this->queryFactory);
            foreach ($rooms as $roomId) {
                $query = $this->queryFactory->newSelect("room_task");
                $query->select(["task_id"]);
                $query->andWhere(["room_id" => $roomId]);

                $taskCount = $query->execute()->rowCount();
                if ($taskCount == 0) {
                    $room->deleteById($roomId);
                }
            }
        }

        $this->queryFactory->newUpdate("topic", ["active_task_id" => null, "timestamp" => date('Y-m-d H:i:s')])
            ->andWhere(["active_task_id" => $id])
            ->execute();

        $this->queryFactory->newUpdate(
            "session",
            ["public_screen_task_id" => null, "timestamp" => date('Y-m-d H:i:s')]
        )
            ->andWhere(["public_screen_task_id" => $id])
            ->execute();
    }

    /**
     * Convert to array.
     * @param object $data The entity data
     * @return array<string, mixed> The array
     */
    protected function formatDatabaseInput(object $data): array
    {
        $result = [
            "id" => $data->id ?? null,
            "topic_id" => $data->topicId ?? null,
            "task_type" => $data->taskType ?? null,
            "name" => $data->name ?? null,
            "description" => $data->description ?? null,
            "keywords" => $data->keywords ?? null,
            "parameter" => isset($data->parameter) ? json_encode($data->parameter) : null,
            "order" => $data->order ?? null,
            // null = not changed (update) resp. database default (insert)
            "is_active" => isset($data->isActive) ? $this->convertBoolToTinyInt((bool)$data->isActive) : null,
            "dependence_start" => isset($data->dependence) ? ((array)$data->dependence)["start"] ?? null : null,
            "dependence_duration" => isset($data->dependence) ? ((array)$data->dependence)["duration"] ?? null : null,
            "expiration_time" => $data->expirationTime ?? null,
            "active_user_id" => $data->activeUserId ?? null,
            "active_module_id" => $data->activeModuleId ?? null,
            "active_question_id" => $data->activeQuestionId ?? null,
        ];

        return $result;
    }

    /**
     * Include dependent data.
     * @param string $oldId Old table primary key
     * @param string $newId Old table primary key
     * @param string $batchId The batch id the clone belongs to
     * @return void
     */
    protected function cloneDependencies(string $oldId, string $newId, string $batchId): void
    {
        $cloneSingleTasks = $this->queryFactory->newSelect("clone_helper")
            ->select([1])
            ->andWhere(["batch_id" => $batchId, "table_name" => "topic"])
            ->execute()
            ->rowCount() == 0;

        if ($cloneSingleTasks) {
            $topicTaskCount = $this->queryFactory->newSelect("task")
                ->join([
                    "topic_task" => [
                        "table" => "task",
                        "type" => "INNER",
                        "conditions" => [
                            function ($exp, $q) {
                                return $exp->equalFields("topic_task.topic_id", "task.topic_id");
                            }
                        ]
                    ]
                ])
                ->select([1])
                ->andWhere(["task.id" => $newId])
                ->execute()
                ->rowCount();

            $this->queryFactory->newUpdate(
                "task",
                [
                    "order" => $topicTaskCount - 1,
                    "timestamp" => date('Y-m-d H:i:s')
                ]
            )
                ->andWhere([
                    "id" => $newId
                ])
                ->execute();
        }

        $this->queryFactory->newClone(
            "module",
            ["task_id" => $oldId],
            [
                "name",
                "order",
                "is_main",
                "sync_public_participant",
                "parameter"
            ],
            "task_id",
            $newId
        );

        $this->queryFactory->newClone(
            "level",
            ["task_id" => $oldId, "participant_id" => null],
            [
                "type",
                "media_id",
                "name",
                "description",
                "is_active",
                "order",
                "parameter"
            ],
            "task_id",
            $newId
        );

        $ideaRepository = new IdeaRepository($this->queryFactory);
        $ideaRepository->setAuthorisation($this->getAuthorisation());
        $ideaMapping = [];

        $ideas = array_column($this->queryFactory->newSelect("idea")
            ->select(["id"])
            ->andWhere(["task_id" => $oldId])
            ->whereNull("participant_id")
            ->execute()
            ->fetchAll("assoc"), "id");
        if (sizeof($ideas) > 0) {
            foreach ($ideas as $oldIdeaId) {
                $newIdeaId = $ideaRepository->clone($oldIdeaId, $newId, false, $batchId);
                $ideaMapping[$oldIdeaId] = $newIdeaId;
            }
        }

        if (sizeof($ideaMapping) > 0) {
            $rows_hierarchy = $this->queryFactory->newSelect("hierarchy")
                ->select([
                    "hierarchy.category_idea_id",
                    "hierarchy.sub_idea_id",
                    "hierarchy.order"
                ])
                ->whereInList("hierarchy.category_idea_id", array_keys($ideaMapping))
                ->execute()
                ->fetchAll("assoc");

            if (is_array($rows_hierarchy) and sizeof($rows_hierarchy) > 0) {
                foreach ($rows_hierarchy as $resultItem) {
                    $reader = new ArrayReader($resultItem);
                    $oldCategoryId = $reader->findString("category_idea_id");
                    $oldSubId = $reader->findString("sub_idea_id");
                    $order = $reader->findString("order");
                    if ($oldCategoryId &&
                        $oldSubId &&
                        array_key_exists($oldCategoryId, $ideaMapping) &&
                        array_key_exists($oldSubId, $ideaMapping)
                    ) {
                        $this->queryFactory->newInsert(
                            "hierarchy",
                            [
                                "category_idea_id" => $ideaMapping[$oldCategoryId],
                                "sub_idea_id" => $ideaMapping[$oldSubId],
                                "order" => $order
                            ]
                        )
                            ->execute()
                            ->rowCount();
                    }
                }
            }

            $rows_references = $this->queryFactory->newSelect("idea")
                ->select([
                    "id",
                    "reference_id"
                ])
                ->whereNotNull("reference_id")
                ->whereInList("id", array_keys($ideaMapping))
                ->execute()
                ->fetchAll("assoc");

            if (is_array($rows_references) and sizeof($rows_references) > 0) {
                foreach ($rows_references as $resultItem) {
                    $reader = new ArrayReader($resultItem);
                    $oldIdeaId = $reader->findString("id");
                    $oldIdeaRefId = $reader->findString("reference_id");
                    if ($oldIdeaId &&
                        $oldIdeaRefId &&
                        array_key_exists($oldIdeaId, $ideaMapping) &&
                        array_key_exists($oldIdeaRefId, $ideaMapping)
                    ) {
                        $this->queryFactory->newUpdate(
                            "idea",
                            [
                                "reference_id" => $ideaMapping[$oldIdeaRefId],
                                "timestamp" => date('Y-m-d H:i:s')
                            ]
                        )
                            ->andWhere([
                                "id" => $ideaMapping[$oldIdeaId]
                            ])
                            ->execute()
                            ->rowCount();
                    }
                }
            }
        }

        // questions (quiz family) are cloned independent of ideas
        $questions = array_column($this->queryFactory->newSelect("question")
            ->select(["id"])
            ->andWhere(["task_id" => $oldId])
            ->execute()
            ->fetchAll("assoc"), "id");
        if (sizeof($questions) > 0) {
            $questionRepository = new QuestionRepository($this->queryFactory);
            $questionRepository->setAuthorisation($this->getAuthorisation());
            foreach ($questions as $oldQuestionId) {
                $questionRepository->clone($oldQuestionId, $newId, true, $batchId);
            }
        }

        $this->queryFactory->newClone(
            "task_input",
            ["task_id" => $oldId],
            [
                "input_task_id",
                "input_idea_id",
                "max_count",
                "filter",
                "order",
            ],
            "task_id",
            $newId
        );
    }

    /**
     * Correct task parameter after cloning
     * @param string $taskId Task id
     * @param string $batchId The batch id the clone belongs to
     */
    public function correctParameter(string $taskId, string $batchId): void
    {
        $subQueryInputUpdate = $this->queryFactory->newSelect("clone_helper")
            ->select(["clone_helper.target_id"])
            ->andWhere([
                "clone_helper.batch_id" => $batchId,
                "clone_helper.table_name" => "task"
            ])
            ->where([
                function ($exp, $q) {
                    return $exp->equalFields("task_input.input_task_id", "clone_helper.source_id");
                },
            ]);

        $this->queryFactory->newUpdate("task_input", ["input_task_id" => $subQueryInputUpdate])
            ->andWhere([
                "task_input.task_id" => $taskId
            ])
            ->andWhere(function ($exp, $q) use ($subQueryInputUpdate) {
                return $exp->exists($subQueryInputUpdate);
            })
            ->execute();

        $subQueryInputUpdate = $this->queryFactory->newSelect("clone_helper")
            ->select(["clone_helper.target_id"])
            ->andWhere([
                "clone_helper.batch_id" => $batchId,
                "clone_helper.table_name" => "idea"
            ])
            ->where([
                function ($exp, $q) {
                    return $exp->equalFields("task_input.input_idea_id", "clone_helper.source_id");
                },
            ]);

        $this->queryFactory->newUpdate("task_input", ["input_idea_id" => $subQueryInputUpdate])
            ->andWhere([
                "task_input.task_id" => $taskId
            ])
            ->andWhere(function ($exp, $q) use ($subQueryInputUpdate) {
                return $exp->exists($subQueryInputUpdate);
            })
            ->execute();


        /*$query = $this->queryFactory->newSelect("task_input")
            ->select([
                "new_task_input.target_id AS input_task_id",
                "new_idea_input.target_id AS input_idea_id",
            ])
            ->join([
                "new_task_input" => [
                    "table" => "clone_helper",
                    "type" => "LEFT",
                    "conditions" => [
                        "task_input.input_task_id = new_task_input.source_id",
                        "new_task_input.batch_id" => $batchId,
                        "new_task_input.table_name" => "task"
                    ],
                ],
                "new_idea_input" => [
                    "table" => "clone_helper",
                    "type" => "LEFT",
                    "conditions" => [
                        "task_input.input_idea_id = new_task_input.source_id",
                        "new_idea_input.batch_id" => $batchId,
                        "new_idea_input.table_name" => "idea"
                    ],
                ],
            ])
            ->andWhere([
                "task_input.task_id" => $taskId
            ]);*/
    }

    /**
     * List of columns to be cloned
     * @return array<string> The array
     */
    protected function cloneColumns(): array
    {
        return [
            "task_type",
            "name",
            "description",
            "keywords",
            "parameter",
            "order",
            "is_active",
            "dependence_start",
            "dependence_duration",
        ];
    }
}
